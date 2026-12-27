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

        return [
            'has_update'     => $hasUpdate,
            'local'          => $local,
            'remote'         => $remote,
            'repo'           => self::REPO_OWNER . '/' . self::REPO_NAME,
            'branch'         => self::BRANCH,
        ];
    }

    /**
     * Jalankan proses update aplikasi
     */
    public static function updateNow(): array
    {
        @set_time_limit(600);
        @ini_set('memory_limit', '512M');

        $log = [];
        $log[] = 'Memulai proses pembaruan aplikasi...';
        $backup = self::backupSebelumUpdate($log);

        // 1. Coba update via Git CLI jika tersedia
        $gitDir = FCPATH . '.git';
        if (is_dir($gitDir) && function_exists('shell_exec')) {
            $testGit = @shell_exec('git --version 2>&1');
            if ($testGit && stripos($testGit, 'git version') !== false) {
                $log[] = 'Menggunakan metode Git CLI (cepat)...';
                $pullOutput = @shell_exec('git pull origin ' . escapeshellarg(self::BRANCH) . ' 2>&1');
                $log[] = 'Git: ' . trim((string) $pullOutput);

                if ($pullOutput && (stripos($pullOutput, 'Updating') !== false || stripos($pullOutput, 'Already up to date') !== false || stripos($pullOutput, 'Fast-forward') !== false)) {
                    // Update catatan commit
                    $remote = self::getRemoteCommit();
                    @file_put_contents(self::getVersionFilePath(), json_encode($remote, JSON_PRETTY_PRINT));

                    self::postUpdateTasks($log);

                    return [
                        'status'  => true,
                        'method'  => 'git',
                        'message' => 'Aplikasi berhasil diperbarui via Git ke commit: ' . $remote['short_sha'],
                        'log'     => $log,
                    ];
                }
                $log[] = 'Metode Git CLI tidak dapat menyelesaikan pull, beralih ke metode Pure PHP (Zip Archive)...';
            }
        }

        // 2. Metode Pure PHP (Unduh dan Ekstrak Zip) - Bekerja di semua shared hosting tanpa terminal!
        $log[] = 'Menggunakan metode Pure PHP (Download & Extract Zip)...';
        $tempDir = FCPATH . 'desa/upload/cache/updater_' . time() . '/';
        if (! is_dir($tempDir)) {
            if (! @mkdir($tempDir, 0755, true)) {
                throw new Exception('Gagal membuat folder sementara: ' . $tempDir);
            }
        }

        $zipFile = $tempDir . 'update.zip';
        $zipUrl  = sprintf('https://codeload.github.com/%s/%s/zip/refs/heads/%s', self::REPO_OWNER, self::REPO_NAME, self::BRANCH);

        $log[] = 'Mengunduh paket pembaruan dari GitHub...';
        $fp = fopen($zipFile, 'w+');
        if (! $fp) {
            throw new Exception('Gagal membuat berkas unduhan zip.');
        }

        $ch = curl_init($zipUrl);
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);
        curl_setopt($ch, CURLOPT_FILE, $fp);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'OpenSID-GitHub-Updater');

        $downloaded = curl_exec($ch);
        $httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);

        if (! $downloaded || $httpCode !== 200 || filesize($zipFile) < 1000) {
            self::removeDir($tempDir);
            throw new Exception('Gagal mengunduh berkas zip dari GitHub (HTTP ' . $httpCode . ').');
        }

        $sizeMb = round(filesize($zipFile) / 1024 / 1024, 2);
        $log[]  = "Paket berhasil diunduh ({$sizeMb} MB). Mengekstrak berkas...";

        $zip = new ZipArchive();
        if ($zip->open($zipFile) !== true) {
            self::removeDir($tempDir);
            throw new Exception('Berkas zip pembaruan rusak atau tidak dapat dibuka.');
        }

        $extractPath = $tempDir . 'extracted/';
        if (! is_dir($extractPath)) {
            @mkdir($extractPath, 0755, true);
        }

        $adaInti = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (strpos($nama, '../') !== false || strpos($nama, '/') === 0) {
                $zip->close();
                self::removeDir($tempDir);
                throw new Exception('Paket pembaruan berisi path tidak aman; dibatalkan.');
            }
            if (preg_match('#(^|/)index\.php$#', $nama)) {
                $adaInti = true;
            }
        }
        if (! $adaInti) {
            $zip->close();
            self::removeDir($tempDir);
            throw new Exception('Paket pembaruan tidak berisi berkas inti aplikasi; dibatalkan.');
        }
        if (! $zip->extractTo($extractPath)) {
            $zip->close();
            self::removeDir($tempDir);
            throw new Exception('Gagal mengekstrak paket pembaruan.');
        }
        $zip->close();
        @unlink($zipFile);

        // Cari folder root di dalam zip (misal: OpenSIDOCR-main/)
        $subDirs = glob($extractPath . '*', GLOB_ONLYDIR);
        $sourceDir = ! empty($subDirs) ? $subDirs[0] . '/' : $extractPath;

        $log[] = 'Menyalin berkas sistem ke direktori aplikasi...';
        $gagal       = [];
        $copiedCount = self::copyDirectoryRecursive($sourceDir, FCPATH, $gagal);
        $log[] = "Berhasil memperbarui {$copiedCount} berkas sistem.";
        if ($gagal) {
            $log[] = 'Berkas gagal disalin (' . count($gagal) . '): ' . implode(', ', array_slice($gagal, 0, 10));
            throw new Exception('Sebagian berkas gagal disalin; periksa log dan backup sebelum update.');
        }

        // Hapus folder sementara
        self::removeDir($tempDir);

        // Catat versi commit baru
        try {
            $remote = self::getRemoteCommit();
            @file_put_contents(self::getVersionFilePath(), json_encode($remote, JSON_PRETTY_PRINT));
        } catch (Throwable $e) {
            // Abaikan jika rate limit
        }

        self::postUpdateTasks($log);

        return [
            'status'  => true,
            'method'  => 'zip',
            'message' => 'Aplikasi berhasil diperbarui ke commit terbaru GitHub!',
            'log'     => $log,
        ];
    }

    /**
     * Cadangkan kode aplikasi saat ini; update dibatalkan bila gagal.
     */
    protected static function backupSebelumUpdate(array &$log): string
    {
        $dir = FCPATH . 'desa/upload/backup-updater/';
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true)) {
            throw new Exception('Gagal membuat folder backup updater.');
        }
        if (! file_exists($dir . '.htaccess')) {
            @file_put_contents($dir . '.htaccess', "Require all denied\nDeny from all\n");
        }
        $file = $dir . 'sebelum-update-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.zip';
        $zip  = new ZipArchive();
        if ($zip->open($file, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new Exception('Gagal membuat berkas backup sebelum update.');
        }
        $lewati = ['vendor/', 'desa/upload/', 'desa/cache/', '.git/'];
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
        }
        if (! $zip->close() || ! is_file($file) || filesize($file) < 1000) {
            @unlink($file);
            throw new Exception('Backup sebelum update gagal; pembaruan dibatalkan.');
        }
        $log[] = 'Backup sebelum update: ' . basename($file);

        return $file;
    }

    /**
     * Jalankan tugas pasca-update: migrasi database & bersihkan cache
     */
    protected static function postUpdateTasks(array &$log): void
    {
        $log[] = 'Memeriksa dan menjalankan pembaruan skema database...';
        try {
            $CI = &get_instance();
            $CI->load->model('database_model');
            if (method_exists($CI->database_model, 'upgrade')) {
                $hasil = $CI->database_model->upgrade();
                $log[] = $hasil === false
                    ? 'Pembaruan skema database GAGAL; periksa log migrasi.'
                    : 'Pembaruan skema database selesai.';
            } else {
                $log[] = 'Metode migrasi database tidak ditemukan; skema tidak diperbarui.';
            }
        } catch (Throwable $e) {
            $log[] = 'Migrasi database: ' . $e->getMessage();
        }

        $log[] = 'Membersihkan cache aplikasi...';
        self::clearAppCache();
        $log[] = 'Pembaruan selesai sepenuhnya!';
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

        // Folder dan file yang DILARANG DITIMPA untuk menjaga keutuhan data pengguna
        $protectedPaths = [
            'desa/config',
            'desa/upload',
            'desa/arsip',
            'desa/dokumen',
            '.env',
            '.git',
        ];

        while (($file = readdir($dir)) !== false) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $srcFile  = $source . $file;
            $destFile = $dest . $file;

            // Periksa relatif path terhadap FCPATH
            $relPath = trim(str_replace([FCPATH, '\\'], ['', '/'], $destFile), '/');

            $isProtected = false;
            foreach ($protectedPaths as $p) {
                if ($relPath === $p || strpos($relPath, $p . '/') === 0) {
                    $isProtected = true;
                    break;
                }
            }

            if ($isProtected) {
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

    /**
     * Hapus folder rekursif
     */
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

    /**
     * Bersihkan cache aplikasi
     */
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
            $files = glob($dir . '*');
            foreach ($files as $f) {
                if (is_file($f) && basename($f) !== 'index.html' && basename($f) !== '.htaccess') {
                    @unlink($f);
                }
            }
        }
    }
}
