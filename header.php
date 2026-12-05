<?php
$halaman = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMKLINIK - Sistem Informasi Klinik</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-100 font-sans text-slate-800">
<div class="flex min-h-screen w-full">
    <!-- Sidebar Kiri (Latar Belakang Biru Medis) -->
    <aside class="w-64 shrink-0 bg-blue-600 text-white flex flex-col shadow-xl">
        <div class="p-6 border-b border-blue-600 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white text-blue-700 flex items-center justify-center text-xl font-bold shadow">
                <i class="fa-solid fa-hospital"></i>
            </div>
            <div>
                <h1 class="text-lg font-bold tracking-wide">SIMKLINIK</h1>
                <p class="text-xs text-blue-200"> Sistem Informasi Klinik</p>
            </div>
        </div>

        <nav class="flex-1 p-4 space-y-1.5 text-sm">
            <a href="index.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $halaman == 'index.php' ? 'bg-white text-blue-800 font-bold shadow-md' : 'text-blue-100 hover:bg-blue-600 hover:text-white' ?>">
                <i class="fa-solid fa-chart-pie w-5"></i> Dashboard
            </a>
            <a href="pasien.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $halaman == 'pasien.php' ? 'bg-white text-blue-800 font-bold shadow-md' : 'text-blue-100 hover:bg-blue-600 hover:text-white' ?>">
                <i class="fa-solid fa-user-injured w-5"></i> Data Pasien
            </a>
            <a href="dokter_obat.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $halaman == 'dokter_obat.php' ? 'bg-white text-blue-800 font-bold shadow-md' : 'text-blue-100 hover:bg-blue-600 hover:text-white' ?>">
                <i class="fa-solid fa-user-doctor w-5"></i> Dokter & Obat
            </a>
            <a href="kunjungan.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $halaman == 'kunjungan.php' ? 'bg-white text-blue-800 font-bold shadow-md' : 'text-blue-100 hover:bg-blue-600 hover:text-white' ?>">
                <i class="fa-solid fa-calendar-check w-5"></i> Pendaftaran Kunjungan
            </a>
            <a href="pemeriksaan.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $halaman == 'pemeriksaan.php' ? 'bg-white text-blue-800 font-bold shadow-md' : 'text-blue-100 hover:bg-blue-600 hover:text-white' ?>">
                <i class="fa-solid fa-stethoscope w-5"></i> Pemeriksaan & Resep
            </a>
            <a href="transaksi.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $halaman == 'transaksi.php' ? 'bg-white text-blue-800 font-bold shadow-md' : 'text-blue-100 hover:bg-blue-600 hover:text-white' ?>">
                <i class="fa-solid fa-cash-register w-5"></i> Kasir & Transaksi
            </a>
        </nav>

        <div class="p-4 border-t border-blue-600 text-xs text-blue-200 text-center">
            Proyek Basis Data • Semester 3
        </div>
    </aside>

    <!-- Konten Utama -->
    <main class="flex-1 min-w-0 p-8 overflow-y-auto">
        <div class="w-full max-w-7xl mx-auto">