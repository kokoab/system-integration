<?php

namespace Tests\Feature\People;

use App\Models\Subject;
use App\Models\User;
use App\Services\People\TeacherDirectory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeacherManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAsAdministrator();
    }

    /** @param array<string, mixed> $overrides */
    private function validData(array $overrides = []): array
    {
        return [
            'id_number' => 'T-2001',
            'name' => 'R. Delos Santos',
            'password' => 'temporary-pass-1',
            'password_confirmation' => 'temporary-pass-1',
            ...$overrides,
        ];
    }

    public function test_the_list_shows_only_teachers_with_their_subject_counts(): void
    {
        $teacher = User::factory()->teacher()->create(['name' => 'G. Abrenica', 'id_number' => 'T-1001']);
        Subject::factory()->count(2)->for($teacher, 'teacher')->create();
        User::factory()->student()->create(['name' => 'Lia Mercado']);

        $this->get(route('admin.teachers.index'))
            ->assertOk()
            ->assertSee('G. Abrenica')
            ->assertSee('T-1001')
            ->assertSee('Add teacher')
            ->assertDontSee('Lia Mercado')
            ->assertViewHas('teachers', fn ($teachers) => $teachers->first()->subjects_taught_count === 2);
    }

    public function test_the_list_pages_twenty_at_a_time_with_constant_queries(): void
    {
        User::factory()->teacher()->count(2)->create();
        // The first request also loads the permission cache, so measure the second.
        $this->get(route('admin.teachers.index'))->assertOk();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('admin.teachers.index'))->assertOk();
        $small = count(DB::getQueryLog());

        User::factory()->teacher()->count(23)->create();
        DB::flushQueryLog();
        $this->get(route('admin.teachers.index'))
            ->assertViewHas('teachers', fn ($teachers) => $teachers->count() === 20 && $teachers->total() === 25);

        $this->assertSame($small, count(DB::getQueryLog()));
    }

    public function test_a_page_past_the_end_does_not_say_there_are_no_teachers_or_add_a_second_primary_button(): void
    {
        User::factory()->teacher()->count(3)->create();

        $page = $this->get(route('admin.teachers.index', ['page' => 99]))
            ->assertOk()
            ->assertDontSee('No teachers yet')
            ->assertSee('No teachers on this page')
            ->assertSee('Go to the first page')
            ->getContent();

        $this->assertSame(1, substr_count($page, 'data-bs-toggle="modal"'));
    }

    public function test_the_empty_state_offers_adding_a_teacher(): void
    {
        $page = $this->get(route('admin.teachers.index'))->assertSee('No teachers yet')->getContent();

        $this->assertSame(1, substr_count($page, 'data-bs-toggle="modal"'));
    }

    public function test_adding_a_teacher_creates_a_teacher_who_can_sign_in(): void
    {
        $this->post(route('admin.teachers.store'), $this->validData())
            ->assertRedirect(route('admin.teachers.index'))
            ->assertSessionHas('status', 'Added R. Delos Santos.');

        $teacher = User::where('id_number', 'T-2001')->firstOrFail();
        $this->assertSame(['teacher'], $teacher->getRoleNames()->all());
        $this->assertNull($teacher->student);

        $this->post(route('sign-out'));
        $this->post(route('sign-in.store'), ['id_number' => 'T-2001', 'password' => 'temporary-pass-1']);
        $this->assertAuthenticatedAs($teacher);
    }

    public function test_there_is_no_way_to_create_an_administrator(): void
    {
        $this->post(route('admin.teachers.store'), $this->validData([
            'role' => 'administrator',
            'roles' => ['administrator'],
            'permissions' => ['add_teachers'],
        ]));

        $created = User::where('id_number', 'T-2001')->firstOrFail();
        $this->assertSame(['teacher'], $created->getRoleNames()->all());
        $this->assertFalse($created->can('add_teachers'));
    }

    public function test_a_used_employee_id_reopens_the_dialog_with_the_message_and_keeps_the_typing(): void
    {
        User::factory()->teacher()->create(['id_number' => 'T-2001']);

        $this->from(route('admin.teachers.index'))
            ->post(route('admin.teachers.store'), $this->validData())
            ->assertRedirect(route('admin.teachers.index'));

        // The message is read from the page, because checking the session first would use it up.
        $this->get(route('admin.teachers.index'))
            ->assertSee('data-open-on-load', false)
            ->assertSee('This employee ID is already used.')
            ->assertSee('R. Delos Santos')
            ->assertDontSee('temporary-pass-1');
        $this->assertSame(1, User::where('id_number', 'T-2001')->count());
    }

    public function test_the_employee_id_keeps_the_t_dash_four_digits_format(): void
    {
        foreach (['2026-09999', 'T-100', 'T-10011', 't-1001', 'E-1001', 'T-1001x'] as $badId) {
            $this->post(route('admin.teachers.store'), $this->validData(['id_number' => $badId]))
                ->assertSessionHasErrors(['id_number' => 'Use the format T-1001.']);
        }

        $this->assertSame(1, User::count());
    }

    public function test_the_dialog_shows_the_format_hint_and_the_password_label(): void
    {
        $this->get(route('admin.teachers.index'))
            ->assertSee('T, then 4 digits, for example T-1001')
            ->assertSee('>Password<', false)
            ->assertDontSee('Temporary password');
    }

    public function test_the_teacher_and_the_role_are_saved_together_or_not_at_all(): void
    {
        Role::where('name', 'teacher')->delete();

        try {
            app(TeacherDirectory::class)->add(['id_number' => 'T-2001', 'name' => 'R. Delos Santos', 'password' => 'temporary-pass-1']);
            $this->fail('A missing role must stop adding the teacher.');
        } catch (RoleDoesNotExist) {
            // Expected.
        }

        $this->assertDatabaseMissing('users', ['id_number' => 'T-2001']);
    }

    public function test_two_people_adding_the_same_id_at_once_give_the_used_message_not_an_error(): void
    {
        User::factory()->teacher()->create(['id_number' => 'T-2001']);

        // The form check passed for both, so the second add reaches the database.
        try {
            app(TeacherDirectory::class)->add(['id_number' => 'T-2001', 'name' => 'R. Delos Santos', 'password' => 'temporary-pass-1']);
            $this->fail('The second teacher must be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame(['This employee ID is already used.'], $exception->errors()['id_number']);
        }
    }

    public function test_a_used_student_id_cannot_be_used_for_a_teacher_either(): void
    {
        $student = User::factory()->student()->create();

        $this->post(route('admin.teachers.store'), $this->validData(['id_number' => $student->id_number]))
            ->assertSessionHasErrors('id_number');
    }

    public function test_every_error_message_says_what_to_do(): void
    {
        $this->post(route('admin.teachers.store'), [])
            ->assertSessionHasErrors([
                'id_number' => 'Enter the employee ID.',
                'name' => 'Enter the full name.',
                'password' => 'Enter a password.',
            ]);

        $this->post(route('admin.teachers.store'), $this->validData(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors(['password' => 'Use at least 8 characters.']);

        $this->post(route('admin.teachers.store'), $this->validData(['password_confirmation' => 'different-1']))
            ->assertSessionHasErrors(['password' => 'The passwords don\'t match.']);

        $this->assertDatabaseMissing('users', ['id_number' => 'T-2001']);
    }

    public function test_only_administrators_open_the_list_or_add_teachers(): void
    {
        foreach (['signInAsStudent', 'signInAsTeacher'] as $signIn) {
            $this->{$signIn}();
            $this->get(route('admin.teachers.index'))->assertForbidden();
            $this->post(route('admin.teachers.store'), $this->validData())->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['id_number' => 'T-2001']);
    }
}
