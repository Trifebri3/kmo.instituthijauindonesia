@extends('layouts.app')

@section('title', 'Dashboard User — KMO IHI')

@section('content')
<div class="space-y-6">
    <div class="rounded-3xl bg-gradient-to-r from-emerald-900 to-teal-800 text-white p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="text-xs text-emerald-200 uppercase font-semibold">User / Anggota Tim &middot; {{ $user->email }}</div>
            <h1 class="text-xl sm:text-2xl font-extrabold mt-0.5">Halo, {{ $user->name }}</h1>
        </div>
        <div class="flex gap-2 text-xs">
            <a href="{{ route('public.request.create') }}" class="px-4 py-2.5 rounded-xl bg-white text-emerald-950 font-bold">+ Ajukan Konten</a>
            <a href="{{ route('public.track') }}" class="px-4 py-2.5 rounded-xl bg-emerald-800/80 border border-emerald-600/40 text-white font-bold">Lacak Tiket</a>
        </div>
    </div>

    <!-- Riwayat Pengajuan Konten Saya & Tracking -->
    <section data-tour-title="1. Pantau Pengajuan Konten Anda" data-tour-desc="Semua permintaan konten yang pernah Anda ajukan muncul di sini lengkap dengan status persetujuan hingga publikasi." class="rounded-3xl bg-white border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-emerald-950">Riwayat Pengajuan Konten Saya &amp; Tracking</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pantau status persetujuan, distribusi tim, progres produksi, hingga publikasi dari pengajuan Anda.</p>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" placeholder="Cari tiket REQ- / judul..." oninput="filterMyRequests(this.value)"
                    class="rounded-xl border border-slate-200 px-3 py-2 text-xs w-48 sm:w-56 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                <a href="{{ route('public.request.create') }}" class="px-3.5 py-2 rounded-xl bg-emerald-800 text-white text-xs font-bold hover:bg-emerald-900 whitespace-nowrap">+ Ajukan</a>
            </div>
        </div>

        @php
            $statusMap = [
                'new' => ['label' => 'Request Baru (Menunggu Review)', 'cls' => 'bg-amber-50 text-amber-800 border-amber-200', 'step' => 1],
                'reviewing' => ['label' => 'Sedang Direview', 'cls' => 'bg-sky-50 text-sky-800 border-sky-200', 'step' => 2],
                'revision' => ['label' => 'Perlu Revisi Pengaju', 'cls' => 'bg-orange-50 text-orange-800 border-orange-200', 'step' => 2],
                'revision_needed' => ['label' => 'Perlu Revisi Pengaju', 'cls' => 'bg-orange-50 text-orange-800 border-orange-200', 'step' => 2],
                'approved' => ['label' => 'Disetujui & Didistribusikan', 'cls' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'step' => 3],
                'distributed' => ['label' => 'Sedang Dikerjakan Tim', 'cls' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'step' => 3],
                'rejected' => ['label' => 'Ditolak', 'cls' => 'bg-rose-50 text-rose-800 border-rose-200', 'step' => 0],
            ];
        @endphp

        @if($myRequests->isEmpty())
            <div class="rounded-2xl bg-slate-50 border border-dashed border-slate-200 p-6 text-center space-y-2">
                <div class="text-xs text-slate-500">Anda belum memiliki riwayat pengajuan konten.</div>
                <a href="{{ route('public.request.create') }}" class="inline-block px-4 py-2 rounded-xl bg-emerald-800 text-white text-xs font-bold hover:bg-emerald-900">+ Ajukan Kebutuhan Konten Pertama</a>
            </div>
        @else
            <div class="space-y-3">
                @foreach($myRequests as $req)
                    @php
                        $st = $statusMap[$req->status] ?? ['label' => strtoupper($req->status), 'cls' => 'bg-slate-100 text-slate-700 border-slate-200', 'step' => 1];
                        $firstContent = $req->contents->first();
                        $prodStep = $st['step'];
                        if ($firstContent) {
                            if (in_array($firstContent->status, ['submitted', 'qc_revision', 'qc_approved'], true)) $prodStep = 4;
                            if (in_array($firstContent->status, ['published', 'completed', 'evidence_uploaded'], true)) $prodStep = 5;
                        }
                    @endphp
                    <div class="kmo-req-card rounded-2xl border border-slate-200 bg-slate-50/40 p-4 space-y-3 hover:border-emerald-300 transition"
                         data-search="{{ strtolower($req->request_code . ' ' . $req->title . ' ' . $req->source_unit) }}">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-extrabold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-lg">{{ $req->request_code }}</span>
                                <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold uppercase {{ $st['cls'] }}">{{ $st['label'] }}</span>
                                <span class="text-[11px] text-slate-400">{{ $req->created_at?->format('d M Y, H:i') }} WIB</span>
                            </div>
                            <a href="{{ route('public.track', ['code' => $req->request_code]) }}"
                               class="inline-flex items-center justify-center px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:border-emerald-500 text-emerald-900 text-xs font-bold transition">
                                Lacak Detail &rarr;
                            </a>
                        </div>
                        <div>
                            <div class="font-bold text-sm text-slate-900">{{ $req->title }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                Unit: <strong>{{ $req->source_unit }}</strong> &middot; Output: <strong>{{ $req->output_format }}</strong> &middot; Target: <strong>{{ $req->target_publish_date?->format('d M Y') ?? '-' }}</strong>
                            </div>
                        </div>
                        @if($req->status !== 'rejected')
                            @php $steps = [1 => 'Diajukan', 2 => 'Review Admin', 3 => 'Produksi Tim', 4 => 'QC', 5 => 'Selesai / Tayang']; @endphp
                            <div class="grid grid-cols-5 gap-1.5 pt-1">
                                @foreach($steps as $num => $stepName)
                                    <div class="text-center">
                                        <div class="h-1.5 rounded-full {{ $prodStep >= $num ? 'bg-emerald-600' : 'bg-slate-200' }}"></div>
                                        <div class="text-[10px] mt-1 font-semibold {{ $prodStep >= $num ? 'text-emerald-900' : 'text-slate-400' }}">{{ $stepName }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section data-tour-title="2. Daftar Tugas Anda" data-tour-desc="Klik salah satu tugas di sini untuk melihat brief pengaju dan mengisi form hasil kerja sesuai peran Anda (Copywriter, Designer, atau Publisher). Jika ada revisi dari Ketua Tim, catatannya akan tampil di dalam." class="lg:col-span-5 space-y-4">
            <h2 class="text-sm font-extrabold text-emerald-950">Tugas Saya ({{ $myTasks->count() }})</h2>
            @forelse($myTasks as $task)
                <a href="{{ route('user.contents.show', $task->content_id) }}" class="block rounded-2xl bg-white border border-slate-200 p-4 hover:border-emerald-400 transition text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-emerald-800 uppercase">Tahap {{ $task->step_order ?? 1 }} &middot; {{ $task->role_type }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $task->status === 'waiting' ? 'bg-slate-200 text-slate-600' : ($task->status === 'completed' ? 'bg-emerald-100 text-emerald-900' : 'bg-sky-100 text-sky-900') }}">
                            {{ $task->status === 'waiting' ? 'Menunggu Giliran' : $task->status }}
                        </span>
                    </div>
                    <div class="font-bold text-sm text-slate-900 mt-1">{{ $task->title }}</div>
                    <div class="text-slate-500 mt-1">{{ $task->content?->content_code }} &middot; Deadline: {{ $task->deadline?->format('d M Y') ?? '-' }}</div>
                </a>
            @empty
                <div class="rounded-2xl bg-white border border-slate-200 p-5 text-xs text-slate-500">Belum ada tugas yang diberikan kepada Anda.</div>
            @endforelse
        </section>

        <section class="lg:col-span-7 space-y-4">
            <h2 class="text-sm font-extrabold text-emerald-950">Konten Produksi Saya</h2>
            <div class="space-y-3">
                @forelse($recentContents as $cnt)
                    <a href="{{ route('user.contents.show', $cnt) }}" class="block rounded-2xl bg-white border border-slate-200 p-4 hover:border-emerald-400 transition text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-emerald-700">{{ $cnt->content_code }} &middot; {{ $cnt->organization?->name }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 font-bold uppercase text-[10px]">{{ $cnt->status }}</span>
                        </div>
                        <div class="font-bold text-sm text-slate-900 mt-1">{{ $cnt->title }}</div>
                        <div class="text-slate-500 mt-1">Output: {{ $cnt->output_format }} &middot; Target: {{ $cnt->target_publish_date?->format('d M Y') ?? '-' }}</div>
                    </a>
                @empty
                    <div class="rounded-2xl bg-white border border-slate-200 p-5 text-xs text-slate-500">Belum ada konten aktif di workspace Anda.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>

<script>
    function filterMyRequests(q) {
        const term = (q || '').toLowerCase().trim();
        document.querySelectorAll('.kmo-req-card').forEach(card => {
            const hay = card.getAttribute('data-search') || '';
            card.style.display = (!term || hay.includes(term)) ? '' : 'none';
        });
    }
</script>
@endsection
