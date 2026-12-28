<?php

namespace App\Http\Requests\Portal;

use App\Models\User;
use App\Services\AuditLogQueryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuditLogFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && (bool) $user->is_active
            && $user->hasRole(User::ROLE_SUPER_ADMIN);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', Rule::in(array_merge(['all'], AuditLogQueryService::categoryKeys()))],
            'action' => ['nullable', 'string', Rule::in(array_merge(['all'], AuditLogQueryService::knownActions()))],
            'actor_id' => ['nullable', 'string', 'regex:/^(all|system|\d{1,18})$/'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.in' => 'Select a valid audit event category.',
            'action.in' => 'Select a valid audit event action.',
            'actor_id.regex' => 'Select a valid actor filter option.',
            'date_from.date_format' => 'Enter the start date in YYYY-MM-DD format.',
            'date_to.date_format' => 'Enter the end date in YYYY-MM-DD format.',
            'date_to.after_or_equal' => 'End date must be on or after the start date.',
        ];
    }

    /**
     * @return array{search: string, category: string, action: string, actor_id: string, date_from: string, date_to: string}
     */
    public function normalizedFilters(): array
    {
        $validated = $this->validated();

        return [
            'search' => trim((string) ($validated['search'] ?? '')),
            'category' => (string) ($validated['category'] ?? 'all'),
            'action' => (string) ($validated['action'] ?? 'all'),
            'actor_id' => (string) ($validated['actor_id'] ?? 'all'),
            'date_from' => (string) ($validated['date_from'] ?? ''),
            'date_to' => (string) ($validated['date_to'] ?? ''),
        ];
    }
}
