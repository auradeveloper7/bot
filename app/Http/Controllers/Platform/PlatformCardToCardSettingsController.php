<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\PlatformCardToCardSettingsUpdateRequest;
use App\Models\Payment;
use App\Models\PlatformCardToCardSetting;
use App\Payments\CardToCardDestination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlatformCardToCardSettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        $this->authorize('reviewAny', Payment::class);

        $current = PlatformCardToCardSetting::current();

        return Inertia::render('Platform/CardToCardSettings', [
            'destination' => $current?->toAdminPayload() ?? [
                'card_number' => null,
                'card_holder_name' => null,
                'instructions' => null,
                'configured' => false,
            ],
            'status' => session('status'),
        ]);
    }

    public function update(PlatformCardToCardSettingsUpdateRequest $request): RedirectResponse
    {
        $this->authorize('reviewAny', Payment::class);

        $normalized = CardToCardDestination::normalizeWritableInput(
            $request->validated('card_to_card_number'),
            $request->validated('card_to_card_holder_name'),
            $request->validated('card_to_card_instructions'),
            required: true,
        );

        PlatformCardToCardSetting::upsertDestination([
            'card_number' => $normalized['card_number'],
            'card_holder_name' => $normalized['card_holder_name'],
            'instructions' => $normalized['instructions'],
        ]);

        return redirect()
            ->route('platform.card-to-card.edit')
            ->with('status', 'Aura card-to-card destination saved.');
    }
}
