<?php

namespace App\Storefront;

use App\Enums\Role;
use App\Models\User;
use App\Telegram\MiniApp\TelegramWebAppUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Link or create a Customer user from validated Telegram WebApp user data only.
 */
final class TelegramCustomerIdentityService
{
    public function findOrCreate(TelegramWebAppUser $telegramUser): User
    {
        if ($telegramUser->id <= 0) {
            throw new RuntimeException('Invalid Telegram user.');
        }

        return DB::transaction(function () use ($telegramUser): User {
            $existing = User::query()
                ->where('telegram_user_id', $telegramUser->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if (! $existing->hasRole(Role::Customer)) {
                    throw new RuntimeException('Telegram identity is not a storefront customer.');
                }
                $existing->name = $this->displayName($telegramUser);
                $existing->save();

                return $existing->refresh();
            }

            $user = User::query()->create([
                'name' => $this->displayName($telegramUser),
                'email' => 'tg'.$telegramUser->id.'@users.telegram.local',
                'password' => Hash::make(Str::random(40)),
                'telegram_user_id' => $telegramUser->id,
                'email_verified_at' => now(),
            ]);
            $user->role = Role::Customer;
            $user->save();

            return $user->refresh();
        });
    }

    private function displayName(TelegramWebAppUser $user): string
    {
        $parts = array_filter([$user->firstName, $user->lastName], fn (?string $p) => $p !== null && trim($p) !== '');
        if ($parts !== []) {
            return mb_substr(implode(' ', $parts), 0, 120);
        }
        if ($user->username !== null && trim($user->username) !== '') {
            return mb_substr('@'.$user->username, 0, 120);
        }

        return 'Telegram Customer';
    }
}
