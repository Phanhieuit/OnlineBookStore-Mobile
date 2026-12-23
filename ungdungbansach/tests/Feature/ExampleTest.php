<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_to_admin_and_login_page_loads(): void
    {
        $this->get('/')->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.login'))->assertOk()->assertSee('OnlineBookStore Admin');
    }
}
