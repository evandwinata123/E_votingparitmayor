<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - E-Voting Kelurahan Parit Mayor</title>
    
    <!-- Google Fonts & Font Awesome Icons -->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logoparma.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            500: '#16a34a',
                            600: '#15803d',
                            700: '#166534',
                            800: '#14532d',
                            900: '#134e2a',
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Custom Styles for Subtle Glassmorphism and Animations -->
    <style>
        body {
            background-color: #0f172a;
            background-image: 
                radial-gradient(at 0% 0%, rgba(22, 101, 52, 0.25) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(15, 23, 42, 0.8) 0px, transparent 50%),
                radial-gradient(at 50% 50%, rgba(21, 128, 61, 0.15) 0px, transparent 50%);
            background-attachment: fixed;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        .input-focus-ring:focus {
            box-shadow: 0 0 0 4px rgba(22, 101, 52, 0.12);
        }

        /* Pulse badge effect */
        .pulse-badge {
            box-shadow: 0 0 0 0 rgba(22, 101, 52, 0.4);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(22, 101, 52, 0.4);
            }
            70% {
                box-shadow: 0 0 0 8px rgba(22, 101, 52, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(22, 101, 52, 0);
            }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between items-center p-4 sm:p-6 font-sans text-slate-800 antialiased selection:bg-brand-500 selection:text-white">

    <!-- Top Decorative Bar / Security Banner -->
    <div class="w-full max-w-md mx-auto mb-4 flex items-center justify-between text-xs text-slate-300 px-2">
        <div class="flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
            <span class="font-medium tracking-wide">Sistem E-Voting Resmi</span>
        </div>
        <div class="flex items-center gap-1 text-slate-400">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            <span>AES-256 Encrypted</span>
        </div>
    </div>

    <!-- Main Card Container -->
    <main class="w-full max-w-md glass-card rounded-3xl p-6 sm:p-8 relative overflow-hidden transition-all duration-300">
        
        <!-- Subtle Top Accent Line -->
        <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-emerald-600 via-green-500 to-emerald-700"></div>

        <!-- Header Section with Logo & Titles -->
        <div class="text-center mb-7 pt-2">
            <!-- Seal / Emblem Icon -->
            <div class="relative inline-block mb-3">
                <div class="relative inline-block mb-3">
                    <div class="w-20 h-20 rounded-2xl bg-gradient-to-tr from-brand-800 via-brand-700 to-emerald-600 flex items-center justify-center shadow-lg shadow-brand-900/30 ring-4 ring-emerald-50 overflow-hidden ">
                        <img src="{{ asset('images/logoparma.png') }}" alt="Logo E-Voting" class="w-full h-full object-contain">
                    </div>
                </div>
                <!-- Badge Count / Status -->
                <span class="absolute -bottom-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-amber-400 text-[10px] font-bold text-slate-900 ring-2 ring-white" title="Kelurahan Parit Mayor">
                    ✓
                </span>
            </div>

            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">E-Voting Kelurahan PARITMAYOR</h1>
            <p class="text-xs sm:text-sm font-medium text-slate-500 mt-1 flex items-center justify-center gap-1">
                <span>Kantor Kelurahan Parit Mayor</span>
            </p>
            <div class="mt-2 inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-brand-700 border border-emerald-200/60">
                Masuk dengan NIK & Password
            </div>
        </div>

        <!-- PHP Alert Banner (Displays errors if present) -->
        <?php
            use Illuminate\Support\ViewErrorBag;

if (! isset($errors)) {
            $errors = new ViewErrorBag;
        }
        ?>
        
        <!-- Toggle CSS/PHP logic for alert -->
        <div class="mb-5 <?php echo $errors->any() ? 'block' : 'hidden'; ?>">
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200/80 flex items-start gap-3 text-rose-800">
                <svg class="w-5 h-5 text-rose-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="text-xs leading-relaxed font-medium">
                    NIK atau password yang Anda masukkan tidak valid. Periksa kembali dan coba lagi.
                </div>
            </div>
        </div>

        <!-- Login Form -->
        <form method="post" action="<?php echo url('/login'); ?>" autocomplete="on" class="space-y-4">
            <?php echo csrf_field(); ?>

            <!-- Field 1: NIK -->
            <div>
                <label for="nik" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Nomor Induk Kependudukan (NIK)
                </label>
                <div class="relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 012-2h2a2 2 0 012 2v1m-6 0h6"/>
                        </svg>
                    </div>
                    <input
                        type="text"
                        id="nik"
                        name="nik"
                        value="<?php echo htmlspecialchars((string) old('nik', ''), ENT_QUOTES); ?>"
                        placeholder="Masukkan 16 digit NIK"
                        inputmode="numeric"
                        pattern="[0-9]{16}"
                        maxlength="16"
                        autocomplete="username"
                        required
                        autofocus
                        class="w-full pl-10 pr-4 py-3 bg-slate-50/50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 font-medium transition-all duration-200 outline-none focus:bg-white focus:border-brand-600 input-focus-ring <?php echo $errors->has('nik') ? 'border-rose-400 bg-rose-50/20' : ''; ?>"
                    >
                </div>
                <?php if ($errors->has('nik')) { ?>
                    <p class="mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <?php echo $errors->first('nik'); ?>
                    </p>
                <?php } ?>
            </div>

            <!-- Field 2: Password with Toggle Feature -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Password
                    </label>
                </div>
                <div class="relative rounded-xl shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="••••••••" 
                        autocomplete="current-password" 
                        required
                        class="w-full pl-10 pr-11 py-3 bg-slate-50/50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 font-medium transition-all duration-200 outline-none focus:bg-white focus:border-brand-600 input-focus-ring <?php echo $errors->has('password') ? 'border-rose-400 bg-rose-50/20' : ''; ?>"
                    >
                    <!-- Toggle Password Icon Button -->
                    <button 
                        type="button" 
                        id="togglePasswordBtn"
                        onclick="togglePasswordVisibility()"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors focus:outline-none"
                        title="Tampilkan/Sembunyikan Kata Sandi"
                    >
                        <svg id="eyeIcon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg id="eyeOffIcon" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858-5.908a10.016 10.016 0 014.122-.963c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21M3 3l18 18" />
                        </svg>
                    </button>
                </div>
                <?php if ($errors->has('password')) { ?>
                    <p class="mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <?php echo $errors->first('password'); ?>
                    </p>
                <?php } ?>
            </div>

            <!-- Submit Button -->
            <div class="pt-2">
                <button 
                    type="submit"
                    class="w-full py-3.5 px-4 bg-gradient-to-r from-brand-700 via-brand-600 to-emerald-600 hover:from-brand-800 hover:via-brand-700 hover:to-emerald-700 text-white font-semibold text-sm rounded-xl shadow-lg shadow-brand-900/20 active:scale-[0.99] transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 flex items-center justify-center gap-2"
                >
                    <span>Masuk ke E-Voting</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </button>
            </div>
        </form>

        <!-- Footnote Info -->
        <div class="mt-6 pt-5 border-t border-slate-100 text-center space-y-2">
            <a href="https://wa.me/6285652247129?text=Halo%20Admin,%20saya%20mengalami%20kendala."
   target="_blank"
   rel="noopener noreferrer"
   class="text-sm font-semibold text-green-600 hover:underline">
    Klik Disini > untuk Bantuan / Hubungi Admin
</a>

            
        </div>

    </main>

    <!-- Page Footer -->
    <footer class="mt-6 text-center text-xs text-slate-400">
        <p>&copy; <?php echo date('Y'); ?> Kelurahan Parit Mayor. Hak Cipta Dilindungi.</p>
    </footer>

    <!-- Interactive JS Scripts -->
    <script>
        // Toggle Password Visibility
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            const eyeOffIcon = document.getElementById('eyeOffIcon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.add('hidden');
                eyeOffIcon.classList.remove('hidden');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('hidden');
                eyeOffIcon.classList.add('hidden');
            }
        }

        // Restrict NIK input to digits only
        document.getElementById('nik').addEventListener('input', function (e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    </script>
</body>
</html>