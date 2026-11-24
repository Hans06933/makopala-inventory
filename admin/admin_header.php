<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek autentikasi admin
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header("Location: login.php");
    exit;
}

require_once '../config/koneksi.php';

$id_admin = $_SESSION['admin_id'] ?? 1;

// Ambil data admin terbaru dari database
$q_admin = mysqli_query($koneksi, "SELECT nama_lengkap, foto FROM admin WHERE id = $id_admin");
$data_admin = mysqli_fetch_assoc($q_admin);

$user_nama = $data_admin['nama_lengkap'] ?? 'Administrator';
$user_foto = $data_admin['foto'] ?? '';

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - MAKOPALA Universitas Budi Luhur</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .bg-sidebar { background-color: #0b2239; }
        .bg-sidebar-active { background-color: #2b76d6; }
        .hover-sidebar:hover { background-color: rgba(255, 255, 255, 0.1); }
        .mountain-bg { background: linear-gradient(to bottom, transparent 0%, #0b2239 100%); }
        .sidebar-transition { transition: transform 0.3s ease-in-out; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 font-sans min-h-screen flex overflow-x-hidden">

    <!-- OVERLAY GELAP (HP) -->
    <div id="mobile-overlay" class="fixed inset-0 bg-black/50 z-40 hidden transition-opacity md:hidden" onclick="toggleSidebar()"></div>

    <!-- SIDEBAR KIRI -->
    <aside id="sidebar" class="w-64 bg-sidebar text-white flex-col flex justify-between fixed h-full left-0 top-0 overflow-hidden z-50 transform -translate-x-full md:translate-x-0 sidebar-transition shadow-2xl md:shadow-none">
        
        <!-- Background Gunung -->
        <div class="absolute bottom-0 left-0 w-full h-[45%] pointer-events-none opacity-80 mountain-bg">
            <svg viewBox="0 0 200 150" class="w-full h-full object-cover text-[#15365a] fill-current" preserveAspectRatio="none">
                <path d="M0,150 L50,50 L90,90 L140,30 L200,120 L200,150 Z" opacity="0.6"></path>
                <path d="M0,150 L60,70 L110,110 L160,60 L200,90 L200,150 Z" opacity="0.8"></path>
                <path d="M0,150 L0,130 Q10,120 20,130 Q30,110 40,130 Q50,115 60,130 Q70,120 80,130 Q90,115 100,130 Q110,120 120,130 Q130,115 140,130 Q150,120 160,130 Q170,110 180,130 Q190,120 200,130 L200,150 Z" class="text-[#081a2e]"></path>
            </svg>
        </div>

        <div class="relative z-10 flex flex-col h-full">
            <!-- Tombol Close Sidebar (HP) -->
            <button onclick="toggleSidebar()" class="md:hidden absolute top-4 right-4 text-slate-300 hover:text-white p-2 z-50">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>

            <!-- Logo Kustom Sidebar -->
            <div class="px-6 py-8 flex items-center gap-3">
                <img src="../logo.png" alt="Logo MAKOPALA" class="w-10 h-10 object-contain drop-shadow-md">
                <div>
                    <h2 class="text-sm font-bold leading-tight tracking-wider">MAKOPALA</h2>
                    <p class="text-[9px] text-blue-200 tracking-wider uppercase">UNIVERSITAS BUDI LUHUR</p>
                </div>
            </div>

            <!-- Menu Navigasi -->
            <nav class="px-4 mt-2 space-y-1.5 flex-1 overflow-y-auto">
                <a href="index.php" class="flex items-center gap-4 px-4 py-3 rounded-lg <?= $current_page == 'index.php' ? 'bg-sidebar-active font-semibold text-white' : 'text-blue-100 hover-sidebar transition' ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    <span class="text-sm">Dashboard</span>
                </a>
                <a href="peralatan.php" class="flex items-center gap-4 px-4 py-3 rounded-lg <?= $current_page == 'peralatan.php' ? 'bg-sidebar-active font-semibold text-white' : 'text-blue-100 hover-sidebar transition' ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                    <span class="text-sm">Data Alat</span>
                </a>
                <a href="peminjaman.php" class="flex items-center gap-4 px-4 py-3 rounded-lg <?= $current_page == 'peminjaman.php' ? 'bg-sidebar-active font-semibold text-white' : 'text-blue-100 hover-sidebar transition' ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    <span class="text-sm">Pengajuan</span>
                </a>
                <a href="riwayat.php" class="flex items-center gap-4 px-4 py-3 rounded-lg <?= $current_page == 'riwayat.php' ? 'bg-sidebar-active font-semibold text-white' : 'text-blue-100 hover-sidebar transition' ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <span class="text-sm">Riwayat</span>
                </a>
                <a href="profil.php" class="flex items-center gap-4 px-4 py-3 rounded-lg <?= $current_page == 'profil.php' ? 'bg-sidebar-active font-semibold text-white' : 'text-blue-100 hover-sidebar transition' ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    <span class="text-sm">Profil</span>
                </a>
                
                <hr class="border-blue-800 my-2">
                
                <a href="logout.php" onclick="return confirm('Keluar dari sistem admin?')" class="flex items-center gap-4 px-4 py-3 rounded-lg text-rose-300 hover:bg-rose-900/30 transition">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    <span class="text-sm">Logout</span>
                </a>
            </nav>
        </div>

        <!-- Quote Bawah -->
        <div class="relative z-10 p-6 mb-4 text-center shrink-0">
            <p class="text-sm italic font-serif text-blue-100 leading-relaxed">"Tangkas Berfikir, Tanggap & Cepat Bertindak</p>
            <div class="mt-4 flex items-center justify-center gap-2">
                <div class="h-px bg-blue-300/30 w-8"></div>
                <span class="text-[10px] font-bold tracking-widest text-blue-300">MAKOPALA UBL</span>
                <div class="h-px bg-blue-300/30 w-8"></div>
            </div>
        </div>
    </aside>

    <!-- AREA KONTEN UTAMA -->
    <div class="flex-1 flex flex-col min-h-screen md:ml-64 w-full transition-all duration-300">
        
        <!-- NAVBAR ATAS -->
        <header class="bg-white shadow-sm border-b border-slate-200 px-3 md:px-6 py-2 md:py-3 flex justify-between items-center z-30 sticky top-0 shrink-0">
            
            <div class="flex items-center gap-2 md:gap-4">
                <!-- TOMBOL HAMBURGER (HP) -->
                <button type="button" onclick="toggleSidebar()" class="md:hidden relative z-50 text-slate-600 hover:text-blue-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                </button>

                <!-- LOGO DI SAMPING HAMBURGER (Khusus HP) -->
                <img src="../logo.png" alt="Logo" class="w-8 h-8 object-contain md:hidden">

                <!-- Judul Halaman (Tampil di HP dan Laptop) -->
                <h1 class="text-sm md:text-lg font-bold text-slate-800 ml-1 md:ml-0">Perlengkapan MKP</h1>
            </div>

            <!-- KANAN: Profil -->
            <div class="flex items-center gap-2 md:gap-3">
                <span class="text-[10px] md:text-xs bg-blue-50 text-blue-700 border border-blue-100 px-2.5 py-1 rounded-full font-semibold hidden sm:block">Administrator</span>
                
                <div class="flex items-center gap-2 md:gap-3 border-l border-slate-200 pl-2 md:pl-4">
                    
                    <!-- AVATAR FOTO PROFIL (Dinamis) -->
                    <div class="w-8 h-8 md:w-9 md:h-9 rounded-full bg-gradient-to-br from-blue-500 to-blue-700 text-white flex items-center justify-center font-bold text-sm shadow-sm overflow-hidden border border-slate-200">
                        <?php if (!empty($user_foto) && file_exists("../assets/img/" . $user_foto)): ?>
                            <img src="../assets/img/<?= htmlspecialchars($user_foto) ?>" alt="Profil" class="w-full h-full object-cover">
                        <?php else: ?>
                            <?= strtoupper(substr($user_nama, 0, 1)) ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="hidden lg:block text-left">
                        <p class="text-xs font-bold text-slate-800 leading-tight"><?= htmlspecialchars($user_nama) ?></p>
                        <p class="text-[10px] text-slate-500">Admin Sistem</p>
                    </div>
                </div>
            </div>
        </header>

        <!-- SCRIPT JAVASCRIPT SIDEBAR -->
        <script>
            function toggleSidebar() {
                const sidebar = document.getElementById('sidebar');
                const overlay = document.getElementById('mobile-overlay');
                
                if (!sidebar || !overlay) return;

                if (sidebar.classList.contains('-translate-x-full')) {
                    sidebar.classList.remove('-translate-x-full');
                    sidebar.classList.add('translate-x-0');
                    overlay.classList.remove('hidden');
                } else {
                    sidebar.classList.add('-translate-x-full');
                    sidebar.classList.remove('translate-x-0');
                    overlay.classList.add('hidden');
                }
            }
        </script>

        <!-- WRAPPER KONTEN (Dibuka di sini, ditutup di admin_footer.php) -->
        <main class="flex-1 p-4 md:p-6 bg-slate-50">