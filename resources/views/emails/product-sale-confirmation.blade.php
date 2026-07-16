<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <title>Konfirmasi Pembayaran Pesanan #{{ $sale->id }}</title>
</head>
<body style="font-family: -apple-system, Segoe UI, Helvetica, Arial, sans-serif; background: #f5f5f4; margin: 0; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 32px; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
        {{-- Header --}}
        <div style="font-size: 14px; text-transform: uppercase; letter-spacing: 1.5px; color: #16a34a; font-weight: 700;">
            Bank Sampah
        </div>

        <h1 style="font-size: 20px; margin: 8px 0 16px; color: #0f172a;">
            Konfirmasi Pembayaran Pesanan #{{ $sale->id }}
        </h1>

        <p style="color: #475569; line-height: 1.6; margin: 0 0 24px;">
            Halo <strong>{{ $sale->buyer_name }}</strong>, pembayaran Anda telah <strong style="color: #16a34a;">dikonfirmasi</strong>. Berikut detail pesanan Anda:
        </p>

        {{-- Detail Info --}}
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 14px;">
            <tr>
                <td style="padding: 6px 0; color: #64748b; width: 40%;">No Pesanan</td>
                <td style="padding: 6px 0; font-weight: 600; color: #0f172a;">#{{ $sale->id }}</td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b;">Tanggal</td>
                <td style="padding: 6px 0; font-weight: 600; color: #0f172a;">{{ $sale->transacted_at?->format('d F Y') }}</td>
            </tr>
            @if ($sale->sale_time)
            <tr>
                <td style="padding: 6px 0; color: #64748b;">Jam Pembelian</td>
                <td style="padding: 6px 0; font-weight: 600; color: #0f172a;">{{ $sale->sale_time?->format('H:i') }} WIB</td>
            </tr>
            @endif
            <tr>
                <td style="padding: 6px 0; color: #64748b;">Channel</td>
                <td style="padding: 6px 0;">
                    <span style="display: inline-block; background: #e0f2fe; color: #0284c7; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600;">
                        {{ $sale->sale_channel === 'online' ? 'Pembelian Online' : 'Pembelian Offline' }}
                    </span>
                </td>
            </tr>
            <tr>
                <td style="padding: 6px 0; color: #64748b;">Metode Pembayaran</td>
                <td style="padding: 6px 0; font-weight: 600; color: #0f172a; text-transform: uppercase;">{{ $sale->payment_method }}</td>
            </tr>
        </table>

        {{-- Daftar Produk --}}
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 20px;">
            <div style="background: #f1f5f9; padding: 10px 16px; font-size: 12px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">
                Daftar Produk
            </div>
            @foreach ($sale->items as $item)
            <div style="padding: 12px 16px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; font-size: 14px;">
                <div>
                    <div style="font-weight: 600; color: #0f172a;">{{ $item->product_name_snapshot }}</div>
                    <div style="font-size: 12px; color: #64748b;">
                        {{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }} × Rp {{ number_format((float) $item->price_per_unit_snapshot, 0, ',', '.') }}
                    </div>
                </div>
                <div style="font-weight: 700; color: #0f172a; white-space: nowrap;">
                    Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                </div>
            </div>
            @endforeach
        </div>

        {{-- Total --}}
        <div style="background: #f0fdf4; border: 2px solid #16a34a; border-radius: 8px; padding: 16px; text-align: right; margin-bottom: 24px;">
            <div style="font-size: 13px; color: #475569;">Total Pembayaran</div>
            <div style="font-size: 24px; font-weight: 700; color: #16a34a;">
                Rp {{ number_format((float) $sale->total_value, 0, ',', '.') }}
            </div>
        </div>

        @if ($sale->notes)
        <p style="color: #64748b; font-size: 13px; line-height: 1.5; margin: 0 0 16px; padding: 10px; background: #f8fafc; border-radius: 6px;">
            <strong>Catatan:</strong> {{ $sale->notes }}
        </p>
        @endif

        {{-- Footer --}}
        <div style="border-top: 1px solid #e2e8f0; padding-top: 16px; margin-top: 16px;">
            <p style="color: #94a3b8; font-size: 12px; line-height: 1.5; margin: 0;">
                Email ini dikirim otomatis sebagai bukti konfirmasi pembayaran pesanan Anda di Bank Sampah. Jika ada pertanyaan, silakan hubungi admin.
            </p>
            <p style="color: #94a3b8; font-size: 12px; margin: 8px 0 0;">
                &copy; {{ now()->year }} Bank Sampah
            </p>
        </div>
    </div>
</body>
</html>
