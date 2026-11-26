<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_localhost_without_an_entry_domain_redirects_to_google(): void
    {
        $this->call('HEAD', 'http://localhost/')->assertRedirect('https://google.com');
    }

    public function test_unknown_public_paths_redirect_to_the_same_host_root(): void
    {
        $this->get('https://fiy77777.com/123123123123?ref=test')->assertStatus(302)
            ->assertHeader('Location', '/');
        $this->get('/uuuadmin-public/example')->assertStatus(302)->assertHeader('Location', '/');
    }

    public function test_unknown_admin_paths_return_not_found(): void
    {
        $this->get('/uuuadmin/unknown-test-path')->assertNotFound();
        $prefix = trim(config('admin.route.prefix'), '/');
        $this->get('/'.$prefix.'/unknown-test-path')->assertNotFound();
    }
}
