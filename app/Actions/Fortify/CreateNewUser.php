<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use App\Models\Nasabah; // Pastikan Model Nasabah Bank Sampah di-import
use App\Models\KoperasiAnggota;
use App\Models\MemberCodeCounter;
use App\Models\KoperasiSetting;
use App\Models\KoperasiSimpananSaldo;
use App\Models\KoperasiSimpananTransaksi;
use App\Models\EmailOtp;
use App\Services\EmailOtpService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        // 1. Validasi Input Lengkap
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:500'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['in:nasabah,koperasi'],
            
            // PERUBAHAN: NIK sekarang diwajibkan untuk semua pendaftar (Nasabah maupun Koperasi)
            'nik' => ['required', 'string', 'min:16', 'max:16', 'unique:users'],
        ], [
            'roles.required' => 'Mohon pilih minimal satu jenis keanggotaan.',
            'nik.required' => 'Nomor Induk Kependudukan (NIK) wajib diisi.',
            'nik.min' => 'NIK harus terdiri dari 16 digit angka.',
            'nik.unique' => 'NIK ini sudah terdaftar di sistem kami.'
        ])->validate();

        // 2. Gunakan DB Transaction agar jika ada error integrasi, user tidak terbuat setengah-setengah
        return DB::transaction(function () use ($input) {
            
            // a. Buat Akun User (Master Data / Single Source of Truth)
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
                'phone' => $input['phone'],
                'address' => $input['address'],
                'nik' => $input['nik'], // NIK sekarang tersimpan di tabel master users
                'roles' => $input['roles'], 
            ]);

            // b. INTEGRASI 1: Pembuatan Profil Nasabah Bank Sampah
            if (in_array(UserRole::Nasabah->value, $input['roles'])) {
                Nasabah::create([
                    'user_id' => $user->id,
                    // Asumsi menggunakan format 'BS' untuk nasabah bank sampah
                    'kode_nasabah' => MemberCodeCounter::generate('BS', 3) ?? 'BS-' . time(), 
                    'status' => 'aktif',
                    // Tambahkan kolom default lainnya jika tabel Nasabah Anda mewajibkannya
                ]);
            }

            // c. INTEGRASI 2: Pembuatan Profil Anggota Koperasi
            if (in_array(UserRole::Koperasi->value, $input['roles'])) {
                // Buat Data Anggota
                $anggota = KoperasiAnggota::create([
                    'user_id' => $user->id,
                    'nomor_anggota' => MemberCodeCounter::generate('KP', 3),
                    'nama' => $user->name,
                    'no_ktp' => $input['nik'], // Tarik dari input NIK
                    'no_telepon' => $user->phone,
                    'alamat' => $user->address,
                    'status' => 'aktif',
                    'tanggal_bergabung' => now(),
                ]);

                // Ambil nominal simpanan pokok dari Setting Koperasi
                $setting = KoperasiSetting::current();
                $nominalPokok = $setting->nominal_simpanan_pokok ?? 0;

                // Jika di pengaturan koperasi ada kewajiban simpanan pokok (> 0)
                if ($nominalPokok > 0) {
                    // 1. Buat data saldo simpanan pokok untuk anggota ini
                    KoperasiSimpananSaldo::create([
                        'koperasi_anggota_id' => $anggota->id,
                        'jenis_simpanan' => 'pokok',
                        'saldo' => $nominalPokok,
                    ]);

                    // 2. Buat mutasi/riwayat transaksi (Ledger) agar laporan keuangan akurat
                    KoperasiSimpananTransaksi::create([
                        'nomor_transaksi' => 'SIM-PK-' . date('YmdHis') . $anggota->id,
                        'koperasi_anggota_id' => $anggota->id,
                        'jenis_simpanan' => 'pokok',
                        'tipe' => 'setor',
                        'jumlah' => $nominalPokok,
                        'saldo_sebelum' => 0,
                        'saldo_sesudah' => $nominalPokok,
                        'keterangan' => 'Setoran Simpanan Pokok (Pendaftaran Anggota)',
                        'tanggal_transaksi' => now(),
                        'user_id' => $user->id, // Dicatat atas nama user itu sendiri
                    ]);
                }
            }

            // d. Trigger pengiriman OTP ke email
            app(EmailOtpService::class)->send($user->email, EmailOtp::PURPOSE_EMAIL_VERIFICATION);

            return $user;
        });
    }
}