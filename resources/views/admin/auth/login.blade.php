@extends('layouts.auth')

@section('title', 'Masuk Admin')

@section('content')
    <div class="mb-6">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-200">
            <x-icon name="shield-check" :size="13" />
            Area Admin
        </span>
        <h1 class="mt-3 font-display text-2xl font-semibold text-ink">Selamat datang kembali</h1>
        <p class="mt-1.5 text-sm text-muted">Masuk untuk mengelola konten dQueen Florist.</p>
    </div>

    @if (session('success'))
        <x-shared.alert variant="success" class="mb-5">{{ session('success') }}</x-shared.alert>
    @endif

    @if ($errors->any())
        <x-shared.alert variant="danger" class="mb-5">
            Periksa kembali email dan password Anda.
        </x-shared.alert>
    @endif

    <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-5" novalidate>
        @csrf

        <div>
            <label for="email" class="form-label">Email</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted">
                    <x-icon name="mail" :size="18" />
                </span>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="admin@dqueenflorist.test"
                    class="form-input pl-10 @error('email') form-input-error @enderror"
                >
            </div>
            @error('email')
                <p class="form-error"><x-icon name="circle-alert" :size="14" />{{ $message }}</p>
            @enderror
        </div>

        <div x-data="{ showPassword: false }">
            <div class="flex items-center justify-between">
                <label for="password" class="form-label">Password</label>
            </div>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted">
                    <x-icon name="lock-keyhole" :size="18" />
                </span>
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan password"
                    class="form-input px-10 @error('password') form-input-error @enderror"
                >
                <button
                    type="button"
                    @click="showPassword = ! showPassword"
                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-muted transition hover:text-ink"
                    :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                    :title="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                >
                    <span x-show="! showPassword"><x-icon name="eye" :size="18" /></span>
                    <span x-show="showPassword" x-cloak><x-icon name="eye-off" :size="18" /></span>
                </button>
            </div>
            @error('password')
                <p class="form-error"><x-icon name="circle-alert" :size="14" />{{ $message }}</p>
            @enderror
        </div>

        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-muted">
            <input type="checkbox" name="remember" value="1" class="form-checkbox" @checked(old('remember'))>
            Ingat saya di perangkat ini
        </label>

        <x-shared.button type="submit" size="lg" icon="log-in" icon-position="right" class="w-full">
            Masuk ke Dashboard
        </x-shared.button>
    </form>

    <p class="mt-6 text-center text-xs text-muted">Hanya Admin yang dapat mengakses dashboard ini.</p>
@endsection
