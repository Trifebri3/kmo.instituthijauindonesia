@extends('layouts.app')

@section('title', $organization->name . ' — Manajemen Tim')

@section('content')
<div class="space-y-6">
    <!-- Header Tim -->
    <div class="rounded-3xl bg-gradient-to-r from-emerald-950 to-emerald-800 text-white p-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-emerald-200">{{ $organization->type }} Workspace</div>
            <h1 class="text-xl sm:text-2xl font-extrabold mt-0.5">{{ $organization->name }}</h1>
            <p class="text-xs text-emerald-100/80 mt-1">Lihat daftar anggota, role tugas, level akses tim, undangan tertunda, dan konten workspace.</p>
        </div>
        <a href="{{ route('ketua_tim.dashboard') }}" class="px-4 py-2 rounded-xl bg-white text-emerald-950 text-xs font-bold">&larr; Dashboard Ketua Tim</a>
    </div>

    <!-- Ringkasan Tim -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="rounded-2xl bg-white border border-slate-200 p-4">
            <div class="text-[10px] font-bold uppercase text-slate-400">Total Anggota</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $members->count() }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-emerald-200 p-4">
            <div class="text-[10px] font-bold uppercase text-emerald-700">Ketua Tim</div>
            <div class="text-2xl font-extrabold text-emerald-900 mt-1">{{ $members->where('is_team_admin', true)->count() }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-amber-200 p-4">
            <div class="text-[10px] font-bold uppercase text-amber-700">Undangan Tertunda</div>
            <div class="text-2xl font-extrabold text-amber-900 mt-1">{{ $invitations->count() }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-sky-200 p-4">
            <div class="text-[10px] font-bold uppercase text-sky-700">Total Konten</div>
            <div class="text-2xl font-extrabold text-sky-900 mt-1">{{ $contents->count() }}</div>
        </div>
    </div>

    <!-- Tabel Manajemen Anggota Tim (Rapi & Jelas) -->
    <section class="rounded-3xl bg-white border border-slate-200 p-5 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Daftar Anggota Tim, Role &amp; Hak Akses</h2>
                <p class="text-xs text-slate-500">Klik <strong>Atur Role</strong> pada baris anggota bila ingin mengubah role tugas atau status Ketua Tim.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-[11px] uppercase text-slate-500 bg-slate-50">
                        <th class="py-2.5 px-3 rounded-tl-xl">Anggota</th>
                        <th class="py-2.5 px-3">Level Akses</th>
                        <th class="py-2.5 px-3">Role Tugas</th>
                        <th class="py-2.5 px-3">Tipe Akun</th>
                        @if($canManageTeam)
                            <th class="py-2.5 px-3 text-right rounded-tr-xl">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($members as $m)
                        @php
                            $isInternal = str_ends_with(strtolower((string) $m->user?->email), '@instituthijauindonesia.or.id');
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-900">{{ $m->user?->name ?? '-' }}</div>
                                <div class="text-[11px] font-mono text-slate-500">{{ $m->user?->email }}</div>
                            </td>
                            <td class="py-3 px-3">
                                @if($m->is_team_admin)
                                    <span class="inline-block px-2.5 py-1 rounded-full bg-slate-900 text-white text-[10px] font-bold">Ketua Tim</span>
                                    <div class="text-[10px] text-slate-500 mt-0.5">Kelola Tim, Delegasi, QC</div>
                                @else
                                    <span class="inline-block px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold">User / Pelaksana</span>
                                    <div class="text-[10px] text-slate-500 mt-0.5">Produksi &amp; Bukti Tayang</div>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse(($m->roles ?? []) as $r)
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-900 text-[10px] font-semibold capitalize">{{ str_replace('_', ' ', $r) }}</span>
                                    @empty
                                        <span class="text-slate-400 italic">Belum diatur</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                @if($isInternal)
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-bold">Internal IHI</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-bold">Eksternal / Luar</span>
                                @endif
                            </td>
                            @if($canManageTeam)
                                <td class="py-3 px-3 text-right whitespace-nowrap">
                                    <button type="button" onclick="toggleEditMember({{ $m->id }})" class="px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold text-[11px] hover:bg-emerald-100">
                                        Atur Role
                                    </button>
                                    @if($m->user_id !== $user->id)
                                        <form action="{{ route('ketua_tim.teams.members.remove', [$organization, $m]) }}" method="POST" class="inline" onsubmit="return confirm('Keluarkan {{ $m->user?->name }} dari tim?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-bold text-[11px] hover:bg-rose-100 ml-1">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                        @if($canManageTeam)
                            <tr id="edit-member-row-{{ $m->id }}" class="hidden bg-emerald-50/30">
                                <td colspan="5" class="p-4">
                                    <form action="{{ route('ketua_tim.teams.members.update', [$organization, $m]) }}" method="POST" class="space-y-3">
                                        @csrf
                                        <div class="font-bold text-emerald-950">Atur Role &amp; Akses untuk {{ $m->user?->name }} ({{ $m->user?->email }})</div>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach(['copywriter', 'editor', 'designer', 'social_media', 'publisher', 'dokumentator', 'reviewer'] as $r)
                                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-white border border-slate-200 text-xs cursor-pointer">
                                                    <input type="checkbox" name="roles[]" value="{{ $r }}" {{ in_array($r, $m->roles ?? [], true) ? 'checked' : '' }}>
                                                    <span class="capitalize">{{ str_replace('_', ' ', $r) }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                            <label class="inline-flex items-center gap-1.5 font-bold text-slate-800 cursor-pointer">
                                                <input type="checkbox" name="is_team_admin" value="1" {{ $m->is_team_admin ? 'checked' : '' }}>
                                                <span>Jadikan Ketua Tim (Akses Kelola Anggota, Delegasi &amp; QC)</span>
                                            </label>
                                            <div class="flex gap-2">
                                                <button type="button" onclick="toggleEditMember({{ $m->id }})" class="px-3 py-1.5 rounded-xl bg-white border border-slate-300 font-bold">Batal</button>
                                                <button type="submit" class="px-4 py-1.5 rounded-xl bg-emerald-800 text-white font-bold">Simpan Perubahan</button>
                                            </div>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-slate-400 italic">Belum ada anggota di tim ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Form Undang Anggota + Undangan Tertunda -->
        <section class="lg:col-span-5 space-y-5">
            @if($canManageTeam)
                <form action="{{ route('ketua_tim.teams.invite', $organization) }}" method="POST" class="rounded-3xl bg-white border border-slate-200 p-5 space-y-3 text-xs">
                    @csrf
                    <div>
                        <span class="text-[10px] font-bold uppercase text-emerald-700">Undang Anggota Tim</span>
                        <h3 class="text-sm font-extrabold text-slate-900">Tambah Internal atau Email Luar (Gmail)</h3>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Email Anggota *</label>
                        <input type="email" name="email" required placeholder="email@gmail.com atau @instituthijauindonesia.or.id" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Mode Aktivasi</label>
                        <select name="mode" onchange="toggleTeamDirect(this.value)" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                            <option value="invite">Kirim Link Undangan Email (7 Hari)</option>
                            <option value="direct">Buat / Aktifkan Akun Langsung (+ Password)</option>
                        </select>
                    </div>
                    <div id="team-direct-fields" class="hidden space-y-2 bg-emerald-50/60 border border-emerald-200 rounded-xl p-3">
                        <input type="text" name="name" id="team-direct-name" placeholder="Nama Lengkap Anggota *" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                        <input type="text" name="password" id="team-direct-pass" placeholder="Kata Sandi Login Sementara (min. 6 karakter) *" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                    </div>
                    <div>
                        <div class="font-semibold text-slate-600 mb-1">Pilih Role Tugas *</div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach(['copywriter', 'editor', 'designer', 'social_media', 'publisher', 'dokumentator', 'reviewer'] as $roleOpt)
                                <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-50 border border-slate-200 cursor-pointer"><input type="checkbox" name="roles[]" value="{{ $roleOpt }}"> {{ ucfirst(str_replace('_', ' ', $roleOpt)) }}</label>
                            @endforeach
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-1.5 font-semibold pt-1"><input type="checkbox" name="is_team_admin" value="1"> Jadikan Ketua Tim</label>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-800 text-white font-bold hover:bg-emerald-900">Undang / Aktifkan Anggota</button>
                </form>
            @endif

            @if($invitations->isNotEmpty())
                <div class="rounded-3xl bg-white border border-amber-200 p-5 space-y-3 text-xs">
                    <h3 class="text-sm font-extrabold text-amber-950">Undangan Email Tertunda ({{ $invitations->count() }})</h3>
                    <div class="space-y-2">
                        @foreach($invitations as $inv)
                            <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-200 space-y-1">
                                <div class="font-bold text-slate-900">{{ $inv->email }}</div>
                                <div class="text-[11px] text-slate-600">Role: <strong>{{ implode(', ', $inv->roles ?? []) }}</strong>{{ $inv->is_team_admin ? ' (Ketua Tim)' : '' }}</div>
                                <input type="text" readonly value="{{ route('invitations.show', $inv->token) }}" onclick="this.select()"
                                    class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1 font-mono text-[10px] text-slate-600">
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <!-- Konten dalam Workspace -->
        <section class="lg:col-span-7 rounded-3xl bg-white border border-slate-200 p-5 space-y-4">
            <h2 class="text-sm font-extrabold text-slate-900">Konten dalam Workspace ({{ $contents->count() }})</h2>
            <div class="space-y-3 text-xs">
                @forelse($contents as $cnt)
                    <a href="{{ route('ketua_tim.contents.show', $cnt) }}" class="block p-4 rounded-2xl border border-slate-200 hover:border-emerald-400 transition">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-emerald-700">{{ $cnt->content_code }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 font-bold uppercase text-[10px]">{{ $cnt->status }}</span>
                        </div>
                        <div class="font-bold text-sm text-slate-900 mt-1">{{ $cnt->title }}</div>
                        <div class="text-slate-500 mt-1">PIC: {{ $cnt->pic?->name ?? 'Belum didelegasikan' }} &middot; {{ $cnt->tasks->count() }} tugas</div>
                    </a>
                @empty
                    <div class="text-slate-400 italic">Belum ada konten di workspace tim ini.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>

<script>
    function toggleEditMember(id) {
        const row = document.getElementById('edit-member-row-' + id);
        if (row) row.classList.toggle('hidden');
    }
    function toggleTeamDirect(val) {
        const box = document.getElementById('team-direct-fields');
        const n = document.getElementById('team-direct-name');
        const p = document.getElementById('team-direct-pass');
        if (val === 'direct') {
            box.classList.remove('hidden');
            n.setAttribute('required', 'required');
            p.setAttribute('required', 'required');
        } else {
            box.classList.add('hidden');
            n.removeAttribute('required');
            p.removeAttribute('required');
        }
    }
</script>
@endsection
