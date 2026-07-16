<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductSale;
use App\Services\ProductInventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;

/**
 * Handles asynchronous payment notifications (webhooks) from Midtrans.
 *
 * Midtrans will POST to this endpoint whenever a transaction status changes
 * (settlement, pending, deny, cancel, expire, refund).
 *
 * This controller:
 *  - Verifies the signature key to ensure authenticity
 *  - Updates the ProductSale payment_status accordingly
 *  - On settlement/capture-accept: decrements product stock via ProductInventoryService
 */
class MidtransWebhookController extends Controller
{
    public function __construct(
        private ProductInventoryService $productInventoryService,
    ) {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
    }

    /**
     * POST /midtrans/notification
     */
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        $orderId           = $payload['order_id'] ?? '';
        $statusCode        = $payload['status_code'] ?? '';
        $grossAmount       = $payload['gross_amount'] ?? '';
        $signatureKey      = $payload['signature_key'] ?? '';
        $transactionStatus = $payload['transaction_status'] ?? '';
        $paymentType       = $payload['payment_type'] ?? '';
        $fraudStatus       = $payload['fraud_status'] ?? 'accept';

        // ── 0. Guard: refuse to run with an unconfigured server key ──
        // Tanpa server key, signature bisa dihitung siapa saja (fails-open),
        // sehingga order palsu bisa ditandai "paid". Tolak lebih awal.
        if (! is_string(Config::$serverKey) || Config::$serverKey === '') {
            Log::critical('Midtrans webhook: MIDTRANS_SERVER_KEY belum dikonfigurasi; menolak notifikasi.');

            return response()->json(['message' => 'Server misconfigured'], 500);
        }

        // ── 1. Verify Signature ─────────────────────────────────────
        $expectedSignature = hash(
            'sha512',
            $orderId . $statusCode . $grossAmount . Config::$serverKey
        );

        if (! hash_equals($expectedSignature, (string) $signatureKey)) {
            Log::warning('Midtrans webhook: invalid signature', [
                'order_id' => $orderId,
            ]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        // ── 2. Find the sale ────────────────────────────────────────
        $sale = ProductSale::where('midtrans_order_id', $orderId)->first();

        if (! $sale) {
            Log::warning('Midtrans webhook: order not found', [
                'order_id' => $orderId,
            ]);

            return response()->json(['message' => 'Order not found'], 404);
        }

        // ── 3. Idempotency: skip if already settled ─────────────────
        if ($sale->payment_status === 'paid') {
            return response()->json(['message' => 'Already processed']);
        }

        // ── 4. Handle status ────────────────────────────────────────
        Log::info('Midtrans webhook received', [
            'order_id'           => $orderId,
            'transaction_status' => $transactionStatus,
            'payment_type'       => $paymentType,
            'fraud_status'       => $fraudStatus,
        ]);

        switch ($transactionStatus) {
            case 'capture':
                // Credit card — only accept if fraud_status is 'accept'
                if ($paymentType === 'credit_card' && $fraudStatus === 'accept') {
                    $this->settleSale($sale);
                }
                break;

            case 'settlement':
                // All other payment methods — confirmed
                $this->settleSale($sale);
                break;

            case 'pending':
                // Already pending, no action needed
                break;

            case 'deny':
            case 'cancel':
                $this->releaseReservation($sale, 'cancelled');
                break;

            case 'expire':
                $this->releaseReservation($sale, 'expired');
                break;

            case 'refund':
            case 'partial_refund':
                // Future: handle refund logic
                Log::info("Midtrans refund for order {$orderId}");
                break;
        }

        return response()->json(['message' => 'OK']);
    }

    /**
     * Mark the sale as paid. Stock was already reserved (decremented) at
     * checkout time, so settlement does NOT touch stock again — it only
     * confirms the reservation. Locks the sale row and is idempotent.
     */
    private function settleSale(ProductSale $sale): void
    {
        DB::transaction(function () use ($sale) {
            $locked = ProductSale::whereKey($sale->id)->lockForUpdate()->first();

            if (! $locked || $locked->payment_status === 'paid') {
                return; // Sudah diproses.
            }

            $locked->update(['payment_status' => 'paid']);
        });

        Log::info("Order {$sale->midtrans_order_id} settled successfully");
    }

    /**
     * Kembalikan stok yang direservasi saat checkout dan set status akhir
     * (cancelled/expired). Hanya berjalan sekali: dikunci pada baris sale dan
     * hanya memproses order yang masih 'pending' agar tidak double-restore.
     */
    private function releaseReservation(ProductSale $sale, string $newStatus): void
    {
        DB::transaction(function () use ($sale, $newStatus) {
            $locked = ProductSale::whereKey($sale->id)->lockForUpdate()->first();

            if (! $locked || $locked->payment_status !== 'pending') {
                return; // Sudah settled/released — jangan restore dua kali.
            }

            $locked->load('items');

            foreach ($locked->items as $item) {
                $product = Product::find($item->product_id);

                if ($product) {
                    $this->productInventoryService->add(
                        product: $product,
                        quantity: (float) $item->quantity,
                        reason: 'sale_release',
                        sourceRef: $locked,
                    );
                }
            }

            $locked->update(['payment_status' => $newStatus]);
        });

        Log::info("Order {$sale->midtrans_order_id} reservation released → {$newStatus}");
    }
}
