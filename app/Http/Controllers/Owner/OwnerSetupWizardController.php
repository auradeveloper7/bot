<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Owner\OwnerSetupWizardProgressResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OwnerSetupWizardController extends Controller
{
    public function __construct(
        private readonly OwnerSetupWizardProgressResolver $progress,
    ) {}

    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();
        $payload = $this->progress->forActor($user);

        if ($payload === null) {
            abort(403);
        }

        return redirect()->route('owner.setup.show', [
            'step' => $payload['current_step'],
        ]);
    }

    public function show(Request $request, string $step): Response|RedirectResponse
    {
        $user = $request->user();
        $payload = $this->progress->forActor($user);

        if ($payload === null) {
            abort(403);
        }

        if (! $this->progress->isValidStep($step)) {
            return redirect()->route('owner.setup.show', [
                'step' => $payload['current_step'],
            ]);
        }

        $stepMeta = collect($payload['steps'])->firstWhere('key', $step);
        if ($stepMeta === null) {
            return redirect()->route('owner.setup.show', [
                'step' => $payload['current_step'],
            ]);
        }

        if ($stepMeta['locked']) {
            return redirect()->route('owner.setup.show', [
                'step' => $payload['current_step'],
            ]);
        }

        $index = array_search($step, OwnerSetupWizardProgressResolver::STEPS, true);
        $previous = $index > 0
            ? OwnerSetupWizardProgressResolver::STEPS[$index - 1]
            : null;
        $next = $index < count(OwnerSetupWizardProgressResolver::STEPS) - 1
            ? OwnerSetupWizardProgressResolver::STEPS[$index + 1]
            : null;

        $canContinue = $stepMeta['complete'] && $next !== null;
        $exitHref = $payload['store'] !== null
            ? route('owner.dashboard', absolute: false)
            : route('logout', absolute: false);

        return Inertia::render('Owner/Setup/Wizard', [
            'wizard' => $payload,
            'step' => $step,
            'step_meta' => $stepMeta,
            'navigation' => [
                'previous_href' => $previous
                    ? route('owner.setup.show', ['step' => $previous], absolute: false)
                    : null,
                'next_href' => $canContinue
                    ? route('owner.setup.show', ['step' => $next], absolute: false)
                    : null,
                'continue_enabled' => $canContinue,
                'exit_href' => $exitHref,
                'exit_method' => $payload['store'] !== null ? 'get' : 'post',
                'dashboard_href' => $payload['store'] !== null
                    ? route('owner.dashboard', absolute: false)
                    : null,
            ],
        ]);
    }
}
