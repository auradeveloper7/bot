<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformCardToCardSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'card_number',
        'card_holder_name',
        'instructions',
    ];

    public static function current(): ?self
    {
        return self::query()->orderBy('id')->first();
    }

    /**
     * @param  array{card_number: string, card_holder_name: string, instructions: string|null}  $input
     */
    public static function upsertDestination(array $input): self
    {
        $row = self::current();
        if ($row === null) {
            return self::query()->create($input);
        }

        $row->fill($input);
        $row->save();

        return $row->refresh();
    }

    /**
     * @return array{card_number: string|null, card_holder_name: string|null, instructions: string|null, configured: bool}
     */
    public function toAdminPayload(): array
    {
        return [
            'card_number' => $this->card_number,
            'card_holder_name' => $this->card_holder_name,
            'instructions' => $this->instructions,
            'configured' => true,
        ];
    }
}
