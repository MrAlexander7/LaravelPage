<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_catalog_article_controls_and_ip_fallback(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Unix_system')
            ->assertSee('images/banner.png', false)
            ->assertSee('images/OIP (4).jpg', false)
            ->assertSee('id="ip-display"', false)
            ->assertSee('class="control-panel"', false)
            ->assertSee('https://manjaro.org/', false)
            ->assertSee('https://ubuntu.com/', false)
            ->assertSee('https://archlinux.org/', false)
            ->assertSee('https://www.debian.org/', false)
            ->assertSee('https://fedoraproject.org/', false)
            ->assertSee('https://www.opensuse.org/', false)
            ->assertSee('https://www.centos.org/', false)
            ->assertSee('https://www.redhat.com/en/technologies/linux-platforms/enterprise-linux', false)
            ->assertDontSee('href="#"', false)
            ->assertDontSee('index.html', false);
    }

    public function test_secondary_pages_return_ok_and_use_shared_blade_layout(): void
    {
        foreach ([route('about'), route('contact.index'), route('login')] as $url) {
            $response = $this->get($url);

            $response->assertOk()
                ->assertSee('images/OIP (4).jpg', false)
                ->assertSee(route('home'), false)
                ->assertSee(route('about'), false)
                ->assertSee(route('contact.index'), false)
                ->assertSee(route('login'), false)
                ->assertDontSee('index.html', false)
                ->assertDontSee('about.html', false)
                ->assertDontSee('contact.html', false)
                ->assertDontSee('login.html', false);
        }
    }

    public function test_login_validates_empty_and_invalid_input(): void
    {
        $emptyResponse = $this->from(route('login'))->post(route('login.attempt'), []);

        $emptyResponse->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email', 'password']);

        $invalidResponse = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => 'not-an-email',
            'password' => '123',
        ]);

        $invalidResponse->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_login_flashes_demo_status_on_valid_payload(): void
    {
        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => 'student@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('login_status');
    }
}
