<?php

namespace Tests\Feature\Api;

use App\Models\Enrollment;
use App\Models\Subject;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * The student app's API: sign-in with a token, the student's own subjects and grades,
 * joining, and the profile. The same rules and permissions as the website.
 */
class StudentApiTest extends TestCase
{
    private function student(): User
    {
        return User::factory()->student()->create(['name' => 'Lia Mercado', 'id_number' => '2026-01458']);
    }

    /** @return array<string, string> */
    private function bearer(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('talaan-app')->plainTextToken];
    }

    public function test_a_student_signs_in_and_gets_a_token_and_their_details(): void
    {
        $this->student();

        $this->postJson('/api/sign-in', ['id_number' => '2026-01458', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'student' => ['name', 'id_number', 'course']])
            ->assertJsonPath('student.name', 'Lia Mercado')
            ->assertJsonMissingPath('student.password');

        $this->assertSame(1, PersonalAccessToken::count());
    }

    public function test_the_token_from_sign_in_works_until_it_is_signed_out(): void
    {
        $this->student();
        $phone = $this->postJson('/api/sign-in', ['id_number' => '2026-01458', 'password' => 'password'])->json('token');
        $tablet = $this->postJson('/api/sign-in', ['id_number' => '2026-01458', 'password' => 'password'])->json('token');

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/profile', ['Authorization' => "Bearer {$phone}"])->assertOk()->assertJsonPath('data.id_number', '2026-01458');

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/sign-out', [], ['Authorization' => "Bearer {$phone}"])->assertNoContent();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/profile', ['Authorization' => "Bearer {$phone}"])->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/profile', ['Authorization' => "Bearer {$tablet}"])->assertOk();
    }

    public function test_a_token_stops_working_after_seven_days(): void
    {
        $this->student();
        $token = $this->postJson('/api/sign-in', ['id_number' => '2026-01458', 'password' => 'password'])->json('token');

        $this->travel(7 * 24 * 60 - 1)->minutes();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/profile', ['Authorization' => "Bearer {$token}"])->assertOk();

        $this->travel(2)->minutes();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/profile', ['Authorization' => "Bearer {$token}"])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Sign in again.']);
    }

    public function test_a_wrong_password_and_an_unknown_id_get_the_same_message(): void
    {
        $this->student();

        foreach ([['2026-01458', 'wrong-password'], ['2026-09999', 'password']] as [$id, $password]) {
            $this->postJson('/api/sign-in', ['id_number' => $id, 'password' => $password])
                ->assertStatus(422)
                ->assertJsonPath('errors.id_number.0', 'Wrong ID number or password.');
        }

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_teachers_and_administrators_are_sent_to_the_website(): void
    {
        foreach (['teacher', 'administrator'] as $role) {
            $user = User::factory()->{$role}()->create();

            $this->postJson('/api/sign-in', ['id_number' => $user->id_number, 'password' => 'password'])
                ->assertForbidden()
                ->assertJsonPath('message', 'Teachers and administrators sign in on the website.');
        }

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_the_sixth_sign_in_attempt_in_a_minute_is_refused(): void
    {
        $this->student();

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/sign-in', ['id_number' => '2026-01458', 'password' => 'wrong-password']);
        }

        $this->postJson('/api/sign-in', ['id_number' => '2026-01458', 'password' => 'password'])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Too many attempts. Wait a minute, then try again.');
    }

    public function test_every_signed_in_route_needs_a_token(): void
    {
        foreach ([['getJson', '/api/my-subjects'], ['postJson', '/api/my-subjects'], ['getJson', '/api/profile'], ['putJson', '/api/profile'], ['postJson', '/api/sign-out']] as [$method, $url]) {
            $this->{$method}($url)->assertUnauthorized()->assertJsonPath('message', 'Sign in again.');
        }
    }

    public function test_a_teacher_token_cannot_use_the_student_routes(): void
    {
        $headers = $this->bearer(User::factory()->teacher()->create());

        $this->getJson('/api/my-subjects', $headers)->assertForbidden();
        $this->postJson('/api/my-subjects', ['join_code' => 'K7P2QX'], $headers)->assertForbidden();
        $this->getJson('/api/profile', $headers)->assertForbidden();
    }

    public function test_the_list_shows_only_the_students_own_subjects_and_grades(): void
    {
        $student = $this->student();
        $teacher = User::factory()->teacher()->create(['name' => 'Ramon Villanueva']);
        $subject = Subject::factory()->for($teacher, 'teacher')->create(['code' => 'IT 311', 'title' => 'System Integration and Architecture']);
        Enrollment::factory()->for($student->student)->for($subject)->graded('1.50')->create();
        Enrollment::factory()->for($student->student)->create();
        Enrollment::factory()->count(3)->graded('3.00')->create(); // other students

        $this->getJson('/api/my-subjects', $this->bearer($student))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['code' => 'IT 311', 'title' => 'System Integration and Architecture', 'teacher' => 'Ramon Villanueva', 'grade' => '1.50'])
            ->assertJsonFragment(['grade' => null]);
    }

    public function test_joining_uses_the_websites_rules(): void
    {
        $student = $this->student();
        $headers = $this->bearer($student);
        $subject = Subject::factory()->create(['code' => 'IT 221', 'title' => 'Networking 1', 'join_code' => 'N3TW4K']);

        $this->postJson('/api/my-subjects', ['join_code' => ' n3tw4k '], $headers)
            ->assertCreated()
            ->assertJsonPath('message', 'Joined IT 221 Networking 1');

        $this->postJson('/api/my-subjects', ['join_code' => 'N3TW4K'], $headers)
            ->assertStatus(422)->assertJsonPath('errors.join_code.0', 'You already joined this subject.');
        $this->postJson('/api/my-subjects', ['join_code' => 'ZZZZ22'], $headers)
            ->assertStatus(422)->assertJsonPath('errors.join_code.0', 'No subject has this join code.');
        $this->postJson('/api/my-subjects', ['join_code' => 'N3TW4K', 'student_id' => 999, 'grade' => '1.00'], $headers)
            ->assertStatus(422);

        $this->assertSame(1, $student->student->enrollments()->count());
        $this->assertNull($student->student->enrollments()->first()->grade);
        $this->assertSame(1, $subject->enrollments()->count());
    }

    public function test_the_eleventh_join_attempt_in_a_minute_is_refused(): void
    {
        $headers = $this->bearer($this->student());

        foreach (range(1, 10) as $attempt) {
            $this->postJson('/api/my-subjects', ['join_code' => 'ZZZZ22'], $headers)->assertStatus(422);
        }

        $this->postJson('/api/my-subjects', ['join_code' => 'ZZZZ22'], $headers)->assertStatus(429);
    }

    public function test_the_profile_changes_only_the_name_with_the_same_rules(): void
    {
        $student = $this->student();
        $headers = $this->bearer($student);

        $this->getJson('/api/profile', $headers)->assertOk()->assertJsonPath('data.id_number', '2026-01458');

        $this->putJson('/api/profile', ['name' => 'R2-D2'], $headers)
            ->assertStatus(422)->assertJsonPath('errors.name.0', 'Use letters, spaces, hyphens, apostrophes and periods only.');
        $this->putJson('/api/profile', ['name' => str_repeat('a', 101)], $headers)
            ->assertStatus(422)->assertJsonPath('errors.name.0', 'Use 100 characters or fewer.');

        $this->putJson('/api/profile', ['name' => '  Lia   Santos ', 'id_number' => '2026-00001', 'role' => 'administrator'], $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Profile saved.')
            ->assertJsonPath('student.name', 'Lia Santos');

        $student->refresh();
        $this->assertSame('2026-01458', $student->id_number);
        $this->assertFalse($student->hasRole('administrator'));
    }

    public function test_signing_out_ends_only_that_token(): void
    {
        $student = $this->student();
        $phone = $student->createToken('talaan-app')->plainTextToken;
        $student->createToken('talaan-app'); // another device

        $this->postJson('/api/sign-out', [], ['Authorization' => "Bearer {$phone}"])->assertNoContent();

        $this->assertSame(1, $student->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/my-subjects', ['Authorization' => "Bearer {$phone}"])->assertUnauthorized();
    }

    public function test_api_answers_json_even_without_asking_for_it(): void
    {
        $student = $this->student();
        $token = $student->createToken('talaan-app')->plainTextToken;

        $this->get('/api/my-subjects', ['Authorization' => "Bearer {$token}"])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['data']);
        $this->post('/api/my-subjects', ['join_code' => 'ZZZZ22'], ['Authorization' => "Bearer {$token}"])
            ->assertStatus(422)
            ->assertJsonPath('errors.join_code.0', 'No subject has this join code.');
    }

    public function test_unknown_api_addresses_and_wrong_methods_answer_json(): void
    {
        $this->get('/api/not-a-route')->assertNotFound()->assertHeader('Content-Type', 'application/json');
        $this->get('/api/sign-out')->assertMethodNotAllowed()->assertHeader('Content-Type', 'application/json');
    }

    public function test_api_routes_are_all_guarded(): void
    {
        foreach (app('router')->getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/') || $route->getName() === 'api.sign-in') {
                continue;
            }

            $this->assertContains('auth:sanctum', $route->gatherMiddleware(), "{$route->uri()} must need a token.");
        }
    }
}
