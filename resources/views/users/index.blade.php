@extends('layouts.admin')

@section('title', 'Kelola Akun')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">

    <div class="flex items-center gap-2">
        <a href="{{ route('dashboard') }}" class="text-xs font-bold text-[#00652C] hover:underline">← Kembali ke Dashboard</a>
    </div>

    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-brand-950">Kelola Akun</h1>
        <p class="mt-1 text-sm text-brand-900/70">Ubah nama, email, dan password tiap akun staf. Role tidak bisa diubah dari sini.</p>
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-800">
            ✅ {{ session('status') }}
        </div>
    @endif

    <section class="card overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="bg-brand-50/70 text-xs uppercase tracking-wide text-brand-900/70">
                <tr>
                    <th class="px-4 py-3 font-semibold">Akun</th>
                    <th class="px-4 py-3 font-semibold">Email</th>
                    <th class="px-4 py-3 font-semibold">Role</th>
                    <th class="px-4 py-3 font-semibold">No HP</th>
                    <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-brand-100">
                @foreach ($users as $u)
                <tr class="hover:bg-brand-50/40 transition-colors">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-700 text-sm font-extrabold text-white">
                                {{ $u->initials() }}
                            </span>
                            <div>
                                <p class="font-semibold text-brand-950">{{ $u->name }}</p>
                                @if ($u->id === auth()->id())
                                    <span class="text-[10px] text-brand-500 font-medium">(Anda)</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-brand-700 text-xs font-mono">{{ $u->email }}</td>
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center rounded-full bg-[#F2F3FF] border border-indigo-100 px-2.5 py-0.5 text-xs font-bold text-[#00652C]">
                            {{ $u->roleLabel() }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-xs text-brand-900/70">{{ $u->phone ?: '-' }}</td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('users.edit', $u) }}"
                           class="inline-flex items-center gap-1 rounded-lg bg-brand-100 px-3 py-1.5 text-xs font-semibold text-brand-800 hover:bg-brand-200 transition-all">
                            ✏️ Edit
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </section>

</div>
@endsection
