<?php
include 'koneksi.php';
include 'header.php';

$q_ob = mysqli_query($conn, "SELECT MAX(id_obat) AS max_id FROM obat");
$next_ob = (mysqli_fetch_assoc($q_ob)['max_id'] ?? 0) + 1;
$auto_kode_obat = "OB-" . str_pad($next_ob, 3, "0", STR_PAD_LEFT);

// Simpan Dokter Baru
if (isset($_POST['simpan_dokter'])) {
    $nama  = mysqli_real_escape_string($conn, $_POST['nama_dokter']);
    $spes  = mysqli_real_escape_string($conn, $_POST['spesialisasi']);
    $sip   = mysqli_real_escape_string($conn, $_POST['no_sip']);
    $telp  = mysqli_real_escape_string($conn, $_POST['no_telp']);
    $tarif = (float)$_POST['tarif_konsultasi'];

    if (mysqli_query($conn, "INSERT INTO dokter (nama_dokter, spesialisasi, no_sip, no_telp, tarif_konsultasi) VALUES ('$nama', '$spes', '$sip', '$telp', '$tarif')")) {
        echo "<script>alert('Data dokter berhasil ditambahkan!'); window.location='dokter_obat.php';</script>";
    } else {
        echo "<script>alert('Gagal menambah dokter: " . addslashes(mysqli_error($conn)) . "');</script>";
    }
}

// Simpan Obat Baru
if (isset($_POST['simpan_obat'])) {
    $kode   = mysqli_real_escape_string($conn, $_POST['kode_obat']);
    $nama   = mysqli_real_escape_string($conn, $_POST['nama_obat']);
    $gol    = mysqli_real_escape_string($conn, $_POST['golongan']);
    $bentuk = mysqli_real_escape_string($conn, $_POST['bentuk_sediaan']);
    $satuan = mysqli_real_escape_string($conn, $_POST['satuan']);
    $stok   = (int)$_POST['stok'];
    $harga  = (float)$_POST['harga_satuan'];

    if (mysqli_query($conn, "INSERT INTO obat (kode_obat, nama_obat, golongan, bentuk_sediaan, satuan, stok, harga_satuan) 
                             VALUES ('$kode', '$nama', '$gol', '$bentuk', '$satuan', '$stok', '$harga')")) {
        echo "<script>alert('Data obat berhasil ditambahkan!'); window.location='dokter_obat.php';</script>";
    } else {
        echo "<script>alert('Gagal menambah obat: " . addslashes(mysqli_error($conn)) . "');</script>";
    }
}

// Hapus Dokter dari Database
if (isset($_GET['hapus_dokter'])) {
    $id = (int)$_GET['hapus_dokter'];
    if (!mysqli_query($conn, "DELETE FROM dokter WHERE id_dokter = $id")) {
        echo "<script>alert('Dokter tidak dapat dihapus karena masih memiliki riwayat kunjungan pasien.'); window.location='dokter_obat.php';</script>";
    } else {
        echo "<script>alert('Data dokter berhasil dihapus permanen dari database!'); window.location='dokter_obat.php';</script>";
    }
}

// Hapus Obat dari Database
if (isset($_GET['hapus_obat'])) {
    $id = (int)$_GET['hapus_obat'];
    if (!mysqli_query($conn, "DELETE FROM obat WHERE id_obat = $id")) {
        echo "<script>alert('Obat tidak dapat dihapus karena sudah tercatat pada resep pasien.'); window.location='dokter_obat.php';</script>";
    } else {
        echo "<script>alert('Data obat berhasil dihapus permanen dari database!'); window.location='dokter_obat.php';</script>";
    }
}
?>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-800">Master Data Dokter & Farmasi (Obat)</h2>
    <p class="text-sm text-slate-500">Kelola daftar dokter praktik beserta stok dan harga satuan obat klinik.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Bagian Dokter -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 h-fit">
        <h3 class="font-bold text-slate-800 mb-4"><i class="fa-solid fa-user-doctor text-blue-600 mr-2"></i>Tambah & Daftar Dokter</h3>
        <form method="POST" class="grid grid-cols-2 gap-2.5 text-sm mb-5">
            <input type="text" name="nama_dokter" placeholder="Nama Dokter (mis. dr. Budi)" required class="border border-slate-300 rounded-lg px-3 py-2">
            <input type="text" name="spesialisasi" placeholder="Spesialisasi (mis. Umum)" required class="border border-slate-300 rounded-lg px-3 py-2">
            <input type="text" name="no_sip" placeholder="Nomor SIP (unik)" required class="border border-slate-300 rounded-lg px-3 py-2">
            <input type="text" name="no_telp" placeholder="No. Telepon" class="border border-slate-300 rounded-lg px-3 py-2">
            <input type="number" name="tarif_konsultasi" placeholder="Tarif Konsultasi (Rp)" required class="col-span-2 border border-slate-300 rounded-lg px-3 py-2">
            <button type="submit" name="simpan_dokter" class="col-span-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-xl transition">Tambah Dokter</button>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 uppercase text-slate-500">
                    <tr>
                        <th class="p-2.5">Nama Dokter</th>
                        <th class="p-2.5">Spesialis</th>
                        <th class="p-2.5">No. SIP</th>
                        <th class="p-2.5">Tarif</th>
                        <th class="p-2.5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php
                    $qd = mysqli_query($conn, "SELECT * FROM dokter ORDER BY id_dokter DESC");
                    while ($d = mysqli_fetch_assoc($qd)) {
                        echo "<tr class='hover:bg-slate-50'>
                            <td class='p-2.5 font-semibold'>" . e($d['nama_dokter']) . "</td>
                            <td class='p-2.5'>" . e($d['spesialisasi']) . "</td>
                            <td class='p-2.5 text-slate-500'>" . e($d['no_sip']) . "</td>
                            <td class='p-2.5 text-blue-700 font-semibold'>" . rupiah($d['tarif_konsultasi']) . "</td>
                            <td class='p-2.5'>
                                <a href='dokter_obat.php?hapus_dokter={$d['id_dokter']}' onclick=\"return confirm('Yakin ingin menghapus dokter " . addslashes($d['nama_dokter']) . " dari database?')\" class='text-rose-600 hover:underline font-semibold'>Hapus</a>
                            </td>
                        </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bagian Obat -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 h-fit">
        <h3 class="font-bold text-slate-800 mb-4"><i class="fa-solid fa-pills text-blue-600 mr-2"></i>Tambah & Stok Obat</h3>
        <form method="POST" class="grid grid-cols-2 gap-2.5 text-sm mb-5">
            <input type="text" name="kode_obat" value="<?= $auto_kode_obat ?>" readonly class="bg-slate-100 border border-slate-300 rounded-lg px-3 py-2 font-bold text-blue-700">
            <input type="text" name="nama_obat" placeholder="Nama Obat & Dosis" required class="border border-slate-300 rounded-lg px-3 py-2">
            <select name="golongan" class="border border-slate-300 rounded-lg px-3 py-2">
                <option value="Bebas">Bebas</option>
                <option value="Bebas Terbatas">Bebas Terbatas</option>
                <option value="Keras">Keras</option>
            </select>
            <select name="bentuk_sediaan" class="border border-slate-300 rounded-lg px-3 py-2">
                <option value="Tablet">Tablet</option>
                <option value="Kapsul">Kapsul</option>
                <option value="Sirup">Sirup</option>
                <option value="Salep">Salep</option>
                <option value="Serbuk">Serbuk</option>
                <option value="Tetes">Tetes</option>
                <option value="Injeksi">Injeksi</option>
            </select>
            <input type="text" name="satuan" placeholder="Satuan (tablet/kapsul)" required class="border border-slate-300 rounded-lg px-3 py-2">
            <input type="number" name="stok" placeholder="Stok Awal" required class="border border-slate-300 rounded-lg px-3 py-2">
            <input type="number" name="harga_satuan" placeholder="Harga Satuan (Rp)" required class="col-span-2 border border-slate-300 rounded-lg px-3 py-2">
            <button type="submit" name="simpan_obat" class="col-span-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-xl transition">Tambah Obat</button>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 uppercase text-slate-500">
                    <tr>
                        <th class="p-2.5">Kode & Nama Obat</th>
                        <th class="p-2.5">Sediaan</th>
                        <th class="p-2.5">Stok</th>
                        <th class="p-2.5">Harga</th>
                        <th class="p-2.5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php
                    $qo = mysqli_query($conn, "SELECT * FROM obat ORDER BY id_obat DESC");
                    while ($o = mysqli_fetch_assoc($qo)) {
                        echo "<tr class='hover:bg-slate-50'>
                            <td class='p-2.5'><span class='font-bold text-blue-600'>" . e($o['kode_obat']) . "</span> - <span class='font-semibold'>" . e($o['nama_obat']) . "</span></td>
                            <td class='p-2.5'>" . e($o['bentuk_sediaan']) . "</td>
                            <td class='p-2.5 font-bold'>" . e($o['stok']) . " " . e($o['satuan']) . "</td>
                            <td class='p-2.5'>" . rupiah($o['harga_satuan']) . "</td>
                            <td class='p-2.5'>
                                <a href='dokter_obat.php?hapus_obat={$o['id_obat']}' onclick=\"return confirm('Yakin ingin menghapus obat " . addslashes($o['nama_obat']) . " dari database?')\" class='text-rose-600 hover:underline font-semibold'>Hapus</a>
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