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
            <section data-tour-title="2. Workspace Produksi Konten" data-tour-desc="Lihat atau lengkapi naskah, caption, link desain, dan file final hasil kerja tim di sini." class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4 text-xs">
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
            <section data-tour-title="1. Alur Pekerjaan, ACC &amp; Revisi" data-tour-desc="Di sini Anda bisa langsung memberi catatan lalu klik ACC &amp; Teruskan atau Minta Revisi untuk setiap tugas anggota. Di bawahnya Anda bisa membuat alur tugas baru (disebar bareng atau berurutan)." class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-slate-900">Alur Pekerjaan &amp; Delegasi ({{ $content->tasks->count() }})</h2>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">Paralel / Berurutan</span>
                </div>

                @php $sortedTasks = $content->tasks->sortBy('step_order'); @endphp
                <div class="space-y-2.5">
                    @forelse($sortedTasks as $t)
                        @php
                            $tBadge = match($t->status) {
                                'completed' => ['label' => 'ACC / Selesai ✓', 'cls' => 'bg-emerald-100 text-emerald-900'],
                                'revision' => ['label' => 'Perlu Revisi ⚠', 'cls' => 'bg-amber-100 text-amber-900'],
                                'waiting' => ['label' => 'Menunggu Tahap Sebelumnya', 'cls' => 'bg-slate-200 text-slate-600'],
                                default => ['label' => 'Aktif Dikerjakan', 'cls' => 'bg-sky-100 text-sky-900'],
                            };
                        @endphp
                        <div class="p-3 rounded-2xl border {{ $t->status === 'completed' ? 'bg-emerald-50/40 border-emerald-200' : ($t->status === 'revision' ? 'bg-amber-50/50 border-amber-300' : ($t->status === 'waiting' ? 'bg-slate-50 border-slate-200 opacity-80' : 'bg-white border-sky-200')) }} space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white font-bold text-[10px]">Tahap {{ $t->step_order ?? 1 }}</span>
                                    <span class="font-bold text-slate-900">{{ $t->title }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $tBadge['cls'] }}">{{ $tBadge['label'] }}</span>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-1 text-[11px] text-slate-600">
                                <span>Pelaksana: <strong>{{ $t->assignee?->name ?? '-' }}</strong> ({{ strtoupper($t->role_type) }}){{ $t->is_primary_pic ? ' • PIC Utama' : '' }}</span>
                                <span>Deadline: {{ $t->deadline?->format('d M Y') ?? '-' }}</span>
                            </div>
                            @if($t->submission_url || $t->notes)
                                <div class="pt-1 border-t border-slate-100 text-[11px] text-slate-600 space-y-0.5">
                                    @if($t->submission_url)
                                        <div>Hasil: <a href="{{ $t->submission_url }}" target="_blank" class="text-emerald-700 font-bold underline">Buka Link Hasil &#8599;</a></div>
                                    @endif
                                    @if($t->notes)
                                        <div class="p-2 rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                                            <span class="font-bold">Catatan:</span> {{ $t->notes }}
                                        </div>
                                    @endif
                                </div>
                            @endif
                            @if($t->status !== 'waiting')
                                <form action="{{ route('ketua_tim.contents.tasks.review', [$content, $t]) }}" method="POST" class="pt-1.5 border-t border-slate-100 space-y-1.5">
                                    @csrf
                                    <input type="text" name="notes" placeholder="Catatan ACC atau poin revisi untuk {{ $t->assignee?->name ?? 'anggota' }}..." class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-[11px] bg-white">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if($t->status !== 'completed')
                                            <button type="submit" name="decision" value="approve" class="px-2.5 py-1 rounded-lg bg-emerald-800 text-white font-bold text-[10px]">ACC &amp; Teruskan &rarr;</button>
                                        @endif
                                        <button type="submit" name="decision" value="revision" class="px-2.5 py-1 rounded-lg bg-amber-600 text-white font-bold text-[10px]">Minta Revisi</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="p-4 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-slate-400 text-center italic">
                            Belum ada tugas didelegasikan. Buat alur pekerjaan di bawah!
                        </div>
                    @endforelse
                </div>

                @if($canDelegate)
                    <form action="{{ route('ketua_tim.contents.tasks.store', $content) }}" method="POST" class="pt-4 border-t border-slate-100 space-y-3" id="workflow-delegate-form">
                        @csrf
                        <div>
                            <div class="font-bold text-emerald-950">+ Buat Alur Pekerjaan / Delegasi Tugas</div>
                            <div class="text-[11px] text-slate-500">Pilih disebar bareng atau berurutan (A &rarr; B &rarr; C).</div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-start gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/50">
                                <input type="radio" name="flow_mode" value="parallel" checked onchange="updateFlowModeUI()" class="mt-0.5">
                                <div>
                                    <div class="font-bold text-slate-900">Disebar Bareng</div>
                                    <div class="text-[10px] text-slate-500">Semua langsung aktif</div>
                                </div>
                            </label>
                            <label class="flex items-start gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/50">
                                <input type="radio" name="flow_mode" value="sequential" onchange="updateFlowModeUI()" class="mt-0.5">
                                <div>
                                    <div class="font-bold text-slate-900">Berurutan (A &rarr; B)</div>
                                    <div class="text-[10px] text-slate-500">Lanjut otomatis per tahap</div>
                                </div>
                            </label>
                        </div>

                        <div id="workflow-rows" class="space-y-2.5">
                            <div class="wf-row p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="wf-step-label font-extrabold text-emerald-800 text-[11px]">Tahap 1</span>
                                    <input type="hidden" name="tasks[0][step_order]" value="1" class="wf-step-input">
                                    <button type="button" onclick="removeWorkflowRow(this)" class="hidden wf-remove text-rose-600 font-bold text-[10px]">Hapus</button>
                                </div>
                                <input type="text" name="tasks[0][title]" required placeholder="Bagian / Nama Tugas (misal: Buat Naskah & Caption)" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <select name="tasks[0][assigned_to]" required class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                                        @foreach($members as $mem)
                                            <option value="{{ $mem->user_id }}">{{ $mem->user->name }} ({{ implode(', ', $mem->roles ?? []) }})</option>
                                        @endforeach
                                    </select>
                                    <select name="tasks[0][role_type]" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                                        @foreach(['copywriter', 'editor', 'designer', 'social_media', 'publisher', 'dokumentator', 'reviewer'] as $rt)
                                            <option value="{{ $rt }}">{{ ucfirst(str_replace('_', ' ', $rt)) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="date" name="tasks[0][deadline]" value="{{ $content->target_publish_date?->toDateString() }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                                    <select name="tasks[0][priority]" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                                        <option value="normal">Prioritas: Normal</option>
                                        <option value="high">Prioritas: High</option>
                                        <option value="urgent">Prioritas: Urgent</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="flex gap-2">
                            <button type="button" onclick="addWorkflowRow()" class="px-3 py-2 rounded-xl border border-emerald-300 bg-emerald-50 text-emerald-900 font-bold hover:bg-emerald-100">
                                + Tambah Orang / Tahap
                            </button>
                            <button type="submit" class="flex-1 py-2 rounded-xl bg-slate-900 text-white font-bold hover:bg-slate-800">
                                Terapkan &amp; Delegasikan
                            </button>
                        </div>
                    </form>

                    <script>
                        let wfIdx = 1;
                        function addWorkflowRow() {
                            const container = document.getElementById('workflow-rows');
                            const firstRow = container.querySelector('.wf-row');
                            const clone = firstRow.cloneNode(true);
                            clone.querySelectorAll('input, select').forEach(el => {
                                const name = el.getAttribute('name');
                                if (name) el.setAttribute('name', name.replace(/tasks\[\d+\]/, 'tasks[' + wfIdx + ']'));
                                if (el.type === 'text') el.value = '';
                            });
                            clone.querySelector('.wf-remove').classList.remove('hidden');
                            container.appendChild(clone);
                            wfIdx++;
                            renumberWorkflowRows();
                        }
                        function removeWorkflowRow(btn) {
                            const row = btn.closest('.wf-row');
                            if (row) row.remove();
                            renumberWorkflowRows();
                        }
                        function renumberWorkflowRows() {
                            const rows = document.querySelectorAll('#workflow-rows .wf-row');
                            const isSeq = document.querySelector('input[name="flow_mode"]:checked')?.value === 'sequential';
                            rows.forEach((row, i) => {
                                row.querySelector('.wf-step-label').innerText = isSeq ? `Tahap ${i + 1} (Urutan ${i + 1})` : `Tugas #${i + 1} (Paralel)`;
                                row.querySelector('.wf-step-input').value = i + 1;
                            });
                        }
                        function updateFlowModeUI() { renumberWorkflowRows(); }
                    </script>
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

