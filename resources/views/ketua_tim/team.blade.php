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
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-slate-900">{{ $m->user->name }}</div>
                            <div class="text-slate-500">{{ $m->user->email }}</div>
                            <div class="flex flex-wrap gap-1 mt-1">
                                @foreach(($m->roles ?? []) as $r)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-900 text-[10px] font-semibold">{{ $r }}</span>
                                @endforeach
                            </div>
                        </div>
                        @if($m->is_team_admin)
                            <span class="px-2 py-0.5 rounded-full bg-slate-900 text-white text-[10px] font-bold">Admin Tim</span>
                        @endif
                    </div>
                @endforeach
            </div>

            @if($canManageTeam)
                <form action="{{ route('ketua_tim.teams.invite', $organization) }}" method="POST" class="pt-4 border-t border-slate-100 space-y-3 text-xs">
                    @csrf
                    <div class="font-bold text-slate-800">Undang / Tambah Anggota (Internal atau Gmail/Eksternal)</div>
                    <input type="email" name="email" required placeholder="email@gmail.com atau @instituthijauindonesia.or.id" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    <div class="flex flex-wrap gap-2">
                        @foreach(['copywriter', 'editor', 'designer', 'social_media', 'publisher', 'dokumentator', 'reviewer'] as $roleOpt)
                            <label class="inline-flex items-center gap-1"><input type="checkbox" name="roles[]" value="{{ $roleOpt }}"> {{ ucfirst($roleOpt) }}</label>
                        @endforeach
                    </div>
                    <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="is_team_admin" value="1"> Jadikan Admin Tim</label>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-800 text-white font-bold">Undang Anggota</button>
                </form>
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

