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
        // Kompatibilitas pemanggil lama: jalankan potongan bertahap sampai
        // selesai dalam proses ini. Modal admin memakai prosesTahap()
        // langsung agar tidak ada request panjang.
        $log = [];
        $token = null;
        do {
            $hasil = self::prosesTahap($token);
            $token = $hasil['token'] ?? $token;
            $log = array_merge($log, $hasil['log'] ?? []);
            if (! empty($hasil['sibuk'])) {
                return ['status' => false, 'method' => 'zip', 'message' => $hasil['message'], 'log' => $log];
            }
        } while (empty($hasil['selesai']));

        return ['status' => (bool) $hasil['status'], 'method' => 'zip',
            'message' => $hasil['message'], 'log' => $log];
    }

    /**
     * Update bertahap: tiap panggilan menjalankan satu potong pekerjaan
     * (anggaran waktu ~40 detik) lalu menyimpan state, sehingga tidak ada
     * request panjang yang diputus proxy/CDN (mis. Cloudflare 524 ~100 dtk).
     * Modal memanggil berurutan dengan token proses; klik ganda/tab lain
     * tanpa token ditolak, dan proses yang terputus bisa dilanjutkan.
     */
    public static function prosesTahap(?string $token = null): array
    {
        @set_time_limit(120);
        @ini_set('memory_limit', '512M');
        $mulai = microtime(true);
        $logBaru = [];

        $kunci = self::ambilKunci();
        if ($kunci === null) {
            return ['status' => false, 'sibuk' => true, 'selesai' => false,
                'message' => 'Proses pembaruan lain sedang berjalan; tunggu sebentar lalu coba lagi.', 'log' => []];
        }

        try {
            $state = self::bacaState();
            $aktif = $state && ($state['status'] ?? '') === 'berjalan'
                && (time() - (int) ($state['heartbeat'] ?? 0)) < 900;

            if (! $aktif) {
                $state = self::mulaiProses($logBaru);
            } elseif (empty($token) || ! hash_equals((string) $state['token'], (string) $token)) {
                return ['status' => false, 'sibuk' => true, 'selesai' => false,
                    'message' => 'Pembaruan sedang berjalan di tab/sesi lain. Tunggu sampai selesai, atau tunggu 15 menit untuk mengambil alih proses yang macet.',
                    'log' => [], 'tahap' => $state['tahap'] ?? null];
            }

            self::jalankanPotongan($state, $logBaru, $mulai);
            $state['heartbeat'] = time();
            self::tulisState($state);
            self::catatLog($logBaru);

            $selesai = in_array($state['status'], ['selesai', 'gagal'], true);

            return [
                'status'  => $state['status'] !== 'gagal',
                'selesai' => $selesai,
                'token'   => $state['token'],
                'tahap'   => $state['tahap'],
                'persen'  => self::persenKemajuan($state),
                'message' => $state['pesan'] ?? '',
                'log'     => $logBaru,
            ];
        } catch (Throwable $e) {
            $logBaru[] = 'GAGAL: ' . $e->getMessage();
            self::catatLog($logBaru);
            $state = self::bacaState() ?? ['token' => $token ?? '', 'tahap' => 'gagal'];
            // Kegagalan sesudah menimpa berkas: rollback bertahap juga.
            if (! empty($state['sudah_menimpa']) && ! empty($state['backup_kode_parts'])) {
                $state['status'] = 'berjalan';
                $state['tahap'] = 'rollback_kode';
                $state['indeks'] = 0;
                $state['pesan'] = 'Pembaruan gagal: ' . $e->getMessage() . ' Rollback otomatis berjalan...';
                $state['heartbeat'] = time();
                self::tulisState($state);

                return ['status' => false, 'selesai' => false, 'token' => $state['token'],
                    'tahap' => 'rollback_kode', 'persen' => self::persenKemajuan($state),
                    'message' => $state['pesan'], 'log' => $logBaru];
            }
            $state['status'] = 'gagal';
            $state['pesan'] = $e->getMessage();
            $state['heartbeat'] = time();
            if (! empty($state['temp_dir'])) {
                self::removeDir($state['temp_dir']);
            }
            self::tulisState($state);

            return ['status' => false, 'selesai' => true, 'token' => $state['token'] ?? '',
                'tahap' => 'gagal', 'persen' => 100, 'message' => $e->getMessage(), 'log' => $logBaru];
        } finally {
            self::lepasKunci($kunci);
        }
    }

    protected static function mulaiProses(array &$log): array
    {
        self::preflight($log);
        $remote = self::getRemoteCommit(true);
        $log[] = 'Memulai pembaruan bertahap ke commit ' . $remote['short_sha']
            . ' (' . trim((string) ($remote['message'] ?? '')) . ')';
        $tempDir = FCPATH . 'desa/upload/cache/updater_' . bin2hex(random_bytes(8)) . '/';
        if (! @mkdir($tempDir, 0755, true)) {
            throw new Exception('Gagal membuat folder sementara updater.');
        }
        $state = [
            'token' => bin2hex(random_bytes(16)),
            'status' => 'berjalan',
            'tahap' => 'unduh',
            'indeks' => 0,
            'remote' => $remote,
            'temp_dir' => $tempDir,
            'source_dir' => null,
            'ukuran_zip' => self::ukuranPaketRemote($remote['commit']),
            'backup_kode_parts' => [],
            'backup_db' => null,
            'sudah_menimpa' => false,
            'tahap_migrasi' => false,
            'pesan' => 'Mengunduh paket pembaruan...',
            'heartbeat' => time(),
            'mulai' => date('Y-m-d H:i:s'),
        ];
        self::tulisState($state);

        return $state;
    }

    protected static function jalankanPotongan(array &$state, array &$log, float $mulai): void
    {
        $anggaran = 40; // detik per request, jauh di bawah batas proxy ~100 dtk
        switch ($state['tahap']) {
            case 'unduh':
                self::potonganUnduh($state, $log, $mulai, $anggaran);
                break;
            case 'ekstrak':
                self::potonganEkstrak($state, $log, $mulai, $anggaran);
                break;
            case 'backup_kode':
                self::potonganBackupKode($state, $log, $mulai, $anggaran);
                break;
            case 'backup_db':
                $state['backup_db'] = self::backupDatabase($log);
                $state['tahap'] = 'salin';
                $state['indeks'] = 0;
                $state['pesan'] = 'Menyalin berkas baru...';
                break;
            case 'salin':
                self::potonganSalin($state, $log, $mulai, $anggaran);
                break;
            case 'sinkron':
                $terhapus = self::hapusBerkasLama($state['source_dir'], $log);
                $log[] = "Sinkronisasi: {$terhapus} berkas lama dihapus.";
                $state['tahap'] = 'migrasi';
                $state['pesan'] = 'Memigrasi database...';
                break;
            case 'migrasi':
                $state['tahap_migrasi'] = true;
                self::jalankanMigrasi($log);
                @file_put_contents(self::getVersionFilePath(), json_encode($state['remote'], JSON_PRETTY_PRINT));
                self::clearAppCache();
                self::removeDir($state['temp_dir']);
                $state['status'] = 'selesai';
                $state['tahap'] = 'selesai';
                $state['pesan'] = 'Aplikasi berhasil diperbarui ke commit ' . $state['remote']['short_sha'] . '.';
                $log[] = 'Pembaruan selesai sepenuhnya!';
                break;
            case 'rollback_kode':
                self::potonganRollbackKode($state, $log, $mulai, $anggaran);
                break;
            case 'rollback_db':
                if (! empty($state['tahap_migrasi']) && ! empty($state['backup_db'])) {
                    try {
                        self::rollbackDatabase($state['backup_db'], $log);
                    } catch (Throwable $e) {
                        $log[] = 'Rollback database GAGAL: ' . $e->getMessage()
                            . ' Pulihkan manual dari ' . basename($state['backup_db']) . ' di desa/upload/backup-updater/.';
                    }
                }
                self::removeDir($state['temp_dir']);
                $state['status'] = 'gagal';
                $state['tahap'] = 'gagal';
                $log[] = 'Rollback selesai; aplikasi kembali ke versi sebelum update.';
                break;
            default:
                throw new Exception('Tahap pembaruan tidak dikenal: ' . $state['tahap']);
        }
    }

    protected static function ukuranPaketRemote(string $commit): ?int
    {
        if (! function_exists('curl_init')) {
            return null;
        }
        $url = sprintf('https://codeload.github.com/%s/%s/zip/%s', self::REPO_OWNER, self::REPO_NAME, $commit);
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 20, CURLOPT_USERAGENT => 'OpenSID-GitHub-Updater']);
        curl_exec($ch);
        $ukuran = (int) curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
        $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($kode === 200 && $ukuran > 1000) ? $ukuran : null;
    }

    protected static function potonganUnduh(array &$state, array &$log, float $mulai, int $anggaran): void
    {
        $zipFile = $state['temp_dir'] . 'update.zip';
        $sudah = is_file($zipFile) ? (int) filesize($zipFile) : 0;
        $total = $state['ukuran_zip'] ?? null;
        if ($total && $sudah >= $total) {
            $state['tahap'] = 'ekstrak';
            $state['indeks'] = 0;
            $state['pesan'] = 'Mengekstrak paket...';
            $log[] = 'Paket terunduh penuh (' . round($sudah / 1048576, 2) . ' MB).';

            return;
        }
        $url = sprintf('https://codeload.github.com/%s/%s/zip/%s', self::REPO_OWNER, self::REPO_NAME, $state['remote']['commit']);
        $fp = fopen($zipFile, $sudah > 0 ? 'ab' : 'wb');
        if (! $fp) {
            throw new Exception('Gagal membuat berkas unduhan zip.');
        }
        $statusHttp = 0;
        $abaikan = false;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => max(10, $anggaran - (int) (microtime(true) - $mulai)),
            CURLOPT_USERAGENT => 'OpenSID-GitHub-Updater',
            CURLOPT_HEADERFUNCTION => static function ($ch, $header) use (&$statusHttp) {
                if (preg_match('#^HTTP/\S+ (\d+)#', $header, $m)) {
                    $statusHttp = (int) $m[1];
                }

                return strlen($header);
            },
            CURLOPT_WRITEFUNCTION => static function ($ch, $data) use ($fp, $sudah, &$statusHttp, &$abaikan) {
                // Server mengabaikan Range (200 padahal minta lanjutan):
                // jangan tempel ke berkas lama, batalkan dan mulai ulang.
                if ($sudah > 0 && $statusHttp === 200) {
                    $abaikan = true;

                    return 0;
                }

                return fwrite($fp, $data);
            },
        ]);
        if ($sudah > 0) {
            curl_setopt($ch, CURLOPT_RESUME_FROM, $sudah);
        }
        curl_exec($ch);
        $errno = curl_errno($ch);
        curl_close($ch);
        fclose($fp);

        if ($abaikan) {
            @unlink($zipFile);
            $log[] = 'Server unduhan tidak mendukung lanjutan; unduhan diulang dari awal pada potongan berikutnya.';

            return;
        }
        $sekarang = is_file($zipFile) ? (int) filesize($zipFile) : 0;
        if ($total === null && $errno === 0 && $statusHttp === 200) {
            $total = $sekarang;
            $state['ukuran_zip'] = $total;
        }
        if ($sekarang <= $sudah && $errno !== 0) {
            throw new Exception('Unduhan paket terputus tanpa kemajuan (curl ' . $errno . '). Periksa koneksi server lalu coba lagi; unduhan akan dilanjutkan.');
        }
        $state['pesan'] = 'Mengunduh paket pembaruan'
            . ($total ? ' (' . round($sekarang / 1048576, 1) . ' / ' . round($total / 1048576, 1) . ' MB)' : '')
            . '...';
        if ($total && $sekarang >= $total) {
            $state['tahap'] = 'ekstrak';
            $state['indeks'] = 0;
            $state['pesan'] = 'Mengekstrak paket...';
            $log[] = 'Paket berhasil diunduh (' . round($sekarang / 1048576, 2) . ' MB).';
        }
    }

    protected static function potonganEkstrak(array &$state, array &$log, float $mulai, int $anggaran): void
    {
        $zipFile = $state['temp_dir'] . 'update.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipFile) !== true) {
            throw new Exception('Berkas zip pembaruan rusak atau tidak dapat dibuka.');
        }
        if ((int) $state['indeks'] === 0) {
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
            $state['total_entri'] = $zip->numFiles;
        }
        $extractPath = $state['temp_dir'] . 'extracted/';
        @mkdir($extractPath, 0755, true);
        $i = (int) $state['indeks'];
        while ($i < $zip->numFiles && (microtime(true) - $mulai) < $anggaran) {
            $nama = $zip->getNameIndex($i);
            if ($nama !== false && ! $zip->extractTo($extractPath, $nama)) {
                $zip->close();
                throw new Exception('Gagal mengekstrak berkas paket: ' . $nama);
            }
            $i++;
        }
        $state['indeks'] = $i;
        $zip->close();
        $state['pesan'] = 'Mengekstrak paket (' . $i . ' / ' . $state['total_entri'] . ' berkas)...';
        if ($i >= (int) $state['total_entri']) {
            @unlink($zipFile);
            $subDirs = glob($extractPath . '*', GLOB_ONLYDIR);
            $state['source_dir'] = ! empty($subDirs) ? $subDirs[0] . '/' : $extractPath;
            $syarat = self::syaratPhpDariPaket($state['source_dir']);
            if ($syarat !== null) {
                $log[] = "Syarat PHP paket baru: {$syarat}; PHP server: " . PHP_VERSION;
                if (! self::phpMemenuhiSyarat($syarat)) {
                    throw new Exception('PHP server (' . PHP_VERSION . ") tidak memenuhi syarat paket baru ({$syarat}). Pembaruan dibatalkan sebelum menimpa berkas; naikkan versi PHP hosting terlebih dahulu.");
                }
            }
            self::cekRuangDiskUntuk($state['source_dir'], $log);
            $state['tahap'] = 'backup_kode';
            $state['indeks'] = 0;
            $state['pesan'] = 'Mencadangkan kode lama...';
            $log[] = 'Ekstrak selesai; mulai backup kode lama.';
        }
    }

    /** Daftar berkas relatif di bawah $basis, lewati prefix tertentu. */
    protected static function daftarBerkas(string $basis, array $lewatiPrefix = []): array
    {
        $hasil = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($basis, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (! $f->isFile()) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($basis)));
            foreach ($lewatiPrefix as $prefix) {
                if (strpos($rel, $prefix) === 0) {
                    continue 2;
                }
            }
            $hasil[] = $rel;
        }
        sort($hasil);

        return $hasil;
    }

    protected static function potonganBackupKode(array &$state, array &$log, float $mulai, int $anggaran): void
    {
        $manifestFile = $state['temp_dir'] . 'manifest-backup.json';
        if (! is_file($manifestFile)) {
            $daftar = self::daftarBerkas(FCPATH, ['desa/upload/', 'desa/cache/', 'donjo-app/cache/', '.git/']);
            file_put_contents($manifestFile, json_encode($daftar));
            $state['total_backup'] = count($daftar);
            $state['cap_backup'] = date('Ymd-His') . '-' . bin2hex(random_bytes(8));
        }
        $daftar = json_decode((string) file_get_contents($manifestFile), true) ?: [];
        $i = (int) $state['indeks'];
        $dir = self::folderBackup();
        $part = $dir . 'sebelum-update-' . $state['cap_backup'] . '-part' . (count($state['backup_kode_parts']) + 1) . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($part, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new Exception('Gagal membuat berkas backup sebelum update.');
        }
        $jumlah = 0;
        while ($i < count($daftar) && (microtime(true) - $mulai) < $anggaran) {
            $rel = $daftar[$i];
            if (is_file(FCPATH . $rel)) {
                $zip->addFile(FCPATH . $rel, $rel);
                $jumlah++;
            }
            $i++;
            // addFile menunda kompresi sampai close(); batasi ukuran potongan
            // agar close() tidak melewati anggaran waktu.
            if ($jumlah >= 300) {
                break;
            }
        }
        if ($jumlah === 0 && $i < count($daftar)) {
            $zip->close();
            @unlink($part);
            throw new Exception('Backup kode tidak membuat kemajuan; pembaruan dibatalkan.');
        }
        if (! $zip->close() || ($jumlah > 0 && (! is_file($part) || filesize($part) === 0))) {
            @unlink($part);
            throw new Exception('Backup kode sebelum update gagal; pembaruan dibatalkan.');
        }
        if ($jumlah > 0) {
            $state['backup_kode_parts'][] = $part;
        } else {
            @unlink($part);
        }
        $state['indeks'] = $i;
        $state['pesan'] = 'Mencadangkan kode lama (' . $i . ' / ' . count($daftar) . ' berkas)...';
        if ($i >= count($daftar)) {
            $log[] = 'Backup kode selesai dalam ' . count($state['backup_kode_parts']) . ' bagian zip.';
            $state['tahap'] = 'backup_db';
            $state['indeks'] = 0;
            $state['pesan'] = 'Mencadangkan database...';
        }
    }

    protected static function potonganSalin(array &$state, array &$log, float $mulai, int $anggaran): void
    {
        $manifestFile = $state['temp_dir'] . 'manifest-salin.json';
        if (! is_file($manifestFile)) {
            $daftar = array_values(array_filter(
                self::daftarBerkas($state['source_dir']),
                static fn ($rel) => ! self::dilindungi($rel)
            ));
            file_put_contents($manifestFile, json_encode($daftar));
            $state['total_salin'] = count($daftar);
            $state['gagal_salin'] = [];
        }
        $daftar = json_decode((string) file_get_contents($manifestFile), true) ?: [];
        $i = (int) $state['indeks'];
        $state['sudah_menimpa'] = true;
        while ($i < count($daftar) && (microtime(true) - $mulai) < $anggaran) {
            $rel = $daftar[$i];
            $tujuan = FCPATH . $rel;
            $folder = dirname($tujuan);
            if (! is_dir($folder)) {
                @mkdir($folder, 0755, true);
            }
            if (! @copy($state['source_dir'] . $rel, $tujuan)) {
                $state['gagal_salin'][] = $rel;
            }
            $i++;
        }
        $state['indeks'] = $i;
        $state['pesan'] = 'Menyalin berkas baru (' . $i . ' / ' . count($daftar) . ')...';
        if ($i >= count($daftar)) {
            if (! empty($state['gagal_salin'])) {
                throw new Exception('Sebagian berkas gagal disalin (' . count($state['gagal_salin']) . '): '
                    . implode(', ', array_slice($state['gagal_salin'], 0, 10)));
            }
            $log[] = 'Berhasil memperbarui ' . count($daftar) . ' berkas sistem.';
            $state['tahap'] = 'sinkron';
            $state['indeks'] = 0;
            $state['pesan'] = 'Membersihkan berkas lama...';
        }
    }

    protected static function potonganRollbackKode(array &$state, array &$log, float $mulai, int $anggaran): void
    {
        $parts = $state['backup_kode_parts'];
        $i = (int) $state['indeks'];
        if ($i === 0) {
            // Hapus berkas baru yang tidak ada di backup, seperti rollback lama.
            $manifest = [];
            foreach ($parts as $part) {
                $zip = new ZipArchive();
                if ($zip->open($part) === true) {
                    for ($j = 0; $j < $zip->numFiles; $j++) {
                        $manifest[str_replace('\\', '/', (string) $zip->getNameIndex($j))] = true;
                    }
                    $zip->close();
                }
            }
            self::hapusTidakDiManifest($manifest, $log);
            $log[] = 'Rollback kode dari ' . count($parts) . ' bagian backup...';
        }
        while ($i < count($parts) && (microtime(true) - $mulai) < $anggaran) {
            $zip = new ZipArchive();
            if ($zip->open($parts[$i]) !== true || ! $zip->extractTo(FCPATH)) {
                throw new Exception('Rollback kode gagal pada bagian ' . basename($parts[$i])
                    . '; pulihkan manual dari desa/upload/backup-updater/.');
            }
            $zip->close();
            $i++;
        }
        $state['indeks'] = $i;
        $state['pesan'] = 'Rollback kode (' . $i . ' / ' . count($parts) . ' bagian)...';
        if ($i >= count($parts)) {
            $state['tahap'] = 'rollback_db';
            $state['indeks'] = 0;
        }
    }

    protected static function persenKemajuan(array $state): int
    {
        $bobot = ['unduh' => [0, 25], 'ekstrak' => [25, 40], 'backup_kode' => [40, 60],
            'backup_db' => [60, 65], 'salin' => [65, 90], 'sinkron' => [90, 93],
            'migrasi' => [93, 100], 'selesai' => [100, 100], 'gagal' => [100, 100],
            'rollback_kode' => [0, 90], 'rollback_db' => [90, 100]];
        [$awal, $akhir] = $bobot[$state['tahap']] ?? [0, 100];
        $rasio = 0.0;
        $total = null;
        if ($state['tahap'] === 'unduh' && ! empty($state['ukuran_zip'])) {
            $zipFile = ($state['temp_dir'] ?? '') . 'update.zip';
            $rasio = is_file($zipFile) ? min(1, filesize($zipFile) / $state['ukuran_zip']) : 0;
        } elseif ($state['tahap'] === 'ekstrak') {
            $total = $state['total_entri'] ?? null;
        } elseif ($state['tahap'] === 'backup_kode') {
            $total = $state['total_backup'] ?? null;
        } elseif ($state['tahap'] === 'salin') {
            $total = $state['total_salin'] ?? null;
        } elseif ($state['tahap'] === 'rollback_kode') {
            $total = count($state['backup_kode_parts'] ?? []);
        }
        if ($total) {
            $rasio = min(1, ((int) ($state['indeks'] ?? 0)) / $total);
        }

        return (int) round($awal + ($akhir - $awal) * $rasio);
    }

    protected static function berkasState(): string
    {
        return self::folderBackup() . 'update-state.json';
    }

    protected static function bacaState(): ?array
    {
        $file = self::berkasState();
        if (! is_file($file)) {
            return null;
        }
        $data = json_decode((string) @file_get_contents($file), true);

        return is_array($data) ? $data : null;
    }

    protected static function tulisState(array $state): void
    {
        @file_put_contents(self::berkasState(), json_encode($state, JSON_PRETTY_PRINT), LOCK_EX);
    }

    /** Kunci proses antar-request; null bila potongan lain sedang berjalan. */
    protected static function ambilKunci()
    {
        $fp = @fopen(self::folderBackup() . 'update.lock', 'c');
        if (! $fp || ! flock($fp, LOCK_EX | LOCK_NB)) {
            if ($fp) {
                fclose($fp);
            }

            return null;
        }

        return $fp;
    }

    protected static function lepasKunci($fp): void
    {
        if ($fp) {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    /** Log persisten updater di folder backup (terlindung .htaccess). */
    protected static function catatLog(array $baris): void
    {
        if (! $baris) {
            return;
        }
        $isi = '';
        foreach ($baris as $b) {
            $isi .= '[' . date('Y-m-d H:i:s') . '] ' . $b . "\n";
        }
        @file_put_contents(self::folderBackup() . 'update.log', $isi, FILE_APPEND | LOCK_EX);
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
