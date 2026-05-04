<?php
$hasil_teks = "";
$error_msg  = "";

// ── Deteksi path openssl.cnf secara otomatis (Windows / Linux / Mac) ──────────
function get_openssl_config(): array {
    $config = [
        "private_key_bits" => 2048,
        "private_key_type" => OPENSSL_KEYTYPE_RSA,
    ];

    // Cek environment variable (jika sudah diset manual)
    if (getenv('OPENSSL_CONF') && file_exists(getenv('OPENSSL_CONF'))) {
        $config['config'] = getenv('OPENSSL_CONF');
        return $config;
    }

    // Kandidat path umum di Windows (Laragon, XAMPP, WampServer)
    $windows_paths = [
        'C:/laragon/bin/php/' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '/extras/ssl/openssl.cnf',
        'C:/laragon/usr/bin/openssl.cnf',
        'C:/xampp/php/extras/openssl/openssl.cnf',
        'C:/wamp64/bin/php/php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.0/extras/ssl/openssl.cnf',
        'C:/Program Files/OpenSSL-Win64/bin/openssl.cfg',
        'C:/Program Files (x86)/OpenSSL-Win32/bin/openssl.cfg',
    ];

    // Kandidat path umum di Linux / macOS
    $unix_paths = [
        '/etc/ssl/openssl.cnf',
        '/usr/lib/ssl/openssl.cnf',
        '/usr/local/etc/openssl/openssl.cnf',
        '/usr/local/etc/openssl@3/openssl.cnf',
        '/etc/pki/tls/openssl.cnf',
    ];

    $candidates = (PHP_OS_FAMILY === 'Windows') ? $windows_paths : $unix_paths;

    foreach ($candidates as $path) {
        if (file_exists($path)) {
            $config['config'] = $path;
            break;
        }
    }

    return $config;
}

// Fungsi 1: Membangkitkan Pasangan Kunci RSA
function generate_rsa_keys(): array|false {
    $config = get_openssl_config();
    $res    = openssl_pkey_new($config);

    if ($res === false) {
        return false;
    }

    openssl_pkey_export($res, $private_key, null, $config);
    $key_details = openssl_pkey_get_details($res);
    $public_key  = $key_details["key"];

    return ['public' => $public_key, 'private' => $private_key];
}

// Fungsi 2: Enkripsi dengan Public Key
function rsa_encrypt($pesan, $public_key): string|false {
    $ok = openssl_public_encrypt($pesan, $cipher_biner, $public_key);
    return $ok ? base64_encode($cipher_biner) : false;
}

// Fungsi 3: Dekripsi dengan Private Key
function rsa_decrypt($cipher_base64, $private_key): string|false {
    $cipher_biner = base64_decode($cipher_base64);
    $ok = openssl_private_decrypt($cipher_biner, $pesan_asli, $private_key);
    return $ok ? $pesan_asli : false;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $aksi  = $_POST['aksi'];
    $pesan = $_POST['pesan_input'];
    $kunci = $_POST['kunci_input'];

    if ($aksi == 'generate') {
        $keys = generate_rsa_keys();
        $hasil_teks = "=== PUBLIC KEY ===\n" . $keys['public'] .
                      "\n=== PRIVATE KEY ===\n" . $keys['private'];
    } elseif ($aksi == 'enkripsi') {
        $hasil_teks = "Hasil Enkripsi (Ciphertext):\n" . rsa_encrypt($pesan, $kunci);
    } elseif ($aksi == 'dekripsi') {
        $hasil_teks = "Hasil Dekripsi (Pesan Asli):\n" . rsa_decrypt($pesan, $kunci);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RSA Kriptografi Tool</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }

        .card-bar {
            background: linear-gradient(90deg, #0369a1, #38bdf8, #7dd3fc, #0369a1);
            background-size: 300% 100%;
            animation: bar-move 4s linear infinite;
        }
        @keyframes bar-move {
            0%   { background-position: 0% 0%; }
            100% { background-position: 300% 0%; }
        }

        select {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%230369a1' stroke-width='1.8' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            -webkit-appearance: none;
            appearance: none;
        }

        .field-input:focus {
            outline: none;
            border-color: #0369a1;
            box-shadow: 0 0 0 3px rgba(3, 105, 161, 0.12);
        }

        .btn-submit {
            background: linear-gradient(135deg, #0c4a6e, #0369a1);
            transition: all 0.2s ease;
        }
        .btn-submit:hover {
            background: linear-gradient(135deg, #0369a1, #38bdf8);
            transform: translateY(-1px);
            box-shadow: 0 8px 24px rgba(3, 105, 161, 0.3);
        }
        .btn-submit:active { transform: translateY(0); }

        .copy-btn { transition: all 0.15s ease; }
        .copy-btn:hover { background: #e0f2fe; color: #0369a1; border-color: #7dd3fc; }

        .mono { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-sky-50 via-white to-blue-50">

    <!-- Decorative blobs -->
    <div class="fixed inset-0 pointer-events-none overflow-hidden" aria-hidden="true">
        <div class="absolute -top-40 -right-40 w-[500px] h-[500px] rounded-full bg-sky-200 opacity-20 blur-3xl"></div>
        <div class="absolute -bottom-40 -left-40 w-[500px] h-[500px] rounded-full bg-blue-200 opacity-20 blur-3xl"></div>
    </div>

    <div class="relative z-10 flex flex-col items-center px-4 py-14">

        <!-- Page Header -->
        <div class="text-center mb-10">
            <span class="inline-flex items-center gap-2 mono text-xs font-semibold tracking-widest uppercase text-sky-600 bg-sky-100 border border-sky-200 px-4 py-1.5 rounded-full mb-5">
                <span class="w-1.5 h-1.5 rounded-full bg-sky-500 animate-pulse"></span>
                Asymmetric Cryptography
            </span>
            <h1 class="text-4xl sm:text-5xl font-bold text-sky-950 leading-tight tracking-tight">
                RSA Kriptografi
                <span class="block text-sky-500 mt-1">Web Tool</span>
            </h1>
            <p class="mono text-sky-400 text-sm mt-3">Generate · Encrypt · Decrypt — RSA-2026 via OpenSSL</p>
        </div>

        <!-- Card -->
        <div class="w-full max-w-xl bg-white rounded-2xl border border-sky-100 shadow-2xl shadow-sky-100/50 overflow-hidden">

            <!-- Animated bar -->
            <div class="card-bar h-[3px] w-full"></div>

            <!-- Card Title -->
            <div class="flex items-center gap-3 px-7 pt-6 pb-5 border-b border-sky-50">
                <div class="w-9 h-9 bg-sky-600 rounded-xl flex items-center justify-center shadow-md shadow-sky-200 flex-shrink-0">
                    <svg class="w-[18px] h-[18px] text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                </div>
                <div>
                    <p class="font-bold text-sky-900 text-[15px]">Alat Kriptografi Asimetris</p>
                    <p class="mono text-sky-400 text-[11px] mt-0.5">RSA-2026 · Shinta Aulia Pasha · 231220030</p>
                </div>
            </div>

            <!-- Form -->
            <form method="POST" action="" class="px-7 py-7 space-y-5">

                <!-- Aksi -->
                <div class="space-y-2">
                    <label class="mono block text-[11px] font-semibold uppercase tracking-widest text-sky-600">
                        Aksi Eksekusi
                    </label>
                    <select
                        name="aksi"
                        required
                        class="field-input w-full bg-sky-50 border border-sky-200 text-sky-900 text-sm rounded-xl px-4 py-3 pr-10 font-medium cursor-pointer transition-all"
                    >
                        <option value="generate" <?= (($_POST['aksi'] ?? '') === 'generate') ? 'selected' : '' ?>>
                            1 — Buat Kunci Baru (RSA Key Generation)
                        </option>
                        <option value="enkripsi" <?= (($_POST['aksi'] ?? '') === 'enkripsi') ? 'selected' : '' ?>>
                            2 — Enkripsi (Butuh Pesan Asli &amp; Public Key)
                        </option>
                        <option value="dekripsi" <?= (($_POST['aksi'] ?? '') === 'dekripsi') ? 'selected' : '' ?>>
                            3 — Dekripsi (Butuh Ciphertext &amp; Private Key)
                        </option>
                    </select>
                </div>

                <!-- Pesan -->
                <div class="space-y-2">
                    <label class="mono block text-[11px] font-semibold uppercase tracking-widest text-sky-600">
                        Input Teks / Pesan / Ciphertext
                    </label>
                    <textarea
                        name="pesan_input"
                        rows="4"
                        placeholder="Masukkan pesan asli atau ciphertext di sini…"
                        class="field-input mono w-full bg-sky-50 border border-sky-200 text-sky-900 text-[12.5px] leading-relaxed rounded-xl px-4 py-3 resize-y transition-all placeholder-sky-300"
                    ><?= htmlspecialchars($_POST['pesan_input'] ?? '') ?></textarea>
                </div>

                <!-- Kunci -->
                <div class="space-y-2">
                    <label class="mono block text-[11px] font-semibold uppercase tracking-widest text-sky-600">
                        Input Kunci (.pem string)
                    </label>
                    <textarea
                        name="kunci_input"
                        rows="5"
                        placeholder="-----BEGIN PUBLIC KEY-----&#10;...&#10;-----END PUBLIC KEY-----"
                        class="field-input mono w-full bg-sky-50 border border-sky-200 text-sky-900 text-[12.5px] leading-relaxed rounded-xl px-4 py-3 resize-y transition-all placeholder-sky-300"
                    ><?= htmlspecialchars($_POST['kunci_input'] ?? '') ?></textarea>
                </div>

                <!-- Submit -->
                <button
                    type="submit"
                    class="btn-submit w-full text-white font-semibold text-sm py-3.5 rounded-xl flex items-center justify-center gap-2 shadow-lg shadow-sky-200/60 mt-2"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 3l14 9-14 9V3z"/>
                    </svg>
                    Proses Sekarang
                </button>
            </form>

            <!-- Output -->
            <?php if ($hasil_teks !== ''): ?>
            <div class="border-t border-sky-100 bg-sky-50/50 px-7 py-6">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 bg-sky-500 rounded-full animate-pulse"></span>
                        <span class="mono text-[11px] font-semibold uppercase tracking-widest text-sky-600">
                            Layar Output Server
                        </span>
                    </div>
                    <button
                        id="copyBtn"
                        onclick="copyOutput()"
                        class="copy-btn mono flex items-center gap-1.5 text-[11px] font-semibold text-sky-500 bg-white border border-sky-200 rounded-lg px-3 py-1.5 transition-all"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                        Salin
                    </button>
                </div>
                <textarea
                    id="outputArea"
                    rows="13"
                    readonly
                    class="mono w-full bg-white border border-sky-200 text-sky-800 text-[12px] leading-relaxed rounded-xl px-4 py-3 resize-y focus:outline-none focus:border-sky-400 focus:ring-2 focus:ring-sky-100"
                ><?= htmlspecialchars($hasil_teks) ?></textarea>
            </div>
            <?php endif; ?>

        </div>

        <!-- Footer -->
        <p class="mono text-sky-300 text-[11px] mt-6 text-center">
            RSA-2048 · PHP OpenSSL · PKCS#1 v1.5 · Base64 Encoding
        </p>
    </div>

    <script>
        function copyOutput() {
            const area = document.getElementById('outputArea');
            const btn  = document.getElementById('copyBtn');
            navigator.clipboard.writeText(area.value).then(() => {
                btn.innerHTML = `<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg> Tersalin!`;
                btn.classList.add('bg-sky-100', 'text-sky-700', 'border-sky-300');
                setTimeout(() => {
                    btn.innerHTML = `<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg> Salin`;
                    btn.classList.remove('bg-sky-100', 'text-sky-700', 'border-sky-300');
                }, 2500);
            });
        }
    </script>
</body>
</html>