<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_localhost_without_an_entry_domain_redirects_to_google(): void
    {
        $this->call('HEAD', 'http://localhost/')->assertRedirect('https://google.com');
    }
}
