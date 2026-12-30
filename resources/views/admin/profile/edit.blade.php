@extends('layouts.admin')

@section('title', 'Profil Admin')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Profil Admin"
            description="Kelola data akun dan keamanan password untuk akun Admin yang sedang login."
        />

        <div class="grid gap-6 xl:grid-cols-2">
            <x-shared.card
                title="Informasi Akun"
                description="Nama dan alamat email akun Admin."
                icon="user-round"
            >
                <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-5" novalidate>
                    @csrf
                    @method('PUT')

                    <x-shared.input
                        name="name"
                        label="Nama Admin"
                        :value="$admin->name"
                        required
                        maxlength="255"
                        autocomplete="name"
                        placeholder="Nama lengkap Admin"
                    />
                    <x-shared.input
                        name="email"
                        type="email"
                        label="Email Admin"
                        :value="$admin->email"
                        required
                        maxlength="255"
                        autocomplete="email"
                        placeholder="nama@contoh.com"
                        help="Email ini digunakan untuk login ke dashboard Admin."
                    />

                    <div class="flex justify-end pt-1">
                        <x-shared.button type="submit" icon="save">
                            Simpan Profil
                        </x-shared.button>
                    </div>
                </form>
            </x-shared.card>

            <x-shared.card
                title="Ganti Password"
                description="Perbarui password untuk menjaga keamanan akun Admin."
                icon="key-round"
                icon-class="bg-amber-50 text-warning"
            >
                <form method="POST" action="{{ route('admin.profile.password.update') }}" class="space-y-5" novalidate>
                    @csrf
                    @method('PUT')

                    <x-shared.input
                        name="current_password"
                        type="password"
                        label="Password Saat Ini"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan password saat ini"
                    />
                    <x-shared.input
                        name="password"
                        type="password"
                        label="Password Baru"
                        required
                        minlength="8"
                        maxlength="255"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        help="Gunakan minimal 8 karakter. Password baru harus dikonfirmasi."
                    />
                    <x-shared.input
                        name="password_confirmation"
                        type="password"
                        label="Konfirmasi Password Baru"
                        required
                        autocomplete="new-password"
                        placeholder="Ulangi password baru"
                    />

                    <div class="rounded-xl border border-line bg-background/60 px-4 py-3 text-xs leading-relaxed text-muted">
                        Anda akan tetap masuk setelah password berhasil diperbarui. Gunakan password baru saat login berikutnya.
                    </div>

                    <div class="flex justify-end pt-1">
                        <x-shared.button type="submit" icon="save">
                            Perbarui Password
                        </x-shared.button>
                    </div>
                </form>
            </x-shared.card>
        </div>
    </div>
@endsection
