@php
    use App\Models\Product;

    $products = Product::active()->orderBy('name')->paginate(12);
    $waNumber = preg_replace('/\D/', '', (string) config('banksampah.admin_whatsapp'));
    $cartProducts = $products
        ->getCollection()
        ->map(
            fn(Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'image' => $product->image,
                'unit' => $product->unit,
                'price' => (float) $product->price,
                'stock' => (float) $product->stock,
                'stockLimit' => max(0, (int) floor((float) $product->stock)),
            ],
        )
        ->values();
@endphp

<x-layouts::public :title="__('Merchandise')">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <header class="mb-8 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div>
                <h1 class="text-3xl font-bold">{{ __('Merchandise') }}</h1>
                <p class="text-base-content/60 mt-2">
                    {{ __('Produk hasil olahan sampah untuk pembelian atau penukaran poin.') }}</p>
            </div>

            <button type="button" class="btn btn-success btn-sm w-fit text-white" data-cart-jump>
                <x-mary-icon name="o-shopping-cart" class="size-4" />
                <span>{{ __('Keranjang') }}</span>
                <span class="badge badge-sm bg-white text-success border-none" data-cart-count>0</span>
            </button>
        </header>

        @if ($products->isEmpty())
            <div class="card bg-base-100 border border-base-300 shadow-sm rounded-2xl">
                <div class="card-body text-center text-base-content/60 py-16">
                    {{ __('Belum ada produk tersedia.') }}
                </div>
            </div>
        @else
            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start">
                <div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($products as $product)
                            @php
                                $priceLabel = 'Rp ' . number_format((float) $product->price, 0, ',', '.');
                                $stock = (float) $product->stock;
                                $stockLimit = max(0, (int) floor($stock));
                                $stockLabel =
                                    rtrim(rtrim(number_format($stock, 3, ',', '.'), '0'), ',') . ' ' . $product->unit;
                            @endphp

                            <article
                                class="card bg-base-100 border border-base-300 shadow-sm hover:shadow-lg transition-shadow overflow-hidden rounded-lg flex flex-col">
                                <figure class="aspect-square bg-primary/5">
                                    @if ($product->image)
                                        <img src="{{ $product->image }}" alt="{{ $product->name }}"
                                            class="h-full w-full object-cover" loading="lazy" />
                                    @else
                                        <div class="flex h-full w-full items-center justify-center text-primary">
                                            <x-mary-icon name="o-cube" class="size-14" />
                                        </div>
                                    @endif
                                </figure>

                                <div class="card-body p-4 gap-1 flex-1">
                                    <h2 class="font-semibold text-base line-clamp-1">{{ $product->name }}</h2>
                                    @if ($product->description)
                                        <p class="text-xs text-base-content/60 line-clamp-2">{{ $product->description }}
                                        </p>
                                    @endif

                                    <div class="text-lg text-primary font-bold mt-2">
                                        {{ $priceLabel }}
                                        <span class="text-xs font-normal text-base-content/60">/
                                            {{ $product->unit }}</span>
                                    </div>

                                    <div class="text-xs text-base-content/60">
                                        {{ __('Stok') }}: {{ $stockLabel }}
                                    </div>

                                    <button type="button" class="btn btn-success btn-sm mt-3 w-full text-white"
                                        data-add-cart data-product-id="{{ $product->id }}"
                                        @disabled($stockLimit < 1)>
                                        <x-mary-icon name="o-shopping-cart" class="size-4" />
                                        <span>{{ $stockLimit < 1 ? __('Stok habis') : __('Tambah ke Keranjang') }}</span>
                                    </button>

                                    <p class="min-h-4 text-center text-xs text-base-content/60"
                                        data-card-cart-count="{{ $product->id }}"></p>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="mt-8">
                        {{ $products->links() }}
                    </div>
                </div>

                <aside id="merchandise-cart"
                    class="card sticky top-24 bg-base-100 border border-base-300 shadow-sm rounded-lg">
                    <div class="card-body gap-4 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="flex items-center gap-2 text-lg font-bold">
                                <x-mary-icon name="o-shopping-cart" class="size-5 text-primary" />
                                <span>{{ __('Keranjang Belanja') }}</span>
                            </h2>
                            <span class="badge badge-success text-white" data-cart-count>0</span>
                        </div>

                        <div class="rounded-lg border border-dashed border-base-300 p-4 text-center text-sm text-base-content/60"
                            data-empty-cart>
                            {{ __('Keranjang masih kosong.') }}
                        </div>

                        <div class="space-y-3" data-cart-items></div>

                        <div class="rounded-lg border border-base-300 bg-base-200 p-3 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-base-content/60">{{ __('Total item') }}</span>
                                <strong data-cart-total-items>0</strong>
                            </div>
                            <div class="mt-2 flex items-center justify-between gap-3">
                                <span class="text-base-content/60">{{ __('Total belanja') }}</span>
                                <strong class="text-xl text-primary" data-cart-total-price>Rp 0</strong>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <label class="form-control w-full">
                                <span class="label-text font-semibold">{{ __('Nama Pembeli') }}</span>
                                <input type="text" class="input input-bordered w-full" autocomplete="name"
                                    data-buyer-name required />
                            </label>

                            <label class="form-control w-full">
                                <span class="label-text font-semibold">{{ __('No HP') }}</span>
                                <input type="tel" class="input input-bordered w-full" autocomplete="tel"
                                    data-buyer-phone required />
                            </label>

                            <label class="form-control w-full">
                                <span class="label-text font-semibold">{{ __('Email') }}</span>
                                <input type="email" class="input input-bordered w-full" autocomplete="email"
                                    placeholder="nama@email.com" data-buyer-email />
                            </label>

                            <label class="form-control w-full">
                                <span class="label-text font-semibold">{{ __('Alamat Pembeli') }}</span>
                                <textarea class="textarea textarea-bordered min-h-24 w-full" data-buyer-address required></textarea>
                            </label>
                        </div>

                        <label class="form-control">
                            <span class="label-text font-semibold">Provinsi Tujuan</span>
                            <select class="select select-bordered" id="province" >
                                <option value="">Memuat provinsi…</option>
                            </select>
                        </label>

                        <label class="form-control">
                            <span class="label-text font-semibold">Kota / Kabupaten</span>
                            <select class="select select-bordered" id="city" >
                                <option value="">Pilih provinsi terlebih dahulu</option>
                            </select>
                        </label>

                        <label class="form-control">
                            <span class="label-text font-semibold">Kecamatan</span>
                            <select class="select select-bordered" id="subdistrict" disabled>
                                <option value="">Pilih kota terlebih dahulu</option>
                            </select>
                        </label>

                        <label class="form-control">
                            <span class="label-text font-semibold">Kurir</span>
                            <select class="select select-bordered" id="courier">
                                <option value="jne">JNE</option>
                                <option value="jnt">J&amp;T</option>
                                <option value="sicepat">SiCepat</option>
                                <option value="pos">POS Indonesia</option>
                            </select>
                        </label>



                        <button type="button" class="btn btn-info w-full text-white" id="cekOngkir" disabled>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                            </svg>
                            Hitung Ongkir
                        </button>

                        {{-- Hasil kalkulasi ongkir --}}
                        <div id="ongkirResult" class="hidden space-y-2"></div>

                        {{-- Ringkasan total + ongkir --}}
                        <div id="ongkirSummary"
                            class="hidden rounded-lg border border-primary/20 bg-primary/5 p-3 text-sm">
                            <div class="flex justify-between gap-2">
                                <span class="text-base-content/60">Total belanja</span>
                                <span class="font-semibold" id="summarySubtotal">Rp 0</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-base-content/60">Ongkos kirim</span>
                                <span class="font-semibold text-info" id="summaryOngkir">Rp 0</span>
                            </div>
                            <div class="mt-1 flex justify-between gap-2 border-t border-primary/20 pt-1">
                                <span class="font-bold">Total</span>
                                <span class="text-lg font-bold text-primary" id="summaryTotal">Rp 0</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-1">
                            <button type="button" class="btn btn-ghost btn-sm" data-clear-cart disabled>
                                <x-mary-icon name="o-trash" class="size-4" />
                                <span>Kosongkan</span>
                            </button>

                            <button type="button"
                                class="btn btn-success btn-sm text-white disabled:cursor-not-allowed disabled:opacity-50"
                                data-checkout disabled>
                                <x-mary-icon name="o-credit-card" class="size-4" />
                                <span>Bayar Sekarang</span>
                            </button>
                        </div>


                    </div>
                </aside>
            </div>
        @endif
    </div>

    @if ($products->isNotEmpty())
        <script>
            window.merchandiseProducts = @json($cartProducts);
            window.merchandiseWhatsAppNumber = @json($waNumber);
            window.ongkirOriginId = @json(config('banksampah.origin_subdistrict_id'));
            window.checkoutUrl = '{{ route('checkout.store') }}';
            window.ongkirRoutes = {
                province: '{{ route('ongkir.province') }}',
                city: '{{ url('/ongkir/kota') }}',
                subdistrict: '{{ url('/ongkir/kecamatan') }}',
                cost: '{{ route('ongkir.cost') }}',
            };
        </script>
        <script>
            (() => {
                // ─── PRODUK & CART ───────────────────────────────────────────────────────
                const products = new Map((window.merchandiseProducts || []).map(p => [String(p.id), p]));
                const waNumber = window.merchandiseWhatsAppNumber || '';
                const cart = new Map();

                // ─── FORMAT MATA UANG ────────────────────────────────────────────────────
                /**
                 * Mengubah angka menjadi format Rupiah yang mudah dibaca.
                 * Contoh: formatRupiah(25000) → "Rp 25.000"
                 */
                const formatRupiah = (amount) =>
                    new Intl.NumberFormat('id-ID', {
                        style: 'currency',
                        currency: 'IDR',
                        maximumFractionDigits: 0,
                    }).format(amount);

                const escapeHtml = (value) => String(value ?? '')
                    .replaceAll('&', '&amp;').replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;').replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');

                const els = {
                    countBadges: document.querySelectorAll('[data-cart-count]'),
                    items: document.querySelector('[data-cart-items]'),
                    empty: document.querySelector('[data-empty-cart]'),
                    totalItems: document.querySelector('[data-cart-total-items]'),
                    totalPrice: document.querySelector('[data-cart-total-price]'),
                    clear: document.querySelector('[data-clear-cart]'),
                    checkout: document.querySelector('[data-checkout]'),
                    name: document.querySelector('[data-buyer-name]'),
                    phone: document.querySelector('[data-buyer-phone]'),
                    email: document.querySelector('[data-buyer-email]'),
                    address: document.querySelector('[data-buyer-address]'),
                    cartPanel: document.querySelector('#merchandise-cart'),
                    province: document.getElementById('province'),
                    city: document.getElementById('city'),
                    subdistrict: document.getElementById('subdistrict'),
                    courier: document.getElementById('courier'),
                    cekOngkir: document.getElementById('cekOngkir'),
                    ongkirResult: document.getElementById('ongkirResult'),
                    ongkirSummary: document.getElementById('ongkirSummary'),
                    summarySubtotal: document.getElementById('summarySubtotal'),
                    summaryOngkir: document.getElementById('summaryOngkir'),
                    summaryTotal: document.getElementById('summaryTotal'),
                };

                const getTotals = () => Array.from(cart.values()).reduce((t, i) => {
                    t.items += i.quantity;
                    t.price += i.quantity * i.product.price;
                    return t;
                }, {
                    items: 0,
                    price: 0
                });

                const requiredFormFilled = () => [els.name, els.phone, els.address].every(f => f?.value.trim().length > 0);

                // ─── RAJA ONGKIR STATE ───────────────────────────────────────────────────
                let selectedOngkir = null; // { service, description, cost, etd }

                const updateOngkirSummary = () => {
                    const totals = getTotals();
                    if (!selectedOngkir || cart.size === 0) {
                        els.ongkirSummary.classList.add('hidden');
                        return;
                    }
                    els.ongkirSummary.classList.remove('hidden');
                    const subtotal = totals.price;
                    const ongkirCost = selectedOngkir.cost;
                    els.summarySubtotal.textContent = formatRupiah(subtotal);
                    els.summaryOngkir.textContent = formatRupiah(ongkirCost);
                    els.summaryTotal.textContent = formatRupiah(subtotal + ongkirCost);
                };

                const updateCheckoutState = () => {
                    const ready = cart.size > 0 && requiredFormFilled();
                    els.checkout.disabled = !ready;
                    els.clear.disabled = cart.size === 0;
                };



                const updateProductButtons = () => {
                    document.querySelectorAll('[data-add-cart]').forEach(button => {
                        const product = products.get(String(button.dataset.productId));
                        const cartItem = cart.get(String(button.dataset.productId));
                        const quantity = cartItem?.quantity || 0;
                        const label = button.querySelector('span');
                        const countLabel = document.querySelector(
                            `[data-card-cart-count="${button.dataset.productId}"]`);

                        if (!product || product.stockLimit < 1) {
                            button.disabled = true;
                            if (label) label.textContent = 'Stok habis';
                            if (countLabel) countLabel.textContent = '';
                            return;
                        }
                        button.disabled = quantity >= product.stockLimit;
                        if (label) label.textContent = quantity > 0 ? 'Tambah lagi' : 'Tambah ke Keranjang';
                        if (countLabel) countLabel.textContent = quantity > 0 ? `${quantity} di keranjang` : '';
                    });
                };

                const renderCart = () => {
                    const totals = getTotals();
                    els.countBadges.forEach(b => b.textContent = totals.items);
                    els.totalItems.textContent = totals.items;
                    els.totalPrice.textContent = formatRupiah(totals.price);
                    els.empty.classList.toggle('hidden', cart.size > 0);
                    els.items.innerHTML = '';

                    cart.forEach(({
                        product,
                        quantity
                    }) => {
                        const row = document.createElement('div');
                        row.className = 'rounded-lg border border-base-300 bg-base-100 p-3';
                        row.innerHTML = `
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="truncate text-sm font-bold">${escapeHtml(product.name)}</h3>
                                    <p class="text-xs text-base-content/60">${formatRupiah(product.price)} / ${escapeHtml(product.unit)}</p>
                                </div>
                                <button type="button" class="btn btn-ghost btn-xs text-error" data-remove-item="${product.id}" aria-label="Hapus ${escapeHtml(product.name)}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673A2.25 2.25 0 0 1 15.916 21H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                </button>
                            </div>
                            <div class="mt-3 flex items-center justify-between gap-3">
                                <div class="join">
                                    <button type="button" class="btn join-item btn-xs" data-decrease-item="${product.id}" aria-label="Kurangi">-</button>
                                    <span class="join-item flex h-6 min-w-10 items-center justify-center border border-base-300 bg-base-200 px-3 text-xs font-semibold">${quantity}</span>
                                    <button type="button" class="btn join-item btn-xs" data-increase-item="${product.id}" aria-label="Tambah" ${quantity >= product.stockLimit ? 'disabled' : ''}>+</button>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-base-content/60">Subtotal</p>
                                    <p class="text-sm font-bold text-primary">${formatRupiah(quantity * product.price)}</p>
                                </div>
                            </div>`;
                        els.items.appendChild(row);
                    });

                    updateProductButtons();
                    updateCheckoutState();
                    updateOngkirSummary();
                };

                const addProduct = (id) => {
                    const product = products.get(String(id));
                    if (!product || product.stockLimit < 1) return;
                    const current = cart.get(String(id));
                    cart.set(String(id), {
                        product,
                        quantity: Math.min((current?.quantity || 0) + 1, product.stockLimit)
                    });
                    renderCart();
                };

                const changeQuantity = (id, amount) => {
                    const item = cart.get(String(id));
                    if (!item) return;
                    const qty = item.quantity + amount;
                    qty <= 0 ? cart.delete(String(id)) : (item.quantity = Math.min(qty, item.product.stockLimit), cart
                        .set(String(id), item));
                    renderCart();
                };

                // ─── CHECKOUT via Midtrans Snap ─────────────────────────────────────────
                const checkout = async () => {
                    if (els.checkout.disabled) return;

                    // Disable button + show spinner
                    els.checkout.disabled = true;
                    const originalLabel = els.checkout.innerHTML;
                    els.checkout.innerHTML = `
                        <span class="loading loading-spinner loading-xs"></span>
                        <span>Memproses…</span>`;

                    const items = Array.from(cart.values()).map(({ product, quantity }) => ({
                        id: product.id,
                        quantity,
                    }));

                    const body = {
                        buyer_name: els.name.value.trim(),
                        buyer_phone: els.phone.value.trim(),
                        buyer_email: els.email?.value.trim() || null,
                        buyer_address: els.address.value.trim(),
                        items,
                        shipping_province: els.province.selectedOptions[0]?.text !== '— Pilih Provinsi —'
                            ? els.province.selectedOptions[0]?.text : null,
                        shipping_city: els.city.selectedOptions[0]?.text !== '— Pilih Kota / Kabupaten —'
                            ? els.city.selectedOptions[0]?.text : null,
                        shipping_subdistrict: els.subdistrict.selectedOptions[0]?.text !== '— Pilih Kecamatan —'
                            ? els.subdistrict.selectedOptions[0]?.text : null,
                        shipping_cost: selectedOngkir?.cost ?? 0,
                        shipping_courier: selectedOngkir
                            ? `${els.courier.options[els.courier.selectedIndex].text} — ${selectedOngkir.service}`
                            : null,
                        shipping_etd: selectedOngkir?.etd ?? null,
                    };

                    try {
                        const res = await fetch(window.checkoutUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify(body),
                        });

                        const data = await res.json();

                        if (!res.ok) {
                            throw new Error(data.error || 'Checkout gagal');
                        }

                        if (!data.snap_token) {
                            throw new Error('Snap token tidak diterima dari server');
                        }

                        // ── Open Midtrans Snap popup ─────────────────────────
                        window.snap.pay(data.snap_token, {
                            onSuccess: function (result) {
                                showPaymentResult('success',
                                    'Pembayaran Berhasil! 🎉',
                                    `Pesanan #${data.order_id} telah dibayar. Kami akan segera memproses pesanan Anda.`,
                                    result);
                                cart.clear();
                                renderCart();
                            },
                            onPending: function (result) {
                                showPaymentResult('pending',
                                    'Menunggu Pembayaran ⏳',
                                    `Pesanan #${data.order_id} menunggu pembayaran. Silakan selesaikan pembayaran sesuai instruksi.`,
                                    result);
                            },
                            onError: function (result) {
                                showPaymentResult('error',
                                    'Pembayaran Gagal ❌',
                                    'Terjadi kesalahan saat memproses pembayaran. Silakan coba lagi.',
                                    result);
                            },
                            onClose: function () {
                                // User closed popup without completing payment
                                console.log('Snap popup ditutup');
                            }
                        });

                    } catch (err) {
                        alert(err.message || 'Terjadi kesalahan. Silakan coba lagi.');
                        console.error('Checkout error:', err);
                    } finally {
                        els.checkout.innerHTML = originalLabel;
                        els.checkout.disabled = false;
                        updateCheckoutState();
                    }
                };

                // ─── Payment Result Modal ────────────────────────────────────────────────
                const showPaymentResult = (type, title, message, result) => {
                    const colors = {
                        success: { bg: 'bg-success/10', border: 'border-success/30', text: 'text-success', icon: '✅' },
                        pending: { bg: 'bg-warning/10', border: 'border-warning/30', text: 'text-warning', icon: '⏳' },
                        error:   { bg: 'bg-error/10', border: 'border-error/30', text: 'text-error', icon: '❌' },
                    };
                    const c = colors[type] || colors.error;

                    // Remove existing modal if any
                    document.getElementById('payment-result-modal')?.remove();

                    const modal = document.createElement('div');
                    modal.id = 'payment-result-modal';
                    modal.className = 'fixed inset-0 z-[9999] flex items-center justify-center bg-black/50 p-4';
                    modal.innerHTML = `
                        <div class="card bg-base-100 shadow-2xl max-w-md w-full animate-[fadeIn_0.3s_ease-out]">
                            <div class="card-body items-center text-center gap-4">
                                <div class="text-5xl">${c.icon}</div>
                                <h2 class="card-title ${c.text}">${escapeHtml(title)}</h2>
                                <p class="text-sm text-base-content/70">${escapeHtml(message)}</p>
                                ${result?.payment_type ? `<div class="badge badge-outline">Metode: ${escapeHtml(result.payment_type)}</div>` : ''}
                                <div class="card-actions mt-2">
                                    <button type="button" class="btn btn-primary" onclick="this.closest('#payment-result-modal').remove()">
                                        Tutup
                                    </button>
                                </div>
                            </div>
                        </div>`;
                    document.body.appendChild(modal);
                };

                // ─── RAJA ONGKIR — FUNGSI FETCH ──────────────────────────────────────────
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
                const routes = window.ongkirRoutes;
                const originId = window.ongkirOriginId;

                /**
                 * Ambil array data dari response API Raja Ongkir.
                 * Menangani berbagai kemungkinan struktur response (data, rajaongkir.results, dll).
                 */
                const extractData = (json) => {
                    if (Array.isArray(json?.data)) return json.data;
                    if (Array.isArray(json?.data?.results)) return json.data.results;
                    if (Array.isArray(json?.results)) return json.results;
                    if (Array.isArray(json)) return json;
                    return [];
                };

                const setSelectLoading = (sel, msg) => {
                    sel.innerHTML = `<option value="">${msg}</option>`;
                    sel.disabled = true;
                };

                const populateSelect = (sel, items, valueFn, labelFn, placeholder) => {
                    sel.innerHTML = `<option value="">${placeholder}</option>`;
                    items.forEach(item => {
                        const opt = document.createElement('option');
                        opt.value = valueFn(item);
                        opt.textContent = labelFn(item);
                        sel.appendChild(opt);
                    });
                    sel.disabled = items.length === 0;
                };

                // ─── MENAMPILKAN DATA PROVINSI ───────────────────────────────────────────
                const loadProvinces = async () => {
                    console.log("loadProvinces dipanggil");
                    setSelectLoading(els.province, 'Memuat provinsi…');

                    try {
                        const res = await fetch(routes.province);
                        const json = await res.json();
                        const data = extractData(json);

                        populateSelect(
                            els.province,
                            data,
                            d => d.province_id ?? d.id ?? '',
                            d => d.province ?? d.name ?? '(Tanpa Nama)',
                            '— Pilih Provinsi —'
                        );
                    } catch {
                        els.province.innerHTML =
                            '<option value="">Gagal memuat. Coba muat ulang.</option>';
                    }
                };

                // ─── MENAMPILKAN DATA KOTA/KABUPATEN BERDASARKAN PROVINSI ───────────────
                const loadCities = async (provinceId) => {
                    setSelectLoading(els.city, 'Memuat kota…');
                    setSelectLoading(els.subdistrict, 'Pilih kota terlebih dahulu');
                    els.cekOngkir.disabled = true;
                    selectedOngkir = null;
                    els.ongkirResult.classList.add('hidden');
                    els.ongkirResult.innerHTML = '';
                    els.ongkirSummary.classList.add('hidden');
                    try {
                        const res = await fetch(`${routes.city}/${provinceId}`);
                        const json = await res.json();
                        const data = extractData(json);
                        populateSelect(
                            els.city,
                            data,
                            d => d.city_id ?? d.id ?? '',
                            d => `${d.type ? d.type + ' ' : ''}${d.city_name ?? d.name ?? '(Tanpa Nama)'}`,
                            '— Pilih Kota / Kabupaten —'
                        );
                    } catch {
                        els.city.innerHTML =
                            '<option value="">Gagal memuat kota.</option>';
                    }
                };

                // ─── MENAMPILKAN DATA KECAMATAN BERDASARKAN KOTA/KABUPATEN ──────────────
                const loadSubdistricts = async (cityId) => {
                    setSelectLoading(els.subdistrict, 'Memuat kecamatan…');
                    els.cekOngkir.disabled = true;
                    selectedOngkir = null;
                    els.ongkirResult.classList.add('hidden');
                    els.ongkirResult.innerHTML = '';
                    els.ongkirSummary.classList.add('hidden');

                    try {
                        const res = await fetch(
                            `${routes.subdistrict}/${encodeURIComponent(cityId)}`
                        );

                        const json = await res.json();
                        const data = extractData(json);

                        populateSelect(
                            els.subdistrict,
                            data,
                            d => d.subdistrict_id ?? d.id ?? '',
                            d => d.subdistrict_name ?? d.name ?? '(Tanpa Nama)',
                            '— Pilih Kecamatan —'
                        );

                        if (data.length > 0) {
                            els.subdistrict.addEventListener('change', () => {
                                refreshOngkirBtn();
                                selectedOngkir = null;
                                els.ongkirResult.classList.add('hidden');
                                els.ongkirResult.innerHTML = '';
                                els.ongkirSummary.classList.add('hidden');
                            });
                        }

                    } catch {
                        els.subdistrict.innerHTML =
                            '<option value="">Gagal memuat kecamatan.</option>';
                    }
                };

                // ─── MENDAPATKAN BIAYA ONGKOS KIRIM ─────────────────────────────────────
                const calculateCost = async () => {
                    const destination = els.subdistrict.value;
                    const courier = els.courier.value;
                    const totals = getTotals();

                    const weight = Math.max(500, totals.items * 500);

                    if (!originId) {
                        els.ongkirResult.classList.remove('hidden');
                        els.ongkirResult.innerHTML = `
                            <div class="rounded-lg border border-error/30 bg-error/10 p-3 text-xs text-error">
                                 Konfigurasi asal pengiriman belum diisi admin
                                (<code>RAJAONGKIR_ORIGIN_SUBDISTRICT_ID</code> di <code>.env</code>).
                            </div>`;
                        return;
                    }

                    if (!destination) {
                        alert('Pilih kecamatan tujuan terlebih dahulu.');
                        return;
                    }

                    els.cekOngkir.disabled = true;
                    els.cekOngkir.textContent = 'Menghitung…';
                    els.ongkirResult.classList.add('hidden');
                    els.ongkirResult.innerHTML = '';

                    try {
                        // ─── PROSES PERHITUNGAN: POST ke endpoint cost Raja Ongkir ────────
                        const res = await fetch(routes.cost, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                origin: originId,
                                destination,
                                weight,
                                courier
                            }),
                        });
                        const json = await res.json();

                        // Ekstrak daftar layanan dari berbagai kemungkinan format response
                        let services = [];
                        if (Array.isArray(json?.data)) services = json.data;
                        else if (Array.isArray(json?.data?.services)) services = json.data.services;
                        else if (Array.isArray(json?.data?.costs)) services = json.data.costs;
                        else if (Array.isArray(json?.rajaongkir?.results)) {
                            // Format v2 lama
                            const costs = json.rajaongkir.results?.[0]?.costs ?? [];
                            services = costs;
                        }

                        if (services.length === 0) {
                            els.ongkirResult.classList.remove('hidden');
                            els.ongkirResult.innerHTML = `
                                <div class="rounded-lg border border-warning/30 bg-warning/10 p-3 text-xs text-warning-content">
                                    Tidak ada layanan tersedia untuk rute ini. Coba kurir lain.
                                </div>`;
                            return;
                        }

                        // ─── TAMPILKAN HASIL ONGKIR ───────────────────────────────────────
                        selectedOngkir = null;
                        els.ongkirResult.classList.remove('hidden');
                        els.ongkirResult.innerHTML = `
                            <p class="text-xs font-semibold text-base-content/60 uppercase tracking-wide">
                                Pilih layanan pengiriman:
                            </p>`;

                        services.forEach(svc => {
                            const costObj = Array.isArray(svc.cost) ? svc.cost[0] :
                                Array.isArray(svc.costs) ? svc.costs[0] : svc;
                            const costValue = costObj?.value ?? costObj?.cost ?? 0;
                            const etd = costObj?.etd ?? svc.etd ?? '-';
                            const service = svc.service ?? svc.code ?? '-';
                            const desc = svc.description ?? svc.name ?? service;

                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className =
                                'ongkir-service-btn w-full rounded-lg border-2 border-base-300 bg-base-100 px-3 py-2 text-left text-sm transition hover:border-primary';
                            btn.dataset.service = service;
                            btn.innerHTML = `
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-bold">${escapeHtml(service)}</span>
                                        <span class="text-base-content/60"> — ${escapeHtml(desc)}</span>
                                    </div>
                                    <span class="font-bold text-primary whitespace-nowrap">
                                        ${formatRupiah(costValue)}
                                    </span>
                                </div>
                                <div class="text-xs text-base-content/50 mt-0.5">
                                    Estimasi tiba: ${escapeHtml(String(etd))}
                                </div>`;

                            btn.addEventListener('click', () => {
                                document.querySelectorAll('.ongkir-service-btn')
                                    .forEach(b => {
                                        b.classList.remove('border-primary',
                                            'bg-primary/5');
                                    });
                                btn.classList.add('border-primary', 'bg-primary/5');
                                selectedOngkir = {
                                    service,
                                    description: desc,
                                    cost: costValue,
                                    etd
                                };
                                updateOngkirSummary();
                            });

                            els.ongkirResult.appendChild(btn);
                        });

                    } catch (err) {
                        els.ongkirResult.classList.remove('hidden');
                        els.ongkirResult.innerHTML = `
                            <div class="rounded-lg border border-error/30 bg-error/10 p-3 text-xs text-error">
                                Gagal menghubungi server. Periksa koneksi internet Anda.
                            </div>`;
                    } finally {
                        els.cekOngkir.disabled = false;
                        els.cekOngkir.innerHTML = `
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                            </svg>
                            Hitung Ongkir`;
                    }
                };

                // ─── EVENT LISTENERS ─────────────────────────────────────────────────────
                els.province.addEventListener('change', () => {
                    if (els.province.value) loadCities(els.province.value);
                    else {
                        setSelectLoading(els.city, 'Pilih provinsi terlebih dahulu');
                        setSelectLoading(els.subdistrict, 'Pilih kota terlebih dahulu');
                        els.cekOngkir.disabled = true;
                    }
                });

                els.city.addEventListener('change', () => {
                    if (els.city.value) {
                        loadSubdistricts(els.city.value);
                    }
                    else {
                        setSelectLoading(els.subdistrict, 'Pilih kota terlebih dahulu');
                    }
                    refreshOngkirBtn();
                });

                // Update tombol Hitung Ongkir saat kecamatan atau cart berubah
                const refreshOngkirBtn = () => {
                    els.cekOngkir.disabled = !els.subdistrict.value || cart.size === 0;
                };

                els.cekOngkir.addEventListener('click', calculateCost);

                document.addEventListener('click', (event) => {
                    const addButton = event.target.closest('[data-add-cart]');
                    if (addButton) {
                        addProduct(addButton.dataset.productId);
                        refreshOngkirBtn();
                    }

                    const increaseButton = event.target.closest('[data-increase-item]');
                    if (increaseButton) {
                        changeQuantity(increaseButton.dataset.increaseItem, 1);
                        refreshOngkirBtn();
                    }

                    const decreaseButton = event.target.closest('[data-decrease-item]');
                    if (decreaseButton) {
                        changeQuantity(decreaseButton.dataset.decreaseItem, -1);
                        refreshOngkirBtn();
                    }

                    const removeButton = event.target.closest('[data-remove-item]');
                    if (removeButton) {
                        cart.delete(String(removeButton.dataset.removeItem));
                        renderCart();
                        refreshOngkirBtn();
                    }

                    if (event.target.closest('[data-clear-cart]')) {
                        cart.clear();
                        renderCart();
                        refreshOngkirBtn();
                    }
                    if (event.target.closest('[data-checkout]')) checkout();
                    if (event.target.closest('[data-cart-jump]')) els.cartPanel?.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                });

                [els.name, els.phone, els.address].forEach(f => f?.addEventListener('input',
                    updateCheckoutState));

                // ─── INIT ────────────────────────────────────────────────────────────────
                console.log("Script selesai dimuat");
                renderCart();
                loadProvinces();
            })();
        </script>
    @endif
</x-layouts::public>
