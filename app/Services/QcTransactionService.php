<?php

namespace App\Services;

use App\Models\Balance;
use App\Models\BalanceHistory;
use App\Models\PointHistory;
use App\Models\SavingTransaction;
use App\Models\SedekahTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class QcTransactionService
{
    public function __construct(
        private InventoryService $inventoryService,
    ) {}

    /**
     * Process QC for a Saving Transaction.
     * $qcData should be an array mapped by item ID:
     * [
     *    item_id => ['berat_bersih' => 10, 'catatan_qc' => '...'],
     *    ...
     * ]
     */
    public function processSavingQc(
        SavingTransaction $transaction,
        array $qcData,
        ?User $processedBy = null,
    ): SavingTransaction {
        if ($transaction->status === 'selesai') {
            throw new InvalidArgumentException('Transaksi ini sudah melalui proses QC (selesai).');
        }

        return DB::transaction(function () use ($transaction, $qcData, $processedBy) {
            $totalDeductedValue = 0.0;

            foreach ($transaction->items as $item) {
                if (!isset($qcData[$item->id])) {
                    continue; // Skip if no QC data for this item (assumes no change)
                }

                $data = $qcData[$item->id];
                $beratBersih = (float) $data['berat_bersih'];
                $catatanQc = $data['catatan_qc'] ?? null;

                if ($beratBersih < 0) {
                    throw new InvalidArgumentException('Berat bersih tidak boleh negatif.');
                }
                
                if ($beratBersih > (float) $item->quantity) {
                    throw new InvalidArgumentException('Berat bersih tidak boleh melebihi berat kotor (setoran).');
                }

                $difference = (float) $item->quantity - $beratBersih;

                // Only process deduction if there is a difference
                if ($difference > 0) {
                    // 1. Deduct Inventory
                    // The original item is retrieved to pass to inventory service
                    $wasteItem = $item->item;
                    $this->inventoryService->remove(
                        item: $wasteItem,
                        source: InventoryService::SOURCE_NABUNG,
                        quantity: $difference,
                        reason: 'qc_correction',
                        sourceRef: $transaction,
                        createdBy: $processedBy,
                        notes: 'Koreksi QC Nabung: ' . $catatanQc,
                    );

                    // 2. Calculate Deducted Value
                    $deductedSubtotal = round($difference * (float) $item->price_per_unit_snapshot, 2);
                    $totalDeductedValue += $deductedSubtotal;
                }

                // Update the item
                $item->update([
                    'berat_bersih' => $beratBersih,
                    'catatan_qc' => $catatanQc,
                ]);
            }

            // Deduct Saldo and Points if there is a deducted value
            if ($totalDeductedValue > 0) {
                $nasabah = $transaction->user;
                $balance = Balance::where('user_id', $nasabah->id)->lockForUpdate()->first();
                
                if (!$balance) {
                    throw new InvalidArgumentException('Saldo nasabah tidak ditemukan.');
                }

                $newSaldoTertahan = (float) $balance->saldo_tertahan - $totalDeductedValue;
                if ($newSaldoTertahan < 0) {
                    $newSaldoTertahan = 0;
                }

                // Recalculate deducted points based on the snapshot rate used during creation
                $originalTotalValue = (float) $transaction->total_value;
                $originalPoints = (int) $transaction->points_awarded;
                
                $rate = $originalTotalValue > 0 ? ($originalPoints / $originalTotalValue) : 0;
                $deductedPoints = (int) floor($totalDeductedValue * $rate);

                $newPoints = (int) $balance->points - $deductedPoints;
                if ($newPoints < 0) {
                    $newPoints = 0;
                }

                $balance->saldo_tertahan = $newSaldoTertahan;
                $balance->points = $newPoints;
                $balance->save();

                // Log Balance History
                BalanceHistory::create([
                    'user_id' => $nasabah->id,
                    'bucket' => 'tertahan',
                    'type' => 'koreksi_qc',
                    'amount' => -$totalDeductedValue,
                    'balance_after' => $balance->saldo_tertahan,
                    'source_type' => SavingTransaction::class,
                    'source_id' => $transaction->id,
                    'description' => 'Koreksi QC (Nabung) #' . $transaction->id,
                    'created_by' => $processedBy?->id,
                ]);

                // Log Point History if applicable
                if ($deductedPoints > 0) {
                    PointHistory::create([
                        'user_id' => $nasabah->id,
                        'point_rule_id' => null, // Correction, no specific rule
                        'type' => 'koreksi_qc',
                        'points' => -$deductedPoints,
                        'balance_after' => $balance->points,
                        'rate_snapshot' => $rate,
                        'source_type' => SavingTransaction::class,
                        'source_id' => $transaction->id,
                        'description' => 'Koreksi QC Poin (Nabung) #' . $transaction->id,
                        'created_by' => $processedBy?->id,
                    ]);
                }

                // Update Transaction Headers
                $transaction->update([
                    'total_value' => (float) $transaction->total_value - $totalDeductedValue,
                    'points_awarded' => (int) $transaction->points_awarded - $deductedPoints,
                    'status' => 'selesai',
                ]);
            } else {
                // Just update status if no deductions
                $transaction->update(['status' => 'selesai']);
            }

            return $transaction;
        });
    }

    /**
     * Process QC for a Sedekah Transaction.
     */
    public function processSedekahQc(
        SedekahTransaction $transaction,
        array $qcData,
        ?User $processedBy = null,
    ): SedekahTransaction {
        if ($transaction->status === 'selesai') {
            throw new InvalidArgumentException('Transaksi ini sudah melalui proses QC (selesai).');
        }

        return DB::transaction(function () use ($transaction, $qcData, $processedBy) {
            foreach ($transaction->items as $item) {
                if (!isset($qcData[$item->id])) {
                    continue;
                }

                $data = $qcData[$item->id];
                $beratBersih = (float) $data['berat_bersih'];
                $catatanQc = $data['catatan_qc'] ?? null;

                if ($beratBersih < 0) {
                    throw new InvalidArgumentException('Berat bersih tidak boleh negatif.');
                }
                
                if ($beratBersih > (float) $item->quantity) {
                    throw new InvalidArgumentException('Berat bersih tidak boleh melebihi berat kotor (setoran).');
                }

                $difference = (float) $item->quantity - $beratBersih;

                if ($difference > 0) {
                    $wasteItem = $item->item;
                    $this->inventoryService->remove(
                        item: $wasteItem,
                        source: InventoryService::SOURCE_SEDEKAH,
                        quantity: $difference,
                        reason: 'qc_correction',
                        sourceRef: $transaction,
                        createdBy: $processedBy,
                        notes: 'Koreksi QC Sedekah: ' . $catatanQc,
                    );
                }

                $item->update([
                    'berat_bersih' => $beratBersih,
                    'catatan_qc' => $catatanQc,
                ]);
            }

            $transaction->update(['status' => 'selesai']);

            return $transaction;
        });
    }
}
