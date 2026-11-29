@extends('layouts.admin')

@section('title', 'Edit Akun — ' . $user->name)

@section('content')
<div class="mx-auto max-w-xl space-y-6">

    <div class="flex items-center gap-3">
        <a href="{{ route('users.index') }}" class="text-xs font-bold text-[#00652C] hover:underline">← Kelola Akun</a>
        <span class="text-brand-300">/</span>
        <span class="text-xs text-brand-900/60">Edit {{ $user->name }}</span>
    </div>

    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Edit Akun</h1>
        <p class="mt-1 text-sm text-brand-900/70">Ubah nama, email, HP, atau password akun ini. Role terkunci sesuai jabatan.</p>
    </div>

    <form method="POST" action="{{ route('users.update', $user) }}" class="card p-6 space-y-5">
        @csrf
        @method('PUT')

        {{-- Avatar + Role Badge --}}
        <div class="flex items-center gap-4">
            <span class="grid size-14 place-items-center rounded-2xl bg-brand-700 text-xl font-extrabold text-white shadow-md">
                {{ $user->initials() }}
            </span>
            <div>
                <p class="text-base font-extrabold text-brand-950">{{ $user->name }}</p>
                <span class="inline-flex items-center rounded-full bg-[#F2F3FF] border border-indigo-100 px-2.5 py-0.5 text-xs font-bold text-[#00652C]">
                    🔒 {{ $user->roleLabel() }} — Role terkunci
                </span>
            </div>
        </div>

        <hr class="border-brand-100">

        {{-- Nama --}}
        <div>
            <label for="name" class="block text-xs font-bold text-brand-900 mb-1.5">Nama Lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                   class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all @error('name') border-danger @enderror">
            @error('name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>

        {{-- Email --}}
        <div>
            <label for="email" class="block text-xs font-bold text-brand-900 mb-1.5">Alamat Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                   class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all @error('email') border-danger @enderror">
            @error('email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>

        {{-- No HP --}}
        <div>
            <label for="phone" class="block text-xs font-bold text-brand-900 mb-1.5">Nomor HP <span class="font-normal text-brand-900/50">(opsional)</span></label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}"
                   placeholder="mis. 08123456789"
                   class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all">
            @error('phone')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>

        <hr class="border-brand-100">

        {{-- Password Baru --}}
        <div>
            <label for="password" class="block text-xs font-bold text-brand-900 mb-1.5">
                Password Baru <span class="font-normal text-brand-900/50">(kosongkan jika tidak ingin mengubah)</span>
            </label>
            <input id="password" name="password" type="password" autocomplete="new-password"
                   class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all @error('password') border-danger @enderror">
            @error('password')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-bold text-brand-900 mb-1.5">Konfirmasi Password Baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                   class="w-full rounded-xl border border-brand-200 bg-white px-3.5 py-2.5 text-sm text-brand-950 placeholder:text-brand-900/40 focus:border-brand-600 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition-all">
        </div>

        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('users.index') }}" class="text-xs text-brand-700 hover:underline">Batal</a>
            <button type="submit" class="btn-primary !text-xs !py-2.5 !px-6 shadow-xs flex items-center gap-2">
                <span>Simpan Perubahan</span>
                <span>→</span>
            </button>
        </div>
    </form>

</div>
@endsection
