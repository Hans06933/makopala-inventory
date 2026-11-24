<?php
require_once '../config/koneksi.php';

// ==========================================
// PROSES HAPUS RIWAYAT
// ==========================================
if (isset($_GET['hapus'])) {
    $no_pinjam_hapus = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    
    // 1. Hapus data dari database
    $query_delete = "DELETE FROM peminjaman WHERE nomor_peminjaman = '$no_pinjam_hapus'";
    
    if (mysqli_query($koneksi, $query_delete)) {
        // 2. Hapus file PDF fisik jika ada
        $file_pdf = "../uploads/pdf/Bukti_Peminjaman_" . $no_pinjam_hapus . ".pdf";
        if (file_exists($file_pdf)) {
            unlink($file_pdf);
        }
        
        // Redirect dengan pesan sukses (bisa menggunakan session atau parameter URL)
        header("Location: riwayat.php?msg=deleted");
        exit;
    } else {
        $error_hapus = "Gagal menghapus data: " . mysqli_error($koneksi);
    }
}

// ==========================================
// MENANGKAP FILTER PENCARIAN & TANGGAL
// ==========================================
$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($koneksi, $_GET['status']) : '';
$keyword       = isset($_GET['cari']) ? mysqli_real_escape_string($koneksi, trim($_GET['cari'])) : '';
$tgl_mulai     = isset($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : '';
$tgl_akhir     = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : '';

$where_clauses = [];

if (!empty($filter_status)) {
    $where_clauses[] = "p.status = '$filter_status'";
}

if (!empty($keyword)) {
    $where_clauses[] = "(p.nama_peminjam LIKE '%$keyword%' OR p.divisi_kepanitiaan LIKE '%$keyword%' OR p.nomor_peminjaman LIKE '%$keyword%')";
}

if (!empty($tgl_mulai) && !empty($tgl_akhir)) {
    $where_clauses[] = "p.tgl_pinjam BETWEEN '$tgl_mulai' AND '$tgl_akhir'";
} elseif (!empty($tgl_mulai)) {
    $where_clauses[] = "p.tgl_pinjam >= '$tgl_mulai'";
} elseif (!empty($tgl_akhir)) {
    $where_clauses[] = "p.tgl_pinjam <= '$tgl_akhir'";
}

$where_sql = "";
if (count($where_clauses) > 0) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

$is_filter_active = !empty($filter_status) || !empty($keyword) || !empty($tgl_mulai) || !empty($tgl_akhir);

// ==========================================
// QUERY DENGAN GROUP BY & FILTER
// ==========================================
$query_riwayat = "SELECT p.nomor_peminjaman, p.nama_peminjam, p.nim, p.no_hp, p.divisi_kepanitiaan, 
                         p.tgl_pengajuan, p.tgl_pinjam, p.tgl_kegiatan, p.tgl_kembali, p.status,
                         MAX(p.file_ktp) as file_ktp, MAX(p.file_surat) as file_surat,
                         GROUP_CONCAT(CONCAT(a.nama_alat, '::', p.jumlah_pinjam) SEPARATOR '||') as alat_jumlah
                  FROM peminjaman p 
                  JOIN peralatan a ON p.id_alat = a.id 
                  $where_sql 
                  GROUP BY p.nomor_peminjaman 
                  ORDER BY p.tgl_pengajuan DESC";
$result_riwayat = mysqli_query($koneksi, $query_riwayat);

// Panggil Header Admin
include 'admin_header.php';
?>

<!-- ======================= ISI KONTEN ======================= -->
<div class="max-w-7xl mx-auto space-y-6">

    <!-- Notifikasi Hapus -->
    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
        <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 rounded-lg text-sm shadow-sm flex items-center gap-3">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            Data riwayat peminjaman berhasil dihapus secara permanen.
        </div>
    <?php endif; ?>

    <!-- Header Judul & Tombol Toggle Filter -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Riwayat & Log Peminjaman</h2>
            <p class="text-sm text-slate-500 mt-1">Arsip lengkap seluruh transaksi peminjaman perlengkapan MAKOPALA.</p>
        </div>
        
        <button onclick="toggleFilter()" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm flex items-center gap-2 w-full sm:w-auto justify-center">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
            Filter & Pencarian
        </button>
    </div>

    <!-- PANEL FILTER -->
    <div id="panel-filter" class="<?= $is_filter_active ? 'block' : 'hidden' ?> bg-white p-4 md:p-5 rounded-xl shadow-sm border border-slate-200 animate-fade-in">
        <form action="" method="GET" class="space-y-4">
            
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 md:gap-4">
                <!-- Input Cari -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Cari Peminjam / Divisi / No. Pengajuan</label>
                    <div class="relative">
                        <input type="text" name="cari" value="<?= htmlspecialchars($keyword) ?>" placeholder="Ketik nama, divisi, atau no. pengajuan..." class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition bg-slate-50 focus:bg-white">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    </div>
                </div>

                <!-- Tgl Mulai -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Dari Tanggal</label>
                    <input type="date" name="tgl_mulai" value="<?= htmlspecialchars($tgl_mulai) ?>" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition bg-slate-50 focus:bg-white">
                </div>
                
                <!-- Tgl Akhir -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Sampai Tanggal</label>
                    <input type="date" name="tgl_akhir" value="<?= htmlspecialchars($tgl_akhir) ?>" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:border-blue-500 transition bg-slate-50 focus:bg-white">
                </div>
            </div>

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pt-3 border-t border-slate-100">
                <!-- Dropdown Status -->
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <label class="text-xs font-bold text-slate-700 whitespace-nowrap">Status:</label>
                    <select name="status" class="w-full sm:w-auto px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/50">
                        <option value="">Semua Status</option>
                        <option value="Pending" <?= $filter_status == 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Disetujui" <?= $filter_status == 'Disetujui' ? 'selected' : '' ?>>Dipinjam</option>
                        <option value="Dikembalikan" <?= $filter_status == 'Dikembalikan' ? 'selected' : '' ?>>Selesai</option>
                        <option value="Ditolak" <?= $filter_status == 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                    </select>
                </div>

                <!-- Tombol Aksi Form -->
                <div class="flex gap-2 w-full sm:w-auto">
                    <?php if ($is_filter_active): ?>
                        <a href="riwayat.php" class="px-4 py-2 bg-rose-50 text-rose-600 border border-rose-200 text-sm font-bold rounded-lg hover:bg-rose-100 transition flex items-center justify-center gap-1 w-full sm:w-auto">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            Reset
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white text-sm font-bold rounded-lg hover:bg-blue-700 transition shadow-sm w-full sm:w-auto">
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- ========================================== -->
    <!-- TAMPILAN TABEL (LAPTOP / TABLET) -->
    <!-- ========================================== -->
    <div class="hidden md:block bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px] tracking-wider">
                        <th class="py-3 px-4 font-bold">No. Pengajuan</th>
                        <th class="py-3 px-4 font-bold">Peminjam</th>
                        <th class="py-3 px-4 font-bold">Alat Dipinjam</th>
                        <th class="py-3 px-4 font-bold">Jadwal</th>
                        <th class="py-3 px-4 font-bold text-center">Status Akhir</th>
                        <th class="py-3 px-4 font-bold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (mysqli_num_rows($result_riwayat) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result_riwayat)): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 px-4 align-top">
                                    <div class="font-mono text-xs font-bold text-blue-700"><?= htmlspecialchars($row['nomor_peminjaman']) ?></div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">Diajukan: <?= date('d/m/Y', strtotime($row['tgl_pengajuan'])) ?></div>
                                </td>
                                <td class="py-3 px-4 align-top">
                                    <div class="font-bold text-slate-800"><?= htmlspecialchars($row['nama_peminjam']) ?></div>
                                    <div class="text-xs text-slate-500">NIM: <?= htmlspecialchars($row['nim']) ?></div>
                                    <div class="text-xs text-slate-500">WA: <?= htmlspecialchars($row['no_hp']) ?></div>
                                    <div class="text-[10px] font-semibold text-blue-600 mt-1"><?= htmlspecialchars($row['divisi_kepanitiaan']) ?></div>
                                    
                                    <div class="flex gap-2 mt-2">
                                        <?php if (!empty($row['file_ktp'])): ?>
                                            <a href="../uploads/<?= $row['file_ktp'] ?>" target="_blank" class="bg-blue-100 text-blue-700 text-[9px] font-bold px-1.5 py-0.5 rounded border border-blue-200 hover:bg-blue-200 transition">
                                                Lihat KTP
                                            </a>
                                        <?php endif; ?>
                                        <?php if (!empty($row['file_surat'])): ?>
                                            <a href="../uploads/<?= $row['file_surat'] ?>" target="_blank" class="bg-emerald-100 text-emerald-700 text-[9px] font-bold px-1.5 py-0.5 rounded border border-emerald-200 hover:bg-emerald-200 transition">
                                                Lihat Surat
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4 align-top">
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
                                <td class="py-3 px-4 text-xs text-slate-600 align-top">
                                    <div class="flex items-center gap-1 mb-1">
                                        <span class="text-blue-600 font-bold">Kegiatan:</span> <?= date('d M', strtotime($row['tgl_kegiatan'])) ?>
                                    </div>
                                    <div class="flex items-center gap-1 mb-1">
                                        <span class="text-emerald-600 font-bold">Pinjam:</span> <?= date('d M', strtotime($row['tgl_pinjam'])) ?>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <span class="text-rose-600 font-bold">Kembali:</span> <?= date('d M', strtotime($row['tgl_kembali'])) ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-center align-top">
                                    <?php 
                                        $status = $row['status'];
                                        $badge_color = 'bg-amber-50 text-amber-700 border-amber-200';
                                        if ($status === 'Disetujui') $badge_color = 'bg-blue-50 text-blue-700 border-blue-200';
                                        if ($status === 'Dikembalikan') $badge_color = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                        if ($status === 'Ditolak') $badge_color = 'bg-rose-50 text-rose-700 border-rose-200';
                                    ?>
                                    <span class="px-2.5 py-1 text-[10px] rounded-full border font-bold inline-block <?= $badge_color ?>">
                                        <?= $status ?>
                                    </span>
                                </td>
                                <!-- AKSI: Tombol Lihat PDF & Hapus -->
                                <td class="py-3 px-4 align-top">
                                    <div class="flex flex-col gap-1.5 justify-center items-center">
                                        <a href="../uploads/pdf/Bukti_Peminjaman_<?= $row['nomor_peminjaman'] ?>.pdf" target="_blank" class="w-24 bg-slate-700 hover:bg-slate-800 text-white text-[11px] font-semibold py-1.5 rounded shadow-sm transition flex items-center justify-center gap-1">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                            Lihat PDF
                                        </a>
                                        
                                        <!-- TOMBOL HAPUS -->
                                        <a href="riwayat.php?hapus=<?= $row['nomor_peminjaman'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus riwayat peminjaman ini secara permanen? File PDF terkait juga akan terhapus.')" class="w-24 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-[11px] font-semibold py-1.5 rounded shadow-sm transition flex items-center justify-center gap-1">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                            Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">Tidak ada data riwayat yang sesuai dengan filter/pencarian.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAMPILAN CARD (HP) -->
    <!-- ========================================== -->
    <div class="block md:hidden space-y-4">
        <?php 
        mysqli_data_seek($result_riwayat, 0); 
        if (mysqli_num_rows($result_riwayat) > 0): 
        ?>
            <?php while ($row = mysqli_fetch_assoc($result_riwayat)): ?>
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm flex flex-col justify-between">
                    
                    <div class="flex justify-between items-start mb-3 pb-2 border-b border-slate-100">
                        <div>
                            <p class="font-mono text-xs font-bold text-blue-700"><?= htmlspecialchars($row['nomor_peminjaman']) ?></p>
                            <p class="text-[10px] text-slate-400 mt-0.5">Diajukan: <?= date('d/m/Y', strtotime($row['tgl_pengajuan'])) ?></p>
                        </div>
                        <?php 
                            $status = $row['status'];
                            $badge_color = 'bg-amber-50 text-amber-700 border-amber-200';
                            if ($status === 'Disetujui') $badge_color = 'bg-blue-50 text-blue-700 border-blue-200';
                            if ($status === 'Dikembalikan') $badge_color = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                            if ($status === 'Ditolak') $badge_color = 'bg-rose-50 text-rose-700 border-rose-200';
                        ?>
                        <span class="px-2.5 py-1 text-[10px] rounded-full border font-bold <?= $badge_color ?>">
                            <?= $status ?>
                        </span>
                    </div>
                    
                    <div class="space-y-2 text-xs text-slate-700 mb-2">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Peminjam</span>
                            <span class="font-bold text-slate-800 text-right"><?= htmlspecialchars($row['nama_peminjam']) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">NIM / WA</span>
                            <span class="text-right"><?= htmlspecialchars($row['nim']) ?> / <?= htmlspecialchars($row['no_hp']) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Divisi</span>
                            <span class="text-right font-medium text-blue-600"><?= htmlspecialchars($row['divisi_kepanitiaan']) ?></span>
                        </div>

                        <div class="flex gap-2 mt-2">
                            <?php if (!empty($row['file_ktp'])): ?>
                                <a href="../uploads/<?= $row['file_ktp'] ?>" target="_blank" class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2 py-1 rounded border border-blue-200 hover:bg-blue-200 transition">
                                    📄 Lihat KTP
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($row['file_surat'])): ?>
                                <a href="../uploads/<?= $row['file_surat'] ?>" target="_blank" class="bg-emerald-100 text-emerald-700 text-[10px] font-bold px-2 py-1 rounded border border-emerald-200 hover:bg-emerald-200 transition">
                                    📄 Lihat Surat
                                </a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100 my-2 space-y-1">
                            <span class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Alat Dipinjam:</span>
                            <?php 
                            $alat_list = explode('||', $row['alat_jumlah']);
                            foreach ($alat_list as $item) {
                                $parts = explode('::', $item);
                                $nama = $parts[0] ?? '';
                                $jml = $parts[1] ?? '';
                                echo '<div class="flex justify-between items-center text-xs border-b border-slate-200 pb-1 mb-1 last:border-0 last:mb-0">';
                                echo '  <span class="text-slate-700 truncate">'.$nama.'</span>';
                                echo '  <span class="font-bold text-blue-600 whitespace-nowrap">'.$jml.' unit</span>';
                                echo '</div>';
                            }
                            ?>
                        </div>

                        <div class="flex justify-between pt-2 border-t border-slate-100">
                            <span class="text-slate-500">Jadwal</span>
                            <span class="font-medium text-right text-xs">
                                <span class="text-blue-600 font-bold">Kegiatan:</span> <?= date('d M', strtotime($row['tgl_kegiatan'])) ?><br>
                                <span class="text-emerald-600 font-bold">Pinjam:</span> <?= date('d M', strtotime($row['tgl_pinjam'])) ?><br>
                                <span class="text-rose-600 font-bold">Kembali:</span> <?= date('d M', strtotime($row['tgl_kembali'])) ?>
                            </span>
                        </div>
                    </div>

                    <!-- AKSI: Tombol Lihat PDF & Hapus (HP) -->
                    <div class="pt-3 border-t border-slate-100 flex gap-2">
                        <a href="../uploads/pdf/Bukti_Peminjaman_<?= $row['nomor_peminjaman'] ?>.pdf" target="_blank" class="flex-1 bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold py-2 rounded-lg text-center transition flex items-center justify-center gap-2">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                            Lihat PDF
                        </a>
                        
                        <a href="riwayat.php?hapus=<?= $row['nomor_peminjaman'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus riwayat peminjaman ini secara permanen?')" class="px-4 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-xs font-bold py-2 rounded-lg text-center transition flex items-center justify-center gap-2">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                            Hapus
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="text-center py-8 text-slate-400 bg-white rounded-xl border border-slate-200 text-sm shadow-sm">Tidak ada data riwayat yang sesuai dengan filter/pencarian.</div>
        <?php endif; ?>
    </div>

</div>

<!-- SCRIPT UNTUK TOGGLE FILTER -->
<script>
    function toggleFilter() {
        const panel = document.getElementById('panel-filter');
        if (panel.classList.contains('hidden')) {
            panel.classList.remove('hidden');
        } else {
            panel.classList.add('hidden');
        }
    }
</script>

<?php
// Panggil Footer Admin
include 'admin_footer.php';
?>