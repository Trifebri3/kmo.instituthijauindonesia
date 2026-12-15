@extends('layouts.app')

@section('title', 'Ajukan Kebutuhan Konten — KMO Institut Hijau Indonesia')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="rounded-3xl bg-gradient-to-r from-emerald-900 to-teal-800 text-white p-6 sm:p-8 shadow-md">
        <div class="text-xs font-semibold uppercase tracking-wider text-emerald-200">Public Content Request</div>
        <h1 class="text-xl sm:text-2xl font-extrabold mt-1">Ajukan Kebutuhan Konten &amp; Publikasi IHI</h1>
        <p class="text-xs sm:text-sm text-emerald-100 mt-1.5">Satu pintu pengajuan untuk seluruh program, divisi, bidang, unit, maupun mitra. Anda akan mendapatkan Nomor Tiket untuk memantau progresnya.</p>
    </div>

    <form action="{{ route('public.request.store') }}" method="POST" enctype="multipart/form-data" class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
        @csrf

        <div class="space-y-4" data-tour-title="1. Isi Identitas Pengaju" data-tour-desc="Masukkan nama, email aktif, nomor WhatsApp, dan asal program/divisi Anda agar tim kami mudah menghubungi Anda.">
            <h2 class="text-sm font-extrabold text-emerald-950 border-b border-slate-100 pb-2">1. Identitas Pengaju</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Pengaju *</label>
                    <input type="text" name="requester_name" value="{{ old('requester_name', $user?->name) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Email Aktif *</label>
                    <input type="email" name="requester_email" value="{{ old('requester_email', $user?->email) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nomor WhatsApp *</label>
                    <input type="text" name="requester_whatsapp" value="{{ old('requester_whatsapp', $user?->whatsapp) }}" required placeholder="08..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Asal Program / Divisi / Unit *</label>
                    <input type="text" name="source_unit" value="{{ old('source_unit') }}" required placeholder="Contoh: Program Civic Education" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <h2 class="text-sm font-extrabold text-emerald-950 border-b border-slate-100 pb-2">2. Detail Kebutuhan &amp; Justifikasi</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Judul / Nama Kegiatan *</label>
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: Publikasi Pembukaan Pendaftaran Green Leadership" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis Kebutuhan Konten *</label>
                    <select name="content_type" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                        @foreach(['Publikasi Kegiatan', 'Kampanye / Advokasi', 'Dokumentasi', 'Desain Internal', 'Berita / Artikel', 'Siaran Pers'] as $ct)
                            <option value="{{ $ct }}" @selected(old('content_type') === $ct)>{{ $ct }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kategori Output *</label>
                    <select name="output_type" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                        <option value="publication_required" @selected(old('output_type') === 'publication_required')>Wajib Publikasi (Bukti Tayang)</option>
                        <option value="production_only" @selected(old('output_type') === 'production_only')>Production Only (Serah Terima File)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Format Output *</label>
                    <select name="output_format" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                        @foreach(['Instagram Feed', 'Instagram Carousel', 'Instagram Story', 'Instagram Reels', 'TikTok', 'YouTube', 'Website Article', 'Press Release', 'Newsletter', 'Poster / Infografis', 'Materi Presentasi', 'Dokumentasi'] as $fmt)
                            <option value="{{ $fmt }}" @selected(old('output_format') === $fmt)>{{ $fmt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tingkat Urgensi *</label>
                    <select name="urgency" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                        <option value="normal">Normal</option>
                        <option value="low">Rendah</option>
                        <option value="high">Tinggi</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Target Tanggal Tayang</label>
                    <input type="date" name="target_publish_date" value="{{ old('target_publish_date') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Target Audiens</label>
                    <input type="text" name="target_audience" value="{{ old('target_audience') }}" placeholder="Mahasiswa, Masyarakat Umum, Mitra..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Platform Tujuan</label>
                    <div class="flex flex-wrap gap-3 pt-1">
                        @foreach(['Instagram', 'TikTok', 'YouTube', 'Website', 'LinkedIn', 'Internal'] as $pl)
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="platforms[]" value="{{ $pl }}"> {{ $pl }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Deskripsi Kebutuhan *</label>
                    <textarea name="description" rows="3" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">{{ old('description') }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Latar Belakang &amp; Justifikasi Pengajuan *</label>
                    <textarea name="justification" rows="2" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">{{ old('justification') }}</textarea>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tujuan Publikasi</label>
                    <input type="text" name="publication_goal" value="{{ old('publication_goal') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Link Bahan / Dokumen Pendukung</label>
                    <input type="url" name="reference_url" value="{{ old('reference_url') }}" placeholder="https://drive.google.com/..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Lampiran Tambahan (Opsional, maks 5MB)</label>
                    <input type="file" name="attachment" class="w-full text-xs text-slate-600">
                </div>
            </div>
        </div>

        <button type="submit" class="w-full py-3.5 rounded-2xl bg-emerald-800 hover:bg-emerald-900 text-white font-extrabold text-sm shadow-sm transition">
            Kirim Pengajuan Konten
        </button>
    </form>
</div>
@endsection
