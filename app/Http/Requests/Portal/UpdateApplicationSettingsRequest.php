<?php

namespace App\Http\Requests\Portal;

use App\Models\User;
use App\Services\ApplicationSettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateApplicationSettingsRequest extends FormRequest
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
        foreach (ApplicationSettingsService::booleanKeys() as $boolKey) {
            if (!$this->has($boolKey)) {
                $normalized[$boolKey] = false;
            }
        }

        foreach ([
            'public_top_ribbon_text',
            'admission_closed_message',
            'public_banner_title',
            'public_banner_message',
            'notifications_enquiry_recipient_email',
        ] as $textKey) {
            if ($this->has($textKey) && is_string($this->input($textKey))) {
                $trimmed = trim($this->input($textKey));
                $normalized[$textKey] = $textKey === 'notifications_enquiry_recipient_email'
                    ? strtolower($trimmed)
                    : $trimmed;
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
        return ApplicationSettingsService::validationRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'public_top_ribbon_text.required' => 'Enter the public header utility ribbon text.',
            'public_top_ribbon_text.min' => 'The header utility ribbon text must be at least 3 characters.',
            'public_top_ribbon_text.max' => 'The header utility ribbon text may not exceed 120 characters.',
            'admission_closed_message.required' => 'Provide the visitor notice displayed when admission enquiries are paused.',
            'admission_closed_message.min' => 'The paused admission enquiry message must be at least 10 characters.',
            'admission_closed_message.max' => 'The paused admission enquiry message may not exceed 300 characters.',
            'public_banner_style.in' => 'Select a valid public notice banner style.',
            'public_banner_title.max' => 'The public notice banner heading may not exceed 80 characters.',
            'public_banner_message.max' => 'The public notice banner message may not exceed 280 characters.',
            'notifications_enquiry_recipient_email.email' => 'Enter a valid administrative email address for enquiry alert routing.',
            'notifications_enquiry_recipient_email.max' => 'The enquiry alert recipient email may not exceed 120 characters.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $unexpectedKeys = array_values(array_diff(
                $this->rawSubmittedKeys,
                ApplicationSettingsService::keys()
            ));

            if ($unexpectedKeys !== []) {
                $validator->errors()->add(
                    'application_settings',
                    'Unauthorized application setting parameter submitted. Only approved Application Settings fields are permitted.'
                );
            }

            if (filter_var($this->input('public_banner_enabled'), FILTER_VALIDATE_BOOLEAN)) {
                $title = trim((string) $this->input('public_banner_title', ''));
                $message = trim((string) $this->input('public_banner_message', ''));

                if ($title === '') {
                    $validator->errors()->add(
                        'public_banner_title',
                        'Enter a banner heading when the site-wide public notice banner is enabled.'
                    );
                }
                if ($message === '') {
                    $validator->errors()->add(
                        'public_banner_message',
                        'Enter a banner message when the site-wide public notice banner is enabled.'
                    );
                }
            }
        });
    }
}
