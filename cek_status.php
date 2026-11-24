<?php
require_once 'config/koneksi.php';

$hasil_pencarian = [];
$info_peminjam = null;
$error = "";
$kode = "";

if (isset($_GET['kode']) && !empty(trim($_GET['kode']))) {
    $kode = mysqli_real_escape_string($koneksi, trim($_GET['kode']));
    
    // Ambil semua alat yang memiliki nomor peminjaman ini
    $query = "SELECT p.*, a.nama_alat, a.kode_alat 
              FROM peminjaman p 
              JOIN peralatan a ON p.id_alat = a.id 
              WHERE p.nomor_peminjaman = '$kode'";
              
    $result = mysqli_query($koneksi, $query);
    
    if (mysqli_num_rows($result) > 0) {
        // Simpan semua baris ke dalam array
        while ($row = mysqli_fetch_assoc($result)) {
            $hasil_pencarian[] = $row;
        }
        // Ambil data peminjam dari baris pertama (karena datanya sama)
        $info_peminjam = $hasil_pencarian[0];
    } else {
        $error = "Nomor peminjaman <strong>" . htmlspecialchars($kode) . "</strong> tidak ditemukan. Periksa kembali kode Anda.";
    }
}
?>

<!-- INCLUDE HEADER & SIDEBAR -->
<?php include 'header.php'; ?>

<!-- ======================= ISI KONTEN ======================= -->
<main class="flex-1 p-0 md:p-6 bg-slate-50">
    <div class="w-full max-w-4xl mx-auto space-y-0 md:space-y-6">

        <!-- Header Halaman -->
        <div class="bg-white md:rounded-xl shadow-sm border-b md:border border-slate-200 p-4 md:p-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-slate-800 flex items-center gap-2">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-blue-600"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    Lacak Pengajuan
                </h2>
                <p class="text-xs md:text-sm text-slate-500 mt-1">Masukkan kode pengajuan untuk melihat status peminjaman Anda.</p>
            </div>
            <a href="riwayat.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs md:text-sm font-semibold px-4 py-2.5 rounded-lg transition border border-slate-200 flex items-center justify-center gap-2 whitespace-nowrap w-full sm:w-auto">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Kembali
            </a>
        </div>

        <!-- Form Pencarian -->
        <div class="bg-white md:rounded-xl shadow-sm border-b md:border border-slate-200 p-4 md:p-6">
            <form action="" method="GET" class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <input type="text" name="kode" required value="<?= htmlspecialchars($kode) ?>" placeholder="Contoh: PINJAM-20261026-8492" class="w-full pl-10 pr-4 py-3 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono transition bg-slate-50 focus:bg-white">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                </div>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-8 py-3 rounded-lg text-sm transition shadow-sm flex items-center justify-center gap-2">
                    Cek Status
                </button>
            </form>
        </div>

        <!-- Notifikasi Error -->
        <?php if ($error): ?>
            <div class="p-4 mx-4 md:mx-0 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm shadow-sm flex items-start gap-3">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="mt-0.5 shrink-0"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <div><?= $error ?></div>
            </div>
        <?php endif; ?>

        <!-- Hasil Pencarian -->
        <?php if ($info_peminjam): ?>
            <div class="bg-white md:rounded-xl shadow-sm border-b md:border border-slate-200 p-4 md:p-6 space-y-6 animate-fade-in">
                
                <!-- Header Hasil -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-slate-100 pb-4 gap-4">
                    <div>
                        <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider block mb-1">Nomor Pengajuan</span>
                        <h3 class="text-lg md:text-xl font-mono font-bold text-blue-700 select-all"><?= htmlspecialchars($info_peminjam['nomor_peminjaman']) ?></h3>
                    </div>
                    <div>
                        <?php 
                            $status = $info_peminjam['status'];
                            $badge_color = 'bg-amber-50 text-amber-700 border-amber-200';
                            if ($status === 'Disetujui') $badge_color = 'bg-blue-50 text-blue-700 border-blue-200';
                            if ($status === 'Dikembalikan') $badge_color = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                            if ($status === 'Ditolak') $badge_color = 'bg-rose-50 text-rose-700 border-rose-200';
                        ?>
                        <span class="px-3 py-1.5 text-xs rounded-full border font-bold <?= $badge_color ?> shadow-sm">
                            Status: <?= $status ?>
                        </span>
                    </div>
                </div>

                <!-- Data Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                    
                    <!-- Info Peminjam -->
                    <div class="space-y-4">
                        <h4 class="font-bold text-slate-800 border-b border-slate-100 pb-2">Informasi Peminjam</h4>
                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-xs text-slate-500 col-span-1">Nama Lengkap</span>
                            <span class="font-bold text-slate-800 col-span-2">: <?= htmlspecialchars($info_peminjam['nama_peminjam']) ?></span>
                            
                            <span class="text-xs text-slate-500 col-span-1">NIM / NIK</span>
                            <span class="font-medium text-slate-700 col-span-2">: <?= htmlspecialchars($info_peminjam['nim']) ?></span>
                            
                            <span class="text-xs text-slate-500 col-span-1">Divisi / Mapala</span>
                            <span class="font-medium text-slate-700 col-span-2">: <?= htmlspecialchars($info_peminjam['divisi_kepanitiaan']) ?></span>
                            
                            <span class="text-xs text-slate-500 col-span-1">No. WhatsApp</span>
                            <span class="font-medium text-slate-700 col-span-2">: <?= htmlspecialchars($info_peminjam['no_hp']) ?></span>
                        </div>
                    </div>

                    <!-- Info Jadwal -->
                    <div class="space-y-4">
                        <h4 class="font-bold text-slate-800 border-b border-slate-100 pb-2">Jadwal Kegiatan</h4>
                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-xs text-slate-500 col-span-1">Tgl Pinjam</span>
                            <span class="font-medium text-emerald-600 col-span-2">: <?= date('d M Y', strtotime($info_peminjam['tgl_pinjam'])) ?></span>
                            
                            <span class="text-xs text-slate-500 col-span-1">Tgl Kegiatan</span>
                            <span class="font-medium text-blue-600 col-span-2">: <?= date('d M Y', strtotime($info_peminjam['tgl_kegiatan'])) ?></span>
                            
                            <span class="text-xs text-slate-500 col-span-1">Tgl Kembali</span>
                            <span class="font-medium text-rose-600 col-span-2">: <?= date('d M Y', strtotime($info_peminjam['tgl_kembali'])) ?></span>
                        </div>
                        
                        <div class="bg-slate-50 p-3 rounded-lg border border-slate-100 mt-2">
                            <span class="text-[10px] font-bold text-slate-500 uppercase block mb-1">Alasan Peminjaman</span>
                            <span class="text-slate-700 italic text-xs">"<?= htmlspecialchars($info_peminjam['alasan_pinjam']) ?>"</span>
                        </div>
                    </div>
                </div>

                <!-- Tabel Alat -->
                <div>
                    <h4 class="font-bold text-slate-800 mb-3">Daftar Peralatan Dipinjam</h4>
                    <div class="border border-slate-200 rounded-lg overflow-hidden">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th class="py-3 px-4 font-bold text-slate-600 text-xs">Nama Alat</th>
                                    <th class="py-3 px-4 font-bold text-slate-600 text-xs text-center">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($hasil_pencarian as $alat): ?>
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-3 px-4 text-slate-800 font-medium">
                                            <?= htmlspecialchars($alat['nama_alat']) ?>
                                            <div class="text-[10px] text-slate-400 mt-0.5">Kode: <?= htmlspecialchars($alat['kode_alat']) ?></div>
                                        </td>
                                        <td class="py-3 px-4 text-center font-bold text-blue-600">
                                            <?= htmlspecialchars($alat['jumlah_pinjam']) ?> Unit
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <?php if ($info_peminjam['status'] === 'Disetujui' || $info_peminjam['status'] === 'Dikembalikan'): ?>
                        <a href="uploads/pdf/Bukti_Peminjaman_<?= $info_peminjam['nomor_peminjaman'] ?>.pdf" target="_blank" class="bg-slate-700 hover:bg-slate-800 text-white text-sm font-bold py-2.5 px-6 rounded-lg transition shadow-sm flex items-center gap-2">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                            Lihat Surat Bukti
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</main>

<!-- PANGGIL FOOTER -->
<?php include 'footer.php'; ?>