@extends('layouts.app')

@section('title', 'Central Approval & Super Admin — KMO IHI')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-emerald-950">Central Approval &amp; Control Dashboard</h1>
            <p class="text-xs text-slate-500">Review pengajuan, distribusi ke tim/program, dan pantau seluruh produksi &amp; bukti publikasi.</p>
        </div>
    </div>

    <!-- Central Metrics -->
    <section class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3 text-center">
        <div class="rounded-2xl bg-white border border-slate-200 p-3.5">
            <div class="text-[11px] text-slate-500">Total Request</div>
            <div class="text-xl font-extrabold mt-0.5">{{ $stats['total_requests'] }}</div>
        </div>
        <div class="rounded-2xl bg-amber-50 border border-amber-200 p-3.5">
            <div class="text-[11px] text-amber-800">Menunggu Review</div>
            <div class="text-xl font-extrabold text-amber-900 mt-0.5">{{ $stats['pending_approval'] }}</div>
        </div>
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-3.5">
            <div class="text-[11px] text-emerald-800">Didistribusikan</div>
            <div class="text-xl font-extrabold text-emerald-900 mt-0.5">{{ $stats['approved_distributed'] }}</div>
        </div>
        <div class="rounded-2xl bg-red-50 border border-red-200 p-3.5">
            <div class="text-[11px] text-red-700">Ditolak</div>
            <div class="text-xl font-extrabold text-red-800 mt-0.5">{{ $stats['rejected'] }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-3.5">
            <div class="text-[11px] text-slate-500">Produksi</div>
            <div class="text-xl font-extrabold mt-0.5">{{ $stats['in_production'] }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-3.5">
            <div class="text-[11px] text-slate-500">Antrean QC</div>
            <div class="text-xl font-extrabold mt-0.5">{{ $stats['qc_queue'] }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-3.5">
            <div class="text-[11px] text-slate-500">Tunggu Bukti</div>
            <div class="text-xl font-extrabold mt-0.5">{{ $stats['awaiting_evidence'] }}</div>
        </div>
        <div class="rounded-2xl bg-emerald-900 text-white p-3.5">
            <div class="text-[11px] text-emerald-200">Completed</div>
            <div class="text-xl font-extrabold mt-0.5">{{ $stats['completed'] }}</div>
        </div>
    </section>

    <!-- Antrean Central Approval -->
    <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-bold">Antrean Pengajuan Konten</h2>
            <form action="{{ route('admin.index') }}" method="GET" class="flex gap-2 text-xs">
                <select name="status" class="rounded-xl border border-slate-300 px-3 py-1.5">
                    <option value="">Semua Status</option>
                    @foreach(['new', 'under_review', 'revision_needed', 'distributed', 'rejected'] as $st)
                        <option value="{{ $st }}" @selected($statusFilter === $st)>{{ strtoupper($st) }}</option>
                    @endforeach
                </select>
                <button class="px-3 py-1.5 rounded-xl bg-slate-900 text-white font-semibold">Filter</button>
            </form>
        </div>

        <div class="space-y-4">
            @forelse($requests as $req)
                <div class="rounded-2xl border border-slate-200 p-4 space-y-3 text-xs">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="font-mono font-bold text-emerald-700">{{ $req->request_code }} &middot; {{ $req->urgency }}</div>
                            <h3 class="text-sm font-extrabold text-slate-900">{{ $req->title }}</h3>
                            <div class="text-slate-500 mt-0.5">
                                Pengaju: <strong>{{ $req->requester_name }}</strong> ({{ $req->source_unit }}) &middot; {{ $req->requester_whatsapp }} &middot; Format: {{ $req->output_format }}
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-slate-100 font-bold uppercase text-[10px]">{{ $req->status }}</span>
                    </div>

                    <p class="text-slate-600">{{ $req->description }}</p>
                    <div class="text-slate-500"><strong>Justifikasi:</strong> {{ $req->justification }}</div>

                    @if(in_array($req->status, ['new', 'under_review', 'revision_needed'], true))
                        <div class="pt-3 border-t border-slate-100 grid grid-cols-1 lg:grid-cols-2 gap-3">
                            <form action="{{ route('admin.requests.approve', $req) }}" method="POST" class="space-y-2 bg-emerald-50/60 p-3 rounded-xl border border-emerald-200">
                                @csrf
                                <div class="font-bold text-emerald-950">Approve &amp; Distribusikan ke Tim (Smart Routing):</div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($organizations as $org)
                                        <label class="inline-flex items-center gap-1 bg-white px-2.5 py-1 rounded-lg border border-emerald-200">
                                            <input type="checkbox" name="organization_ids[]" value="{{ $org->id }}">
                                            <span>{{ $org->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <input type="text" name="review_notes" placeholder="Catatan arahan Super Admin (opsional)" class="w-full rounded-lg border border-emerald-300 px-2.5 py-1.5 bg-white">
                                <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-800 text-white font-bold">Approve &amp; Distribusikan</button>
                            </form>

                            <div class="space-y-2">
                                <form action="{{ route('admin.requests.revision', $req) }}" method="POST" class="flex gap-2">
                                    @csrf
                                    <input type="text" name="review_notes" required placeholder="Alasan minta revisi..." class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    <button class="px-3 py-1.5 rounded-lg bg-amber-600 text-white font-semibold">Revisi</button>
                                </form>
                                <form action="{{ route('admin.requests.reject', $req) }}" method="POST" class="flex gap-2">
                                    @csrf
                                    <input type="text" name="review_notes" required placeholder="Alasan penolakan..." class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    <button class="px-3 py-1.5 rounded-lg bg-red-600 text-white font-semibold">Tolak</button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada pengajuan konten.</p>
            @endforelse
        </div>
    </section>

    <!-- Ringkasan Tim & Tambah Struktur Organisasi -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4">
            <h2 class="text-base font-bold">Struktur Organisasi &amp; Tim</h2>
            <form action="{{ route('admin.organizations.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                @csrf
                <input type="text" name="name" placeholder="Nama Tim / Program / Divisi" required class="rounded-xl border border-slate-300 px-3 py-2">
                <select name="type" class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="tim_khusus">Tim Khusus</option>
                    <option value="program">Program</option>
                    <option value="divisi">Divisi</option>
                    <option value="bidang">Bidang</option>
                    <option value="unit">Unit</option>
                </select>
                <button class="rounded-xl bg-emerald-800 text-white font-bold py-2">+ Tambah Tim</button>
            </form>
            <div class="space-y-2 text-xs">
                @foreach($organizations as $org)
                    <a href="{{ route('teams.show', $org) }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200 hover:border-emerald-400">
                        <div>
                            <div class="font-bold text-slate-900">{{ $org->name }} <span class="text-[10px] uppercase text-emerald-700">({{ $org->type }})</span></div>
                            <div class="text-slate-500">{{ $org->members_count }} anggota &middot; {{ $org->contents_count }} konten</div>
                        </div>
                        <span class="text-emerald-700 font-bold">Kelola &rarr;</span>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="rounded-3xl bg-white border border-slate-200 p-6 space-y-3">
            <h2 class="text-base font-bold">Audit Log Aktivitas</h2>
            <div class="space-y-2 max-h-80 overflow-y-auto text-xs">
                @foreach($logs as $log)
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="font-bold text-emerald-800">{{ $log->action }}</span> &mdash; {{ $log->description }}
                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $log->user?->name ?? 'Publik/Sistem' }} &middot; {{ $log->created_at?->diffForHumans() }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection
