<?php

namespace App\Http\Controllers\MiniApp;

use App\Http\Controllers\Controller;
use App\Models\DigitalProductFile;
use App\Models\Store;
use App\Storefront\DigitalDeliveryService;
use App\Storefront\StorefrontContextService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MiniAppDownloadsController extends Controller
{
    public function __construct(
        private readonly StorefrontContextService $context,
        private readonly DigitalDeliveryService $delivery,
    ) {}

    public function index(Request $request, Store $store): Response
    {
        $ctx = $this->context->requireContext($request, $store);

        return Inertia::render('MiniApp/Downloads', [
            'store' => $this->context->storefrontPayload($store),
            'appearance' => $this->context->appearancePayload($store),
            'downloads' => $this->delivery->listForCustomer($ctx['customer'], $store),
            'entitlement_active' => $this->delivery->isEntitlementActive($store),
        ]);
    }

    public function download(
        Request $request,
        Store $store,
        string $orderNumber,
        DigitalProductFile $file,
    ): StreamedResponse {
        $ctx = $this->context->requireContext($request, $store);

        try {
            $download = $this->delivery->openDownload(
                $ctx['customer'],
                $store,
                $orderNumber,
                $file,
            );
        } catch (AuthorizationException) {
            abort(404);
        }

        return response()->streamDownload(function () use ($download): void {
            fpassthru($download->stream);
            if (is_resource($download->stream)) {
                fclose($download->stream);
            }
        }, $download->downloadName, [
            'Content-Type' => $download->mimeType,
            'Content-Length' => (string) $download->sizeBytes,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }
}
