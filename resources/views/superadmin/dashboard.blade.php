@extends('layouts.app')

@section('title', 'Central Approval & Super Admin â€” KMO IHI')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-emerald-950">Central Approval &amp; Control Dashboard</h1>
            <p class="text-xs text-slate-500">Review pengajuan, distribusi ke tim/program, dan pantau seluruh produksi &amp; bukti publikasi.</p>
        </div>
    </div>

    <!-- Central Metrics -->
    <section data-tour-title="1. Ringkasan Ekosistem KMO" data-tour-desc="Pantau seluruh pengajuan baru, konten yang sedang diproduksi, antrean QC, hingga konten yang sudah selesai dari satu layar." class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3 text-center">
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
    <section data-tour-title="2. Pusat Persetujuan &amp; Distribusi" data-tour-desc="Periksa pengajuan yang masuk, lalu klik Setujui &amp; Distribusikan ke Tim yang tepat (misalnya Tim Media atau Program terkait)." class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-bold">Antrean Pengajuan Konten</h2>
            <form action="{{ route('superadmin.dashboard') }}" method="GET" class="flex gap-2 text-xs">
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
                            <form action="{{ route('superadmin.requests.approve', $req) }}" method="POST" class="space-y-2 bg-emerald-50/60 p-3 rounded-xl border border-emerald-200">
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
                                <form action="{{ route('superadmin.requests.revision', $req) }}" method="POST" class="flex gap-2">
                                    @csrf
                                    <input type="text" name="review_notes" required placeholder="Alasan minta revisi..." class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    <button class="px-3 py-1.5 rounded-lg bg-amber-600 text-white font-semibold">Revisi</button>
                                </form>
                                <form action="{{ route('superadmin.requests.reject', $req) }}" method="POST" class="flex gap-2">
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

    <!-- Manajemen Akses, Role & Undangan Email (Internal / Eksternal) -->
    <section class="rounded-3xl bg-white border border-emerald-200 p-6 space-y-5 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-4">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Super Admin Access Control</span>
                <h2 class="text-base font-extrabold text-slate-900">Undang Email Luar / Atur Role Akses Tim</h2>
                <p class="text-xs text-slate-500 mt-0.5">Undang email eksternal (Gmail/organisasi lain) atau aktifkan akun langsung dengan role spesifik agar bisa login di <code>/login</code>.</p>
            </div>
        </div>

        <form action="{{ route('superadmin.members.invite') }}" method="POST" class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-4 text-xs" id="sa-invite-form">
            @csrf
            <div class="space-y-2">
                <label class="block font-bold text-slate-700">1. Pilih 1 atau Lebih Workspace / Tim (Ketua Tim bisa memegang beberapa tim) *</label>
                <div class="flex flex-wrap gap-2">
                    @foreach($organizations as $org)
                        <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 cursor-pointer hover:border-emerald-400">
                            <input type="checkbox" name="organization_ids[]" value="{{ $org->id }}" class="rounded text-emerald-700">
                            <span class="font-semibold text-slate-800">{{ $org->name }}</span>
                            <span class="text-[10px] text-slate-400 uppercase">({{ $org->type }})</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">2. Email (Internal atau Gmail/Luar) *</label>
                    <input type="email" name="email" required placeholder="nama@gmail.com" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">3. Mode Aktivasi *</label>
                    <select name="mode" id="sa-invite-mode" onchange="toggleDirectFields(this.value)" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                        <option value="invite">Kirim Link Undangan Email (7 Hari)</option>
                        <option value="direct">Buat / Aktifkan Akun Langsung (+ Password)</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 font-bold text-emerald-950 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2 w-full cursor-pointer">
                        <input type="checkbox" name="is_team_admin" value="1" class="rounded text-emerald-700">
                        <span>Delegasikan sebagai Ketua Tim</span>
                    </label>
                </div>
            </div>

            <div id="sa-direct-fields" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3 bg-emerald-50/60 border border-emerald-200 rounded-xl p-3">
                <div>
                    <label class="block font-bold text-emerald-950 mb-1">Nama Lengkap Pengguna *</label>
                    <input type="text" name="name" id="sa-direct-name" placeholder="Nama lengkap untuk login" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-emerald-950 mb-1">Kata Sandi Login Sementara (min. 6 karakter) *</label>
                    <input type="text" name="password" id="sa-direct-pass" placeholder="Contoh: KmoIhi2026!" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                </div>
            </div>

            <div class="space-y-1.5">
                <div class="font-bold text-slate-700">4. Pilih Role di Tim *</div>
                <div class="flex flex-wrap gap-2">
                    @foreach(['copywriter', 'editor', 'designer', 'social_media', 'publisher', 'dokumentator', 'reviewer'] as $r)
                        <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-white border border-slate-200 cursor-pointer hover:border-emerald-400">
                            <input type="checkbox" name="roles[]" value="{{ $r }}" class="rounded text-emerald-700">
                            <span class="font-semibold capitalize">{{ str_replace('_', ' ', $r) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white font-bold cursor-pointer">
                Simpan &amp; Undang / Aktifkan Akses
            </button>
        </form>

        <script>
            function toggleDirectFields(val) {
                const box = document.getElementById('sa-direct-fields');
                const n = document.getElementById('sa-direct-name');
                const p = document.getElementById('sa-direct-pass');
                if (val === 'direct') {
                    box.classList.remove('hidden');
                    n.setAttribute('required', 'required');
                    p.setAttribute('required', 'required');
                } else {
                    box.classList.add('hidden');
                    n.removeAttribute('required');
                    p.removeAttribute('required');
                }
            }
        </script>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 text-xs">
            <div class="space-y-2">
                <h3 class="font-bold text-slate-800">Anggota &amp; Role Aktif ({{ $allMembers->count() }})</h3>
                <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                    @forelse($allMembers as $mem)
                        <div class="p-3 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $mem->user?->name ?? '-' }} <span class="text-emerald-700 font-semibold">&middot; {{ $mem->organization?->name }}</span></div>
                                    <div class="text-slate-500 font-mono text-[11px]">{{ $mem->user?->email }}</div>
                                </div>
                                <form action="{{ route('superadmin.members.remove', $mem) }}" method="POST" onsubmit="return confirm('Hapus anggota ini dari tim?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="px-2 py-1 rounded-lg bg-rose-50 text-rose-700 font-bold text-[10px] hover:bg-rose-100">Hapus</button>
                                </form>
                            </div>
                            <form action="{{ route('superadmin.members.update', $mem) }}" method="POST" class="space-y-1.5">
                                @csrf
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach(['copywriter', 'editor', 'designer', 'social_media', 'publisher', 'dokumentator', 'reviewer'] as $r)
                                        <label class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-white border border-slate-200 text-[10px] cursor-pointer">
                                            <input type="checkbox" name="roles[]" value="{{ $r }}" {{ in_array($r, $mem->roles ?? [], true) ? 'checked' : '' }}>
                                            <span>{{ $r }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="flex items-center justify-between pt-1">
                                    <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-slate-700 cursor-pointer">
                                        <input type="checkbox" name="is_team_admin" value="1" {{ $mem->is_team_admin ? 'checked' : '' }}>
                                        <span>Admin Tim</span>
                                    </label>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-bold text-[10px]">Update Role</button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <div class="text-slate-400 italic">Belum ada anggota tim terdaftar.</div>
                    @endforelse
                </div>
            </div>

            <div class="space-y-2">
                <h3 class="font-bold text-slate-800">Undangan Email Tertunda ({{ $pendingInvitations->count() }})</h3>
                <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                    @forelse($pendingInvitations as $inv)
                        <div class="p-3 rounded-2xl border border-amber-200 bg-amber-50/40 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $inv->email }}</div>
                                    <div class="text-[11px] text-slate-600">{{ $inv->organization?->name }} &middot; Role: <strong>{{ implode(', ', $inv->roles ?? []) }}</strong>{{ $inv->is_team_admin ? ' (Admin Tim)' : '' }}</div>
                                </div>
                                <form action="{{ route('superadmin.invitations.cancel', $inv) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button class="px-2 py-1 rounded-lg bg-rose-50 text-rose-700 font-bold text-[10px]">Batalkan</button>
                                </form>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="text" readonly value="{{ route('invitations.show', $inv->token) }}" onclick="this.select()"
                                    class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1 font-mono text-[10px] text-slate-600">
                            </div>
                        </div>
                    @empty
                        <div class="text-slate-400 italic">Tidak ada undangan email tertunda.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    <!-- Ringkasan Tim & Tambah Struktur Organisasi -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4">
            <h2 class="text-base font-bold">Struktur Organisasi &amp; Tim</h2>
            <form action="{{ route('superadmin.organizations.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                @csrf
                <input type="text" name="name" placeholder="Nama Tim / Program / Divisi *" required class="rounded-xl border border-slate-300 px-3 py-2">
                <select name="type" class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="tim_khusus">Tim Khusus</option>
                    <option value="program">Program</option>
                    <option value="divisi">Divisi</option>
                    <option value="bidang">Bidang</option>
                    <option value="unit">Unit</option>
                </select>
                <select name="ketua_user_id" class="rounded-xl border border-slate-300 px-3 py-2">
                    <option value="">-- Delegasikan Ketua Tim (Opsional) --</option>
                    @foreach($allUsers as $uOpt)
                        <option value="{{ $uOpt->id }}">{{ $uOpt->name }} ({{ $uOpt->email }})</option>
                    @endforeach
                </select>
                <button class="rounded-xl bg-emerald-800 text-white font-bold py-2">+ Tambah Tim</button>
            </form>
            <div class="space-y-2 text-xs">
                @foreach($organizations as $org)
                    <a href="{{ route('ketua_tim.teams.show', $org) }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200 hover:border-emerald-400">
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

