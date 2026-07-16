<?php

use App\Models\Inventory;
use App\Models\Product;
use App\Models\WasteItem;
use App\Services\InventoryService;
use App\Services\ProcessingTransactionService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Mary\Traits\Toast;

new #[Title('Pengolahan Baru')] class extends Component {
    use Toast;

    public string $notes = '';

    /** @var array<int, array{waste_item_id: ?int, quantity: string}> */
    public array $inputs = [];

    /** @var array<int, array{product_id: ?int, quantity: string}> */
    public array $outputs = [];

    /**
     * Per output-row flag: true kalau jumlahnya masih mengikuti hitungan
     * otomatis (total input ÷ rasio produk). Begitu operator mengetik
     * jumlah sendiri, baris itu ditandai manual dan tidak lagi ditimpa.
     *
     * @var array<int, bool>
     */
    public array $outputsAuto = [];

    public float $totalInput = 0.0;

    public function mount(): void
    {
        $this->inputs = [['waste_item_id' => null, 'quantity' => '']];
        $this->outputs = [];
        $this->outputsAuto = [];
        $this->recalcTotalInput();
    }

    /**
     * Livewire lifecycle hook: dipanggil setiap ada properti publik yang
     * berubah lewat request dari front-end (wire:model), bukan saat kita
     * mengubah properti secara programatik di PHP. Jadi aman dari infinite
     * loop ketika recalcOutput() ikut menulis ke $this->outputs di dalam sini.
     */
    public function updated(string $name): void
    {
        if (preg_match('/^inputs\.\d+\.(waste_item_id|quantity)$/', $name)) {
            $this->recalcTotalInput();
            $this->recalcAllAutoOutputs();

            return;
        }

        if (preg_match('/^outputs\.(\d+)\.product_id$/', $name, $m)) {
            $index = (int) $m[1];
            $this->outputsAuto[$index] = true;
            $this->recalcOutput($index);

            return;
        }

        if (preg_match('/^outputs\.(\d+)\.quantity$/', $name, $m)) {
            // Operator mengetik manual: berhenti mengikuti hitungan otomatis.
            $this->outputsAuto[(int) $m[1]] = false;
        }
    }

    private function recalcTotalInput(): void
    {
        $this->totalInput = (float) collect($this->inputs)
            ->sum(fn ($i) => (float) ($i['quantity'] ?? 0));
    }

    private function recalcAllAutoOutputs(): void
    {
        foreach ($this->outputs as $index => $_) {
            if ($this->outputsAuto[$index] ?? false) {
                $this->recalcOutput($index);
            }
        }
    }

    private function recalcOutput(int $index): void
    {
        $suggestion = $this->outputSuggestion($index);

        $this->outputs[$index]['quantity'] = $suggestion !== null ? (string) $suggestion['quantity'] : '';
    }

    public function resetToAuto(int $index): void
    {
        $this->outputsAuto[$index] = true;
        $this->recalcOutput($index);
    }

    #[Computed]
    public function itemOptions(): array
    {
        $stocks = Inventory::query()
            ->where('source', InventoryService::SOURCE_SEDEKAH)
            ->pluck('stock', 'waste_item_id');

        return WasteItem::active()
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'unit'])
            ->map(function (WasteItem $wi) use ($stocks) {
                $stock = (float) ($stocks[$wi->id] ?? 0);

                return [
                    'id' => $wi->id,
                    'name' => "{$wi->code} — {$wi->name} · ".__('stok').': '
                        .rtrim(rtrim(number_format($stock, 3, ',', '.'), '0'), ',')
                        .' '.$wi->unit,
                    'stock' => $stock,
                    'unit' => $wi->unit,
                ];
            })
            ->toArray();
    }

    #[Computed]
    public function productOptions(): array
    {
        return Product::active()
            ->orderBy('name')
            ->get(['id', 'name', 'unit', 'kg_per_unit'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name.' ('.$p->unit.')',
                'unit' => $p->unit,
                'kg_per_unit' => $p->kg_per_unit !== null ? (float) $p->kg_per_unit : null,
            ])
            ->toArray();
    }


    public function addInput(): void
    {
        $this->inputs[] = ['waste_item_id' => null, 'quantity' => ''];
        $this->recalcTotalInput();
    }

    public function removeInput(int $index): void
    {
        unset($this->inputs[$index]);
        $this->inputs = array_values($this->inputs);

        if (empty($this->inputs)) {
            $this->addInput();
        }

        $this->recalcTotalInput();
        $this->recalcAllAutoOutputs();
    }

    public function addOutput(): void
    {
        $this->outputs[] = ['product_id' => null, 'quantity' => ''];
        $this->outputsAuto[] = true;
    }

    /**
     * Estimasi jumlah output berdasarkan total input (kg) dan rasio konversi
     * produk yang dipilih. Return null kalau belum bisa dihitung (produk belum
     * dipilih, produk tidak punya rasio, atau total input masih 0).
     *
     * @return array{quantity: float, ratio: float, total_input: float}|null
     */
    public function outputSuggestion(int $index): ?array
    {
        $item = $this->outputs[$index] ?? null;

        if (! $item || ! $item['product_id']) {
            return null;
        }

        $productOpt = collect($this->productOptions)->firstWhere('id', (int) $item['product_id']);

        if (! $productOpt || ! $productOpt['kg_per_unit']) {
            return null;
        }

        $totalInputKg = $this->totalInput;

        if ($totalInputKg <= 0) {
            return null;
        }

        $suggestedQty = floor($totalInputKg / $productOpt['kg_per_unit']);

        if ($suggestedQty <= 0) {
            return null;
        }

        return [
            'quantity' => $suggestedQty,
            'ratio' => (float) $productOpt['kg_per_unit'],
            'total_input' => $totalInputKg,
        ];
    }

    public function removeOutput(int $index): void
    {
        unset($this->outputs[$index], $this->outputsAuto[$index]);
        $this->outputs = array_values($this->outputs);
        $this->outputsAuto = array_values($this->outputsAuto);
    }

    public function rules(): array
    {
        $rules = [
            'notes' => ['nullable', 'string', 'max:1000'],
            'inputs' => ['required', 'array', 'min:1'],
            'inputs.*.waste_item_id' => ['required', 'integer', 'exists:waste_items,id'],
            'inputs.*.quantity' => ['required', 'numeric', 'gt:0'],
            'outputs' => ['array'],
        ];

        foreach ($this->outputs as $idx => $_) {
            $rules["outputs.{$idx}.product_id"] = ['required', 'integer', 'exists:products,id'];
            $rules["outputs.{$idx}.quantity"] = ['required', 'numeric', 'gt:0'];
        }

        return $rules;
    }

    public function save(ProcessingTransactionService $service): void
    {
        $this->validate();

        try {
            $transaction = $service->create(
                inputs: array_map(fn ($item) => [
                    'waste_item_id' => (int) $item['waste_item_id'],
                    'quantity' => (float) $item['quantity'],
                ], $this->inputs),
                outputs: array_map(fn ($item) => [
                    'product_id' => (int) $item['product_id'],
                    'quantity' => (float) $item['quantity'],
                ], $this->outputs),
                notes: $this->notes !== '' ? $this->notes : null,
                createdBy: Auth::user(),
            );
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return;
        }

        $this->success(__('Pengolahan #:id tersimpan.', ['id' => $transaction->id]));
        $this->redirect(route('admin.processing.index'), navigate: true);
    }
}; ?>

<section class="w-full">
    <x-mary-header
        title="{{ __('Pengolahan Baru') }}"
        subtitle="{{ __('Input sampah sedekah yang dipakai + produk olahan yang dihasilkan.') }}"
        separator
    >
        <x-slot:actions>
            <x-mary-button label="{{ __('Batal') }}" icon="o-arrow-uturn-left" link="{{ route('admin.processing.index') }}" />
        </x-slot:actions>
    </x-mary-header>

    <div class="mb-4 rounded-lg border border-secondary/20 bg-secondary/5 p-3 text-sm text-base-content/80">
        {{ __('Pengolahan hanya boleh mengambil dari pool sampah sedekah. Pool nabung terpisah untuk dijual ke mitra.') }}
    </div>

    <form wire:submit="save" class="max-w-4xl space-y-6">
        {{-- Input section --}}
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold">{{ __('Input: Sampah sedekah yang dipakai') }}</h3>
                <x-mary-button
                    id="add-input"
                    icon="o-plus"
                    label="{{ __('Tambah') }}"
                    wire:click="addInput"
                    type="button"
                    class="btn-sm btn-ghost"
                />
            </div>

            <div class="space-y-3" wire:key="inputs-list-{{ count($inputs) }}">
                @foreach ($inputs as $index => $item)
                    @php
                        $itemOpt = collect($this->itemOptions)->firstWhere('id', $item['waste_item_id']);
                        $qty = (float) ($item['quantity'] ?? 0);
                    @endphp
                    <div wire:key="pin-{{ $index }}" class="card bg-base-100 border border-base-300">
                        <div class="card-body p-4 gap-2">
                            <div class="grid gap-3 md:grid-cols-12">
                                <div class="md:col-span-8">
                                    <x-mary-select
                                        wire:model.live="inputs.{{ $index }}.waste_item_id"
                                        label="{{ __('Barang sampah') }}"
                                        :options="$this->itemOptions"
                                        option-label="name"
                                        option-value="id"
                                        placeholder="{{ __('Pilih barang') }}"
                                        icon="o-hashtag"
                                    />
                                </div>
                                <div class="md:col-span-3">
                                    <x-mary-input
                                        wire:model.live="inputs.{{ $index }}.quantity"
                                        label="{{ __('Jumlah') }}"
                                        type="number"
                                        step="0.001"
                                        min="0"
                                        :suffix="$itemOpt['unit'] ?? 'kg'"
                                    />
                                </div>
                                <div class="md:col-span-1 flex md:items-end">
                                    <x-mary-button
                                        id="remove-input-{{ $index }}"
                                        icon="o-trash"
                                        wire:click="removeInput({{ $index }})"
                                        type="button"
                                        class="btn-ghost btn-sm w-full text-error"
                                    />
                                </div>
                            </div>

                            @if ($itemOpt && $qty > 0 && $qty > $itemOpt['stock'])
                                <x-mary-badge value="{{ __('Stok sedekah tidak cukup') }}" class="badge-error badge-soft self-start" />
                            @endif

                            @error("inputs.{$index}.waste_item_id")
                                <div class="text-sm text-error">{{ $message }}</div>
                            @enderror
                            @error("inputs.{$index}.quantity")
                                <div class="text-sm text-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Output section --}}
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-semibold">{{ __('Output: Produk yang dihasilkan') }}</h3>
                    <p class="text-xs text-base-content/60">{{ __('Opsional — kosongkan jika hanya memproses tanpa produk jadi.') }}</p>
                </div>
                <x-mary-button
                    id="add-output"
                    icon="o-plus"
                    label="{{ __('Tambah') }}"
                    wire:click="addOutput"
                    type="button"
                    class="btn-sm btn-ghost"
                />
            </div>

            <div class="space-y-3" wire:key="outputs-list-{{ count($outputs) }}">
                @forelse ($outputs as $index => $item)
                    @php
                        $productOpt = collect($this->productOptions)->firstWhere('id', $item['product_id']);
                        $isAuto = $outputsAuto[$index] ?? false;
                        $suggestion = $this->outputSuggestion($index);
                    @endphp
                    <div wire:key="pout-{{ $index }}" class="card bg-base-100 border border-base-300">
                        <div class="card-body p-4 gap-2">
                            <div class="grid gap-3 md:grid-cols-12">
                                <div class="md:col-span-8">
                                    <x-mary-select
                                        wire:model.live="outputs.{{ $index }}.product_id"
                                        label="{{ __('Produk') }}"
                                        :options="$this->productOptions"
                                        option-label="name"
                                        option-value="id"
                                        placeholder="{{ __('Pilih produk') }}"
                                        icon="o-cube"
                                    />
                                </div>
                                <div class="md:col-span-3">
                                    <x-mary-input
                                        wire:model.live="outputs.{{ $index }}.quantity"
                                        label="{{ __('Jumlah') }}"
                                        type="number"
                                        step="0.001"
                                        min="0"
                                        :suffix="$productOpt['unit'] ?? 'pcs'"
                                    />
                                </div>
                                <div class="md:col-span-1 flex md:items-end">
                                    <x-mary-button
                                        id="remove-output-{{ $index }}"
                                        icon="o-trash"
                                        wire:click="removeOutput({{ $index }})"
                                        type="button"
                                        class="btn-ghost btn-sm w-full text-error"
                                    />
                                </div>
                            </div>

                            @error("outputs.{$index}.product_id")
                                <div class="text-sm text-error">{{ $message }}</div>
                            @enderror
                            @error("outputs.{$index}.quantity")
                                <div class="text-sm text-error">{{ $message }}</div>
                            @enderror

                            @if ($productOpt && $productOpt['kg_per_unit'])
                                @if ($isAuto)
                                    <div class="flex flex-wrap items-center gap-2 rounded-lg border border-success/30 bg-success/10 px-3 py-2 text-xs text-base-content/80">
                                        <span>
                                            ⚙️ {{ __('Dihitung otomatis dari total input :total kg (rasio :ratio kg/unit)', [
                                                'total' => number_format($this->totalInput, 3, ',', '.'),
                                                'ratio' => number_format($productOpt['kg_per_unit'], 4, ',', '.'),
                                            ]) }}
                                        </span>
                                    </div>
                                @else
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-warning/30 bg-warning/10 px-3 py-2 text-xs text-base-content/80">
                                        <span>{{ __('Jumlah diubah manual, tidak lagi mengikuti hitungan otomatis.') }}</span>
                                        <button
                                            type="button"
                                            wire:click="resetToAuto({{ $index }})"
                                            class="link link-primary font-semibold whitespace-nowrap"
                                        >
                                            {{ __('Hitung otomatis') }}
                                        </button>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                @empty
                    {{-- Anchor node: diperlukan agar Livewire morph engine dapat mendeteksi
                         perubahan ketika array outputs bertransisi dari kosong ke berisi.
                         Tanpa node ini, container yang kosong tidak punya titik referensi
                         untuk algoritma diff, sehingga INSERT node baru tidak terdeteksi. --}}
                    <div wire:key="outputs-empty-placeholder" class="hidden" aria-hidden="true"></div>
                @endforelse
            </div>
        </div>

        <x-mary-textarea wire:model="notes" label="{{ __('Catatan (opsional)') }}" rows="2" />

        <div class="rounded-xl border border-base-300 bg-base-100 p-4 flex items-center justify-between">
            <div class="text-sm text-base-content/70">{{ __('Total input') }}</div>
            <div class="text-lg font-bold">{{ number_format($totalInput, 3, ',', '.') }} kg</div>
        </div>

        <div class="flex justify-end gap-2">
            <x-mary-button label="{{ __('Batal') }}" link="{{ route('admin.processing.index') }}" />
            <x-mary-button
                type="submit"
                label="{{ __('Simpan Pengolahan') }}"
                class="btn-primary"
                spinner="save"
                data-test="processing-save-button"
            />
        </div>
    </form>
</section>
