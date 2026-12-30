# Keamanan

## Advisory yang diterima sementara (30 Desember 2026)

`composer audit` menyisakan 5 advisory pada 2 paket:

- `nesbot/carbon` 2.74.0 (4 advisory). Tambalan hanya tersedia di Carbon 3.17+.
  Carbon datang dari `illuminate/support` 8.x, sehingga naik ke Carbon 3 berarti
  migrasi komponen Laravel 8 ke 11, pekerjaan mayor tersendiri.
- `tecnickcom/tcpdf` 6.11.4 (1 advisory). Tambalan hanya tersedia di TCPDF 7.0+.
  TCPDF datang dari `spipu/html2pdf` 5.4.0 yang belum mendukung TCPDF 7, sehingga
  naik berarti mengganti mesin PDF surat.

Keduanya diterima sementara dengan mitigasi berikut, bukan dibiarkan tanpa kendali:

1. Semua pembuatan PDF (surat, laporan, DTKS) menegaskan allowlist host remote
   kosong lewat `getSecurityService()->resetAllowedHosts()`. Gambar dan resource
   surat harus berkas lokal; URL dari input pengguna tidak dimuat server.
2. `unserialize()` atas berkas cache lokal memakai `allowed_classes => false`,
   sehingga objek (termasuk Carbon) tidak pernah dibangun dari data berkas.
   Pemakaian `unserialize()` lain hanya atas konstanta aplikasi sendiri.
3. Carbon dipakai langsung hanya untuk waktu sekarang (`Carbon::now()` di migrasi
   data awal); tidak ada parsing tanggal dari input tak tepercaya lewat Carbon.

Rencana penutup: migrasi illuminate 8 ke 11 bertahap diuji per tahap, dan
penggantian mesin PDF, masing-masing sebagai pekerjaan tersendiri dengan uji
dashboard, kependudukan, dan cetak surat.

## Melaporkan kerentanan

Laporkan lewat GitHub Security Advisories repositori ini. Jangan sertakan data
penduduk atau kredensial dalam laporan.
