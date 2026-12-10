@extends('layouts.app')

@section('title', $content->content_code . ' — Produksi Konten')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="font-mono text-xs font-bold text-emerald-700">{{ $content->content_code }} &middot; {{ $content->request->request_code }} &middot; {{ $content->organization->name }}</div>
            <h1 class="text-xl font-extrabold text-slate-900">{{ $content->title }}</h1>
        </div>
        <div class="flex items-center gap-2 text-xs">
            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-900 font-bold uppercase">{{ $content->status }}</span>
            <a href="{{ route('teams.show', $content->organization) }}" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-semibold">&larr; Tim</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Production, QC, & Publication Evidence Gate -->
        <div class="lg:col-span-7 space-y-6">
            <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4 text-xs">
                <h2 class="text-sm font-bold">1. Workspace Produksi Konten</h2>
                <form action="{{ route('contents.production', $content) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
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
                        <button type="submit" name="action_type" value="submit_qc" class="px-4 py-2 rounded-xl bg-emerald-800 text-white font-bold">Kirim ke QC</button>
                    </div>
                </form>
            </section>

            <!-- QC Approval -->
            <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-3 text-xs">
                <h2 class="text-sm font-bold">2. QC &amp; Review</h2>
                <form action="{{ route('contents.qc', $content) }}" method="POST" class="space-y-2">
                    @csrf
                    <textarea name="comment" rows="2" placeholder="Catatan review / revisi..." class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
                    <div class="flex gap-2">
                        <button type="submit" name="decision" value="approve" class="px-4 py-2 rounded-xl bg-emerald-700 text-white font-bold">Setujui QC</button>
                        <button type="submit" name="decision" value="revision" class="px-4 py-2 rounded-xl bg-amber-600 text-white font-bold">Minta Revisi</button>
                    </div>
                </form>
            </section>

            <!-- Publication Evidence & Completion Gate -->
            <section class="rounded-3xl bg-white border border-emerald-200 p-6 space-y-3 text-xs">
                <h2 class="text-sm font-bold text-emerald-950">3. Bukti Publikasi / Penyelesaian Final (Completion Gate)</h2>
                <p class="text-slate-500">
                    Jenis: <strong>{{ $content->requiresPublication() ? 'Wajib Publikasi (Harus ada Link Publikasi & Screenshot/File)' : 'Production Only (Harus ada File Final)' }}</strong>
                </p>
                <form action="{{ route('contents.evidence', $content) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    @if($content->requiresPublication())
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Link Publikasi (Instagram/TikTok/Web/YT) *</label>
                            <input type="url" name="publication_url" value="{{ $content->publication_url }}" placeholder="https://instagram.com/p/..." class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Upload Screenshot Bukti Tayang</label>
                            <input type="file" name="publication_screenshot" class="w-full">
                        </div>
                    @endif
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Link File Final / Drive</label>
                        <input type="url" name="final_file_url" value="{{ $content->final_file_url }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Catatan Penyelesaian</label>
                        <input type="text" name="completion_notes" value="{{ $content->completion_notes }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <label class="inline-flex items-center gap-1.5 font-semibold text-emerald-900">
                        <input type="checkbox" name="complete_now" value="1"> Verifikasi &amp; Tandai Completed
                    </label>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-900 text-white font-bold">Simpan Bukti &amp; Selesaikan</button>
                </form>
            </section>
        </div>

        <!-- Right: Task Delegation & Revision History -->
        <div class="lg:col-span-5 space-y-6">
            <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4 text-xs">
                <h2 class="text-sm font-bold">Delegasi Tugas Tim ({{ $content->tasks->count() }})</h2>
                <div class="space-y-2">
                    @foreach($content->tasks as $t)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="flex items-center justify-between">
                                <span class="font-bold">{{ $t->title }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-900 text-[10px] font-bold uppercase">{{ $t->role_type }}</span>
                            </div>
                            <div class="text-slate-600 mt-1">PIC: {{ $t->assignee->name }} {{ $t->is_primary_pic ? '(PIC Utama)' : '' }}</div>
                        </div>
                    @endforeach
                </div>

                @if($canDelegate)
                    <form action="{{ route('contents.tasks.store', $content) }}" method="POST" class="pt-3 border-t border-slate-100 space-y-2.5">
                        @csrf
                        <div class="font-bold text-slate-800">+ Tambah Penugasan (Boleh Multi-Editor/Copywriter)</div>
                        <input type="text" name="title" required placeholder="Nama tugas (misal: Copywriting & Caption)" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <select name="assigned_to" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                            @foreach($members as $mem)
                                <option value="{{ $mem->user_id }}">{{ $mem->user->name }} ({{ implode(', ', $mem->roles ?? []) }})</option>
                            @endforeach
                        </select>
                        <div class="grid grid-cols-2 gap-2">
                            <select name="role_type" class="rounded-xl border border-slate-300 px-3 py-2">
                                @foreach(['copywriter', 'editor', 'designer', 'social_media', 'publisher', 'dokumentator', 'reviewer'] as $rt)
                                    <option value="{{ $rt }}">{{ ucfirst($rt) }}</option>
                                @endforeach
                            </select>
                            <select name="priority" class="rounded-xl border border-slate-300 px-3 py-2">
                                <option value="normal">Normal</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        <input type="date" name="deadline" value="{{ $content->target_publish_date?->toDateString() }}" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="is_primary_pic" value="1"> Tetapkan sebagai PIC Utama</label>
                        <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 text-white font-bold">Delegasikan Tugas</button>
                    </form>
                @endif
            </section>

            <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-3 text-xs">
                <h2 class="text-sm font-bold">Riwayat Revisi &amp; QC</h2>
                @forelse($content->revisions as $rev)
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="font-bold">{{ $rev->action }} &middot; {{ $rev->user?->name }}</div>
                        <div class="text-slate-600">{{ $rev->comment }}</div>
                    </div>
                @empty
                    <p class="text-slate-400">Belum ada riwayat revisi.</p>
                @endforelse
            </section>
        </div>
    </div>
</div>
@endsection
