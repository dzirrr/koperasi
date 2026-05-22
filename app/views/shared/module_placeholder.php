<?php

declare(strict_types=1);

$moduleDescriptions = [
    'anggota' => 'CRUD anggota, pencarian, filter, nomor anggota otomatis, dan detail profil.',
    'simpanan' => 'Simpanan pokok, wajib, sukarela, pinjaman, cicilan, bunga, dan riwayat transaksi.',
    'inventaris' => 'Manajemen barang, kategori, stok, kondisi, lokasi, dan riwayat barang masuk keluar.',
    'toko' => 'Katalog produk, keranjang, checkout sederhana, stok, diskon, dan produk unggulan.',
    'kasir' => 'POS sederhana, input kode barang, metode pembayaran, cetak struk, dan laporan harian.',
    'laporan' => 'Rekap koperasi, laporan anggota, simpan pinjam, inventaris, toko, dan penjualan.',
];
?>
<div class="panel">
    <div class="empty-state">
        <span class="empty-icon"><i class="bi bi-tools"></i></span>
        <h2><?= e($title ?? 'Modul'); ?></h2>
        <p><?= e($moduleDescriptions[$page] ?? 'Modul ini akan dibuat pada tahap berikutnya.'); ?></p>
        <a class="btn btn-primary" href="<?= route_url('dashboard'); ?>">
            <i class="bi bi-arrow-left"></i>
            Kembali ke Dashboard
        </a>
    </div>
</div>
