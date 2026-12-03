<?php

namespace Tests\Unit;

use App\Validators\ContactMessageValidator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ContactMessageValidatorTest extends TestCase
{
    /**
     * @return array<string, string>
     */
    private function validPayload(): array
    {
        return [
            'name' => 'Олег Петренко',
            'email' => 'oleh@example.com',
            'favorite_distro' => 'Debian',
            'message' => 'Дякую за добірку матеріалів про дистрибутиви Linux.',
        ];
    }

    public function test_valid_payload_passes_validation(): void
    {
        $validated = ContactMessageValidator::validate($this->validPayload());

        $this->assertSame('Олег Петренко', $validated['name']);
        $this->assertSame('Debian', $validated['favorite_distro']);
    }

    public function test_invalid_email_fails_validation(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = 'not-a-valid-email';

        $validator = ContactMessageValidator::make($payload);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
    }

    public function test_unsupported_distro_fails_validation(): void
    {
        $payload = $this->validPayload();
        $payload['favorite_distro'] = 'Windows 11';

        $validator = ContactMessageValidator::make($payload);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('favorite_distro', $validator->errors()->toArray());
    }

    public function test_short_message_fails_validation(): void
    {
        $payload = $this->validPayload();
        $payload['message'] = 'Коротко';

        $this->expectException(ValidationException::class);

        ContactMessageValidator::validate($payload);
    }

    public function test_symbol_only_and_repeated_character_messages_fail_on_message(): void
    {
        foreach (['!!!!!!!!!!!!', 'aaaaaaaaaaaa'] as $spamMessage) {
            $payload = $this->validPayload();
            $payload['message'] = $spamMessage;

            $validator = ContactMessageValidator::make($payload);

            $this->assertTrue($validator->fails());
            $this->assertArrayHasKey('message', $validator->errors()->toArray());
        }
    }
}
