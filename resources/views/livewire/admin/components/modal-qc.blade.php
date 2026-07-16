<?php

use App\Models\SavingTransaction;
use App\Models\SedekahTransaction;
use App\Services\QcTransactionService;
use Livewire\Attributes\On;
use Livewire\Component;
use Mary\Traits\Toast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

new class extends Component {
    use Toast;

    public bool $show = false;
    public $transactionId = null;
    public string $type = '';
    public array $items = [];
    public array $qcData = [];

    #[On('open-qc-modal')]
    public function openModal($transactionId, $type)
    {
        $this->transactionId = $transactionId;
        $this->type = $type;
        $this->qcData = [];
        
        if ($this->type === 'nabung') {
            $transaction = SavingTransaction::with('items.wasteItem')->findOrFail($this->transactionId);
        } else {
            $transaction = SedekahTransaction::with('items.item')->findOrFail($this->transactionId);
        }
        
        $this->items = $transaction->items->toArray();

        foreach ($this->items as $item) {
            $this->qcData[$item['id']] = [
                'berat_bersih' => $item['quantity'],
                'catatan_qc' => '',
            ];
        }

        $this->show = true;
    }

    public function processQc(QcTransactionService $qcService)
    {
        try {
            DB::beginTransaction();

            if ($this->type === 'nabung') {
                $transaction = SavingTransaction::with('items.item', 'user')->findOrFail($this->transactionId);
                $qcService->processSavingQc($transaction, $this->qcData, auth()->user());
            } else {
                $transaction = SedekahTransaction::with('items.item', 'user')->findOrFail($this->transactionId);
                $qcService->processSedekahQc($transaction, $this->qcData, auth()->user());
            }

            DB::commit();

            $this->success('Proses Quality Control berhasil disimpan.');
            $this->show = false;
            $this->dispatch('qc-processed');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('QC Error: ' . $e->getMessage());
            $this->error('Gagal memproses QC: ' . $e->getMessage());
        }
    }
};
?>

<x-mary-modal wire:model="show" title="Quality Control (QC) Transaksi" class="backdrop-blur">
    <div class="space-y-6">
        @if(count($items) > 0)
            <div class="bg-base-200/50 p-4 rounded-xl border border-base-300">
                <div class="font-semibold mb-4 text-base-content/80">Daftar Barang (Setoran)</div>
                <div class="space-y-4">
                    @foreach($items as $item)
                        @php
                            $itemName = $item['item_name_snapshot'] ?? ($type === 'nabung' ? ($item['waste_item']['name'] ?? '-') : ($item['item']['name'] ?? '-'));
                            $qty = $item['quantity'];
                            $itemId = $item['id'];
                        @endphp
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start p-3 bg-base-100 border border-base-200 shadow-sm rounded-lg" wire:key="qc-item-{{ $itemId }}">
                            <div class="col-span-1 md:col-span-2">
                                <span class="font-bold text-primary">{{ $itemName }}</span>
                            </div>
                            
                            <x-mary-input 
                                label="Berat Kotor (Setoran)" 
                                value="{{ rtrim(rtrim(number_format((float) $qty, 2, ',', '.'), '0'), ',') }} Kg" 
                                readonly 
                                class="bg-base-200 cursor-not-allowed"
                            />
                            
                            <x-mary-input 
                                wire:model="qcData.{{ $itemId }}.berat_bersih" 
                                label="Berat Bersih (Valid)" 
                                type="number"
                                step="0.001"
                                min="0"
                                max="{{ $qty }}"
                                suffix="Kg"
                                required
                            />
                            
                            <div class="col-span-1 md:col-span-2">
                                <x-mary-textarea 
                                    wire:model="qcData.{{ $itemId }}.catatan_qc" 
                                    label="Catatan QC (Alasan Penyusutan)" 
                                    placeholder="Opsional, misal: Kardus basah, ada campuran plastik..." 
                                    rows="2"
                                />
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <x-slot:actions>
                <x-mary-button label="Batal" @click="$wire.show = false" class="btn-ghost" />
                <x-mary-button label="Simpan Hasil QC" wire:click="processQc" class="btn-primary" spinner />
            </x-slot:actions>
        @else
            <div class="text-center italic text-base-content/60">Tidak ada item dalam transaksi ini.</div>
        @endif
    </div>
</x-mary-modal>