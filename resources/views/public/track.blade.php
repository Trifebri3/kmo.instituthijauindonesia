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

            <div class="grid grid-cols-2 gap-3 text-slate-600">
                <div><strong>Pengaju:</strong> {{ $record->requester_name }}</div>
                <div><strong>Unit/Program:</strong> {{ $record->source_unit }}</div>
                <div><strong>Format Output:</strong> {{ $record->output_format }}</div>
                <div><strong>Target Tayang:</strong> {{ $record->target_publish_date?->format('d M Y') ?? '-' }}</div>
            </div>

            @if($record->review_notes)
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                    <strong>Catatan Super Admin:</strong> {{ $record->review_notes }}
                </div>
            @endif

            @if($record->contents->isNotEmpty())
                <div class="space-y-2 pt-2 border-t border-slate-100">
                    <div class="font-bold text-slate-800">Progres Tim Pelaksana</div>
                    @foreach($record->contents as $cnt)
                        <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold">{{ $cnt->content_code }} &middot; {{ $cnt->organization?->name }}</div>
                                <div class="text-slate-600">PIC: {{ $cnt->pic?->name ?? 'Belum didelegasikan' }}</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-white border border-emerald-200 font-bold uppercase text-[10px]">{{ $cnt->status }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
