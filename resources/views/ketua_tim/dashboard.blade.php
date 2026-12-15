@extends('layouts.app')

@section('title', 'Dashboard Ketua Tim — KMO IHI')

@section('content')
<div class="space-y-6">
    <div class="rounded-3xl bg-gradient-to-r from-emerald-900 to-teal-800 text-white p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-xs text-emerald-200 uppercase font-semibold">Ketua Tim &middot; {{ $user->email }}</div>
            <h1 class="text-xl sm:text-2xl font-extrabold mt-0.5">Halo, {{ $user->name }}</h1>
        </div>
        <div class="flex gap-2 text-xs">
            <a href="{{ route('public.request.create') }}" class="px-4 py-2.5 rounded-xl bg-white text-emerald-950 font-bold">+ Ajukan Konten</a>
            <a href="{{ route('public.track') }}" class="px-4 py-2.5 rounded-xl bg-emerald-800/80 border border-emerald-600/40 text-white font-bold">Lacak Tiket</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-5 space-y-4">
            <h2 class="text-sm font-extrabold text-emerald-950">Tim yang Saya Pimpin ({{ $myOrganizations->count() }})</h2>
            @forelse($myOrganizations as $org)
                <a href="{{ route('ketua_tim.teams.show', $org) }}" class="block rounded-2xl bg-white border border-slate-200 p-4 hover:border-emerald-400 transition">
                    <div class="flex items-center justify-between">
                        <div class="font-bold text-sm text-slate-900">{{ $org->name }}</div>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 text-[10px] font-bold uppercase">{{ $org->type }}</span>
                    </div>
                    <div class="text-xs text-slate-500 mt-1">{{ $org->members_count }} anggota &middot; {{ $org->contents_count }} konten &mdash; Kelola Anggota &amp; Tugas &rarr;</div>
                </a>
            @empty
                <div class="rounded-2xl bg-white border border-slate-200 p-5 text-xs text-slate-500">Anda belum ditugaskan sebagai Ketua Tim di workspace mana pun.</div>
            @endforelse
        </section>

        <section class="lg:col-span-7 space-y-4">
            <h2 class="text-sm font-extrabold text-emerald-950">Konten Tim &amp; Antrean QC ({{ $qcQueue->count() }} Menunggu QC)</h2>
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
