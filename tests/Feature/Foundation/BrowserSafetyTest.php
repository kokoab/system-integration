<?php

namespace Tests\Feature\Foundation;

use Tests\TestCase;

class BrowserSafetyTest extends TestCase
{
    public function test_signed_in_pages_tell_the_browser_not_to_store_them(): void
    {
        $this->signInAsTeacher();

        $cacheControl = $this->get(route('subjects.index'))->headers->get('Cache-Control');

        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
    }

    public function test_a_wrong_method_gets_a_styled_page(): void
    {
        $this->signInAsStudent();

        $this->get('/sign-out')
            ->assertMethodNotAllowed()
            ->assertSee("This page can't be opened that way.")
            ->assertSee('Go to your main page');
    }

    public function test_signed_in_pages_have_a_skip_link(): void
    {
        $this->signInAsTeacher();

        $this->get(route('subjects.index'))
            ->assertSee('href="#main"', false)
            ->assertSee('id="main"', false);
    }
}
