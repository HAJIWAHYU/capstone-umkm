<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        config(['app.name' => 'Capstone Project']);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Jajanan Mbk Len')
            ->assertDontSee('Capstone Project');
    }
}
