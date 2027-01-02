Aplikasi **OpenSIDOCR** merupakan pengembangan lanjutan dari **OpenSID versi 2403.0.0** dan seterusnya oleh Tim OpenSIDOCR ([balongbesuk/OpenSIDOCR](https://github.com/balongbesuk/OpenSIDOCR)).

### Rilis v1.2.21 (Perbaikan Pratinjau Scan & Titik Manual)

1. **Anggota tidak hilang karena berhenti dini:** hasil lurus dan foto asli selalu dibandingkan, dan varian kontras dicoba bila anggota terbaca kurang dari 3, agar anggota lain tidak tersembunyi di kandidat berikutnya.
2. **Panel hasil pelurusan tampil di pratinjau scan:** foto bergaris sudut, hasil lurus, peringatan kualitas, dan tombol Atur Sudut Manual kini muncul pada halaman pratinjau hasil unggah scan; impor PDF tidak berubah.
3. **Unggah KK Lain sesuai jalur:** hasil scan kembali ke dialog scan, hasil PDF ke dialog PDF.
4. **Halaman titik manual rapi dan Batal bekerja:** tidak lagi melebar tertutup sidebar, dan Batal membersihkan sesi lalu kembali ke Data Keluarga.

### Rilis v1.2.20 (Foto KK Miring Diluruskan + Atur Sudut Manual)

1. **Deteksi sudut KK:** foto KK yang miring atau trapezoid kini diluruskan otomatis sebelum OCR, memakai OpenCV yang sudah terpasang untuk RapidOCR — tanpa paket/model tambahan dan foto tetap diproses lokal.
2. **Tetap aman bila ragu:** bila empat sudut tidak meyakinkan, foto asli dipakai seperti sebelumnya; hasil lurus yang gagal dibaca dicoba ulang dari foto asli, lalu fallback kontras dan rotasi yang sudah ada.
3. **Atur sudut manual:** bila sudut gagal terdeteksi atau hasil OCR kosong/meleset, operator dapat menggeser empat titik sudut pada foto lalu scan ulang (maks 5 kali per unggahan).
4. **Pratinjau hasil lurus + peringatan kualitas:** operator melihat foto asli bergaris sudut dan hasil lurus sebelum simpan; foto buram/silau/terlalu kecil/terpotong diberi peringatan dan saran foto ulang.
5. **Hasil OCR terbaik otomatis:** sistem memilih hasil paling lengkap dari hasil lurus, foto asli, dan varian kontras, berhenti dini bila sudah lengkap.
6. **Pratinjau data tidak berubah:** hasil impor tetap read-only dan wajib diperiksa operator seperti sebelumnya.

### Rilis v1.2.19 (Atribusi KK Per Dusun)

1. **KK per dusun selaras semua halaman:** Data Wilayah, Rekapitulasi/Laporan, dan filter Keluarga memakai cluster kepala keluarga, sama dengan jiwa per wilayah; tidak ada lagi KK bergeser antar dusun antar halaman.

### Rilis v1.2.18 (Edit Artikel & KK Wilayah)

1. **Edit artikel grup buatan sendiri bisa disimpan:** tidak lagi terlempar ke login periksa data.
2. **KK Data Wilayah selaras Rekapitulasi:** kepala yang sudah pindah KK tidak terhitung ganda.

### Rilis v1.2.17 (Artikel Grup Baru & Data Wilayah)

1. **Hak ubah artikel grup baru berlaku:** hak submodul se-controller digabung, tidak tertutup slider/induk Admin Web.
2. **Artikel sendiri saja:** grup buatan sendiri konsisten hanya mengubah artikelnya.
3. **Data Wilayah publik selalu tampil:** sisa pencarian admin tidak lagi menyaring daftar dusun publik.
4. **Log lebih jelas:** hak akses ditolak dan sesi berakhir tercatat di log sistem.

### Rilis v1.2.16 (Anomali Laporan Diperbaiki)

1. **Buku Induk sama penduduk aktif:** penduduk hilang tidak lagi ikut total Buku Induk.
2. **Kepala KK tidak ganda:** KK aktif mensyaratkan kepala adalah anggota KK itu sendiri, selaras statistik Hubungan KK.
3. **Kategori KK tegas:** KK Kosong berarti tanpa anggota hidup; No. KK Sementara adalah subset KK aktif, bukan tambahan di luar KK aktif.
4. **Aritmetika Laporan klop:** baris Penyesuaian KK menampung pecah/ganti kepala/hapus/koreksi KK.
5. **Kelompok Rentan benar label dan umur:** kolom L/P adalah Jiwa, bayi umur 0, lansia 60 tahun ke atas.
6. **Dashboard historis selaras buku:** KK bulan/tahun lalu memakai definisi KK aktif yang sama dengan Laporan/Rekapitulasi.

### Rilis v1.2.15 (KK Aktif Satu Definisi)

1. **Satu definisi KK aktif:** Laporan Bulanan, Buku Rekapitulasi, dan dashboard kini sama-sama menghitung keluarga yang kepala keluarganya hidup/tinggal di desa pada batas bulan, bukan tiga cara berbeda seperti sebelumnya.
2. **Bulan berjalan sama data sekarang:** KK akhir bulan berjalan persis angka dashboard saat ini.
3. **Bulan tertutup tidak berubah:** KK awal/akhir bulan lalu dihitung menurut `tgl_lapor`; mutasi terlambat masuk bulan pelaporan dan pecah KK bulan berjalan tidak dihitung mundur ke bulan lalu.
4. **Rekapitulasi per dusun konsisten:** Jlh KK + Anggota sama dengan jiwa awal/akhir dusun, dan rincian KK Laporan menampilkan daftar KK aktif yang sama.

### Rilis v1.2.14 (Rekapitulasi Awal/Akhir Sesuai Laporan)

1. **Penduduk awal dari log terakhir:** Buku Rekapitulasi kini menghitung penduduk awal per dusun sama seperti Laporan Bulanan (log terakhir per orang sebelum bulan laporan, patokan `tgl_lapor`), bukan menjumlah seluruh baris log lama yang membuat awal/akhir jauh lebih rendah dan dusun tanpa cluster negatif.
2. **Dusun tidak diketahui:** penduduk tanpa cluster tampil sebagai `TIDAK DIKETAHUI` dan masuk total.
3. **Hilang terhitung:** Kurang Keluar ikut menghitung penduduk hilang seperti Laporan Bulanan.

### Rilis v1.2.13 (Delta Update Aman)
- Pembaruan aplikasi hanya mengunduh berkas yang berubah dari GitHub (delta), memvalidasi sintaksnya di staging, menyalin secara atomik dengan `vendor/` terakhir, menguji boot kode baru pada request terpisah, dan rollback otomatis bila gagal atau proses terputus di tengah jalan. Backup lama dibersihkan menyisakan satu set terakhir; kuota hosting diperiksa sebelum unduhan dimulai.

### Rilis v1.2.12 (Perbaikan Signature Conditionable)

1. **Signature `when`/`unless` eksplisit:** trait Conditionable illuminate kini `?callable $callback = null, ?callable $default = null` dengan penjagaan callback null, menutup error 500 sesudah update yang dipicu signature lama tanpa tipe. Perilaku dengan callback tidak berubah.

### Rilis v1.2.11 (Buku Rekapitulasi dan Mutasi Sesuai Log Penduduk)

1. **Rekapitulasi mendeteksi mati dan pindah:** query rekapitulasi tidak lagi hanya mengambil penduduk yang sekarang hidup (`status_dasar = 1`), yang sebelumnya membuat Kurang Mati/Kurang Keluar selalu 0 di semua bulan. Angka kini dihitung dari log peristiwa.
2. **Mutasi disamakan dengan Laporan Bulanan:** Buku Mutasi tidak lagi hanya penduduk Tetap; mutasi Tidak Tetap/Pendatang ikut tampil, dan filter bocor dari halaman Log Penduduk (jenis kelamin, agama, dusun, RW, RT) dibersihkan saat membuka/mencetak buku.
3. **Patokan bulan `tgl_lapor`:** seperti buku manual, peristiwa dicatat di bulan laporan diterima; tanggal peristiwa tetap ditampilkan apa adanya. Laporan bulan yang sudah ditutup tidak berubah diam-diam.

### Rilis v1.2.10 (PHP 8.3/8.4, illuminate 12, Mesin PDF mPDF, dan Advisory Nol)

Rilis pemeliharaan besar fondasi aplikasi: syarat PHP naik, komponen Laravel diperbarui dua lini mayor, mesin PDF diganti, updater diperkuat, dan seluruh advisory keamanan dependensi tertutup (`composer audit` 0 advisory):

1. **Syarat PHP 8.3+:** PHP 8.2 tidak lagi didukung. Teruji di PHP 8.3 dan **PHP 8.4.29** (halaman utama, dashboard, kependudukan, dan cetak surat normal). Instalasi yang masih PHP 8.2 harus naik versi PHP dulu sebelum memperbarui aplikasi; updater menolak update dengan pesan jelas bila syarat PHP paket baru tidak terpenuhi.
2. **Komponen Laravel (illuminate) 12.78.0:** naik bertahap dari illuminate 8 ke 11 lalu 12, disertai Carbon 3.17.0 dan Symfony 7.4.28. Blade kini memakai `illuminate/view` langsung dan DataTables di-vendor ke `app/DataTables`, sehingga tidak ada lagi paket pengunci versi illuminate. Cache Blade lama perlu dibersihkan sekali sesudah update.
3. **Mesin PDF mPDF 8.4.0:** menggantikan html2pdf/TCPDF yang advisory-nya tidak tertambal di lini lama. QR Code memakai chillerlan/php-qrcode 6.0.1. Template surat/lampiran/DTKS yang sudah ada tidak perlu diubah; resource remote tetap diblokir (gambar harus berkas lokal atau `data:image`). Font surat memakai font inti mPDF sehingga folder font biner `ttfonts` tidak perlu didistribusikan. Ekstensi `gd`, `dom`, `intl`, dan `zip` wajib aktif.
4. **Keamanan dependensi bersih:** OpenSpout 4.33.3, escpos-php 5.0, anti-xss 4.2.6, TinyMCE 8.12.0, perbaikan XSS hasil scan QR, dan vendor mati (spipu, tecnickcom, jenssegers, agungsugiarto) dihapus dari repositori.
5. **Updater bertahap + delta:** pembaruan tidak lagi satu request panjang yang diputus proxy/CDN; kini bertahap dengan persen kemajuan, log persisten, kunci proses, paket delta hanya berkas berubah (terverifikasi checksum), backup ringan hanya berkas yang ditimpa/dihapus plus dump database, preflight kuota ruang tulis, dan rollback otomatis bila gagal sesudah penyalinan.
6. **OCR KK:** pratinjau impor Scan/Foto KK read-only (hanya NIK tidak 16 digit yang bisa dikoreksi) dan teruji lokal berjalan lancar; sedikit pembacaan yang kurang dicatat untuk perbaikan berikutnya, hasil pratinjau tetap wajib diperiksa sebelum simpan.

### Rilis v1.2.9 (Optimalisasi Komprehensif Responsivitas Mobile, Navigasi Sidebar, Layanan Mandiri, dan Cetak Surat)

Rilis pembaruan antarmuka responsif mobile terpadu di seluruh modul admin OpenSID, pemulihan panel identitas desa dan navigasi sidebar di ponsel, penyempurnaan modul layanan persuratan, pengaturan mandiri, optimasi gambar, dan survei kepuasan layanan:

#### Antarmuka & Responsivitas Mobile (*Mobile UI & Ergonomics*)

1. **Pemulihan Identitas Desa & Sinkronisasi Navigasi Sidebar Ponsel:**
   - Membatasi seluruh aturan mini-sidebar collapse desktop (`.sidebar-collapse`) agar hanya berjalan pada layar PC (`@media (min-width: 768px)`), mengeliminasi bug logo desa menciut (30px) dan teks nama desa/wilayah yang hilang di layar ponsel.
   - Menambahkan aturan khusus mobile (`@media (max-width: 767px)`) untuk `.sidebar-open .main-sidebar .user-panel` sehingga logo desa (44x44px) dan identitas desa/kecamatan/kabupaten tampil utuh berdampingan secara horizontal.
   - Mengatasi masalah sidebar macet (*state desync* toggle): membersihkan class `sidebar-collapse` otomatis di layar ponsel (< 768px) dan mengikat persistensi `localStorage` hanya pada layar desktop melalui event resmi AdminLTE (`collapsed.pushMenu` & `expanded.pushMenu`).
   - Peningkatan touch target ergonomis menu sidebar di ponsel: menu utama min-height 44px, submenu min-height 42px (mencegah salah sentuh jempol), form pencarian menu `#cari-menu` proporsional 38px, pergeseran konten sinkron 270px dengan backdrop overlay semi-transparan, serta aktivasi smooth momentum touch scrolling.

2. **Standardisasi Tombol Aksi Mobile & Filter Global (Card-Pill System):**
   - Mengubah susunan tombol aksi toolbar `.box-header` yang sebelumnya menumpuk vertikal kaku menjadi kartu mandiri ergonomis (*card-pill*) berjarak aman (`min-height: 42px`, `border-radius: 6px`, margin 8px) di seluruh modul admin (Kependudukan, Keluarga, Wilayah, Pengaturan, Buku Administrasi, dsb.).
   - Memberi aksen pemisah khusus pada tombol aksi destruktif (Hapus Data Terpilih) untuk mencegah risiko salah pencet (*accidental tap*).
   - Menyelaraskan filter dropdown, Select2, serta kotak pencarian agar memiliki tinggi sentuh standar (38px) dan tersusun rapi tanpa patah (*no float snagging*).

3. **Modul Cetak Layanan Surat (`/surat`):**
   - Memperbaiki tabrakan tombol aksi mobile: mengelompokkan tombol *Buat Surat* dan bintang favorit dalam `.btn-group-aksi` (lebar otomatis) dengan tombol favorit simetris 32x32px agar tidak menabrak kolom *NAMA SURAT*.
   - Mengoptimalkan dropdown pencarian judul surat di header (`#cetak-surat` Select2) dengan pembungkus grid responsif penuh sehingga teks placeholder tidak terpotong di PC maupun ponsel.
   - Memperbarui warna sorotan baris template surat desa (`.select-row`) dari oranye pekat menjadi amber pastel lembut (`#fffbeb` / hover `#fef3c7`), serta menambahkan badge penanda status jenis surat (`RTF (Desa)` / `TinyMCE (Desa)`).

4. **Modul Pengaturan Layanan Mandiri (`/setting/mandiri`):**
   - Membersihkan tag penutup liar yang merusak layout form pengaturan.
   - Menstandarkan card header, atribut semantik `for="{{ $pengaturan->key }}"` pada label, dan teks keterangan `text-muted`.
   - Memperbaiki input group pemilih berkas desktop: tinggi seragam 34px, batas rapat (*flush*), tombol berlabel `<i class="fa fa-folder-open"></i> Browse`, dan memindahkan input berkas hidden ke luar `.input-group`.
   - Ketahanan PHP 8: validasi `!empty($data['latar_*'])` dan safe JSON encoding pada array input untuk mencegah peringatan undefined key dan type error.

5. **Modul Indeks Kepuasan Layanan / Pendapat (`/pendapat`):**
   - Menyelaraskan ikon emotikon survei kepuasan dengan modul Layanan Mandiri (*Sangat Puas*, *Puas*, *Cukup*, *Buruk*).
   - Memperbaiki posisi dropdown filter `Periode` di layar ponsel agar tidak bentrok atau menimpa judul modul.

6. **Modul Optimasi Gambar (`/optimasi_gambar`) & Pengaturan Web Slider (`/web/slider`):**
   - Merapikan visualisasi hierarki direktori penyimpanan folder dan subfolder upload dengan badge penanda bertingkat (`L__`) dan tombol resize responsif tanpa overlap.
   - Menstandarkan opsi radio button sumber gambar slider dan tombol simpan pill responsif di ponsel.

7. **Modul Kependudukan (`/penduduk`) - Dropdown Aksi Baris Tabel:**
   - Mengisolasi selektor tombol tabel `.table td.aksi .btn-social` dengan filter `:not(.dropdown-menu *)` agar class `.btn.btn-social` bawaan OpenSID pada item dropdown tidak tertimpa oleh `width: auto !important` dan `border-radius: 3px`.
   - Menetapkan `width: 100% !important;`, `box-sizing: border-box !important;`, `height: auto !important;`, dan `outline: none !important;` pada item dropdown di desktop maupun mobile sehingga efek hover latar `#f8fafc` membentang rata dari tepi kiri ke kanan tanpa patahan sudut.
   - Menambahkan selektor `.tabel-daftar` agar mencakup konsisten seluruh tabel data kependudukan.

8. **Modul Arsip Layanan Surat (`/keluar`) - Filter Toolbar & Tombol Aksi Tabel:**
   - Menstandarkan lebar dan tinggi dropdown filter Select2 (*Pilih Tahun*, *Pilih Bulan*, *Pilih Jenis Surat*) pada form toolbar tabel: tinggi seragam 34px, `min-width: 140px` (dan `min-width: 180px` untuk filter jenis surat), serta `padding-right: 28px` untuk mengeliminasi tabrakan teks dengan ikon panah dropdown (`▼`).
   - Menghapus inline style `style="width: 100%;"` pada dropdown jenis surat di view `surat_keluar.php`.
   - Menstandarkan tombol aksi ikon tunggal pada baris tabel desktop PC (`table.table tbody td .btn:not(.btn-social)`): sebelumnya berukuran kerdil 26px, kini ditingkatkan menjadi seragam tinggi 32px, `min-width: 32px`, `line-height: 32px`, dan `border-radius: 4px` sejajar dengan tombol aksi `.btn-social` ("Lampiran") dan tombol hapus.

9. **Modul Pelayanan Surat - Radio Toggle Foto Penduduk (`tampil_foto.php`):**
   - Memperbaiki tata letak desktop tombol *Tampilkan Foto Penduduk di Surat* yang sebelumnya melar 100% selebar layar monitor dan terlempar ke bawah label.
   - Membungkus tombol ke dalam kolom grid responsif standar (`col-xs-12 col-sm-6 col-lg-4`) sejajar dengan input NIK dan dropdown Pamong, serta menstandarkan tampilan toggle pill (tinggi 34px di PC / 36px di mobile, sudut membulat 4px, kontras aktif solid `#0284c7`, dan efek hover bersih).

10. **Modul Pelayanan Surat - Transisi Tombol Footer Cetak Surat (`tombol_cetak.php`):**
    - Menyembunyikan tombol navigasi *ke Permohonan Surat* pada status awal form sehingga hanya menampilkan tombol *Batal* dan *Unduh RTF*.
    - Menghapus kelas utilitas `visible-*` dan menambahkan proteksi CSS `[style*="display: none"] { display: none !important; }` pada `.box-footer` agar tombol tidak muncul mendahului proses unduh.
    - Mengubah tombol *Unduh RTF* menjadi *ke Permohonan Surat* secara mulus begitu proses unduh dimulai, serta merestorasi status tombol saat formulir dibatalkan/direset.

11. **Standardisasi Global Radio Toggle Group di Seluruh Modul (`admin-style.css`):**
    - Memperbaiki tata letak radio button toggle grup (`.btn-group[data-toggle="buttons"]`) di seluruh formulir admin (Modul Pengguna, Area, Garis, Lokasi, Komentar, Media Sosial, Vaksin, C-Desa/Persil, dan Analisis).
    - Mencegah tombol melompat ke baris baru di desktop dengan menetapkan `display: inline-flex !important; float: left !important;` serta membatasi `max-width: 360px` yang proporsional sejajar dengan label formulir.

12. **Modul Kependudukan - Standardisasi Dialog Impor KK PDF & Foto/Scan OCR:**
    - Mengganti input berkas mentah browser `[Choose File]` pada popup Impor KK PDF dan OCR dengan input-group terpadu: kotak teks readonly dan tombol `[ 📁 Browse ]` tinggi 34px yang menyatu rapat (*flush*).
    - Menstandarkan tombol `.modal-footer`: tombol *Batal* merah `.btn-social btn-flat btn-danger btn-sm` (ikon `fa-times`) dan tombol aksi kanan `.btn-social btn-flat btn-info/btn-success btn-sm pull-right`.

13. **Modul Kependudukan - Penataan Tombol Aksi Foto Profil Penduduk (`ambil_foto.php`):**
    - Mengganti pembungkus `.input-group` dan `.input-group-btn` yang sebelumnya merusak susunan tombol foto menjadi layout fleksibel `.box-foto-aksi`.
    - Tombol *Unggah* dan *Kamera* tertata simetris 50%-50% di baris atas, dan tombol *Kembalikan* foto bawaan membentang penuh 100% di baris bawah dengan radius 4px dan ikon selaras tengah.

14. **Modul Kependudukan - Standardisasi Seluruh Dropdown Biodata ke Searchable Select2 (`penduduk_form_isian_bersama.php`):**
    - Menerapkan kelas `select2` dan `width: 100%` pada seluruh 20+ dropdown form biodata penduduk (Pekerjaan, Pendidikan KK/Sedang Ditempuh, Agama, Status Kawin, Golongan Darah, Status Penduduk, Cacat, Sakit Menahun, dll.).
    - Memungkinkan operator desa mencari pilihan secara instan cukup dengan mengetik sebagian huruf tanpa perlu scroll manual.
    - Menyeragamkan tinggi kontrol (34px), border-radius (4px), dan highlight fokus di seluruh formulir kependudukan.

15. **Modul Kependudukan - Microinteraction Cascading Dropdown Wilayah (`Penduduk.php`, `penduduk_form_isian_bersama.php`):**
    - Mengunci dropdown RW dan RT (`disabled`) saat Dusun belum dipilih pada formulir tambah penduduk (baru, datang, lahir).
    - Memperbaiki query backend agar tidak meload seluruh RW dan RT acak lintas dusun jika data dusun masih kosong.
    - Menambahkan interaksi bertingkat: memilih Dusun mengaktifkan RW; memilih RW mengaktifkan RT; membatalkan Dusun otomatis mereset dan mengunci kembali RW dan RT.

#### Perbaikan Bug & Ketahanan Backend (*Bug Fixes & Backend Resilience*)

1. **Kompatibilitas PHP 8.x pada Pengaturan Modul & Setting:**
   - Memperbaiki penanganan query dan data array pada `Modul_model.php`, `Setting_model.php`, dan `Lapak_model.php`.
   - Menghindari PHP notices pada variabel tidak terdefinisi dan penanganan aman nilai kosong (*null safety*).

2. **Validasi QR Code & Pemendek URL Surat (PHP 8.x):**
   - Memperbaiki fatal error `TypeError: count(): Argument #1 ($value) must be of type Countable|array, stdClass given` pada `Url_shortener_model::get_url()` saat memindai QR Code hasil cetak surat (rute `/v/{alias}`). Mengganti `count($result) > 0` dengan `! empty($result)`.
   - Mengamankan parsing array pada `Url_shortener_model::decode_id()` dengan pengecekan `isset($exp[1], $exp[3])` untuk mencegah galat *undefined array key*.
   - Menyediakan variabel `$data['folder_themes']` pada `Verifikasi_surat::decode()` agar view verifikasi surat publik memuat aset tema desa tanpa notice *undefined variable*.

3. **Validasi Tanah Kas Desa (PHP 8.x):**
   - Memperbaiki potensi fatal error `TypeError: count(): Argument #1 ($value) must be of type Countable|array, stdClass given` pada `Tanah_kas_desa_model::validasi_data()` saat memeriksa ketersediaan Letter C / Persil.
   - Menghindari peringatan PHP *Attempt to read property on null* pada `Tanah_kas_desa_model::check_old_letterc_persil()`.

### Rilis v1.2.8 (Perbaikan Kompatibilitas PHP 8+, Penomoran Surat, Pratinjau Dokumen, & Desain Mobile Dashboard)

Rilis perbaikan kompatibilitas runtime PHP 8.x pada modul pelayanan persuratan & dokumen, penambahan fitur pratinjau berkas penduduk, serta optimalisasi responsivitas mobile dashboard:

#### Perbaikan Bug (*Bug Fixes*)

1. **Eliminasi Fatal Error String Offset pada Form Surat Nikah:**
   - Memperbaiki fatal error `Exception: Cannot access offset of type string on string` pada `template-surat/surat_ket_nikah/surat_ket_nikah.php` dan `template-surat/surat_ket_nikah_non_muslim/surat_ket_nikah_non_muslim.php`.
   - Menyelaraskan pemanggilan opsi dropdown `$kode['status_kawin_pria']` yang bertipe array string (`selected($data, ...)` menggantikan pemanggilan usang `$data['nama']`) agar kompatibel penuh dengan PHP 8.0, 8.1, dan 8.2+.

2. **Penanganan Aman Count Null Pengikut Surat Pindah Penduduk:**
   - Memperbaiki potensi fatal error `TypeError: count(): Argument #1 ($value) must be of type Countable|array, null given` saat pemohon pindah mandiri tanpa pengikut di `template-surat/surat_ket_pindah_penduduk/` (`data_rtf_surat_ket_pindah_penduduk.php` & `get_data_lampiran.php`).
   - Normalisasi pencocokan format kode lampiran Disdukcapil (F-1.03, F-1.08, F-1.25, F-1.27) dan pembersihan berkas cadangan `f-1.03 backup.php`.

3. **Pengabaian Arsip Surat Terhapus pada Penomoran Otomatis:**
   - Memperbaiki query penomoran otomatis (`get_surat_terakhir_type()`) dan validasi nomor duplikat (`nomor_surat_duplikat()`) pada `donjo-app/models/Penomoran_surat_model.php`.
   - Menambahkan filter `deleted_at IS NULL` agar arsip surat yang telah dihapus (*soft-delete*) tidak lagi menghalangi penggunaan kembali nomor urut surat yang dihapus tersebut.

4. **Penanganan Aman Array Intersect pada Pembaruan Dokumen Penduduk:**
   - Memperbaiki fatal error `TypeError: array_intersect(): Argument #1 ($array) must be of type array, null given` di `donjo-app/models/Web_dokumen_model.php`.
   - Menginisialisasi input `anggota_kk` sebagai array aman (`is_array(...) ? ... : []`) saat memperbarui atau menambah dokumen penduduk tanpa anggota keluarga tambahan.

#### Fitur & Penyempurnaan Antarmuka (*Features & UI Improvements*)

1. **Fitur Pratinjau Dokumen Penduduk (Preview, Cetak, dan Unduh):**
   - Menambahkan tombol aksi pratinjau (*inline preview*) berikon mata (`fa-eye`) pada tabel kelengkapan dokumen penduduk (`donjo-app/views/sid/kependudukan/penduduk_dokumen.php`, `dokumen_ajax.php`, dan `penduduk_detail.php`).
   - Dokumen dibuka pada tab baru memanfaatkan viewer native browser yang dilengkapi fitur cetak langsung (*print*) dan simpan berkas (*download*).

2. **Optimalisasi Tata Letak Mobile Dashboard Admin (`/hom_sid`):**
   - Menerapkan CSS Flexbox Grid pada kontainer kartu ringkasan kependudukan (`.row-stat-boxes`) untuk mengeliminasi bug *float snagging* Bootstrap 3 yang menyebabkan celah/lubang kosong pada layar ponsel.
   - Menyelaraskan tinggi kartu (*equal height*) dan meratakan tombol *footer* aksi secara vertikal di setiap baris.
   - Memperbaiki komponen badge tren mutasi menjadi format pill ringkas (`.trend-pill`) agar teks tidak terlipat (*wrapping*), serta merapikan posisi tombol pengaturan pada kartu bantuan.

### Rilis v1.2.7 (Optimasi Performa Beranda, Kecepatan Modul Statistik, dan Kemandirian Aset Offline)

Rilis perbaikan efisiensi memori, performa akses publik, dan penguatan keamanan pada Beranda Utama (`/first`) serta Portal Statistik Publik (`/data-statistik`):

#### Performa & Optimalisasi Sumber Daya (*Performance & Resource Efficiency*)

1. **Pemangkasan Beban Model Beranda (Hemat RAM):**
   - Memangkas inisialisasi eager 14 model tidak terpakai pada konstruktor controller `First.php` dan menerapkan *lazy-loading* on-demand (`laporan_penduduk_model`, `first_penduduk_m`, `web_dokumen_model`, `program_bantuan_model`, `analisis_import_model`, `penduduk_model`).
   - Menghapus 7 model usang yang tidak pernah dipanggil di alur website publik (`surat_model`, `keluarga_model`, `keluar_model`, `keuangan_model`, `keuangan_manual_model`, `plan_lokasi_model`, `plan_area_model`, `plan_garis_model`).

2. **Eliminasi Zombie Query Agregasi COVID-19:**
   - Menghapus query agregasi penghitungan status kesehatan seluruh penduduk pada method `First::index()` yang sudah tidak lagi digunakan atau ditampilkan di tema modern.

3. **Proteksi Timeout Permintaan Eksternal:**
   - Menambahkan batas timeout cURL (2 detik koneksi, 3 detik eksekusi) pada fungsi pembantu `cek_bisa_akses_site()` di `donjo-app/helpers/opensid_helper.php`, mencegah potensi server *hang / freeze* saat memverifikasi tautan feed atau server luar.

4. **In-Memory Caching Menu Aktif (Solusi N+1 Query):**
   - Menerapkan static cache pada method `menu_aktif()` di `Web_menu_model.php` untuk memotong query berulang ke tabel menu menjadi satu kali pembacaan per request.

5. **Sinkronisasi Agregasi Data Keluarga:**
   - Menyelaraskan penghitungan jumlah keluarga aktif di `donjo-app/controllers/fweb/Statistik.php` menggunakan query builder `Keluarga::status()->count()` untuk konsistensi angka demografi.

#### Keamanan & Kestabilan Sistem (*Security & Reliability*)

1. **Penguatan Filter SQL Injection pada Laporan Penduduk:**
   - Menambahkan pengamanan escape database `$this->db->escape()` pada filter sesi dusun, RW, dan RT di `donjo-app/models/Laporan_penduduk_model.php`.

2. **Pembersihan Rute Web Ganda:**
   - Menghapus definisi rute ganda untuk endpoint statistik di `donjo-app/config/routes/web.php`.

3. **Sanitasi Parameter Pencarian pada View:**
   - Mengganti akses langsung variabel superglobal `$_GET['cari']` di `desa/themes/tema/template.php` menggunakan `$cari` yang telah divalidasi oleh controller.

#### Kemandirian Aset & Dukungan Offline (*Offline-First Assets*)

1. **Lokalisasi Pustaka Animasi AOS (Bebas Ketergantungan CDN):**
   - Menyimpan aset pustaka `aos.js` dan `aos.css` secara lokal di dalam tema desa (`desa/themes/tema/assets/`), memutus seluruh ketergantungan CDN eksternal `unpkg.com` di `template.php`, `meta.php`, serta seluruh layout template publik.

2. **Registrasi Service Worker PWA (Progressive Web App):**
   - Mengaktifkan registrasi Service Worker (`pwabuilder-sw.js`) pada `app.js` tema desa untuk mengaktifkan fungsionalitas PWA di peramban perangkat seluler warga (dukungan cache offline dan prompt *Add to Home Screen*).

#### Peningkatan Fitur & Pengalaman Pengguna (*UI/UX Enhancements*)

1. **Highlight Demografi & Dinamika Warga:**
   - Menyediakan kartu akses cepat visual untuk navigasi *Piramida & Rentang Umur* serta tren *Laju Perkembangan Penduduk* pada portal statistik.

2. **Indikator Kesegaran Data & Insight Otomatis:**
   - Menampilkan penanda tanggal pembaruan otomatis hari ini serta ringkasan naratif kelompok data mayoritas di atas tabel statistik dengan sanitasi format persentase ganda (%%).

3. **Fitur Salin Data Tabel Sekali Klik:**
   - Menambahkan tombol salin ke clipboard untuk memudahkan staf desa menyalin data tabel statistik ke dokumen laporan kantor secara instan.

4. **Optimasi Semantik Navigasi Mobile & Skor SEO 100/100:**
   - Mengubah tautan dummy pemicu buka-tutup submenu mobile (`javascript:void(0)`) pada `header.php` menjadi elemen tombol semantik `<button type="button">`, meloloskan audit *Crawlable Links* Google Lighthouse hingga mencapai skor sempurna.

5. **Optimasi Modul WebGIS Peta Digital (`/peta`):**
   - Mengeliminasi query zombie COVID-19 pada controller `fweb/Peta.php` dan memastikan `program_bantuan_model` dimuat secara eksplisit.
   - Melokalkan pustaka CSS & JS Leaflet, MarkerCluster, serta plugin Fullscreen ke direktori aset lokal, memutus ketergantungan CDN eksternal.
   - Memperbaiki rasio kontras warna teks badge peta sesuai standar WCAG AA untuk menyempurnakan skor Aksesibilitas.

6. **Peningkatan Kontras Aksesibilitas Tema (WCAG AA Contrast >= 4.5:1):**
   - Menerapkan aturan kontras global pada `app.css` untuk elemen teks brand (`.text-brand-600` dan `.text-brand-500`) saat mode gelap aktif agar rasio kontras warna selalu memenuhi standar WCAG AA (>= 4.5:1).
   - Menambahkan varian eksplisit `dark:text-brand-400` pada badge dan label di seluruh layout tema (`analisis`, `arsip`, `dpt`, `gallery`, `sdgs`).

7. **Penyederhanaan Layout Beranda Mobile:**
   - Menyembunyikan seksi ringkasan profil statistik (*Data Desa Secara Real-Time*) pada tampilan layar ponsel (`hidden md:block`) untuk mempercepat waktu gulir dan meringkas fokus konten berita utama bagi pengguna mobile.

---

### Rilis v1.2.6 (Audit Keamanan, Performa Offline, dan Penyempurnaan UI/UX Siteman & Layanan Mandiri)

Rilis perbaikan dan peningkatan kualitas kode (*Ponytail audit*) pada portal autentikasi Admin (`/siteman`) dan Layanan Mandiri Warga (`/layanan-mandiri/masuk`):

#### Keamanan & Kestabilan Sistem (*Security & Reliability*)

1. **Dukungan Proteksi CSRF Lengkap pada Form Layanan Mandiri:**
   - Menambahkan token CSRF tersembunyi (`csrf_token_name`) pada form pendaftaran dan form login warga di `donjo-app/views/fmandiri/masuk.php` untuk mencegah error penolakan HTTP 403 Forbidden saat proteksi CSRF diaktifkan.

2. **Penguatan Verifikasi Kios/Anjungan Layanan Mandiri:**
   - Memperbaiki validasi token pada `donjo-app/controllers/fmandiri/Masuk.php` dengan pengecekan `!empty()` dan fungsi `hash_equals()` tahan *timing-attack* untuk mencegah potensi bypass autentikasi perangkat anjungan saat token belum dikonfigurasi.

3. **Eliminasi Penggunaan `eval()` & Kepatuhan CSP:**
   - Mengganti kalkulasi countdown waktu tunggu sesi (`mandiri_timeout` & `time_block`) di `donjo-app/views/fmandiri/masuk.php` dan `donjo-app/views/siteman.php` dengan perhitungan aritmatika integer langsung tanpa `eval()`.

4. **Perbaikan Fallback Lockout & Sanitasi Input:**
   - Memperbaiki penanganan waktu blokir login (`lockout_time`) di `donjo-app/controllers/Siteman.php` dan `donjo-app/models/User_model.php`.
   - Menghapus pemanggilan fungsi ganda `bilangan()` pada `donjo-app/models/Mandiri_model.php`.

#### Performa & Dukungan Offline (*Offline & Lean Performance*)

1. **Dukungan Penuh Penggunaan Offline / Intranet Balai Desa:**
   - Menyediakan aset lokal mandiri `assets/js/tailwindcss.min.js` menggantikan dependensi CDN eksternal pada halaman login Siteman dan Layanan Mandiri.

2. **Pembersihan Beban Aset Script (Hemat ~450KB):**
   - Mengeliminasi duplikasi pemuatan `jquery.min.js` pada tag `<head>` Layanan Mandiri.
   - Menghapus library yang tidak dipakai pada login mandiri (`moment-timezone`, `adminlte.min.js`, `slimscroll`, `fastclick`) dan hanya memuat aset datetimepicker secara kondisional saat form pendaftaran aktif.

#### Penyempurnaan Pengalaman Pengguna (*UI/UX Polish*)

1. **Pencegahan Double-Submit (*Rage Click*):**
   - Mencegah pengiriman request formulir ganda pada tombol Masuk di kedua portal login dengan auto-disable dan indikator loading visual (*"Memproses..."*).

2. **Auto-Focus & Peringatan Caps Lock Dinamis:**
   - Menambahkan autofocus kursor otomatis pada kolom input pertama (Username di Siteman, NIK di Layanan Mandiri).
   - Menambahkan indikator visual interaktif saat tombol *Caps Lock* keyboard sedang menyala di form password Siteman.

3. **Kemudahan Input & Petunjuk Ramah Warga:**
   - Menambahkan pembatasan digit `maxlength="16"`, `inputmode="numeric"`, filter non-angka otomatis, dan perenggangan spasi karakter NIK.
   - Menambahkan teks edukatif bantuan pembuatan/reset PIN di kantor desa serta memperpanjang durasi alert notifikasi menjadi 9 detik dengan fitur tap/klik untuk menutup.

---

### Rilis v1.2.5 (Perbaikan Bug Tampilan Waktu Peristiwa Status Mati & Pindah pada Biodata Penduduk)

Rilis perbaikan pada modul Kependudukan khususnya tampilan detail/biodata penduduk:

#### Perbaikan BUG

1. **Perbaikan Tampilan Waktu Peristiwa Status Mati & Pindah pada Biodata Penduduk:**
   - Memperbaiki query log penduduk pada `donjo-app/models/Penduduk_model.php` agar mencocokkan riwayat peristiwa sesuai `status_dasar` penduduk (`kode_peristiwa = u.status_dasar`), sehingga tanggal peristiwa kepindahan/kematian dan jam kematian (`log_jam_mati`) terambil dengan akurat.
   - Memperbaiki tampilan biodata penduduk pada `donjo-app/views/sid/kependudukan/penduduk_detail.php`:
     * Mengeliminasi bug placeholder mentah `(waktu peristiwa {PINDAH}: {})` dan `(waktu peristiwa {MATI}: {})` pada kolom Nomor Kartu Keluarga.
     * Menampilkan waktu peristiwa secara informatif di samping label Status Dasar (contoh: `(Waktu Peristiwa: 12 Oktober 2024 pukul 14:30)`).
     * Memastikan keterangan riwayat nomor KK hanya tampil apabila tercatat dan berbeda dengan nomor KK saat ini.

2. **Penanganan Warning PHP 8+ pada Error CSRF (`HTTP_REFERER`):**
   - Menambahkan fallback null coalescing (`$_SERVER['HTTP_REFERER'] ?? site_url()`) pada `donjo-app/core/MY_Security.php` untuk mengeliminasi warning `Severity: Warning --> Undefined array key "HTTP_REFERER"` saat verifikasi CSRF gagal pada request tanpa header referer.

---

### Rilis v1.2.4 (Perbaikan Bug Form Cetak & Arsip Lampiran Surat Kelahiran F-2.01)

Rilis perbaikan pada modul Layanan Surat khususnya form Surat Keterangan Kelahiran dan pembuatan lampiran F-2.01:

#### Perbaikan BUG

1. **Retensi Pilihan Data Bayi/Anak pada Form Surat Keterangan Kelahiran:**
   - Memperbaiki dropdown pemilihan bayi (`id_bayi`) pada `template-surat/surat_ket_kelahiran/surat_ket_kelahiran.php` agar menandai opsi terpilih (`selected`) secara benar dengan ID anak.
   - Memperbaiki pengkondisian pembersihan session di `Surat::form()` (`donjo-app/controllers/Surat.php`) agar hanya menghapus sesi pihak surat saat pertama kali membuka form (`if (empty($_POST))`), sehingga saat memilih pelapor atau saksi yang memicu *auto-refresh*, data anak tidak hilang.

2. **Perbaikan Fatal Error PHP 8.2+ pada Helper `hari()` & Pengarsipan Lampiran PDF F-2.01:**
   - Menangani kompatibilitas fungsi `hari($tgl)` di `donjo-app/helpers/donjolib_helper.php` agar mampu menerima string tanggal maupun integer timestamp tanpa memicu `TypeError: date(): Argument #2 ($timestamp) must be of type ?int, string given`.
   - Mengeliminasi kegagalan pembuatan PDF lampiran F-2.01 oleh `Html2Pdf` sehingga berkas fisik lampiran berhasil dibuat di `desa/arsip/` dan terdata dengan benar pada Arsip Surat Keluar.

---

### Rilis v1.2.3 (Pembersihan Obfuscation Modul Anjungan & Eliminasi False Positive Antivirus Cloud)

Rilis pembersihan kode terselubung (*obfuscated code*) pada modul Anjungan Layanan Mandiri untuk mengeliminasi peringatan ancaman Fatal/Malicious pada Tencent Cloud CWPP / Antivirus Server:

#### Keamanan & Kualitas Kode (*Clean Code*)

1. **Deobfuscasi Modul Anjungan Mandiri & Eliminasi False Positive Antivirus:**
   - Membongkar dan membersihkan pembungkus obfuscation (`eval()`, `base64_decode()`, `gzuncompress()`, dynamic lambda, dan ribuan baris padding spasi kosong) bawaan upstream OpenSID pada modul Anjungan:
     * `donjo-app/controllers/Anjungan.php`
     * `donjo-app/controllers/Anjungan_menu.php`
     * `donjo-app/controllers/Anjungan_pengaturan.php`
     * `donjo-app/helpers/cek_helper.php`
   - Menghilangkan tanda tangan (*signature*) webshell/dropper yang memicu alarm keamanan level "Fatal Malicious" pada Tencent Cloud Host Security (CWPP Alert ID: 2700000014482) dan scanner keamanan server lainnya.
   - Mengembalikan kode menjadi PHP polos standar berlisensi GPL V3 yang transparan, mudah diaudit, dan dieksekusi secara native oleh PHP engine tanpa overhead dekompresi memori runtime.

2. **Penutupan Celah Otorisasi Mutasi (CWE-862 - Referensi Issue #12080):**
   - Memasang guard otorisasi per-aksi (`$this->redirect_hak_akses('u')` dan `can('u')`) pada seluruh endpoint mutasi sensitif yang sebelumnya tidak dilindungi:
     * Controller `Status_desa`: method `simpan()`, `perbarui_idm()`, `perbarui_bps()`, dan `perbarui_sdgs()`.
     * Controller `Database`: method `inkremental_job()`, `inkremental_download()`, dan `batal_backup()`.
   - Mencegah staf/operator dengan hak akses terbatas mengeksekusi pengubahan pengaturan status desa (IDM/BPS) maupun manipulasi proses backup database melalui pemanggilan URL langsung.

3. **Proteksi Penguncian Pengguna / User Lock dari Serangan CSRF via GET (Referensi Issue #12078):**
   - Menambahkan validasi host `Referer` (`cek_referer()`) pada method `user_lock()` dan `user_unlock()` di controller `Man_user` untuk memblokir pemicuan aksi mutasi via link atau redirect dari situs web eksternal (*top-level navigation CSRF*).
   - Menambahkan pengamanan backend agar akun berstatus Super Admin (`super_admin()`) kebal dan tidak dapat dinonaktifkan via pemanggilan langsung method `user_lock`.
   - Mengubah pemicu tombol aktifkan/nonaktifkan pada antarmuka manajemen pengguna (`manajemen_user_table.php`) menjadi modal dialog konfirmasi eksplisit (`#confirm-status`) guna mencegah eksekusi aksi secara tidak disengaja oleh administrator.

4. **Proteksi Perubahan Status Permohonan Surat dari CSRF via GET & Bypass Alur (Referensi Issue #12077):**
   - Menambahkan guard otorisasi per-aksi (`$this->redirect_hak_akses('u')`) dan validasi host `Referer` (`cek_referer()`) pada method `proses()` dan `kirim_pesan()` di controller `Permohonan_surat_admin`.
   - Mengunci perubahan status *Belum Lengkap* (0) dan *Dibatalkan* (5) agar tidak dapat dipicu langsung via URL GET, melainkan wajib melalui alur form dialog konfirmasi pesan dengan alasan penolakan/kekurangan.
   - Mengubah tombol aksi status pada tabel DataTables permohonan surat (`index.blade.php`) menggunakan modal konfirmasi interaktif (`#confirm-status`) guna mencegah eksekusi mutasi status yang tidak disengaja.

5. **Perbaikan Fatal Error PHP 8 pada Helper `case_replace()`:**
   - Memperbaiki galat `TypeError: strlen(): Argument #1 ($string) must be of type string, array given` pada baris 543 di `donjo-app/helpers/general_helper.php` dengan mengganti argumen array `$matches` menjadi string `$match` serta melengkapi pengecekan batas string (*bounds check*) yang aman untuk PHP 8.x.

6. **Penguatan Keamanan & Integritas Data Impor KK / OCR (Hasil Audit Kode):**
   - **Validasi Ekstensi Berkas Scan KK**: Memfilter ketat unggahan berkas pada `Keluarga::proses_import_scan_kk()` agar hanya menerima ekstensi `.jpg`, `.jpeg`, `.png`, dan `.pdf`.
   - **Transaksi Database Impor KK**: Membungkus penyimpanan keluarga dan anggota pada `Keluarga::simpan_import_pdf()` dengan `$this->db->trans_start()` dan `$this->db->trans_complete()` untuk mencegah data keluarga setengah tersimpan apabila terjadi galat di tengah proses.
   - **Pembersihan Berkas Sementara & Pencegahan *Race Condition* OCR**: Menggunakan nama berkas acak unik (`ocr_prep_<hash>.py`) pada skrip preprocessing OpenCV dan menghapus otomatis seluruh berkas gambar sementara di `/tmp` dalam blok `finally` pada `KkScanOcrParser::parseImage()`.
   - **Mitigasi ReDoS Parser PDF**: Menyederhanakan pola regex ekstraksi teks `TJ` pada `KkPdfParser::extractRawText()` guna mencegah *catastrophic backtracking*.
   - **Verifikasi Sertifikat SSL Updater**: Menghapus penonaktifan `CURLOPT_SSL_VERIFYPEER` dan `CURLOPT_SSL_VERIFYHOST` pada `GitHubUpdater`.
   - **Pembersihan Tracking Repositori**: Menambahkan `install_ocr.php`, `next-steps.html`, dan `UpdateBackup.txt` ke `.gitignore` serta melepaskan pelacakan git tanpa menghapus berkas fisik lokal.

---

### Rilis v1.2.2 (Pemetaan Pekerjaan Dukcapil Impor KK & Perbaikan Stabilitas Periksa Database)

Rilis perbaikan dan peningkatan pada modul impor data kependudukan dan penanganan galat sistem:

#### Peningkatan & Perbaikan BUG

1. **Pemetaan Otomatis Pekerjaan Dukcapil KK ke Kategori "LAINNYA":**
   - Menambahkan pemetaan jenis pekerjaan Dukcapil `"ANGGOTA LEMBAGA TINGGI LAINNYA"` (dan variasinya) ke kategori `"LAINNYA"` (ID 89) pada modul pembaca PDF (`KkPdfParser`), OCR scan (`KkScanOcrParser`), serta tampilan pratinjau dan fungsi penyimpanan KK pada controller `Keluarga`.
   - Mengeliminasi peringatan perbedaan (*diff*) palsu pada halaman pratinjau dan mencegah status pekerjaan warga keliru tersimpan sebagai *"BELUM/TIDAK BEKERJA"*.

2. **Pengarsipan Dokumen KK yang Lebih Tangguh (*Fail-safe*):**
   - Menambahkan mekanisme penentuan ID cadangan (`max(id) + 1`) pada proses pengarsipan file KK elektronik ke tabel `dokumen` untuk mengantisipasi database tanpa atribut auto-increment.

3. **Perbaikan Fatal Error HTTP 500 pada Halaman Periksa/Login di PHP 8.2:**
   - Mendeklarasikan properti dan menginisialisasi `$this->setting = new \stdClass()` pada controller `Periksa`.
   - Menghilangkan galat fatal PHP 8.2 `Attempt to assign property "sebutan_desa" on null` saat sistem mendiagnosa periksa data.

4. **Pencegahan Bentrok Sesi Login Ganda pada Halaman Periksa:**
   - Mengizinkan administrator yang sudah terautentikasi untuk langsung mengakses halaman `/periksa` tanpa dipaksa login ulang yang memicu proteksi *single-session* ("Akun sedang aktif di perangkat lain").
   - Memperbaiki pengecekan sesi aktif pada `User_model::siteman()` agar mengenali sesi peramban yang sama (`$isCurrentSession`) sehingga re-autentikasi tidak memicu false positive.

5. **Mitigasi Fatal Error PHP 8.2 pada RSS Feed (`/feed`):**
   - Memperbaiki pemotongan cuplikan isi artikel pada `donjo-app/views/feed.php` dengan validasi panjang teks sebelum memanggil `strpos()` dengan offset 260.
   - Mengeliminasi fatal error `ValueError: strpos(): Argument #3 ($offset) must be contained in argument #1 ($haystack)` saat RSS feed diakses ketika ada artikel pendek (< 260 karakter).

6. **Kepatuhan Favicon Google Search & Pembaruan Akses Favicon di `robots.txt`:**
   - Menambahkan deklarasi `<link rel="icon">` dengan format SVG dan ukuran kelipatan 48px (96x96, 192x192, serta sizes="any") pada meta tema desa (`desa/themes/tema/commons/meta.php`) sesuai pedoman resmi Google Search Favicon Guidelines.
   - Membuka izin perayapan pada `robots.txt` (`Allow: /desa/logo/`) agar `Googlebot-Favicon` dapat mengakses dan mengindeks aset favicon/logo desa beresolusi tinggi di direktori logo desa.

---

### Rilis v1.2.1 (Patch Keamanan IDOR, Stabilitas Login PHP 8.2 & Lean Code Cleanup)

Rilis perbaikan (*security & stability patch*) berdasarkan hasil audit mendalam Ponytail: perbaikan celah keamanan akses arsip surat (IDOR), mitigasi fatal error TypeError pada fungsi hash PIN di PHP 8.2, penanganan null-safety saat NIK tidak terdaftar, pencegahan unhandled exception pada printer anjungan, proteksi DoS pada script instalasi OCR, serta pembersihan ribuan baris kode sampah (*dead code*).

#### Perbaikan Keamanan & BUG

1. **Penutupan Celah Keamanan IDOR pada Unduh Arsip Surat Warga:**
   - Menambahkan verifikasi kepemilikan dokumen pada method `Surat::cetak($id)` di `donjo-app/controllers/fmandiri/Surat.php`.
   - Memastikan hanya warga yang berhak (`(int) $surat->id_pend === (int) $this->is_login->id_pend`) yang dapat mengunduh berkas surat arsip, mencegah manipulasi ID dokumen untuk mengintip surat rahasia warga lain.

2. **Perbaikan Fatal Error TypeError pada `hash_pin()` di PHP 8.2:**
   - Memperbaiki fungsi `hash_pin()` pada `donjo-app/helpers/donjolib_helper.php` agar aman terhadap nilai string kosong (`""`) dan melakukan typecasting integer eksplisit `(int) strrev((string) $pin) * 77`.
   - Mengeliminasi fatal error `TypeError: Unsupported operand types: string * int` ketika form login disubmit tanpa PIN.

3. **Penanganan Null-Safety pada Login Mandiri (`siteman` & `siteman_ektp`):**
   - Menambahkan pengecekan `if (! $data)` sebelum mengakses properti `$data->id_pend` dan `$data->aktif` pada `donjo-app/models/Mandiri_model.php`.
   - Menghilangkan error PHP 8.x `Attempt to read property on null` saat pengguna salah memasukkan NIK atau RFID card yang belum terdaftar di database.

4. **Penanganan Error Printer Anjungan (*Kiosk Printer Finally Block*):**
   - Inisialisasi `$printer = null` dan penambahan pengecekan `if ($printer)` sebelum memanggil `$printer->close()` pada method `Surat::cetak_no_antrian()` di `donjo-app/controllers/fmandiri/Surat.php`.
   - Mencegah fatal crash saat printer thermal anjungan sedang mati / offline.

5. **Peningkatan Keamanan & Deteksi Pintar pada `install_ocr.php`:**
   - Menambahkan deteksi otomatis status engine RapidOCR & ONNX Runtime (multi-platform Windows/Linux): tombol unduh & pasang otomatis disembunyikan jika engine sudah aktif terpasang.
   - Menambahkan dialog **Popup Modal Otomatis Wajib** saat halaman dibuka jika engine terdeteksi sudah aktif, yang mewajibkan penekanan tombol **Hapus File `install_ocr.php`** (`unlink`) tanpa opsi lewati demi keamanan mutlak server desa.
   - Membatasi eksekusi instalasi pip hanya melalui metode HTTP `POST` dengan tombol konfirmasi eksplisit untuk mencegah bot/crawler memicu loop instalasi yang menghabiskan CPU/RAM server.

6. **Optimasi Performa Query Skema & Kehadiran (Tanpa Mengubah Struktur Database):**
   - Men-cache pengecekan skema kolom tabel `anjungan`, tabel `pesan`/`pesan_detail`, dan kolom `log_surat` per sesi di `donjo-app/core/MY_Controller.php`.
   - Membatasi eksekusi `cek_kehadiran()` secara berkala (tiap 10 menit), mengeliminasi query `SHOW TABLES` dan `SHOW COLUMNS` berulang pada setiap pemuatan halaman tanpa mengubah tabel database sama sekali.

#### Pembersihan Kode Mati (*Lean Code Cleanup*)

1. Menghapus berkas duplikat `assets/filemanager/UploadHandlerAsli.php` (-1.596 baris kode).
2. Menghapus fungsi helper tidak terpakai `UploadGambarWidget()` pada `donjo-app/helpers/pict_helper.php`.
3. Membersihkan seluruh 17 berkas cadangan `.bak` pada direktori `donjo-app/controllers/fmandiri/` dan `donjo-app/views/fmandiri/`.

---

### Rilis v1.2.0 (Modernisasi UI Layanan Mandiri, Redesain Survei Kepuasan & Integrasi Cetak Dokumen In-App)

Rilis ini memuat modernisasi antarmuka pengguna (UI/UX) pada modul Layanan Mandiri, pembaruan popup penilaian survei kepuasan warga saat keluar akun, serta integrasi pratinjau dan pencetakan dokumen kependudukan (Biodata dan Salinan Kartu Keluarga) langsung di dalam bingkai aplikasi tanpa membuka tab baru.

#### Penambahan Fitur & Peningkatan

1. **Integrasi Penuh Cetak Dokumen di Dalam Aplikasi Layanan Mandiri (In-App Document Viewer):**
   - Halaman **Cetak Biodata Penduduk** (`/layanan-mandiri/cetak-biodata`) dan **Cetak Salinan Kartu Keluarga** (`/layanan-mandiri/cetak-kk`) kini dimuat langsung di dalam bingkai antarmuka Layanan Mandiri menggunakan layout terpadu (`Mandiri_Controller::render()`).
   - Penghapusan atribut `target="_blank"` pada tombol cetak di sidebar menu, halaman profil, dan dashboard beranda sehingga pengguna tidak lagi diarahkan membuka tab baru terpisah di peramban.
   - Penambahan **Action Toolbar** di bagian atas lembar pratinjau dokumen dengan navigasi breadcrumb, tombol **"Kembali"**, dan tombol **"Cetak Dokumen"** (`window.print()`).
   - Penataan lembar dokumen resmi standar A4 yang proporsional, bersih, dan profesional.
   - Penerapan aturan cetak presisi scoped `@media print`: saat mencetak lembar atau menyimpan ke PDF (`Ctrl + P`), seluruh elemen navigasi antarmuka (sidebar, header akun, action toolbar, mobile bottom dock) disembunyikan secara otomatis, menghasilkan cetakan formulir resmi yang bersih.
   - Dukungan fallback parameter `?raw=1` untuk kebutuhan kompatibilitas pratinjau cetak polos bawaan.

2. **Redesain Popup Survei Kepuasan Layanan Mandiri (`#pendapat`):**
   - Perombakan total dialog modal survei kepuasan warga saat hendak keluar dari akun Layanan Mandiri dengan konsep *modern card dialog* dan sentuhan *ambient color glow stripe*.
   - Tipografi yang lebih ramah dengan icon badge bintang emas dan petunjuk yang informatif.
   - Peningkatan visual emotikon pilihan kepuasan (Sangat Puas, Puas, Cukup, Buruk) menggunakan ilustrasi ekspresif yang proporsional.
   - Sinkronisasi aset ikon survei di modul admin Pendapat (`assets/images/layanan_mandiri/`).
   - **Optimasi Tombol Aksi Mobile**: Penataan ulang tombol "Tetap di Sini" dan "Lewati & Keluar" pada perangkat ponsel/mobile menjadi berdampingan secara horizontal (*side-by-side* / kiri-kanan) melalui `grid grid-cols-2`, menghilangkan susunan bertumpuk vertikal yang kurang ergonomis.

#### Perubahan Teknis

1. Pembaruan controller `donjo-app/controllers/fmandiri/Beranda.php` pada fungsi `cetak_biodata()` dan `cetak_kk()` untuk merender view kependudukan ke dalam layout utama Layanan Mandiri (`fmandiri/template`).
2. Pembuatan template view in-app baru `donjo-app/views/fmandiri/cetak_biodata.php` dan perombakan `donjo-app/views/fmandiri/cetak_kk.php`.
3. Penyesuaian layout container `donjo-app/views/fmandiri/template.php` untuk menyembunyikan welcome banner & kartu metrik pada rute pencetakan dokumen serta penerapan CSS print global.
4. Pembaruan modal `donjo-app/views/fmandiri/pendapat.php` dan aset gambar terkait pada `assets/images/layanan_mandiri/`.
5. Pengujian kompatibilitas penuh: Seluruh fungsi terverifikasi berjalan lancar dan bebas error pada **PHP 7.4** maupun **PHP 8.2**.

---

### Rilis v1.1.0 (Dukungan PHP 8.2 & Penguatan Kompatibilitas Sistem)

Rilis ini memuat dukungan penuh lingkungan PHP 8.2 (Dual-Support PHP 7.4 & PHP 8.2) serta perbaikan kompatibilitas menyeluruh pada tema publik dan 20 kelompok modul Panel Admin.

#### Penambahan Fitur & Peningkatan

1. **Dukungan Penuh Dual-PHP (PHP 7.4 & PHP 8.2):**
   - Pembaruan arsitektur kode aplikasi agar sepenuhnya kompatibel dijalankan pada PHP 8.2 maupun PHP 7.4 secara fleksibel tanpa memerlukan konfigurasi ulang kode saat server di-upgrade.

#### Perbaikan BUG & Kompatibilitas PHP 8.2

1. **Perbaikan Halaman Blank Status Desa (`/status_desa` - IDM & SDGs):**
   - Perbaikan fatal error `Undefined constant "INDIKATOR"` pada `resources/views/admin/status_desa/idm.blade.php`.
   - Perbaikan fatal error `Cannot use object of type stdClass as array` pada `donjo-app/helpers/general_helper.php` dan `header.blade.php`.
   - Perbaikan fatal error `Class "Client" not found` pada helper `opensid_helper.php` dan controller `Status_desa.php` menggunakan namespace global `\GuzzleHttp\Client`.
   - Penanganan null-safe pada properti `$idm->error_msg`, `$sdgs->error_msg`, dan penambahan fallback variabel `$header` pada `sdgs.blade.php`.
2. **Perbaikan Kompatibilitas Tema Website Publik:**
   - Perbaikan TypeError `count(): Argument #1 ($value) must be of type Countable|array, null given` pada 12 berkas tema website desa (`template.php`, `slider.php`, arsip, artikel, widget) dengan beralih ke pengecekan `!empty()`.
3. **Perbaikan Modul Statistik Kependudukan & Laporan Rentan:**
   - Perbaikan fatal error `Undefined constant "id"` pada tautan data rincian `donjo-app/views/statistik/penduduk.php` (`$data[id]` diganti menjadi `$data['id']`).
   - Perbaikan fatal error `Unsupported operand types: string + int` pada `donjo-app/views/laporan/kelompok.php`, `kelompok_excel.php`, dan `kelompok_print.php` akibat penimpaan variabel akumulator `$cacat` oleh loop `foreach ($jenis_cacat as $key => $cacat)`.
4. **Perbaikan Modul Dokumen Sekretariat & Pengaturan Grup:**
   - Perbaikan fatal error `Undefined constant "id"` pada berkas `donjo-app/views/dokumen/table.php`, `donjo-app/views/dokumen/table_dokumen.php`, dan `donjo-app/views/grup/table.php`.
5. **Perbaikan Seluruh Submenu Modul Analisis (8 Submenu):**
   - Perbaikan TypeError `count(): Argument #1 must be Countable, null given` saat `$list_error` bernilai null pada modal impor analisis `donjo-app/views/analisis_master/modal_hasil_import.php` yang sebelumnya menyebabkan seluruh submenu analisis gagal dimuat.
6. **Perbaikan Pembagian Nol (DivisionByZeroError) pada Modul Lapak, Pengaduan, & Pendapat:**
   - Penambahan proteksi `!empty($total)` pada perhitungan persentase progres bar di `donjo-app/views/lapak_admin/navigasi.php`, `donjo-app/views/pengaduan_admin/navigasi.php`, dan `donjo-app/views/pendapat/index.php` saat data masih bernilai nol (0).
7. **Perbaikan Admin Web / Artikel (`/web`):**
   - Perbaikan fatal error `Non-static method App\Models\UserGrup::getGrupSistem() cannot be called statically` dengan menambahkan deklarasi `public static function getGrupSistem()` pada model `App\Models\UserGrup`.
8. **Perbaikan Halaman Statistik Pengunjung (`/pengunjung`):**
   - Penyesuaian typehint `function getBulan($bln)` pada `donjolib_helper.php` agar kompatibel menerima nilai string numerik maupun integer tanpa memicu TypeError.
9. **Perbaikan Deadlock Server & Kueri MySQL 8.4 pada Modul Pendapat:**
   - Penanganan loopback deadlock pada helper `to_base64()` di `donjo-app/helpers/pict_helper.php`: konversi otomatis URL localhost ke path filesystem lokal `FCPATH` untuk mencegah server terkunci saat membaca aset internal.
   - Perbaikan kueri filter tanggal MySQL 8.4 pada `donjo-app/models/Pendapat_model.php` dari sintaks tidak valid `tanggal != 'NOT NULL'` menjadi kueri datetime standar `DATE(tanggal) >= '1970-01-01'`.
10. **Perbaikan Null-Safety pada Admin Controller:**
    - Penanganan akses properti aman pada `$this->session->isAdmin->pamong` dan query pengguna pada `MY_Controller.php` dan `User_model.php` untuk mencegah fatal error `Attempt to read property on null`.

#### Perubahan Teknis

1. Refaktor helper `to_base64()` pada `pict_helper.php` dengan deteksi URL internal ke direktori `FCPATH` untuk mencegah request HTTP loopback yang mengunci server.
2. Penambahan deklarasi `static` pada method `App\Models\UserGrup::getGrupSistem()` agar sesuai standar OOP PHP 8.x.
3. Penyesuaian strict types pada helper penanggalan `getBulan()` di `donjolib_helper.php` untuk menerima parameter integer maupun string numerik.
4. Standardisasi kueri datetime pada `Pendapat_model.php` untuk kompatibilitas penuh dengan MySQL 8.x LTS.
5. Verifikasi menyeluruh: Seluruh 82 submenu admin pada 20 modul terverifikasi lulus uji (HTTP 200 OK) serta 100% kompatibel ganda (*dual-support*) pada PHP 8.2 maupun PHP 7.4.

---

### Rilis v1.0.0 (Dukungan PHP 7.4 & AI RapidOCR)

Rilis awal ini memuat fitur kecerdasan buatan (AI RapidOCR) Kartu Keluarga, reaktivasi & pembenahan surat RTF, pembaruan otomatis dari repositori GitHub, serta modernisasi UI Layanan Mandiri dan Panel Admin.

#### Penambahan Fitur

1. Penambahan pemetaan otomatis pekerjaan Dukcapil "APARATUR SIPIL NEGARA (ASN)" ke PEGAWAI NEGERI SIPIL (PNS) pada impor KK PDF.
2. Penambahan pembersihan otomatis data isian jalan/alamat pada impor KK PDF jika sama atau hampir sama dengan nama dusun agar tidak mengulang nama dusun.
3. Reaktivasi penambahan format surat RTF pada Pengaturan Surat (tombol Tambah Surat RTF, form pembuatan surat RTF, inisialisasi otomatis folder dan berkas template).
4. Peningkatan fitur Impor Kartu Keluarga dari scan / foto / PDF menggunakan AI RapidOCR (PP-OCRv4 Latin) dengan auto-deskew, pemrosesan kontras cerdas (OpenCV CLAHE), dan deteksi otomatis berkas PDF scan.
5. Penambahan URL SEO-friendly untuk statistik kependudukan (`/data-statistik/{slug}`), pemetaan slug otomatis dari enum statistik, dan penyesuaian rute `/daftar-pemilih-tetap`, `/dpt`, serta `/perkembangan-penduduk`.
6. Penambahan fitur Filter Wilayah bertingkat (Dusun, RW, RT) dengan pembaruan dinamis (AJAX) pada halaman data statistik publik.
7. Penambahan format cetak laporan statistik resmi berstandar A4 dengan Kop Surat Pemerintahan Desa, cakupan filter wilayah, dan lembar pengesahan tanda tangan Kepala Desa.
8. Penambahan halaman portal indeks statistik desa (`/data-statistik`) dengan ringkasan data kependudukan (Quick Stats), kartu indikator statistik yang terintegrasi hak akses menu aktif OpenSID, serta fitur pencarian dan filter kategori indikator secara realtime.
9. Penambahan dashboard terpadu Beranda Layanan Mandiri (`/layanan-mandiri/beranda`) yang memuat ringkasan permohonan surat terkini beserta status & no antrean, kotak pesan masuk dari desa, data profil kependudukan warga, status verifikasi keamanan ganda (Telegram & Email), informasi kontak darurat, serta jadwal jam layanan operasional kantor desa.
10. Redesain modern UI/UX Layanan Mandiri berbasis sistem antarmuka responsif (mobile & desktop), kartu aksi cepat (Quick Actions), penataan formulir permohonan surat, pratinjau dokumen, profil kependudukan, dan fitur ganti PIN yang lebih interaktif.
11. Penambahan sistem notifikasi otomatis ke kotak pesan Layanan Mandiri warga ketika status permohonan surat diperbarui oleh petugas desa (sedang diperiksa, menunggu tandatangan, siap diambil, selesai, atau perlu dilengkapi).
12. Optimasi antarmuka navbar admin pada tampilan mobile menjadi 1 bar terpadu (50px) dengan logo/judul OpenSID di tengah, menu hamburger di sebelah kiri, penyesuaian ukuran foto profil pengguna lebih proporsional, penggabungan menu notifikasi/layanan cepat dan informasi ke dalam dropdown profil, serta koordinasi otomatis peralihan antara menu hamburger dan sidebar informasi (ketika sidebar informasi terbuka dan pengguna menekan menu hamburger, sidebar informasi menutup dan menu navigasi utama langsung tampil).
13. Redesain panel Informasi aplikasi OpenSID dari sidebar geser (Control Sidebar) menjadi dialog Modal Popup modern berbasis sistem navigasi multi-tab (Pembaruan & Rilis, Tentang Aplikasi, Catatan Rilis, Hak Akses & Tahapan, Komunitas & Donasi) yang responsif dan elegan.
14. Perbaikan tata letak profil wilayah desa pada sidebar admin (user-panel): penyesuaian ukuran logo daerah menjadi lebih proporsional (52px) dengan bayangan lembut tanpa terpotong lingkaran paksa, serta penataan teks nama desa, kecamatan, dan kabupaten yang sejajar rapi secara vertikal.
15. Fitur pembaruan otomatis aplikasi langsung dari repositori GitHub balongbesuk/OpenSIDOCR (Pure PHP & ZipArchive) khusus Administrator dengan proteksi berkas konfigurasi & database folder `desa/`.

#### Perbaikan BUG

1. Perbaikan query error duplicate entry `id_pend_config` pada tabel `log_penduduk` saat ubah data penduduk yang memiliki riwayat peristiwa kedatangan kembali.
2. Perbaikan penyimpanan anggota keluarga baru pada impor KK PDF dengan fallback ID jika tabel `tweb_penduduk` tidak memiliki autoincrement.
3. Perbaikan pembuatan dan penyimpanan surat RTF desa baru (penyesuaian tipe RTF Desa, filter kolom tabel, dan pengecekan ketersediaan berkas raw).
4. Perbaikan kompatibilitas RapidOCR engine dengan paket versi baru (`rapidocr` v1.4+ / `RapidOCROutput` object) untuk mencegah error `RapidOCROutput object is not subscriptable`.
5. Perbaikan akurasi parser OCR Kartu Keluarga: perbaikan batasan kata pada deteksi pendidikan (mencegah false positive SLTA akibat nama berawalan MA atau kata TAMAT) serta pekerjaan (mencegah MENGURUS RUMAH TANGGA salah terdeteksi sebagai GURU, dan penambahan pengenal BURUH HARIAN LEPAS serta profesi lainnya).
6. Perbaikan tata letak grup tombol tipe grafik (batang, lingkaran, garis) dan tombol cetak pada tema website desa agar tersusun sejajar rapi tanpa membungkus (wrapping) ke baris baru, serta preservasi parameter filter wilayah saat beralih jenis grafik.
7. Perbaikan integrasi menu sidebar statistik pada tema website desa (navigasi sticky di desktop, penyorotan menu aktif yang presisi, dan kelengkapan daftar statistik lainnya).
8. Perbaikan alur navigasi verifikasi kontak OTP Telegram dan Email pada Layanan Mandiri agar langsung diarahkan ke langkah selanjutnya tanpa perulangan langkah atau refresh yang membingungkan warga.
9. Perbaikan popup notifikasi dan pesan peringatan di Layanan Mandiri agar tidak terpotong atau tersembunyi pada tampilan layar perangkat mobile/smartphone.
10. Perbaikan tata letak sidebar Layanan Mandiri: memindahkan menu Dokumen ke bawah Cetak Salinan KK, serta mengeliminasi gaya garis bawah (text underline) global agar tampilan antarmuka lebih rapi dan bersih.
11. Perbaikan pembungkusan teks (word wrapping) judul surat dan posisi badge status pada kartu permohonan surat terkini di layar perangkat mobile agar teks tidak terpotong atau menyempit vertikal.
12. Perbaikan tombol aksi Ganti PIN dan elemen kartu aksi pada layar mobile agar tidak terpotong (clipped) atau meluap dari batas kontainer.
13. Perbaikan pemetaan placeholder status kawin dan pendidikan pasangan pada surat RTF Keterangan Nikah (`template-surat/surat_ket_nikah`).
14. Penanganan token CSRF dan status indikator pengiriman pada tombol kirim permohonan surat Layanan Mandiri serta perbaikan validasi elemen penandatangan pamong.
15. Perbaikan icon favicon website desa, panel admin, dan layanan mandiri agar menampilkan logo resmi desa serta penambahan tag multi-ukuran (PNG 32x32, 16x16, apple-touch-icon) dan cache-busting.
16. Perbaikan penanganan blokir login admin (/siteman) agar status pemblokiran (lockout) tetap persisten dan hitung mundur tetap berjalan saat halaman di-refresh setelah salah kata sandi 3 kali.
17. Perbaikan pencegahan duplikasi nomor dan arsip surat ganda pada pencetakan surat (RTF/PDF): penambahan proteksi anti-double submit pada tombol cetak, umpan balik proses unduh, serta validasi backend cerdas agar tidak menaikkan nomor surat dan tidak membuat arsip duplikat saat terjadi pengunduhan ulang untuk pemohon yang sama pada hari yang sama.
18. Perbaikan inisialisasi skrip pemeriksa pembaruan GitHub pada modal informasi admin: pemindahan ke `@push('scripts')`, penundaan eksekusi aman (*deferred initializer*) menunggu `jQuery` dan DOM siap, serta penyegaran status tampilan awal untuk mencegah indikator berputar (*spinner*) tanpa henti (*stuck* memeriksa).
19. Perbaikan otorisasi controller pembaruan aplikasi (`Pembaruan_aplikasi`): beralih ke `MY_Controller` dan penanganan respons JSON 403 khusus administrator agar tidak terkena pengalihan (*redirect*) modul tidak terdaftar.
20. Sinkronisasi repositori dan rilis resmi ke `balongbesuk/OpenSIDOCR` pada konfigurasi aplikasi serta penambahan *fallback stream context* untuk cURL.
21. Perbaikan *false positive* badge notifikasi "Update" pada menu dropdown admin dan navbar: penanganan validasi cache rilis repositori agar tidak membaca cache usang OpenSID bawaan (`v2607.0.1`), sinkronisasi status keterbaruan antarmuka secara dinamis dengan status rilis `balongbesuk/OpenSIDOCR`, serta pembersihan berkas cache `desa/cache/version.json`.
22. Optimalisasi UI/UX antarmuka modal Informasi & Tentang OpenSIDOCR pada layar mobile/smartphone: layout flexbox tinggi penuh (*full-height app dialog*) mencegah pemotongan modal header, navigasi tab horizontal *pill carousel* (1 baris *smooth scrollable* tanpa *wrapping* bertumpuk 3 baris), resolusi tumpang tindih ikon hati pada kartu donasi, serta auto-scroll reset ke atas saat beralih tab.
23. Mitigasi celah keamanan CSV / Excel Formula Injection (OWASP / CWE-1236, isu OpenSID #12076): implementasi helper global `escape_formula()` dan sanitasi otomatis seluruh output ekspor spreadsheet/XLS (`Keluarga`, `Penduduk`, `Rumah Tangga/RTM`, `DPT`, `Log Penduduk`, `Wilayah`) serta ekspor CSV `Ekspor_model` untuk mencegah eksekusi formula saat berkas dibuka di Microsoft Excel atau LibreOffice Calc.
24. Perbaikan spam notifikasi "Data gagal disimpan Fitur ini tidak aktif" pada halaman Rumah Tangga (`/rtm`): optimasi pemuatan formulir DTKS pada dialog konfirmasi berbasis *event-driven* (`shown.bs.modal`) serta proteksi kondisi `modul_aktif('dtks')` agar tidak mengirimkan panggilan latar belakang saat modul dinonaktifkan.
25. Perbaikan rute akses menu admin Calon Pemilih (`/dpt`): penghapusan rute konflik `$route['dpt'] = 'first/dpt'` pada konfigurasi rute web agar menu admin Kependudukan > Calon Pemilih membuka controller `Dpt` admin dengan benar tanpa teralihkan (*redirect*) ke halaman website publik.

#### Perubahan Teknis

1. Refaktor modul `KkScanOcrParser`: integrasi runner Python mandiri dengan multi-path site-packages (cPanel/Linux/Windows), pipeline fallback rotasi otomatis (90°, -90°, 180°), dan penanganan direct object mapping `boxes` & `txts`.
2. Penambahan controller `fmandiri/Beranda.php` dan view `fmandiri/beranda.php` terintegrasi dengan pemuatan data real-time pemohon, status identifikasi, dan relasi log surat.
3. Optimalisasi stylesheet dan penanganan konflik kelas utilitas Tailwind CSS dengan framework Bootstrap 3 pada layout utama `fmandiri/template.php` menggunakan helper class `.hide-on-mobile`.
4. Optimasi & perbaikan modul Scan OCR Kartu Keluarga (`KkScanOcrParser`):
    - Penanganan `std::bad_alloc` (Out of Memory) pada shared hosting melalui auto-downscale gambar maksimal 1400px, pembatasan single-thread ONNX/BLAS, dan inisialisasi low-memory mode.
    - Resolusi dependensi otomatis untuk `onnxruntime` dan `rapidocr[onnxruntime]`.
    - Integrasi diagnostik server hosting real-time (PHP `exec()`, deteksi Python 3 & versinya, status modul ONNX, RapidOCR, dan OpenCV).
    - Penambahan fitur Reinstall / Perbaiki Dependensi (1-Click) dan Uninstall Engine langsung dari modal dialog Impor Scan KK.