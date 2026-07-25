<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Template;
use App\Platform\PlatformAdminGate;
use App\Templates\TemplateAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlatformTemplateController extends Controller
{
    public function __construct(
        private readonly TemplateAdminService $templates,
    ) {}

    public function index(Request $request): Response
    {
        PlatformAdminGate::assert($request->user());

        $items = Template::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Template $t) => $t->toCatalogPayload())
            ->values();

        return Inertia::render('Platform/Templates/Index', [
            'templates' => $items,
            'status' => session('status'),
        ]);
    }

    public function publish(Request $request, Template $template): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        $this->templates->publish($request->user(), $template);

        return redirect()
            ->route('platform.templates.index')
            ->with('status', 'Template published.');
    }

    public function hide(Request $request, Template $template): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        $this->templates->hide($request->user(), $template);

        return redirect()
            ->route('platform.templates.index')
            ->with('status', 'Template hidden.');
    }

    public function archive(Request $request, Template $template): RedirectResponse
    {
        PlatformAdminGate::assert($request->user());

        $this->templates->archive($request->user(), $template);

        return redirect()
            ->route('platform.templates.index')
            ->with('status', 'Template archived.');
    }
}
