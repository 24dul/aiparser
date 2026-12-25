<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — RWWD CONTROL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { accent-color: #059669; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .grid-pattern {
            background-image:
                linear-gradient(to right, rgba(148, 163, 184, 0.08) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(148, 163, 184, 0.08) 1px, transparent 1px);
            background-size: 36px 36px;
        }
    </style>
</head>
<body class="min-h-screen bg-slate-950 flex items-center justify-center p-4 sm:p-6 relative overflow-hidden">
    <!-- Subtle ambient glows -->
    <div class="pointer-events-none fixed -top-32 -left-32 w-96 h-96 rounded-full bg-emerald-500/20 blur-3xl"></div>
    <div class="pointer-events-none fixed -bottom-32 -right-32 w-96 h-96 rounded-full bg-teal-500/15 blur-3xl"></div>

    <div class="relative w-full max-w-4xl bg-white rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-12 ring-1 ring-white/10">
        <!-- Left Showcase Panel -->
        <div class="lg:col-span-6 bg-gradient-to-br from-slate-900 via-slate-950 to-emerald-950 p-8 sm:p-10 text-white flex flex-col justify-between relative overflow-hidden">
            <div class="absolute inset-0 grid-pattern opacity-60 pointer-events-none"></div>
            <div class="absolute -bottom-16 -right-16 w-64 h-64 rounded-full bg-emerald-500/15 blur-2xl pointer-events-none"></div>

            <div class="relative">
                <div class="inline-flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-600 flex items-center justify-center text-white shadow-lg shadow-emerald-500/25">
                        <i class="fa-solid fa-helmet-safety text-lg"></i>
                    </div>
                    <div>
                        <div class="font-extrabold text-lg tracking-tight">RWWD CONTROL</div>
                        <div class="text-[11px] font-semibold text-emerald-400 tracking-wider uppercase">Project Control System</div>
                    </div>
                </div>

                <h2 class="mt-8 text-2xl sm:text-3xl font-extrabold leading-tight tracking-tight">
                    Digitalisasi Daily Report Supervisor Berbasis <span class="text-emerald-400">AI Otomatis</span>
                </h2>
                <p class="mt-3 text-sm text-slate-300 leading-relaxed">
                    Ubah laporan chat WhatsApp dari puluhan supervisor dengan format beragam menjadi rekap MySQL tervalidasi dan Excel bulanan dalam hitungan detik.
                </p>
            </div>

            <div class="relative mt-8 space-y-3">
                <div class="flex items-center gap-3 p-3 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-xs">
                    <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-bolt text-xs"></i>
                    </div>
                    <div class="text-xs">
                        <div class="font-bold text-white">Ekstraksi AI &amp; Validasi Master Data</div>
                        <div class="text-slate-400">Otomatis normalisasi kode RDP, personel, SAP, &amp; jam kerja</div>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-xs">
                    <div class="w-8 h-8 rounded-xl bg-sky-500/20 text-sky-300 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-file-excel text-xs"></i>
                    </div>
                    <div class="text-xs">
                        <div class="font-bold text-white">Export Excel Siap Laporan Bulanan</div>
                        <div class="text-slate-400">Format kolom, persentase, &amp; sheet LIST sesuai standar RWWD</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Login Form -->
        <div class="lg:col-span-6 p-8 sm:p-10 flex flex-col justify-center bg-white">
            <div class="mb-7">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200/70">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Admin Portal
                </span>
                <h1 class="mt-3 text-2xl font-extrabold text-slate-900 tracking-tight">Selamat Datang Kembali</h1>
                <p class="text-xs text-slate-500 mt-1">Masuk menggunakan akun admin untuk mengelola laporan harian.</p>
            </div>

            <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
                @csrf

                @if ($errors->any())
                    <div class="flex items-center gap-2.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold rounded-2xl px-4 py-3">
                        <i class="fa-solid fa-circle-exclamation text-rose-500"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">Email Admin</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <i class="fa-regular fa-envelope text-sm"></i>
                        </span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="admin@rwwd.com"
                            class="w-full pl-10 pr-4 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition"
                        >
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full pl-10 pr-12 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition"
                        >
                        <button
                            type="button"
                            onclick="togglePassword()"
                            id="togglePwdBtn"
                            aria-label="Tampilkan atau sembunyikan password"
                            class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-700 transition cursor-pointer"
                        >
                            <i class="fa-regular fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>Ingat sesi login saya</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-bold text-sm py-3.5 rounded-xl shadow-lg shadow-emerald-600/25 transition-all flex items-center justify-center gap-2 cursor-pointer"
                >
                    <span>Masuk ke Sistem</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>
            </form>

            <div class="mt-8 pt-5 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                <span>RWWD Control Center</span>
                <span class="font-mono text-slate-500">{{ config('gemini.model') }}</span>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.querySelector('#togglePwdBtn i');
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            icon.className = showing ? 'fa-regular fa-eye text-sm' : 'fa-regular fa-eye-slash text-sm';
        }
    </script>
</body>
</html>
