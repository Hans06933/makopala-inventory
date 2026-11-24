<?php
// Memulai session di paling atas
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==========================================
// KUNCI HALAMAN: WAJIB LOGIN
// ==========================================
if (!isset($_SESSION['user_logged']) || $_SESSION['user_logged'] !== true) {
    header("Location: login_user.php");
    exit;
}

require_once 'config/koneksi.php';

$q_aktif = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM peminjaman WHERE status IN ('Disetujui', 'Dipinjam')");
$total_aktif = mysqli_fetch_assoc($q_aktif)['total'] ?? 0;

$q_tersedia = mysqli_query($koneksi, "SELECT SUM(stok_tersedia) as total FROM peralatan");
$total_tersedia = mysqli_fetch_assoc($q_tersedia)['total'] ?? 0;

$q_total = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM peminjaman");
$total_peminjaman = mysqli_fetch_assoc($q_total)['total'] ?? 0;

$keyword = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, trim($_GET['cari'])) : '';

// ==========================================
// QUERY KATALOG (Mendukung pencarian multi-kategori)
// ==========================================
$query_alat = "SELECT * FROM peralatan";
if (!empty($keyword)) {
    // Gunakan LIKE agar jika mencari "Caving" tetap muncul alat dengan kategori "Caving, RC/Climbing"
    $query_alat .= " WHERE nama_alat LIKE '%$keyword%' OR kategori LIKE '%$keyword%'";
}
$query_alat .= " ORDER BY kategori ASC, nama_alat ASC";
$result_katalog = mysqli_query($koneksi, $query_alat); 

// ==========================================
// QUERY KATEGORI (Pecah kategori gabungan agar jadi tombol terpisah)
// ==========================================
$query_kategori = "SELECT DISTINCT kategori FROM peralatan WHERE kategori IS NOT NULL AND kategori != ''";
$result_kategori = mysqli_query($koneksi, $query_kategori);

$kategori_list = [];
while ($row_kat = mysqli_fetch_assoc($result_kategori)) {
    // Jika di database formatnya "Caving, RC/Climbing", pecah berdasarkan koma
    $pisah_koma = explode(',', $row_kat['kategori']);
    foreach ($pisah_koma as $kat) {
        $kat_bersih = trim($kat);
        if (!empty($kat_bersih) && !in_array($kat_bersih, $kategori_list)) {
            $kategori_list[] = $kat_bersih;
        }
    }
}
// Urutkan kategori secara alfabetis
sort($kategori_list);

$query_riwayat = "SELECT p.*, a.nama_alat FROM peminjaman p JOIN peralatan a ON p.id_alat = a.id ORDER BY p.tgl_pengajuan DESC LIMIT 5";
$result_riwayat = mysqli_query($koneksi, $query_riwayat);
?>

<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6 p-4 md:p-0">

    <!-- BANNER HALO & STATISTIK -->
    <div class="bg-gradient-to-r from-slate-900 to-blue-900 rounded-xl p-6 text-white relative overflow-hidden shadow-lg">
        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center">
            <div>
                <h2 class="text-xl md:text-2xl font-bold mb-1">Halo, <?= htmlspecialchars($_SESSION['user_nama'] ?? 'Sobat Pecinta Alam') ?> 👋</h2>
                <p class="text-xs md:text-sm text-blue-200 mb-5 md:mb-6 max-w-lg">Selamat datang di Sistem Perlengkapan dan Peminjaman Peralatan MAKOPALA Universitas Budi Luhur.</p>

                <!-- Teks Ketentuan yang sudah dirapikan -->
                <div class="bg-white/10 border border-white/20 rounded-lg p-3 md:p-4 mb-6 max-w-lg backdrop-blur-sm">
                    <p class="text-xs md:text-sm font-bold text-white mb-1">KETENTUAN :</p>
                    <p class="text-[11px] md:text-xs text-blue-100 leading-relaxed">
                        Peminjam wajib menyerahkan Foto Identitas yang Berlaku (KTP / KTM) saat melakukan pengambilan peralatan di sekretariat.
                    </p>
                </div>
                
                <div class="flex flex-wrap gap-3 md:gap-4">
                    <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-lg px-3 md:px-4 py-2 flex items-center gap-2 md:gap-3">
                        <div class="bg-blue-500/30 p-1.5 md:p-2 rounded-full text-blue-200"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></div>
                        <div>
                            <p class="text-[9px] md:text-[10px] text-blue-200">Peminjaman Aktif</p>
                            <p class="text-base md:text-lg font-bold leading-none"><?= number_format($total_aktif, 0, ',', '.') ?></p>
                        </div>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-lg px-3 md:px-4 py-2 flex items-center gap-2 md:gap-3">
                        <div class="bg-emerald-500/30 p-1.5 md:p-2 rounded-full text-emerald-200"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg></div>
                        <div>
                            <p class="text-[9px] md:text-[10px] text-blue-200">Alat Tersedia</p>
                            <p class="text-base md:text-lg font-bold leading-none"><?= number_format($total_tersedia, 0, ',', '.') ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="hidden md:block text-right mt-4 md:mt-0 opacity-50">
                <h3 class="text-2xl md:text-3xl font-serif italic text-white/80">Salam Lestari<br>Lestari!</h3>
            </div>
        </div>
    </div>

    <!-- GRID KATALOG & RIWAYAT -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- KIRI: KATALOG ALAT -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 p-4 md:p-6">
            
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4">
                <h3 class="text-lg font-bold text-slate-800">Daftar Peralatan</h3>
                
                <!-- FORM PENCARIAN -->
                <form action="" method="GET" class="relative w-full sm:w-64">
                    <input type="text" name="cari" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari nama alat atau kategori..." class="w-full pl-9 pr-8 py-2 border border-slate-300 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition bg-slate-50 focus:bg-white">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <?php if(!empty($keyword)): ?>
                        <a href="index.php" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Filter Kategori (Diperbaiki) -->
            <div class="flex gap-2 mb-6 overflow-x-auto pb-2 scrollbar-hide">
                <a href="index.php" class="filter-btn <?= empty($keyword) ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?> px-4 py-1.5 rounded-full text-[11px] md:text-xs font-semibold whitespace-nowrap transition shadow-sm">Semua Alat</a>
                <?php if (!empty($kategori_list)): ?>
                    <?php foreach ($kategori_list as $kat): ?>
                        <a href="index.php?cari=<?= urlencode($kat) ?>" class="filter-btn <?= (strtolower($keyword) == strtolower($kat)) ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?> px-4 py-1.5 rounded-full text-[11px] md:text-xs font-semibold whitespace-nowrap transition">
                            <?= htmlspecialchars($kat) ?>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Grid Card Alat -->
            <div class="grid grid-cols-2 md:grid-cols-3 gap-3 md:gap-4">
                <?php if (mysqli_num_rows($result_katalog) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($result_katalog)): ?>
                        <div class="border border-slate-200 rounded-xl p-3 hover:shadow-lg transition duration-300 group flex flex-col justify-between">
                            <div>
                                <div class="w-full h-24 md:h-32 bg-slate-100 rounded-lg mb-3 flex items-center justify-center overflow-hidden">
                                    <?php 
                                    $nama_file = $row['gambar'] ?? '';
                                    $path_fisik = __DIR__ . '/admin/' . $nama_file;
                                    $path_url = 'admin/' . $nama_file; 
                                    
                                    if (!empty($nama_file) && file_exists($path_fisik)): 
                                    ?>
                                        <img src="<?= $path_url ?>" alt="<?= htmlspecialchars($row['nama_alat']) ?>" class="object-cover w-full h-full group-hover:scale-105 transition duration-300">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/150x150?text=<?= urlencode($row['nama_alat']) ?>" alt="<?= htmlspecialchars($row['nama_alat']) ?>" class="object-cover w-full h-full group-hover:scale-105 transition duration-300">
                                    <?php endif; ?>
                                </div>
                                <h4 class="font-bold text-xs md:text-sm text-slate-800 truncate"><?= htmlspecialchars($row['nama_alat']) ?></h4>
                                <p class="text-[10px] md:text-xs text-slate-500 mb-2 truncate" title="<?= htmlspecialchars($row['kategori']) ?>"><?= htmlspecialchars($row['kategori']) ?></p>
                                <div class="flex items-center gap-1.5 mb-3">
                                    <div class="w-2 h-2 rounded-full <?= $row['stok_tersedia'] > 0 ? 'bg-emerald-500' : 'bg-rose-500' ?>"></div>
                                    <span class="text-[10px] md:text-xs <?= $row['stok_tersedia'] > 0 ? 'text-emerald-600 font-semibold' : 'text-rose-600' ?>">
                                        <?= $row['stok_tersedia'] > 0 ? 'Tersedia: ' . $row['stok_tersedia'] : 'Habis' ?>
                                    </span>
                                </div>
                            </div>
                            
                            <?php if ($row['stok_tersedia'] > 0): ?>
                                <a href="peminjaman.php?alat_id=<?= $row['id'] ?>" class="block w-full text-center bg-blue-600 hover:bg-blue-700 text-white text-[11px] md:text-xs font-bold py-2 rounded-lg transition shadow-sm">
                                    Ajukan Pinjam
                                </a>
                            <?php else: ?>
                                <button disabled class="w-full bg-slate-100 text-slate-400 text-[11px] md:text-xs font-bold py-2 rounded-lg cursor-not-allowed">
                                    Stok Habis
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-span-full py-8 text-center text-slate-400 text-sm">Peralatan tidak ditemukan.</div>
                <?php endif; ?>
            </div>
            
            <!-- Footer Info Jumlah -->
            <div class="mt-6 flex justify-end">
                <p class="text-xs text-slate-500">Menampilkan <span class="font-bold text-slate-700"><?= mysqli_num_rows($result_katalog) ?></span> peralatan</p>
            </div>
        </div>

        <!-- KANAN: RIWAYAT -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 md:p-5">
                <div class="flex justify-between items-center mb-3 pb-2 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-blue-600"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        Riwayat Terakhir
                    </h3>
                    <a href="riwayat.php" class="text-[11px] text-blue-600 hover:underline">Lihat Semua</a>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-[11px]">
                        <thead>
                            <tr class="text-slate-400 border-b border-slate-100">
                                <th class="pb-2 font-semibold">Nama Alat</th>
                                <th class="pb-2 font-semibold">Tgl</th>
                                <th class="pb-2 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php if (mysqli_num_rows($result_riwayat) > 0): ?>
                                <?php while ($riwayat = mysqli_fetch_assoc($result_riwayat)): 
                                    $tgl = date('d/m/y', strtotime($riwayat['tgl_pinjam']));
                                    $badge_class = 'bg-slate-100 text-slate-700';
                                    if ($riwayat['status'] == 'Disetujui' || $riwayat['status'] == 'Dipinjam') $badge_class = 'bg-blue-100 text-blue-700';
                                    else if ($riwayat['status'] == 'Pending') $badge_class = 'bg-amber-100 text-amber-700';
                                    else if ($riwayat['status'] == 'Ditolak') $badge_class = 'bg-rose-100 text-rose-700';
                                    else if ($riwayat['status'] == 'Dikembalikan') $badge_class = 'bg-emerald-100 text-emerald-700';
                                ?>
                                    <tr>
                                        <td class="py-2 font-medium text-slate-700 truncate max-w-[100px]" title="<?= htmlspecialchars($riwayat['nama_alat']) ?>"><?= htmlspecialchars($riwayat['nama_alat']) ?></td>
                                        <td class="py-2 text-slate-500"><?= $tgl ?></td>
                                        <td class="py-2"><span class="<?= $badge_class ?> px-2 py-0.5 rounded text-[9px] font-bold"><?= htmlspecialchars($riwayat['status']) ?></span></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="py-4 text-center text-slate-400">Belum ada riwayat.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>