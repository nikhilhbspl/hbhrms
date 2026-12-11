<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        Company::create([
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-technologies',
            'official_email' => 'admin@highbrowhr.com',
        ]);

        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }
}
