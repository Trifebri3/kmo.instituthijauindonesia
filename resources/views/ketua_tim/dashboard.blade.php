@extends('layouts.app')

@section('title', 'Dashboard Ketua Tim — KMO IHI')

@section('content')
<div class="space-y-6">
    <!-- Hero Ketua Tim -->
    <div class="rounded-3xl bg-gradient-to-r from-emerald-950 via-emerald-900 to-teal-800 text-white p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-xs text-emerald-200 uppercase font-semibold tracking-wide">Ketua Tim &bull; Management, Approval QC &amp; Delegasi &middot; {{ $user->email }}</div>
            <h1 class="text-xl sm:text-2xl font-extrabold mt-0.5">Halo, {{ $user->name }}</h1>
            <p class="text-xs text-emerald-100/80 mt-1">Kelola anggota tim (termasuk undang email eksternal), delegasikan tugas konten, dan lakukan approval QC tim.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="{{ route('public.request.create') }}" class="px-4 py-2.5 rounded-xl bg-white text-emerald-950 font-bold">+ Ajukan Konten</a>
            <a href="{{ route('public.track') }}" class="px-4 py-2.5 rounded-xl bg-emerald-800/80 border border-emerald-600/40 text-white font-bold">Lacak Tiket</a>
        </div>
    </div>

    <!-- KPI Management Ketua Tim -->
    <div data-tour-title="1. Ringkasan Pekerjaan Tim" data-tour-desc="Lihat cepat berapa tim yang Anda pimpin, konten yang belum didelegasikan, dan antrean hasil kerja yang menunggu ACC Anda." class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Tim yang Dipimpin</div>
            <div class="text-2xl font-extrabold text-emerald-900 mt-1">{{ $myOrganizations->count() }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-amber-200 p-4">
            <div class="text-[11px] font-bold text-amber-700 uppercase">Perlu Delegasi Tugas</div>
            <div class="text-2xl font-extrabold text-amber-900 mt-1">{{ $needsDelegation->count() }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-sky-200 p-4">
            <div class="text-[11px] font-bold text-sky-700 uppercase">Antrean Approval QC</div>
            <div class="text-2xl font-extrabold text-sky-900 mt-1">{{ $qcQueue->count() }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-emerald-200 p-4">
            <div class="text-[11px] font-bold text-emerald-700 uppercase">Konten Completed</div>
            <div class="text-2xl font-extrabold text-emerald-900 mt-1">{{ $completedCount }}</div>
        </div>
    </div>

    <!-- Approval QC & Delegasi Cepat -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Antrean Approval QC -->
        <section data-tour-title="2. Antrean ACC &amp; Revisi (QC)" data-tour-desc="Buka konten di sini untuk memeriksa hasil kerja anggota tim, lalu beri ACC atau Minta Revisi beserta catatan perbaikannya." class="lg:col-span-6 rounded-3xl bg-white border border-sky-200 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <span class="text-[10px] font-bold uppercase text-sky-700">Approval &amp; Quality Control</span>
                    <h2 class="text-sm font-extrabold text-slate-900">Antrean Persetujuan QC Tim ({{ $qcQueue->count() }})</h2>
                </div>
            </div>
            <div class="space-y-3 text-xs">
                @forelse($qcQueue as $qc)
                    <a href="{{ route('ketua_tim.contents.show', $qc) }}" class="block rounded-2xl border border-slate-200 bg-sky-50/30 p-4 hover:border-sky-400 transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-sky-800">{{ $qc->content_code }} &middot; {{ $qc->organization?->name }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-900 font-bold uppercase text-[10px]">{{ $qc->status }}</span>
                        </div>
                        <div class="font-bold text-sm text-slate-900 mt-1">{{ $qc->title }}</div>
                        <div class="text-slate-600 mt-1 flex items-center justify-between">
                            <span>PIC: {{ $qc->pic?->name ?? '-' }}</span>
                            <span class="font-bold text-sky-800">Periksa &amp; Approve QC &rarr;</span>
                        </div>
                    </a>
                @empty
                    <div class="rounded-2xl bg-slate-50 border border-dashed border-slate-200 p-5 text-slate-500 text-center">
                        Tidak ada konten yang menunggu approval QC saat ini.
                    </div>
                @endforelse
            </div>
        </section>

        <!-- Konten Perlu Delegasi Tugas -->
        <section class="lg:col-span-6 rounded-3xl bg-white border border-amber-200 p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <span class="text-[10px] font-bold uppercase text-amber-700">Distribusi Pekerjaan</span>
                    <h2 class="text-sm font-extrabold text-slate-900">Perlu Delegasi PIC / Tugas ({{ $needsDelegation->count() }})</h2>
                </div>
            </div>
            <div class="space-y-3 text-xs">
                @forelse($needsDelegation as $nd)
                    <a href="{{ route('ketua_tim.contents.show', $nd) }}" class="block rounded-2xl border border-slate-200 bg-amber-50/30 p-4 hover:border-amber-400 transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-amber-800">{{ $nd->content_code }} &middot; {{ $nd->organization?->name }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold uppercase text-[10px]">Belum Ada PIC</span>
                        </div>
                        <div class="font-bold text-sm text-slate-900 mt-1">{{ $nd->title }}</div>
                        <div class="text-slate-600 mt-1 flex items-center justify-between">
                            <span>Target: {{ $nd->target_publish_date?->format('d M Y') ?? '-' }}</span>
                            <span class="font-bold text-amber-800">Delegasikan Tugas &rarr;</span>
                        </div>
                    </a>
                @empty
                    <div class="rounded-2xl bg-slate-50 border border-dashed border-slate-200 p-5 text-slate-500 text-center">
                        Semua konten di tim Anda sudah memiliki PIC dan delegasi tugas.
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    <!-- Manajemen Tim & Daftar Konten -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-5 space-y-4">
            <div>
                <h2 class="text-sm font-extrabold text-emerald-950">Manajemen Tim &amp; Undang Anggota</h2>
                <p class="text-xs text-slate-500">Klik tim di bawah untuk mengundang anggota internal maupun email luar (Gmail) &amp; mengatur role.</p>
            </div>
            @forelse($myOrganizations as $org)
                <a href="{{ route('ketua_tim.teams.show', $org) }}" class="block rounded-2xl bg-white border border-slate-200 p-4 hover:border-emerald-400 transition">
                    <div class="flex items-center justify-between">
                        <div class="font-bold text-sm text-slate-900">{{ $org->name }}</div>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 text-[10px] font-bold uppercase">{{ $org->type }}</span>
                    </div>
                    <div class="text-xs text-slate-500 mt-1">{{ $org->members_count }} anggota &middot; {{ $org->contents_count }} konten</div>
                    <div class="text-xs font-bold text-emerald-700 mt-2">Kelola Anggota &amp; Undang Email Luar &rarr;</div>
                </a>
            @empty
                <div class="rounded-2xl bg-white border border-slate-200 p-5 text-xs text-slate-500">Anda belum ditugaskan sebagai Ketua Tim di workspace mana pun.</div>
            @endforelse
        </section>

        <section class="lg:col-span-7 space-y-4">
            <h2 class="text-sm font-extrabold text-emerald-950">Semua Konten Aktif Tim ({{ $recentContents->count() }})</h2>
            <div class="space-y-3">
                @forelse($recentContents as $cnt)
                    <a href="{{ route('ketua_tim.contents.show', $cnt) }}" class="block rounded-2xl bg-white border border-slate-200 p-4 hover:border-emerald-400 transition text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-emerald-700">{{ $cnt->content_code }} &middot; {{ $cnt->organization?->name }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 font-bold uppercase text-[10px]">{{ $cnt->status }}</span>
                        </div>
                        <div class="font-bold text-sm text-slate-900 mt-1">{{ $cnt->title }}</div>
                        <div class="text-slate-500 mt-1">
                            Output: {{ $cnt->output_format }} &middot; Target: {{ $cnt->target_publish_date?->format('d M Y') ?? '-' }}
                            &middot; PIC: {{ $cnt->pic?->name ?? 'Belum didelegasikan' }}
                        </div>
                    </a>
                @empty
                    <div class="rounded-2xl bg-white border border-slate-200 p-5 text-xs text-slate-500">Belum ada konten yang didistribusikan ke tim Anda.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
