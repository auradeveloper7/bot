<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSettingsUpdateRequest;
use App\Tenancy\StoreSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreSettingsController extends Controller
{
    public function __construct(
        private readonly StoreSettingsService $settings,
    ) {}

    public function edit(Request $request): Response
    {
        $store = $this->settings->resolveCurrentStore($request->user());
        $this->authorize('updateSettings', $store);

        return Inertia::render('Store/Settings', [
            'store' => $this->settings->toSettingsPayload($store),
            'canEditSensitive' => $request->user()->can('updateSensitiveSettings', $store),
            'status' => session('status'),
        ]);
    }

    public function update(StoreSettingsUpdateRequest $request): RedirectResponse
    {
        $store = $this->settings->updateForActor(
            $request->user(),
            $request->settingsInput(),
            $request->file('logo'),
            $request->boolean('remove_logo'),
        );

        return redirect()
            ->route('store.settings.edit')
            ->with('status', 'Store settings saved.');
    }
}
