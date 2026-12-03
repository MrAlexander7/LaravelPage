<?php

namespace App\Validators;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidationValidator;

class ContactMessageValidator
{
    public const ALLOWED_DISTROS = [
        'Debian',
        'Ubuntu',
        'Arch Linux',
        'Fedora',
        'Manjaro',
        'openSUSE',
        'CentOS',
        'Red Hat Enterprise Linux',
        'FreeBSD',
        'Інший',
    ];

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:150'],
            'favorite_distro' => ['required', 'string', Rule::in(self::ALLOWED_DISTROS)],
            'message' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'required' => 'Поле «:attribute» обов\'язкове для заповнення.',
            'string' => 'Поле «:attribute» має містити текст.',
            'name.min' => 'Ім\'я має містити щонайменше :min символи.',
            'name.max' => 'Ім\'я не може перевищувати :max символів.',
            'email.email' => 'Вкажіть коректну електронну адресу.',
            'email.max' => 'Електронна адреса не може перевищувати :max символів.',
            'favorite_distro.in' => 'Оберіть дистрибутив із запропонованого списку.',
            'message.min' => 'Повідомлення має містити щонайменше :min символів.',
            'message.max' => 'Повідомлення не може перевищувати :max символів.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'name' => 'ім\'я',
            'email' => 'електронна пошта',
            'favorite_distro' => 'улюблений дистрибутив',
            'message' => 'повідомлення',
        ];
    }

    public static function attachAfterHooks(ValidationValidator $validator): void
    {
        $validator->after(function (ValidationValidator $validator): void {
            if ($validator->errors()->has('message')) {
                return;
            }

            $message = $validator->getData()['message'] ?? null;
            if (! is_string($message)) {
                return;
            }

            preg_match_all('/\p{L}/u', $message, $matches);
            $distinctLetters = array_unique(array_map(
                static fn (string $letter): string => mb_strtolower($letter, 'UTF-8'),
                $matches[0] ?? []
            ));

            if (count($distinctLetters) < 3) {
                $validator->errors()->add(
                    'message',
                    'Повідомлення має містити змістовний текст (щонайменше 3 різні літери).'
                );
            }
        });
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function make(array $data): ValidationValidator
    {
        $validator = Validator::make(
            $data,
            self::rules(),
            self::messages(),
            self::attributes()
        );

        self::attachAfterHooks($validator);

        return $validator;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function validate(array $data): array
    {
        return self::make($data)->validate();
    }
}
