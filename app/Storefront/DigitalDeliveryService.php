<?php

namespace App\Storefront;

use App\Catalog\DigitalFileDownload;
use App\Catalog\ProductCatalogService;
use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Entitlements\EntitlementEvaluationService;
use App\Models\DigitalProductFile;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Customer digital delivery after paid purchase. Never exposes storage paths or public URLs.
 */
final class DigitalDeliveryService
{
    public const DISK = 'local';

    /** @var list<OrderStatus> */
    private const ELIGIBLE_ORDER_STATUSES = [
        OrderStatus::Paid,
        OrderStatus::Processing,
        OrderStatus::Completed,
    ];

    public function __construct(
        private readonly EntitlementEvaluationService $entitlements,
    ) {}

    public function isEntitlementActive(Store $store): bool
    {
        return $this->entitlements->isActive($store, ProductCatalogService::DIGITAL_FEATURE_KEY);
    }

    public function orderHasDigitalItems(Order $order): bool
    {
        $order->loadMissing('items');

        return $order->items->contains(function (OrderItem $item): bool {
            $type = $item->product_type;

            return $type === ProductType::Digital
                || (string) $type === ProductType::Digital->value;
        });
    }

    /**
     * @return array{eligible: bool, state: string, files_count: int}
     */
    public function availabilityForOrder(User $customer, Store $store, Order $order): array
    {
        try {
            $this->assertOrderOwned($customer, $store, $order);
        } catch (AuthorizationException) {
            return ['eligible' => false, 'state' => 'unavailable', 'files_count' => 0];
        }

        if (! $this->orderHasDigitalItems($order)) {
            return ['eligible' => false, 'state' => 'no_digital_items', 'files_count' => 0];
        }

        if ($order->status === OrderStatus::Cancelled) {
            return ['eligible' => false, 'state' => 'cancelled', 'files_count' => 0];
        }

        if (! in_array($order->status, self::ELIGIBLE_ORDER_STATUSES, true)) {
            return ['eligible' => false, 'state' => 'awaiting_payment', 'files_count' => 0];
        }

        if (! $this->isEntitlementActive($store)) {
            return ['eligible' => false, 'state' => 'entitlement_inactive', 'files_count' => $this->countFilesForOrder($order)];
        }

        return [
            'eligible' => true,
            'state' => 'available',
            'files_count' => $this->countFilesForOrder($order),
        ];
    }

    /**
     * Paid digital purchases for the authenticated customer in this store.
     *
     * @return list<array<string, mixed>>
     */
    public function listForCustomer(User $customer, Store $store): array
    {
        if (! $this->isEntitlementActive($store)) {
            return [];
        }

        $orders = Order::query()
            ->with('items')
            ->where('store_id', $store->id)
            ->where('customer_user_id', $customer->id)
            ->whereIn('status', array_map(fn (OrderStatus $s) => $s->value, self::ELIGIBLE_ORDER_STATUSES))
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->filter(fn (Order $order) => $this->orderHasDigitalItems($order));

        $rows = [];
        foreach ($orders as $order) {
            $productIds = $this->digitalProductIds($order);
            if ($productIds === []) {
                continue;
            }

            $files = DigitalProductFile::query()
                ->where('store_id', $store->id)
                ->whereIn('product_id', $productIds)
                ->orderBy('product_id')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            foreach ($files as $file) {
                $item = $order->items->first(
                    fn (OrderItem $i) => (int) $i->product_id === (int) $file->product_id,
                );
                $rows[] = [
                    'order_number' => $order->order_number,
                    'product_name' => $item?->product_name ?? 'Digital product',
                    'file' => [
                        'id' => $file->id,
                        'original_name' => $file->original_name,
                        'mime_type' => $file->mime_type,
                        'size_bytes' => $file->size_bytes,
                    ],
                ];
            }
        }

        return $rows;
    }

    /**
     * Stream a purchased file. Any failure is a uniform authorization denial.
     */
    public function openDownload(
        User $customer,
        Store $store,
        string $orderNumber,
        DigitalProductFile $file,
    ): DigitalFileDownload {
        try {
            $order = Order::query()
                ->with('items')
                ->where('store_id', $store->id)
                ->where('customer_user_id', $customer->id)
                ->where('order_number', $orderNumber)
                ->first();

            if ($order === null) {
                throw new AuthorizationException('This action is unauthorized.');
            }

            $this->assertOrderOwned($customer, $store, $order);
            $this->assertOrderPaidEligible($order);

            if (! $this->isEntitlementActive($store)) {
                throw new AuthorizationException('This action is unauthorized.');
            }

            if ((int) $file->store_id !== (int) $store->id) {
                throw new AuthorizationException('This action is unauthorized.');
            }

            if (! $this->orderIncludesDigitalProduct($order, (int) $file->product_id)) {
                throw new AuthorizationException('This action is unauthorized.');
            }

            if (! $this->pathBelongsToProduct((int) $store->id, (int) $file->product_id, (string) $file->storage_path)) {
                throw new AuthorizationException('This action is unauthorized.');
            }

            if (! Storage::disk(self::DISK)->exists($file->storage_path)) {
                throw new AuthorizationException('This action is unauthorized.');
            }

            $stream = Storage::disk(self::DISK)->readStream($file->storage_path);
            if ($stream === false) {
                throw new AuthorizationException('This action is unauthorized.');
            }

            return new DigitalFileDownload(
                stream: $stream,
                downloadName: $file->original_name,
                mimeType: $file->mime_type,
                sizeBytes: (int) $file->size_bytes,
            );
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (RuntimeException) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    private function assertOrderOwned(User $customer, Store $store, Order $order): void
    {
        if ((int) $order->store_id !== (int) $store->id
            || (int) $order->customer_user_id !== (int) $customer->id) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    private function assertOrderPaidEligible(Order $order): void
    {
        if ($order->status === null || ! in_array($order->status, self::ELIGIBLE_ORDER_STATUSES, true)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    private function orderIncludesDigitalProduct(Order $order, int $productId): bool
    {
        return $order->items->contains(function (OrderItem $item) use ($productId): bool {
            if ((int) $item->product_id !== $productId) {
                return false;
            }
            $type = $item->product_type;

            return $type === ProductType::Digital
                || (string) $type === ProductType::Digital->value;
        });
    }

    /**
     * @return list<int>
     */
    private function digitalProductIds(Order $order): array
    {
        return $order->items
            ->filter(function (OrderItem $item): bool {
                $type = $item->product_type;

                return $type === ProductType::Digital
                    || (string) $type === ProductType::Digital->value;
            })
            ->map(fn (OrderItem $item) => (int) $item->product_id)
            ->unique()
            ->values()
            ->all();
    }

    private function countFilesForOrder(Order $order): int
    {
        $ids = $this->digitalProductIds($order);
        if ($ids === []) {
            return 0;
        }

        return (int) DigitalProductFile::query()
            ->where('store_id', $order->store_id)
            ->whereIn('product_id', $ids)
            ->count();
    }

    private function pathBelongsToProduct(int $storeId, int $productId, string $path): bool
    {
        $normalized = str_replace('\\', '/', ltrim($path, '/'));
        $prefix = 'stores/'.$storeId.'/products/'.$productId.'/files/';

        return str_starts_with($normalized, $prefix) && ! str_contains($normalized, '..');
    }
}
