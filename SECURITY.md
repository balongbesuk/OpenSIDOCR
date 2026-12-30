# Keamanan

## Advisory yang diterima sementara (30 Desember 2026)

`composer audit` menyisakan 1 advisory pada 1 paket:

- `tecnickcom/tcpdf` 6.11.4 (1 advisory). Tambalan hanya tersedia di TCPDF 7.0+.
  TCPDF datang dari `spipu/html2pdf` 5.4.0 yang belum mendukung TCPDF 7, sehingga
  naik berarti mengganti mesin PDF surat.

Empat advisory `nesbot/carbon` 2.74.0 yang sebelumnya diterima sementara sudah
tertutup oleh migrasi illuminate 11 / Carbon 3.17.0.

Advisory TCPDF diterima sementara dengan mitigasi berikut, bukan dibiarkan
tanpa kendali:

1. Semua pembuatan PDF (surat, laporan, DTKS) menegaskan allowlist host remote
   kosong lewat `getSecurityService()->resetAllowedHosts()`. Gambar dan resource
   surat harus berkas lokal; URL dari input pengguna tidak dimuat server.
2. `unserialize()` atas berkas cache lokal memakai `allowed_classes => false`,
   sehingga objek tidak pernah dibangun dari data berkas. Pemakaian
   `unserialize()` lain hanya atas konstanta aplikasi sendiri.

Rencana penutup: penggantian mesin PDF sebagai pekerjaan tersendiri dengan uji
dashboard, kependudukan, dan cetak surat.

## Melaporkan kerentanan

Laporkan lewat GitHub Security Advisories repositori ini. Jangan sertakan data
penduduk atau kredensial dalam laporan.
