<?php

namespace Tests\Feature\Foundation;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;
use PDOException;
use Tests\TestCase;

class DatabaseUnavailableTest extends TestCase
{
    public function test_an_unreachable_database_shows_cant_connect(): void
    {
        $this->routeThatThrows(2002, 'SQLSTATE[HY000] [2002] Connection refused');

        $this->get('/test-database')
            ->assertStatus(503)
            ->assertSee("Can't connect. Check your connection.");
    }

    public function test_try_again_after_a_failed_form_goes_back_to_the_form(): void
    {
        Route::put('/test-database', function () {
            $pdoException = new PDOException('SQLSTATE[HY000] [2002] Connection refused');
            $pdoException->errorInfo = ['HY000', 2002, 'Connection refused'];

            throw new QueryException('mysql', 'select 1', [], $pdoException);
        });

        $this->from('/subjects/2')->put('/test-database')
            ->assertStatus(503)
            ->assertSee('href="'.url('/subjects/2').'"', false);
    }

    public function test_the_app_gets_cant_connect_as_json(): void
    {
        $this->routeThatThrows(2002, 'SQLSTATE[HY000] [2002] Connection refused');

        $this->getJson('/test-database')
            ->assertStatus(503)
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJson(['message' => "Can't connect. Check your connection."]);
    }

    public function test_other_database_errors_stay_a_normal_error_for_the_app(): void
    {
        $this->routeThatThrows(1064, 'SQLSTATE[42000]: Syntax error');

        $this->getJson('/test-database')
            ->assertStatus(500)
            ->assertJsonMissing(['message' => "Can't connect. Check your connection."]);
    }

    public function test_other_database_errors_stay_a_normal_error(): void
    {
        $this->routeThatThrows(1064, 'SQLSTATE[42000]: Syntax error');

        $this->get('/test-database')
            ->assertStatus(500)
            ->assertDontSee('Check your connection');
    }

    private function routeThatThrows(int $driverCode, string $message): void
    {
        Route::get('/test-database', function () use ($driverCode, $message) {
            $pdoException = new PDOException($message);
            $pdoException->errorInfo = ['HY000', $driverCode, $message];

            throw new QueryException('mysql', 'select 1', [], $pdoException);
        });
    }
}
