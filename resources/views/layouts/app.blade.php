<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#064e3b">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="KMO IHI">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/png" href="{{ asset('IMG_2724.PNG') }}">
    <title>@yield('title', 'KMO — Centralized Content & Production | Institut Hijau Indonesia')</title>
    <link rel="stylesheet" href="{{ asset('css/kmo.css') }}?v={{ @filemtime(public_path('css/kmo.css')) ?: time() }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; -webkit-tap-highlight-color: transparent; }
    </style>
</head>
<body class="min-h-screen bg-[#f4f7f5] text-slate-900 pb-24 sm:pb-8">
    <!-- Top App Header -->
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-emerald-900/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-14 sm:h-16 flex items-center justify-between gap-2">
            <a href="{{ auth()->check() ? route('dashboard') : route('public.request.create') }}" class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('IMG_2724.PNG') }}" alt="KMO IHI" class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl object-contain bg-white border border-slate-200 p-0.5 shrink-0 shadow-2xs">
                <div class="min-w-0">
                    <div class="font-extrabold text-sm text-emerald-950 truncate">KMO IHI</div>
                    <div class="hidden sm:block text-[11px] text-slate-500">One Gate &middot; Multiple Teams &middot; Accountable Results</div>
                </div>
            </a>

            <nav class="flex items-center gap-1.5 sm:gap-2 text-xs shrink-0">
                <button type="button" onclick="openKmoGuideModal()" title="Buka Panduan Lengkap & Tutorial" class="px-2.5 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-bold hover:bg-amber-100 transition inline-flex items-center gap-1">
                    <span>?</span>
                    <span class="hidden sm:inline">Panduan</span>
                </button>

                <button type="button" id="pwa-install-btn" title="Pasang aplikasi KMO di HP/Laptop agar seperti aplikasi native" class="hidden px-2.5 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold">
                    + Install App
                </button>

                <a href="{{ route('public.request.create') }}" title="Ajukan permintaan pembuatan konten, desain, atau publikasi ke tim IHI" class="hidden sm:inline-flex px-3 py-1.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 font-semibold hover:bg-emerald-100">
                    + Ajukan Konten
                </a>
                <a href="{{ route('public.track') }}" title="Cek status pengajuan tiket REQ- secara real-time tanpa login" class="hidden sm:inline-flex px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-50">
                    Lacak Tiket
                </a>
                @auth
                    @if(auth()->user()->isUserRole())
                        <a href="{{ route('user.dashboard') }}" title="Lihat tugas Anda, brief konten, dan status revisi" class="hidden sm:inline-flex px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-50">
                            Dashboard User
                        </a>
                    @elseif(auth()->user()->isKetuaTim())
                        <a href="{{ route('ketua_tim.dashboard') }}" title="Kelola anggota tim, delegasikan tugas, dan ACC / Revisi hasil kerja" class="hidden sm:inline-flex px-3 py-1.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-900 font-semibold hover:bg-emerald-100">
                            Dashboard Ketua Tim
                        </a>
                    @elseif(auth()->user()->isSuperAdmin())
                        <a href="{{ route('superadmin.dashboard') }}" title="Pusat persetujuan (Central Approval), distribusi tim, dan kelola organisasi" class="hidden sm:inline-flex px-3 py-1.5 rounded-xl bg-emerald-900 text-white font-semibold hover:bg-emerald-800">
                            Super Admin
                        </a>
                    @endif

                    <!-- Notification Bell -->
                    <button type="button" onclick="openNotifDrawer()" class="relative p-2 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50" title="Notifikasi">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" /></svg>
                        <span id="notif-badge-header" class="hidden absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center">0</span>
                    </button>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-2.5 sm:px-3 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-red-50 hover:text-red-700 font-semibold">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('sso.in') }}" class="px-3 py-1.5 rounded-xl bg-emerald-800 text-white font-semibold hover:bg-emerald-900">
                        Masuk Tim (SSO)
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-7 space-y-5 sm:space-y-6">
        @if(session('success'))
            <div id="kmo-feedback-banner" class="kmo-anim-success rounded-2xl bg-emerald-50 border-2 border-emerald-300 px-4 py-3.5 text-xs font-semibold text-emerald-950 flex items-center justify-between gap-3 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0 kmo-pulse-badge">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    </span>
                    <div>
                        <div class="font-extrabold text-emerald-900 text-[11px] uppercase tracking-wide">Berhasil!</div>
                        <div class="mt-0.5">{{ session('success') }}</div>
                    </div>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="px-2 py-1 rounded-lg text-emerald-700 hover:bg-emerald-100 font-bold">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div id="kmo-feedback-banner" class="kmo-anim-error rounded-2xl bg-red-50 border-2 border-red-300 px-4 py-3.5 text-xs font-semibold text-red-900 flex items-center justify-between gap-3 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-full bg-red-600 text-white flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </span>
                    <div>
                        <div class="font-extrabold text-red-800 text-[11px] uppercase tracking-wide">Gagal / Perlu Perhatian</div>
                        <div class="mt-0.5">{{ session('error') }}</div>
                    </div>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="px-2 py-1 rounded-lg text-red-700 hover:bg-red-100 font-bold">&times;</button>
            </div>
        @endif
        @if($errors->any())
            <div id="kmo-feedback-banner" class="kmo-anim-error rounded-2xl bg-red-50 border-2 border-red-300 px-4 py-3.5 text-xs font-semibold text-red-900 flex items-center justify-between gap-3 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-full bg-red-600 text-white flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                    </span>
                    <div>
                        <div class="font-extrabold text-red-800 text-[11px] uppercase tracking-wide">Input Belum Lengkap / Tidak Valid</div>
                        <div class="mt-0.5">{{ $errors->first() }}</div>
                    </div>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="px-2 py-1 rounded-lg text-red-700 hover:bg-red-100 font-bold">&times;</button>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Native Mobile Bottom Navigation Bar (HP Only) -->
    <nav class="sm:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200 px-2 py-1.5 flex items-center justify-around text-[10px] font-semibold">
        @auth
            <a href="{{ route('dashboard') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 rounded-xl {{ request()->routeIs('dashboard', 'teams.*', 'contents.*') ? 'text-emerald-800 font-bold' : 'text-slate-500' }}">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" /></svg>
                <span>Workspace</span>
            </a>
        @endauth
        <a href="{{ route('public.request.create') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 rounded-xl {{ request()->routeIs('public.request.*') ? 'text-emerald-800 font-bold' : 'text-slate-500' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
            <span>Ajukan</span>
        </a>
        <a href="{{ route('public.track') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 rounded-xl {{ request()->routeIs('public.track') ? 'text-emerald-800 font-bold' : 'text-slate-500' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
            <span>Lacak</span>
        </a>
        <button type="button" onclick="openKmoGuideModal()" class="flex flex-col items-center gap-0.5 px-2 py-1 rounded-xl text-amber-700 font-bold">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" /></svg>
            <span>Panduan</span>
        </button>
        @auth
            @if(auth()->user()->isSuperAdmin())
                <a href="{{ route('admin.index') }}" class="flex flex-col items-center gap-0.5 px-2 py-1 rounded-xl {{ request()->routeIs('admin.*') ? 'text-emerald-800 font-bold' : 'text-slate-500' }}">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" /></svg>
                    <span>Admin</span>
                </a>
            @endif
            <button type="button" onclick="openNotifDrawer()" class="relative flex flex-col items-center gap-0.5 px-2 py-1 rounded-xl text-slate-500">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" /></svg>
                <span>Notif</span>
                <span id="notif-badge-nav" class="hidden absolute top-0.5 right-1 min-w-[16px] h-[16px] px-1 rounded-full bg-red-600 text-white text-[9px] font-bold flex items-center justify-center">0</span>
            </button>
        @endauth
    </nav>

    <!-- Slide-Over Notification Drawer -->
    @auth
    <div id="notif-drawer" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex justify-end">
        <div class="w-full max-w-sm bg-white h-full shadow-2xl flex flex-col">
            <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="font-extrabold text-sm text-emerald-950">Notifikasi Real-Time</h3>
                    <p class="text-[11px] text-slate-500">Update tugas, approval, &amp; QC</p>
                </div>
                <button type="button" onclick="closeNotifDrawer()" class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 font-bold">&times;</button>
            </div>
            <div class="px-4 py-2.5 bg-emerald-50 border-b border-emerald-200/70 flex items-center justify-between gap-2 text-xs">
                <button type="button" onclick="enableBrowserNotifications()" class="font-bold text-emerald-800 hover:underline">
                    Aktifkan Notif HP / Browser
                </button>
                <button type="button" onclick="markAllNotifRead()" class="text-[11px] text-slate-600 hover:underline">
                    Tandai semua dibaca
                </button>
            </div>
            <div id="notif-list" class="flex-1 overflow-y-auto p-3 space-y-2 text-xs">
                <div class="text-center text-slate-400 py-8">Memuat notifikasi...</div>
            </div>
        </div>
    </div>

    <!-- Real-Time In-App Toast -->
    <div id="kmo-toast" class="hidden fixed top-16 right-4 left-4 sm:left-auto sm:w-80 z-50 rounded-2xl bg-emerald-950 text-white p-4 shadow-2xl border border-emerald-700">
        <div class="text-[10px] uppercase tracking-wider text-emerald-300 font-bold">Notifikasi Baru</div>
        <div id="kmo-toast-title" class="font-bold text-xs mt-0.5"></div>
        <div id="kmo-toast-body" class="text-[11px] text-emerald-100 mt-1"></div>
    </div>
    @endauth

<script>
// Register PWA Service Worker
let swRegistration = null;
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').then(reg => {
        swRegistration = reg;
    }).catch(() => {});
}

// PWA Install Prompt
let deferredPrompt = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    const btn = document.getElementById('pwa-install-btn');
    if (btn) {
        btn.classList.remove('hidden');
        btn.onclick = async () => {
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            btn.classList.add('hidden');
            deferredPrompt = null;
        };
    }
});

@auth
let lastSeenNotifId = 0;

function openNotifDrawer() {
    document.getElementById('notif-drawer').classList.remove('hidden');
    fetchNotifications(false);
}
function closeNotifDrawer() {
    document.getElementById('notif-drawer').classList.add('hidden');
}

async function enableBrowserNotifications() {
    if (!('Notification' in window)) {
        alert('Browser ini belum mendukung notifikasi push.');
        return;
    }
    const perm = await Notification.requestPermission();
    if (perm === 'granted') {
        alert('Notifikasi HP / Browser aktif!');
    }
}

async function markAllNotifRead() {
    await fetch(@json(route('notifications.read-all')), {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': @json(csrf_token()) }
    });
    fetchNotifications(false);
}

async function openNotifUrl(id, url) {
    await fetch(`/api/notifications/${id}/read`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': @json(csrf_token()) }
    });
    window.location.href = url;
}

function showNativeAndToast(item) {
    const toast = document.getElementById('kmo-toast');
    if (toast) {
        document.getElementById('kmo-toast-title').textContent = item.title;
        document.getElementById('kmo-toast-body').textContent = item.body;
        toast.classList.remove('hidden');
        setTimeout(() => toast.classList.add('hidden'), 6000);
    }
    if ('Notification' in window && Notification.permission === 'granted') {
        if (swRegistration && swRegistration.showNotification) {
            swRegistration.showNotification(item.title, {
                body: item.body,
                icon: '/IMG_2724.PNG',
                data: { url: item.url }
            });
        } else {
            new Notification(item.title, { body: item.body, icon: '/IMG_2724.PNG' });
        }
    }
}

async function fetchNotifications(notifyNew = true) {
    try {
        const res = await fetch(@json(route('notifications.unread')));
        if (!res.ok) return;
        const data = await res.json();

        ['notif-badge-header', 'notif-badge-nav'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            if (data.unread_count > 0) {
                el.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
            }
        });

        const listEl = document.getElementById('notif-list');
        if (listEl) {
            if (!data.items.length) {
                listEl.innerHTML = '<div class="text-center text-slate-400 py-8">Belum ada notifikasi.</div>';
            } else {
                listEl.innerHTML = data.items.map(n => `
                    <button type="button" onclick="openNotifUrl(${n.id}, '${n.url}')"
                        class="w-full text-left p-3 rounded-2xl border ${n.is_read ? 'bg-white border-slate-100' : 'bg-emerald-50/70 border-emerald-200'} hover:border-emerald-400 transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900">${n.title}</span>
                            <span class="text-[10px] text-slate-400 shrink-0">${n.time_ago || ''}</span>
                        </div>
                        <p class="text-slate-600 mt-1">${n.body}</p>
                    </button>
                `).join('');
            }
        }

        if (data.items.length > 0) {
            const newest = data.items[0];
            if (lastSeenNotifId > 0 && newest.id > lastSeenNotifId && !newest.is_read && notifyNew) {
                showNativeAndToast(newest);
            }
            lastSeenNotifId = Math.max(lastSeenNotifId, newest.id);
        }
    } catch (e) {}
}

document.addEventListener('DOMContentLoaded', () => {
    fetchNotifications(false);
    setInterval(() => fetchNotifications(true), 8000);
});
@endauth

// --- Auto Button Loading Animation + Feedback Vibration ---
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('kmo-feedback-banner')) {
        try { navigator.vibrate?.(35); } catch (e) {}
    }

    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]:not([data-no-loading])');
            if (btn && !btn.disabled) {
                btn.dataset.origHtml = btn.innerHTML;
                btn.classList.add('opacity-80', 'cursor-wait');
                btn.innerHTML = '<span class="inline-flex items-center gap-1.5"><svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg> Memproses...</span>';
            }
        });
    });

    // Auto-start guided tutorial once per page path
    const tourKey = 'kmo_tour_seen_' + window.location.pathname;
    if (!localStorage.getItem(tourKey) && document.querySelectorAll('[data-tour-title]').length > 0) {
        setTimeout(() => {
            kmoStartTour(true);
            localStorage.setItem(tourKey, '1');
        }, 650);
    }
});

// --- Panduan Modal Controls ---
function openKmoGuideModal() {
    document.getElementById('kmo-guide-modal')?.classList.remove('hidden');
}
function closeKmoGuideModal() {
    document.getElementById('kmo-guide-modal')?.classList.add('hidden');
}

// --- Auto-Guided Interactive Tutorial ---
let kmoTourSteps = [];
let kmoTourIdx = 0;

function kmoStartTour(isAuto = false) {
    closeKmoGuideModal();
    kmoTourSteps = Array.from(document.querySelectorAll('[data-tour-title]'));
    if (!kmoTourSteps.length) {
        if (!isAuto) openKmoGuideModal();
        return;
    }
    kmoTourIdx = 0;
    document.getElementById('kmo-tour-box')?.classList.remove('hidden');
    kmoRenderTourStep();
}

function kmoRenderTourStep() {
    document.querySelectorAll('.kmo-tour-active').forEach(el => el.classList.remove('kmo-tour-active'));
    const target = kmoTourSteps[kmoTourIdx];
    if (!target) return kmoEndTour();

    target.classList.add('kmo-tour-active');
    target.scrollIntoView({ behavior: 'smooth', block: 'center' });

    document.getElementById('kmo-tour-counter').textContent = `Tutorial Langkah ${kmoTourIdx + 1} dari ${kmoTourSteps.length}`;
    document.getElementById('kmo-tour-title').textContent = target.dataset.tourTitle || '';
    document.getElementById('kmo-tour-desc').textContent = target.dataset.tourDesc || '';

    const prevBtn = document.getElementById('kmo-tour-prev');
    const nextBtn = document.getElementById('kmo-tour-next');
    if (prevBtn) prevBtn.classList.toggle('hidden', kmoTourIdx === 0);
    if (nextBtn) nextBtn.textContent = kmoTourIdx === kmoTourSteps.length - 1 ? 'Selesai ✓' : 'Lanjut →';
}

function kmoNextTourStep() {
    if (kmoTourIdx >= kmoTourSteps.length - 1) return kmoEndTour();
    kmoTourIdx++;
    kmoRenderTourStep();
}

function kmoPrevTourStep() {
    if (kmoTourIdx <= 0) return;
    kmoTourIdx--;
    kmoRenderTourStep();
}

function kmoEndTour() {
    document.querySelectorAll('.kmo-tour-active').forEach(el => el.classList.remove('kmo-tour-active'));
    document.getElementById('kmo-tour-box')?.classList.add('hidden');
}
</script>

<!-- Modal Pusat Panduan & Penjelasan Menu (Untuk Orang Awam) -->
<div id="kmo-guide-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="kmo-anim-success bg-white rounded-3xl max-w-2xl w-full max-h-[88vh] flex flex-col shadow-2xl border border-slate-200 overflow-hidden">
        <div class="p-5 bg-gradient-to-r from-emerald-950 to-emerald-800 text-white flex items-center justify-between gap-3">
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-200">Panduan Mudah KMO IHI</div>
                <h3 class="text-base font-extrabold">Cara Kerja &amp; Penjelasan Setiap Menu</h3>
            </div>
            <button type="button" onclick="closeKmoGuideModal()" class="w-8 h-8 rounded-xl bg-white/15 hover:bg-white/25 font-bold">&times;</button>
        </div>

        <div class="p-5 overflow-y-auto space-y-4 text-xs text-slate-700">
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="font-extrabold text-emerald-950">Bingung mulai dari mana?</div>
                    <div class="text-[11px] text-emerald-800">Klik tombol di samping untuk menjalankan tutorial otomatis yang menyorot bagian penting di halaman ini.</div>
                </div>
                <button type="button" onclick="kmoStartTour(false)" class="px-4 py-2 rounded-xl bg-emerald-800 text-white font-bold hover:bg-emerald-900 shrink-0">
                    &#9654; Tutorial Otomatis
                </button>
            </div>

            <div class="space-y-2">
                <h4 class="font-extrabold text-slate-900 text-sm">Alur Kerja KMO (4 Langkah Sederhana)</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="font-bold text-emerald-900">1. Ajukan Konten (1 Pintu)</div>
                        <p class="mt-0.5 text-slate-600">Siapa pun isi formulir <strong>+ Ajukan Konten</strong> &rarr; langsung mendapat kode tiket <strong>REQ-</strong> untuk melacak progres.</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="font-bold text-emerald-900">2. Review &amp; Distribusi (Super Admin)</div>
                        <p class="mt-0.5 text-slate-600">Super Admin menyetujui pengajuan dan mengirimkannya ke tim pelaksana (Tim Media / Program / Divisi).</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="font-bold text-emerald-900">3. Bagi Tugas &amp; ACC (Ketua Tim)</div>
                        <p class="mt-0.5 text-slate-600">Ketua Tim membagi tugas ke anggota (bisa bareng atau berurutan), lalu melakukan <strong>ACC</strong> atau <strong>Minta Revisi + Catatan</strong>.</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="font-bold text-emerald-900">4. Kerjakan Sesuai Peran (User)</div>
                        <p class="mt-0.5 text-slate-600">Anggota tim cukup membaca <strong>Brief</strong> dan mengisi <strong>Form khusus perannya saja</strong> (Copywriter, Designer, atau Publisher).</p>
                    </div>
                </div>
            </div>

            <div class="space-y-2">
                <h4 class="font-extrabold text-slate-900 text-sm">Arti Setiap Menu di Atas</h4>
                <ul class="space-y-1.5 text-[11px] bg-slate-50 rounded-2xl p-3.5 border border-slate-200">
                    <li><strong>+ Ajukan Konten:</strong> Formulir untuk meminta pembuatan desain, naskah, video, atau publikasi.</li>
                    <li><strong>Lacak Tiket:</strong> Cek sudah sampai mana tiket <code>REQ-</code> Anda tanpa perlu login.</li>
                    <li><strong>Dashboard User / Ketua Tim / Super Admin:</strong> Halaman kerja utama sesuai jabatan Anda.</li>
                    <li><strong>Lonceng Notifikasi:</strong> Pemberitahuan real-time jika ada tugas baru, revisi, atau ACC.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Auto-Guided Interactive Tutorial Floating Card -->
<div id="kmo-tour-box" class="hidden fixed bottom-20 sm:bottom-6 right-4 left-4 sm:left-auto sm:w-96 z-50 kmo-anim-success rounded-3xl bg-emerald-950 text-white p-5 shadow-2xl border-2 border-emerald-400">
    <div class="flex items-center justify-between gap-2">
        <span id="kmo-tour-counter" class="text-[10px] font-bold uppercase tracking-wider text-emerald-300">Tutorial</span>
        <button type="button" onclick="kmoEndTour()" class="text-xs text-emerald-200 hover:text-white font-bold">Tutup &times;</button>
    </div>
    <h4 id="kmo-tour-title" class="font-extrabold text-sm mt-1"></h4>
    <p id="kmo-tour-desc" class="text-xs text-emerald-100 mt-1.5 leading-relaxed"></p>
    <div class="mt-4 flex items-center justify-between gap-2">
        <button type="button" id="kmo-tour-prev" onclick="kmoPrevTourStep()" class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold">&larr; Sebelumnya</button>
        <button type="button" id="kmo-tour-next" onclick="kmoNextTourStep()" class="px-4 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-emerald-950 text-xs font-extrabold ml-auto">Lanjut &rarr;</button>
    </div>
</div>
</body>
</html>
