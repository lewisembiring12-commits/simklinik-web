<?php
include 'koneksi.php';
include 'header.php';

// Generate Nomor Rekam Medis otomatis
$q_last = mysqli_query($conn, "SELECT MAX(id_pasien) AS max_id FROM pasien");
$next_id = (mysqli_fetch_assoc($q_last)['max_id'] ?? 0) + 1;
$auto_rm = "RM-" . str_pad($next_id, 4, "0", STR_PAD_LEFT);

if (isset($_POST['simpan'])) {
    $rm     = mysqli_real_escape_string($conn, $_POST['no_rekam_medis']);
    $nik    = mysqli_real_escape_string($conn, $_POST['nik']);
    $nama   = mysqli_real_escape_string($conn, $_POST['nama_pasien']);
    $tgl    = mysqli_real_escape_string($conn, $_POST['tanggal_lahir']);
    $jk     = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);
    $goldar = mysqli_real_escape_string($conn, $_POST['golongan_darah']);
    $telp   = mysqli_real_escape_string($conn, $_POST['no_telp']);
    $alergi = mysqli_real_escape_string($conn, $_POST['alergi']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);

    $sql = "INSERT INTO pasien (no_rekam_medis, nik, nama_pasien, tanggal_lahir, jenis_kelamin, golongan_darah, alamat, no_telp, alergi)
            VALUES ('$rm', NULLIF('$nik',''), '$nama', '$tgl', '$jk', '$goldar', '$alamat', '$telp', NULLIF('$alergi',''))";
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Pasien berhasil didaftarkan dengan No. RM: $rm'); window.location='pasien.php';</script>";
    } else {
        echo "<script>alert('Gagal menyimpan: " . addslashes(mysqli_error($conn)) . "');</script>";
    }
}

// Hapus pasien beserta seluruh data kunjungan & transaksi terkait di database
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_begin_transaction($conn);
    try {
        // 1. Hapus transaksi terkait kunjungan pasien ini (karena ON DELETE RESTRICT)
        mysqli_query($conn, "DELETE t FROM transaksi t JOIN kunjungan k ON t.id_kunjungan = k.id_kunjungan WHERE k.id_pasien = $id");
        // 2. Hapus kunjungan pasien ini (pemeriksaan, diagnosa, tindakan, resep otomatis ikut terhapus via ON DELETE CASCADE)
        mysqli_query($conn, "DELETE FROM kunjungan WHERE id_pasien = $id");
        // 3. Hapus data pasien dari tabel pasien
        mysqli_query($conn, "DELETE FROM pasien WHERE id_pasien = $id");

        mysqli_commit($conn);
        echo "<script>alert('Data pasien berhasil dihapus permanen dari database!'); window.location='pasien.php';</script>";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo "<script>alert('Gagal menghapus data: " . addslashes(mysqli_error($conn)) . "'); window.location='pasien.php';</script>";
    }
}
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-800">Manajemen Data Pasien</h2>
    <p class="text-sm text-slate-500">Registrasi pasien baru dengan nomor rekam medis otomatis dan riwayat alergi.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Input -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 h-fit">
        <h3 class="font-bold text-slate-800 mb-4">Registrasi Pasien Baru</h3>
        <form method="POST" class="space-y-3 text-sm">
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-slate-600 mb-1">No. Rekam Medis</label>
                    <input type="text" name="no_rekam_medis" value="<?= $auto_rm ?>" readonly class="w-full bg-slate-100 border border-slate-300 rounded-lg px-3 py-2 font-bold text-blue-700">
                </div>
                <div>
                    <label class="block text-slate-600 mb-1">NIK (16 Digit)</label>
                    <input type="text" name="nik" maxlength="16" required class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-blue-600">
                </div>
            </div>
            <div>
                <label class="block text-slate-600 mb-1">Nama Lengkap</label>
                <input type="text" name="nama_pasien" required class="w-full border border-slate-300 rounded-lg px-3 py-2 focus:outline-blue-600">
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-slate-600 mb-1">Gender</label>
                    <select name="jenis_kelamin" class="w-full border border-slate-300 rounded-lg px-2 py-2">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-slate-600 mb-1">Gol. Darah</label>
                    <select name="golongan_darah" class="w-full border border-slate-300 rounded-lg px-2 py-2">
                        <option value="Tidak Tahu">-</option>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="AB">AB</option>
                        <option value="O">O</option>
                    </select>
                </div>
                <div>
                    <label class="block text-slate-600 mb-1">Tgl Lahir</label>
                    <input type="date" name="tanggal_lahir" required class="w-full border border-slate-300 rounded-lg px-2 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-slate-600 mb-1">No. Telepon</label>
                    <input type="text" name="no_telp" required class="w-full border border-slate-300 rounded-lg px-3 py-2">
                </div>
                <div>
                    <label class="block text-slate-600 mb-1">Riwayat Alergi</label>
                    <input type="text" name="alergi" placeholder="Kosongkan jika tidak ada" class="w-full border border-slate-300 rounded-lg px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block text-slate-600 mb-1">Alamat Lengkap</label>
                <textarea name="alamat" rows="2" required class="w-full border border-slate-300 rounded-lg px-3 py-2"></textarea>
            </div>
            <button type="submit" name="simpan" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-xl transition">
                Simpan Data Pasien
            </button>
        </form>
    </div>

    <!-- Tabel Data -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden h-fit">
        <div class="p-5 border-b border-slate-200">
            <h3 class="font-bold text-slate-800">Daftar Pasien Terdaftar</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">No. RM</th>
                        <th class="px-4 py-3">Nama Pasien</th>
                        <th class="px-4 py-3">L/P & Gol</th>
                        <th class="px-4 py-3">No. Telp</th>
                        <th class="px-4 py-3">Alergi</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php
                    $q = mysqli_query($conn, "SELECT * FROM pasien ORDER BY id_pasien DESC");
                    while ($r = mysqli_fetch_assoc($q)) {
                        $alergi_badge = $r['alergi'] ? "<span class='px-2 py-0.5 bg-rose-100 text-rose-700 rounded text-xs font-medium'>" . e($r['alergi']) . "</span>" : "<span class='text-slate-400 text-xs'>Tidak ada</span>";
                        echo "<tr class='hover:bg-slate-50'>
                            <td class='px-4 py-3 font-bold text-blue-600'>" . e($r['no_rekam_medis']) . "</td>
                            <td class='px-4 py-3'>
                                <div class='font-semibold'>" . e($r['nama_pasien']) . "</div>
                                <div class='text-xs text-slate-400'>NIK: " . e($r['nik'] ?? '-') . "</div>
                            </td>
                            <td class='px-4 py-3'>" . e($r['jenis_kelamin']) . " / <b>" . e($r['golongan_darah']) . "</b></td>
                            <td class='px-4 py-3'>" . e($r['no_telp'] ?? '-') . "</td>
                            <td class='px-4 py-3'>{$alergi_badge}</td>
                            <td class='px-4 py-3'>
                                <a href='pasien.php?hapus={$r['id_pasien']}' onclick=\"return confirm('Yakin hapus pasien " . addslashes($r['nama_pasien']) . " beserta riwayatnya dari database?')\" class='text-rose-600 hover:underline text-xs font-semibold'>Hapus</a>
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