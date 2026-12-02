<?php
/**
 * Halaman Autentikasi User (Login & Registrasi)
 * MAKOPALA UBL
 * File: login_user.php
 */

// =====================================================
// 1. KONFIGURASI SESSION SECURITY
// =====================================================

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Strict');

$isHttps = (
    isset($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
);

ini_set('session.cookie_secure', $isHttps ? '1' : '0');

session_start();

require_once 'config/koneksi.php';

// Pastikan koneksi database tersedia
if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die('Koneksi database tidak tersedia.');
}

// =====================================================
// 2. CEK SESSION LOGIN
// =====================================================

$currentUserAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

if (!empty($_SESSION['user_logged'])) {

    if (
        isset($_SESSION['user_agent']) &&
        hash_equals(
            (string) $_SESSION['user_agent'],
            (string) $currentUserAgent
        )
    ) {
        header("Location: index.php");
        exit;
    }

    // Hancurkan session jika fingerprint tidak cocok
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
    session_start();
}

// =====================================================
// 3. GENERATE CSRF TOKEN
// =====================================================

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    strlen($_SESSION['csrf_token']) !== 64
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// =====================================================
// 4. INISIALISASI BRUTE FORCE PROTECTION
// =====================================================

// Inisialisasi secara terpisah agar tidak terjadi
// Undefined array key last_attempt_time.

if (
    !isset($_SESSION['login_attempts']) ||
    !is_numeric($_SESSION['login_attempts'])
) {
    $_SESSION['login_attempts'] = 0;
}

if (
    !isset($_SESSION['last_attempt_time']) ||
    !is_numeric($_SESSION['last_attempt_time'])
) {
    $_SESSION['last_attempt_time'] = time();
}

// Pastikan nilai session valid
$_SESSION['login_attempts'] = max(
    0,
    (int) $_SESSION['login_attempts']
);

$_SESSION['last_attempt_time'] = (int) $_SESSION['last_attempt_time'];

// Reset setelah 15 menit
if (time() - $_SESSION['last_attempt_time'] >= 900) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
}

// =====================================================
// 5. VARIABEL HALAMAN
// =====================================================

$error = "";
$success = "";

$mode = (
    isset($_GET['mode']) &&
    $_GET['mode'] === 'daftar'
) ? 'daftar' : 'login';

// =====================================================
// 6. PROSES FORM
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validasi CSRF
    $postedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($postedToken) ||
        !isset($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $postedToken)
    ) {
        http_response_code(403);
        die('Akses ditolak. Token keamanan tidak valid. Silakan muat ulang halaman.');
    }

    // =================================================
    // 7. PROSES LOGIN
    // =================================================

    if (isset($_POST['login'])) {

        $mode = 'login';

        // Cek batas percobaan login
        if ($_SESSION['login_attempts'] >= 5) {

            $elapsed = time() - $_SESSION['last_attempt_time'];
            $remaining = max(0, 900 - $elapsed);
            $minutes = (int) ceil($remaining / 60);

            $error = "Terlalu banyak percobaan login. Silakan coba lagi dalam {$minutes} menit.";

        } else {

            $identity = trim($_POST['identity'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($identity === '' || $password === '') {

                $error = "Email/NTA dan Password wajib diisi!";

            } elseif (!is_string($password)) {

                $error = "Format password tidak valid.";

            } else {

                // Prepared statement untuk login
                $query = "
                    SELECT
                        id,
                        nama_lengkap,
                        email,
                        password,
                        tipe_user,
                        nta,
                        divisi
                    FROM users
                    WHERE email = ? OR nta = ?
                    LIMIT 1
                ";

                $stmt = mysqli_prepare($koneksi, $query);

                if (!$stmt) {

                    $error = "Terjadi kesalahan sistem. Silakan coba kembali.";

                } else {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ss",
                        $identity,
                        $identity
                    );

                    mysqli_stmt_execute($stmt);

                    $result = mysqli_stmt_get_result($stmt);

                    $user = $result
                        ? mysqli_fetch_assoc($result)
                        : null;

                    if (
                        $user &&
                        password_verify($password, $user['password'])
                    ) {

                        // LOGIN BERHASIL

                        $_SESSION['login_attempts'] = 0;
                        $_SESSION['last_attempt_time'] = time();

                        // Cegah session fixation
                        session_regenerate_id(true);

                        // Simpan data user
                        $_SESSION['user_logged'] = true;
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_nama'] = $user['nama_lengkap'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_tipe'] = $user['tipe_user'] ?? 'Umum';
                        $_SESSION['user_nta'] = $user['nta'] ?? '';
                        $_SESSION['user_divisi'] = $user['divisi'] ?? '';

                        // Fingerprint browser
                        $_SESSION['user_agent'] = $currentUserAgent;

                        // Regenerasi token CSRF
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        mysqli_stmt_close($stmt);

                        header("Location: index.php");
                        exit;

                    } else {

                        // Percobaan pertama menjadi awal
                        // jendela penghitungan 15 menit.
                        if ($_SESSION['login_attempts'] === 0) {
                            $_SESSION['last_attempt_time'] = time();
                        }

                        $_SESSION['login_attempts']++;

                        // Pesan umum untuk menghindari
                        // kebocoran informasi akun.
                        $error = "Email/NTA atau password yang Anda masukkan salah.";

                    }

                    mysqli_stmt_close($stmt);
                }
            }
        }

    // =================================================
    // 8. PROSES REGISTRASI
    // =================================================

    } elseif (isset($_POST['daftar'])) {

        $mode = 'daftar';

        $nama = trim($_POST['nama_lengkap'] ?? '');
        $emailInput = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $tipeInput = $_POST['tipe_user'] ?? 'Umum';

        $tipe_user = (
            $tipeInput === 'Internal'
        ) ? 'Internal' : 'Umum';

        $nta = (
            $tipe_user === 'Internal'
        ) ? trim($_POST['nta'] ?? '') : '';

        $divisi = (
            $tipe_user === 'Internal'
        ) ? trim($_POST['divisi'] ?? '') : '';

        // Validasi nama
        if ($nama === '') {

            $error = "Nama lengkap wajib diisi!";

        } elseif (strlen($nama) > 100) {

            $error = "Nama lengkap maksimal 100 karakter!";

        // Validasi email
        } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {

            $error = "Format email tidak valid!";

        } elseif (strlen($emailInput) > 100) {

            $error = "Email terlalu panjang!";

        // Validasi password
        } elseif (!is_string($password) || strlen($password) < 6) {

            $error = "Password minimal harus 6 karakter!";

        // Validasi data internal
        } elseif (
            $tipe_user === 'Internal' &&
            ($nta === '' || $divisi === '')
        ) {

            $error = "Untuk anggota Internal, NTA dan Divisi wajib diisi!";

        } elseif (
            $tipe_user === 'Internal' &&
            !in_array(
                $divisi,
                [
                    'Mountaineering',
                    'Caving',
                    'RC/Climbing',
                    'Rafting/ORAD'
                ],
                true
            )
        ) {

            $error = "Pilihan divisi tidak valid!";

        } else {

            $email = $emailInput;

            // =========================================
            // CEK DUPLIKASI EMAIL DAN NTA
            // =========================================

            $queryCek = "
                SELECT id
                FROM users
                WHERE email = ?
                OR (? <> '' AND nta = ?)
                LIMIT 1
            ";

            $stmtCek = mysqli_prepare($koneksi, $queryCek);

            if (!$stmtCek) {

                $error = "Terjadi kesalahan saat memeriksa data.";

            } else {

                mysqli_stmt_bind_param(
                    $stmtCek,
                    "sss",
                    $email,
                    $nta,
                    $nta
                );

                mysqli_stmt_execute($stmtCek);

                $resultCek = mysqli_stmt_get_result($stmtCek);

                if (
                    $resultCek &&
                    mysqli_num_rows($resultCek) > 0
                ) {

                    $error = "Email atau NTA sudah terdaftar. Silakan login atau gunakan data lain.";

                } else {

                    // =================================
                    // HASH PASSWORD
                    // =================================

                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    if ($hashedPassword === false) {

                        $error = "Gagal mengamankan password.";

                    } else {

                        // =============================
                        // INSERT USER
                        // =============================

                        $queryInsert = "
                            INSERT INTO users
                            (
                                nama_lengkap,
                                email,
                                password,
                                tipe_user,
                                nta,
                                divisi
                            )
                            VALUES (?, ?, ?, ?, ?, ?)
                        ";

                        $stmtInsert = mysqli_prepare(
                            $koneksi,
                            $queryInsert
                        );

                        if (!$stmtInsert) {

                            $error = "Terjadi kesalahan saat membuat akun.";

                        } else {

                            mysqli_stmt_bind_param(
                                $stmtInsert,
                                "ssssss",
                                $nama,
                                $email,
                                $hashedPassword,
                                $tipe_user,
                                $nta,
                                $divisi
                            );

                            if (mysqli_stmt_execute($stmtInsert)) {

                                $success = "Pendaftaran berhasil sebagai " .
                                    (
                                        $tipe_user === 'Internal'
                                        ? 'Internal MAKOPALA'
                                        : 'Umum'
                                    ) .
                                    "! Silakan login.";

                                $mode = 'login';

                                // Regenerasi token setelah registrasi
                                $_SESSION['csrf_token'] = bin2hex(
                                    random_bytes(32)
                                );

                            } else {

                                $error = "Gagal mendaftar. Periksa kembali data Anda.";

                            }

                            mysqli_stmt_close($stmtInsert);
                        }
                    }
                }

                mysqli_stmt_close($stmtCek);
            }
        }
    }
}

// =====================================================
// 9. HELPER OUTPUT HTML
// =====================================================

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $mode === 'login' ? 'Login' : 'Daftar' ?> - MAKOPALA UBL</title>

    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Tambahan FontAwesome untuk Ikon Mata -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body {
            background: #f8fafc;
        }

        .bg-pattern {
            background-color: #0b2239;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%231e3a8a' fill-opacity='0.4'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .animate-fade-in {
            animation: fadeIn 0.4s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body class="text-slate-800 font-sans min-h-screen flex">

    <!-- LAYAR KIRI -->
    <div class="hidden lg:flex w-1/2 bg-pattern text-white flex-col justify-center items-center p-12 relative overflow-hidden">

        <div class="absolute bottom-0 w-full opacity-30">
            <svg viewBox="0 0 200 150"
                class="w-full h-full object-cover text-[#15365a] fill-current"
                preserveAspectRatio="none">

                <path d="M0,150 L50,50 L90,90 L140,30 L200,120 L200,150 Z"
                    opacity="0.6"></path>

                <path d="M0,150 L60,70 L110,110 L160,60 L200,90 L200,150 Z"
                    opacity="0.8"></path>

            </svg>
        </div>

        <div class="relative z-10 text-center max-w-md">

            <img
                src="logo.png"
                alt="Logo MAKOPALA"
                class="w-24 h-24 object-contain mx-auto mb-6 drop-shadow-xl"
                onerror="this.style.display='none'">

            <h1 class="text-4xl font-bold mb-4 tracking-wider">
                MAKOPALA UBL
            </h1>

            <p class="text-blue-200 text-lg italic font-serif">
                "Tangkas Berfikir, Tanggap & Cepat Bertindak"
            </p>

        </div>
    </div>

    <!-- LAYAR KANAN -->
    <div class="w-full lg:w-1/2 flex items-center justify-center p-6 relative overflow-y-auto">

        <div class="w-full max-w-md animate-fade-in relative z-10 my-auto">

            <!-- HEADER -->
            <div class="text-center mb-8">

                <div class="lg:hidden mb-4">

                    <img
                        src="logo.png"
                        alt="Logo MAKOPALA"
                        class="w-20 h-20 object-contain mx-auto drop-shadow-md"
                        onerror="this.style.display='none'">

                </div>

                <h2 class="text-3xl font-bold text-slate-800">
                    <?= $mode === 'login' ? 'Selamat Datang!' : 'Buat Akun Baru' ?>
                </h2>

                <p class="text-sm text-slate-500 mt-2">
                    <?= $mode === 'login'
                        ? 'Silakan masuk untuk melanjutkan peminjaman alat.'
                        : 'Daftar akun untuk meminjam perlengkapan MAKOPALA.' ?>
                </p>

            </div>

            <!-- NOTIFIKASI ERROR -->
            <?php if ($error): ?>

                <div class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-700 text-xs rounded-r-lg flex items-start gap-3 shadow-sm">

                    <svg width="18" height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        class="shrink-0 mt-0.5">

                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>

                    </svg>

                    <div><?= e($error) ?></div>

                </div>

            <?php endif; ?>

            <!-- NOTIFIKASI SUKSES -->
            <?php if ($success): ?>

                <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 text-xs rounded-r-lg flex items-start gap-3 shadow-sm">

                    <svg width="18" height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        class="shrink-0 mt-0.5">

                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>

                    </svg>

                    <div><?= e($success) ?></div>

                </div>

            <?php endif; ?>

            <!-- FORM LOGIN -->
            <?php if ($mode === 'login'): ?>

                <form action="" method="POST" class="space-y-5">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>">

                    <!-- EMAIL / NTA -->
                    <div>

                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Email / No MKP
                        </label>

                        <div class="relative">

                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">

                                <svg width="18" height="18"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2">

                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>

                                </svg>

                            </div>

                            <input
                                type="text"
                                name="identity"
                                required
                                autocomplete="username"
                                placeholder="Email atau NTA (contoh: MKP.22.045)"
                                class="w-full pl-10 pr-4 py-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 outline-none transition bg-slate-50 focus:bg-white">

                        </div>

                    </div>

                    <!-- PASSWORD -->
                    <div>

                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Password
                        </label>

                        <div class="relative">

                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">

                                <svg width="18" height="18"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2">

                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>

                                </svg>

                            </div>

                            <input
                                type="password"
                                name="password"
                                id="login-password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                                class="w-full pl-10 pr-10 py-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 outline-none transition bg-slate-50 focus:bg-white">

                            <!-- Tombol Ikon Mata Login -->
                            <button type="button" onclick="toggleLoginPassword()" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-blue-500 transition-colors focus:outline-none">
                                <i id="login-eye-icon" class="fas fa-eye"></i>
                            </button>

                        </div>

                    </div>

                    <!-- BUTTON LOGIN -->
                    <button
                        type="submit"
                        name="login"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 rounded-xl text-sm transition shadow-lg shadow-blue-500/30 flex items-center justify-center gap-2 mt-2">

                        <svg width="18" height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2">

                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                            <polyline points="10 17 15 12 10 7"></polyline>
                            <line x1="15" y1="12" x2="3" y2="12"></line>

                        </svg>

                        Masuk

                    </button>

                </form>

                <div class="mt-6 text-center text-xs text-slate-500">

                    Belum punya akun?

                    <a href="?mode=daftar"
                        class="text-blue-600 font-bold hover:underline">
                        Daftar Sekarang
                    </a>

                </div>

            <!-- FORM DAFTAR -->
            <?php else: ?>

                <form action="" method="POST" class="space-y-4">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>">

                    <!-- TIPE PEMINJAM -->
                    <div>

                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tipe Peminjam
                        </label>

                        <div class="grid grid-cols-2 gap-3 p-1 bg-slate-100 rounded-xl border border-slate-200">

                            <label class="flex items-center justify-center gap-2 py-2 px-3 rounded-lg text-xs font-bold cursor-pointer transition has-[:checked]:bg-white has-[:checked]:text-blue-600 has-[:checked]:shadow-sm text-slate-600">

                                <input
                                    type="radio"
                                    name="tipe_user"
                                    value="Umum"
                                    checked
                                    onclick="toggleInternalField(false)"
                                    class="hidden">

                                <span>Umum / Eksternal</span>

                            </label>

                            <label class="flex items-center justify-center gap-2 py-2 px-3 rounded-lg text-xs font-bold cursor-pointer transition has-[:checked]:bg-white has-[:checked]:text-blue-600 has-[:checked]:shadow-sm text-slate-600">

                                <input
                                    type="radio"
                                    name="tipe_user"
                                    value="Internal"
                                    onclick="toggleInternalField(true)"
                                    class="hidden">

                                <span>Internal MAKOPALA</span>

                            </label>

                        </div>

                    </div>

                    <!-- NAMA LENGKAP -->
                    <div>

                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Nama Organisasi
                        </label>

                        <input
                            type="text"
                            name="nama_lengkap"
                            required
                            maxlength="100"
                            placeholder="MAKOPALA"
                            class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 outline-none transition bg-slate-50 focus:bg-white">

                    </div>

                    <!-- DATA INTERNAL -->
                    <div id="field-internal"
                        class="hidden space-y-3 p-3 bg-blue-50/50 border border-blue-100 rounded-xl">

                        <div>

                            <label class="block text-[11px] font-bold text-blue-900 mb-1">
                                NTA (Nomor Tanda Anggota)
                            </label>

                            <input
                                type="text"
                                name="nta"
                                id="input-nta"
                                placeholder="Contoh: MKP.22.045"
                                class="w-full px-3 py-2 border border-blue-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none">

                        </div>

                        <div>

                            <label class="block text-[11px] font-bold text-blue-900 mb-1">
                                Divisi / Angkatan
                            </label>

                            <select
                                name="divisi"
                                id="input-divisi"
                                class="w-full px-3 py-2 border border-blue-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none">

                                <option value="">-- Pilih Divisi Utama --</option>

                                <option value="Mountaineering">
                                    Mountaineering
                                </option>

                                <option value="Caving">
                                    Caving
                                </option>

                                <option value="RC/Climbing">
                                    RC/Climbing
                                </option>

                                <option value="Rafting/ORAD">
                                    Rafting/ORAD
                                </option>

                            </select>

                        </div>

                    </div>

                    <!-- EMAIL -->
                    <div>

                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Email
                        </label>

                        <input
                            type="email"
                            name="email"
                            required
                            maxlength="100"
                            placeholder="makopala@gmail.com"
                            class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 outline-none transition bg-slate-50 focus:bg-white">

                    </div>

                    <!-- PASSWORD -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Password (Min. 6 Karakter)
                        </label>
                        
                        <div class="relative">
                            <input
                                type="password"
                                name="password"
                                id="password-input"
                                required
                                minlength="6"
                                autocomplete="new-password"
                                placeholder="••••••••••"
                                class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 outline-none transition bg-slate-50 focus:bg-white pr-10">
                            
                            <!-- Tombol Ikon Mata Daftar -->
                            <button type="button" onclick="togglePassword()" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-blue-500 transition-colors focus:outline-none">
                                <i id="eye-icon" class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- BUTTON DAFTAR -->
                    <button
                        type="submit"
                        name="daftar"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 rounded-xl text-sm transition shadow-lg shadow-blue-500/30 flex items-center justify-center gap-2 mt-2">

                        Daftar Akun

                    </button>

                </form>

                <div class="mt-6 text-center text-xs text-slate-500">

                    Sudah punya akun?

                    <a href="?mode=login"
                        class="text-blue-600 font-bold hover:underline">
                        Login di sini
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </div>

    <!-- JAVASCRIPT -->
    <script>
        // Fungsi Ikon Mata untuk Form Login
        function toggleLoginPassword() {
            const input = document.getElementById('login-password');
            const icon = document.getElementById('login-eye-icon');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Fungsi Ikon Mata untuk Form Daftar
        function togglePassword() {
            const input = document.getElementById('password-input');
            const icon = document.getElementById('eye-icon');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        function toggleInternalField(isInternal) {
            const fieldInternal = document.getElementById('field-internal');
            const inputNta = document.getElementById('input-nta');
            const inputDivisi = document.getElementById('input-divisi');

            if (!fieldInternal || !inputNta || !inputDivisi) {
                return;
            }

            if (isInternal) {
                fieldInternal.classList.remove('hidden');
                inputNta.setAttribute('required', 'required');
                inputDivisi.setAttribute('required', 'required');
            } else {
                fieldInternal.classList.add('hidden');
                inputNta.removeAttribute('required');
                inputDivisi.removeAttribute('required');
                inputNta.value = '';
                inputDivisi.value = '';
            }
        }
    </script>

</body>
</html>