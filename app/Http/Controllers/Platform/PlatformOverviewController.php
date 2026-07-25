<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Platform\PlatformOverviewService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlatformOverviewController extends Controller
{
    public function __construct(
        private readonly PlatformOverviewService $overview,
    ) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Platform/Overview', [
            'counts' => $this->overview->counts($user),
            'recent_stores' => $this->overview->recentStores($user),
        ]);
    }
}
