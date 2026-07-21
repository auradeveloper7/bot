<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignStoreTemplateRequest;
use App\Models\Template;
use App\Templates\TemplateAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreTemplateController extends Controller
{
    public function __construct(
        private readonly TemplateAssignmentService $templates,
    ) {}

    public function catalog(Request $request): Response
    {
        $store = $this->templates->resolveCurrentStore($request->user());
        $this->authorize('viewTemplateCatalog', $store);

        $items = $this->templates->catalogForActor($request->user())
            ->map(fn (Template $t) => $t->toCatalogPayload())
            ->values();

        $current = $this->templates->currentForActor($request->user());

        return Inertia::render('Templates/Catalog', [
            'templates' => $items,
            'currentTemplateId' => $current?->template_id,
            'canSelect' => $request->user()->can('selectTemplate', $store),
        ]);
    }

    public function preview(Request $request, Template $template): Response
    {
        $store = $this->templates->resolveCurrentStore($request->user());
        $this->authorize('viewTemplateCatalog', $store);
        $preview = $this->templates->previewForActor($request->user(), $template);

        return Inertia::render('Templates/Preview', [
            'template' => $preview->toCatalogPayload(),
            'canSelect' => $request->user()->can('selectTemplate', $store),
        ]);
    }

    public function current(Request $request): Response
    {
        $store = $this->templates->resolveCurrentStore($request->user());
        $this->authorize('viewCurrentTemplate', $store);

        $assignment = $this->templates->currentForActor($request->user());

        return Inertia::render('Templates/Current', [
            'assignment' => $assignment === null ? null : [
                'assigned_at' => $assignment->assigned_at?->toIso8601String(),
                'template' => $assignment->template?->toCatalogPayload(),
            ],
            'canSelect' => $request->user()->can('selectTemplate', $store),
        ]);
    }

    public function assign(AssignStoreTemplateRequest $request): RedirectResponse
    {
        $template = Template::query()->findOrFail((int) $request->validated('template_id'));
        $this->templates->assignForActor($request->user(), $template);

        return redirect()
            ->route('store.templates.current')
            ->with('status', 'Template selected.');
    }
}
