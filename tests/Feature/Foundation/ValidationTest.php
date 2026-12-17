<?php

namespace Tests\Feature\Foundation;

use App\Models\Course;
use App\Models\Subject;
use App\Models\User;
use App\Support\SearchTerm;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Field limits and formats across every form: names, passwords, subject codes and titles,
 * join codes and search. Each limit matches its database column.
 */
class ValidationTest extends TestCase
{
    private function registration(array $overrides = []): array
    {
        return [
            'name' => 'Lia Mercado',
            'id_number' => '2026-01520',
            'course_id' => Course::query()->value('id'),
            'password' => 'demo-password',
            'password_confirmation' => 'demo-password',
            ...$overrides,
        ];
    }

    public function test_real_names_are_accepted_and_their_spaces_tidied(): void
    {
        $this->post(route('register.store'), $this->registration(['name' => "  Ma. Cristina   O'Brien-Santos Ñuñez "]))
            ->assertRedirect(route('register.done'));

        $this->assertDatabaseHas('users', ['id_number' => '2026-01520', 'name' => "Ma. Cristina O'Brien-Santos Ñuñez"]);
    }

    public function test_names_that_are_too_short_too_long_or_not_names_are_refused(): void
    {
        $cases = [
            'L' => 'Use at least 2 characters.',
            str_repeat('a', 101) => 'Use 100 characters or fewer.',
            'Lia 2nd' => 'Use letters, spaces, hyphens, apostrophes and periods only.',
            '<b>Lia</b>' => 'Use letters, spaces, hyphens, apostrophes and periods only.',
            '-Lia' => 'Use letters, spaces, hyphens, apostrophes and periods only.',
            '   ' => 'Enter your full name.',
        ];

        foreach ($cases as $name => $message) {
            $this->post(route('register.store'), $this->registration(['name' => $name]))
                ->assertSessionHasErrors(['name' => $message]);
        }

        $this->assertDatabaseMissing('users', ['id_number' => '2026-01520']);
    }

    public function test_exactly_100_characters_is_allowed(): void
    {
        $this->post(route('register.store'), $this->registration(['name' => str_repeat('a', 100)]))
            ->assertSessionHasNoErrors();
    }

    public function test_every_form_that_saves_a_name_uses_the_same_rules(): void
    {
        $tooLong = str_repeat('a', 101);

        $this->signInAsStudent();
        $this->put(route('profile.update'), ['name' => $tooLong])->assertSessionHasErrors(['name' => 'Use 100 characters or fewer.']);

        $this->signInAsAdministrator();
        $student = User::factory()->student()->create()->student;
        $this->put(route('admin.students.update', $student), ['name' => 'R2-D2', 'id_number' => $student->user->id_number, 'course_id' => $student->course_id])
            ->assertSessionHasErrors(['name' => 'Use letters, spaces, hyphens, apostrophes and periods only.']);
        $this->post(route('admin.teachers.store'), ['id_number' => 'T-1234', 'name' => $tooLong, 'password' => 'demo-password', 'password_confirmation' => 'demo-password'])
            ->assertSessionHasErrors(['name' => 'Use 100 characters or fewer.']);
    }

    public function test_passwords_longer_than_72_characters_are_refused(): void
    {
        $long = str_repeat('a', 73);

        $this->post(route('register.store'), $this->registration(['password' => $long, 'password_confirmation' => $long]))
            ->assertSessionHasErrors(['password' => 'Use 72 characters or fewer.']);

        $this->post(route('sign-in.store'), ['id_number' => '2026-01458', 'password' => $long])
            ->assertSessionHasErrors(['password' => 'Use 72 characters or fewer.']);
    }

    public function test_subject_codes_follow_the_class_list_format_and_are_tidied(): void
    {
        $teacher = $this->signInAsTeacher();

        foreach (['IT221', 'it 221', 'Networking', '221', 'IT-221', str_repeat('A', 21)] as $code) {
            $expected = in_array($code, ['IT221', 'it 221'], true) ? null : 'code';
            $response = $this->post(route('subjects.store'), ['code' => $code, 'title' => 'Networking 1']);
            $expected ? $response->assertSessionHasErrors($expected) : $response->assertSessionHasNoErrors();
        }

        $this->assertSame(['IT 221', 'IT 221'], $teacher->subjectsTaught()->pluck('code')->all());
    }

    public function test_subject_titles_need_3_to_150_characters(): void
    {
        $this->signInAsTeacher();

        $this->post(route('subjects.store'), ['code' => 'IT 221', 'title' => 'IT'])->assertSessionHasErrors(['title' => 'Use at least 3 characters.']);
        $this->post(route('subjects.store'), ['code' => 'IT 221', 'title' => str_repeat('a', 151)])->assertSessionHasErrors(['title' => 'A subject title has up to 150 characters.']);
        $this->post(route('subjects.store'), ['code' => 'IT 221', 'title' => str_repeat('a', 150)])->assertSessionHasNoErrors();
    }

    public function test_join_codes_with_characters_outside_the_alphabet_are_refused(): void
    {
        $student = $this->signInAsStudent()->student;
        // Even if a subject somehow had such a code, the rule refuses it before any lookup.
        Subject::factory()->create(['join_code' => 'K7P2Q0']);

        foreach (['K7P2Q0', 'K7P2QI', 'K7P-QX', 'K7P2QXX'] as $code) {
            $this->post(route('my-subjects.store'), ['join_code' => $code])->assertSessionHasErrors('join_code');
        }

        $this->assertSame(0, $student->enrollments()->count());
    }

    public function test_a_very_long_search_is_cut_not_an_error(): void
    {
        $this->signInAsAdministrator();

        $this->get(route('admin.students.index', ['search' => str_repeat('a', 5000)]))->assertOk();
        $this->get(route('admin.subjects.index', ['search' => str_repeat('a', 5000)]))->assertOk();
        $this->assertSame(100, mb_strlen(SearchTerm::from(Request::create('/', 'GET', ['search' => str_repeat('a', 5000)]))));
    }

    public function test_the_browser_stops_typing_at_each_limit(): void
    {
        $this->get(route('register'))
            ->assertSee('maxlength="100"', false)
            ->assertSee('maxlength="10"', false)
            ->assertSee('maxlength="72"', false);
    }
}
