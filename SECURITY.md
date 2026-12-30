# Keamanan

## Advisory dependensi (31 Desember 2026)

`composer audit` bersih: **tidak ada advisory** pada dependensi saat ini.

Advisory terakhir yang sebelumnya diterima sementara, `tecnickcom/tcpdf`
6.11.4 (tambalan hanya di TCPDF 7 yang tidak didukung `spipu/html2pdf`),
sudah tertutup dengan mengganti mesin PDF: html2pdf/TCPDF dibuang, diganti
**mPDF 8.4.0** (di atas 8.3.3 yang menambal CVE SVG/SSRF pada mPDF
<= 8.3.2) lewat wrapper `App\Services\PdfSurat`, dan QR Code memakai
**chillerlan/php-qrcode 6.0.1**.

Mitigasi yang tetap dipertahankan:

1. Semua pembuatan PDF (surat, laporan, lampiran, DTKS) memblokir resource
   remote di wrapper: gambar/CSS dari URL http/https/ftp/file dan sejenisnya
   tidak dimuat server; gambar harus berkas lokal atau `data:image`. Ini
   setara `resetAllowedHosts()` pada html2pdf lama.
2. `unserialize()` atas berkas cache lokal memakai `allowed_classes => false`,
   sehingga objek tidak pernah dibangun dari data berkas. Pemakaian
   `unserialize()` lain hanya atas konstanta aplikasi sendiri.

## Melaporkan kerentanan

Laporkan lewat GitHub Security Advisories repositori ini. Jangan sertakan data
penduduk atau kredensial dalam laporan.
