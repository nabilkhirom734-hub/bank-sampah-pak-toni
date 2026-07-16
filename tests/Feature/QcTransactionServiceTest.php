<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PointRule;
use App\Models\SavingTransaction;
use App\Models\SedekahTransaction;
use App\Models\User;
use App\Models\WasteItem;
use App\Models\WastePrice;
use App\Models\Inventory;
use App\Services\InventoryService;
use App\Services\QcTransactionService;
use App\Services\SavingTransactionService;
use App\Services\SedekahTransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QcTransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    private function itemWithPrice(float $price = 3000): WasteItem
    {
        $item = WasteItem::factory()->create(['price_per_unit' => $price]);
        WastePrice::factory()->create([
            'waste_item_id' => $item->id,
            'price_per_unit' => $price,
            'effective_from' => now()->subDay()->toDateString(),
        ]);

        return $item->fresh('currentPrice');
    }

    private function activePointRule(float $rate = 0.001): PointRule
    {
        return PointRule::factory()->create([
            'points_per_rupiah' => $rate,
            'effective_from' => now()->subDay()->toDateString(),
        ]);
    }

    public function test_qc_saving_reduces_inventory_and_balance_when_berat_bersih_is_lower(): void
    {
        $this->activePointRule(0.001); // 1 point per 1000 rupiah

        $admin = User::factory()->admin()->create();
        $nasabah = User::factory()->nasabah()->create(['is_member' => true, 'member_joined_at' => now()]);
        $item = $this->itemWithPrice(3000);

        // 1. Create transaction: 10 kg
        $transaction = app(SavingTransactionService::class)->create(
            $nasabah,
            [['waste_item_id' => $item->id, 'quantity' => 10]], // 30,000 rupiah -> 30 points
            notes: 'Test',
            createdBy: $admin,
        );

        $transaction->refresh();
        $this->assertEquals('menunggu_qc', $transaction->status);
        $this->assertEquals(30, $nasabah->balance()->first()->points);
        $this->assertEquals(30000, $nasabah->balance()->first()->saldo_tertahan);

        $inv = Inventory::where('waste_item_id', $item->id)->where('source', InventoryService::SOURCE_NABUNG)->first();
        $this->assertEquals(10, $inv->stock);

        // 2. Perform QC: valid weight is 8 kg (2 kg difference)
        $qcData = [
            $transaction->items->first()->id => [
                'berat_bersih' => 8,
                'catatan_qc' => 'Kardus basah 2kg',
            ]
        ];

        app(QcTransactionService::class)->processSavingQc($transaction, $qcData, $admin);

        $transaction->refresh();
        $this->assertEquals('selesai', $transaction->status);

        $txItem = $transaction->items->first();
        $this->assertEquals(8, $txItem->berat_bersih);
        $this->assertEquals('Kardus basah 2kg', $txItem->catatan_qc);

        // Check Inventory
        $inv->refresh();
        $this->assertEquals(8, $inv->stock); // Reduced by 2

        // Check Balance
        // 8 kg * 3000 = 24,000. Balance was 30,000. It should be reduced by 6,000.
        // Points: 24,000 * 0.001 = 24 points. Points were 30. It should be reduced by 6.
        $nasabah->refresh();
        $this->assertEquals(24000, $nasabah->balance()->first()->saldo_tertahan);
        $this->assertEquals(24, $nasabah->balance()->first()->points);

        // Check Point History
        $this->assertDatabaseHas('point_histories', [
            'user_id' => $nasabah->id,
            'type' => 'koreksi_qc',
            'points' => -6,
        ]);

        // Check Balance History
        $this->assertDatabaseHas('balance_histories', [
            'user_id' => $nasabah->id,
            'bucket' => 'tertahan',
            'type' => 'koreksi_qc',
            'amount' => '-6000.00',
        ]);
    }

    public function test_qc_saving_no_change_when_berat_bersih_equals_kotor(): void
    {
        $admin = User::factory()->admin()->create();
        $nasabah = User::factory()->nasabah()->create();
        $item = $this->itemWithPrice(3000);

        $transaction = app(SavingTransactionService::class)->create(
            $nasabah,
            [['waste_item_id' => $item->id, 'quantity' => 10]],
            notes: 'Test',
            createdBy: $admin,
        );

        $qcData = [
            $transaction->items->first()->id => [
                'berat_bersih' => 10,
                'catatan_qc' => 'OK',
            ]
        ];

        app(QcTransactionService::class)->processSavingQc($transaction, $qcData, $admin);

        $transaction->refresh();
        $this->assertEquals('selesai', $transaction->status);
        $this->assertEquals(10, $transaction->items->first()->berat_bersih);
        
        $nasabah->refresh();
        $this->assertEquals(30000, $nasabah->balance()->first()->saldo_tertahan);

        // Ensure no correction history
        $this->assertDatabaseMissing('balance_histories', [
            'user_id' => $nasabah->id,
            'type' => 'koreksi_qc',
        ]);
    }

    public function test_qc_sedekah_reduces_inventory(): void
    {
        $admin = User::factory()->admin()->create();
        $item = WasteItem::factory()->create();

        $transaction = app(SedekahTransactionService::class)->create(
            [['waste_item_id' => $item->id, 'quantity' => 5]],
            createdBy: $admin,
        );

        $inv = Inventory::where('waste_item_id', $item->id)->where('source', InventoryService::SOURCE_SEDEKAH)->first();
        $this->assertEquals(5, $inv->stock);

        $qcData = [
            $transaction->items->first()->id => [
                'berat_bersih' => 3.5,
                'catatan_qc' => 'Kotor',
            ]
        ];

        app(QcTransactionService::class)->processSedekahQc($transaction, $qcData, $admin);

        $transaction->refresh();
        $this->assertEquals('selesai', $transaction->status);
        
        $inv->refresh();
        $this->assertEquals(3.5, $inv->stock);
    }

    public function test_qc_fails_if_berat_bersih_greater_than_kotor(): void
    {
        $admin = User::factory()->admin()->create();
        $nasabah = User::factory()->nasabah()->create();
        $item = $this->itemWithPrice(3000);

        $transaction = app(SavingTransactionService::class)->create(
            $nasabah,
            [['waste_item_id' => $item->id, 'quantity' => 10]],
            notes: 'Test',
            createdBy: $admin,
        );

        $qcData = [
            $transaction->items->first()->id => [
                'berat_bersih' => 12,
                'catatan_qc' => '',
            ]
        ];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Berat bersih tidak boleh melebihi berat kotor (setoran).');

        app(QcTransactionService::class)->processSavingQc($transaction, $qcData, $admin);
    }
}
