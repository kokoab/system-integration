<?php

namespace Tests\Feature\Profile;

use App\Models\Course;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    public function test_the_profile_shows_the_name_to_edit_and_the_read_only_details(): void
    {
        $student = $this->signInAsStudent();

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Full name')
            ->assertSee($student->name)
            ->assertSee($student->id_number)
            ->assertSee($student->student->course->name)
            ->assertSee('Save changes');
    }

    public function test_the_student_changes_their_name(): void
    {
        $student = $this->signInAsStudent();

        $this->put(route('profile.update'), ['name' => 'Lia Santos Mercado'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Profile saved.');

        $this->assertSame('Lia Santos Mercado', $student->fresh()->name);
        $this->get(route('profile.edit'))->assertSee('Profile saved.');
    }

    public function test_an_empty_or_too_long_name_is_refused_with_a_message(): void
    {
        $student = $this->signInAsStudent();
        $original = $student->name;

        $this->put(route('profile.update'), ['name' => ''])
            ->assertSessionHasErrors(['name' => 'Enter your full name.']);
        $this->put(route('profile.update'), ['name' => str_repeat('a', 101)])
            ->assertSessionHasErrors(['name' => 'Use 100 characters or fewer.']);

        $this->assertSame($original, $student->fresh()->name);
    }

    public function test_posting_other_fields_changes_nothing_but_the_name(): void
    {
        $student = $this->signInAsStudent();
        $otherCourse = Course::query()->where('id', '!=', $student->student->course_id)->firstOrFail();
        $before = $student->only('id_number', 'password');

        $this->put(route('profile.update'), [
            'name' => 'New Name',
            'id_number' => '9999-99999',
            'course_id' => $otherCourse->id,
            'role' => 'administrator',
            'password' => 'hijacked-1',
            'user_id' => 1,
        ])->assertSessionHasNoErrors();

        $fresh = $student->fresh();
        $this->assertSame('New Name', $fresh->name);
        $this->assertSame($before['id_number'], $fresh->id_number);
        $this->assertSame($before['password'], $fresh->password);
        $this->assertNotSame($otherCourse->id, $fresh->student->course_id);
        $this->assertSame(['student'], $fresh->getRoleNames()->all());
    }
}
