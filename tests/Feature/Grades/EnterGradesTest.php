<?php

namespace Tests\Feature\Grades;

use App\Models\Enrollment;
use App\Models\Subject;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class EnterGradesTest extends TestCase
{
    private User $teacher;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = $this->signInAsTeacher();
        $this->subject = Subject::factory()->for($this->teacher, 'teacher')->create();
    }

    private function enroll(?string $grade = null, ?Subject $subject = null): Enrollment
    {
        $enrollment = Enrollment::factory()->for($subject ?? $this->subject)->create();

        if ($grade !== null) {
            $enrollment->forceFill(['grade' => $grade])->save();
        }

        return $enrollment;
    }

    /** @param  array<int|string, mixed>  $grades */
    private function save(array $grades, array $extra = [])
    {
        return $this->from(route('subjects.show', $this->subject))
            ->put(route('grades.update', $this->subject), ['grades' => $grades] + $extra);
    }

    public function test_filling_empty_grades_saves_at_once_without_a_dialog(): void
    {
        $first = $this->enroll();
        $second = $this->enroll();

        $this->save([$first->id => '1.75', $second->id => '2'])
            ->assertRedirect(route('subjects.show', $this->subject))
            ->assertSessionHas('status', 'Grades saved')
            ->assertSessionMissing('grade_changes');

        $this->assertSame('1.75', $first->fresh()->grade);
        $this->assertSame('2.00', $second->fresh()->grade);
    }

    public function test_a_grade_left_empty_stays_empty(): void
    {
        $enrollment = $this->enroll();

        $this->save([$enrollment->id => ''])->assertSessionHas('status', 'No changes to save');

        $this->assertNull($enrollment->fresh()->grade);
    }

    public function test_saving_nothing_new_says_so(): void
    {
        $enrollment = $this->enroll('1.50');

        $this->save([$enrollment->id => '1.5'])->assertSessionHas('status', 'No changes to save');

        $this->assertSame('1.50', $enrollment->fresh()->grade);
    }

    public function test_changing_a_posted_grade_without_confirmation_saves_nothing_and_opens_the_dialog(): void
    {
        $posted = $this->enroll('1.50');
        $posted->student->user->update(['name' => 'Zara Quimpo']);
        $empty = $this->enroll();

        $this->save([$posted->id => '1.75', $empty->id => '2.00'])
            ->assertRedirect(route('subjects.show', $this->subject))
            ->assertSessionHasInput('grades')
            ->assertSessionMissing('status');

        $this->assertSame('1.50', $posted->fresh()->grade);
        $this->assertNull($empty->fresh()->grade, 'Nothing is saved, not even the empty grades.');

        // The dialog comes after the form in the page, so only its own rows can satisfy this order.
        $this->followingRedirects()
            ->from(route('subjects.show', $this->subject))
            ->put(route('grades.update', $this->subject), ['grades' => [$posted->id => '1.75']])
            ->assertSeeInOrder(['id="confirm-grades"', '1 posted grade will change', 'Zara Quimpo', '1.50', '1.75'], false);
    }

    public function test_the_save_button_starts_enabled_only_when_typed_grades_are_waiting(): void
    {
        $posted = $this->enroll('1.50');

        $this->get(route('subjects.show', $this->subject))->assertDontSee('data-has-old-input', false);

        $this->followingRedirects()
            ->from(route('subjects.show', $this->subject))
            ->put(route('grades.update', $this->subject), ['grades' => [$posted->id => '1.75']])
            ->assertSee('data-has-old-input', false);
    }

    public function test_the_dialog_counts_every_changed_posted_grade(): void
    {
        $first = $this->enroll('1.50');
        $second = $this->enroll('2.00');

        $this->followingRedirects()
            ->from(route('subjects.show', $this->subject))
            ->put(route('grades.update', $this->subject), ['grades' => [$first->id => '1.75', $second->id => '1.25']])
            ->assertSee('2 posted grades will change');
    }

    public function test_changing_a_posted_grade_with_confirmation_saves_everything(): void
    {
        $posted = $this->enroll('1.50');
        $empty = $this->enroll();

        $this->save([$posted->id => '1.75', $empty->id => '2.00'], ['confirmed' => '1'])
            ->assertSessionHas('status', 'Grades saved');

        $this->assertSame('1.75', $posted->fresh()->grade);
        $this->assertSame('2.00', $empty->fresh()->grade);
    }

    public function test_an_unchanged_grade_stays_as_it_was_next_to_a_new_one(): void
    {
        $unchanged = $this->enroll('1.50');
        $changed = $this->enroll();

        $this->save([$unchanged->id => '1.50', $changed->id => '3'])->assertSessionHas('status', 'Grades saved');

        $this->assertSame('1.50', $unchanged->fresh()->grade);
        $this->assertSame('3.00', $changed->fresh()->grade);
    }

    public function test_a_failure_while_saving_rolls_back_the_grades_already_written(): void
    {
        $first = $this->enroll();
        $second = $this->enroll();
        // Whichever update runs second fails, so the order the service saves in doesn't matter.
        $updates = 0;
        Enrollment::updating(function () use (&$updates) {
            if (++$updates === 2) {
                throw new RuntimeException('Database went away');
            }
        });

        try {
            $this->withoutExceptionHandling()->save([$first->id => '1.25', $second->id => '2.00']);
            $this->fail('The second update should have failed.');
        } catch (RuntimeException) {
            // expected
        } finally {
            Enrollment::flushEventListeners();
        }

        $this->assertSame(2, $updates, 'Both grades were attempted.');
        $this->assertNull($first->fresh()->grade, 'The grade written before the failure is rolled back.');
        $this->assertNull($second->fresh()->grade);
    }

    public function test_a_posted_grade_cannot_be_cleared(): void
    {
        $posted = $this->enroll('1.50');
        $empty = $this->enroll();

        $this->save([$posted->id => '', $empty->id => '2.00'], ['confirmed' => '1'])
            ->assertSessionHasErrors(["grades.{$posted->id}" => "A posted grade can't be removed."])
            ->assertSessionHasInput('grades');

        $this->assertSame('1.50', $posted->fresh()->grade);
        $this->assertNull($empty->fresh()->grade, 'Nothing is saved when one grade is rejected.');
    }

    public function test_an_enrollment_of_another_subject_is_rejected_and_nothing_is_saved(): void
    {
        $mine = $this->enroll();
        $elsewhere = $this->enroll(subject: Subject::factory()->create());

        $this->save([$mine->id => '1.25', $elsewhere->id => '1.00'], ['confirmed' => '1'])
            ->assertSessionHasErrors('grades');

        $this->assertNull($mine->fresh()->grade);
        $this->assertNull($elsewhere->fresh()->grade);
    }

    public function test_an_enrollment_of_another_subject_of_the_same_teacher_is_rejected(): void
    {
        $mine = $this->enroll();
        $sibling = Subject::factory()->for($this->teacher, 'teacher')->create();
        $elsewhere = $this->enroll(subject: $sibling);

        $this->save([$mine->id => '1.25', $elsewhere->id => '1.00'], ['confirmed' => '1'])
            ->assertSessionHasErrors('grades');

        $this->assertNull($mine->fresh()->grade);
        $this->assertNull($elsewhere->fresh()->grade);
    }

    public function test_an_enrollment_that_does_not_exist_is_rejected(): void
    {
        $mine = $this->enroll();

        $this->save([$mine->id => '1.25', 999999 => '1.00'])->assertSessionHasErrors('grades');

        $this->assertNull($mine->fresh()->grade);
    }

    #[DataProvider('badGrades')]
    public function test_a_grade_outside_one_to_five_with_two_decimals_is_rejected(string $bad): void
    {
        $enrollment = $this->enroll();

        $this->save([$enrollment->id => $bad])
            ->assertSessionHasErrors(["grades.{$enrollment->id}" => '1.00 to 5.00']);

        $this->assertNull($enrollment->fresh()->grade);
    }

    /** @return array<string, array{string}> */
    public static function badGrades(): array
    {
        return ['too low' => ['0.50'], 'too high' => ['5.50'], 'letters' => ['abc'], 'three decimals' => ['1.234']];
    }

    public function test_an_enrollment_key_with_trailing_text_is_rejected(): void
    {
        $enrollment = $this->enroll();

        // MySQL reads "7abc" as 7, so the key must be refused before it reaches the query.
        $this->save(["{$enrollment->id}abc" => '1.00'])->assertSessionHasErrors('grades');

        $this->assertNull($enrollment->fresh()->grade);
    }

    public function test_the_edges_one_and_five_are_accepted(): void
    {
        $low = $this->enroll();
        $high = $this->enroll();

        $this->save([$low->id => '1', $high->id => '5.00'])->assertSessionHas('status', 'Grades saved');

        $this->assertSame('1.00', $low->fresh()->grade);
        $this->assertSame('5.00', $high->fresh()->grade);
    }

    public function test_grades_must_be_sent_as_a_list(): void
    {
        $this->put(route('grades.update', $this->subject), ['grades' => 'x'])->assertSessionHasErrors('grades');
        $this->put(route('grades.update', $this->subject))->assertSessionHasErrors('grades');
    }

    public function test_an_administrator_cannot_post_grades(): void
    {
        $enrollment = $this->enroll();
        $this->signInAsAdministrator();

        $this->put(route('grades.update', $this->subject), ['grades' => [$enrollment->id => '1.00']])->assertForbidden();

        $this->assertNull($enrollment->fresh()->grade);
    }

    public function test_a_student_cannot_post_grades(): void
    {
        $enrollment = $this->enroll();
        $this->signInAsStudent();

        $this->put(route('grades.update', $this->subject), ['grades' => [$enrollment->id => '1.00']])->assertForbidden();

        $this->assertNull($enrollment->fresh()->grade);
    }

    public function test_another_teacher_cannot_post_grades_to_this_subject(): void
    {
        $enrollment = $this->enroll();
        $this->signInAsTeacher();

        $this->put(route('grades.update', $this->subject), ['grades' => [$enrollment->id => '1.00']])->assertForbidden();

        $this->assertNull($enrollment->fresh()->grade);
    }
}
