<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactMessageFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_renders_form_and_empty_state_when_no_messages_exist(): void
    {
        $response = $this->get(route('contact.index'));

        $response->assertOk()
            ->assertSee('id="contact-form"', false)
            ->assertSee('id="latest-messages-list"', false)
            ->assertSee('Повідомлень поки що немає.')
            ->assertDontSee('id="submitted-result"', false);
    }

    public function test_valid_post_persists_message_and_renders_submitted_result_and_latest_list(): void
    {
        $payload = [
            'name' => '  Марія Ткаченко  ',
            'email' => 'maria@example.com',
            'favorite_distro' => 'Arch Linux',
            'message' => '  Підкажіть, чи плануєте додати розділ про налаштування systemd?  ',
        ];

        $response = $this->from(route('contact.index'))
            ->post(route('contact.store'), $payload);

        $response->assertRedirect(route('contact.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('submitted_message_id');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Марія Ткаченко',
            'email' => 'maria@example.com',
            'favorite_distro' => 'Arch Linux',
            'message' => 'Підкажіть, чи плануєте додати розділ про налаштування systemd?',
        ]);

        $page = $this->get(route('contact.index'));
        $content = $page->getContent();

        $page->assertOk()
            ->assertSee('id="submitted-result"', false)
            ->assertSee('Марія Ткаченко')
            ->assertSee('maria@example.com')
            ->assertSee('Arch Linux')
            ->assertSee('Підкажіть, чи плануєте додати розділ про налаштування systemd?');

        $this->assertIsString($content);
        $this->assertStringContainsString('id="latest-messages-list"', $content);
        $this->assertSame(1, substr_count($content, 'class="latest-message-item"'));
    }

    public function test_invalid_post_fails_validation_for_all_fields_and_creates_no_rows(): void
    {
        $response = $this->from(route('contact.index'))
            ->post(route('contact.store'), [
                'name' => 'А',
                'email' => 'invalid-email',
                'favorite_distro' => 'UnknownOS',
                'message' => '!!!!!!!!!!!!',
            ]);

        $response->assertRedirect(route('contact.index'))
            ->assertSessionHasErrors(['name', 'email', 'favorite_distro', 'message']);

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_contact_page_renders_exact_ten_newest_messages(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            ContactMessage::query()->create([
                'name' => sprintf('Користувач #%02d', $i),
                'email' => "user{$i}@example.com",
                'favorite_distro' => 'Ubuntu',
                'message' => sprintf('Тестове повідомлення #%02d про використання Ubuntu на сервері.', $i),
                'ip_address' => '127.0.0.1',
            ]);
        }

        $response = $this->get(route('contact.index'));
        $content = $response->getContent();

        $response->assertOk();
        $this->assertIsString($content);
        $this->assertSame(10, substr_count($content, 'class="latest-message-item"'));

        $expectedOrder = array_map(
            static fn (int $i): string => sprintf('Користувач #%02d', $i),
            range(12, 3)
        );

        $response->assertSeeInOrder($expectedOrder)
            ->assertDontSee('Користувач #01')
            ->assertDontSee('Користувач #02');
    }
}
