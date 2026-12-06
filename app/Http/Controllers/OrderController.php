<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PriceTier;
use App\Models\Product;
use App\Services\CustomerLoanService;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * S2-BE-01 & S3-BE-01/03: Transaksi POS - Isi Ulang Galon & Retur Murni
     */
    public function storeRefill(
        StoreOrderRequest $request,
        InventoryService $inventoryService,
        CustomerLoanService $customerLoanService
    ): JsonResponse {
        $validated = $request->validated();
        $userId = auth()->id();

        return DB::transaction(function () use ($validated, $inventoryService, $customerLoanService, $userId) {
            $totalRefillQty = collect($validated['items'])->sum('quantity');

            // 1. Tangani Quick Add jika ada pelanggan baru (cek duplikasi nomor WhatsApp)
            $customerId = $this->resolveCustomerId($validated);

            // 2. Validasi jenis produk & kalkulasi server-side untuk items, subtotal, dan mutasi galon pinjaman
            $totalAmount = 0;
            $gPinjam = 0;
            $gKembali = 0;
            $orderItemsData = [];

            $productIds = collect($validated['items'])->pluck('product_id')->filter()->unique();
            $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

            $priceTierIds = collect($validated['items'])->pluck('price_tier_id')->filter()->unique();
            $priceTiers = PriceTier::whereIn('id', $priceTierIds)->get()->keyBy('id');

            foreach ($validated['items'] as $index => $item) {
                $product = $products->get($item['product_id']);
                if (!$product || $product->type !== 'isi_ulang') {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => ['Endpoint isi ulang hanya menerima produk air isi ulang.'],
                    ]);
                }
                $qty = (int) $item['quantity'];
                $action = $item['gallon_action'];
                $tier = !empty($item['price_tier_id']) ? $priceTiers->get($item['price_tier_id']) : null;

                $unitPrice = $qty > 0 && $tier ? (float) $tier->price : 0.00;
                $subtotal = $qty * $unitPrice;
                $totalAmount += $subtotal;

                $gallonQty = 0;
                if ($action === 'tukar_seimbang') {
                    $gallonQty = $qty;
                } elseif (in_array($action, ['pinjam', 'kembalikan'])) {
                    $gallonQty = (int) ($item['gallon_qty'] ?? 0);
                    if ($action === 'pinjam') {
                        $gPinjam += $gallonQty;
                    } elseif ($action === 'kembalikan') {
                        $gKembali += $gallonQty;
                    }
                }

                $orderItemsData[] = [
                    'product_id' => $item['product_id'],
                    'price_tier_id' => $qty > 0 ? $item['price_tier_id'] : null,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                    'gallon_action' => $action,
                    'gallon_qty' => $gallonQty,
                ];
            }

            // 3. Buat Header Order terlebih dahulu agar memiliki order_id sah
            $isWalkIn = $validated['order_type'] === 'ambil_sendiri';
            $order = Order::create([
                'customer_id' => $customerId,
                'order_type' => $validated['order_type'],
                'delivery_status' => $isWalkIn ? Order::STATUS_SELESAI : Order::STATUS_PENDING,
                'payment_method' => $validated['payment_method'],
                'payment_status' => $isWalkIn ? 'lunas' : 'belum_lunas',
                'total_amount' => $totalAmount,
                'created_by' => $userId,
            ]);

            // 4. Potong Stok Tutup Galon dengan order_id yang valid
            // Jika retur murni ($totalRefillQty = 0), deductCap tidak memotong dan tidak membuat log audit
            $inventoryService->deductCap($totalRefillQty, $order->id, $userId);

            // 5. Simpan detail item pesanan
            foreach ($orderItemsData as $itemData) {
                $order->items()->create($itemData);
            }

            // 6. Mutasi Pinjaman Galon Pelanggan via CustomerLoanService
            if ($customerId && ($gPinjam > 0 || $gKembali > 0)) {
                $customer = Customer::findOrFail($customerId);
                $customerLoanService->apply($customer, $gPinjam, $gKembali);
            }

            return response()->json([
                'success' => true,
                'message' => 'Transaksi isi ulang berhasil disimpan.',
                'data' => [
                    'order_id' => $order->id,
                    'total_amount' => $order->total_amount,
                    'delivery_status' => $order->delivery_status,
                    'payment_status' => $order->payment_status,
                ],
            ], 201);
        });
    }

    /**
     * S2-BE-02 & S3-BE-01: Transaksi POS - Galon Baru + Isi (Beli Putus)
     */
    public function storeNewGallon(
        StoreOrderRequest $request,
        InventoryService $inventoryService
    ): JsonResponse {
        $validated = $request->validated();
        $userId = auth()->id();

        return DB::transaction(function () use ($validated, $inventoryService, $userId) {
            $totalNewGallonQty = collect($validated['items'])->sum('quantity');

            // 1. Tangani Quick Add jika ada customer baru (cek duplikasi nomor WhatsApp)
            $customerId = $this->resolveCustomerId($validated);

            // 2. Validasi jenis produk & kalkulasi server-side untuk Galon Baru
            $totalAmount = 0;
            $orderItemsData = [];

            $productIds = collect($validated['items'])->pluck('product_id')->filter()->unique();
            $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

            $priceTierIds = collect($validated['items'])->pluck('price_tier_id')->filter()->unique();
            $priceTiers = PriceTier::whereIn('id', $priceTierIds)->get()->keyBy('id');

            foreach ($validated['items'] as $index => $item) {
                $product = $products->get($item['product_id']);
                $qty = (int) $item['quantity'];

                if (!$product || $product->type !== 'galon_baru') {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => ['Endpoint galon baru hanya menerima produk galon baru.'],
                    ]);
                }

                if ($qty < 1) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => ['Jumlah pembelian galon baru minimal 1.'],
                    ]);
                }

                $tier = !empty($item['price_tier_id']) ? $priceTiers->get($item['price_tier_id']) : null;
                if (!$tier) {
                    throw ValidationException::withMessages([
                        "items.{$index}.price_tier_id" => ['Tier harga galon baru wajib valid.'],
                    ]);
                }

                $unitPrice = (float) $tier->price;
                $subtotal = $qty * $unitPrice;
                $totalAmount += $subtotal;

                $orderItemsData[] = [
                    'product_id' => $item['product_id'],
                    'price_tier_id' => $item['price_tier_id'],
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                    'gallon_action' => 'tidak_ada',
                    'gallon_qty' => 0,
                ];
            }

            // 3. Buat Header Order terlebih dahulu
            $isWalkIn = $validated['order_type'] === 'ambil_sendiri';
            $order = Order::create([
                'customer_id' => $customerId,
                'order_type' => $validated['order_type'],
                'delivery_status' => $isWalkIn ? Order::STATUS_SELESAI : Order::STATUS_PENDING,
                'payment_method' => $validated['payment_method'],
                'payment_status' => $isWalkIn ? 'lunas' : 'belum_lunas',
                'total_amount' => $totalAmount,
                'created_by' => $userId,
            ]);

            // 4. Eksekusi pemotongan Tutup Galon dan Galon Kosong Depot (G_total) dengan order_id yang sah
            $inventoryService->deductCap($totalNewGallonQty, $order->id, $userId);
            $inventoryService->deductFleetTotal($totalNewGallonQty, $order->id, $userId);

            // 5. Simpan detail item pesanan
            foreach ($orderItemsData as $itemData) {
                $order->items()->create($itemData);
            }

            return response()->json([
                'success' => true,
                'message' => 'Transaksi galon baru berhasil disimpan.',
                'data' => [
                    'order_id' => $order->id,
                    'total_amount' => $order->total_amount,
                    'delivery_status' => $order->delivery_status,
                    'payment_status' => $order->payment_status,
                ],
            ], 201);
        });
    }

    /**
     * Resolve customer_id dari pilihan terdaftar atau quick-add (mencegah duplikasi nomor WhatsApp).
     */
    private function resolveCustomerId(array $validated): ?int
    {
        $customerId = $validated['customer_id'] ?? null;

        if (!$customerId && !empty($validated['new_customer']['name'])) {
            $whatsapp = Customer::normalizeWhatsapp($validated['new_customer']['whatsapp_number']);
            $existing = Customer::whereIn('whatsapp_number', Customer::whatsappVariants($whatsapp))->first();

            if ($existing) {
                return $existing->id;
            }

            $newCust = Customer::create([
                'name' => $validated['new_customer']['name'],
                'whatsapp_number' => $whatsapp,
                'address' => $validated['new_customer']['address'] ?? null,
                'borrowed_gallons' => 0,
            ]);

            return $newCust->id;
        }

        return $customerId ? (int) $customerId : null;
    }
}