<?php

namespace App\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;

class PlatformCardToCardSettingsUpdateRequest extends FormRequest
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
            'card_to_card_number' => ['required', 'string', 'max:32'],
            'card_to_card_holder_name' => ['required', 'string', 'max:120'],
            'card_to_card_instructions' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
