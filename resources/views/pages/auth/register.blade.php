<x-layouts::auth :title="__('Register')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Buat akun baru')" :description="__('Isi data lengkap di bawah untuk mendaftar')" />

        <x-auth-session-status class="text-center" :status="session('status')" />

        {{-- JIKA ADA ERROR, MUNCULKAN KOTAK MERAH INI --}}
        @if ($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-600 text-sm">
                <p class="font-bold mb-1">Pendaftaran Gagal. Cek kesalahan berikut:</p>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Form Pendaftaran --}}
        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5" x-data="{ isKoperasi: {{ in_array('koperasi', old('roles', [])) ? 'true' : 'false' }} }">
            @csrf
            
            {{-- ... (KODE INPUT BAWAHNYA BIARKAN SAMA SEPERTI SEBELUMNYA) ... --}}

            <x-mary-input
                name="name"
                label="{{ __('Nama Lengkap') }}"
                :value="old('name')"
                icon="o-user"
                required
                autofocus
                autocomplete="name"
                placeholder="{{ __('Nama sesuai KTP') }}"
                :error="$errors->first('name')"
            />

            <x-mary-input
                name="email"
                label="{{ __('Email') }}"
                :value="old('email')"
                type="email"
                icon="o-envelope"
                required
                autocomplete="email"
                placeholder="email@example.com"
                :error="$errors->first('email')"
            />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-mary-input
                    name="phone"
                    label="{{ __('No. Telepon / WA') }}"
                    :value="old('phone')"
                    icon="o-phone"
                    required
                    placeholder="08xxx"
                    :error="$errors->first('phone')"
                />
                
                <x-mary-input
                    name="password"
                    label="{{ __('Password') }}"
                    type="password"
                    icon="o-lock-closed"
                    required
                    autocomplete="new-password"
                    placeholder="{{ __('Min. 8 Karakter') }}"
                    :error="$errors->first('password')"
                />
            </div>

            <x-mary-textarea 
                name="address" 
                label="Alamat Lengkap" 
                icon="o-map-pin" 
                required 
                placeholder="Detail alamat domisili..." 
                rows="2"
                :error="$errors->first('address')"
            >{{ old('address') }}</x-mary-textarea>

            {{-- Pilihan Keanggotaan --}}
            <div class="space-y-2 mt-2">
                <label class="block text-sm font-semibold text-base-content mb-2">Pilih Jenis Keanggotaan <span class="text-error">*</span></label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-start gap-3 p-3 border-2 rounded-lg cursor-pointer transition-all border-info/40 has-[:checked]:border-info has-[:checked]:bg-info/10">
                        <input type="checkbox" name="roles[]" value="nasabah" class="checkbox checkbox-sm mt-0.5" checked />
                        <div>
                            <p class="text-sm font-semibold text-info">Nasabah Bank Sampah</p>
                            <p class="text-xs text-base-content/50">Mulai menabung sampah</p>
                        </div>
                    </label>
                    <label class="flex items-start gap-3 p-3 border-2 rounded-lg cursor-pointer transition-all border-success/40 has-[:checked]:border-success has-[:checked]:bg-success/10">
                        <input type="checkbox" name="roles[]" value="koperasi" x-model="isKoperasi" class="checkbox checkbox-sm mt-0.5" />
                        <div>
                            <p class="text-sm font-semibold text-success">Anggota Koperasi</p>
                            <p class="text-xs text-base-content/50">Akses simpan pinjam</p>
                        </div>
                    </label>
                </div>
                @error('roles') <p class="text-error text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Form NIK (Hanya muncul jika Koperasi dicentang) --}}
            <div x-show="isKoperasi" x-transition class="mt-2">
                <x-mary-input
                    name="no_ktp"
                    label="NIK (Nomor Induk Kependudukan)"
                    :value="old('no_ktp')"
                    icon="o-identification"
                    placeholder="Wajib diisi untuk pendaftaran Anggota Koperasi"
                    :error="$errors->first('no_ktp')"
                    x-bind:required="isKoperasi" {{-- Wajib diisi secara dinamis HANYA jika dicentang --}}
                />
            </div>

            <x-mary-input
                name="password_confirmation"
                label="{{ __('Konfirmasi password') }}"
                type="password"
                icon="o-lock-closed"
                required
                autocomplete="new-password"
                placeholder="{{ __('Ulangi password') }}"
                :error="$errors->first('password_confirmation')"
            />

            {{-- HAPUS atribut 'spinner' agar tombol HTML berfungsi normal --}}
            <x-mary-button type="submit" label="{{ __('Daftar Sekarang') }}" class="btn-primary w-full mt-2" data-test="register-user-button" />
        </form>

        <div class="text-center text-sm text-base-content/70">
            <span>{{ __('Sudah punya akun?') }}</span>
            <a href="{{ route('login') }}" wire:navigate class="link link-primary">{{ __('Masuk') }}</a>
        </div>
    </div>
</x-layouts::auth>