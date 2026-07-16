<?php

namespace App\Livewire\KoperasiMember;

use App\Models\KoperasiAnggota;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class SimpananSaya extends Component
{
    /**
     * Anggota koperasi milik user yang sedang login. Sengaja dibuat #[Computed]
     * (bukan properti publik) supaya identitasnya diturunkan ulang dari
     * Auth::id() setiap request dan tidak bisa di-rebind ke anggota lain lewat
     * payload Livewire — mencegah kebocoran saldo/riwayat simpanan antar-anggota.
     * Mengikuti pola aman yang sama seperti PinjamanSaya.
     */
    #[Computed]
    public function anggota(): ?KoperasiAnggota
    {
        return KoperasiAnggota::where('user_id', Auth::id())->first();
    }

    public function render()
    {
        $saldos = $this->anggota
            ? $this->anggota->simpananSaldos()->get()
            : collect();

        $transaksis = $this->anggota
            ? $this->anggota->simpananTransaksis()->latest('tanggal_transaksi')->take(20)->get()
            : collect();

        return view('pages.koperasi-member.simpanan-saya', compact('saldos', 'transaksis'))
            ->layout('layouts.app', ['title' => 'Simpanan Saya']);
    }
}
