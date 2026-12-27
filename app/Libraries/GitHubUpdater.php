<?php

namespace App\Libraries;

use ZipArchive;
use Exception;
use Throwable;

defined('BASEPATH') || exit('No direct script access allowed');

class GitHubUpdater
{
    public const REPO_OWNER = 'balongbesuk';
    public const REPO_NAME  = 'OpenSIDOCR';
    public const BRANCH     = 'main';

    /**
     * Path ke berkas penyimpan versi lokal git
     */
    protected static function getVersionFilePath(): string
    {
        $dir = FCPATH . 'desa/config/';
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $dir . 'git_version.json';
    }

    /**
     * Ambil informasi commit/versi saat ini di lokal server
     */
    public static function getLocalCommit(): array
    {
        $file = self::getVersionFilePath();

        // 1. Prioritaskan deteksi langsung dari folder .git jika repositori git tersedia
        $gitDir = FCPATH . '.git';
        if (is_dir($gitDir)) {
            $headFile = $gitDir . '/HEAD';
            if (file_exists($headFile)) {
                $headContent = trim(file_get_contents($headFile));
                if (strpos($headContent, 'ref:') === 0) {
                    $ref = trim(substr($headContent, 4));
                    $refPath = $gitDir . '/' . $ref;
                    if (file_exists($refPath)) {
                        $sha = trim(file_get_contents($refPath));
                        $res = [
                            'commit'    => $sha,
                            'short_sha' => substr($sha, 0, 7),
                            'date'      => date('Y-m-d H:i:s', filemtime($refPath)),
                            'message'   => 'Lokal commit dari .git',
                        ];
                        @file_put_contents($file, json_encode($res, JSON_PRETTY_PRINT));

                        return $res;
                    }
                } else {
                    $res = [
                        'commit'    => $headContent,
                        'short_sha' => substr($headContent, 0, 7),
                        'date'      => date('Y-m-d H:i:s'),
                        'message'   => 'Lokal commit dari .git HEAD',
                    ];
                    @file_put_contents($file, json_encode($res, JSON_PRETTY_PRINT));

                    return $res;
                }
            }
        }

        // 2. Fallback ke berkas git_version.json (untuk hosting cPanel / tanpa .git)
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            if (! empty($data['commit'])) {
                return $data;
            }
        }

        return [
            'commit'    => 'unknown',
            'short_sha' => 'unknown',
            'date'      => '-',
            'message'   => 'Versi dasar aplikasi',
        ];
    }

    /**
     * Path ke berkas cache remote commit GitHub
     */
    protected static function getRemoteCacheFilePath(): string
    {
        $dir = FCPATH . 'desa/cache/';
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $dir . 'git_remote_commit.json';
    }

    /**
     * Ambil informasi commit terbaru dari GitHub API
     *
     * @param bool $forceRefresh Jika true, abaikan cache dan ambil langsung dari GitHub
     * @param int  $cacheTtl      Masa berlaku cache dalam detik (default 30 menit)
     */
    public static function getRemoteCommit(bool $forceRefresh = false, int $cacheTtl = 1800): array
    {
        $cacheFile = self::getRemoteCacheFilePath();

        if (! $forceRefresh && file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTtl)) {
            $cached = @json_decode(file_get_contents($cacheFile), true);
            if (! empty($cached['commit'])) {
                return $cached;
            }
        }

        $apiUrl = sprintf('https://api.github.com/repos/%s/%s/commits/%s', self::REPO_OWNER, self::REPO_NAME, self::BRANCH);

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'OpenSID-GitHub-Updater');
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        // Fallback ke file_get_contents jika curl gagal
        if (($httpCode !== 200 || empty($response)) && ini_get('allow_url_fopen')) {
            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => "User-Agent: OpenSID-GitHub-Updater\r\nAccept: application/vnd.github.v3+json\r\n",
                    'timeout' => 15,
                    'ignore_errors' => true,
                ],
                'ssl' => [
                ],
            ]);
            $fallbackRes = @file_get_contents($apiUrl, false, $context);
            if ($fallbackRes) {
                $testData = json_decode($fallbackRes, true);
                if (! empty($testData['sha'])) {
                    $response = $fallbackRes;
                    $httpCode = 200;
                }
            }
        }

        if ($httpCode !== 200 || ! $response) {
            // Jika ada cache lama, gunakan sebagai fallback agar sistem tidak terganggu
            if (file_exists($cacheFile)) {
                $cached = @json_decode(file_get_contents($cacheFile), true);
                if (! empty($cached['commit'])) {
                    return $cached;
                }
            }

            $errDetail = $curlErr ? " ({$curlErr})" : '';
            throw new Exception("Gagal menghubungi GitHub API (HTTP {$httpCode}{$errDetail}). Periksa koneksi internet server.");
        }

        $data = json_decode($response, true);
        if (empty($data['sha'])) {
            throw new Exception('Format data repositori GitHub tidak valid.');
        }

        $res = [
            'commit'    => $data['sha'],
            'short_sha' => substr($data['sha'], 0, 7),
            'date'      => isset($data['commit']['committer']['date']) ? date('Y-m-d H:i:s', strtotime($data['commit']['committer']['date'])) : date('Y-m-d H:i:s'),
            'message'   => trim($data['commit']['message'] ?? ''),
            'author'    => $data['commit']['author']['name'] ?? self::REPO_OWNER,
        ];

        @file_put_contents($cacheFile, json_encode($res, JSON_PRETTY_PRINT));

        return $res;
    }

    /**
     * Periksa apakah ada pembaruan di GitHub
     *
     * @param bool $forceRefresh Jika true, periksa langsung ke GitHub tanpa cache
     */
    public static function checkUpdate(bool $forceRefresh = false): array
    {
        $local  = self::getLocalCommit();
        $remote = self::getRemoteCommit($forceRefresh);

        $hasUpdate = ($local['commit'] === 'unknown') || (substr($local['commit'], 0, 7) !== substr($remote['commit'], 0, 7));

        // Syarat PHP paket terbaru, agar admin tahu sebelum menekan update.
        $phpRequired = self::ambilSyaratPhpRemote($remote['commit']);

        return [
            'has_update'     => $hasUpdate,
            'local'          => $local,
            'remote'         => $remote,
            'repo'           => self::REPO_OWNER . '/' . self::REPO_NAME,
            'branch'         => self::BRANCH,
            'php_server'     => PHP_VERSION,
            'php_required'   => $phpRequired,
            'php_ok'         => $phpRequired === null ? null : self::phpMemenuhiSyarat($phpRequired),
        ];
    }

    /**
     * Apakah versi PHP memenuhi constraint composer sederhana
     * (^8.2, ~8.2.0, >=8.1 <8.5, 8.2.* , alternatif dipisah ||).
     */
    public static function phpMemenuhiSyarat(string $constraint, ?string $versi = null): bool
    {
        $versi = $versi ?? PHP_VERSION;
        foreach (explode('||', $constraint) as $alternatif) {
            $alternatif = trim(str_replace(',', ' ', $alternatif));
            if ($alternatif === '' || $alternatif === '*') {
                return true;
            }
            $ok = true;
            foreach (preg_split('/\s+/', $alternatif) as $term) {
                if ($term === '') {
                    continue;
                }
                if (! self::phpMemenuhiTerm($term, $versi)) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                return true;
            }
        }

        return false;
    }

    protected static function phpMemenuhiTerm(string $term, string $versi): bool
    {
        if (preg_match('/^(\^|~|>=|<=|>|<|!=|=)?\s*v?(\d+(?:\.\d+){0,2})(?:\.(?:x|\*))?$/i', $term, $m)) {
            $op    = $m[1] ?: '=';
            $batas = $m[2];
            $adaWildcard = (bool) preg_match('/\.(?:x|\*)$/i', $term);
            if ($adaWildcard) {
                $op = '~';
            }
            switch ($op) {
                case '^':
                    $bagian = array_map('intval', explode('.', $batas));
                    $atas   = $bagian[0] > 0
                        ? ($bagian[0] + 1) . '.0.0'
                        : '0.' . (($bagian[1] ?? 0) + 1) . '.0';

                    return version_compare($versi, $batas, '>=') && version_compare($versi, $atas, '<');
                case '~':
                    $bagian = array_map('intval', explode('.', $batas));
                    $atas   = count($bagian) >= 3
                        ? $bagian[0] . '.' . ($bagian[1] + 1) . '.0'
                        : ($bagian[0] + 1) . '.0.0';

                    return version_compare($versi, $batas, '>=') && version_compare($versi, $atas, '<');
                case '=':
                    return version_compare($versi, $batas, '==')
                        || strpos($versi . '.', $batas . '.') === 0;
                default:
                    return version_compare($versi, $batas, $op);
            }
        }
        // Constraint tidak dikenali: jangan anggap terpenuhi.
        return false;
    }

    protected static function ambilSyaratPhpRemote(string $commit): ?string
    {
        $url = sprintf('https://raw.githubusercontent.com/%s/%s/%s/composer.json', self::REPO_OWNER, self::REPO_NAME, $commit);
        $isi = self::unduhTeks($url, 15);
        if ($isi === null) {
            return null;
        }
        $data = json_decode($isi, true);

        return isset($data['require']['php']) ? (string) $data['require']['php'] : null;
    }

    protected static function unduhTeks(string $url, int $timeout): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            curl_setopt($ch, CURLOPT_USERAGENT, 'OpenSID-GitHub-Updater');
            $res  = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200 && is_string($res) && $res !== '') {
                return $res;
            }
        }
        if (ini_get('allow_url_fopen')) {
            $ctx = stream_context_create(['http' => ['header' => "User-Agent: OpenSID-GitHub-Updater\r\n", 'timeout' => $timeout, 'ignore_errors' => true]]);
            $res = @file_get_contents($url, false, $ctx);
            if (is_string($res) && $res !== '') {
                return $res;
            }
        }

        return null;
    }

    /**
     * Jalankan proses update aplikasi.
     *
     * Urutan aman: preflight -> unduh paket commit terpin -> validasi +
     * cek syarat PHP -> backup kode (termasuk vendor) + database ->
     * salin & sinkronkan (hapus berkas lama) -> migrasi.
     * Kegagalan sesudah backup memicu rollback otomatis dan status gagal.
     */
    public static function updateNow(): array
    {
        @set_time_limit(900);
        @ini_set('memory_limit', '512M');

        $log = ['Memulai proses pembaruan aplikasi...'];
        $tempDir = null;
        $backupKode = null;
        $backupDb = null;
        $sudahMenimpa = false;
        $tahapMigrasi = false;

        try {
            self::preflight($log);

            $remote = self::getRemoteCommit(true);
            $log[]  = 'Paket tujuan: commit ' . $remote['short_sha'] . ' (' . trim((string) ($remote['message'] ?? '')) . ')';

            $tempDir = FCPATH . 'desa/upload/cache/updater_' . bin2hex(random_bytes(8)) . '/';
            if (! @mkdir($tempDir, 0755, true)) {
                throw new Exception('Gagal membuat folder sementara updater.');
            }
            $sourceDir = self::unduhDanEkstrak($remote['commit'], $tempDir, $log);

            // Cek syarat PHP paket baru SEBELUM menimpa apa pun.
            $syarat = self::syaratPhpDariPaket($sourceDir);
            if ($syarat !== null) {
                $log[] = "Syarat PHP paket baru: {$syarat}; PHP server: " . PHP_VERSION;
                if (! self::phpMemenuhiSyarat($syarat)) {
                    throw new Exception("PHP server (" . PHP_VERSION . ") tidak memenuhi syarat paket baru ({$syarat}). Pembaruan dibatalkan sebelum menimpa berkas; naikkan versi PHP hosting terlebih dahulu.");
                }
            }

            self::cekRuangDiskUntuk($sourceDir, $log);

            $backupKode = self::backupKode($log);
            $backupDb   = self::backupDatabase($log);

            $log[] = 'Menyalin berkas sistem ke direktori aplikasi...';
            $sudahMenimpa = true;
            $gagal = [];
            $copiedCount = self::copyDirectoryRecursive($sourceDir, FCPATH, $gagal);
            $log[] = "Berhasil memperbarui {$copiedCount} berkas sistem.";
            if ($gagal) {
                throw new Exception('Sebagian berkas gagal disalin (' . count($gagal) . '): ' . implode(', ', array_slice($gagal, 0, 10)));
            }

            $terhapus = self::hapusBerkasLama($sourceDir, $log);
            $log[] = "Sinkronisasi: {$terhapus} berkas lama yang tidak ada di paket baru dihapus.";

            $tahapMigrasi = true;
            self::jalankanMigrasi($log);

            @file_put_contents(self::getVersionFilePath(), json_encode($remote, JSON_PRETTY_PRINT));
            self::clearAppCache();
            $log[] = 'Pembaruan selesai sepenuhnya!';

            return [
                'status'  => true,
                'method'  => 'zip',
                'message' => 'Aplikasi berhasil diperbarui ke commit ' . $remote['short_sha'] . '.',
                'log'     => $log,
            ];
        } catch (Throwable $e) {
            $log[] = 'GAGAL: ' . $e->getMessage();
            if ($sudahMenimpa && $backupKode) {
                try {
                    self::rollbackKode($backupKode, $log);
                    if ($tahapMigrasi && $backupDb) {
                        self::rollbackDatabase($backupDb, $log);
                    }
                    $log[] = 'Rollback selesai; aplikasi kembali ke versi sebelum update.';
                } catch (Throwable $re) {
                    $log[] = 'Rollback otomatis GAGAL: ' . $re->getMessage()
                        . ' Pulihkan manual dari backup: ' . basename((string) $backupKode)
                        . ($backupDb ? ' dan ' . basename($backupDb) : '')
                        . ' di desa/upload/backup-updater/.';
                }
            }

            return [
                'status'  => false,
                'method'  => 'zip',
                'message' => $e->getMessage(),
                'log'     => $log,
            ];
        } finally {
            if ($tempDir) {
                self::removeDir($tempDir);
            }
        }
    }

    protected static function preflight(array &$log): void
    {
        $kurang = [];
        if (! class_exists('ZipArchive')) {
            $kurang[] = 'zip';
        }
        if (! function_exists('curl_init') && ! ini_get('allow_url_fopen')) {
            $kurang[] = 'curl (atau allow_url_fopen)';
        }
        if ($kurang) {
            throw new Exception('Ekstensi PHP yang dibutuhkan updater belum aktif: ' . implode(', ', $kurang) . '. Aktifkan di hosting lalu coba lagi.');
        }
        $bebas = @disk_free_space(FCPATH);
        if ($bebas !== false) {
            $log[] = 'Ruang disk bebas: ' . round($bebas / 1048576) . ' MB.';
            if ($bebas < 256 * 1048576) {
                throw new Exception('Ruang disk bebas kurang dari 256 MB; bersihkan backup/unggahan lama sebelum update.');
            }
        }
        if (! is_writable(FCPATH)) {
            throw new Exception('Folder aplikasi tidak dapat ditulis oleh PHP; periksa izin folder.');
        }
    }

    protected static function cekRuangDiskUntuk(string $sourceDir, array &$log): void
    {
        $bebas = @disk_free_space(FCPATH);
        if ($bebas === false) {
            return;
        }
        // Perkiraan kebutuhan: ekstrak paket (sudah ada) + backup kode lama
        // seukuran paket + ruang salin. Ambil 2x ukuran paket sebagai batas.
        $ukuranPaket = self::ukuranFolder($sourceDir);
        $butuh = $ukuranPaket * 2;
        $log[] = 'Perkiraan kebutuhan ruang update: ' . round($butuh / 1048576) . ' MB.';
        if ($bebas < $butuh) {
            throw new Exception('Ruang disk bebas (' . round($bebas / 1048576) . ' MB) tidak cukup untuk backup + update (butuh sekitar ' . round($butuh / 1048576) . ' MB). Bersihkan backup lama terlebih dahulu.');
        }
    }

    protected static function ukuranFolder(string $dir): int
    {
        $total = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) {
                $total += $f->getSize();
            }
        }

        return $total;
    }

    protected static function unduhDanEkstrak(string $commit, string $tempDir, array &$log): string
    {
        $zipFile = $tempDir . 'update.zip';
        // Terpin ke commit yang dicek, bukan ujung branch yang bisa berubah.
        $zipUrl = sprintf('https://codeload.github.com/%s/%s/zip/%s', self::REPO_OWNER, self::REPO_NAME, $commit);

        $log[] = 'Mengunduh paket pembaruan dari GitHub...';
        $fp = fopen($zipFile, 'w+');
        if (! $fp) {
            throw new Exception('Gagal membuat berkas unduhan zip.');
        }
        if (function_exists('curl_init')) {
            $ch = curl_init($zipUrl);
            curl_setopt($ch, CURLOPT_TIMEOUT, 300);
            curl_setopt($ch, CURLOPT_FILE, $fp);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'OpenSID-GitHub-Updater');
            $downloaded = curl_exec($ch);
            $httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        } else {
            $isi = self::unduhTeks($zipUrl, 300);
            $downloaded = $isi !== null && fwrite($fp, $isi) !== false;
            $httpCode = $downloaded ? 200 : 0;
        }
        fclose($fp);

        if (! $downloaded || $httpCode !== 200 || ! is_file($zipFile) || filesize($zipFile) < 1000) {
            throw new Exception('Gagal mengunduh berkas zip dari GitHub (HTTP ' . $httpCode . ').');
        }
        $log[] = 'Paket berhasil diunduh (' . round(filesize($zipFile) / 1048576, 2) . ' MB). Mengekstrak berkas...';

        $zip = new ZipArchive();
        if ($zip->open($zipFile) !== true) {
            throw new Exception('Berkas zip pembaruan rusak atau tidak dapat dibuka.');
        }
        $adaInti = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (strpos($nama, '../') !== false || strpos($nama, '/') === 0) {
                $zip->close();
                throw new Exception('Paket pembaruan berisi path tidak aman; dibatalkan.');
            }
            if (preg_match('#(^|/)index\.php$#', $nama)) {
                $adaInti = true;
            }
        }
        if (! $adaInti) {
            $zip->close();
            throw new Exception('Paket pembaruan tidak berisi berkas inti aplikasi; dibatalkan.');
        }
        $extractPath = $tempDir . 'extracted/';
        @mkdir($extractPath, 0755, true);
        if (! $zip->extractTo($extractPath)) {
            $zip->close();
            throw new Exception('Gagal mengekstrak paket pembaruan.');
        }
        $zip->close();
        @unlink($zipFile);

        $subDirs = glob($extractPath . '*', GLOB_ONLYDIR);

        return ! empty($subDirs) ? $subDirs[0] . '/' : $extractPath;
    }

    protected static function syaratPhpDariPaket(string $sourceDir): ?string
    {
        $file = $sourceDir . 'composer.json';
        if (! is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);

        return isset($data['require']['php']) ? (string) $data['require']['php'] : null;
    }

    protected static function folderBackup(): string
    {
        $dir = FCPATH . 'desa/upload/backup-updater/';
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true)) {
            throw new Exception('Gagal membuat folder backup updater.');
        }
        // Perlindungan Apache/LiteSpeed; nginx mengabaikan .htaccess, jadi
        // README mewajibkan aturan deny nginx untuk folder ini.
        if (! file_exists($dir . '.htaccess')) {
            @file_put_contents($dir . '.htaccess', "Require all denied\nDeny from all\n");
        }
        if (! file_exists($dir . 'index.html')) {
            @file_put_contents($dir . 'index.html', '');
        }

        return $dir;
    }

    /**
     * Cadangkan kode aplikasi saat ini TERMASUK vendor/; update dibatalkan
     * bila gagal. Data unggahan/cache tidak ikut (tidak ditimpa updater).
     */
    protected static function backupKode(array &$log): string
    {
        $dir  = self::folderBackup();
        $file = $dir . 'sebelum-update-' . date('Ymd-His') . '-' . bin2hex(random_bytes(16)) . '.zip';
        $zip  = new ZipArchive();
        if ($zip->open($file, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new Exception('Gagal membuat berkas backup sebelum update.');
        }
        $lewati = ['desa/upload/', 'desa/cache/', 'donjo-app/cache/', '.git/'];
        $jumlah = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(FCPATH, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $berkas) {
            if (! $berkas->isFile()) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($berkas->getPathname(), strlen(FCPATH)));
            foreach ($lewati as $prefix) {
                if (strpos($rel, $prefix) === 0) {
                    continue 2;
                }
            }
            $zip->addFile($berkas->getPathname(), $rel);
            $jumlah++;
        }
        if ($jumlah === 0 || ! $zip->close() || ! is_file($file) || filesize($file) === 0) {
            @unlink($file);
            throw new Exception('Backup kode sebelum update gagal; pembaruan dibatalkan.');
        }
        $log[] = 'Backup kode (termasuk vendor): ' . basename($file) . ' (' . round(filesize($file) / 1048576, 1) . ' MB)';

        return $file;
    }

    /**
     * Cadangkan database sebelum migrasi; update dibatalkan bila gagal.
     */
    protected static function backupDatabase(array &$log): string
    {
        $dir  = self::folderBackup();
        $file = $dir . 'database-sebelum-update-' . date('Ymd-His') . '-' . bin2hex(random_bytes(16)) . '.sql';
        try {
            $CI = &get_instance();
            $CI->load->dbutil();
            $dump = $CI->dbutil->backup(['format' => 'txt', 'add_drop' => true, 'add_insert' => true]);
        } catch (Throwable $e) {
            throw new Exception('Backup database sebelum update gagal: ' . $e->getMessage() . '; pembaruan dibatalkan.');
        }
        if (! is_string($dump) || strlen($dump) < 100 || @file_put_contents($file, $dump) === false) {
            @unlink($file);
            throw new Exception('Backup database sebelum update kosong/gagal ditulis; pembaruan dibatalkan.');
        }
        $log[] = 'Backup database: ' . basename($file) . ' (' . round(filesize($file) / 1048576, 1) . ' MB)';

        return $file;
    }

    /**
     * Migrasi database; kegagalan adalah kegagalan update (bukan sekadar log).
     */
    protected static function jalankanMigrasi(array &$log): void
    {
        $log[] = 'Memeriksa dan menjalankan pembaruan skema database...';
        $CI = &get_instance();
        $CI->load->model('database_model');
        // Jalur migrasi aplikasi yang sebenarnya (metode upgrade() tidak ada).
        if (! method_exists($CI->database_model, 'cek_migrasi')) {
            throw new Exception('Metode migrasi database tidak ditemukan; skema tidak dapat diperbarui.');
        }
        $CI->database_model->cek_migrasi();
        $dbError = method_exists($CI->db, 'error') ? $CI->db->error() : [];
        if (! empty($dbError['code'])) {
            throw new Exception('Pembaruan skema database gagal: ' . ($dbError['message'] ?? 'error database') . '; periksa log migrasi.');
        }
        $log[] = 'Pembaruan skema database selesai.';
    }

    protected static function rollbackKode(string $backupKode, array &$log): void
    {
        $log[] = 'Rollback kode dari backup...';
        $zip = new ZipArchive();
        if ($zip->open($backupKode) !== true) {
            throw new Exception('Backup kode tidak dapat dibuka untuk rollback.');
        }
        $manifest = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (strpos($nama, '../') !== false || strpos($nama, '/') === 0) {
                $zip->close();
                throw new Exception('Backup kode berisi path tidak aman.');
            }
            $manifest[$nama] = true;
        }
        // Hapus berkas baru yang tidak ada di backup, lalu ekstrak backup.
        self::hapusTidakDiManifest($manifest, $log);
        if (! $zip->extractTo(FCPATH)) {
            $zip->close();
            throw new Exception('Ekstrak backup kode untuk rollback gagal.');
        }
        $zip->close();
        $log[] = 'Rollback kode selesai.';
    }

    protected static function rollbackDatabase(string $backupDb, array &$log): void
    {
        $log[] = 'Rollback database dari backup...';
        $sql = @file_get_contents($backupDb);
        if ($sql === false || strlen($sql) < 100) {
            throw new Exception('Backup database tidak dapat dibaca untuk rollback.');
        }
        $CI = &get_instance();
        $conn = $CI->db->conn_id ?? null;
        if (! $conn instanceof \mysqli) {
            throw new Exception('Koneksi database bukan mysqli; pulihkan database manual dari ' . basename($backupDb) . '.');
        }
        if (! $conn->multi_query($sql)) {
            throw new Exception('Rollback database gagal: ' . $conn->error);
        }
        do {
            if ($res = $conn->store_result()) {
                $res->free();
            }
        } while ($conn->more_results() && $conn->next_result());
        if ($conn->errno) {
            throw new Exception('Rollback database gagal: ' . $conn->error);
        }
        $log[] = 'Rollback database selesai.';
    }

    /**
     * Hapus berkas di folder sistem yang tidak ada lagi di paket baru.
     * Hanya folder tingkat atas yang ada di paket; desa/ dan berkas root
     * tidak pernah dihapus (data & berkas verifikasi pemilik aman).
     */
    protected static function hapusBerkasLama(string $sourceDir, array &$log): int
    {
        $manifest = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($sourceDir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) {
                $manifest[str_replace('\\', '/', substr($f->getPathname(), strlen($sourceDir)))] = true;
            }
        }

        return self::hapusTidakDiManifest($manifest, $log);
    }

    protected static function hapusTidakDiManifest(array $manifest, array &$log): int
    {
        $folderSistem = [];
        foreach (array_keys($manifest) as $rel) {
            $pos = strpos($rel, '/');
            if ($pos !== false) {
                $folderSistem[substr($rel, 0, $pos)] = true;
            }
        }
        unset($folderSistem['desa']);

        $terhapus = 0;
        foreach (array_keys($folderSistem) as $folder) {
            $basis = FCPATH . $folder . '/';
            if (! is_dir($basis)) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($basis, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($it as $f) {
                $rel = str_replace('\\', '/', substr($f->getPathname(), strlen(FCPATH)));
                if (self::dilindungi($rel)) {
                    continue;
                }
                if ($f->isDir()) {
                    @rmdir($f->getPathname()); // hanya berhasil bila kosong
                } elseif (! isset($manifest[$rel])) {
                    if (@unlink($f->getPathname())) {
                        $terhapus++;
                    } else {
                        $log[] = 'Gagal menghapus berkas lama: ' . $rel;
                    }
                }
            }
        }

        return $terhapus;
    }

    protected static function dilindungi(string $rel): bool
    {
        foreach (['desa/config', 'desa/upload', 'desa/arsip', 'desa/dokumen', 'desa/cache', 'donjo-app/cache', '.env', '.git'] as $p) {
            if ($rel === $p || strpos($rel, $p . '/') === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Salin berkas secara rekursif dengan proteksi folder penting
     */
    protected static function copyDirectoryRecursive(string $source, string $dest, array &$gagal = []): int
    {
        $count = 0;
        $dir = opendir($source);
        if (! $dir) {
            return 0;
        }
        while (($file = readdir($dir)) !== false) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $srcFile  = $source . $file;
            $destFile = $dest . $file;
            $relPath  = trim(str_replace([FCPATH, '\\'], ['', '/'], $destFile), '/');
            if (self::dilindungi($relPath)) {
                continue;
            }
            if (is_dir($srcFile)) {
                if (! is_dir($destFile)) {
                    @mkdir($destFile, 0755, true);
                }
                $count += self::copyDirectoryRecursive($srcFile . '/', $destFile . '/', $gagal);
            } else {
                if (@copy($srcFile, $destFile)) {
                    $count++;
                } else {
                    $gagal[] = $relPath;
                }
            }
        }
        closedir($dir);

        return $count;
    }

    protected static function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? self::removeDir($path) : @unlink($path);
        }
        @rmdir($dir);
    }

    public static function clearAppCache(): void
    {
        $cacheDirs = [
            FCPATH . 'desa/upload/cache/',
            FCPATH . 'donjo-app/cache/',
        ];
        foreach ($cacheDirs as $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            foreach (glob($dir . '*') ?: [] as $f) {
                if (is_file($f) && basename($f) !== 'index.html' && basename($f) !== '.htaccess') {
                    @unlink($f);
                }
            }
        }
    }
}
