@extends('layouts.app')

@section('title', $content->content_code . ' â€” Produksi Konten')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="font-mono text-xs font-bold text-emerald-700">{{ $content->content_code }} &middot; {{ $content->request->request_code }} &middot; {{ $content->organization->name }}</div>
            <h1 class="text-xl font-extrabold text-slate-900">{{ $content->title }}</h1>
        </div>
        <div class="flex items-center gap-2 text-xs">
            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-900 font-bold uppercase">{{ $content->status }}</span>
            <a href="{{ route('ketua_tim.teams.show', $content->organization) }}" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-semibold">&larr; Tim</a>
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

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-slate-50 rounded-2xl p-3.5 border border-slate-100">
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Nama Pengaju</div>
                    <div class="font-bold text-slate-900 mt-0.5">{{ $req->requester_name }}</div>
                </div>
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Asal Unit / Program</div>
                    <div class="font-bold text-slate-900 mt-0.5">{{ $req->source_unit }}</div>
                </div>
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Kontak Email / WhatsApp</div>
                    <div class="font-semibold text-slate-800 mt-0.5">{{ $req->requester_email }} &middot; {{ $req->requester_whatsapp }}</div>
                </div>
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Target Tanggal Tayang</div>
                    <div class="font-bold text-emerald-800 mt-0.5">{{ $req->target_publish_date?->format('d M Y') ?? '-' }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-3.5 space-y-1">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Deskripsi Kebutuhan</div>
                    <div class="text-slate-800 whitespace-pre-line leading-relaxed">{{ $req->description ?: '-' }}</div>
                </div>
                <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-3.5 space-y-1">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Latar Belakang &amp; Justifikasi</div>
                    <div class="text-slate-800 whitespace-pre-line leading-relaxed">{{ $req->justification ?: '-' }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-2xl border border-slate-100 p-3">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Tujuan Publikasi</div>
                    <div class="text-slate-800 font-medium mt-0.5">{{ $req->publication_goal ?: '-' }}</div>
                </div>
                <div class="rounded-2xl border border-slate-100 p-3">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Target Audiens</div>
                    <div class="text-slate-800 font-medium mt-0.5">{{ $req->target_audience ?: '-' }}</div>
                </div>
                <div class="rounded-2xl border border-slate-100 p-3">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Platform Dituju</div>
                    <div class="flex flex-wrap gap-1 mt-1">
                        @forelse((array) ($req->platforms ?? []) as $plat)
                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 font-bold text-[10px]">{{ $plat }}</span>
                        @empty
                            <span class="text-slate-400">-</span>
                        @endforelse
                    </div>
                </div>
            </div>

            @if($req->reference_url || $req->attachment_path || $req->review_notes)
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    @if($req->reference_url)
                        <a href="{{ $req->reference_url }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold hover:bg-emerald-100 transition">
                            Buka Link Bahan / Referensi &#8599;
                        </a>
                    @endif
                    @if($req->attachment_path)
                        <a href="{{ asset('storage/' . $req->attachment_path) }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 font-bold hover:bg-sky-100 transition">
                            Unduh Lampiran Pengaju &#8599;
                        </a>
                    @endif
                    @if($req->review_notes)
                        <div class="w-full rounded-xl bg-amber-50 border border-amber-200 text-amber-950 px-3 py-2 mt-1">
                            <strong>Catatan Approval / Super Admin:</strong> {{ $req->review_notes }}
                        </div>
                    @endif
                </div>
            @endif
        </section>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Production, QC, & Publication Evidence Gate -->
        <div class="lg:col-span-7 space-y-6">
            <section class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4 text-xs">
                <h2 class="text-sm font-bold">1. Workspace Produksi Konten</h2>
                <form action="{{ route('ketua_tim.contents.production', $content) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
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
                <form action="{{ route('ketua_tim.contents.qc', $content) }}" method="POST" class="space-y-2">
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
                <form action="{{ route('ketua_tim.contents.evidence', $content) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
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
                    <form action="{{ route('ketua_tim.contents.tasks.store', $content) }}" method="POST" class="pt-3 border-t border-slate-100 space-y-2.5">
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

