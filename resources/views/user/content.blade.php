@extends('layouts.app')

@section('title', $content->content_code . ' — Workspace User')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="font-mono text-xs font-bold text-emerald-700">{{ $content->content_code }} &middot; {{ $content->request?->request_code }} &middot; {{ $content->organization?->name }}</div>
            <h1 class="text-xl font-extrabold text-slate-900">{{ $content->title }}</h1>
        </div>
        <div class="flex items-center gap-2 text-xs">
            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-900 font-bold uppercase">{{ $content->status }}</span>
            <a href="{{ route('user.dashboard') }}" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-semibold">&larr; Dashboard User</a>
        </div>
    </div>

    @if($content->request)
        @php $req = $content->request; @endphp
        <section class="rounded-3xl bg-white border border-emerald-200 p-5 sm:p-6 space-y-4 text-xs shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Detail Formulir Pengajuan</span>
                    <h2 class="text-sm font-extrabold text-slate-900">Brief &amp; Kebutuhan dari Pengaju ({{ $req->request_code }})</h2>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="px-2.5 py-1 rounded-full bg-slate-100 font-bold text-slate-700">{{ $req->content_type }}</span>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 font-bold">{{ $req->output_format }}</span>
                    <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 font-bold uppercase">Urgensi: {{ $req->urgency }}</span>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-3.5 space-y-1">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Deskripsi Kebutuhan</div>
                    <div class="text-slate-800 whitespace-pre-line">{{ $req->description ?: '-' }}</div>
                </div>
                <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-3.5 space-y-1">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Latar Belakang &amp; Justifikasi</div>
                    <div class="text-slate-800 whitespace-pre-line">{{ $req->justification ?: '-' }}</div>
                </div>
            </div>
            @if($req->reference_url || $req->attachment_path)
                <div class="flex flex-wrap gap-2">
                    @if($req->reference_url)
                        <a href="{{ $req->reference_url }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold">Buka Link Referensi &#8599;</a>
                    @endif
                    @if($req->attachment_path)
                        <a href="{{ asset('storage/' . $req->attachment_path) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 font-bold">Unduh Lampiran &#8599;</a>
                    @endif
                </div>
            @endif
        </section>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-6">
            <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4 text-xs">
                <h2 class="text-sm font-bold">1. Workspace Produksi Konten (User)</h2>
                <form action="{{ route('user.contents.production', $content) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Naskah / Brief Konten</label>
                        <textarea name="script_text" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2">{{ $content->script_text }}</textarea>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Caption</label>
                        <textarea name="caption_text" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2">{{ $content->caption_text }}</textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Link Desain / Drive</label>
                            <input type="url" name="design_url" value="{{ $content->design_url }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Link File Final</label>
                            <input type="url" name="final_file_url" value="{{ $content->final_file_url }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" name="action_type" value="save_draft" class="px-4 py-2 rounded-xl border border-slate-300 bg-white font-bold">Simpan Draft</button>
                        <button type="submit" name="action_type" value="submit_qc" class="px-4 py-2 rounded-xl bg-emerald-800 text-white font-bold">Kirim ke QC Ketua Tim</button>
                    </div>
                </form>
            </section>

            <section class="rounded-3xl bg-white border border-emerald-200 p-6 space-y-4 text-xs">
                <h2 class="text-sm font-bold text-emerald-950">2. Unggah Bukti Publikasi / File Final</h2>
                <form action="{{ route('user.contents.evidence', $content) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Link Publikasi (Instagram/TikTok/Web/YT)</label>
                        <input type="url" name="publication_url" value="{{ $content->publication_url }}" placeholder="https://instagram.com/p/..." class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Upload Screenshot Bukti Tayang</label>
                        <input type="file" name="publication_screenshot" accept="image/*" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Catatan Penyelesaian</label>
                        <input type="text" name="completion_notes" value="{{ $content->completion_notes }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-900 text-white font-bold">Simpan Bukti Publikasi</button>
                </form>
            </section>
        </div>

        <div class="lg:col-span-5 space-y-4">
            <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-3 text-xs">
                <h2 class="text-sm font-bold">Alur Pekerjaan &amp; Tugas ({{ $content->tasks->count() }})</h2>
                @foreach($content->tasks->sortBy('step_order') as $t)
                    <div class="p-3 rounded-2xl border {{ $t->status === 'completed' ? 'bg-emerald-50/40 border-emerald-200' : ($t->status === 'waiting' ? 'bg-slate-50 border-slate-200 opacity-80' : 'bg-white border-sky-200') }} space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900">Tahap {{ $t->step_order ?? 1 }}: {{ $t->title }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $t->status === 'completed' ? 'bg-emerald-100 text-emerald-900' : ($t->status === 'waiting' ? 'bg-slate-200 text-slate-600' : 'bg-sky-100 text-sky-900') }}">
                                {{ $t->status === 'waiting' ? 'Menunggu Tahap Sebelumnya' : $t->status }}
                            </span>
                        </div>
                        <div class="text-slate-600">Pelaksana: <strong>{{ $t->assignee?->name ?? '-' }}</strong> ({{ strtoupper($t->role_type) }}) &middot; Deadline: {{ $t->deadline?->format('d M Y') ?? '-' }}</div>
                        @if($t->assigned_to === $user->id && !in_array($t->status, ['completed', 'waiting'], true))
                            <form action="{{ route('user.contents.tasks.complete', [$content, $t]) }}" method="POST" class="space-y-2 pt-2 border-t border-slate-100">
                                @csrf
                                <input type="url" name="submission_url" value="{{ $t->submission_url }}" placeholder="Link hasil tugas / Google Drive (opsional)" class="w-full rounded-xl border border-slate-300 px-3 py-1.5">
                                <input type="text" name="notes" value="{{ $t->notes }}" placeholder="Catatan untuk tahap berikutnya (opsional)" class="w-full rounded-xl border border-slate-300 px-3 py-1.5">
                                <button type="submit" class="w-full py-2 rounded-xl bg-emerald-800 text-white font-bold hover:bg-emerald-900">
                                    Tandai Tugas Selesai &amp; Teruskan &rarr;
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </section>

            <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-3 text-xs">
                <h2 class="text-sm font-bold">Riwayat Revisi &amp; QC</h2>
                @forelse($content->revisions as $rev)
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="font-bold uppercase text-emerald-800">{{ $rev->action }}</span> &middot; {{ $rev->user?->name }}
                        <div class="text-slate-600 mt-0.5">{{ $rev->comment }}</div>
                    </div>
                @empty
                    <div class="text-slate-400">Belum ada riwayat revisi.</div>
                @endforelse
            </section>
        </div>
    </div>
</div>
@endsection
