<?php

namespace App\Livewire\KoperasiMember;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use App\Models\KoperasiAnggota; // Menggunakan KoperasiAnggota sesuai dengan struktur tabel Anda

#[Title('Pinjaman Saya')]
class PinjamanSaya extends Component
{
    #[Computed]
    public function anggota()
    {
        // Mencari data anggota di tabel koperasi_anggotas berdasarkan id user yang sedang login
        // Jika nama kolom penghubung di tabel koperasi_anggotas bukan 'user_id' (misal: 'koperasi_user_id'), silakan sesuaikan parameter pertamanya
        return KoperasiAnggota::where('user_id', Auth::id())->first();
    }

    public function render()
    {
        $pinjamans = $this->anggota
            ? $this->anggota->pinjamans()->with('angsurans')->latest()->get()
            : collect();

        return view('pages.koperasi-member.pinjaman-saya', compact('pinjamans'))
            ->layout('layouts.app', ['title' => 'Pinjaman Saya']);
    }
}