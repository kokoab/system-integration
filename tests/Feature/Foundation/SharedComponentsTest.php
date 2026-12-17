<?php

namespace Tests\Feature\Foundation;

use App\Models\Course;
use App\Models\User;
use App\Support\SearchTerm;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class SharedComponentsTest extends TestCase
{
    public function test_search_ignores_a_crafted_array_in_the_url(): void
    {
        request()->query->set('search', ['x']);

        $this->blade('<x-search label="Search students" />')
            ->assertSee('Search students')
            ->assertSee('value=""', false);
    }

    public function test_search_keeps_the_typed_term(): void
    {
        request()->query->set('search', 'Mercado');

        $this->blade('<x-search label="Search students" />')->assertSee('value="Mercado"', false);
    }

    public function test_fields_ignore_a_crafted_array_in_old_input(): void
    {
        request()->setLaravelSession(app('session.store'));
        session()->flash('_old_input', ['join_code' => ['x'], 'course_id' => ['1']]);
        view()->share('errors', new ViewErrorBag);

        $this->blade('<x-field label="Join code" name="join_code" /><x-select label="Course" name="course_id" :options="[1 => \'BSIT\']" />')
            ->assertSee('Join code')
            ->assertSee('value=""', false);
    }

    public function test_search_in_filter_mode_stays_on_the_page(): void
    {
        $this->blade('<x-search label="Search students" filter />')
            ->assertSee('data-filter', false)
            ->assertDontSee('<form', false);
    }

    public function test_an_open_dialog_also_shows_without_javascript(): void
    {
        $this->blade('<x-dialog id="d" title="2 posted grades will change" icon="pencil" open>Body</x-dialog>')
            ->assertSee('data-open-on-load', false)
            ->assertSee('<noscript>', false);

        $this->blade('<x-dialog id="d" title="Join a subject" icon="key-round">Body</x-dialog>')
            ->assertDontSee('<noscript>', false);
    }

    public function test_the_search_term_is_trimmed_text_or_nothing(): void
    {
        $this->assertSame('Mercado', SearchTerm::from(Request::create('/', 'GET', ['search' => '  Mercado '])));
        $this->assertSame('', SearchTerm::from(Request::create('/', 'GET', ['search' => ['x']])));
        $this->assertSame('', SearchTerm::from(Request::create('/')));
    }

    public function test_search_patterns_treat_percent_and_underscore_as_text(): void
    {
        $this->assertSame('%50\\%\\_off%', SearchTerm::contains('50%_off'));
    }

    public function test_where_contains_matches_percent_literally(): void
    {
        User::factory()->create(['name' => '50% Club']);
        User::factory()->create(['name' => 'Fifty Club']);

        $names = SearchTerm::whereContains(User::query(), 'name', '50%')->pluck('name')->all();

        $this->assertSame(['50% Club'], $names);
    }

    public function test_a_row_link_makes_the_row_open_its_page(): void
    {
        $this->blade('<x-row-link href="/admin/students/1/edit">Lia Mercado</x-row-link>')
            ->assertSee('class="row-link stretched-link"', false)
            ->assertSee('Lia Mercado');
    }

    public function test_a_phone_detail_shows_only_on_small_screens(): void
    {
        $this->blade('<x-person name="Lia Mercado" phone-detail="2026-01458" />')
            ->assertSee('class="person-detail d-md-none"', false)
            ->assertSee('2026-01458');
    }

    public function test_course_options_list_every_course_in_order(): void
    {
        $this->assertSame(
            ['BS Information Technology', 'Bachelor of Secondary Education', 'Bachelor of Elementary Education', 'BS Tourism Management'],
            array_values(Course::options()),
        );
    }

    public function test_paging_keeps_the_search_term(): void
    {
        request()->query->set('search', 'Mercado');
        $paginator = new LengthAwarePaginator(range(1, 20), 121, 20, 1, ['path' => '/admin/students']);

        $this->blade('<x-paging :paginator="$paginator" />', ['paginator' => $paginator])
            ->assertSee('1 to 20 of 121')
            ->assertSee('search=Mercado', false);
    }

    public function test_a_grade_shows_not_yet_until_posted(): void
    {
        $this->blade('<x-grade :value="null" />')->assertSee('Not yet');
        $this->blade('<x-grade value="1.5" />')->assertSee('1.50');
    }

    public function test_an_edited_grade_shows_the_old_one_and_the_reason(): void
    {
        request()->setLaravelSession(app('session.store'));
        session()->flash('_old_input', ['grades' => [7 => '0.50']]);
        $errors = new ViewErrorBag;
        $errors->put('default', new MessageBag(['grades.7' => '1.00 to 5.00']));
        view()->share('errors', $errors);

        $this->blade('<x-grade-input name="grades[7]" original="1.75" label="Grade for Lia Mercado" />')
            ->assertSee('is-edited', false)
            ->assertSee('value="0.50"', false)
            ->assertSee('1.75')
            ->assertSee('1.00 to 5.00');
    }
}
