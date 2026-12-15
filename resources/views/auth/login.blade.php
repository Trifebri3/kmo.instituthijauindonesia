@extends('layouts.app')

@section('title', 'Masuk ke KMO IHI')

@section('content')
<div class="max-w-md mx-auto py-4 sm:py-8">
    <div class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
        <div class="text-center space-y-1">
            <img src="{{ asset('IMG_2724.PNG') }}" alt="KMO IHI" class="w-14 h-14 mx-auto rounded-2xl border border-slate-200 p-1 object-contain">
            <h1 class="text-xl font-extrabold text-emerald-950 pt-2">Masuk ke KMO IHI</h1>
            <p class="text-xs text-slate-500">One Gate &middot; Multiple Teams &middot; Accountable Results</p>
        </div>

        <div class="space-y-3">
            <a href="{{ route('sso.in') }}"
               class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 rounded-2xl bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-extrabold transition shadow-xs">
                <span>Masuk via IN Portal (Akun @instituthijauindonesia.or.id)</span>
                <span>&rarr;</span>
            </a>
            <p class="text-[11px] text-center text-slate-400">Untuk civitas dan tim internal dengan akun Google Workspace IHI.</p>
        </div>

        <div class="relative flex items-center py-1">
            <div class="flex-grow border-t border-slate-200"></div>
            <span class="shrink mx-3 text-[11px] font-bold text-slate-400 uppercase">Atau Login Email Undangan / Eksternal</span>
            <div class="flex-grow border-t border-slate-200"></div>
        </div>

        <form action="{{ route('login.local') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Alamat Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@gmail.com"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                @error('email')
                    <p class="text-rose-600 text-[11px] font-semibold mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" required placeholder="••••••••"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
            </div>
            <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold transition cursor-pointer">
                Masuk dengan Email &amp; Kata Sandi
            </button>
        </form>

        <div class="text-center pt-2 border-t border-slate-100 text-[11px] text-slate-500">
            Ingin mengajukan kebutuhan konten tanpa login?
            <a href="{{ route('public.request.create') }}" class="text-emerald-700 font-bold hover:underline">Ajukan Konten di Sini</a>
        </div>
    </div>
</div>
@endsection
