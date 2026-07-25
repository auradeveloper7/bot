<?php

namespace App\Http\Requests\Platform;

use App\Enums\BillingPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlatformPlanUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'alpha_dash'],
            'description' => ['nullable', 'string', 'max:5000'],
            'billing_period' => ['required', Rule::enum(BillingPeriod::class)],
            'price_minor' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'feature_keys' => ['nullable', 'array'],
            'feature_keys.*' => ['string', 'max:128'],
            'rule_keys' => ['nullable', 'array'],
            'rule_keys.*' => ['string', 'max:128'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function planInput(): array
    {
        $featureKeys = $this->input('feature_keys', []);
        $ruleKeys = $this->input('rule_keys', []);

        if (! is_array($featureKeys)) {
            $featureKeys = [];
        }
        if (! is_array($ruleKeys)) {
            $ruleKeys = [];
        }

        $input = [
            'name' => $this->input('name'),
            'description' => $this->input('description'),
            'billing_period' => $this->input('billing_period'),
            'price_minor' => (int) $this->input('price_minor'),
            'currency' => strtoupper((string) $this->input('currency')),
            'trial_days' => (int) $this->input('trial_days'),
            'configuration' => [
                'schema_version' => 1,
                'feature_keys' => array_values($featureKeys),
                'rule_keys' => array_values($ruleKeys),
            ],
        ];

        if ($this->filled('slug')) {
            $input['slug'] = $this->input('slug');
        }

        if ($this->exists('sort_order')) {
            $input['sort_order'] = (int) $this->input('sort_order', 0);
        }

        return $input;
    }
}
