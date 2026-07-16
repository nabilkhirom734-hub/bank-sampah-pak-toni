<?php

declare(strict_types=1);

namespace Tests\Feature\Livewire;

use App\Models\SavingTransaction;
use App\Models\SedekahTransaction;
use App\Models\User;
use App\Models\WasteItem;
use App\Models\WastePrice;
use App\Models\PointRule;
use App\Services\SavingTransactionService;
use App\Services\SedekahTransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Livewire\Livewire;
use Tests\TestCase;
use App\Services\QcTransactionService;

class ModalQcTest extends TestCase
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

    public function test_modal_qc_loads_saving_transaction(): void
    {
        PointRule::factory()->create(['points_per_rupiah' => 0.001, 'effective_from' => now()->subDay()]);
        $admin = User::factory()->admin()->create();
        $nasabah = User::factory()->nasabah()->create(['is_member' => true, 'member_joined_at' => now()]);
        $item = $this->itemWithPrice();

        $transaction = app(SavingTransactionService::class)->create(
            $nasabah,
            [['waste_item_id' => $item->id, 'quantity' => 5]],
            notes: 'Test',
            createdBy: $admin,
        );

        // test open-qc-modal event populates modal
        Livewire::test('admin.components.modal-qc')
            ->dispatch('open-qc-modal', transactionId: $transaction->id, type: 'nabung')
            ->assertSet('show', true)
            ->assertSet('transactionId', $transaction->id)
            ->assertSet('type', 'nabung')
            ->assertCount('items', 1)
            ->assertSee($item->name); 
    }
}
