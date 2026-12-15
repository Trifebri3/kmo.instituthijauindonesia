@extends('layouts.app')

@section('title', 'Lacak Pengajuan Konten — KMO IHI')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4">
        <h1 class="text-lg font-extrabold text-emerald-950">Lacak Status Pengajuan Konten</h1>
        <form action="{{ route('public.track') }}" method="GET" class="flex gap-2 text-xs">
            <input type="text" name="code" value="{{ $code }}" placeholder="Masukkan Nomor Tiket (contoh: REQ-202612-0001)" required
                class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-800 text-white font-bold">Lacak</button>
        </form>
    </div>

    @if($code !== '' && !$record)
        <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900">
            Nomor tiket <span class="font-mono font-bold">{{ $code }}</span> tidak ditemukan.
        </div>
    @elseif($record)
        <div class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <div class="font-mono font-bold text-emerald-700">{{ $record->request_code }}</div>
                    <h2 class="text-base font-extrabold text-slate-900">{{ $record->title }}</h2>
                </div>
                <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-900 font-bold uppercase">{{ $record->status }}</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-slate-600 bg-slate-50 rounded-2xl p-3.5 border border-slate-100">
                <div><span class="block text-[10px] font-bold text-slate-400 uppercase">Pengaju</span><strong class="text-slate-900">{{ $record->requester_name }}</strong></div>
                <div><span class="block text-[10px] font-bold text-slate-400 uppercase">Unit / Program</span><strong class="text-slate-900">{{ $record->source_unit }}</strong></div>
                <div><span class="block text-[10px] font-bold text-slate-400 uppercase">Format Output</span><strong class="text-slate-900">{{ $record->output_format }}</strong></div>
                <div><span class="block text-[10px] font-bold text-slate-400 uppercase">Target Tayang</span><strong class="text-emerald-800">{{ $record->target_publish_date?->format('d M Y') ?? '-' }}</strong></div>
            </div>

            @php
                $step = match($record->status) {
                    'new' => 1,
                    'reviewing', 'revision', 'revision_needed' => 2,
                    'approved', 'distributed' => 3,
                    'rejected' => 0,
                    default => 1,
                };
                $firstCnt = $record->contents->first();
                if ($firstCnt) {
                    if (in_array($firstCnt->status, ['submitted', 'qc_revision', 'qc_approved'], true)) $step = 4;
                    if (in_array($firstCnt->status, ['published', 'completed', 'evidence_uploaded'], true)) $step = 5;
                }
            @endphp
            @if($record->status !== 'rejected')
                <div class="grid grid-cols-5 gap-1.5 pt-1">
                    @foreach([1 => 'Diajukan', 2 => 'Review Admin', 3 => 'Produksi Tim', 4 => 'QC', 5 => 'Selesai / Tayang'] as $num => $stepName)
                        <div class="text-center">
                            <div class="h-1.5 rounded-full {{ $step >= $num ? 'bg-emerald-600' : 'bg-slate-200' }}"></div>
                            <div class="text-[10px] mt-1 font-semibold {{ $step >= $num ? 'text-emerald-900' : 'text-slate-400' }}">{{ $stepName }}</div>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Detail Pengajuan Awal -->
            <div class="space-y-3 pt-2 border-t border-slate-100">
                <div class="font-bold text-slate-800">Detail Formulir Pengajuan</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="rounded-2xl bg-slate-50/70 border border-slate-100 p-3">
                        <div class="text-[10px] font-bold text-slate-400 uppercase mb-1">Deskripsi Kebutuhan</div>
                        <div class="text-slate-700 whitespace-pre-line">{{ $record->description ?: '-' }}</div>
                    </div>
                    <div class="rounded-2xl bg-slate-50/70 border border-slate-100 p-3">
                        <div class="text-[10px] font-bold text-slate-400 uppercase mb-1">Latar Belakang &amp; Justifikasi</div>
                        <div class="text-slate-700 whitespace-pre-line">{{ $record->justification ?: '-' }}</div>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div class="rounded-xl border border-slate-100 p-2.5"><span class="text-[10px] font-bold text-slate-400 uppercase block">Jenis Kebutuhan</span><span class="font-semibold text-slate-800">{{ $record->content_type }}</span></div>
                    <div class="rounded-xl border border-slate-100 p-2.5"><span class="text-[10px] font-bold text-slate-400 uppercase block">Tujuan Publikasi</span><span class="font-semibold text-slate-800">{{ $record->publication_goal ?: '-' }}</span></div>
                    <div class="rounded-xl border border-slate-100 p-2.5"><span class="text-[10px] font-bold text-slate-400 uppercase block">Target Audiens</span><span class="font-semibold text-slate-800">{{ $record->target_audience ?: '-' }}</span></div>
                </div>
                @if($record->reference_url || $record->attachment_path)
                    <div class="flex flex-wrap gap-2">
                        @if($record->reference_url)
                            <a href="{{ $record->reference_url }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold">Link Bahan / Referensi &#8599;</a>
                        @endif
                        @if($record->attachment_path)
                            <a href="{{ asset('storage/' . $record->attachment_path) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 font-bold">Lampiran Pengajuan &#8599;</a>
                        @endif
                    </div>
                @endif
            </div>

            @if($record->review_notes)
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-amber-950">
                    <strong>Catatan Super Admin:</strong> {{ $record->review_notes }}
                </div>
            @endif

            @if($record->contents->isNotEmpty())
                <div class="space-y-4 pt-3 border-t border-slate-100">
                    <div class="font-bold text-slate-800 text-sm">Progres &amp; Hasil Produksi Tim Pelaksana</div>
                    @foreach($record->contents as $cnt)
                        <div class="p-4 rounded-2xl bg-emerald-50/40 border border-emerald-200 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-sm text-emerald-950">{{ $cnt->content_code }} &middot; {{ $cnt->organization?->name }}</div>
                                    <div class="text-slate-600">PIC Utama: <strong>{{ $cnt->pic?->name ?? 'Belum didelegasikan' }}</strong></div>
                                </div>
                                <span class="px-3 py-1 rounded-full bg-white border border-emerald-200 font-bold uppercase text-[10px] text-emerald-900">{{ $cnt->status }}</span>
                            </div>

                            <!-- Hasil Produksi (Naskah, Caption, Desain, File Final, Publikasi) -->
                            <div class="rounded-2xl bg-white border border-slate-200 p-4 space-y-3">
                                <div class="font-bold text-slate-800">Hasil Produksi &amp; Output Akhir</div>

                                @if($cnt->script_text || $cnt->caption_text)
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        @if($cnt->script_text)
                                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                                                <div class="text-[10px] font-bold text-slate-400 uppercase mb-1">Naskah / Brief Konten</div>
                                                <div class="text-slate-800 whitespace-pre-line">{{ $cnt->script_text }}</div>
                                            </div>
                                        @endif
                                        @if($cnt->caption_text)
                                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                                                <div class="text-[10px] font-bold text-slate-400 uppercase mb-1">Caption</div>
                                                <div class="text-slate-800 whitespace-pre-line">{{ $cnt->caption_text }}</div>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <div class="text-slate-400 italic">Naskah &amp; caption sedang disiapkan oleh tim.</div>
                                @endif

                                <div class="flex flex-wrap gap-2 pt-1">
                                    @if($cnt->design_url)
                                        <a href="{{ $cnt->design_url }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold hover:bg-emerald-100">
                                            Lihat Desain / Drive &#8599;
                                        </a>
                                    @endif
                                    @if($cnt->final_file_url)
                                        <a href="{{ $cnt->final_file_url }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 font-bold hover:bg-sky-100">
                                            Buka Link File Final &#8599;
                                        </a>
                                    @endif
                                    @if($cnt->final_file_path)
                                        <a href="{{ asset('storage/' . $cnt->final_file_path) }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 font-bold hover:bg-sky-100">
                                            Unduh File Final &#8599;
                                        </a>
                                    @endif
                                    @if($cnt->publication_url)
                                        <a href="{{ $cnt->publication_url }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-emerald-800 text-white font-bold hover:bg-emerald-900">
                                            Lihat Link Publikasi Live &#8599;
                                        </a>
                                    @endif
                                </div>

                                @if($cnt->publication_screenshot_path)
                                    <div class="pt-2 space-y-1.5">
                                        <div class="text-[10px] font-bold text-slate-400 uppercase">Bukti Screenshot Publikasi</div>
                                        <a href="{{ asset('storage/' . $cnt->publication_screenshot_path) }}" target="_blank" class="inline-block">
                                            <img src="{{ asset('storage/' . $cnt->publication_screenshot_path) }}" alt="Bukti Publikasi" class="max-w-xs max-h-56 rounded-xl border border-slate-200 shadow-xs object-cover">
                                        </a>
                                    </div>
                                @endif

                                @if($cnt->completion_notes)
                                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-2.5 text-emerald-950">
                                        <strong>Catatan Penyelesaian:</strong> {{ $cnt->completion_notes }}
                                    </div>
                                @endif
                            </div>

                            <!-- Daftar Tugas Tim -->
                            @if($cnt->tasks->isNotEmpty())
                                <div class="rounded-2xl bg-white border border-slate-200 p-4 space-y-2">
                                    <div class="font-bold text-slate-800">Rincian Tugas Tim ({{ $cnt->tasks->count() }})</div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        @foreach($cnt->tasks as $t)
                                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                                <div class="flex items-center justify-between gap-1">
                                                    <span class="font-bold text-emerald-800 uppercase text-[10px]">{{ $t->role_type }}</span>
                                                    <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[9px] font-bold uppercase">{{ $t->status }}</span>
                                                </div>
                                                <div class="font-bold text-slate-900 mt-0.5">{{ $t->title }}</div>
                                                <div class="text-slate-500 text-[11px]">Pelaksana: {{ $t->assignee?->name ?? '-' }} &middot; Deadline: {{ $t->deadline?->format('d M Y') ?? '-' }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <!-- Riwayat Revisi & QC -->
                            @if($cnt->revisions->isNotEmpty())
                                <div class="rounded-2xl bg-white border border-slate-200 p-4 space-y-2">
                                    <div class="font-bold text-slate-800">Riwayat Aktivitas &amp; QC</div>
                                    <div class="space-y-1.5">
                                        @foreach($cnt->revisions as $rev)
                                            <div class="p-2 rounded-xl bg-slate-50 border border-slate-100">
                                                <span class="font-bold uppercase text-emerald-800">{{ $rev->action }}</span> &middot; {{ $rev->user?->name ?? 'Sistem' }}
                                                <span class="text-slate-400">&middot; {{ $rev->created_at?->format('d M Y H:i') }}</span>
                                                @if($rev->comment)
                                                    <div class="text-slate-600 mt-0.5">{{ $rev->comment }}</div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
