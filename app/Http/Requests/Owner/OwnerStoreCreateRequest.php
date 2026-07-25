<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class OwnerStoreCreateRequest extends FormRequest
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
            'support_phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+\s()-]{0,32}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'نام فروشگاه الزامی است.',
            'name.max' => 'نام فروشگاه نباید بیشتر از ۱۲۰ کاراکتر باشد.',
            'slug.alpha_dash' => 'اسلاگ فقط می‌تواند شامل حروف لاتین، عدد، خط تیره و زیرخط باشد.',
            'slug.max' => 'اسلاگ نباید بیشتر از ۱۲۰ کاراکتر باشد.',
            'description.max' => 'توضیح کوتاه نباید بیشتر از ۵۰۰۰ کاراکتر باشد.',
            'support_phone.regex' => 'فرمت شماره پشتیبانی معتبر نیست.',
            'support_phone.max' => 'شماره پشتیبانی نباید بیشتر از ۳۲ کاراکتر باشد.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'نام فروشگاه',
            'slug' => 'اسلاگ',
            'description' => 'توضیح کوتاه',
            'support_phone' => 'شماره پشتیبانی',
        ];
    }

    public function storeName(): string
    {
        return trim($this->string('name')->toString());
    }

    public function storeSlug(): ?string
    {
        if (! $this->filled('slug')) {
            return null;
        }

        $slug = trim($this->string('slug')->toString());

        return $slug === '' ? null : $slug;
    }

    /**
     * Optional profile fields already present on stores (no schema change).
     *
     * @return array{description?: string|null, support_phone?: string|null}
     */
    public function optionalProfileFields(): array
    {
        $fields = [];

        if ($this->exists('description')) {
            $description = trim($this->string('description')->toString());
            $fields['description'] = $description === '' ? null : $description;
        }

        if ($this->exists('support_phone')) {
            $phone = trim($this->string('support_phone')->toString());
            $fields['support_phone'] = $phone === '' ? null : $phone;
        }

        return $fields;
    }
}
