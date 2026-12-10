@extends('layouts.app')

@section('title', 'Undangan Workspace — KMO IHI')

@section('content')
<div class="max-w-md mx-auto rounded-3xl bg-white border border-slate-200 p-7 space-y-5 text-xs">
    <div>
        <div class="text-emerald-700 font-bold uppercase">Undangan Workspace Tim</div>
        <h1 class="text-lg font-extrabold text-slate-900 mt-0.5">{{ $invitation->organization->name }}</h1>
        <p class="text-slate-500 mt-1">Email terundang: <span class="font-mono font-semibold">{{ $invitation->email }}</span></p>
    </div>

    <form action="{{ route('invitations.accept', $invitation->token) }}" method="POST" class="space-y-3">
        @csrf
        <div>
            <label class="block font-bold mb-1">Nama Lengkap *</label>
            <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block font-bold mb-1">Nomor WhatsApp</label>
            <input type="text" name="whatsapp" class="w-full rounded-xl border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block font-bold mb-1">Buat Kata Sandi *</label>
            <input type="password" name="password" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
        </div>
        <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-800 text-white font-bold">Gabung Workspace</button>
    </form>
</div>
@endsection
