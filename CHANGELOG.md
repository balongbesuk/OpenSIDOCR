# Changelog

## 2027-01-02

### Perbaikan pratinjau scan, kandidat OCR, dan titik manual (v1.2.21)
- Fix kandidat OCR: tahap utama kini selalu membandingkan hasil lurus dan foto asli, dan kontras+sharpen dicoba bila anggota terbaca kurang dari 3. Sebelumnya berhenti dini pada hasil 1 anggota yang tampak lengkap dapat menyembunyikan anggota lain yang terbaca di kandidat berikutnya (temuan uji dummy live v1.2.20: 1 dari 3 anggota).
- Fix pratinjau hasil scan halaman penuh: panel hasil pelurusan (foto asli bergaris sudut, hasil lurus, peringatan kualitas, tombol Atur Sudut Manual) kini tampil juga pada pratinjau non-ajax yang dipakai alur unggah scan, melalui panel bersama `_scan_preview_panel`; sebelumnya hanya view modal yang memuatnya. Panel dipindah keluar form simpan (tidak ada lagi form bersarang). Impor PDF murni tidak menampilkan panel scan.
- Fix Unggah KK Lain: dari hasil scan kembali ke dialog Impor Scan/Foto KK, dari hasil PDF tetap ke dialog PDF.
- Fix halaman titik manual: tampilan halaman penuh kini memakai kerangka content-wrapper/box, lebar dibatasi 100% tanpa overflow horizontal, tombol membungkus di layar sempit; titik tetap bisa digeser sentuh/mouse.
- Fix Batal: tombol Batal halaman manual kini kembali ke Data Keluarga sesudah membersihkan sesi/berkas sementara (sebelumnya hanya menutup modal yang tidak ada di halaman penuh); Batal pratinjau halaman penuh juga membersihkan sesi impor/scan, bukan sekadar tautan.

### Deteksi sudut otomatis + titik manual + pratinjau hasil lurus foto KK (v1.2.20)
- Fitur: foto KK kini dicari empat sudutnya dengan OpenCV yang sudah terpasang untuk RapidOCR (Canny grayscale + tiap kanal warna, Otsu dua polaritas, `approxPolyDP`), divalidasi ketat — segiempat konveks, luas 12–98,5% bingkai, rasio landscape KK 1,12–2,05, sisi berhadapan tidak timpang ekstrem, sudut interior 50–130 derajat, dukungan tepi, dan skor keyakinan minimal 0,65 — lalu diluruskan dengan `warpPerspective` sebelum RapidOCR membaca. Foto miring beberapa derajat atau trapezoid karena sudut pengambilan kini terbaca tegak.
- Pengaman: bila sudut tidak meyakinkan (dokumen terpotong bingkai, latar sewarna, berkas rusak, OpenCV tidak tersedia), foto asli dipakai apa adanya seperti sebelumnya; bila hasil lurus gagal dibaca, OCR otomatis mencoba foto asli sebelum fallback CLAHE+sharpen dan rotasi 90/-90/180 yang sudah ada. Pratinjau impor tetap read-only.
- Atur sudut manual: bila deteksi gagal/ragu atau OCR kosong, operator dapat menggeser empat titik sudut pada foto (sentuh HP/mouse), lalu server meluruskan dan scan ulang (maks 5 kali per unggahan); tombol yang sama tersedia di pratinjau hasil bila sudut meleset. Browser hanya mengirim empat koordinat, tanpa kamera live/OpenCV.js.
- Pratinjau hasil lurus: pratinjau impor menampilkan foto asli dengan garis sudut dan gambar hasil lurus yang dibaca OCR, hanya untuk sesi operator pemilik unggahan, agar crop yang terpotong terlihat sebelum simpan.
- Peringatan kualitas foto: buram, silau, KK terlalu kecil, sudut terpotong bingkai, dan resolusi rendah diberi penjelasan + saran foto ulang tanpa menolak keras selama OCR masih bisa jalan.
- Hasil OCR terbaik: kandidat hasil lurus, foto asli, kontras+sharpen, dan rotasi dinilai kelengkapannya (nomor KK 16 digit, anggota, NIK valid, field inti); berhenti dini bila sudah lengkap agar shared hosting tidak boros.
- Keamanan shared hosting: berkas sementara terikat sesi dengan nama acak, koordinat divalidasi server, gambar kerja maks 1400-1600px, berkas sementara dihapus saat Batal/Simpan/kedaluwarsa dan disapu bila yatim lebih dari 1 jam.
- Installer: pin `opencv-python-headless` dilonggarkan dari `<5` menjadi `<6` agar reinstall tidak menurunkan OpenCV 5.x yang sudah berjalan; kode hanya memakai API stabil 4.x/5.x.
- Tanpa dependensi/model baru dan tanpa unduhan saat scan; foto KK tetap diproses lokal. Komentar pipeline lama yang menyebut "Deskew" padahal belum ada kini disesuaikan dengan isi sebenarnya.

## 2027-01-01

### Atribusi KK per dusun satu definisi (v1.2.19)
- Fix: KK per dusun/RW/RT di Data Wilayah, Buku Rekapitulasi/Laporan, dan filter dusun daftar Keluarga kini memakai cluster kepala keluarga lebih dulu (`coalesce(p.id_cluster, k.id_cluster)`), sama dengan atribusi jiwa per wilayah yang memakai cluster penduduk. Sebelumnya KK memakai cluster keluarga lebih dulu, sehingga KK yang cluster keluarganya berbeda dusun dari cluster kepala keluarganya bergeser antar dusun antara halaman (total tetap sama, rincian dusun selisih). Jiwa Rekapitulasi juga memakai cluster penduduk lebih dulu agar selaras jiwa Data Wilayah.

### Edit artikel grup buatan sendiri dan KK Data Wilayah (v1.2.18)
- Fix: grup buatan sendiri (termasuk grup baru bernama Kontributor) kini bisa menyimpan edit artikelnya sendiri. Filter kepemilikan `a.id_user` sebelumnya bocor ke query `old_artikel` tanpa alias `a`, memicu error DB 1054 yang diubah handler menjadi redirect login periksa data; filter kini dipasang tepat sebelum UPDATE beralias `a`, termasuk jalur kunci/buka artikel.
- Fix: jumlah KK Data Wilayah (dusun/RW/RT/total) kini memakai definisi KK aktif yang sama dengan Laporan/Rekapitulasi: kepala hidup `kk_level = 1`, anggota KK itu sendiri (`p.id_kk = k.id`), config sama, dan atribusi cluster keluarga didahulukan (`coalesce(k.id_cluster, p.id_cluster)`). KK lama yang kepalanya sudah tercatat di KK lain tidak lagi terhitung ganda di wilayah.

### Artikel grup baru dan data wilayah publik (v1.2.17)
- Fix: hak baca/ubah/hapus submodul yang berbagi controller (artikel `web/clear`, slider `web/slider`) kini digabung OR per controller, bukan baris pertama saja, sehingga hak ubah artikel grup buatan sendiri tidak tertutup submodul lain.
- Fix: simpan grup tidak lagi warning undefined key akses untuk modul induk tanpa checkbox.
- Fix: grup non-sistem hanya boleh mengubah artikelnya sendiri secara konsisten antara form dan simpan.
- Fix: halaman publik Data Wilayah tidak lagi terfilter sisa kata kunci pencarian admin (`$_SESSION[cari]`), sehingga tidak kosong sampai admin membuka menu wilayah.
- Log: penolakan hak akses dan sesi tidak valid/idle kini tercatat di `storage/logs` dengan user, grup, controller, akses, dan URI (tanpa token/password).

### Anomali laporan: Induk, KK kosong/sementara, penyesuaian KK, Rentan, dashboard historis (v1.2.16)
- Fix: Buku Induk Penduduk hanya penduduk hidup (`status_dasar = 1`); penduduk hilang tidak lagi ikut total induk, sehingga sama dengan Penduduk/Dashboard. Peristiwa hilang tetap tercatat di Log/Buku Mutasi.
- Fix: KK aktif mensyaratkan kepala keluarga adalah anggota KK itu sendiri (`id_kk` sama), di Laporan/Rekapitulasi, daftar Keluarga, dan dashboard, sehingga satu orang tidak terhitung kepala dua KK dan statistik Hubungan KK selaras jumlah KK.
- Fix: kategori Keluarga didefinisikan tegas: KK Kosong = tidak ada anggota hidup; KK Hilang/Pindah/Mati = kepala tidak hidup tetapi masih ada anggota hidup; No. KK Sementara = subset KK aktif bernomor sementara (0 + kode desa + urut), bukan kategori terpisah yang dijumlahkan.
- Fix: Laporan Bulanan menambah baris Penyesuaian KK (pecah/ganti kepala/hapus/koreksi) sebesar selisih KK aktif akhir terhadap hitungan baris mutasi, sehingga aritmetika awal + lahir + datang - mati - pindah - hilang + penyesuaian = akhir selalu klop.
- Fix: Laporan Kelompok Rentan kolom L/P kini berlabel Jiwa (isinya jiwa, bukan KK), bayi dihitung umur tepat 0 tahun (tanggal lahir masa depan tidak ikut), dan lansia 60 tahun ke atas, selaras Statistik Umur; berlaku tampilan, cetak, dan Excel.
- Fix: grafik dashboard historis KK per bulan/tahun memakai definisi KK aktif yang sama dengan Laporan/Rekapitulasi pada akhir periode itu, bukan hitung mundur `log_keluarga` menurut `tgl_peristiwa`.

### KK aktif satu definisi: Laporan, Rekapitulasi, dashboard (v1.2.15)
- Fix: angka KK Laporan Bulanan, Buku Rekapitulasi, dan dashboard kini memakai satu definisi KK aktif, yaitu keluarga yang kepala keluarganya (`nik_kepala`, `kk_level = 1`) hidup/tinggal di desa pada batas bulan. Cara lama berbeda-beda: Laporan dari `log_keluarga` menurut `tgl_peristiwa`, Rekapitulasi menghitung penduduk `kk_level = 1` hidup, dashboard menghitung keluarga berkepala hidup, sehingga tiga halaman menunjukkan tiga angka KK berbeda.
- Fix: KK awal dan KK akhir bulan yang sudah lewat dihitung dari log terakhir kepala keluarga menurut `tgl_lapor` (bulan laporan diterima, seperti buku manual). Mutasi terlambat yang baru dilaporkan bulan berjalan masuk bulan berjalan, dan keluarga yang baru dibentuk/pecah KK bulan berjalan tidak dihitung mundur, sehingga laporan bulan yang sudah ditutup tidak berubah diam-diam.
- Fix: KK akhir bulan berjalan memakai `status_dasar` kepala keluarga persis definisi dashboard, sehingga sama dengan data sekarang. KK akhir tidak lagi hasil penjumlahan baris mutasi `log_keluarga`, karena pecah KK, ganti kepala, dan hapus KK tidak masuk baris lahir/datang/mati/pindah/hilang.
- Fix: KK per dusun di Rekapitulasi mengikuti definisi yang sama dan anggota keluarga adalah sisa jiwa dusun sesudah dikurangi jumlah KK, sehingga Jlh KK + Anggota sama dengan jiwa awal/akhir dusun itu. Rincian KK awal/akhir Laporan Bulanan menampilkan daftar KK aktif yang sama.

### Rekapitulasi penduduk awal/akhir disamakan Laporan Bulanan (v1.2.14)
- Fix: Penduduk Awal Buku Rekapitulasi kini mengikuti Laporan Bulanan, yaitu log terakhir per orang sebelum bulan laporan (`tgl_lapor`), hidup bila kode lahir/datang (1/5). Cara lama menjumlah semua baris log lama sehingga log mati/pindah penduduk hasil impor tanpa log masuk terhitung minus dan awal/akhir ratusan jiwa lebih rendah dari Laporan, serta dusun tanpa cluster tampil kosong negatif.
- Fix: penduduk tanpa dusun/cluster kini tampil sebagai baris `TIDAK DIKETAHUI` dan tetap masuk total, bukan baris kosong.
- Fix: Kurang Keluar Rekapitulasi kini ikut menghitung hilang (kode 4) seperti Laporan Bulanan mengurangi hilang dari penduduk akhir.

### Delta update aman: staging, uji boot, rollback proses terputus (v1.2.13)
- Updater delta (commit lokal vs GitHub Compare API, hanya berkas berubah yang diunduh dan diverifikasi checksum, backup ringan berkas tertimpa/dihapus + database, preflight kuota) kini menerapkan berkas dari staging dengan salin atomik per berkas (tulis berkas sementara lalu rename), urutan berkas biasa lalu `vendor/` dan updater sendiri paling akhir, serta validasi sintaks PHP seluruh berkas baru sebelum ada yang ditimpa.
- Tahap uji boot baru sesudah sinkronisasi, dijalankan pada request terpisah agar kode baru termuat penuh: kelas inti vendor dipaksa muat dan kompatibilitas signature trait/interface diperiksa; gagal memicu rollback otomatis.
- Proses update yang mati di tengah salin/sinkron (mis. fatal vendor campur versi) tidak lagi ditimpa update baru: state macet sesudah menimpa berkas kini otomatis rollback dari backup ringan.
- Sesudah update berhasil, backup updater lama dibersihkan dan hanya satu set terakhir (kode + database) yang disimpan, agar tidak menghabiskan kuota hosting.

### Perbaikan signature Conditionable (v1.2.12)
- Fix: trait `Illuminate\Support\Traits\Conditionable` kini memakai signature eksplisit `when($value, ?callable $callback = null, ?callable $default = null)` dan `unless(...)` yang sama, dengan penjagaan callback null. Signature lama tanpa tipe memicu error 500 sesudah update di sebagian instalasi; perilaku when/unless dengan callback tetap sama.

### Buku Rekapitulasi dan Mutasi sesuai Log Penduduk (v1.2.11)
- Fix: Buku Rekapitulasi Penduduk tidak lagi menyaring `status_dasar = 1` (penduduk yang sekarang hidup). Filter itu membuang seluruh log penduduk yang kini mati/pindah sehingga kolom Kurang Mati dan Kurang Keluar selalu 0 di semua bulan, dan Penduduk Awal bulan-bulan sebelumnya ikut kurang. Rekapitulasi kini dihitung murni dari log peristiwa.
- Fix: Buku Mutasi Penduduk tidak lagi memaksa status Tetap, disamakan dengan Laporan Bulanan, sehingga mutasi penduduk Tidak Tetap/Pendatang (datang, pindah keluar, meninggal) ikut tercatat. Format kolom buku tetap datang/pindah/meninggal.
- Fix: filter sesi dari halaman Log Penduduk (jenis kelamin, agama, dusun, RW, RT) yang tidak ditampilkan di Buku Mutasi kini dibersihkan saat membuka/mencetak buku, agar tidak menyaring diam-diam.
- Patokan bulan buku tetap `tgl_lapor` (bulan laporan diterima, seperti buku manual: peristiwa tahun lalu yang baru dilaporkan tahun ini dicatat di buku tahun pelaporan, kolom tanggal peristiwa tetap tanggal kejadian sebenarnya), sehingga laporan bulan yang sudah ditutup tidak berubah diam-diam.

## 2026-12-31

### OpenSpout 4.33.3, advisory XLSX baru tertutup
- `openspout/openspout` 4.33.2 -> **4.33.3** menambal advisory medium PKSA-ksz1-8djv-qfc9 / GHSA-2fvc-2hc6-3v92 (terbit 31 Desember 2026): reader XLSX menghabiskan waktu kuadratik pada format angka dengan kurung siku yang tidak tertutup, sehingga berkas rekayasa bisa membuat impor spreadsheet sangat lambat (DoS). Perbaikannya hanya mengubah pola regex pembersih format di `StyleManager`; syarat PHP tetap ~8.3+.
- Constraint `composer.json` naik ke `^4.33.3`; `composer.lock`, `vendor/openspout/openspout`, dan `vendor/composer/installed.json`/`installed.php` disinkronkan. `composer audit` kembali **0 advisory**. Penjaga `SpreadsheetGuard` di aplikasi tetap dipertahankan sebagai pertahanan berlapis.

### Vendor mati dibersihkan, PHP 8.4 teruji, OCR KK teruji lokal
- Vendor mati sisa migrasi mesin PDF dan persiapan illuminate dihapus dari repositori: `vendor/spipu` (html2pdf), `vendor/tecnickcom` (TCPDF), `vendor/jenssegers` (blade), dan `vendor/agungsugiarto` (codeigniter-datables) sudah tidak ada; isi `vendor/` sinkron dengan `composer.lock`. Empat berkas vendor lama illuminate masih tertinggal di GitHub karena push snapshot tidak bisa menghapus, tidak dirujuk autoload.
- PHP **8.4.29** teruji lokal (halaman utama, dashboard, Data Penduduk, Cetak Surat normal tanpa deprecation/fatal baru). Syarat aplikasi tetap PHP ^8.3, jadi PHP 8.3 dan 8.4 sama-sama didukung.
- Impor Scan/Foto KK (OCR) teruji lokal dan berjalan lancar; sedikit pembacaan yang kurang dicatat untuk perbaikan berikutnya, pratinjau tetap wajib diperiksa sebelum simpan.

### Migrasi illuminate 12
- Komponen Laravel naik dari 11.51.0 ke **illuminate 12.78.0** (`database`, `pagination`, `view`, dan komponen pendukungnya, termasuk komponen baru `illuminate/reflection`), ditambah `symfony/polyfill-php84` 1.43.0 dan `symfony/polyfill-php85` 1.44.0. Syarat PHP tetap ^8.3 (illuminate 12 sendiri mensyaratkan PHP ^8.2); Carbon tetap 3.17.0 dan Symfony tetap 7.4.28.
- Tidak ada penyesuaian API yang diperlukan: perubahan tidak kompatibel illuminate 12 (konstruktor `Blueprint`/grammar database yang kini menerima `Connection`, inspeksi multi-skema, `HasUuids` UUIDv7) tidak dipakai aplikasi — `Blueprint` hanya muncul sebagai type-hint closure `Schema::create`/`Schema::table`, dan binding manual `App\View\BladeFactory` serta `db.schema`/`db.connection` dari migrasi illuminate 11 tetap berlaku apa adanya.
- `voku/anti-xss` 4.2.5 -> **4.2.6** menambal advisory baru PKSA-15hw-swtq-t9wr (`xss_clean()` meloloskan sebagian URL `javascript:`), sehingga `composer audit` tetap **0 advisory**.
- Cache Blade lama (`storage/framework/views`) perlu dibersihkan sekali sesudah update agar template dikompilasi ulang oleh compiler illuminate/view 12.

### Font inti mPDF tanpa ttfonts, DTKS lebih ringkas
- `App\Services\PdfSurat` kini menegaskan mode font inti mPDF (`utf-8-c`, `fontDir` kosong, tanpa font substitusi cadangan): surat/laporan/DTKS hanya memakai font inti helvetica/times/courier yang metriknya bawaan mPDF. Folder `vendor/mpdf/mpdf/ttfonts` (88 MB font biner) tidak diperlukan dan tidak didistribusikan (diabaikan `.gitignore`), sehingga repositori tetap lengkap untuk deploy/updater tanpa berkas biner font. Teruji render surat dan tabel DTKS dengan folder ttfonts disingkirkan.
- Formulir DTKS Regsosek lebih ringkas: padding vertikal sel tabel cetak DTKS dirapatkan (5px -> 2px) karena metrik tabel mPDF menghitung padding penuh; isi formulir tidak berubah, paginasi kembali mendekati mesin lama.

### Mesin PDF diganti mPDF, advisory TCPDF tertutup
- `spipu/html2pdf` 5.4.0 dan `tecnickcom/tcpdf` 6.11.4 (advisory terakhir) dibuang. Mesin PDF surat/laporan/lampiran/DTKS kini **mPDF 8.4.0** (di atas 8.3.3 yang menambal CVE SVG/SSRF mPDF <= 8.3.2) lewat wrapper bersama `App\Services\PdfSurat`; QR Code kini **chillerlan/php-qrcode 6.0.1** (ECC H, quiet zone 2 modul, sisipan logo dan warna depan tetap). `composer audit`: 1 advisory -> **0 advisory**.
- Wrapper menerjemahkan markup lama template (`<page>` per segmen dengan orientasi/format/backtop/backbottom, `<page_header>`, `<page_footer>`, `[[page_cu]]`/`[[page_nb]]`, `<col>` lebar kolom, kotak digit DTKS) sehingga template surat dan lampiran yang sudah ada tidak perlu diubah. Orientasi, ukuran kertas (termasuk F4/210x330 dan dimensi eksplisit), margin mm, font surat, dan output simpan/tampil/unduh setara perilaku lama.
- Anti-SSRF dipertahankan: resource remote (gambar/CSS `@import`/`url()`/link/script ber-URL http/https/ftp/file dan sejenisnya) dari template atau isian surat diblokir di wrapper; gambar harus berkas lokal atau `data:image`.
- Catatan rendering: contoh surat berkop+QR, lampiran F-1.08, landscape A3 F-1.01, dan laporan landscape menghasilkan jumlah halaman dan ukuran kertas yang sama seperti mesin lama. Formulir DTKS Regsosek tampil utuh dengan kotak digit yang benar, tetapi paginasinya lebih panjang (contoh uji 13 -> 16 halaman) karena perbedaan metrik tabel mPDF.
- Syarat ekstensi bertambah mengikuti mPDF/chillerlan: `gd`, `dom`, `intl`, dan `zip` wajib aktif (GD memang sudah wajib untuk QR/logo sebelumnya).

## 2026-12-30

### Migrasi illuminate 11 dan Carbon 3
- Komponen Laravel naik dari 8.83.27 ke **illuminate 11.51.0** (`database`, `pagination`, `view`, dan komponen pendukungnya), `nesbot/carbon` 2.74.0 -> **3.17.0** (kini dependensi langsung karena dipakai di seluruh aplikasi), Symfony terkait 5.4/6.4 -> **7.4.28** (`process`, `var-dumper`, `finder`, `translation`, `clock`), serta `voku/anti-xss` 4.1.35 -> 4.2.5 dan `voku/portable-utf8`/`portable-ascii` ke lini yang kompatibel dengan illuminate/support 11. Syarat PHP tetap ^8.3.
- Penyesuaian API yang berubah: `App\View\BladeFactory` mendaftarkan binding Blade secara manual karena `ViewServiceProvider` illuminate/view 11 membutuhkan aplikasi Laravel penuh (`terminating()`/`config->get()`); binding `db.schema`/`db.connection` ditambahkan di konfigurasi eloquent karena Capsule illuminate/database 11 tidak lagi menyediakannya untuk facade `Schema`; hasil `diffInYears()`/`diffInDays()` Carbon 3 yang berupa float bertanda di-cast dan diarahkan ulang agar usia penduduk dan sisa aktif SaaS tetap bilangan bulat yang benar; argumen `addDays()`/`addWeeks()`/`addMonths()`/`addYears()` masa berlaku surat dan `subSeconds()` di-cast ke int karena Carbon 3 menolak string.
- `composer audit`: 5 advisory -> **1 advisory** (`tecnickcom/tcpdf` 6.11.4, tambalan hanya di TCPDF 7 yang belum didukung `spipu/html2pdf` 5.4.0; mitigasi di `SECURITY.md`). Empat advisory Carbon tertutup oleh Carbon 3.17.0.
- Cache Blade lama (`storage/framework/views`) perlu dibersihkan sekali sesudah update agar template dikompilasi ulang oleh compiler illuminate/view 11.

### Persiapan migrasi illuminate: Blade dan DataTables tanpa pengunci versi
- `jenssegers/blade` (mengunci illuminate/view <= 8) diganti factory Blade mandiri `App\View\BladeFactory` di atas `illuminate/view` langsung, yang kini menjadi dependensi langsung. Directive dan shared data aplikasi tidak berubah.
- `agungsugiarto/codeigniter-datables` (mengunci illuminate <= 9) di-vendor ke `app/DataTables` dengan namespace `App\DataTables` (lisensi MIT dipertahankan, lihat `app/DataTables/LICENSE.md`), sehingga constraint paket tidak lagi mengunci versi illuminate. Helper `datatables()` dan konfigurasi engine tidak berubah bagi pemanggil.
- Kedua langkah ini persiapan migrasi illuminate 11/Carbon 3; versi illuminate yang berjalan belum berubah.

### Updater delta, backup ringan, dan preflight kuota
- Paket delta: updater kini membandingkan commit lokal dengan commit terbaru lewat GitHub Compare API dan hanya mengunduh berkas yang berubah/bertambah/berpindah nama, masing-masing diverifikasi checksum blob Git (SHA-1) sebelum dipakai; berkas yang dinyatakan terhapus ikut dihapus pada tahap sinkronisasi (berkas root dan `desa/` tetap tidak pernah dihapus, sama seperti paket penuh). Delta otomatis ditinggalkan dan beralih ke zip repo penuh — sebelum ada berkas aplikasi ditimpa — bila commit lokal tidak dikenal, riwayat divergen/mundur, daftar berubah mencapai batas 300 berkas Compare API, ada path/status berkas tidak aman, atau unduhan/checksum gagal sesudah dua percobaan. Ini memangkas unduhan update kecil dari zip repo penuh menjadi hanya berkas berubah, penting untuk hosting berkuota/bandwidth terbatas.
- Backup ringan: backup sebelum update tidak lagi menyalin seluruh kode; hanya berkas yang akan ditimpa atau dihapus yang dicadangkan (berkas identik tidak dicadangkan dan tidak disalin ulang, termasuk pada jalur zip penuh yang kini membandingkan hash paket secara bertahap). Daftar berkas baru/dihapus dicatat di manifest `.updater-manifest.json` di dalam zip backup pertama, dan rollback otomatis hanya menghapus berkas baru itu lalu memulihkan berkas yang dicadangkan — berkas lain tidak disentuh. Dump database tetap dibuat dan kegagalannya tetap membatalkan update.
- Preflight kuota: sebelum mengunduh, updater memeriksa syarat PHP paket baru, ekstensi, kemampuan tulis nyata (probe tulis di folder kerja), dan ruang tulis akun — nilai terkecil dari ruang bebas filesystem dan sisa kuota akun Linux bila perintah `quota` dapat dibaca PHP — terhadap perkiraan kebutuhan mode delta/penuh (backup ringan + perkiraan dump database + margin). Pemeriksaan ruang diulang sebelum backup dan selama unduhan delta; bila tidak cukup, update dibatalkan dengan pesan jelas sebelum ada berkas ditimpa, dan backup parsial dibersihkan agar tidak memakan kuota. Batas lama "disk bebas minimal 256 MB" dihapus karena update delta yang kecil kini sah berjalan di ruang sempit. Updater juga menghormati proxy dari environment server (`https_proxy`) bila diatur admin hosting, dan unduhan delta/zip penuh beralih ke stream sistem bila curl gagal tanpa kemajuan (mis. PHP portable Windows tanpa CA bundle, terbukti di PHP 8.3.38 lokal).
- Fix: kegagalan pada potongan penyalinan pertama kini tetap memicu rollback otomatis (state proses di memori dipakai, bukan hanya berkas state yang belum sempat diperbarui).

### XSS hasil scan QR dan pengecualian TinyMCE dari CodeQL
- Fix keamanan: hasil scan QR Code kini ditampilkan sebagai teks (`textContent`), bukan `innerHTML`. Sebelumnya QR berisi HTML/script jahat bisa menjalankan script di halaman admin yang memindainya. Tautan "Kunjungi Website" kini dibuat sebagai elemen DOM dengan `rel="noopener noreferrer"`.
- Folder library TinyMCE pihak ketiga (`assets/js/tinymce-651`, `vendor/tinymce`, `app/Libraries/TinyMCE`) dikecualikan dari pemindaian CodeQL (`.github/codeql/codeql-config.yml`) dan ditandai `linguist-generated`; temuan di library ditangani lewat pembaruan versi library, bukan patch file minified.

### Upgrade escpos-php 5.0 dan pembersihan vendor basi
- `mike42/escpos-php` 3.0 -> **5.0** dan `mike42/gfx-php` 0.6 -> **1.0** (syarat PHP 8.2+, sesuai syarat aplikasi PHP 8.3). API cetak nomor antrean anjungan (`NetworkPrintConnector`, `Printer`) tidak berubah.
- Fix: cetak nomor antrean tidak lagi error 500 bila anjungan/printer belum dikonfigurasi (`cek_anjungan` kosong); pengguna dikembalikan ke halaman sebelumnya.
- 130 berkas vendor basi sisa update paket sebelumnya dihapus dari repositori agar isi vendor sinkron dengan `composer.lock`.

### Mitigasi advisory Carbon dan TCPDF yang diterima sementara
- Keputusan: 5 advisory tersisa (`nesbot/carbon` 2.74.0 x4, `tecnickcom/tcpdf` 6.11.4 x1) diterima sementara, dicatat di `SECURITY.md`. Tambalannya mensyaratkan Carbon 3 (berarti migrasi illuminate 8 ke 11) dan TCPDF 7 (berarti ganti mesin PDF surat), keduanya pekerjaan mayor tersendiri.
- Mitigasi: semua pembuatan PDF menegaskan allowlist host remote kosong (gambar surat harus berkas lokal, URL input pengguna tidak dimuat server); `unserialize()` berkas cache memakai `allowed_classes => false` sehingga objek tidak dibangun dari data berkas.

### Updater bertahap, kunci proses, dan log persisten
- Fix: pembaruan aplikasi tidak lagi satu request panjang (unduh zip repo penuh + ekstrak + backup + salin + migrasi sekaligus) yang diputus proxy/CDN sekitar 100 detik (mis. Cloudflare 524) sehingga update gagal di tengah tanpa catatan. Kini modal memanggil tahap pendek berurutan — unduh (bisa dilanjutkan), ekstrak, backup kode per bagian, backup database, salin per kelompok berkas, sinkronisasi, migrasi — masing-masing di bawah ~40 detik, dengan persen kemajuan dan baris log tampil di modal.
- State proses tersimpan di `desa/upload/backup-updater/update-state.json`; koneksi terputus di tengah tidak mengulang dari nol, tekan Perbarui lagi untuk melanjutkannya. Token proses + kunci berkas menolak klik ganda dan tab/sesi lain selama pembaruan berjalan (proses macet bisa diambil alih sesudah 15 menit).
- Log updater kini persisten di `desa/upload/backup-updater/update.log` (folder terlindung `.htaccess`; pengguna nginx tetap wajib aturan deny, lihat README), dan kegagalan sesudah penyalinan tetap memicu rollback otomatis, kini juga bertahap.

### Migrasi PHP 8.3 dan tambalan advisory
- Generik untuk semua desa: hardcode nama desa di pesan Layanan Mandiri, template surat f-2.01, komentar tema, README, dan catatan rilis dibersihkan; nama repositori `balongbesuk/OpenSIDOCR` dipertahankan karena updater mengunduh pembaruan dari sana.
- Syarat PHP naik dari 8.2 ke **8.3** (`composer.json` `php: ^8.3`, `config.platform.php: 8.3.0`). Sudah teruji di PHP 8.3.36 dan 8.3.38. Instalasi yang masih PHP 8.2 harus naik versi PHP dulu (mis. lewat panel hosting, pilih PHP 8.3 untuk situsnya) sebelum memperbarui aplikasi; updater memeriksa syarat PHP paket sebelum menimpa berkas, jadi update akan ditolak dengan pesan jelas bila server masih PHP 8.2.
- `openspout/openspout` 4.28.5 -> **4.33.2**: menutup 3 advisory OpenSpout (termasuk XLSX/ODS reader memory exhaustion) yang tambalannya mensyaratkan PHP 8.3+. Penjaga berkas spreadsheet di aplikasi tetap dipertahankan.
- `spipu/html2pdf` 5.3.3 -> **5.4.0**: menutup advisory SSRF bypass allowlist. Pembuatan PDF tetap tidak mengizinkan host remote.
- Ikut naik sebagai dependensi: `carbonphp/carbon-doctrine-types` 2.1.1 -> 3.2.1 dan `symfony/translation` 5.4.45 -> 6.4.51.
- Sisa `composer audit`: 5 advisory pada 2 paket — `nesbot/carbon` 2.74.0 (4, tambalan hanya di Carbon 3.17+, lini mayor baru) dan `tecnickcom/tcpdf` 6.11.4 (1, tambalan hanya di TCPDF 7.0+). Keduanya menunggu migrasi mayor tersendiri.

## 2026-12-28

### Error log pantau timeout dan rotasi gambar
- Fix: pengiriman data ke server pantau (`pantau.opensid.my.id`) yang gagal/timeout kini diberi jeda 6 jam sebelum dicoba lagi. Sebelumnya penanda cache hanya disimpan bila berhasil, sehingga setiap halaman admin/web mencoba lagi, menunggu timeout, dan menulis log ERROR berulang (118 entri dalam sehari di hosting desa).
- Fix: kegagalan pantau dicatat singkat sebagai `notice` tanpa stack exception dan token disamarkan (sebelumnya pesan exception Guzzle ikut mencatat URL ber-token); timeout dipersingkat dari 5/4 detik menjadi 3/2 detik. `get_external_ip()` juga tidak lagi warning bila layanan cek IP tidak terjangkau.
- Fix: `ResizeGambar()` hanya memutar gambar bila orientasi EXIF memang 3/6/8 dan orientasi dibaca dari berkas sumber. Sebelumnya `rotate()` selalu dipanggil dengan sudut kosong untuk gambar normal, sehingga log mencatat error "Sudut rotasi diperlukan untuk memutar gambar".

### Fungsi update GitHub diperkuat
- Fix: updater kini memeriksa syarat PHP paket baru (dari `composer.json` paket) terhadap PHP server **sebelum menimpa berkas apa pun**; bila tidak cocok update dibatalkan dengan pesan jelas, sehingga kejadian error 500 karena naik syarat PHP tidak terulang. Halaman cek update juga menampilkan syarat PHP paket terbaru.
- Fix: backup sebelum update kini menyertakan `vendor/` dan dump database (`.sql`); update dibatalkan bila salah satu backup gagal. Nama berkas backup memakai acak 32 hex dan folder backup diberi `index.html` selain `.htaccess` (pengguna nginx wajib aturan deny, lihat README).
- Fix: kegagalan migrasi database kini membuat update berstatus **gagal** (sebelumnya hanya dicatat di log dan tetap dilaporkan berhasil; metode migrasi yang dipanggil pun tidak ada, kini memakai jalur `cek_migrasi()` aplikasi).
- Fix: update menyinkronkan berkas — berkas lama di folder sistem yang tidak ada lagi di paket baru dihapus (folder `desa/` dan berkas di root tidak pernah dihapus), dan paket diunduh terpin ke commit yang dicek, bukan ujung branch.
- Fix: kegagalan sesudah penyalinan/migrasi memicu **rollback otomatis** kode dari backup (dan database bila tahap migrasi) lalu status gagal beserta log; sebelumnya situs bisa tertinggal campuran versi lama-baru.
- Fix: preflight updater memeriksa ekstensi `zip`/`curl`, izin tulis, dan ruang disk (minimal 256 MB dan cukup untuk backup + paket) sebelum mulai. Metode `git pull` dihapus agar semua instalasi melewati jalur aman yang sama.

### Dukungan PHP 8.2 dikembalikan
- Fix: syarat PHP diturunkan dari 8.4 ke **8.2** agar instalasi di server PHP 8.2 (mis. hosting desa) tidak error 500. `composer.json` kini `php: ^8.2` dengan `config.platform.php: 8.2.0` agar lockfile selalu ter-resolve untuk PHP 8.2.
- `openspout/openspout` 5.18.1 -> 4.28.5 (versi terakhir yang mendukung PHP 8.2; 4.29+ mensyaratkan PHP 8.3+, 5.x PHP 8.4+) dan `spipu/html2pdf` 5.4.0 -> 5.3.3 (5.4.0 mensyaratkan PHP 8.3+). Shim `app/Compat/OpenSpoutCompat.php` disesuaikan ke API OpenSpout 4.28.
- Mitigasi advisory yang belum terpatch di versi PHP 8.2 tersebut: (1) OpenSpout GHSA-84qc-g7hh-cwgg (atribut XML tak terbatas -> memory exhaustion saat membaca ODS/XLSX jahat, patch hanya di 5.16.1/PHP 8.4) — berkas XLSX/ODS kini diperiksa sebelum dibaca dan ditolak bila ada elemen XML dengan >100 atribut, isi unzip >100 MB, atau entri >10.000; (2) html2pdf SSRF bypass allowlist (patch hanya di 5.4.0/PHP 8.3+) — semua pembuatan PDF kini menegaskan allowlist host remote kosong, gambar surat harus berkas lokal.
- Sisa advisory `composer audit`: 7 (nesbot/carbon 4, openspout 1, spipu/html2pdf 1, tecnickcom/tcpdf 1), semuanya tanpa patch yang mendukung PHP 8.2 di lini yang dipakai; naik ke PHP 8.4 + OpenSpout 5.x + html2pdf 5.4.0 menutup advisory OpenSpout/html2pdf secara penuh.
- Fix: menyinkronkan ulang `vendor/composer/` (`composer dump-autoload` pada PHP 8.2) agar `ComposerAutoloaderInit` di `vendor/autoload.php` cocok dengan `autoload_real.php` dan tidak menimbulkan error 500.

### Security masih menampilkan warning lama
- Security: manifest TinyMCE di `assets/js/tinymce-651/` kini dikembalikan dengan versi aman 8.12.0 (`package.json` dan `composer.json`), bukan dihapus. Menghapus manifest membuat alert Dependabot lama yatim dan tidak tertutup saat GitHub rescan; dengan manifest versi aman di path yang sama, alert lama seharusnya tertutup pada rescan berikutnya. Dokumen lama TinyMCE 6.5.1 di folder itu diganti catatan versi 8.12.0.
- Sisa advisory nyata dari `composer.lock`: `nesbot/carbon` 2.74.0 dan `tecnickcom/tcpdf` 6.11.4, keduanya tanpa patch di lini mayor yang dipakai aplikasi ini; `tinymce/tinymce`, `openspout/openspout`, `spipu/html2pdf`, dan `firebase/php-jwt` di lockfile sudah versi aman.

### Editor TinyMCE mati karena license key
- Fix: semua inisialisasi TinyMCE 8 (form artikel/berita, jabatan, pesan OpenDK, dan editor surat) kini memakai `license_key: 'gpl'` (mode open source GPL), sehingga kolom Isi Artikel tidak lagi mati dengan pesan "The editor is disabled because a TinyMCE license key has not been provided."

## 2026-12-27

### Warning Dependabot sisa (Carbon, php-jwt, TinyMCE)
- Security: `nesbot/carbon` 2.73.0 -> 2.74.0, `google/apiclient` 2.16.1 -> 2.20.3, `google/auth` 1.37.2 -> 1.56.1, dan `firebase/php-jwt` 6.10.0 -> 7.3.1 (menutup advisory validasi panjang kunci php-jwt); `composer.lock` dan `vendor/` disinkronkan manual, Guzzle tetap 7.x dan Monolog tetap 2.x agar kompatibel dengan kode aplikasi.
- Security: manifest lama TinyMCE di `assets/js/tinymce-651/` dihapus dan sisa plugin lama dibersihkan; aset editor yang dipakai tetap TinyMCE 8.12.0.
- Sisa advisory: nesbot/carbon 2.x (4 advisory DoS kuadratik, fix hanya di Carbon 3.15.2+ sedangkan illuminate/database 8 mensyaratkan Carbon ^2; jalur format/durasi dari input panjang tidak ada di aplikasi ini) dan tecnickcom/tcpdf 6.x (SSRF resource remote, tanpa patch di 6.x).

### Dropdown Tujuan Pindah di popup pindah KK
- Fix: daftar pilihan Tujuan Pindah (dan Kepala KK Baru) tidak lagi melayang menutupi form. Penyebabnya `dropdownParent: $('#modalBox')` membuat posisi dropdown Select2 meleset sejauh scroll modal; kini dropdown ditempel ke body agar mengikuti field, dan kotak pencarian Select2 dimatikan karena pilihannya sedikit.

### Pratinjau OCR KK dikembalikan seperti semula
- Fix: pratinjau impor KK kembali read-only seperti sebelum perubahan isi manual (kolom header/anggota ditampilkan sebagai teks, hanya NIK tidak 16 digit yang bisa dikoreksi), dan field OCR yang tidak terbaca kembali memakai nilai bawaan lama (agama/pendidikan/pekerjaan/jenis kelamin/hubungan/status kawin/RT/RW/tanggal cetak/golongan darah/kewarganegaraan). Perbaikan keamanan lain tetap berlaku: output pratinjau di-escape, hasil parse disimpan di sesi server, dan simpan tetap divalidasi.

### Warning Dependabot (OpenSpout, html2pdf, TinyMCE)
- Security: `openspout/openspout` 3.7.4 -> 5.18.1 (menutup advisory DoS memori/CPU saat membaca ODS/XLSX jahat) dan `spipu/html2pdf` 5.3.3 -> 5.4.0 (menutup SSRF bypass allowlist). API lama OpenSpout dipetakan lewat shim `app/Compat/OpenSpoutCompat.php`; impor/ekspor XLSX dan pembuatan PDF teruji.
- Security: aset editor `assets/js/tinymce-651/` diganti TinyMCE 8.12.0 (plugin kustom kodeisian/salintemplate/responsivefilemanager/laporan_keuangan/penerima_bantuan/sotk dipertahankan); plugin mati hr/contextmenu/paste/textcolor/print dihapus dari konfigurasi.
- **Syarat PHP naik ke 8.4** (OpenSpout 5.15.5+ hanya PHP 8.4+, html2pdf 5.4 PHP 8.3+); dukungan PHP 7.4/8.2 tidak lagi berlaku untuk versi ini.
- Sisa advisory yang tidak terjangkau di aplikasi ini: nesbot/carbon (format/durasi dari input panjang tidak ada jalurnya), firebase/php-jwt (transitif google/apiclient), tecnickcom/tcpdf 6.x (SSRF resource remote, tanpa patch di 6.x).

### Kode isian kades
- Fix: kode template surat `[nama_kades]`, `[jabatan_kades]`, dan `[alamat_kades]` kini terdeteksi dan terganti dari data kepala desa (nama/jabatan pamong kepala desa, alamat dari data penduduknya atau alamat kantor desa bila tidak terhubung), di editor TinyMCE maupun surat RTF.

### Keamanan lima besar (review Goldfish)
- Security: menghapus endpoint lama `api/Surat.php` tanpa login (penggantinya `api/Surat_kecamatan.php` berlogin admin) dan mengosongkan pengecualian CSRF `api.*`.
- Security: lockout server login Layanan Mandiri (5 gagal/15 menit per identitas+IP di tabel `login_attempts`, termasuk login e-KTP) dan `force_logout` admin; perbandingan PIN memakai `hash_equals`.
- Fix: pratinjau impor KK kini bisa dikoreksi operator (semua kolom anggota + header), field OCR yang tidak terbaca dikosongkan (agama/pendidikan/pekerjaan/jenis kelamin/hubungan/status kawin/RT/RW/tanggal cetak tidak lagi ditebak), output pratinjau di-escape, hasil parse disimpan di sesi server dan simpan divalidasi (NIK/No. KK 16 digit, kolom wajib, tanggal valid) — JSON dari browser tidak lagi dipercaya.
- Security: nama arsip KK acak tanpa nomor KK, folder dokumen diberi `.htaccess` deny, unggahan dibatasi 10 MB + cek MIME, tombol Batal menghapus salinan, installer/uninstaller/cek update OCR hanya Administrator dengan versi paket terpin dan tanpa `--break-system-packages`.
- Fix: updater membuat backup kode sebelum update (batal bila gagal), memverifikasi zip (path traversal/berkas inti), melaporkan berkas gagal salin dan hasil migrasi apa adanya; restore memvalidasi berkas dan membuat snapshot database sebelum menghapus tabel, OTP restore memakai `random_int` dan maksimal 5 percobaan.

## 2026-12-24

### Pratinjau Impor Kartu Keluarga PDF (`/keluarga`)
- Feat: menampilkan panel **Dokumen Kelengkapan Penduduk di DB** (`donjo-app/controllers/Keluarga.php`, `donjo-app/views/sid/kependudukan/_import_dokumen_penduduk.php`, `import_pdf_preview.php`, `ajax_import_pdf_preview.php`) lengkap dengan jumlah berkas, pemilik (NIK/Nama), jenis dokumen, tanggal upload, serta tombol Lihat/Unduh agar operator bisa memeriksa apakah scan KK sudah pernah diunggah sebelum menyimpan impor.
- Feat: menambahkan deteksi duplikat file KK PDF (`md5_file` terhadap berkas dokumen di `LOKASI_DOKUMEN`, kecocokan tanggal cetak KK, serta keberadaan dokumen KK di DB) dan tombol **Unggah KK Lain** pada `Keluarga::proses_import_pdf()`, `import_pdf_preview.php`, dan `ajax_import_pdf_preview.php`.
- Fix: menambahkan modal konfirmasi Bootstrap `#modal-konfirmasi-simpan-kk` saat menyimpan KK PDF yang terdeteksi duplikat (`_import_dokumen_penduduk.php`, `import_pdf_preview.php`, `ajax_import_pdf_preview.php`) serta mencegah duplikasi arsip di tabel `dokumen` dan menghapus salinan PDF kembar pada `Keluarga::simpan_import_pdf()`.

### Pembaruan Dependensi & Keamanan (`composer.lock`, `vendor/`)
- Security & Deps: memperbarui `guzzlehttp/guzzle` ke `7.19.1` (menutup 6 security advisory Guzzle), `guzzlehttp/psr7` (`2.13.8`), `guzzlehttp/promises` (`2.6.2`), `tecnickcom/tcpdf` (`6.11.4`), `mikey179/vfsstream` (`1.6.13`), `tinymce/tinymce` (`8.12.0`), `monolog/monolog` (`2.11.1`), `phpseclib/phpseclib` (`3.0.60`), dan menyinkronkan `google/apiclient` (`2.16.1`) dengan constraint PHP `^7.3 || ^8.0` di `composer.json` serta mempertahankan `openspout/openspout` di `3.7.4` agar fitur Excel tetap kompatibel.

## 2026-12-19

### Dukungan Gambar `.webp`
- Feat: menambahkan dukungan unggah, validasi MIME, penyajian inline, dan resize GD gambar `.webp` (`donjo-app/config/mimes.php`, `donjo-app/helpers/opensid_helper.php`, `donjo-app/helpers/pict_helper.php`) termasuk bypass `CI_Image_lib` pada `ResizeGambar()` dengan GD WebP (menjaga transparansi) serta helper `_gd_create_image()` & `_gd_save_image()`.
- Feat: menambahkan `webp` ke `allowed_types` dan validasi/atribut `accept` pada modul upload gambar (`Anjungan_menu.php`, `Identitas_desa.php`, `fmandiri/Dokumen.php`, `Lapak_model.php`, `Mandiri_model.php`, `Pembangunan_dokumentasi_model.php`, `Pembangunan_model.php`, `Pengaduan_model.php`, `Plan_point_model.php`, `Program_bantuan_model.php`, `Setting_model.php`, `Surat_keluar_model.php`, `Surat_masuk_model.php`, `User_model.php`, `Vaksin_covid_model.php`, `Web_dokumen_model.php`, `Web_widget_model.php`, serta view `fmandiri/dokumen/form.php`, `fmandiri/pendaftaran.php`, `fmandiri/pilihan_syarat.php`).

## 2026-12-15

### Pengaturan Surat (`/surat_master`)
- Fix: mencegah `TypeError` (`in_array(): Argument #2 ($haystack) must be of type array, null given`) di `Surat_master::syaratSuratDatatables()` (`donjo-app/controllers/Surat_master.php`) saat `syarat_surat` bernilai `null`/kosong dengan fallback `json_decode($suratMaster->syarat_surat ?? '[]') ?? []`.

## 2026-12-13

### Lengkapi Alamat Excel Dinas (`/penduduk`)
- Feat: mendukung pencocokan **by name** (`NAMA` + opsional `ALAMAT` / `NO.KK`) pada `Penduduk::proses_sinkron_alamat_excel()` (`donjo-app/controllers/Penduduk.php`, `donjo-app/views/sid/kependudukan/ajax_sinkron_alamat_excel.php`) sehingga kolom `NIK` tidak lagi wajib, otomatis melengkapi `NIK` & `NO.KK` (baik di kolom kosong maupun menambahkannya bila belum ada), menyaring nama kembar berdasarkan kecocokan `NO.KK` / nama dusun & RT/RW di `ALAMAT` (tetap mengosongkan data & memberi daftar kandidat di `KETERANGAN` bila masih >= 2 orang), serta memberi warna baris **biru** (`#CCE5FF`) untuk penduduk **Pindah** dan **merah** (`#F8D7DA`) untuk penduduk **Meninggal**.
- Fix: menyaring nama dusun pada `Penduduk::saringKandidatByAlamat()` (`donjo-app/controllers/Penduduk.php`) tanpa spasi/tanda baca dengan toleransi terpotong 1 huruf di akhir (mis. `DSN BALONG BESUK` & `DUSUN BALONGBESU`), serta memberi warna baris **abu-abu** (`#E2E3E5`) bila data tidak ditemukan di OpenSID.

## 2026-12-10

### Hak Akses & Menu Pengaturan Grup (`/grup`)
- Fix: menambahkan `Grup_model::ada_akses_modul()` berbasis `id_modul` dan meneruskannya dari `Modul_model::list_aktif()` / `list_sub_modul_aktif()` lewat `User_model::hak_akses()` agar menu induk ber-URL sendiri tidak tampil saat tidak dicentang dan modul ber-URL kembar tidak saling menimpa (`donjo-app/models/Grup_model.php`, `donjo-app/models/Modul_model.php`, `donjo-app/models/User_model.php`).
- Fix: memperbaiki `Grup_model::get_hak_akses()` agar mempertahankan hak akses tertinggi (`akses DESC` pertama) alih-alih tertimpa `array_combine()`, serta memperbaiki JS `donjo-app/views/grup/form.php` agar saat submodul memiliki centang `akses_baca`/`ubah`/`hapus`, checkbox induknya ikut tercentang dan atribut `disabled` submodul dicabut.
- Fix: memfilter menu samping internal **Buku Administrasi** (`donjo-app/views/bumindes/penduduk/side.php`, `umum/side.php`, `pembangunan/side.php`) dengan `can('b', ...)` agar hanya buku yang diizinkan grup yang tampil, serta menambahkan fallback di `Modul_model::list_aktif()` (`donjo-app/models/Modul_model.php`) untuk menampilkan sub-halaman (`hidden = 2`) berizin ketika menu induk folder (`url` kosong) tidak memiliki submenu aktif lain.
- Fix: menyinkronkan `$this->session->grup` dan menghapus cache menu user di `Admin_Controller::__construct()` (`donjo-app/core/MY_Controller.php`) saat grup akun berubah, serta mengubah `Grup_model::ada_akses()`, `ada_akses_url()`, dan `modul_awal()` (`donjo-app/models/Grup_model.php`) agar tidak memakai cache `$_SESSION` yang basi dan mencegah redirect loop `ERR_TOO_MANY_REDIRECTS` saat grup user diganti.

### Hak Akses & Pengaturan Grup Pengguna (`Modul_model.php`, `Grup_model.php`, `grup/form.php`)
- Fix: memperbaiki pengecekan grup Administrator pada `Modul_model::list_aktif()` (`donjo-app/models/Modul_model.php`) dari hardcoded `$_SESSION['grup'] != 1` ke `\App\Models\UserGrup::getGrupId(\App\Models\UserGrup::ADMINISTRATOR)` agar menu **Pengaturan** tampil saat ID grup Administrator bukan `1`.
- Fix: menambahkan pengecekan `hak_akses(..., 'b', true)` pada `Modul_model::list_aktif()` untuk menu induk ber-URL yang submenunya kosong/tersembunyi (`hidden = 2`, seperti **Bantuan**) agar tidak lagi muncul tanpa izin.
- Fix: memperbaiki `Grup_model::get_hak_akses()` (`donjo-app/models/Grup_model.php`) agar syarat `m.parent = 0` hanya berlaku bila `m.url = ""` (tidak memaksa hak baca `b = 1` pada menu induk ber-URL) dan mengurutkan `akses ASC` agar URL duplikat mempertahankan hak akses tertinggi; serta mengosongkan `$_SESSION['hak_akses_url']` dan `$_SESSION['hak_akses']` di `Grup_model::simpan_akses()`.
- Fix: menghapus reset state checkbox submodul pada `$(document).ready` (`prop('checked', !$(this).is(':checked'))`) serta ikut meng-uncheck `modul[id][]` saat **Hak Baca** di-uncheck di `donjo-app/views/grup/form.php`.

### Seeder Data Awal (`Data_awal_seeder.php`)
- Fix: memberi tanda kutip pada konstanta string `'openkab'` di `donjo-app/models/seeders/Data_awal_seeder.php` agar proses fresh install tidak gagal dengan `Undefined constant "openkab"` di PHP 8.x.

## 2026-12-01

### Modal OCR KK (`KkScanOcrParser.php`, `Keluarga.php`, `ajax_import_scan_form.php`)
- Fix: memperbaiki reload isi modal setelah install/update/uninstall OCR agar menargetkan `#modalBox .fetched-data` (tidak menimpa `.modal-dialog`/`.modal-header` di `ajax_import_scan_form.php`), memeriksa kompatibilitas `requires_python` pada `checkPypiUpdates()` (`KkScanOcrParser.php`) agar paket seperti `onnxruntime` pada Python 3.10 tidak terdeteksi update palsu, serta memakai `python_binary` terdeteksi dan `--no-cache-dir` di `Keluarga::ajax_install_ocr()`.
- Feat: menambahkan tampilan versi terpasang (`rapidocr`, `onnxruntime`, `opencv-python-headless`) pada Diagnostik Hosting serta tombol **Cek Update** on-demand ke PyPI (`Keluarga::ajax_check_ocr_update()` & `KkScanOcrParser::checkPypiUpdates()`) lengkap dengan fallback `urllib.request` Python jika cURL lokal tidak memiliki CA bundle.
- UI: memisahkan tombol **Reinstall** (saat `$is_latest` sudah terpenuhi) dan **Update** (saat `$is_available` aktif namun dependensi belum lengkap/terbaru) di `donjo-app/views/sid/kependudukan/ajax_import_scan_form.php`.

### Pembersihan OCR KK (`app/Libraries/KkScanOcrParser.php`)
- Chore & Privacy: menghapus seluruh kode Gemini API (`getGeminiApiKey()`, `parseViaGemini()`, dan pengecekan `has_gemini`) dari `app/Libraries/KkScanOcrParser.php` karena tidak digunakan dan agar pemrosesan foto KK penduduk 100% berjalan lokal via RapidOCR.

### Permohonan Surat & Aset Layanan Mandiri (`buat_surat.php`, `pilihan_syarat.php`, `template.php`)
- Feat: menambahkan unggah dokumen syarat surat langsung tanpa pindah halaman via AJAX (`layanan-mandiri/dokumen/unggah-ajax` di `donjo-app/controllers/fmandiri/Dokumen.php`, `donjo-app/config/routes/mandiri.php`, `donjo-app/views/fmandiri/pilihan_syarat.php`, dan `donjo-app/views/fmandiri/buat_surat.php`) lengkap dengan validasi file & token CSRF.
- Fix: mengaktifkan kembali kewajiban melengkapi seluruh syarat dokumen di client (`select[name^='syarat[']` di `buat_surat.php`) dan server (`donjo-app/controllers/fmandiri/Surat.php`), memperbaiki tinggi `<select>` syarat yang terpotong serta bug kutip tunggal di `pilihan_syarat.php`.
- Fix: memperbaiki 5 error 404 aset JS di Layanan Mandiri (`jquery.validate.min.js`, `messages_id.js` di `donjo-app/views/fmandiri/template.php`, dan `dataTables.indonesian.lang` di `donjo-app/views/fmandiri/dokumen/index.php`).

### Pendaftaran Layanan Mandiri (`/layanan-mandiri/daftar` & `/layanan-mandiri/masuk`)
- Security & Simplification: menyederhanakan unggahan verifikasi pendaftaran menjadi 1 foto **Selfie Memegang KTP** (`donjo-app/views/fmandiri/pendaftaran.php`, `donjo-app/models/Mandiri_model.php`), memperbaiki bug trailing slash `LOKASI_PENDAFTARAN`, membatasi ukuran 1MB, memvalidasi `getimagesize()` + re-encode GD (hapus metadata EXIF/polyglot), mengembalikan error bila upload gagal, serta menambahkan validasi input server-side di `Daftar::proses_daftar()` (`donjo-app/controllers/fmandiri/Daftar.php`).
- Privacy: mengubah pratinjau berkas verifikasi admin di `donjo-app/views/mandiri/ajax_verifikasi_warga.php` memakai `to_base64()` agar tetap tampil saat akses publik ke `desa/upload/pendaftaran/` diblokir.
- UI & Mobile UX: menyembunyikan tombol login **E-KTP** saat diakses di luar anjungan (`!$cek_anjungan`) dan menyembunyikan judul ganda **Masuk Warga** saat mode pendaftaran (`donjo-app/views/fmandiri/masuk.php`), merapikan urutan field HP (`NIK`/`KK` lalu `PIN`/`Konfirmasi PIN`) dengan `inputmode="numeric"`, serta mengganti input tanggal lahir ke native `<input type="date">`.

### Layanan Mandiri Dokumen (`/layanan-mandiri/dokumen`)
- Fix: mendaftarkan route `layanan-mandiri/dokumen/lihat/(:num)` di `donjo-app/config/routes/mandiri.php` agar tombol **Lihat Dokumen** tidak 404.
- Fix: memperbaiki bug tampilan pagination DataTables (3 kotak kosong di samping tombol `Selanjutnya`) dan tinggi input `Cari:` di `donjo-app/views/fmandiri/template.php`.
- Feat: menambahkan endpoint `Dokumen::lihat($id)` (`donjo-app/controllers/fmandiri/Dokumen.php`) serta tombol **Lihat Dokumen** (`fa-eye`, `target="_blank"`) di `donjo-app/views/fmandiri/dokumen/index.php`.
- UI: mengganti popup konfirmasi hapus bawaan browser (`confirm()`) menjadi modal konfirmasi `#modal-hapus-dokumen` di `donjo-app/views/fmandiri/dokumen/index.php`.

## 2026-11-24

### Pendaftaran Kerjasama (`pendaftaran_kerjasama/form.php`)
- Fix: memisahkan tombol **Unduh Dokumen Kerjasama** ke baris bawah `.input-group` pada halaman `/pendaftaran_kerjasama` (`donjo-app/third_party/pendaftaran_kerjasama/views/pendaftaran_kerjasama/form.php`) agar tidak lagi bertumpuk menutupi tombol **Pilih** (`#file_browser`).

### Laporan Kelompok Rentan (`Laporan_bulanan_model.php` & `Penduduk.php`)
- Perf: mengganti 20 correlated subquery per RT di `Laporan_bulanan_model::list_data()` (`donjo-app/models/Laporan_bulanan_model.php`) menjadi 1 kali pass agregasi `LEFT JOIN` + `GROUP BY id_cluster` dengan `TIMESTAMPDIFF` dan parameter binding (`EXISTS` untuk cek penduduk).
- Fix: menambahkan `$_SESSION['umur'] = 'tahun'` pada `Penduduk::lap_statistik()` (`donjo-app/controllers/Penduduk.php`) untuk kelompok umur (`case 3`–`8`) agar rincian data kelompok umur dari `/laporan_rentan` terfilter sesuai rentang umurnya, serta memperbaiki label `BERUMUR 13-16` menjadi `BERUMUR 13-15`.

### Keamanan CSRF (`MY_Security.php`)
- Fix: mengatasi fatal error `Call to undefined function site_url()` pada `MY_Security::csrf_show_error()` (`donjo-app/core/MY_Security.php`) ketika request gagal CSRF tanpa `HTTP_REFERER` sebelum `url_helper` ter-load, sekaligus memvalidasi skema & men-escape output `HTTP_REFERER` untuk mencegah XSS.

### Pembangunan (`fadmin/pembangunan/index.php`)
- Mengelompokkan tombol aksi tabel `/admin_pembangunan` ke dalam dropdown **Pilih Aksi** (`Ubah Data`, `Lokasi Pembangunan`, `Rincian Dokumentasi Kegiatan`, `Hapus`, dan `Lihat Summary`), dengan tombol aktif/nonaktif pembangunan (`fa-unlock`/`fa-lock`) tetap tampil di sampingnya agar status tetap terlihat langsung.

### Dokumen (`table_dokumen.php`)
- Menambahkan tombol **Lihat Dokumen** (`bg-teal`, `fa-eye`, `target="_blank"`) pada halaman `/dokumen` (`donjo-app/views/dokumen/table_dokumen.php`) yang mengarah ke `dokumen/tampilkan_berkas/{id}` untuk berkas unggahan maupun URL dokumen eksternal.

### Modal Informasi (`control_sidebar.blade.php`)
- Fix: memastikan tombol **Perbarui Aplikasi Sekarang** (`#btn-proses-update-github`) tetap tersembunyi saat `display: none` (ketika versi aplikasi sudah terkini) dan tidak tertimpa aturan `display: flex !important` pada `.info-action-group .btn`.

### Salinan Kartu Keluarga (`kartu_keluarga.php`)
- Mengubah label dan ikon tombol menuju `keluarga/anggota` di halaman Salinan Kartu Keluarga (`donjo-app/views/sid/kependudukan/kartu_keluarga.php`) menjadi **Edit / Update Data Keluarga** (`bg-orange`, `fa-edit`) agar lebih sesuai dengan fungsinya.

### Penyelarasan `design.md` Admin (Header, Modal Informasi, & `/pengguna`)
- Dropdown Profil Header (`resources/views/admin/layouts/partials/header.blade.php`): tombol **Profil** & **Keluar** disamakan dengan Flexbox 50%-50% (`gap: 8px`, tanpa float & pseudo-element `::before`/`::after`), tinggi `38px` (mobile) / `34px` (desktop), dan `border-radius: 4px`.
- Modal Informasi & Tentang OpenSIDOCR (`resources/views/admin/layouts/partials/control_sidebar.blade.php`): menumpuk tombol aksi (`.info-action-group`) lebar penuh `38px` di mobile dan `34px` di desktop, membungkus tab navigasi (`flex-wrap: wrap`) agar tidak terpotong di HP, serta menghilangkan overflow horizontal `.modal-body`.
- Halaman `/pengguna` (`resources/views/admin/pengguna/index.blade.php`, `tab-profil.blade.php`, `tab-sandi.blade.php`): merapikan posisi foto profil & tombol verifikasi, menyeragamkan tinggi input/tombol (`34px` desktop / `38px` mobile), mengubah `.box-footer` menjadi Flexbox (`margin-left: auto`), menghapus `btn-flat` & konflik class pada toggle **Notifikasi Telegram**, memperbaiki `for`/`id`, dan menambahkan `cursor: pointer` pada ikon lihat sandi.

### Impor KK PDF / Scan OCR (`Keluarga.php`)
- Menambahkan deteksi & kotak peringatan **Pengurangan Anggota Keluarga** pada pratinjau Impor KK (`ajax_import_pdf_preview.php`, `import_pdf_preview.php`, dan partial `_import_removed_members.php`) apabila ada penduduk aktif (`status_dasar = 1`) di KK database yang tidak lagi tercantum pada KK terbaru yang diunggah, lengkap dengan tautan **Cek Penduduk** per anggota.

## 2026-11-21

### Artikel Headline & Ticker Beranda (`desa/themes/tema`)
- Memperbaiki gambar artikel yang disematkan (`$headline`) agar tampil di mobile (`w-full h-64 sm:h-80 lg:h-auto`) dan menambahkan badge `Disematkan` di `partials/content.php`.
- Memperbaiki tombol Pause/Play pengumuman berjalan (`#tickerToggle`) menggunakan class `.is-paused` (`animation-play-state: paused !important`) di `partials/slider.php`.

### Perbaikan Path Konfigurasi Tema (`desa/themes/tema`)
- Memperbaiki pembacaan `config_desa.php` dan `commons/disqus.php` dengan mengganti `FCPATH . $folder_themes` menjadi `dirname(__DIR__)` di `commons/disqus.php`, `commons/meta.php`, `layouts/artikel.tpl.php`, `layouts/halaman_statis.tpl.php`, dan `partials/kelompok.php` (karena `$folder_themes` OpenSID bernilai relatif `../../desa/themes/tema`), serta menormalisasi `HTTP_HOST` (case-insensitive & tanpa port) untuk pengecekan `onesignal_host`.

### Layanan Mandiri (`/layanan-mandiri/beranda`) & Polish Tema (`desa/themes/tema`)
- Layanan Mandiri (`donjo-app/views/fmandiri/beranda.php`, `template.php`): mendinamiskan 3 hardcode nama desa, menghapus pembatasan zoom `user-scalable=no`, menambahkan SRI (SHA-384) pada Font Awesome `6.5.1` & SmartWizard `5`, meningkatkan kontras teks (`text-slate-500`/`300`), menambahkan `width`/`height` foto profil, menaikkan tap target tombol aksi ke `>=44px`, dan menambahkan `aria-label` pada tombol FAB `+`.
- Polish Tema (`desa/themes/tema`): mengganti gradient teks menjadi warna solid & menghapus titik di akhir judul (`partials/slider.php`, `commons/profildesa.php`), menghapus orb blur dekoratif (`commons/profildesa.php`, `commons/copyleft.php`), serta menenangkan animasi hover (`commons/profildesa.php`, `partials/content.php`).

### Komentar Bawaan & Portabilitas Tema (`desa/themes/tema`)
- Multi-desa: memisahkan konfigurasi `disqus_shortname`, `onesignal_app_id`, dan `onesignal_host` ke `config_desa.php` (gitignored) dengan template `config_desa.example.php`, serta mendinamiskan `apple-mobile-web-app-title` (`commons/meta.php`) dan filter link internal artikel (`layouts/artikel.tpl.php`).
- Fallback Komentar OpenSID: menambahkan `commons/komentar_artikel.php` (daftar komentar, flashdata `notif`, form `first/add_comment/{id}`, reload captcha, validasi No. HP angka saja, serta pesan validasi bahasa Indonesia) ketika Disqus nonaktif (`artikel.tpl.php`, `halaman_statis.tpl.php`), serta menyembunyikan blok Disqus kosong di `partials/kelompok.php`.
- Keamanan Komentar (`donjo-app/controllers/First.php`): memvalidasi artikel aktif & `boleh_komentar === 1` di `add_comment()`, membatasi panjang komentar `max_length[200]`, memvalidasi redirect `HTTP_REFERER` same-host, dan mencegah double-encoding / XSS output di `commons/komentar_artikel.php` & `widgets/komentar.php`.

### Aksesibilitas & Mobile Layout
- Beranda & Tema (`assets/css/app.css`, `partials/slider.php`, `commons/header.php`, `commons/copyleft.php`, `widgets/perkembangan_penduduk.php`): menambahkan `@media (prefers-reduced-motion: reduce)`, tombol Pause/Play ticker (`#tickerToggle`), tombol submit pencarian di mobile, target sentuh minimal `44x44px` (`w-11 h-11`), `focus-visible` ring, kontras subjudul hero, dimensi `width`/`height` gambar hero & footer, serta menghapus dot animasi dekoratif.
- Halaman Login (`donjo-app/views/siteman.php`, `donjo-app/views/fmandiri/masuk.php`): memperbaiki tabrakan bar "Ke Beranda" dengan logo di mobile (`pt-24 lg:pt-16`), meningkatkan kontras teks navigasi, menambahkan `width`/`height` logo, `peer-focus-visible` pada toggle sandi/PIN, dan `lg:overflow-hidden` agar form tetap bisa di-scroll di HP.

### Halaman Login (`/siteman` & `/layanan-mandiri/masuk`)
- Autofill & Aksesibilitas: menambahkan `for`/`id` pada `<label>` dan `<input>`, `required` native, `autocomplete="username"` (`spellcheck="false"`, `autocapitalize="none"`) & `autocomplete="current-password"` (tetap `off` pada mode anjungan), landmark `<main>`, `role="alert"` pada notifikasi/error, serta `:focus-visible` di `donjo-app/views/siteman.php` dan `donjo-app/views/fmandiri/masuk.php`.
- Security & Markup: menambahkan `integrity` (SHA-384), `crossorigin="anonymous"`, dan `referrerpolicy="no-referrer"` pada CDN Font Awesome `6.4.0` & SmartWizard `5`, serta menghapus tag `</style>` ganda di `fmandiri/masuk.php`.

### Console, Security Header, & Widget
- `Permissions-Policy`: menghapus 8 directive usang (`ambient-light-sensor`, `battery`, `document-domain`, `layout-animations`, `legacy-image-formats`, `oversized-images`, `unoptimized-images`, `unsized-media`) di `donjo-app/third_party/security/config/security/headers.php`.
- OneSignal SDK: membatasi inisialisasi agar hanya berjalan pada host produksi desa (`desa/themes/tema/commons/meta.php`).
- Highcharts & PWA SW: memuat `highcharts-more.js` dan `accessibility.js` di dalam `hcScript.onload` (`desa/themes/tema/widgets/perkembangan_penduduk.php`), serta membatasi `StaleWhileRevalidate` pada `pwabuilder-sw.js` hanya untuk request same-origin.

### Tema Publik (`desa/themes/tema`)
- Security: menambahkan `integrity` (SHA-384), `crossorigin="anonymous"`, dan `referrerpolicy="no-referrer"` pada aset CDN OwlCarousel2 & Leaflet di `partials/lapak/index.php` dan `partials/pembangunan/detail.php`.
- Accessibility: mengubah `<main id="hero">` menjadi `<section id="hero" aria-label="Sorotan Utama">` di `template.php` agar hanya ada satu `<main>` per halaman.
- Modern Web Standards: mengganti `modalContent.innerHTML = ''` dengan `modalContent.replaceChildren()` (`layouts/peta_statis.tpl.php`), menambahkan `scrollbar-width` & `scrollbar-color` standar dengan fallback `@supports not (scrollbar-color: auto)` (`partials/statistik/sidenav.php`), serta menyinkronkan `<meta name="color-scheme">` saat inisialisasi & toggle tema (`commons/meta.php`, `assets/js/app.js`).

## 2026-11-17

### Hari Libur Kehadiran (`/kehadiran_hari_libur`)
- Fix: import hari libur error `date_format(): Argument #1 must be DateTimeInterface, bool given` (Kehadiran_hari_libur.php).
- Import hari libur nasional & cuti bersama (SKB 3 Menteri) cukup 1 klik per tahun.
- Filter tahun di tabel, default tahun berjalan.
- Tampilan kalender bulanan (tab Kalender/Tabel), sinkron dengan libur nasional (merah) dan cuti bersama (amber).
- Perbaikan tampilan desktop & mobile sesuai design.md; fix teks ringkasan bulan tidak terbaca (callout-info).

### Penyelarasan design.md
- `/bumindes_arsip`: fix typo class `col-lg-$`, kartu navigasi 2 kolom di HP; hapus `btn-flat` & `&nbsp;`, tombol aksi dibungkus `.btn-group-aksi`, `class="aksi"` salah di kolom teks dihapus, filter tahun memakai select2.
- `/pengaduan_admin`: header ganda disatukan (tombol hapus + filter status), form mencakup header, tombol aksi `.btn-group-aksi`, klik kartu status langsung memfilter tabel.
- `/lapak_admin/pelapak`: `<a>` dipindah ke dalam kolom grid navigasi, hapus `btn-flat`, tombol aksi `.btn-group-aksi`, filter status reload via `change`.
- Buku administrasi (inventaris, lembaran desa, ekspedisi): tombol pintas tambah data + petunjuk.
- Navigasi jabatan: hapus CSS mini-submenu yang tidak terpakai.

### Hak Akses
- Modul Pengaturan (setting, modul, man_user, grup, database, info_sistem, sinkronisasi, optimasi_gambar) hanya untuk Administrator.
- Hapus logo/path identitas desa hanya oleh Administrator.
- Null-safety submodul pada form & model grup (PHP 8).

