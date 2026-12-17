<?php

namespace Tests\Feature\Registration;

use App\Enums\Role;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use App\Services\Registration\StudentRegistration;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    /** @param array<string, mixed> $overrides */
    private function validData(array $overrides = []): array
    {
        return [
            'name' => 'Ana Dela Rosa',
            'id_number' => '2026-01520',
            'course_id' => Course::query()->value('id'),
            'password' => 'long-enough-1',
            'password_confirmation' => 'long-enough-1',
            ...$overrides,
        ];
    }

    public function test_only_the_year_dash_five_digits_format_is_accepted(): void
    {
        foreach (['2026-1458', '26-01458', '2026-014580', '2026 01458', 'ABCD-EFGHI', '2026-01458x'] as $badId) {
            $this->post(route('register.store'), $this->validData(['id_number' => $badId]))
                ->assertSessionHasErrors(['id_number' => 'Use the format 2026-01458.']);
        }

        $this->assertDatabaseCount('students', 0);
        $this->post(route('register.store'), $this->validData(['id_number' => '2026-01458']))->assertRedirect(route('register.done'));
    }

    public function test_the_form_shows_the_format_hint_and_the_live_name(): void
    {
        $this->get(route('register'))
            ->assertSee('For example, 2026-01458')
            ->assertSee('data-mirror="name"', false)
            ->assertSee('Confirm password');
    }

    public function test_the_form_lists_the_courses_by_name(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('BS Information Technology')
            ->assertSee('Full name')
            ->assertSee('Student ID');
    }

    public function test_a_student_registers_is_signed_in_and_sees_the_confirmation(): void
    {
        $course = Course::query()->firstOrFail();

        $this->post(route('register.store'), $this->validData(['course_id' => $course->id]))
            ->assertRedirect(route('register.done'));

        $user = User::where('id_number', '2026-01520')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Ana Dela Rosa', $user->name);
        $this->assertTrue($user->hasRole(Role::Student->value));
        $this->assertSame($course->id, $user->student->course_id);

        $this->get(route('register.done'))
            ->assertOk()
            ->assertSee('Account created')
            ->assertSee('guest-signature')
            ->assertSee('Ana Dela Rosa')
            ->assertSee('2026-01520')
            ->assertSee($course->name)
            ->assertSee('Join a subject')
            ->assertSee(route('my-subjects.index', ['join' => 1]), false);
    }

    public function test_the_password_is_stored_hashed_and_signs_in_later(): void
    {
        $this->post(route('register.store'), $this->validData());
        $this->post(route('sign-out'));

        $this->post(route('sign-in.store'), ['id_number' => '2026-01520', 'password' => 'long-enough-1'])
            ->assertRedirect();
        $this->assertNotSame('long-enough-1', User::where('id_number', '2026-01520')->value('password'));
        $this->assertAuthenticated();
    }

    public function test_spaces_around_the_student_id_are_removed_so_the_student_can_sign_in(): void
    {
        $this->post(route('register.store'), $this->validData(['id_number' => '  2026-01520 ']));

        $this->assertDatabaseHas('users', ['id_number' => '2026-01520']);
    }

    public function test_posting_a_role_still_creates_only_a_student(): void
    {
        $this->post(route('register.store'), $this->validData([
            'role' => 'administrator',
            'roles' => ['administrator'],
            'permissions' => ['add_teachers'],
        ]));

        $user = User::where('id_number', '2026-01520')->firstOrFail();
        $this->assertSame(['student'], $user->getRoleNames()->all());
        $this->assertFalse($user->can('add_teachers'));
    }

    public function test_posted_ids_for_other_records_are_ignored(): void
    {
        $existing = User::factory()->student()->create();

        $this->post(route('register.store'), $this->validData(['user_id' => $existing->id, 'id' => $existing->id]));

        $created = User::where('id_number', '2026-01520')->firstOrFail();
        $this->assertNotSame($existing->id, $created->id);
        $this->assertSame($created->id, $created->student->user_id);
        $this->assertSame(2, Student::count());
    }

    public function test_a_used_student_id_shows_the_message_and_creates_nothing(): void
    {
        User::factory()->student()->create(['id_number' => '2026-01520']);

        $this->post(route('register.store'), $this->validData())
            ->assertSessionHasErrors(['id_number' => 'This student ID is already used.']);

        $this->assertSame(1, User::where('id_number', '2026-01520')->count());
        $this->assertGuest();
    }

    public function test_every_error_message_says_what_to_do(): void
    {
        $this->post(route('register.store'), [])
            ->assertSessionHasErrors([
                'name' => 'Enter your full name.',
                'id_number' => 'Enter your student ID.',
                'course_id' => 'Choose a course.',
                'password' => 'Enter a password.',
            ]);

        $this->post(route('register.store'), $this->validData(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors(['password' => 'Use at least 8 characters.']);

        $this->post(route('register.store'), $this->validData(['password_confirmation' => 'different-1']))
            ->assertSessionHasErrors(['password' => 'The passwords don\'t match.']);

        $this->post(route('register.store'), $this->validData(['course_id' => 9999]))
            ->assertSessionHasErrors(['course_id' => 'Choose a course.']);

        $this->assertDatabaseCount('students', 0);
    }

    public function test_the_form_keeps_what_was_typed_but_never_the_password(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), $this->validData(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertRedirect(route('register'));

        $this->get(route('register'))
            ->assertSee('Ana Dela Rosa')
            ->assertSee('2026-01520')
            ->assertDontSee('short');
    }

    public function test_registering_gives_a_new_session_id(): void
    {
        $this->get(route('register'));
        $before = session()->getId();

        $this->post(route('register.store'), $this->validData());

        $this->assertNotSame($before, session()->getId());
    }

    public function test_the_eleventh_attempt_in_a_minute_is_refused(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post(route('register.store'), [])->assertRedirect();
        }

        $this->post(route('register.store'), $this->validData())->assertStatus(429);

        $this->assertDatabaseMissing('users', ['id_number' => '2026-01520']);
    }

    public function test_a_list_of_courses_is_refused_with_a_message_not_an_error(): void
    {
        $courseId = Course::query()->value('id');

        $this->post(route('register.store'), $this->validData(['course_id' => [$courseId]]))
            ->assertSessionHasErrors(['course_id' => 'Choose a course.']);

        $this->assertDatabaseMissing('users', ['id_number' => '2026-01520']);
    }

    public function test_two_registrations_of_the_same_id_at_once_give_the_used_message_not_an_error(): void
    {
        User::factory()->student()->create(['id_number' => '2026-01520']);

        // The form check passed for both people, so the second one reaches the database.
        try {
            app(StudentRegistration::class)->register([
                'name' => 'Ana Dela Rosa',
                'id_number' => '2026-01520',
                'password' => 'long-enough-1',
                'course_id' => Course::query()->value('id'),
            ]);
            $this->fail('The second account must be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame(['This student ID is already used.'], $exception->errors()['id_number']);
        }

        $this->assertSame(1, User::where('id_number', '2026-01520')->count());
    }

    public function test_the_user_and_student_are_saved_together_or_not_at_all(): void
    {
        try {
            app(StudentRegistration::class)->register([
                'name' => 'Ana Dela Rosa',
                'id_number' => '2026-01520',
                'password' => 'long-enough-1',
                'course_id' => 9999,
            ]);
            $this->fail('A missing course must stop the registration.');
        } catch (QueryException) {
            // Expected: the foreign key refuses the student.
        }

        $this->assertDatabaseMissing('users', ['id_number' => '2026-01520']);
    }

    public function test_signed_in_people_are_sent_home_and_the_page_needs_a_student(): void
    {
        $this->signInAsStudent();
        $this->get(route('register'))->assertRedirect();
        $this->post(route('register.store'), $this->validData())->assertRedirect();
        $this->assertDatabaseMissing('users', ['id_number' => '2026-01520']);

        $this->signInAsTeacher();
        $this->get(route('register.done'))->assertForbidden();
    }
}
