<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_home_page_is_publicly_accessible(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Training Institute Management System');
        $response->assertSee('Login');
        $response->assertSee('Register');
    }
}
