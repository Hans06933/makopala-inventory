<?php
/**
 * Halaman Riwayat Peminjaman Publik - MAKOPALA Universitas Budi Luhur
 * Path: riwayat.php
 */
require_once 'config/koneksi.php';

// Ambil seluruh data peminjaman dengan GROUP BY nomor peminjaman
// Menggunakan pemisah khusus (:: dan ||) agar bisa dipecah di HTML
$query_riwayat = "SELECT p.nomor_peminjaman, p.nama_peminjam, p.divisi_kepanitiaan, 
                         p.tgl_pengajuan, p.tgl_pinjam, p.tgl_kembali, p.status,
                         GROUP_CONCAT(CONCAT(a.nama_alat, '::', p.jumlah_pinjam) SEPARATOR '||') as alat_jumlah
                  FROM peminjaman p 
                  JOIN peralatan a ON p.id_alat = a.id 
                  GROUP BY p.nomor_peminjaman 
                  ORDER BY p.tgl_pengajuan DESC LIMIT 50";
$result_riwayat = mysqli_query($koneksi, $query_riwayat);
?>

<!-- INCLUDE HEADER & SIDEBAR -->
<?php include 'header.php'; ?>

<!-- ======================= ISI KONTEN ======================= -->
<main class="flex-1 p-0 md:p-6 bg-slate-50">
    <div class="w-full max-w-7xl mx-auto space-y-0 md:space-y-6">

        <!-- Header Halaman -->
        <div class="bg-white md:rounded-xl shadow-sm border-b md:border border-slate-200 p-4 md:p-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-slate-800 flex items-center gap-2">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-blue-600"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    Riwayat Peminjaman
                </h2>
                <p class="text-xs md:text-sm text-slate-500 mt-1">Arsip transparansi peminjaman perlengkapan oleh anggota dan panitia kegiatan.</p>
            </div>
            <a href="cek_status.php" class="bg-blue-600 hover:bg-blue-700 text-white text-xs md:text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm flex items-center justify-center gap-2 whitespace-nowrap w-full sm:w-auto">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                Cek Kode Pengajuan
            </a>
        </div>

        <!-- Area Tabel / List Riwayat -->
        <div class="bg-white md:rounded-xl shadow-sm border-b md:border border-slate-200 p-4 md:p-6">
            
            <!-- TAMPILAN TABEL (Hanya untuk Laptop/Tablet) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-xs">
                            <th class="py-3 px-3 rounded-tl-lg">Kode Pengajuan</th>
                            <th class="py-3 px-3">Peminjam</th>
                            <th class="py-3 px-3">Daftar Alat & Jumlah</th>
                            <th class="py-3 px-3">Jadwal Pinjam</th>
                            <th class="py-3 px-3 text-center rounded-tr-lg">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (mysqli_num_rows($result_riwayat) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result_riwayat)): ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <!-- Kode -->
                                    <td class="py-3 px-3 font-mono text-xs font-semibold text-blue-700 align-top">
                                        <?= htmlspecialchars($row['nomor_peminjaman']) ?>
                                        <div class="text-[10px] text-slate-400 font-normal mt-0.5"><?= date('d/m/Y H:i', strtotime($row['tgl_pengajuan'])) ?></div>
                                    </td>
                                    <!-- Peminjam -->
                                    <td class="py-3 px-3 align-top">
                                        <div class="font-bold text-slate-900"><?= htmlspecialchars($row['nama_peminjam']) ?></div>
                                        <div class="text-xs text-slate-500">Divisi: <?= htmlspecialchars($row['divisi_kepanitiaan'] ?: '-') ?></div>
                                    </td>
                                    <!-- Alat & Jumlah (Sejajar) -->
                                    <td class="py-3 px-3 align-top">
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
                                    <!-- Jadwal -->
                                    <td class="py-3 px-3 text-xs text-slate-600 align-top">
                                        <div class="flex items-center gap-1">
                                            <span class="font-semibold"><?= date('d M', strtotime($row['tgl_pinjam'])) ?></span>
                                            <span class="text-slate-400">s/d</span>
                                            <span class="font-semibold"><?= date('d M', strtotime($row['tgl_kembali'])) ?></span>
                                        </div>
                                    </td>
                                    <!-- Status -->
                                    <td class="py-3 px-3 text-center align-top">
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
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">Belum ada riwayat peminjaman.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- TAMPILAN CARD (Hanya untuk HP) -->
            <div class="block md:hidden space-y-3">
                <?php 
                // Reset pointer untuk tampilan HP
                mysqli_data_seek($result_riwayat, 0);
                if (mysqli_num_rows($result_riwayat) > 0): 
                ?>
                    <?php while ($row = mysqli_fetch_assoc($result_riwayat)): ?>
                        <div class="border border-slate-200 rounded-lg p-4 bg-white shadow-sm">
                            <!-- Header Card (Kode & Status) -->
                            <div class="flex justify-between items-start mb-3 pb-2 border-b border-slate-100">
                                <div>
                                    <p class="font-mono text-xs font-bold text-blue-700"><?= htmlspecialchars($row['nomor_peminjaman']) ?></p>
                                    <p class="text-[10px] text-slate-400 mt-0.5"><?= date('d/m/Y H:i', strtotime($row['tgl_pengajuan'])) ?></p>
                                </div>
                                <?php 
                                    $status = $row['status'];
                                    $badge_color = 'bg-amber-50 text-amber-700 border-amber-200';
                                    if ($status === 'Disetujui') $badge_color = 'bg-blue-50 text-blue-700 border-blue-200';
                                    if ($status === 'Dikembalikan') $badge_color = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                    if ($status === 'Ditolak') $badge_color = 'bg-rose-50 text-rose-700 border-rose-200';
                                ?>
                                <span class="px-2 py-0.5 text-[10px] rounded-full border font-bold <?= $badge_color ?>">
                                    <?= $status ?>
                                </span>
                            </div>
                            
                            <!-- Body Card (Detail) -->
                            <div class="space-y-2 text-xs text-slate-700">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Peminjam:</span>
                                    <span class="font-bold text-slate-900"><?= htmlspecialchars($row['nama_peminjam']) ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Divisi:</span>
                                    <span class="font-medium"><?= htmlspecialchars($row['divisi_kepanitiaan'] ?: '-') ?></span>
                                </div>
                                
                                <!-- Daftar Alat & Jumlah (Sejajar) -->
                                <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-100 my-2 space-y-1">
                                    <span class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Daftar Alat:</span>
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

                                <div class="flex justify-between pt-2 mt-2 border-t border-slate-100">
                                    <span class="text-slate-500">Jadwal:</span>
                                    <span class="font-medium"><?= date('d M', strtotime($row['tgl_pinjam'])) ?> - <?= date('d M', strtotime($row['tgl_kembali'])) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="py-8 text-center text-slate-400 text-sm">Belum ada riwayat peminjaman.</div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</main>

<?php include 'footer.php'; ?>