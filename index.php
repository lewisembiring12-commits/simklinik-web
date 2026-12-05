<?php
include 'koneksi.php';
include 'header.php';

$jml_pasien    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM pasien"))['total'] ?? 0;
$jml_dokter    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM dokter WHERE status_aktif = 1"))['total'] ?? 0;
$jml_kunjungan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM kunjungan"))['total'] ?? 0;
$pendapatan    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_dibayar), 0) AS total FROM v_transaksi WHERE status_bayar = 'Lunas'"))['total'] ?? 0;
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-800">Dashboard Ringkasan Klinik</h2>
    <p class="text-sm text-slate-500">Pantauan data operasional dan transaksi terkini dari database <code>db_klinik</code>.</p>
</div>

<!-- 4 Kartu Statistik Horizontal -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-xl shrink-0">
            <i class="fa-solid fa-users"></i>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500 uppercase">Total Pasien</p>
            <h3 class="text-2xl font-bold text-slate-800"><?= $jml_pasien ?></h3>
        </div>
    </div>

    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-sky-100 text-sky-600 flex items-center justify-center text-xl shrink-0">
            <i class="fa-solid fa-user-doctor"></i>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500 uppercase">Dokter Aktif</p>
            <h3 class="text-2xl font-bold text-slate-800"><?= $jml_dokter ?></h3>
        </div>
    </div>

    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center text-xl shrink-0">
            <i class="fa-solid fa-clipboard-list"></i>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500 uppercase">Total Kunjungan</p>
            <h3 class="text-2xl font-bold text-slate-800"><?= $jml_kunjungan ?></h3>
        </div>
    </div>

    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-xl shrink-0">
            <i class="fa-solid fa-wallet"></i>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500 uppercase">Total Pendapatan</p>
            <h3 class="text-xl font-bold text-emerald-600"><?= rupiah($pendapatan) ?></h3>
        </div>
    </div>
</div>

<!-- Tabel Antrean & Kunjungan Terbaru -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="p-5 border-b border-slate-200 flex justify-between items-center">
        <h3 class="font-bold text-slate-800">Antrean & Kunjungan Terbaru</h3>
        <a href="kunjungan.php" class="text-xs bg-blue-600 hover:bg-blue-700 text-white px-3.5 py-2 rounded-lg font-medium transition">+ Tambah Kunjungan</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 uppercase text-xs">
                <tr>
                    <th class="px-6 py-3">Antrian</th>
                    <th class="px-6 py-3">Tanggal</th>
                    <th class="px-6 py-3">Pasien (No. RM)</th>
                    <th class="px-6 py-3">Dokter</th>
                    <th class="px-6 py-3">Keluhan</th>
                    <th class="px-6 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php
                $sql = "SELECT k.*, p.no_rekam_medis, p.nama_pasien, d.nama_dokter, d.spesialisasi
                        FROM kunjungan k
                        JOIN pasien p ON k.id_pasien = p.id_pasien
                        JOIN dokter d ON k.id_dokter = d.id_dokter
                        ORDER BY k.id_kunjungan DESC LIMIT 8";
                $q = mysqli_query($conn, $sql);
                if (mysqli_num_rows($q) > 0) {
                    while ($row = mysqli_fetch_assoc($q)) {
                        $badge = match($row['status']) {
                            'Selesai'   => 'bg-emerald-100 text-emerald-700',
                            'Diperiksa' => 'bg-blue-100 text-blue-700',
                            'Batal'     => 'bg-rose-100 text-rose-700',
                            default     => 'bg-amber-100 text-amber-700'
                        };
                        echo "<tr class='hover:bg-slate-50'>
                            <td class='px-6 py-3 font-bold text-blue-600'>#" . e($row['no_antrian'] ?? $row['id_kunjungan']) . "</td>
                            <td class='px-6 py-3 text-slate-500'>" . date('d/m/Y H:i', strtotime($row['tanggal_kunjungan'])) . "</td>
                            <td class='px-6 py-3 font-semibold'>" . e($row['nama_pasien']) . " <span class='text-xs text-slate-400 font-normal'>(" . e($row['no_rekam_medis']) . ")</span></td>
                            <td class='px-6 py-3'>" . e($row['nama_dokter']) . "</td>
                            <td class='px-6 py-3 text-slate-500'>" . e($row['keluhan']) . "</td>
                            <td class='px-6 py-3'><span class='px-2.5 py-1 rounded-full text-xs font-semibold {$badge}'>" . e($row['status']) . "</span></td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' class='px-6 py-6 text-center text-slate-400'>Belum ada data kunjungan.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

</div></main></div></body></html>