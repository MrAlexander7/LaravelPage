<?php

namespace App\Http\Requests;

use App\Validators\ContactMessageValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach (['name', 'email', 'favorite_distro', 'message'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $trimmed[$field] = trim($value);
            }
        }

        if ($trimmed !== []) {
            $this->merge($trimmed);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ContactMessageValidator::rules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ContactMessageValidator::messages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ContactMessageValidator::attributes();
    }

    public function withValidator(Validator $validator): void
    {
        ContactMessageValidator::attachAfterHooks($validator);
    }
}
