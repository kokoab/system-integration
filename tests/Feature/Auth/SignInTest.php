<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\TestCase;

class SignInTest extends TestCase
{
    public function test_the_sign_in_page_shows_the_form(): void
    {
        $this->get(route('sign-in'))
            ->assertOk()
            ->assertSee('ID number')
            ->assertSee('Password');
    }

    public function test_each_role_lands_on_its_main_page(): void
    {
        $cases = [
            'my-subjects.index' => User::factory()->student()->create(),
            'subjects.index' => User::factory()->teacher()->create(),
            'admin.students.index' => User::factory()->administrator()->create(),
        ];

        foreach ($cases as $mainPage => $user) {
            $this->post(route('sign-in.store'), ['id_number' => $user->id_number, 'password' => 'password'])
                ->assertRedirect(route('home'));

            $this->get(route('home'))->assertRedirect(route($mainPage));
            $this->post(route('sign-out'));
        }
    }

    public function test_a_wrong_password_and_an_unknown_id_get_the_same_message(): void
    {
        $user = User::factory()->student()->create();

        $this->post(route('sign-in.store'), ['id_number' => $user->id_number, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['id_number' => 'Wrong ID number or password.']);

        $this->post(route('sign-in.store'), ['id_number' => 'NOBODY-1', 'password' => 'password'])
            ->assertSessionHasErrors(['id_number' => 'Wrong ID number or password.']);

        $this->assertGuest();
    }

    public function test_a_malformed_id_gets_a_message_not_an_error(): void
    {
        $this->post(route('sign-in.store'), ['id_number' => ['x'], 'password' => 'password'])
            ->assertRedirect()
            ->assertSessionHasErrors('id_number');
    }

    public function test_empty_fields_are_reported(): void
    {
        $this->post(route('sign-in.store'), [])
            ->assertSessionHasErrors(['id_number' => 'Enter your ID number.', 'password' => 'Enter your password.']);
    }

    public function test_the_sixth_attempt_in_a_minute_is_refused(): void
    {
        $user = User::factory()->student()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('sign-in.store'), ['id_number' => $user->id_number, 'password' => 'wrong-password']);
        }

        $this->post(route('sign-in.store'), ['id_number' => $user->id_number, 'password' => 'password'])
            ->assertStatus(429)
            ->assertSee('Too many attempts. Wait a minute, then try again.');

        $this->assertGuest();
    }

    public function test_signing_in_gives_a_new_session_id(): void
    {
        $user = User::factory()->student()->create();
        $this->get(route('sign-in'));
        $before = session()->getId();

        $this->post(route('sign-in.store'), ['id_number' => $user->id_number, 'password' => 'password']);

        $this->assertNotSame($before, session()->getId());
        $this->assertAuthenticatedAs($user);
    }

    public function test_signing_out_ends_the_session(): void
    {
        $this->signInAsStudent();

        $this->post(route('sign-out'))->assertRedirect(route('sign-in'));

        $this->assertGuest();
    }

    public function test_signing_out_needs_a_post(): void
    {
        $this->signInAsStudent();

        $this->get('/sign-out')->assertMethodNotAllowed();
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get(route('home'))->assertRedirect(route('sign-in'));
    }

    public function test_signed_in_people_skip_the_sign_in_page(): void
    {
        $this->signInAsTeacher();

        $this->get(route('sign-in'))->assertRedirect(route('home'));
    }
}
