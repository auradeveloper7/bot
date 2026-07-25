<?php

namespace App\Http\Controllers\Owner;

use App\Commerce\OrderService;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Owner\OwnerBillingStatusBuilder;
use App\Owner\OwnerSetupChecklistBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OwnerDashboardController extends Controller
{
    private const LOW_STOCK_THRESHOLD = 5;

    /** @var list<string> */
    private const REVENUE_STATUSES = [
        OrderStatus::Paid->value,
        OrderStatus::Processing->value,
        OrderStatus::Completed->value,
    ];

    /** @var list<string> */
    private const PENDING_REVIEW_STATUSES = [
        OrderStatus::Pending->value,
        OrderStatus::AwaitingPayment->value,
    ];

    public function __construct(
        private readonly OrderService $orders,
        private readonly OwnerBillingStatusBuilder $billingStatus,
        private readonly OwnerSetupChecklistBuilder $setupChecklist,
    ) {}

    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user !== null && $user->ownedStore === null) {
            return redirect()->route('owner.onboarding');
        }

        $store = $this->orders->resolveCurrentStore($user);
        $this->authorize('viewAny', [Order::class, $store]);

        $currency = $store->default_currency ?: 'IRR';
        $todayStart = Carbon::now($store->timezone ?: config('app.timezone'))->startOfDay();
        $monthStart = Carbon::now($store->timezone ?: config('app.timezone'))->startOfMonth();

        return Inertia::render('Owner/Dashboard', [
            'store' => [
                'name' => $store->name,
                'slug' => $store->slug,
            ],
            'owner' => [
                'name' => $user?->name ?? 'مالک فروشگاه',
                'email' => $user?->email ?? 'owner@demo.test',
            ],
            'stats' => $this->stats($store, $currency, $todayStart, $monthStart),
            'billing' => $this->billingStatus->forActor($user, $store),
            'setup_checklist' => $this->setupChecklist->forActor($user, $store),
            'recent_orders' => $this->recentOrders($store),
            'top_products' => $this->topProducts($store, $currency),
            'low_stock_products' => $this->lowStockProducts($store),
        ]);
    }

    /**
     * @return array<string, int|string>
     */
    private function stats(Store $store, string $currency, Carbon $todayStart, Carbon $monthStart): array
    {
        $base = Order::query()->where('store_id', $store->id);

        $todaySales = (int) (clone $base)
            ->whereIn('status', self::REVENUE_STATUSES)
            ->where('placed_at', '>=', $todayStart)
            ->sum('total_amount');

        $monthSales = (int) (clone $base)
            ->whereIn('status', self::REVENUE_STATUSES)
            ->where('placed_at', '>=', $monthStart)
            ->sum('total_amount');

        $totalRevenue = (int) (clone $base)
            ->whereIn('status', self::REVENUE_STATUSES)
            ->sum('total_amount');

        $totalOrders = (int) (clone $base)->count();

        $pendingReviewOrders = (int) (clone $base)
            ->whereIn('status', self::PENDING_REVIEW_STATUSES)
            ->count();

        $activeProducts = (int) Product::query()
            ->where('store_id', $store->id)
            ->where('status', ProductStatus::Published)
            ->count();

        return [
            'today_sales' => $todaySales,
            'month_sales' => $monthSales,
            'total_orders' => $totalOrders,
            'pending_review_orders' => $pendingReviewOrders,
            'active_products' => $activeProducts,
            'total_revenue' => $totalRevenue,
            'currency' => $currency,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentOrders(Store $store): array
    {
        return Order::query()
            ->with('customer')
            ->where('store_id', $store->id)
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer_name' => $order->customer?->name ?? '—',
                'total_amount' => $order->total_amount,
                'currency' => $order->currency,
                'status' => $order->status?->value,
                'placed_at' => $order->placed_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function topProducts(Store $store, string $currency): array
    {
        return OrderItem::query()
            ->select([
                'order_items.product_id',
                'order_items.product_name',
                DB::raw('SUM(order_items.quantity) as units_sold'),
                DB::raw('SUM(order_items.line_total) as revenue_amount'),
            ])
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.store_id', $store->id)
            ->whereIn('orders.status', self::REVENUE_STATUSES)
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('units_sold')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'product_id' => $row->product_id,
                'name' => $row->product_name,
                'units_sold' => (int) $row->units_sold,
                'revenue_amount' => (int) $row->revenue_amount,
                'currency' => $currency,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lowStockProducts(Store $store): array
    {
        return Product::query()
            ->where('store_id', $store->id)
            ->where('status', ProductStatus::Published)
            ->where('stock_mode', StockMode::Finite)
            ->whereNotNull('stock_quantity')
            ->where('stock_quantity', '<=', self::LOW_STOCK_THRESHOLD)
            ->orderBy('stock_quantity')
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'stock_quantity', 'status'])
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'stock_quantity' => (int) $product->stock_quantity,
            ])
            ->values()
            ->all();
    }
}
