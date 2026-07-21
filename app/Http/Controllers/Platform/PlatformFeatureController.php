<?php

namespace App\Http\Controllers\Platform;

use App\Features\FeatureAdminService;
use App\Http\Controllers\Controller;
use App\Models\Feature;
use App\Platform\PlatformAdminGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlatformFeatureController extends Controller
{
    public function __construct(
        private readonly FeatureAdminService $features,
    ) {}

    public function index(Request $request): Response
    {
        PlatformAdminGate::assert($request->user());

        $items = Feature::query()
            ->with('category')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Feature $f) => $f->toCatalogPayload())
            ->values();

        return Inertia::render('Platform/Features/Index', [
            'features' => $items,
            'status' => session('status'),
        ]);
    }

    public function disable(Request $request, Feature $feature): RedirectResponse
    {
        $this->features->disableFeature($request->user(), $feature);

        return redirect()
            ->route('platform.features.index')
            ->with('status', 'Feature disabled.');
    }
}
