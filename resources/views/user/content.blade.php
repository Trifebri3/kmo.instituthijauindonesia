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
        <section data-tour-title="1. Baca Brief Pengajuan" data-tour-desc="Ini adalah kebutuhan asli dari pengaju konten, termasuk tujuan, target, dan lampiran referensi." class="rounded-3xl bg-white border border-emerald-200 p-5 sm:p-6 space-y-4 text-xs shadow-xs">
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

    @php
        $myTasks = $content->tasks->where('assigned_to', $user->id)->sortBy('step_order');
        $activeMyTasks = $myTasks->where('status', '!=', 'waiting');
        $hasCopyRole = $activeMyTasks->whereIn('role_type', ['copywriter', 'editor'])->isNotEmpty();
        $hasDesignRole = $activeMyTasks->whereIn('role_type', ['designer', 'dokumentator'])->isNotEmpty();
        $hasPublishRole = $activeMyTasks->whereIn('role_type', ['publisher', 'social_media'])->isNotEmpty();
        $hasReviewRole = $activeMyTasks->whereIn('role_type', ['reviewer'])->isNotEmpty();
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 space-y-6">
            {{-- Daftar Tugas Saya & Catatan ACC / Revisi dari Ketua Tim --}}
            <section data-tour-title="2. Tugas Anda &amp; Catatan Revisi" data-tour-desc="Lihat peran tugas Anda di sini. Jika Ketua Tim meminta revisi, catatannya akan tampil dengan kotak kuning. Setelah selesai mengerjakan form di bawah, klik Tandai Tugas Selesai &amp; Teruskan." class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-extrabold text-slate-900">Tugas Saya ({{ $myTasks->count() }})</h2>
                    <span class="text-[11px] text-slate-500">Hanya menampilkan form sesuai peran Anda</span>
                </div>

                @forelse($myTasks as $mt)
                    @php
                        $mtBadge = match($mt->status) {
                            'completed' => ['label' => 'ACC / Selesai ✓', 'cls' => 'bg-emerald-100 text-emerald-900'],
                            'revision' => ['label' => 'Perlu Revisi ⚠', 'cls' => 'bg-amber-100 text-amber-900'],
                            'waiting' => ['label' => 'Menunggu Tahap Sebelumnya', 'cls' => 'bg-slate-200 text-slate-600'],
                            default => ['label' => 'Aktif Dikerjakan', 'cls' => 'bg-sky-100 text-sky-900'],
                        };
                    @endphp
                    <div class="p-4 rounded-2xl border {{ $mt->status === 'revision' ? 'bg-amber-50/60 border-amber-300' : ($mt->status === 'completed' ? 'bg-emerald-50/40 border-emerald-200' : ($mt->status === 'waiting' ? 'bg-slate-50 border-slate-200 opacity-80' : 'bg-white border-sky-200')) }} space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white font-bold text-[10px]">Tahap {{ $mt->step_order ?? 1 }}</span>
                                <span class="font-extrabold text-slate-900 ml-1">{{ $mt->title }}</span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $mtBadge['cls'] }}">{{ $mtBadge['label'] }}</span>
                        </div>
                        <div class="text-[11px] text-slate-600">
                            Peran: <strong class="uppercase">{{ $mt->role_type }}</strong> &middot; Deadline: <strong>{{ $mt->deadline?->format('d M Y') ?? '-' }}</strong>
                        </div>
                        @if($mt->description)
                            <div class="text-[11px] text-slate-700 bg-slate-50 rounded-xl p-2.5 border border-slate-100">{{ $mt->description }}</div>
                        @endif

                        @if($mt->status === 'revision')
                            <div class="p-3 rounded-xl bg-amber-100/80 border border-amber-300 text-amber-950 space-y-1">
                                <div class="font-extrabold text-[11px] uppercase">Catatan Revisi dari Ketua Tim:</div>
                                <div class="text-xs font-medium">{{ $mt->notes ?: 'Silakan periksa kembali hasil kerja Anda dan kirim ulang.' }}</div>
                            </div>
                        @elseif($mt->status === 'completed' && $mt->notes)
                            <div class="p-2.5 rounded-xl bg-emerald-100/70 border border-emerald-200 text-emerald-950 text-[11px]">
                                <span class="font-bold">Catatan ACC:</span> {{ $mt->notes }}
                            </div>
                        @endif

                        @if($mt->status === 'waiting')
                            <div class="text-[11px] text-slate-500 italic">Menunggu tahap sebelumnya selesai sebelum Anda dapat mengisi &amp; menyelesaikan tugas ini.</div>
                        @elseif($mt->status !== 'completed')
                            <form action="{{ route('user.contents.tasks.complete', [$content, $mt]) }}" method="POST" class="space-y-2 pt-2 border-t border-slate-200/70">
                                @csrf
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <input type="url" name="submission_url" value="{{ $mt->submission_url }}" placeholder="Link hasil tugas / Drive (opsional)" class="w-full rounded-xl border border-slate-300 px-3 py-1.5 bg-white">
                                    <input type="text" name="notes" placeholder="Catatan pengerjaan untuk Ketua Tim..." class="w-full rounded-xl border border-slate-300 px-3 py-1.5 bg-white">
                                </div>
                                <button type="submit" class="w-full py-2 rounded-xl bg-emerald-800 text-white font-bold hover:bg-emerald-900">
                                    {{ $mt->status === 'revision' ? 'Kirim Ulang Hasil Revisi & Selesaikan →' : 'Tandai Tugas Selesai & Teruskan →' }}
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="p-4 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-slate-500 text-center">
                        Belum ada tugas yang didelegasikan kepada Anda untuk konten ini. Silakan baca brief di atas sebagai referensi.
                    </div>
                @endforelse
            </section>

            {{-- Form Produksi HANYA muncul sesuai role tugas aktif milik user --}}
            @if($hasCopyRole || $hasDesignRole)
                <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4 text-xs">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Form Hasil Kerja Anda</h2>
                        <p class="text-[11px] text-slate-500">Kolom di bawah disesuaikan khusus dengan peran tugas Anda.</p>
                    </div>
                    <form action="{{ route('user.contents.production', $content) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        @if($hasCopyRole)
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Naskah / Brief Konten</label>
                                <textarea name="script_text" rows="4" class="w-full rounded-xl border border-slate-300 px-3 py-2">{{ $content->script_text }}</textarea>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Caption</label>
                                <textarea name="caption_text" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2">{{ $content->caption_text }}</textarea>
                            </div>
                        @endif
                        @if($hasDesignRole)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Link Desain / Drive</label>
                                    <input type="url" name="design_url" value="{{ $content->design_url }}" placeholder="https://drive.google.com/..." class="w-full rounded-xl border border-slate-300 px-3 py-2">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Link File Final</label>
                                    <input type="url" name="final_file_url" value="{{ $content->final_file_url }}" placeholder="https://drive.google.com/..." class="w-full rounded-xl border border-slate-300 px-3 py-2">
                                </div>
                            </div>
                        @endif
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" name="action_type" value="save_draft" class="px-4 py-2 rounded-xl border border-slate-300 bg-white font-bold">Simpan Draft</button>
                            <button type="submit" name="action_type" value="submit_qc" class="px-4 py-2 rounded-xl bg-emerald-800 text-white font-bold">Kirim ke QC Ketua Tim</button>
                        </div>
                    </form>
                </section>
            @endif

            {{-- Form Bukti Publikasi HANYA muncul untuk Publisher / Social Media --}}
            @if($hasPublishRole)
                <section class="rounded-3xl bg-white border border-emerald-200 p-6 space-y-4 text-xs">
                    <h2 class="text-sm font-extrabold text-emerald-950">Form Bukti Publikasi</h2>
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
            @endif

            @if($hasReviewRole && !$hasCopyRole && !$hasDesignRole && !$hasPublishRole)
                <section class="rounded-3xl bg-emerald-50/50 border border-emerald-200 p-5 text-xs text-emerald-950">
                    <div class="font-bold mb-1">Peran Anda: Reviewer</div>
                    <p>Periksa brief dan hasil pengerjaan tahap sebelumnya, lalu tuliskan catatan review Anda pada kotak tugas di atas dan klik <strong>Tandai Tugas Selesai &amp; Teruskan</strong>.</p>
                </section>
            @endif
        </div>

        <div class="lg:col-span-5 space-y-4">
            <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-3 text-xs">
                <h2 class="text-sm font-bold">Alur Pekerjaan Tim ({{ $content->tasks->count() }})</h2>
                @foreach($content->tasks->sortBy('step_order') as $t)
                    @php
                        $tBadge = match($t->status) {
                            'completed' => ['label' => 'ACC / Selesai ✓', 'cls' => 'bg-emerald-100 text-emerald-900'],
                            'revision' => ['label' => 'Perlu Revisi ⚠', 'cls' => 'bg-amber-100 text-amber-900'],
                            'waiting' => ['label' => 'Menunggu Tahap Sebelumnya', 'cls' => 'bg-slate-200 text-slate-600'],
                            default => ['label' => 'Aktif', 'cls' => 'bg-sky-100 text-sky-900'],
                        };
                    @endphp
                    <div class="p-3 rounded-2xl border {{ $t->status === 'completed' ? 'bg-emerald-50/40 border-emerald-200' : ($t->status === 'revision' ? 'bg-amber-50/50 border-amber-300' : ($t->status === 'waiting' ? 'bg-slate-50 border-slate-200 opacity-80' : 'bg-white border-sky-200')) }} space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900">Tahap {{ $t->step_order ?? 1 }}: {{ $t->title }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $tBadge['cls'] }}">{{ $tBadge['label'] }}</span>
                        </div>
                        <div class="text-slate-600">Pelaksana: <strong>{{ $t->assignee?->name ?? '-' }}</strong> ({{ strtoupper($t->role_type) }}) &middot; Deadline: {{ $t->deadline?->format('d M Y') ?? '-' }}</div>
                        @if($t->notes)
                            <div class="text-[11px] text-slate-700 bg-white/80 rounded-lg p-1.5 border border-slate-200/70">Catatan: {{ $t->notes }}</div>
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
