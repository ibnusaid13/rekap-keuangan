---
title: Rekap Keuangan Bulanan
emoji: 💰
colorFrom: blue
colorTo: indigo
sdk: docker
app_port: 7860
pinned: false
---

# Dashboard Rekap Keuangan Bulanan

Aplikasi web manajemen dan analisis keuangan pribadi periode Juli–Desember 2026.

- **Pengembang:** Ibnu Said (Mahasiswa Sistem Informasi — Universitas Pamulang)
- **Teknologi:** Laravel 13, PHP 8.4, MySQL, Blade, Tailwind CSS, Alpine.js, Chart.js

## Fitur Utama
- **Profil Awal:** Halaman perkenalan pengembang dan ringkasan statistik transaksi.
- **Dashboard:** Total pemasukan, total pengeluaran, sisa saldo, grafik bulanan, grafik donat per kategori, ringkasan metode pembayaran, 5 transaksi terakhir, dan filter bulan instan.
- **Data Transaksi & Kategori:** Pencarian, filter, pagination, serta CRUD lengkap.
- **Prediksi Pengeluaran:** Perbandingan Regresi Linear (`y = a + bx`) dan Moving Average 3 Bulan memakai evaluasi *walk-forward* (MAE & MAPE).
- **Optimasi Target Tabungan:** Simulasi batas pengeluaran bulan depan dengan prioritas penghematan pada kategori *Jajan / Hiburan*.
- **Anggaran Adaptif:** Evaluasi error otomatis saat ada data baru, status kategori (`Aman`, `Waspada`, `Melebihi`), saran per kategori, dan penyesuaian batas bulan berikutnya.
