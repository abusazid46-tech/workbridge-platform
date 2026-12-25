<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_public_website_pages_load_successfully(): void
    {
        $this->seedCore();

        $routes = [
            '/',
            '/jobs',
            '/workers',
            '/service-categories',
            '/about-us',
            '/how-it-works',
            '/for-employers',
            '/for-job-seekers',
            '/for-workers',
            '/contact-us',
            '/faq',
            '/privacy-policy',
            '/terms-and-conditions',
            '/refund-cancellation-policy',
        ];

        foreach ($routes as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_contact_form_persists_message(): void
    {
        $this->seedCore();

        $response = $this->post('/contact-us', [
            'name' => 'Arup Das',
            'email' => 'arup@example.test',
            'phone' => '9988776655',
            'subject' => 'Verification Query',
            'message' => 'How long does worker verification take?',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('contact_messages', [
            'email' => 'arup@example.test',
            'subject' => 'Verification Query',
        ]);
    }
}
