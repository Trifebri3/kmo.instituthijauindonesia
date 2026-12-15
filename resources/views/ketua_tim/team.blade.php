@extends('layouts.app')

@section('title', $organization->name . ' â€” Team Workspace')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="text-xs font-bold uppercase text-emerald-700">{{ $organization->type }} Workspace</div>
            <h1 class="text-xl font-extrabold text-slate-900">{{ $organization->name }}</h1>
        </div>
        <a href="{{ route('ketua_tim.dashboard') }}" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold">&larr; Kembali</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-5 rounded-3xl bg-white border border-slate-200 p-5 space-y-4">
            <h2 class="text-sm font-bold">Anggota Tim ({{ $members->count() }})</h2>
            <div class="space-y-2 text-xs">
                @foreach($members as $m)
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-bold text-slate-900">{{ $m->user->name }}</div>
                                <div class="text-slate-500 font-mono text-[11px]">{{ $m->user->email }}</div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                @if($m->is_team_admin)
                                    <span class="px-2 py-0.5 rounded-full bg-slate-900 text-white text-[10px] font-bold">Ketua Tim</span>
                                @endif
                                @if($canManageTeam && $m->user_id !== $user->id)
                                    <form action="{{ route('ketua_tim.teams.members.remove', [$organization, $m]) }}" method="POST" onsubmit="return confirm('Keluarkan anggota ini dari tim?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 font-bold text-[10px]">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if($canManageTeam)
                            <form action="{{ route('ketua_tim.teams.members.update', [$organization, $m]) }}" method="POST" class="space-y-1.5 pt-1 border-t border-slate-200/70">
                                @csrf
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach(['copywriter', 'editor', 'designer', 'social_media', 'publisher', 'dokumentator', 'reviewer'] as $r)
                                        <label class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-white border border-slate-200 text-[10px] cursor-pointer">
                                            <input type="checkbox" name="roles[]" value="{{ $r }}" {{ in_array($r, $m->roles ?? [], true) ? 'checked' : '' }}>
                                            <span>{{ $r }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="flex items-center justify-between pt-0.5">
                                    <label class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-700 cursor-pointer">
                                        <input type="checkbox" name="is_team_admin" value="1" {{ $m->is_team_admin ? 'checked' : '' }}>
                                        <span>Ketua Tim</span>
                                    </label>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-bold text-[10px]">Simpan Role</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>

            @if($canManageTeam)
                <form action="{{ route('ketua_tim.teams.invite', $organization) }}" method="POST" class="pt-4 border-t border-slate-100 space-y-3 text-xs">
                    @csrf
                    <div class="font-bold text-emerald-950">Undang / Tambah Anggota (Internal atau Email Luar / Gmail)</div>
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Email Anggota *</label>
                        <input type="email" name="email" required placeholder="email@gmail.com atau @instituthijauindonesia.or.id" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Mode Aktivasi</label>
                        <select name="mode" onchange="toggleTeamDirect(this.value)" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                            <option value="invite">Kirim Link Undangan Email (7 Hari)</option>
                            <option value="direct">Buat / Aktifkan Akun Langsung (+ Password)</option>
                        </select>
                    </div>
                    <div id="team-direct-fields" class="hidden space-y-2 bg-emerald-50/60 border border-emerald-200 rounded-xl p-3">
                        <input type="text" name="name" id="team-direct-name" placeholder="Nama Lengkap Anggota *" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                        <input type="text" name="password" id="team-direct-pass" placeholder="Kata Sandi Login Sementara (min. 6 karakter) *" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach(['copywriter', 'editor', 'designer', 'social_media', 'publisher', 'dokumentator', 'reviewer'] as $roleOpt)
                            <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-50 border border-slate-200"><input type="checkbox" name="roles[]" value="{{ $roleOpt }}"> {{ ucfirst(str_replace('_', ' ', $roleOpt)) }}</label>
                        @endforeach
                    </div>
                    <label class="inline-flex items-center gap-1.5 font-semibold"><input type="checkbox" name="is_team_admin" value="1"> Jadikan Ketua Tim</label>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-800 text-white font-bold hover:bg-emerald-900">Undang / Aktifkan Anggota</button>
                </form>

                <script>
                    function toggleTeamDirect(val) {
                        const box = document.getElementById('team-direct-fields');
                        const n = document.getElementById('team-direct-name');
                        const p = document.getElementById('team-direct-pass');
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
            @endif
        </section>

        <section class="lg:col-span-7 rounded-3xl bg-white border border-slate-200 p-5 space-y-4">
            <h2 class="text-sm font-bold">Konten dalam Workspace ({{ $contents->count() }})</h2>
            <div class="space-y-3 text-xs">
                @forelse($contents as $cnt)
                    <a href="{{ route('ketua_tim.contents.show', $cnt) }}" class="block p-4 rounded-2xl border border-slate-200 hover:border-emerald-400">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-emerald-700">{{ $cnt->content_code }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 font-bold uppercase text-[10px]">{{ $cnt->status }}</span>
                        </div>
                        <div class="font-bold text-sm text-slate-900 mt-1">{{ $cnt->title }}</div>
                        <div class="text-slate-500 mt-1">PIC: {{ $cnt->pic?->name ?? 'Belum didelegasikan' }} &middot; {{ $cnt->tasks->count() }} tugas</div>
                    </a>
                @empty
                    <p class="text-slate-400">Belum ada konten di workspace tim ini.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection

