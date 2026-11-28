<?php
namespace App\Http\Controllers;
 
use App\Models\Item;
use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Inertia;
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $items = \App\Models\Item::with('category')
        ->where('is_active', true)
        ->orderBy('name')
        ->get()
        ->map(fn($i) => [
            'id'          => $i->id,
            'name'        => $i->name,
            'sku'         => $i->sku,
            'type'        => $i->item_type,
            'category_id' => $i->category_id,
            'category'    => $i->category?->name ?? 'Sin categoría',
            'unit'     => $i->unit,
            'cost'     => (float) $i->unit_cost,
            'notes'    => $i->notes ?? '',
        ]);

    $inv = \App\Models\InventoryStock::with('location')
        ->get()
        ->map(fn($s) => [
            'id'          => $s->id,
            'item_id'     => $s->item_id,
            'location_id' => $s->location_id,
            'location'    => $s->location?->name ?? '',
            'qty'      => (float) $s->quantity,
            'min_qty'  => (float) $s->min_quantity,
            'reserved' => (float) $s->reserved_qty,
        ]);

    $orders = \App\Models\WorkOrder::orderByDesc('created_at')
        ->get()
        ->map(fn($o) => [
            'id'       => $o->id,
            'code'     => $o->code,
            'client'   => $o->client_name,
            'desc'     => $o->description,
            'status'   => $o->status,
            'date'     => $o->start_date?->format('Y-m-d') ?? $o->created_at->format('Y-m-d'),
            'mat'      => (float) $o->materials_cost,
            'labor'    => (float) $o->labor_cost,
            'overhead' => (float) $o->overhead_cost,
            'quoted'   => (float) $o->quoted_price,
        ]);

    return Inertia::render('Dashboard', [
        'itemsData'      => $items,
        'invData'        => $inv,
        'ordersData'     => $orders,
        // Catálogos reales para los formularios (antes estaban fijos en el JSX)
        'categoriesData' => \App\Models\Category::orderBy('name')->get(['id', 'name']),
        'locationsData'  => \App\Models\Location::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        'networkData'    => $this->localNetworkInfo($request),
    ]);
       /*  $lowStockItems = \App\Models\InventoryStock::with('item','location')
            ->whereColumn('quantity', '<=', 'min_quantity')
            ->get();
 
        $totalInventoryValue = \App\Models\InventoryStock::join('items','items.id','=','inventory_stocks.item_id')
            ->selectRaw('SUM(inventory_stocks.quantity * items.unit_cost) as total')
            ->value('total') ?? 0;
 
        $completedOrders = \App\Models\WorkOrder::byStatus('completada')->get();
        $totalRevenue  = $completedOrders->sum('quoted_price');
        $totalRealCost = $completedOrders->sum(fn($o) => $o->total_cost);
        $avgMargin     = $totalRevenue > 0
            ? round(($totalRevenue - $totalRealCost) / $totalRevenue * 100, 1)
            : 0;

        return Inertia::render('Dashboard', [
            'kpis' => [
                'inventory_value'  => $totalInventoryValue,
                'active_orders'    => \App\Models\WorkOrder::byStatus('en_proceso')->count(),
                'pending_orders'   => \App\Models\WorkOrder::byStatus('pendiente')->count(),
                'low_stock_count'  => $lowStockItems->count(),
                'avg_margin'       => $avgMargin,
            ],
            'recentOrders'  => \App\Models\WorkOrder::orderByDesc('created_at')->take(5)->get()->append(['total_cost','profit','margin_pct']),
            'lowStockItems' => $lowStockItems,
        ]); */
    }

    /**
     * Detecta las URLs de red local (IPv4) para facilitar el acceso desde celulares con QR.
     */
    private function localNetworkInfo(Request $request): array
    {
        $ips = [];
        $currentHost = $request->getHost();

        if (filter_var($currentHost, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            && ! str_starts_with($currentHost, '127.')
            && ! str_starts_with($currentHost, '169.254.')) {
            $ips[] = $currentHost;
        }

        if (function_exists('net_get_interfaces')) {
            foreach (net_get_interfaces() ?: [] as $info) {
                if (! ($info['up'] ?? true)) {
                    continue;
                }
                foreach ($info['unicast'] ?? [] as $u) {
                    $addr = $u['address'] ?? '';
                    if (filter_var($addr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                        && ! str_starts_with($addr, '127.')
                        && ! str_starts_with($addr, '169.254.')) {
                        $ips[] = $addr;
                    }
                }
            }
        }

        if ($ips === []) {
            $resolved = @gethostbyname(gethostname() ?: '');
            if (filter_var($resolved, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                && ! str_starts_with($resolved, '127.')
                && ! str_starts_with($resolved, '169.254.')) {
                $ips[] = $resolved;
            }
        }

        $ips = array_values(array_unique($ips));

        // Prioriza la IP actual si ya es LAN y luego subredes típicas de Wi-Fi/oficina (192.168.*, 10.*).
        usort($ips, function (string $a, string $b) use ($currentHost): int {
            $rank = function (string $ip) use ($currentHost): int {
                if ($ip === $currentHost) {
                    return 0;
                }
                if (str_starts_with($ip, '192.168.')) {
                    return 1;
                }
                if (str_starts_with($ip, '10.')) {
                    return 2;
                }
                return 3;
            };
            return $rank($a) <=> $rank($b);
        });

        $scheme = $request->getScheme();
        $port = $request->getPort();
        $portSuffix = (($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443))
            ? ''
            : ":{$port}";

        $urls = array_map(fn (string $ip) => "{$scheme}://{$ip}{$portSuffix}", $ips);

        return [
            'urls'        => $urls,
            'currentUrl'  => $request->getSchemeAndHttpHost(),
            'isLocalhost' => in_array($currentHost, ['127.0.0.1', 'localhost', '::1'], true),
        ];
    }
}