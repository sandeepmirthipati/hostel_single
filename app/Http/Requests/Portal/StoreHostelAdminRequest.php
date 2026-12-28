<?php

namespace App\Http\Requests\Portal;

use App\Models\User;
use App\Services\SystemConfigurationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreHostelAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && (bool) $user->is_active
            && $user->hasRole(User::ROLE_SUPER_ADMIN);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'email' => Str::lower(trim((string) $this->input('email', ''))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:120', 'unique:users,email'],
            'password' => [
                'required',
                'string',
                'confirmed',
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
            'email.unique' => 'An account with this email address already exists.',
            'password.confirmed' => 'The password confirmation does not match.',
        ];
    }
}
