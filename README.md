# OpenSID Custom - Impor Scan / Foto KK (RapidOCR ONNX Engine)

Aplikasi **OpenSID Custom** ini merupakan versi modifikasi dari **OpenSID v2403.0.0** yang dikembangkan khusus untuk mempermudah dan mempercepat proses impor data Kartu Keluarga (KK) dari dokumen cetak/scan menggunakan teknologi kecerdasan buatan **RapidOCR ONNX Engine**.

---

## 📷 Foto KK Miring Diluruskan Otomatis

Foto KK yang miring/trapezoid diluruskan otomatis sebelum OCR memakai OpenCV yang sudah terpasang (tanpa paket/model tambahan, foto diproses lokal). Bila sudut tidak terdeteksi atau hasil OCR kosong, operator dapat **mengatur empat titik sudut secara manual** pada foto lalu scan ulang (maks 5 kali per unggahan). Pratinjau impor menampilkan foto asli bergaris sudut dan hasil lurus, disertai peringatan bila foto buram, silau, KK terlalu kecil, atau sudut terpotong. Hasil lurus dan foto asli selalu dibandingkan agar anggota tidak hilang karena berhenti dini; tombol Unggah KK Lain dari hasil scan kembali ke dialog scan, dan Batal membersihkan sesi scan sementara. Tips foto: latar kontras, keempat sudut KK masuk bingkai, tanpa flash.

## 📦 Tutorial Instalasi Engine RapidOCR

Engine RapidOCR dapat terpasang di server Anda melalui salah satu dari **2 metode mudah** di bawah ini:

### 🌟 Metode 1: 1-Click Installer di Pop-up Modal OpenSID (Paling Mudah)
1. Masuk ke halaman admin OpenSID $\rightarrow$ Menu **Kependudukan** $\rightarrow$ **Keluarga**.
2. Klik tombol **Tambah KK Baru** $\rightarrow$ pilih **Impor Scan / Foto KK (OCR)**.
3. Status engine akan otomatis dideteksi:
   - Jika belum terpasang: muncul tombol `[ 📥 Install Engine RapidOCR Sekarang (1-Click) ]`.
   - Jika masih menggunakan versi lama: muncul tombol `[ 🚀 Upgrade ke PP-OCRv4 & OpenCV ]`.
   - Jika sudah versi terbaru: status menunjukkan `Ready (RapidOCR PP-OCRv4 + OpenCV Preprocessing ✅)`.
4. Klik tombol instalasi/upgrade, tunggu 15-40 detik hingga proses download selesai otomatis.

---

### 💻 Metode 2: Instalasi Manual via Terminal SSH / Command Line
Jika Anda memiliki akses terminal SSH di VPS/Server:
- **Di Linux Server / VPS (Ubuntu / Debian / cPanel)**:
  ```bash
  pip3 install --user "rapidocr[onnxruntime]>=2,<4" "onnxruntime>=1.17,<2" "opencv-python-headless>=4,<6" pymupdf
  ```
- **Di Local Windows Server (XAMPP / Laragon)**:
  ```bash
  pip install "rapidocr[onnxruntime]>=2,<4" "onnxruntime>=1.17,<2" "opencv-python-headless>=4,<6" pymupdf
  ```
  *(Sistem juga mendukung fallback ke binary lokal `bin/rapidocr/win64/rapidocr.exe` jika tersedia)*.

---

## 🎯 Fitur Unggulan Custom

### 1. Engine AI OCR Super Cepat & Lokal (RapidOCR PP-OCRv4 Model)
- Menggunakan arsitektur Deep Learning **PP-OCRv4 Latin Model** dari RapidOCR yang sangat ringan, cepat (< 2-3 detik), dan akurat mengenali teks bahasa Indonesia.
- Kompatibel penuh dengan paket Python `rapidocr` versi terbaru maupun versi lama `rapidocr_onnxruntime`.
- Berjalan 100% lokal di server Anda tanpa biaya API pihak ketiga, menjaga privasi kerahasiaan data kependudukan.

### 2. Pra-pemrosesan Citra Cerdas (Deteksi Sudut, OpenCV CLAHE & Auto-Orientation)
- **Deteksi Sudut & Pelurusan Perspektif**: Empat sudut KK pada foto dicari dengan OpenCV (Canny multi-kanal + Otsu), divalidasi ketat (konveks, luas dan rasio landscape KK wajar, skor keyakinan), lalu foto diluruskan dengan `warpPerspective` sebelum OCR sehingga foto miring/trapezoid terbaca tegak. Bila sudut tidak meyakinkan, foto asli dipakai apa adanya dan hasil lurus yang gagal dibaca otomatis dicoba ulang dari foto asli. Tanpa paket/model tambahan: memakai OpenCV yang sudah terpasang untuk RapidOCR, foto tidak dikirim ke pihak ketiga.
- **Contrast Limited Adaptive Histogram Equalization (CLAHE)**: Meningkatkan kontras lokal pada foto KK yang gelap, buram, atau kurang pencahayaan.
- **Mild Sharpening Filter**: Mempertajam tepi huruf/angka tipis pada cetakan fotokopi KK.
- **Auto-Orientation & Landscape Fix**: Otomatis mendeteksi dokumen foto tegak (portrait) dan memutarnya ke posisi standar horizontal (landscape).
- **Mesin Auto-Rotation Retry Multi-Sudut**: Jika dokumen terbalik, sistem otomatis mencoba sudut rotasi alternatif (+90°, -90°, 180°).

### 3. Kompatibilitas Multi-Format File (`.pdf`, `.jpg`, `.jpeg`, `.png`)
- Mendukung berkas **PDF Scan (`.pdf`)** maupun file **Gambar (`.jpg`, `.jpeg`, `.png`)**.
- Untuk berkas PDF scan, halaman pertama langsung diekstrak secara otomatis menggunakan rendering resolusi tinggi 300 DPI (via PyMuPDF) atau ekstraksi stream gambar internal.

### 4. Smart Parser & Pemetaan Data Presisi Tinggi
- **Word-Boundary Pendidikan & Profesi**: Mencegah salah deteksi pendidikan `SLTA` akibat singkatan `MA` pada nama penduduk (seperti Marsini, Madiun) atau kata `TAMAT`.
- **Deteksi Pekerjaan Akurat**: Memprioritaskan `MENGURUS RUMAH TANGGA` sebelum `GURU`, serta mengenali `BURUH HARIAN LEPAS` (termasuk deteksi rapat OCR `BURUHHARIAN LEPAS`), `BURUH TANI`, `BURUH NELAYAN`, `PNS`, `TNI`, `POLRI`, `SOPIR`, dan pekerjaan umum lainnya.
- **Indonesian Name Word Splitter**: Pemecahan otomatis suku kata nama Indonesia yang rapat tanpa spasi akibat hasil scan fotokopi (contoh: `INTANRAHMAWATI` $\rightarrow$ `INTAN RAHMAWATI`).
- **Pemetaan Presisi Nama Orang Tua (Ayah / Ibu)**: Algoritma pemisahan nama orang tua yang presisi (contoh: Ayah = `BASORI`, Ibu = `NING AMAH`).
- **Dukungan Titik Dua Unicode (`:`, `：`, `=`, `＝`)**: Mengenali variasi simbol titik dua pada bidang Header (RT/RW, Desa, Kecamatan, Alamat).
- **Y-Axis Clustering Dinamis**: Menjaga keutuhan baris data anggota keluarga pada dokumen resolusi tinggi.

### 5. Ubah Status Dasar Pindah Kolektif (Satu KK / Pindah Sebagian) & Permendagri 108/2019
- **Single Batch Relocation Form**: Memproses pengubahan status dasar `PINDAH` sekaligus untuk seluruh anggota keluarga (1 KK) atau sebagian anggota keluarga yang dicentang (*checkbox*) dalam 1 formulir terpadu.
- **Otomatisasi Pecah KK & No. KK Sementara (Permendagri No. 108/2019)**: Jika Kepala KK lama ikut pindah dan ada anggota keluarga yang ditinggalkan, sistem secara otomatis membuatkan **Kartu Keluarga Baru (No. KK Sementara)** untuk sisa anggota tersebut.
- **Smart Selection Kepala KK Baru**: Otomatis menyarankan anggota tersisa yang tertua (atau dapat dipilih via *dropdown* oleh operator).
- **Aksi Cepat Menu**: Menyediakan tombol `[ 🚚 Pindah KK / Sebagian ]` pada halaman rincian anggota keluarga dan tabel data keluarga.

### 6. Visualisasi Statistik Desa Interaktif & Cetak Resmi (SEO Friendly)
- **Rute URL SEO-Friendly**: Mendukung URL bersih berbasis slug untuk seluruh indikator kependudukan seperti `/data-statistik/pekerjaan`, `/data-statistik/rentang-umur`, `/daftar-pemilih-tetap`, dan `/perkembangan-penduduk`.
- **Filter Wilayah Bertingkat (Cascading AJAX)**: Penyaringan data demografi berdasarkan Dusun, RW, dan RT secara langsung tanpa memuat ulang seluruh halaman.
- **Toolbar Grafik Responsif & Sejajar**: Beralih antarmuka grafik batang, lingkaran (*pie*), dan garis (*line*) dengan preservasi query filter aktif serta tampilan tombol cetak yang sejajar rapi.
- **Laporan Cetak Resmi Standar A4**: Fitur cetak terintegrasi yang otomatis menampilkan Kop Surat Pemerintahan Desa, cakupan wilayah terpilih, membuka seluruh baris data rincian, menyembunyikan elemen web, serta menyertakan lembar tanda tangan pengesahan Kepala Desa.

### 7. Syarat PHP 8.3
- Versi ini mensyaratkan **PHP 8.3+** (termasuk 8.4, teruji lokal di PHP 8.4.29); PHP 8.2 tidak lagi didukung. OpenSpout memakai 4.33.3 dan mesin PDF memakai mPDF 8.4.0, keduanya versi tambalan keamanan yang mensyaratkan PHP 8.3+ (ekstensi `gd`, `dom`, `intl`, `zip` wajib aktif). Mitigasi di aplikasi tetap dipertahankan: berkas XLSX/ODS ber-atribut XML berlebihan ditolak sebelum dibaca, dan pembuatan PDF tidak mengizinkan resource remote apa pun.

### 8. Integrasi Cetak Dokumen In-App & Redesain Survei Kepuasan Layanan Mandiri
- **Cetak In-App Terpadu**: Pratinjau dan cetak Biodata Penduduk serta Salinan Kartu Keluarga (KK) kini tampil langsung di dalam antarmuka Layanan Mandiri tanpa membuka tab baru di peramban, dilengkapi toolbar navigasi cepat dan tata letak cetak dokumen A4 presisi (`@media print`).
- **Modernisasi Modal Survei Kepuasan**: Redesain popup penilaian survei kepuasan layanan saat keluar akun dengan card dialog modern, icon badge bintang emas, emotikon ekspresif, dan tata letak tombol aksi mobile yang sejajar rapi (berdampingan).

---

## 🛠️ Versi Rilis & Spesifikasi Lingkungan
- **Versi Rilis**: **v1.2.19** ([Lihat Catatan Rilis Lengkap](catatan_rilis.md))
- **Versi Basis**: **OpenSID v2403.0.0**
- **Framework**: CodeIgniter 3 + komponen Laravel (illuminate) 12.78.0 (database/pagination/view), Carbon 3.17.0
- **Lingkungan PHP**: **PHP 8.3+** (teruji 8.3 dan 8.4.29)
- **Database**: MySQL 5.7+ / MySQL 8.x LTS / MariaDB

---

## 🚀 Cara Penggunaan Aplikasi

### 📄 Impor Scan / Foto KK (OCR)
1. Masuk ke menu **Kependudukan** $\rightarrow$ **Keluarga**.
2. Klik tombol **Tambah KK Baru** $\rightarrow$ pilih **Impor Scan / Foto KK (OCR)**.
3. Unggah file dokumen Kartu Keluarga (format `.pdf`, `.jpg`, `.jpeg`, atau `.png`).
4. Klik **Unggah & Scan OCR**.
5. Periksa pratinjau data Header KK & Anggota Keluarga yang terekstrak, lalu klik **Simpan ke Database**.

### 🚚 Pindah Penduduk Kolektif (Satu KK / Pindah Sebagian)
1. Masuk ke menu **Kependudukan** $\rightarrow$ **Keluarga**.
2. Buka **Rincian Anggota Keluarga** atau klik ikon `🚚` pada kolom aksi tabel KK.
3. Klik tombol **`[ 🚚 Pindah KK / Sebagian ]`**.
4. Centang anggota keluarga yang akan dipindahkan (jika Kepala KK pindah sebagian, tentukan Kepala KK Baru untuk sisa anggota keluarga pada dropdown yang muncul).
5. Isi data kepindahan (Tujuan Pindah, Tanggal Peristiwa, Tanggal Lapor, Alamat Tujuan, No. SKP/Catatan).
6. Klik **Simpan & Proses Kepindahan**.

### 🎨 Konfigurasi Tema Publik (`desa/themes/tema`) untuk Desa Lain
Tema sudah dinamis mengikuti nama desa dan domain di pengaturan OpenSID. Untuk mengaktifkan **Disqus** atau **OneSignal** (opsional):
1. Salin `desa/themes/tema/config_desa.example.php` menjadi `desa/themes/tema/config_desa.php` (file ini diabaikan Git).
2. Isi `disqus_shortname`, `onesignal_app_id`, dan `onesignal_host` sesuai domain desa Anda.
3. Jika `disqus_shortname` dikosongkan, halaman artikel otomatis menggunakan **komentar bawaan OpenSID** (maks. 200 karakter, dengan captcha & moderasi admin).

---

## 📜 Lisensi & Credit

- **OpenSID**: Dikembangkan oleh Komunitas OpenSID ([https://github.com/OpenSID/OpenSID](https://github.com/OpenSID/OpenSID)) di bawah lisensi GNU General Public License v3.0 (GPLv3).
- **RapidOCR**: Engine OCR berbasis ONNX Runtime oleh RapidAI ([https://github.com/RapidAI/RapidOCR](https://github.com/RapidAI/RapidOCR)).
- **Custom Modul Impor OCR & Pindah KK**: Dikembangkan oleh Tim OpenSIDOCR.


---

## 🔒 Keamanan, Backup, Restore & Pembaruan

- **Installer OCR hanya Administrator.** Operator biasa tidak dapat memasang/menghapus engine OCR.
- **Pratinjau impor wajib diperiksa.** Pratinjau bersifat read-only (hanya NIK tidak 16 digit yang bisa dikoreksi) dan kolom yang tidak terbaca OCR memakai nilai bawaan, jadi periksa hasilnya sebelum simpan; hasil parse disimpan di server, bukan dipercaya dari browser.
- **Arsip KK** disimpan dengan nama acak di `desa/upload/dokumen/` (folder diberi `.htaccess` deny; di nginx tambahkan aturan `location ^~ /desa/upload/dokumen/ { deny all; }`).
- **Pembaruan delta + backup ringan:** updater membandingkan commit lokal dengan commit terbaru lewat GitHub Compare API dan hanya mengunduh berkas yang berubah (setiap berkas diverifikasi checksum blob Git-nya); bila delta tidak aman (commit lokal tidak dikenal, riwayat divergen, lebih dari 300 berkas berubah, unduhan/checksum gagal) updater otomatis beralih ke zip repo penuh sebelum menimpa berkas apa pun. Backup sebelum update hanya mencadangkan berkas yang akan ditimpa/dihapus (plus dump database) di `desa/upload/backup-updater/` dengan nama acak kuat dan manifest rollback di dalam zip-nya, dan membatalkan update bila backup gagal. Folder itu diberi `.htaccess` deny + `index.html`; **pengguna nginx wajib** menambahkan `location ^~ /desa/upload/backup-updater/ { deny all; }` karena nginx mengabaikan `.htaccess` dan folder itu berisi dump database. Sebelum mulai, updater memeriksa syarat PHP paket baru, ekstensi, kemampuan tulis nyata, dan ruang tulis akun (ruang bebas filesystem dan sisa kuota akun bila terbaca) terhadap perkiraan kebutuhan; update dibatalkan sebelum menimpa bila ruang tidak cukup. Kegagalan sesudah penyalinan/migrasi memicu rollback otomatis dari backup ringan.
- **Restore database** memvalidasi berkas dan membuat snapshot di `desa/upload/backup-restore/` sebelum menghapus tabel; bila validasi/snapshot gagal, data tidak berubah.
- **Login Layanan Mandiri** terkunci 15 menit setelah 5 kali PIN salah.
