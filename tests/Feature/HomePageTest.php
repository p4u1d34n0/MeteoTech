<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_shows_the_brand(): void
    {
        $this->withoutVite()->get('/')
            ->assertOk()
            ->assertSee('MeteoTech')
            ->assertSee('Weather thru Technology');
    }

    public function test_fonts_are_self_hosted(): void
    {
        $this->withoutVite()->get('/')->assertDontSee('fonts.googleapis.com');
    }
}
