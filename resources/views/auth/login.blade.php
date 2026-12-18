<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - E-Voting Kelurahan PARITMAYOR
    </title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!--
        Kombinasi font:
        - Bricolage Grotesque : judul (karakter kuat, tegas)
        - Fraunces (italic)   : tagline (sentuhan hangat/editorial)
        - Plus Jakarta Sans   : teks, label, tombol (mudah dibaca)
        - DM Mono             : input NIK (angka rapi & sejajar)
    -->
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=DM+Mono:wght@400;500&family=Fraunces:ital,opsz,wght@1,9..144,400;1,9..144,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        display: ['"Bricolage Grotesque"', '"Plus Jakarta Sans"', 'sans-serif'],
                        serif: ['"Fraunces"', 'Georgia', 'serif'],
                        mono: ['"DM Mono"', 'ui-monospace', 'monospace'],
                    },
                    colors: {
                        brand: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            500: '#16a34a',
                            600: '#15803d',
                            700: '#166534',
                            800: '#14532d',
                            900: '#0f3d20',
                        },
                        sun: {
                            300: '#fde047',
                            400: '#fbd23a',
                            500: '#f5c518',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            background-color: #eaf6ee;
            background-image:
                radial-gradient(circle at 12% 18%, rgba(251, 210, 58, 0.22) 0, transparent 38%),
                radial-gradient(circle at 90% 85%, rgba(22, 163, 74, 0.20) 0, transparent 42%);
            background-attachment: fixed;
        }

        .login-card {
            box-shadow: 0 30px 60px -20px rgba(15, 61, 32, 0.35);
        }

        /* Logo: besar, dengan cincin putih agar menonjol di atas hijau */
        .logo-ring {
            background: transparent;
            box-shadow: none;
        }

        /* Satu gerakan saat halaman dimuat: logo muncul membesar */
        @keyframes logo-pop {
            0%   { opacity: 0; transform: scale(0.8) translateY(8px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }
        .logo-ring { animation: logo-pop .6s cubic-bezier(.2, .9, .3, 1.2) both; }

        @media (prefers-reduced-motion: reduce) {
            .logo-ring { animation: none; }
        }

        /* Underline-style inputs */
        .field {
            border-bottom: 2px solid #d1e7d8;
            transition: border-color .2s ease;
        }
        .field:focus-within {
            border-color: #16a34a;
        }
        .field.has-error {
            border-color: #f43f5e;
        }
        .field input {
            background: transparent;
        }
        .field svg.field-icon {
            transition: color .2s ease;
        }
        .field:focus-within svg.field-icon {
            color: #16a34a;
        }

        /* NIK memakai font mono dengan jarak huruf agar 16 digit mudah dicek */
        #login {
            font-family: "DM Mono", ui-monospace, monospace;
            letter-spacing: 0.04em;
        }
        #login::placeholder {
            font-family: "Plus Jakarta Sans", sans-serif;
            letter-spacing: 0;
        }

        .btn-sun {
            background: #fbd23a;
            color: #0f3d20;
            box-shadow: 0 10px 20px -8px rgba(245, 197, 24, 0.9);
        }
        .btn-sun:hover { background: #f5c518; }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-4 sm:p-6 font-sans text-slate-800 antialiased selection:bg-brand-500 selection:text-white">

    <!-- Main Card -->
    <main class="login-card w-full max-w-md bg-white rounded-[2rem] overflow-hidden relative">

        <!-- Decorative header (blob shapes) -->
        <div class="relative h-64 sm:h-72">
            <svg class="absolute inset-0 w-full h-full" viewBox="0 0 400 240" preserveAspectRatio="xMidYMin slice" aria-hidden="true">
                <!-- Main green blob with dripping bottom edge -->
                <path d="M0 0H400V118C400 150 372 172 342 162C318 154 308 128 282 133C252 139 246 192 212 192C182 192 178 152 148 152C118 152 112 208 78 208C38 208 0 180 0 140Z" fill="#16a34a"/>

                <!-- Light mint diagonal pills -->
                <rect x="-30" y="18" width="190" height="34" rx="17" transform="rotate(32 65 35)" fill="#bbf7d0" opacity="0.55"/>
                <rect x="250" y="-10" width="180" height="30" rx="15" transform="rotate(32 340 5)" fill="#bbf7d0" opacity="0.45"/>
                <rect x="40" y="110" width="120" height="26" rx="13" transform="rotate(32 100 123)" fill="#86efac" opacity="0.55"/>

                <!-- Thin white lines -->
                <line x1="20" y1="70" x2="90" y2="140" stroke="#ffffff" stroke-width="3" stroke-linecap="round" opacity="0.8"/>
                <line x1="330" y1="22" x2="372" y2="64" stroke="#14532d" stroke-width="2" stroke-linecap="round"/>

                <!-- Accent dots -->
                <circle cx="352" cy="108" r="13" fill="#fbd23a"/>
                <circle cx="48" cy="170" r="9" fill="#fbd23a"/>
                <circle cx="298" cy="198" r="7" fill="#fbd23a"/>
                <circle cx="318" cy="212" r="5" fill="#fbd23a"/>
                <circle cx="228" cy="214" r="9" fill="#bbf7d0"/>
                <circle cx="120" cy="26" r="6" fill="#14532d"/>
                <circle cx="372" cy="150" r="5" fill="#14532d"/>
                <circle cx="190" cy="40" r="5" fill="#fbd23a"/>
                <circle cx="300" cy="62" r="22" fill="none" stroke="#bbf7d0" stroke-width="4" opacity="0.7"/>
            </svg>

            <!-- Logo (diperbesar: 144px mobile, 160px layar lebih lebar) -->
            <div class="relative z-10 flex justify-center pt-7 sm:pt-8">
                <div class="logo-ring w-36 h-36 sm:w-40 sm:h-40 flex items-center justify-center">
                    <img src="{{ asset('images/logoparma.png') }}" alt="Logo E-Voting" class="w-full h-full object-contain">
                </div>
            </div>
        </div>

        <div class="px-7 sm:px-9 pb-8 -mt-2">

            <!-- Title -->
            <div class="text-center mb-7">
                <h1 class="font-display text-[1.7rem] leading-tight font-extrabold text-brand-800 tracking-tight">
                    E-Voting<br>Kelurahan Parit Mayor
                </h1>
                <p class="font-serif italic text-[15px] text-brand-600 mt-2">Satu suara, untuk kemajuan bersama</p>
                
            </div>

            <!-- PHP Alert Banner (Displays errors if present) -->
            <?php
                use Illuminate\Support\ViewErrorBag;

if (! isset($errors)) {
                $errors = new ViewErrorBag;
            }
            ?>

            <div class="mb-5 <?php echo $errors->any() ? 'block' : 'hidden'; ?>" role="alert">
                <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200/80 flex items-start gap-3 text-rose-800">
                    <svg class="w-5 h-5 text-rose-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div class="text-xs leading-relaxed font-medium">
                        NIK / Email atau password yang Anda masukkan tidak valid. Periksa kembali dan coba lagi.
                    </div>
                </div>
            </div>

            <!-- Login Form -->
            <form method="post" action="<?php echo url('/login'); ?>" autocomplete="on" class="space-y-5" novalidate>
                <?php echo csrf_field(); ?>

                <p class="text-xs text-slate-500">Panitia RT masuk menggunakan email dan password.</p>

                <!-- NIK / Email -->
                <div>
                    <label for="login" class="sr-only">NIK atau Email</label>
                    <div class="field relative flex items-center <?php echo ($errors->has('login') || $errors->has('nik')) ? 'has-error' : ''; ?>">
                        <svg class="field-icon w-5 h-5 text-brand-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 012-2h2a2 2 0 012 2v1m-6 0h6"/>
                        </svg>
                        <input
                            type="text"
                            id="login"
                            name="login"
                            value="<?php echo htmlspecialchars((string) old('login', old('nik', '')), ENT_QUOTES); ?>"
                            placeholder="NIK (16 digit) / Email"
                            maxlength="255"
                            autocomplete="username"
                            required
                            autofocus
                            class="w-full pl-3 pr-2 py-3 text-sm font-medium text-slate-900 placeholder-slate-400 outline-none"
                        >
                    </div>
                    <?php if ($errors->has('login') || $errors->has('nik')) { ?>
                        <p class="mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <?php echo $errors->first('login', $errors->first('nik')); ?>
                        </p>
                    <?php } ?>
                    
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="sr-only">Password</label>
                    <div class="field relative flex items-center <?php echo $errors->has('password') ? 'has-error' : ''; ?>">
                        <svg class="field-icon w-5 h-5 text-brand-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Password"
                            autocomplete="current-password"
                            required
                            class="w-full pl-3 pr-10 py-3 text-sm font-medium text-slate-900 placeholder-slate-400 outline-none"
                        >
                        <button
                            type="button"
                            id="togglePasswordBtn"
                            onclick="togglePasswordVisibility()"
                            class="absolute inset-y-0 right-0 pr-1 flex items-center text-slate-400 hover:text-brand-600 transition-colors focus:outline-none focus-visible:text-brand-600"
                            title="Tampilkan/Sembunyikan Kata Sandi"
                            aria-label="Tampilkan atau sembunyikan password"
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

                <!-- Submit -->
                <div class="pt-3">
                    <button
                        type="submit"
                        class="btn-sun font-display w-full py-3.5 px-4 font-bold text-base tracking-wide rounded-full active:scale-[0.99] transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-2"
                    >
                        Masuk ke E-Voting
                    </button>
                </div>
            </form>

            <!-- Help -->
            <div class="mt-6 text-center">
                <p class="text-xs text-slate-500 mb-2.5">Mengalami kendala saat masuk?</p>
                <a href="https://wa.me/6285652247129?text=Halo%20Admin,%20saya%20mengalami%20kendala."
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center justify-center px-6 py-2.5 rounded-full border-2 border-brand-500 text-brand-600 text-sm font-semibold hover:bg-brand-50 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                    Hubungi Admin via WhatsApp
                </a>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="mt-6 text-center text-xs text-brand-800/70">
        <p>&copy; <?php echo date('Y'); ?> Kelurahan Parit Mayor. Hak Cipta Dilindungi.</p>
    </footer>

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

        // Jika murni digit (kemungkinan NIK), batasi hanya angka dan maksimal 16 digit.
        // Jika mengandung @ atau huruf (kemungkinan Email admin), biarkan bebas.
        const loginInput = document.getElementById('login');
        const smartLoginFilter = function () {
            if (/[@a-zA-Z]/.test(this.value)) {
                return;
            }
            const digitsOnly = this.value.replace(/[^0-9]/g, '').slice(0, 16);
            if (this.value !== digitsOnly) {
                this.value = digitsOnly;
            }
        };
        loginInput.addEventListener('input', smartLoginFilter);
    </script>
</body>
</html>