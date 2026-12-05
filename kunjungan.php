<?php
include 'koneksi.php';
include 'header.php';

// Simpan Pendaftaran Kunjungan
if (isset($_POST['daftar'])) {
    $id_pasien = (int)$_POST['id_pasien'];
    $id_dokter = (int)$_POST['id_dokter'];
    $keluhan   = mysqli_real_escape_string($conn, $_POST['keluhan']);

    $q_antri = mysqli_query($conn, "SELECT COALESCE(MAX(no_antrian), 0) + 1 AS next_no 
                                    FROM kunjungan WHERE id_dokter = $id_dokter AND DATE(tanggal_kunjungan) = CURDATE()");
    $no_antrian = (int)(mysqli_fetch_assoc($q_antri)['next_no'] ?? 1);

    mysqli_query($conn, "INSERT INTO kunjungan (id_pasien, id_dokter, no_antrian, tanggal_kunjungan, keluhan, status) 
                         VALUES ($id_pasien, $id_dokter, $no_antrian, NOW(), '$keluhan', 'Menunggu')");
    echo "<script>alert('Pendaftaran berhasil! Nomor Antrian: #$no_antrian'); window.location='kunjungan.php';</script>";
}

// Hapus Kunjungan beserta Transaksi & Pemeriksaan Terkait di Database
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_begin_transaction($conn);
    try {
        mysqli_query($conn, "DELETE FROM transaksi WHERE id_kunjungan = $id");
        mysqli_query($conn, "DELETE FROM kunjungan WHERE id_kunjungan = $id");
        mysqli_commit($conn);
        echo "<script>alert('Data kunjungan berhasil dihapus permanen dari database!'); window.location='kunjungan.php';</script>";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo "<script>alert('Gagal menghapus kunjungan: " . addslashes(mysqli_error($conn)) . "'); window.location='kunjungan.php';</script>";
    }
}
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-800">Pendaftaran Kunjungan Pasien</h2>
    <p class="text-sm text-slate-500">Daftarkan pasien ke poli dokter dengan penomoran antrian otomatis.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 h-fit">
        <h3 class="font-bold text-slate-800 mb-4">Form Pendaftaran Baru</h3>
        <form method="POST" class="space-y-4 text-sm">
            <div>
                <label class="block text-slate-600 mb-1">Pilih Pasien</label>
                <select name="id_pasien" required class="w-full border border-slate-300 rounded-lg px-3 py-2">
                    <?php
                    $qp = mysqli_query($conn, "SELECT * FROM pasien ORDER BY nama_pasien ASC");
                    while ($p = mysqli_fetch_assoc($qp)) {
                        echo "<option value='{$p['id_pasien']}'>{$p['no_rekam_medis']} - {$p['nama_pasien']}</option>";
                    }
                    ?>
                </select>
            </div>
            <div>
                <label class="block text-slate-600 mb-1">Pilih Dokter Tujuan</label>
                <select name="id_dokter" required class="w-full border border-slate-300 rounded-lg px-3 py-2">
                    <?php
                    $qd = mysqli_query($conn, "SELECT * FROM dokter WHERE status_aktif = 1");
                    while ($d = mysqli_fetch_assoc($qd)) {
                        echo "<option value='{$d['id_dokter']}'>{$d['nama_dokter']} ({$d['spesialisasi']})</option>";
                    }
                    ?>
                </select>
            </div>
            <div>
                <label class="block text-slate-600 mb-1">Keluhan Utama</label>
                <textarea name="keluhan" rows="3" required class="w-full border border-slate-300 rounded-lg px-3 py-2"></textarea>
            </div>
            <button type="submit" name="daftar" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-xl transition">Daftarkan Kunjungan</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden h-fit">
        <div class="p-5 border-b border-slate-200">
            <h3 class="font-bold text-slate-800">Daftar Antrean & Riwayat Kunjungan</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Antrian</th>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Pasien</th>
                        <th class="px-4 py-3">Dokter</th>
                        <th class="px-4 py-3">Keluhan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    $qk = mysqli_query($conn, "SELECT k.*, p.no_rekam_medis, p.nama_pasien, d.nama_dokter 
                                               FROM kunjungan k 
                                               JOIN pasien p ON k.id_pasien=p.id_pasien 
                                               JOIN dokter d ON k.id_dokter=d.id_dokter 
                                               ORDER BY k.id_kunjungan DESC");
                    while ($r = mysqli_fetch_assoc($qk)) {
                        $badge = match($r['status']) {
                            'Selesai'   => 'bg-emerald-100 text-emerald-700',
                            'Diperiksa' => 'bg-blue-100 text-blue-700',
                            default     => 'bg-amber-100 text-amber-700'
                        };
                        echo "<tr class='hover:bg-slate-50'>
                            <td class='px-4 py-3 font-bold text-blue-600'>#" . e($r['no_antrian'] ?? $r['id_kunjungan']) . "</td>
                            <td class='px-4 py-3 text-slate-500'>" . date('d/m/Y H:i', strtotime($r['tanggal_kunjungan'])) . "</td>
                            <td class='px-4 py-3 font-semibold'>" . e($r['nama_pasien']) . "</td>
                            <td class='px-4 py-3'>" . e($r['nama_dokter']) . "</td>
                            <td class='px-4 py-3 text-slate-500'>" . e($r['keluhan']) . "</td>
                            <td class='px-4 py-3'><span class='px-2.5 py-1 rounded-full text-xs font-semibold {$badge}'>" . e($r['status']) . "</span></td>
                            <td class='px-4 py-3'>
                                <a href='kunjungan.php?hapus={$r['id_kunjungan']}' onclick=\"return confirm('Yakin hapus kunjungan ini beserta data pemeriksaan/transaksinya dari database?')\" class='text-rose-600 hover:underline text-xs font-semibold'>Hapus</a>
                            </td>
                        </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</div></main></div></body></html>