<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductSale;
use App\Models\ProductSaleItem;
use App\Services\ProductInventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;

/**
 * Handles online merchandise checkout via Midtrans Snap.
 *
 * Flow:
 *  1. Frontend POST /checkout  →  create pending ProductSale  →  return snap_token
 *  2. Frontend opens Snap popup using the token
 *  3. Midtrans POST /midtrans/notification  →  MidtransWebhookController handles settlement/cancel/expire
 */
class CheckoutController extends Controller
{
    public function __construct(
        private ProductInventoryService $productInventoryService,
    ) {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('midtrans.is_3ds', true);
    }

    /**
     * POST /checkout
     *
     * Receives cart data from the merchandise page, validates stock,
     * creates a pending ProductSale, generates a Midtrans Snap token,
     * and returns it to the frontend.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'buyer_name'  => ['required', 'string', 'max:128'],
            'buyer_phone' => ['required', 'string', 'max:32'],
            'buyer_email' => ['nullable', 'email', 'max:128'],
            'buyer_address' => ['required', 'string', 'max:1000'],

            'items'            => ['required', 'array', 'min:1'],
            'items.*.id'       => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],

            // Shipping
            'shipping_province'    => ['nullable', 'string', 'max:128'],
            'shipping_city'        => ['nullable', 'string', 'max:128'],
            'shipping_subdistrict' => ['nullable', 'string', 'max:128'],
            'shipping_cost'        => ['nullable', 'numeric', 'min:0'],
            'shipping_courier'     => ['nullable', 'string', 'max:64'],
            'shipping_etd'         => ['nullable', 'string', 'max:32'],
        ]);

        try {
            $result = DB::transaction(function () use ($validated) {
                $items = [];
                $totalQuantity = 0;
                $totalValue = 0;

                // ── Validate stock & build items ────────────────────────
                foreach ($validated['items'] as $cartItem) {
                    $product = Product::with('currentPrice')
                        ->where('is_active', true)
                        ->findOrFail($cartItem['id']);

                    $quantity = (int) $cartItem['quantity'];
                    $stockLimit = max(0, (int) floor((float) $product->stock));

                    if ($quantity > $stockLimit) {
                        throw new \RuntimeException(
                            "Stok {$product->name} tidak mencukupi (tersedia: {$stockLimit}, diminta: {$quantity})."
                        );
                    }

                    $pricePerUnit = (float) ($product->currentPrice?->price_per_unit ?? $product->price);

                    $items[] = [
                        'product'        => $product,
                        'price_record_id' => $product->currentPrice?->id,
                        'price_per_unit' => $pricePerUnit,
                        'quantity'       => $quantity,
                        'subtotal'       => round($quantity * $pricePerUnit, 2),
                    ];

                    $totalQuantity += $quantity;
                    $totalValue += round($quantity * $pricePerUnit, 2);
                }

                $shippingCost = (float) ($validated['shipping_cost'] ?? 0);
                $grossAmount  = (int) ceil($totalValue + $shippingCost);

                // ── Generate unique order ID ────────────────────────────
                $orderId = 'BS-' . now()->format('Ymd') . '-' . strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 8));

                // ── Create pending ProductSale ──────────────────────────
                $sale = ProductSale::create([
                    'midtrans_order_id' => $orderId,
                    'buyer_name'        => trim($validated['buyer_name']),
                    'buyer_phone'       => trim($validated['buyer_phone']),
                    'buyer_email'       => $validated['buyer_email'] ?? null,
                    'payment_method'    => 'midtrans',
                    'payment_status'    => 'pending',
                    'sale_channel'      => 'online',
                    'total_quantity'    => $totalQuantity,
                    'total_value'       => $totalValue + $shippingCost,
                    'transacted_at'     => now(),
                    'sale_time'         => now()->format('H:i:s'),
                    'shipping_address'     => $validated['buyer_address'],
                    'shipping_province'    => $validated['shipping_province'] ?? null,
                    'shipping_city'        => $validated['shipping_city'] ?? null,
                    'shipping_subdistrict' => $validated['shipping_subdistrict'] ?? null,
                    'shipping_cost'        => $shippingCost,
                    'shipping_courier'     => $validated['shipping_courier'] ?? null,
                    'shipping_etd'         => $validated['shipping_etd'] ?? null,
                ]);

                // ── Create sale items (snapshots) ───────────────────────
                $midtransItems = [];

                foreach ($items as $row) {
                    $product = $row['product'];

                    ProductSaleItem::create([
                        'product_sale_id'       => $sale->id,
                        'product_id'            => $product->id,
                        'product_price_id'      => $row['price_record_id'],
                        'product_name_snapshot' => $product->name,
                        'unit_snapshot'         => $product->unit,
                        'price_per_unit_snapshot' => $row['price_per_unit'],
                        'quantity'              => $row['quantity'],
                        'subtotal'              => $row['subtotal'],
                    ]);

                    // Reservasi stok sekarang (row-locked & atomik) supaya dua
                    // pembeli tidak bisa sama-sama membayar unit terakhir. Stok
                    // dikembalikan lewat webhook saat order cancel/expire.
                    $this->productInventoryService->remove(
                        product: $product,
                        quantity: (float) $row['quantity'],
                        reason: 'sale',
                        sourceRef: $sale,
                    );

                    $midtransItems[] = [
                        'id'       => (string) $product->id,
                        'price'    => (int) ceil($row['price_per_unit']),
                        'quantity' => $row['quantity'],
                        'name'     => mb_substr($product->name, 0, 50),
                    ];
                }

                // ── Add shipping as line item (if any) ──────────────────
                if ($shippingCost > 0) {
                    $midtransItems[] = [
                        'id'       => 'SHIPPING',
                        'price'    => (int) ceil($shippingCost),
                        'quantity' => 1,
                        'name'     => 'Ongkos Kirim (' . ($validated['shipping_courier'] ?? 'Kurir') . ')',
                    ];
                }

                // ── Recalculate gross_amount from items to avoid mismatch ─
                $grossAmount = array_sum(array_map(
                    fn ($i) => $i['price'] * $i['quantity'],
                    $midtransItems,
                ));

                // ── Build Midtrans params ───────────────────────────────
                $params = [
                    'transaction_details' => [
                        'order_id'     => $orderId,
                        'gross_amount' => $grossAmount,
                    ],
                    'item_details' => $midtransItems,
                    'customer_details' => [
                        'first_name' => trim($validated['buyer_name']),
                        'email'      => $validated['buyer_email'] ?? 'noemail@banksampah.test',
                        'phone'      => trim($validated['buyer_phone']),
                        'shipping_address' => [
                            'first_name' => trim($validated['buyer_name']),
                            'phone'      => trim($validated['buyer_phone']),
                            'address'    => $validated['buyer_address'],
                            'city'       => $validated['shipping_city'] ?? '',
                        ],
                    ],
                ];

                // ── Get Snap Token ──────────────────────────────────────
                $snapToken = Snap::getSnapToken($params);

                // ── Save snap token ─────────────────────────────────────
                $sale->update(['snap_token' => $snapToken]);

                return [
                    'snap_token' => $snapToken,
                    'order_id'   => $orderId,
                ];
            });

            return response()->json($result);
        } catch (\RuntimeException | \InvalidArgumentException $e) {
            // Stok tidak cukup (termasuk kalah balapan reservasi antar pembeli).
            return response()->json(['error' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            Log::error('Checkout failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Gagal memproses checkout. Silakan coba lagi.',
            ], 500);
        }
    }
}
