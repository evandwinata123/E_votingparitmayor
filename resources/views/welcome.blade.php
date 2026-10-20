<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>E-Voting - Kelurahan ParitMayor</title>

        <!-- Google Fonts: Plus Jakarta Sans -->
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Tailwind CSS CDN -->
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                darkMode: 'class',
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        },
                        colors: {
                            /* HIJAU */
                            brand: {
                                50: '#f0fdf4',
                                100: '#dcfce7',
                                500: '#22c55e',
                                600: '#16a34a',
                                700: '#15803d',
                                800: '#166534',
                                900: '#14532d',
                            },
                            /* KUNING */
                            gold: {
                                50: '#fefce8',
                                100: '#fef9c3',
                                200: '#fef08a',
                                300: '#fde047',
                                400: '#facc15',
                                500: '#eab308',
                                600: '#ca8a04',
                                700: '#a16207',
                            }
                        }
                    }
                }
            }
        </script>
        <style>
            /* Latar: PUTIH dengan semburat KUNING & HIJAU */
            .hero-bg {
                background-color: #ffffff;
                background-image:
                    radial-gradient(at 0% 0%, rgba(34, 197, 94, 0.14) 0px, transparent 50%),
                    radial-gradient(at 100% 0%, rgba(250, 204, 21, 0.22) 0px, transparent 50%),
                    radial-gradient(at 50% 100%, rgba(34, 197, 94, 0.08) 0px, transparent 50%);
                background-attachment: fixed;
            }

            .gold-gradient-text {
                background: linear-gradient(135deg, #15803d 0%, #ca8a04 100%);
                -webkit-background-clip: text;
                background-clip: text;
                -webkit-text-fill-color: transparent;
            }

            .glass-card {
                background: rgba(255, 255, 255, 0.96);
                backdrop-filter: blur(16px);
                border: 1px solid rgba(21, 128, 61, 0.15);
            }

            /* Pita tiga warna: hijau - kuning - putih */
            .tricolor-bar {
                height: 6px;
                background: linear-gradient(90deg,
                    #15803d 0%, #15803d 40%,
                    #facc15 40%, #facc15 70%,
                    #ffffff 70%, #ffffff 100%);
            }

            /* Pola titik halus untuk bagian CTA */
            .dots-pattern {
                background-image: radial-gradient(rgba(255,255,255,0.15) 1.5px, transparent 1.5px);
                background-size: 22px 22px;
            }
        </style>
    </head>
    <body class="hero-bg text-slate-800 font-sans min-h-screen flex flex-col justify-between antialiased selection:bg-gold-400 selection:text-brand-900">

        <!-- Pita Tiga Warna -->
        <div class="tricolor-bar"></div>

        <!-- Top Security Bar -->
        <div class="bg-brand-700 text-white text-xs py-2 px-4 sm:px-8 border-b-2 border-gold-400">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-gold-400 animate-pulse"></span>
                    <span class="font-medium tracking-wide">Portal E-Voting Resmi Kelurahan Parit Mayor</span>
                </div>
                <div class="hidden sm:flex items-center gap-4 text-white/90">
                    <span class="flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 text-gold-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        AES-256 Validated
                    </span>
                    <span class="text-gold-300">&bull;</span>
                    <span>Layanan Pengaduan & Panitia Aktif</span>
                </div>
            </div>
        </div>

        <!-- Navigation Header -->
        <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-brand-700/10 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
                <!-- Logo & Brand Name -->
                <a href="{{ url('/') }}" class="flex items-center gap-3.5 group">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-brand-800 via-brand-700 to-brand-500 flex items-center justify-center shadow-md shadow-brand-700/25 ring-2 ring-gold-400 group-hover:scale-105 transition-transform duration-200 overflow-hidden p-1.5">
                        <img src="{{ asset('images/logoparma.png') }}" alt="Logo E-Voting" class="w-full h-full object-contain">
                    </div>
                    <div class="flex flex-col">
                        <span class="font-bold text-lg leading-tight tracking-tight text-brand-800">E-Voting</span>
                        <span class="text-xs font-semibold text-gold-600 tracking-wide">Kelurahan Parit Mayor</span>
                    </div>
                </a>

                
        </header>

        <main class="flex-1">
            <section class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-20 flex flex-col lg:flex-row items-center gap-12 lg:gap-16">

                <!-- Dekorasi lingkaran kuning & hijau -->
                <div class="pointer-events-none absolute -top-10 -left-16 w-64 h-64 rounded-full bg-brand-500/10 blur-3xl"></div>
                <div class="pointer-events-none absolute top-20 right-0 w-72 h-72 rounded-full bg-gold-300/30 blur-3xl"></div>

                <!-- Hero Left Column -->
                <div class="relative flex-1 space-y-6 text-center lg:text-left">
                    <!-- Status Badge -->
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-gold-100 border border-gold-400 text-brand-800 text-xs font-bold tracking-wide shadow-sm">
                        <span class="flex h-2 w-2 rounded-full bg-brand-600 ring-4 ring-brand-100"></span>
                        <span class="text-gold-700 font-extrabold uppercase tracking-wider">Demokrasi Digital</span>
                        <span class="text-brand-700/50">&bull;</span>
                        <span>Sistem Informasi Kelurahan</span>
                    </div>

                    <!-- Main Headline -->
                    <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold text-brand-900 tracking-tight leading-tight">
                        Wujudkan Pemilihan Jujur & Transparan di <span class="gold-gradient-text">Parit Mayor</span>
                    </h1>

                    <!-- Garis aksen kuning-hijau -->
                    <div class="flex items-center justify-center lg:justify-start gap-2">
                        <span class="h-1.5 w-16 rounded-full bg-gold-400"></span>
                        <span class="h-1.5 w-8 rounded-full bg-brand-600"></span>
                        <span class="h-1.5 w-3 rounded-full bg-brand-200 bg-brand-100 border border-brand-700/20"></span>
                    </div>

                    <!-- Subtitle -->
                    <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl mx-auto lg:mx-0 font-medium">
                        Salurkan hak suara Anda secara aman melalui sistem E-voting berbasis NIK terverifikasi. Cepat, akurat, dan dapat diakses langsung dari mana saja.
                    </p>

                    <!-- CTA Buttons -->
                    <div class="pt-2 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4">
                        @auth
                            <a href="{{ url('login') }}" class="w-full sm:w-auto px-8 py-4 bg-gold-400 hover:bg-gold-300 text-brand-900 font-extrabold rounded-2xl text-center shadow-lg shadow-gold-500/30 border-b-4 border-gold-600 transition-all flex items-center justify-center gap-2 active:scale-95">
                                <span>Masuk ke Panel Pemilihan</span>
                                <svg class="w-5 h-5 text-brand-800" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="w-full sm:w-auto px-8 py-4 bg-gold-400 hover:bg-gold-300 text-brand-900 font-extrabold rounded-2xl text-center shadow-lg shadow-gold-500/30 border-b-4 border-gold-600 transition-all flex items-center justify-center gap-2 active:scale-95">
                                <span>Mulai Memilih</span>
                                <svg class="w-5 h-5 text-brand-800" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </a>
                        @endauth

                        <a href="#prosedur" class="w-full sm:w-auto px-7 py-4 bg-white hover:bg-brand-50 text-brand-800 font-bold rounded-2xl text-center border-2 border-brand-600 transition-all flex items-center justify-center gap-2 active:scale-95">
                            <svg class="w-5 h-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Prosedur Pemilihan</span>
                        </a>
                    </div>

                    <!-- Trust Bar Highlights -->
                    <div class="pt-6 border-t border-slate-200/80 grid grid-cols-3 gap-4 max-w-lg mx-auto lg:mx-0">
                        <div class="p-3 bg-white rounded-xl border border-brand-700/15 border-t-4 border-t-brand-600 shadow-sm text-center lg:text-left">
                            <p class="text-xl sm:text-2xl font-black text-brand-700">100%</p>
                            <p class="text-xs font-semibold text-gold-600">Rahasia & Nyaman</p>
                        </div>
                        <div class="p-3 bg-white rounded-xl border border-gold-400/40 border-t-4 border-t-gold-400 shadow-sm text-center lg:text-left">
                            <p class="text-xl sm:text-2xl font-black text-brand-700">1 NIK</p>
                            <p class="text-xs font-semibold text-gold-600">1 Hak Suara SAH</p>
                        </div>
                        <div class="p-3 bg-white rounded-xl border border-brand-700/15 border-t-4 border-t-brand-600 shadow-sm text-center lg:text-left">
                            <p class="text-xl sm:text-2xl font-black text-brand-700">Realtime</p>
                            <p class="text-xs font-semibold text-gold-600">Rekapitulasi Suara</p>
                        </div>
                    </div>
                </div>

                <!-- Hero Right Interactive Card -->
                <div class="relative w-full lg:w-[460px] shrink-0" id="prosedur">
                    <div class="glass-card rounded-3xl p-6 sm:p-8 shadow-2xl shadow-brand-700/10 relative overflow-hidden">
                        <!-- Top Accent Line: hijau - kuning - putih -->
                        <div class="absolute top-0 left-0 right-0 h-2 bg-gradient-to-r from-brand-700 via-gold-400 to-white"></div>

                        <!-- Card Header -->
                        <div class="flex items-center justify-between pb-5 mb-6 mt-1 border-b border-slate-100">
                            <div class="flex items-center gap-2.5">
                                <span class="w-3 h-3 rounded-full bg-gold-400 ring-2 ring-gold-200"></span>
                                <h2 class="text-xs font-extrabold uppercase tracking-wider text-brand-800">3 Langkah Mudah Memilih</h2>
                            </div>
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-brand-50 text-brand-700 border border-brand-700/20">
                                Panduan Warga
                            </span>
                        </div>

                        <!-- Step Cards -->
                        <div class="space-y-4">
                            <!-- Step 1 -->
                            <div class="flex gap-4 items-start p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:border-brand-600 hover:shadow-md transition-all">
                                <div class="w-10 h-10 rounded-xl bg-brand-700 text-gold-300 flex items-center justify-center font-black shrink-0 text-base shadow-sm">
                                    1
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">Masuk Menggunakan NIK</h3>
                                    <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                                        Masukkan 16 digit NIK resmi beserta password yang didistribusikan oleh panitia kelurahan.
                                    </p>
                                </div>
                            </div>

                            <!-- Step 2 -->
                            <div class="flex gap-4 items-start p-4 rounded-2xl bg-gold-50 border border-gold-300 shadow-sm hover:border-gold-500 hover:shadow-md transition-all">
                                <div class="w-10 h-10 rounded-xl bg-gold-400 text-brand-900 flex items-center justify-center font-black shrink-0 text-base shadow-sm">
                                    2
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">Pilih Kandidat / Calon</h3>
                                    <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">
                                        Pelajari profil, foto, serta visi & misi tiap pasangan calon sebelum memberikan suara.
                                    </p>
                                </div>
                            </div>

                            <!-- Step 3 -->
                            <div class="flex gap-4 items-start p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm hover:border-brand-600 hover:shadow-md transition-all">
                                <div class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center font-black shrink-0 text-base shadow-sm">
                                    3
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">Konfirmasi & Kirim Suara</h3>
                                    <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                                        Tekan tombol konfirmasi. Suara Anda akan otomatis dienkripsi dan dihitung secara akurat.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Card Footer Info -->
                        <div class="mt-6 pt-5 text-center border-t border-slate-100">
                            <p class="text-xs text-slate-500 flex items-center justify-center gap-1.5 font-medium">
                                <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                                Kerahasiaan Pilihan Dijamin 100% Oleh Panitia
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Features Grid Section -->
            <section class="bg-gradient-to-b from-gold-50 via-brand-50/50 to-white py-16 lg:py-24 border-t-4 border-gold-400">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <!-- Section Header -->
                    <div class="text-center max-w-3xl mx-auto mb-16">
                        <span class="text-xs font-bold text-gold-700 bg-gold-100 px-3.5 py-1.5 rounded-full uppercase tracking-wider border border-gold-400">
                            Keunggulan Sistem E-Voting
                        </span>
                        <h2 class="text-2xl sm:text-4xl font-extrabold text-brand-900 mt-3 tracking-tight">
                            Mengapa Menggunakan Sistem Digital?
                        </h2>
                        <p class="text-slate-600 text-sm sm:text-base mt-2">
                            Aplikasi E-Voting Kelurahan Parit Mayor dirancang untuk memberikan pengalaman pemungutan suara yang modern, teratur, dan berintegritas tinggi.
                        </p>
                    </div>

                    <!-- Cards Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <!-- Feature 1 (hijau) -->
                        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 border-t-4 border-t-brand-600 shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all group">
                            <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center font-bold mb-4 group-hover:bg-brand-700 group-hover:text-gold-300 transition-colors">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            </div>
                            <h3 class="text-base font-bold text-slate-900 mb-2">Keamanan Enkripsi</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Setiap suara dienkripsi secara langsung sehingga tidak dapat diubah atau dimanipulasi oleh pihak manapun.
                            </p>
                        </div>

                        <!-- Feature 2 (kuning) -->
                        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 border-t-4 border-t-gold-400 shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all group">
                            <div class="w-12 h-12 rounded-xl bg-gold-100 text-gold-700 flex items-center justify-center font-bold mb-4 group-hover:bg-gold-400 group-hover:text-brand-900 transition-colors">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 012-2h2a2 2 0 012 2v1m-6 0h6"/></svg>
                            </div>
                            <h3 class="text-base font-bold text-slate-900 mb-2">Validasi NIK Terpadu</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Memastikan hanya warga resmi Kelurahan Parit Mayor dengan NIK terdaftar yang memiliki hak akses memilih.
                            </p>
                        </div>

                        <!-- Feature 3 (hijau) -->
                        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 border-t-4 border-t-brand-600 shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all group">
                            <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center font-bold mb-4 group-hover:bg-brand-700 group-hover:text-gold-300 transition-colors">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            </div>
                            <h3 class="text-base font-bold text-slate-900 mb-2">Perhitungan Realtime</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Rekapitulasi jumlah suara dihitung secara otomatis dan akurat begitu periode pemungutan suara ditutup.
                            </p>
                        </div>

                        <!-- Feature 4 (kuning) -->
                        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 border-t-4 border-t-gold-400 shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all group">
                            <div class="w-12 h-12 rounded-xl bg-gold-100 text-gold-700 flex items-center justify-center font-bold mb-4 group-hover:bg-gold-400 group-hover:text-brand-900 transition-colors">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            </div>
                            <h3 class="text-base font-bold text-slate-900 mb-2">Aksesibel & Responsif</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Tampilan aplikasi dirancang nyaman digunakan melalui smartphone, tablet, maupun laptop/PC.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Call To Action Band (hijau, kuning, putih) -->
            <section class="relative bg-gradient-to-r from-brand-800 via-brand-700 to-brand-600 overflow-hidden">
                <div class="absolute inset-0 dots-pattern"></div>
                <div class="pointer-events-none absolute -right-10 -top-10 w-56 h-56 rounded-full bg-gold-400/30 blur-2xl"></div>
                <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-14 flex flex-col md:flex-row items-center justify-between gap-6 text-center md:text-left">
                    <div>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                            Satu Suara, <span class="text-gold-300">Satu Masa Depan</span> Parit Mayor
                        </h2>
                        <p class="text-white/85 text-sm sm:text-base mt-2 max-w-xl">
                            Jangan lewatkan hak Anda. Siapkan NIK dan password dari panitia, lalu mulai memilih sekarang.
                        </p>
                    </div>
                    @auth
                        <a href="{{ url('/login') }}" class="shrink-0 px-8 py-4 bg-gold-400 hover:bg-gold-300 text-brand-900 font-extrabold rounded-2xl shadow-lg border-b-4 border-gold-600 transition-all active:scale-95">
                            Ke Halaman Login
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="shrink-0 px-8 py-4 bg-gold-400 hover:bg-gold-300 text-brand-900 font-extrabold rounded-2xl shadow-lg border-b-4 border-gold-600 transition-all active:scale-95">
                            Mulai Memilih
                        </a>
                    @endauth
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="bg-brand-900 text-white border-t-4 border-gold-400 pt-12 pb-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 pb-8 border-b border-white/10 text-xs sm:text-sm">
                    <!-- Brand Info -->
                    <div class="space-y-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-gold-400 text-brand-900 flex items-center justify-center font-black text-base shadow-sm">
                                EV
                            </div>
                            <span class="font-bold text-base text-white">E-Voting Parit Mayor</span>
                        </div>
                        <p class="text-white/70 leading-relaxed">
                            Sistem Pelaksanaan Pemilihan Digital Terintegrasi Kantor Kelurahan Parit Mayor. Mewujudkan tata kelola pemilihan yang akuntabel.
                        </p>
                    </div>

                    <!-- Help & Contact -->
                    <div class="space-y-2">
                        <h4 class="font-bold text-gold-400 uppercase tracking-wider text-xs">Bantuan & Kontak</h4>
                        <p class="text-white">Kantor Kelurahan Parit Mayor</p>
                        <p class="text-white/60">Hubungi Panitia / Super Admin jika mengalami kendala login NIK.</p>
                    </div>

                    <!-- Quick Links -->
                    <div class="space-y-2">
                        <h4 class="font-bold text-gold-400 uppercase tracking-wider text-xs">Akses Sistem</h4>
                        <ul class="space-y-1.5 text-white/80">
                            <li><a href="{{ route('login') }}" class="hover:text-gold-300 transition-colors">&bull; Halaman Login Pemilih</a></li>
                            <li><a href="#prosedur" class="hover:text-gold-300 transition-colors">&bull; Panduan Pemilihan Digital</a></li>
                        </ul>
                    </div>
                </div>

                <!-- Copyright Bar -->
                <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/60">
                    <p>&copy; {{ date('Y') }} Kantor Kelurahan Parit Mayor. Hak Cipta Dilindungi.</p>
                    
                        </span>
                        <span>&copy; {{ date('Y') }} Mahasiswa Bina Sarana Informatika</span>
                    
                </div>
            </div>
            <div class="tricolor-bar mt-8 -mb-8"></div>
        </footer>

    </body>
</html>