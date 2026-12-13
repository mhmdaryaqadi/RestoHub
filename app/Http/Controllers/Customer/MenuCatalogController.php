<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MenuCatalogController extends Controller
{
    /**
     * Menampilkan katalog menu interaktif berdasarkan QR Code atau nomor meja.
     */
    public function index(Request $request): View|Response
    {
        $tableParam = $request->query('table');
        $tokenParam = $request->query('token');

        if (! $tableParam && ! $tokenParam) {
            // Gunakan sesi meja aktif jika pelanggan kembali dari halaman lain
            if (session()->has('active_table_token')) {
                $tokenParam = session('active_table_token');
            } else {
                return response()->view('customer.scan-required', [
                    'invalid' => false,
                ]);
            }
        }

        $table = Table::query()
            ->when($tokenParam, fn ($q) => $q->where('qr_token', $tokenParam))
            ->when(! $tokenParam && $tableParam, fn ($q) => $q->where('table_number', str_pad((string) $tableParam, 2, '0', STR_PAD_LEFT)))
            ->first();

        if (! $table) {
            return response()->view('customer.scan-required', [
                'invalid' => true,
            ], 404);
        }

        if (session('active_table_id') && (int) session('active_table_id') !== (int) $table->id) {
            session()->forget(['last_order_number', 'tracked_orders']);
        }

        session([
            'active_table_id' => $table->id,
            'active_table_number' => $table->table_number,
            'active_table_token' => $table->qr_token,
        ]);

        $categories = Category::orderBy('id')->get();

        $menus = Menu::with([
            'category',
            'modifierGroups' => fn ($q) => $q->orderBy('modifier_groups.id'),
            'modifierGroups.options' => fn ($q) => $q->where('is_available', true)->orderBy('id'),
        ])
            ->orderBy('category_id')
            ->orderBy('id')
            ->get();

        $menusPayload = $menus->map(function (Menu $menu) {
            return [
                'id' => $menu->id,
                'category_id' => $menu->category_id,
                'category_name' => $menu->category?->name ?? 'Menu',
                'name' => $menu->name,
                'description' => $menu->description,
                'base_price' => (int) $menu->base_price,
                'image_url' => $menu->image_url,
                'badge' => $menu->badge,
                'is_available' => (bool) $menu->is_available,
                'modifier_groups' => $menu->modifierGroups->map(function ($group) {
                    return [
                        'id' => $group->id,
                        'name' => $group->name,
                        'is_required' => (bool) $group->is_required,
                        'max_selection' => (int) $group->max_selection,
                        'options' => $group->options->map(function ($opt) {
                            return [
                                'id' => $opt->id,
                                'name' => $opt->name,
                                'extra_price' => (int) $opt->extra_price,
                            ];
                        })->values()->all(),
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        $lastOrderNumber = session('last_order_number');
        $activeTableOrders = Order::where('table_id', $table->id)
            ->whereIn('order_status', ['pending', 'received', 'cooking', 'ready'])
            ->latest()
            ->get(['id', 'order_number', 'order_status', 'payment_status', 'total_amount']);

        return view('customer.catalog', compact('table', 'categories', 'menusPayload', 'lastOrderNumber', 'activeTableOrders'));
    }
}
