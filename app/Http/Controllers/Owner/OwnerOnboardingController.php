<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\OwnerStoreCreateRequest;
use App\Tenancy\StoreProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class OwnerOnboardingController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user?->ownedStore()->exists()) {
            return redirect()->route('owner.dashboard');
        }

        return Inertia::render('Owner/Onboarding', [
            'owner' => [
                'name' => $user?->name ?? '',
                'email' => $user?->email ?? '',
                'mobile' => $user?->mobile ?? null,
            ],
            'store_status' => 'not_created',
            'next_step' => 'create_store',
        ]);
    }

    public function store(
        OwnerStoreCreateRequest $request,
        StoreProvisioningService $provisioning,
    ): RedirectResponse {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        if ($user->ownedStore()->exists()) {
            return redirect()->route('owner.dashboard');
        }

        try {
            $store = $provisioning->createForOwner(
                $user,
                $request->storeName(),
                $request->storeSlug(),
            );
        } catch (InvalidArgumentException|RuntimeException $e) {
            throw ValidationException::withMessages([
                'name' => 'امکان ایجاد فروشگاه وجود ندارد. اگر از قبل فروشگاه دارید، دوباره تلاش نکنید.',
            ]);
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                'name' => 'ایجاد فروشگاه با خطا مواجه شد. لطفاً دوباره تلاش کنید.',
            ]);
        }

        $optional = $request->optionalProfileFields();
        if ($optional !== []) {
            $store->forceFill($optional)->save();
        }

        return redirect()->route('owner.dashboard');
    }
}
