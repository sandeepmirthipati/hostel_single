<?php

namespace App\Http\Requests\Portal;

use App\Models\User;
use App\Services\SystemConfigurationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSystemConfigurationRequest extends FormRequest
{
    /**
     * Raw submitted keys captured prior to boolean normalization so unknown keys are never masked.
     *
     * @var list<string>
     */
    private array $rawSubmittedKeys = [];

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->is_active
            && $user->hasRole(User::ROLE_SUPER_ADMIN);
    }

    protected function prepareForValidation(): void
    {
        $this->rawSubmittedKeys = array_keys($this->except(['_token', '_method']));

        $normalized = [];
        foreach (SystemConfigurationService::booleanKeys() as $boolKey) {
            if (!$this->has($boolKey)) {
                $normalized[$boolKey] = false;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return SystemConfigurationService::validationRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_session.regex' => 'Enter the academic session in YYYY-YYYY format (for example, 2026-2027).',
            'timezone_display.in' => 'Select a valid IANA display timezone.',
            'date_format.in' => 'Select one of the supported date display formats.',
            'time_format.in' => 'Select one of the supported time display formats.',
            'admin_per_page.in' => 'Directory pagination must be 10, 15, 25, or 50 records per page.',
            'password_min_length.between' => 'Minimum password length must be between 8 and 32 characters.',
            'login_max_attempts.between' => 'Maximum login attempts must be between 3 and 10.',
            'login_lockout_seconds.between' => 'Login lockout duration must be between 30 and 900 seconds.',
            'password_reset_expire_minutes.between' => 'Password-reset token expiry must be between 15 and 120 minutes.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $unexpectedKeys = array_values(array_diff(
                $this->rawSubmittedKeys,
                SystemConfigurationService::keys()
            ));

            if ($unexpectedKeys !== []) {
                $validator->errors()->add(
                    'configuration',
                    'Unauthorized configuration parameter submitted. Only approved system configuration fields are permitted.'
                );
            }
        });
    }
}
