<?php

namespace App\Http\Controllers;

use App\Catalog\ProductFileService;
use App\Http\Requests\StoreProductFileRequest;
use App\Models\DigitalProductFile;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StoreProductFileController extends Controller
{
    public function __construct(
        private readonly ProductFileService $files,
    ) {}

    public function index(Request $request, Product $product): Response
    {
        $list = $this->files->listForActor($request->user(), $product);

        return Inertia::render('Products/Files', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'product_type' => $product->product_type?->value,
            ],
            'files' => $list->map->toSafePayload()->values(),
            'canManage' => true,
            'status' => session('status'),
        ]);
    }

    public function store(StoreProductFileRequest $request, Product $product): RedirectResponse
    {
        $sortOrder = $request->validated('sort_order');
        $this->files->upload(
            $request->user(),
            $product,
            $request->file('file'),
            is_numeric($sortOrder) ? (int) $sortOrder : null,
        );

        return redirect()
            ->route('store.products.files.index', $product)
            ->with('status', 'File uploaded.');
    }

    public function replace(StoreProductFileRequest $request, Product $product, DigitalProductFile $file): RedirectResponse
    {
        $file->loadMissing('product');
        $this->files->replace($request->user(), $file, $request->file('file'));

        return redirect()
            ->route('store.products.files.index', $product)
            ->with('status', 'File replaced.');
    }

    public function destroy(Request $request, Product $product, DigitalProductFile $file): RedirectResponse
    {
        $file->loadMissing('product');
        $this->files->delete($request->user(), $file);

        return redirect()
            ->route('store.products.files.index', $product)
            ->with('status', 'File deleted.');
    }

    /**
     * Owner/admin download foundation (not for customers/orders yet).
     */
    public function download(Request $request, Product $product, DigitalProductFile $file): StreamedResponse
    {
        $file->loadMissing('product');
        $download = $this->files->openDownload($request->user(), $file);

        return response()->streamDownload(function () use ($download): void {
            fpassthru($download->stream);
            if (is_resource($download->stream)) {
                fclose($download->stream);
            }
        }, $download->downloadName, [
            'Content-Type' => $download->mimeType,
        ]);
    }
}
