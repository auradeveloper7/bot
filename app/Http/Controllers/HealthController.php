<?php

namespace App\Http\Controllers;

use App\Operations\ProductionReadinessChecker;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    /**
     * Public health check — safe status only (no secrets, hosts, or env dumps).
     */
    public function __invoke(ProductionReadinessChecker $checker): JsonResponse
    {
        $payload = $checker->healthPayload();

        $statusCode = $payload['status'] === 'ok' ? 200 : 503;

        return response()->json([
            'status' => $payload['status'],
            'service' => $payload['service'],
            'checks' => $payload['checks'],
        ], $statusCode);
    }
}
