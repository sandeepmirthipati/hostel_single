<?php

namespace App\Http\Requests\Auth;

use App\Services\SystemConfigurationService;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (bool) $this->user()->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                app(SystemConfigurationService::class)->passwordRule(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.current_password' => 'Your current password does not match our records.',
            'password.different' => 'Your new password must be different from your current password.',
            'password.confirmed' => 'The new password confirmation does not match.',
        ];
    }
}
