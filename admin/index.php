<?php
require_once '../config/koneksi.php';

// ==========================================
// 1. AMBIL STATISTIK DARI DATABASE
// ==========================================
$total_alat = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM peralatan"))['total'];

// Statistik jumlah pengajuan (dihitung unik per nomor peminjaman)
$total_pending = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(DISTINCT nomor_peminjaman) as total FROM peminjaman WHERE status = 'Pending'"))['total'];
$total_dipinjam = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(DISTINCT nomor_peminjaman) as total FROM peminjaman WHERE status IN ('Disetujui', 'Dipinjam')"))['total'];

$total_rusak = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM peralatan WHERE kondisi != 'Baik'"))['total'];

// ==========================================
// 2. AMBIL 5 PENGAJUAN TERBARU (GROUP BY NOMOR)
// ==========================================
$query_terbaru = "SELECT p.nomor_peminjaman, p.nama_peminjam, p.tgl_pengajuan, p.status,
                         GROUP_CONCAT(CONCAT(a.nama_alat, '::', p.jumlah_pinjam) SEPARATOR '||') as alat_jumlah
                  FROM peminjaman p 
                  JOIN peralatan a ON p.id_alat = a.id 
                  GROUP BY p.nomor_peminjaman 
                  ORDER BY p.tgl_pengajuan DESC 
                  LIMIT 5";
$result_terbaru = mysqli_query($koneksi, $query_terbaru);

// Panggil Header Admin
include 'admin_header.php';
?>

<!-- ======================= ISI KONTEN ======================= -->
<div class="max-w-7xl mx-auto space-y-6">

    <!-- Judul Halaman & Tombol Aksi -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Dashboard Overview</h2>
            <p class="text-sm text-slate-500 mt-1">Ringkasan data inventaris dan aktivitas peminjaman.</p>
        </div>
        <a href="peralatan.php" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm flex items-center gap-2">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            Kelola Peralatan
        </a>
    </div>

    <!-- Cards Statistik (Dengan Ikon) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
        <!-- Total Alat -->
        <div class="bg-white p-4 md:p-5 rounded-xl shadow-sm border border-slate-200 flex items-center gap-4 hover:shadow-md transition">
            <div class="bg-slate-100 text-slate-600 p-3 rounded-lg shrink-0 hidden sm:block">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
            </div>
            <div>
                <p class="text-[10px] md:text-xs text-slate-500 font-semibold uppercase tracking-wider mb-1">Total Alat</p>
                <h3 class="text-xl md:text-2xl font-bold text-slate-800"><?= $total_alat ?></h3>
            </div>
        </div>

        <!-- Pending Approval -->
        <div class="bg-white p-4 md:p-5 rounded-xl shadow-sm border border-slate-200 flex items-center gap-4 hover:shadow-md transition">
            <div class="bg-amber-100 text-amber-600 p-3 rounded-lg shrink-0 hidden sm:block">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            </div>
            <div>
                <p class="text-[10px] md:text-xs text-amber-600 font-semibold uppercase tracking-wider mb-1">Pending</p>
                <h3 class="text-xl md:text-2xl font-bold text-amber-600"><?= $total_pending ?></h3>
            </div>
        </div>

        <!-- Sedang Dipinjam -->
        <div class="bg-white p-4 md:p-5 rounded-xl shadow-sm border border-slate-200 flex items-center gap-4 hover:shadow-md transition">
            <div class="bg-blue-100 text-blue-600 p-3 rounded-lg shrink-0 hidden sm:block">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
            </div>
            <div>
                <p class="text-[10px] md:text-xs text-blue-600 font-semibold uppercase tracking-wider mb-1">Dipinjam</p>
                <h3 class="text-xl md:text-2xl font-bold text-blue-600"><?= $total_dipinjam ?></h3>
            </div>
        </div>

        <!-- Alat Rusak -->
        <div class="bg-white p-4 md:p-5 rounded-xl shadow-sm border border-slate-200 flex items-center gap-4 hover:shadow-md transition">
            <div class="bg-rose-100 text-rose-600 p-3 rounded-lg shrink-0 hidden sm:block">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
            </div>
            <div>
                <p class="text-[10px] md:text-xs text-rose-600 font-semibold uppercase tracking-wider mb-1">Rusak</p>
                <h3 class="text-xl md:text-2xl font-bold text-rose-600"><?= $total_rusak ?></h3>
            </div>
        </div>
    </div>

    <!-- Grid Layout Bawah (Banner & Tabel) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Kolom Kiri: Banner Selamat Datang (1/3 Lebar) -->
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-gradient-to-br from-blue-700 to-slate-900 p-6 rounded-xl text-white shadow-md relative overflow-hidden">
                <!-- Ornamen -->
                <div class="absolute -right-4 -bottom-4 opacity-10">
                    <svg width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 20l9-16 9 16" /></svg>
                </div>
                
                <h2 class="font-bold text-lg mb-2 relative z-10">Halo, <?= htmlspecialchars($_SESSION['admin_nama'] ?? 'Admin') ?>! 👋</h2>
                <p class="text-sm text-blue-100 mb-4 relative z-10 leading-relaxed">Selamat datang di Panel Pengurus Perlengkapan MAKOPALA. Pantau dan kelola inventaris dengan bijak.</p>
                
                <div class="bg-white/10 p-3 rounded-lg border border-white/20 backdrop-blur-sm relative z-10">
                    <p class="text-xs text-blue-200 italic">"Tangkas Berfikir, Tanggap & Cepat Bertindak"</p>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Tabel Pengajuan Terbaru (2/3 Lebar) -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <h3 class="font-bold text-slate-800 flex items-center gap-2">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-blue-600"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    Pengajuan Terbaru
                </h3>
                <a href="peminjaman.php" class="text-xs text-blue-600 font-semibold hover:underline">Lihat Semua</a>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="bg-white border-b border-slate-100 text-slate-400 uppercase text-[10px] tracking-wider">
                            <th class="py-3 px-4 font-semibold">Peminjam</th>
                            <th class="py-3 px-4 font-semibold">Alat</th>
                            <th class="py-3 px-4 font-semibold text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (mysqli_num_rows($result_terbaru) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result_terbaru)): 
                                $badge = 'bg-amber-100 text-amber-700';
                                if ($row['status'] == 'Disetujui' || $row['status'] == 'Dipinjam') $badge = 'bg-blue-100 text-blue-700';
                                if ($row['status'] == 'Ditolak') $badge = 'bg-rose-100 text-rose-700';
                                if ($row['status'] == 'Dikembalikan') $badge = 'bg-emerald-100 text-emerald-700';
                            ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="py-3 px-4 align-top">
                                        <div class="font-bold text-slate-800 text-xs md:text-sm truncate max-w-[120px]"><?= htmlspecialchars($row['nama_peminjam']) ?></div>
                                        <div class="text-[10px] text-slate-500"><?= date('d M Y', strtotime($row['tgl_pengajuan'])) ?></div>
                                    </td>
                                    <td class="py-3 px-4 align-top">
                                        <!-- TAMPILAN ALAT & JUMLAH BERDAMPINGAN -->
                                        <div class="space-y-1">
                                            <?php 
                                            $alat_list = explode('||', $row['alat_jumlah']);
                                            foreach ($alat_list as $item) {
                                                $parts = explode('::', $item);
                                                $nama = $parts[0] ?? '';
                                                $jml = $parts[1] ?? '';
                                                echo '<div class="flex justify-between items-center text-xs gap-4 border-b border-slate-100 pb-1 mb-1 last:border-0 last:mb-0">';
                                                echo '  <span class="text-slate-700 truncate max-w-[150px]" title="'.$nama.'">'.$nama.'</span>';
                                                echo '  <span class="font-bold text-blue-600 whitespace-nowrap">'.$jml.' unit</span>';
                                                echo '</div>';
                                            }
                                            ?>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center align-top">
                                        <span class="<?= $badge ?> px-2.5 py-1 rounded-full text-[10px] font-bold whitespace-nowrap">
                                            <?= $row['status'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="py-8 text-center text-slate-400 text-sm">Belum ada pengajuan terbaru.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php
// Panggil Footer Admin
include 'admin_footer.php';
?>