<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| LOGIN ADMIN PERKAP MAKOPALA
|--------------------------------------------------------------------------
*/

// =====================================================
// 1. KONFIGURASI SESSION
// =====================================================
$isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

// Header keamanan
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// =====================================================
// 2. KONEKSI DATABASE
// =====================================================
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    error_log('Login admin: koneksi database tidak tersedia.');
    http_response_code(500);
    exit('Terjadi kesalahan pada server. Silakan coba kembali.');
}

// =====================================================
// 3. KONFIGURASI KEAMANAN
// =====================================================
$max_attempts = 5;
$lockout_time = 15 * 60; // 15 menit

$error = '';
$loginLocked = false;

// =====================================================
// 4. CEK SESSION LOGIN
// =====================================================
if (isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true && isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

// =====================================================
// 5. INISIALISASI PERCOBAAN LOGIN
// =====================================================
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}
if (!isset($_SESSION['last_login_attempt'])) {
    $_SESSION['last_login_attempt'] = 0;
}

$_SESSION['login_attempts'] = max(0, (int) $_SESSION['login_attempts']);
$_SESSION['last_login_attempt'] = max(0, (int) $_SESSION['last_login_attempt']);

// =====================================================
// 6. PEMERIKSAAN PENGUNCIAN LOGIN
// =====================================================
$timeRemaining = 0;

if ($_SESSION['login_attempts'] >= $max_attempts) {
    $elapsed = time() - $_SESSION['last_login_attempt'];
    $timeRemaining = $lockout_time - $elapsed;

    if ($timeRemaining > 0) {
        $loginLocked = true;
        $error = 'Terlalu banyak percobaan login. Silakan coba kembali dalam ' . ceil($timeRemaining / 60) . ' menit.';
    } else {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['last_login_attempt'] = 0;
        $timeRemaining = 0;
    }
}

// =====================================================
// 7. GENERATE TOKEN CSRF
// =====================================================
if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// =====================================================
// 8. PROSES LOGIN
// =====================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$loginLocked) {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        http_response_code(403);
        $error = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } else {
        $usernameInput = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if (!is_string($usernameInput) || !is_string($password)) {
            $error = 'Format input tidak valid.';
        } else {
            $username = trim($usernameInput);

            if ($username === '' || $password === '' || strlen($username) > 100 || strlen($password) > 1024) {
                $error = 'Username atau password salah.';
            } else {
                $stmt = mysqli_prepare($koneksi, "SELECT id, username, password, nama_lengkap, foto FROM admin WHERE username = ? LIMIT 1");

                if (!$stmt) {
                    error_log('Login admin: prepared statement gagal dibuat.');
                    http_response_code(500);
                    $error = 'Terjadi kesalahan pada server. Silakan coba kembali.';
                } else {
                    mysqli_stmt_bind_param($stmt, 's', $username);

                    if (!mysqli_stmt_execute($stmt)) {
                        error_log('Login admin: eksekusi query gagal.');
                        http_response_code(500);
                        $error = 'Terjadi kesalahan pada server. Silakan coba kembali.';
                    } else {
                        $result = mysqli_stmt_get_result($stmt);
                        $row = $result ? mysqli_fetch_assoc($result) : null;

                        $loginSuccess = ($row !== null && isset($row['password']) && is_string($row['password']) && password_verify($password, $row['password']));

                        if ($loginSuccess) {
                            session_regenerate_id(true);

                            $_SESSION['admin_logged'] = true;
                            $_SESSION['admin_id'] = $row['id'];
                            $_SESSION['admin_username'] = $row['username'];
                            $_SESSION['admin_nama'] = $row['nama_lengkap'];
                            $_SESSION['admin_foto'] = $row['foto'] ?? '';

                            $_SESSION['login_attempts'] = 0;
                            $_SESSION['last_login_attempt'] = 0;
                            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                            mysqli_stmt_close($stmt);
                            header('Location: index.php');
                            exit;
                        } else {
                            $_SESSION['login_attempts']++;
                            $_SESSION['last_login_attempt'] = time();
                            $error = 'Username atau password salah.';

                            if ($_SESSION['login_attempts'] >= $max_attempts) {
                                $loginLocked = true;
                                $timeRemaining = $lockout_time;
                                $error = 'Terlalu banyak percobaan login. Silakan coba kembali dalam 15 menit.';
                            }
                        }
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}

// =====================================================
// 9. STATUS INPUT FORM
// =====================================================
$inputDisabled = $loginLocked;
$csrfTokenForForm = htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
$errorEscaped = htmlspecialchars($error, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Login Admin - MAKOPALA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: linear-gradient(135deg, #0b2239 0%, #1e3a8a 100%); }
        .login-card { animation: fadeIn 0.5s ease-out; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }
        input:focus { outline: none; }
    </style>
</head>

<body class="text-slate-800 flex items-center justify-center min-h-screen font-sans p-4 relative overflow-hidden">

    <!-- Ornamen background -->
    <div class="absolute inset-0 overflow-hidden z-0 pointer-events-none" aria-hidden="true">
        <svg class="absolute -bottom-24 -left-24 text-white/5 w-96 h-96" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
            <path d="M3 20l9-16 9 16" />
        </svg>
        <svg class="absolute -top-24 -right-24 text-white/5 w-96 h-96 transform rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
            <path d="M3 20l9-16 9 16" />
        </svg>
    </div>

    <!-- Card login -->
    <main class="login-card bg-white p-8 md:p-10 rounded-3xl shadow-2xl w-full max-w-md border border-white/20 relative z-10">
        
        <!-- Logo dan judul -->
        <div class="text-center mb-8">
            <img src="../logo.png" alt="Logo MAKOPALA" class="w-20 h-20 object-contain mx-auto mb-4 drop-shadow-md" onerror="this.style.display='none'">
            <h1 class="text-xl font-bold text-slate-800 tracking-wide">ADMIN PERKAP MAKOPALA</h1>
            <p class="text-xs text-slate-500 mt-2">Silakan masuk untuk mengelola inventaris perlengkapan.</p>
        </div>

        <!-- Notifikasi error -->
        <?php if ($error !== ''): ?>
            <div class="mb-6 p-4 bg-rose-50 border border-rose-100 text-rose-700 rounded-xl text-xs flex items-start gap-3 shadow-sm" role="alert">
                <div class="bg-rose-100 p-1.5 rounded-full shrink-0">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
                <div class="leading-relaxed pt-0.5"><?= $errorEscaped ?></div>
            </div>
        <?php endif; ?>

        <!-- Form login -->
        <form action="" method="POST" class="space-y-5" autocomplete="on">
            
            <input type="hidden" name="csrf_token" value="<?= $csrfTokenForForm ?>">

            <!-- Username -->
            <div>
                <label for="username" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wider">Username</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </div>
                    <input type="text" id="username" name="username" required autofocus maxlength="100" autocomplete="username" placeholder="Masukkan username"
                        <?= $inputDisabled ? 'disabled' : '' ?>
                        class="w-full pl-11 pr-4 py-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition bg-slate-50 focus:bg-white disabled:opacity-50 text-slate-800">
                </div>
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wider">Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </div>
                    <input type="password" id="password" name="password" required maxlength="1024" autocomplete="current-password" placeholder="Masukkan password"
                        <?= $inputDisabled ? 'disabled' : '' ?>
                        class="w-full pl-11 pr-4 py-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition bg-slate-50 focus:bg-white disabled:opacity-50 text-slate-800">
                </div>
            </div>

            <!-- Tombol login -->
            <button type="submit" <?= $inputDisabled ? 'disabled' : '' ?>
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 px-4 rounded-xl text-sm transition shadow-lg shadow-blue-500/30 flex items-center justify-center gap-2 mt-4 disabled:opacity-50 disabled:cursor-not-allowed group">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="group-hover:translate-x-1 transition-transform" aria-hidden="true">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                    <polyline points="10 17 15 12 10 7"></polyline>
                    <line x1="15" y1="12" x2="3" y2="12"></line>
                </svg>
                Masuk ke Dashboard
            </button>

        </form>

        <!-- Kembali ke website -->
        <div class="mt-8 text-center border-t border-slate-100 pt-6">
            <a href="../index.php" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-blue-600 transition">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                Kembali ke Website Utama
            </a>
        </div>

        <!-- Footer -->
        <div class="text-center mt-6">
            <p class="text-[10px] text-slate-400 font-medium tracking-wide">
                MAKOPALA UBL &bull; SECURE ADMIN ACCESS
            </p>
        </div>

    </main>

</body>
</html>