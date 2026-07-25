<?php

namespace App\Http\Controllers\Platform;

use App\Enums\FeatureStatus;
use App\Features\FeatureAdminService;
use App\Features\FeatureConfiguration;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\PlatformFeatureCategoryStoreRequest;
use App\Http\Requests\Platform\PlatformFeatureEnableRequest;
use App\Http\Requests\Platform\PlatformFeatureUpsertRequest;
use App\Models\Feature;
use App\Models\FeatureCategory;
use App\Platform\PlatformAdminGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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
            'enable_statuses' => $this->enableStatuses(),
            'status' => session('status'),
        ]);
    }

    public function create(Request $request): Response
    {
        PlatformAdminGate::assert($request->user());

        return Inertia::render('Platform/Features/FeatureForm', [
            'feature' => null,
            'categories' => $this->categoryOptions(),
            'statuses' => $this->enableStatuses(),
            'icons' => FeatureConfiguration::ICONS,
            'status' => session('status'),
        ]);
    }

    public function store(PlatformFeatureUpsertRequest $request): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        $this->features->createFeature($request->user(), $request->featureInput());

        return redirect()
            ->route('platform.features.index')
            ->with('status', 'Feature created.');
    }

    public function createCategory(Request $request): Response
    {
        PlatformAdminGate::assert($request->user());

        return Inertia::render('Platform/Features/CategoryForm', [
            'status' => session('status'),
        ]);
    }

    public function storeCategory(PlatformFeatureCategoryStoreRequest $request): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        $this->features->createCategory($request->user(), $request->categoryInput());

        return redirect()
            ->route('platform.features.index')
            ->with('status', 'Feature category created.');
    }

    public function edit(Request $request, Feature $feature): Response
    {
        PlatformAdminGate::assert($request->user());

        $feature->loadMissing('category');

        return Inertia::render('Platform/Features/FeatureForm', [
            'feature' => $feature->toCatalogPayload(),
            'categories' => $this->categoryOptions(),
            'statuses' => array_map(
                static fn (FeatureStatus $s) => $s->value,
                FeatureStatus::cases(),
            ),
            'icons' => FeatureConfiguration::ICONS,
            'status' => session('status'),
        ]);
    }

    public function update(PlatformFeatureUpsertRequest $request, Feature $feature): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        $this->features->updateFeature($request->user(), $feature, $request->featureInput());

        return redirect()
            ->route('platform.features.index')
            ->with('status', 'Feature updated.');
    }

    public function enable(PlatformFeatureEnableRequest $request, Feature $feature): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        if ($feature->status !== FeatureStatus::Disabled) {
            throw ValidationException::withMessages([
                'status' => 'Only disabled features can be enabled.',
            ]);
        }

        $this->features->updateFeature($request->user(), $feature, [
            'status' => $request->validated('status'),
            'is_visible' => $request->boolean('is_visible', true),
        ]);

        return redirect()
            ->route('platform.features.index')
            ->with('status', 'Feature enabled.');
    }

    public function disable(Request $request, Feature $feature): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        $this->features->disableFeature($request->user(), $feature);

        return redirect()
            ->route('platform.features.index')
            ->with('status', 'Feature disabled.');
    }

    /**
     * @return list<array{id: int, name: string, slug: string}>
     */
    private function categoryOptions(): array
    {
        return FeatureCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(fn (FeatureCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private function enableStatuses(): array
    {
        return array_values(array_filter(
            array_map(static fn (FeatureStatus $s) => $s->value, FeatureStatus::cases()),
            static fn (string $value) => $value !== FeatureStatus::Disabled->value,
        ));
    }
}
