<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\User;
use App\Models\WasteItem;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProcessingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_is_gated_by_role(): void
    {
        $this->get(route('admin.processing.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_create_processing_via_component(): void
    {
        $admin = User::factory()->admin()->create();
        $item = WasteItem::factory()->create();
        $product = Product::factory()->create(['stock' => 0]);

        app(InventoryService::class)->add(
            item: $item,
            source: InventoryService::SOURCE_SEDEKAH,
            quantity: 50,
            reason: 'adjustment',
        );

        $this->actingAs($admin);

        Livewire::test('pages::admin.processing.create')
            ->set('inputs.0.waste_item_id', $item->id)
            ->set('inputs.0.quantity', '8')
            ->call('addOutput')
            ->set('outputs.0.product_id', $product->id)
            ->set('outputs.0.quantity', '4')
            ->set('notes', 'Olah paving')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.processing.index'));

        $this->assertDatabaseHas('processing_transactions', [
            'total_input_weight' => '8.000',
            'created_by' => $admin->id,
        ]);

        $this->assertSame('4.000', (string) $product->refresh()->stock);
    }

    public function test_form_requires_at_least_one_input(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test('pages::admin.processing.create')
            ->call('save')
            ->assertHasErrors(['inputs.0.waste_item_id', 'inputs.0.quantity']);
    }

    public function test_output_quantity_is_auto_calculated_from_conversion_ratio(): void
    {
        $admin = User::factory()->admin()->create();
        $item = WasteItem::factory()->create();
        $product = Product::factory()->create(['kg_per_unit' => 3]);

        app(InventoryService::class)->add(
            item: $item,
            source: InventoryService::SOURCE_SEDEKAH,
            quantity: 50,
            reason: 'adjustment',
        );

        $this->actingAs($admin);

        Livewire::test('pages::admin.processing.create')
            ->set('inputs.0.waste_item_id', $item->id)
            ->set('inputs.0.quantity', '9')
            ->call('addOutput')
            ->set('outputs.0.product_id', $product->id)
            ->assertSet('outputs.0.quantity', '3');
    }

    public function test_output_quantity_recalculates_when_input_quantity_changes(): void
    {
        $admin = User::factory()->admin()->create();
        $item = WasteItem::factory()->create();
        $product = Product::factory()->create(['kg_per_unit' => 3]);

        app(InventoryService::class)->add(
            item: $item,
            source: InventoryService::SOURCE_SEDEKAH,
            quantity: 50,
            reason: 'adjustment',
        );

        $this->actingAs($admin);

        Livewire::test('pages::admin.processing.create')
            ->set('inputs.0.waste_item_id', $item->id)
            ->set('inputs.0.quantity', '9')
            ->call('addOutput')
            ->set('outputs.0.product_id', $product->id)
            ->assertSet('outputs.0.quantity', '3')
            ->set('inputs.0.quantity', '6')
            ->assertSet('outputs.0.quantity', '2');
    }

    public function test_manual_override_stops_auto_calculation_until_reset(): void
    {
        $admin = User::factory()->admin()->create();
        $item = WasteItem::factory()->create();
        $product = Product::factory()->create(['kg_per_unit' => 3]);

        app(InventoryService::class)->add(
            item: $item,
            source: InventoryService::SOURCE_SEDEKAH,
            quantity: 50,
            reason: 'adjustment',
        );

        $this->actingAs($admin);

        Livewire::test('pages::admin.processing.create')
            ->set('inputs.0.waste_item_id', $item->id)
            ->set('inputs.0.quantity', '9')
            ->call('addOutput')
            ->set('outputs.0.product_id', $product->id)
            ->assertSet('outputs.0.quantity', '3')
            ->set('outputs.0.quantity', '10')
            // manual override: further input changes should NOT overwrite it
            ->set('inputs.0.quantity', '6')
            ->assertSet('outputs.0.quantity', '10')
            ->call('resetToAuto', 0)
            ->assertSet('outputs.0.quantity', '2');
    }

    public function test_no_suggestion_when_product_has_no_conversion_ratio(): void
    {
        $admin = User::factory()->admin()->create();
        $item = WasteItem::factory()->create();
        $product = Product::factory()->create(['kg_per_unit' => null]);

        app(InventoryService::class)->add(
            item: $item,
            source: InventoryService::SOURCE_SEDEKAH,
            quantity: 50,
            reason: 'adjustment',
        );

        $this->actingAs($admin);

        Livewire::test('pages::admin.processing.create')
            ->set('inputs.0.waste_item_id', $item->id)
            ->set('inputs.0.quantity', '9')
            ->call('addOutput')
            ->set('outputs.0.product_id', $product->id)
            ->assertSet('outputs.0.quantity', '');
    }

    public function test_disallowed_material_is_rejected_for_restricted_product(): void
    {
        $admin = User::factory()->admin()->create();
        // 'LG1' (Besi) bukan plastik & TIDAK ada di daftar bahan yang diperbolehkan untuk Kursi.
        $metal = WasteItem::factory()->create(['code' => 'LG1', 'name' => 'Besi 1']);
        $kursi = Product::factory()->create(['name' => 'Kursi', 'kg_per_unit' => 3, 'stock' => 0]);

        app(InventoryService::class)->add(
            item: $metal,
            source: InventoryService::SOURCE_SEDEKAH,
            quantity: 50,
            reason: 'adjustment',
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('tidak diperbolehkan untuk produk Kursi');

        app(\App\Services\ProcessingTransactionService::class)->create(
            inputs: [['waste_item_id' => $metal->id, 'quantity' => 3]],
            outputs: [['product_id' => $kursi->id, 'quantity' => 1]],
            createdBy: $admin,
        );

        $this->assertDatabaseCount('processing_transactions', 0);
    }

    public function test_allowed_material_passes_for_restricted_product(): void
    {
        $admin = User::factory()->admin()->create();
        // 'HDPE' di-seed oleh migrasi lineup & termasuk bahan yang diperbolehkan untuk Kursi.
        $hdpe = WasteItem::where('code', 'HDPE')->firstOrFail();
        $kursi = Product::factory()->create(['name' => 'Kursi', 'kg_per_unit' => 3, 'stock' => 0]);

        app(InventoryService::class)->add(
            item: $hdpe,
            source: InventoryService::SOURCE_SEDEKAH,
            quantity: 50,
            reason: 'adjustment',
        );

        app(\App\Services\ProcessingTransactionService::class)->create(
            inputs: [['waste_item_id' => $hdpe->id, 'quantity' => 6]],
            outputs: [['product_id' => $kursi->id, 'quantity' => 2]],
            createdBy: $admin,
        );

        $this->assertDatabaseHas('processing_transactions', ['total_input_weight' => '6.000']);
        $this->assertSame('2.000', (string) $kursi->refresh()->stock);
    }
}
