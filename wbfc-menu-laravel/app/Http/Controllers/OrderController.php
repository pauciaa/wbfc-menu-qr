<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StoreSetting;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function showCustomerForm(Request $request): View
    {
        $customer = session('wbfc_customer', [
            'type' => 'new',
            'name' => '',
            'phone' => '',
            'email' => '',
            'table' => $this->sanitizeTable($request->query('table')) ?? '',
        ]);

        if ($request->filled('table')) {
            $customer['table'] = $this->sanitizeTable($request->query('table')) ?? $customer['table'];
        }

        $cafeHeroPhoto = null;
        $cafeDir = public_path('images/Cafe');
        if (File::isDirectory($cafeDir)) {
            $firstPhoto = collect(File::files($cafeDir))
                ->filter(fn (\SplFileInfo $f) => in_array(strtolower($f->getExtension()), ['jpg', 'jpeg', 'png', 'webp'], true))
                ->sortBy(fn (\SplFileInfo $f) => $f->getFilename())
                ->first();
            if ($firstPhoto) {
                $cafeHeroPhoto = asset('images/Cafe/' . $firstPhoto->getFilename());
            }
        }

        return view('order.customer', [
            'customer' => $customer,
            'activeTable' => $customer['table'] ?: null,
            'fromCheckout' => $request->boolean('checkout'),
            'cafeHeroPhoto' => $cafeHeroPhoto,
        ]);
    }

    public function saveCustomer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_type' => ['required', 'in:new,loyal'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:35'],
            'email' => ['nullable', 'email', 'max:120'],
            'table' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Nama pelanggan wajib diisi untuk pesanan.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $table = $this->sanitizeTable($validated['table'] ?? null);

        session([
            'wbfc_customer' => [
                'type' => $validated['customer_type'],
                'name' => trim($validated['name']),
                'phone' => trim((string) ($validated['phone'] ?? '')),
                'email' => trim((string) ($validated['email'] ?? '')),
                'table' => $table ?? '',
            ],
        ]);

        $cart = session('wbfc_cart', []);

        if ($request->boolean('from_checkout') || count($cart) > 0) {
            return redirect()
                ->route('order.cart', $table ? ['table' => $table] : [])
                ->with('success', 'Data pelanggan "' . trim($validated['name']) . '" diterapkan. Silakan klik Pay at Cashier untuk melanjutkan pembayaran.');
        }

        return redirect()
            ->route('catalog.index', $table ? ['table' => $table] : [])
            ->with('success', 'Halo ' . trim($validated['name']) . '! Silakan pilih menu favorit Anda.');
    }

    public function addToCart(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'menu_id' => ['required', 'exists:menus,id'],
            'serving_option' => ['nullable', 'string', 'max:80'],
            'flavor_option' => ['nullable', 'string', 'max:100'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'table' => ['nullable', 'string', 'max:20'],
        ]);

        $menu = Menu::findOrFail($validated['menu_id']);

        if (! $menu->is_available) {
            return back()->with('error', 'Maaf, stok menu "' . $menu->name . '" sedang habis.');
        }

        $serving = trim((string) ($validated['serving_option'] ?? ''));
        if ($serving === '' && is_array($menu->serving_options) && count($menu->serving_options) > 0) {
            $serving = (string) $menu->serving_options[0];
        }

        $flavor = trim((string) ($validated['flavor_option'] ?? ''));
        $quantity = (int) ($validated['quantity'] ?? 1);

        $unitPrice = $this->resolvePrice($menu, $serving);
        $itemKey = md5($menu->id . '|' . mb_strtolower($serving) . '|' . mb_strtolower($flavor));

        $cart = session('wbfc_cart', []);

        if (isset($cart[$itemKey])) {
            $cart[$itemKey]['quantity'] = min(99, $cart[$itemKey]['quantity'] + $quantity);
        } else {
            $cart[$itemKey] = [
                'key' => $itemKey,
                'menu_id' => $menu->id,
                'slug' => $menu->slug,
                'name' => $menu->name,
                'serving_option' => $serving !== '' ? $serving : null,
                'flavor_option' => $flavor !== '' ? $flavor : null,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'image_path' => $menu->image_path,
                'image_url' => $menu->image_url,
            ];
        }

        session(['wbfc_cart' => $cart]);

        if ($request->filled('table')) {
            $customer = session('wbfc_customer', ['type' => 'new', 'name' => '', 'phone' => '', 'email' => '', 'table' => '']);
            $customer['table'] = $this->sanitizeTable($request->input('table')) ?? $customer['table'];
            session(['wbfc_customer' => $customer]);
        }

        return back()->with('success', '"' . $menu->name . '" ditambahkan ke keranjang.');
    }

    public function cart(Request $request): View
    {
        $cart = session('wbfc_cart', []);
        $customer = session('wbfc_customer', [
            'type' => 'new',
            'name' => '',
            'phone' => '',
            'email' => '',
            'table' => '',
        ]);

        if ($request->filled('table')) {
            $customer['table'] = $this->sanitizeTable($request->query('table')) ?? $customer['table'];
            session(['wbfc_customer' => $customer]);
        }

        $totals = $this->calculateTotals($cart);
        $previewCode = session('wbfc_draft_code');
        if (! $previewCode) {
            $previewCode = $this->generateOrderCode();
            session(['wbfc_draft_code' => $previewCode]);
        }

        return view('order.cart', [
            'cartItems' => array_values($cart),
            'customer' => $customer,
            'activeTable' => $customer['table'] ?: null,
            'totals' => $totals,
            'previewCode' => $previewCode,
        ]);
    }

    public function updateCartItem(Request $request, string $key): RedirectResponse
    {
        $cart = session('wbfc_cart', []);

        if (isset($cart[$key])) {
            $action = $request->input('action');
            if ($action === 'inc') {
                $cart[$key]['quantity'] = min(99, $cart[$key]['quantity'] + 1);
            } elseif ($action === 'dec') {
                $cart[$key]['quantity']--;
                if ($cart[$key]['quantity'] <= 0) {
                    unset($cart[$key]);
                }
            } elseif ($request->filled('quantity')) {
                $qty = (int) $request->input('quantity');
                if ($qty <= 0) {
                    unset($cart[$key]);
                } else {
                    $cart[$key]['quantity'] = min(99, $qty);
                }
            }

            session(['wbfc_cart' => $cart]);
        }

        return back();
    }

    public function removeCartItem(string $key): RedirectResponse
    {
        $cart = session('wbfc_cart', []);
        unset($cart[$key]);
        session(['wbfc_cart' => $cart]);

        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    public function checkout(Request $request): RedirectResponse
    {
        $cart = session('wbfc_cart', []);
        if (empty($cart)) {
            return redirect()->route('catalog.index')->with('error', 'Keranjang Anda masih kosong.');
        }

        $customer = session('wbfc_customer', []);
        $customerName = trim((string) ($customer['name'] ?? ''));

        if ($customerName === '') {
            return redirect()
                ->route('order.customer.form', array_filter([
                    'checkout' => 1,
                    'table' => $customer['table'] ?? $request->input('table'),
                ]))
                ->with('info', 'Silakan lengkapi nama pelanggan terlebih dahulu sebelum bayar di kasir.');
        }

        $totals = $this->calculateTotals($cart);
        $orderCode = $this->generateUniqueOrderCode(session('wbfc_draft_code'));
        $tableNumber = $this->sanitizeTable($customer['table'] ?? $request->input('table'));

        $order = DB::transaction(function () use ($orderCode, $customer, $customerName, $tableNumber, $totals, $cart): Order {
            $order = Order::create([
                'order_code' => $orderCode,
                'customer_type' => $customer['type'] ?? 'new',
                'customer_name' => $customerName,
                'customer_phone' => ($customer['phone'] ?? '') !== '' ? $customer['phone'] : null,
                'customer_email' => ($customer['email'] ?? '') !== '' ? $customer['email'] : null,
                'table_number' => $tableNumber,
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'surcharge' => $totals['surcharge'],
                'tax_rate' => $totals['tax_rate'],
                'tax' => $totals['tax'],
                'total' => $totals['total'],
                'status' => 'pending_payment',
            ]);

            foreach ($cart as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $item['menu_id'] ?? null,
                    'menu_name' => $item['name'],
                    'serving_option' => $item['serving_option'] ?? null,
                    'flavor_option' => $item['flavor_option'] ?? null,
                    'image_path' => $item['image_path'] ?? null,
                    'unit_price' => (int) $item['unit_price'],
                    'quantity' => (int) $item['quantity'],
                    'line_total' => (int) $item['unit_price'] * (int) $item['quantity'],
                ]);
            }

            return $order;
        });

        session()->forget(['wbfc_cart', 'wbfc_draft_code']);

        return redirect()
            ->route('order.show', $order)
            ->with('just_submitted', true);
    }

    public function show(Order $order): View
    {
        $order->load('items');

        return view('order.show', [
            'order' => $order,
            'activeTable' => $order->table_number,
            'justSubmitted' => (bool) session('just_submitted', false),
        ]);
    }

    protected function resolvePrice(Menu $menu, string $serving): int
    {
        $lower = mb_strtolower($serving);

        if ($lower !== '' && str_contains($lower, 'hot') && $menu->price_hot) {
            return (int) $menu->price_hot;
        }

        if ($lower !== '' && (str_contains($lower, 'iced') || str_contains($lower, 'dingin')) && $menu->price_iced) {
            return (int) $menu->price_iced;
        }

        return (int) $menu->price;
    }

    /**
     * @param array<string, array<string, mixed>> $cart
     * @return array{item_count: int, subtotal: int, discount: int, surcharge: int, ppn_enabled: bool, tax_rate: float, tax_rate_label: string, tax: int, total: int}
     */
    protected function calculateTotals(array $cart): array
    {
        $itemCount = 0;
        $subtotal = 0;

        foreach ($cart as $item) {
            $qty = (int) ($item['quantity'] ?? 0);
            $price = (int) ($item['unit_price'] ?? 0);
            $itemCount += $qty;
            $subtotal += $qty * $price;
        }

        $discount = 0;
        $surcharge = 0;

        $ppn = StoreSetting::ppnConfig();
        $taxRate = $ppn['enabled'] ? $ppn['rate'] : 0.0;
        $tax = $ppn['enabled'] ? (int) round($subtotal * ($taxRate / 100)) : 0;
        $total = max(0, $subtotal - $discount + $surcharge + $tax);

        return [
            'item_count' => $itemCount,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'surcharge' => $surcharge,
            'ppn_enabled' => $ppn['enabled'],
            'tax_rate' => $taxRate,
            'tax_rate_label' => StoreSetting::formatRate($taxRate),
            'tax' => $tax,
            'total' => $total,
        ];
    }

    protected function generateOrderCode(): string
    {
        $stamp = Carbon::now('Asia/Jakarta')->format('ymdHi');

        return $stamp . 'WBFC' . Str::upper(Str::random(5));
    }

    protected function generateUniqueOrderCode(?string $preferred = null): string
    {
        if ($preferred && ! Order::where('order_code', $preferred)->exists()) {
            return $preferred;
        }

        do {
            $code = $this->generateOrderCode();
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }

    protected function sanitizeTable(mixed $raw): ?string
    {
        if (! is_scalar($raw)) {
            return null;
        }

        $clean = preg_replace('/[^A-Za-z0-9\-\s]/', '', trim((string) $raw));
        $clean = mb_substr((string) $clean, 0, 20);

        return $clean !== '' ? $clean : null;
    }
}
