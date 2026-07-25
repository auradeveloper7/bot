<?php

namespace Tests;

use App\Models\PlatformCardToCardSetting;
use App\Models\Store;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function configureStoreCardDestination(
        Store $store,
        string $cardNumber = '6037991122334455',
        string $holderName = 'Store Card Holder',
        ?string $instructions = 'Transfer and upload receipt',
    ): Store {
        $store->forceFill([
            'card_to_card_number' => $cardNumber,
            'card_to_card_holder_name' => $holderName,
            'card_to_card_instructions' => $instructions,
        ])->save();

        return $store->refresh();
    }

    protected function configurePlatformCardDestination(
        string $cardNumber = '6219861020304050',
        string $holderName = 'Aura Platform',
        ?string $instructions = 'Subscription payment to Aura',
    ): PlatformCardToCardSetting {
        return PlatformCardToCardSetting::upsertDestination([
            'card_number' => $cardNumber,
            'card_holder_name' => $holderName,
            'instructions' => $instructions,
        ]);
    }
}
