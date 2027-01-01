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
        self::aturProxyCurl($ch);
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
            self::aturProxyCurl($ch);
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
     * Urutan aman: preflight ruang tulis -> paket delta (hanya berkas
     * berubah antar commit, terverifikasi checksum blob Git) atau zip
     * penuh bila delta tidak aman -> cek syarat PHP -> backup ringan
     * (hanya berkas yang ditimpa/dihapus) + database -> salin &
     * sinkronkan -> migrasi. Kegagalan sesudah menimpa berkas memicu
     * rollback otomatis dan status gagal.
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
                return ['status' => false, 'method' => $hasil['mode'] ?? 'penuh', 'message' => $hasil['message'], 'log' => $log];
            }
        } while (empty($hasil['selesai']));

        return ['status' => (bool) $hasil['status'], 'method' => $hasil['mode'] ?? 'penuh',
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

            if (! $aktif && $state && ($state['status'] ?? '') === 'berjalan'
                && ! empty($state['sudah_menimpa']) && ! empty($state['backup_kode_parts'])) {
                // Proses sebelumnya mati di tengah salin/sinkron (mis. fatal
                // vendor campur versi): jangan mulai update baru di atas
                // kode setengah jadi — rollback dulu dari backup ringan.
                $logBaru[] = 'Proses pembaruan sebelumnya terputus sesudah menimpa berkas; rollback otomatis dijalankan.';
                $state['tahap'] = 'rollback_kode';
                $state['indeks'] = 0;
                $state['pesan'] = 'Rollback otomatis proses terputus...';
            } elseif (! $aktif) {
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
                'mode'    => $state['mode'] ?? 'penuh',
                'persen'  => self::persenKemajuan($state),
                'message' => $state['pesan'] ?? '',
                'log'     => $logBaru,
            ];
        } catch (Throwable $e) {
            $logBaru[] = 'GAGAL: ' . $e->getMessage();
            self::catatLog($logBaru);
            // Pakai state memori: perubahan potongan ini (mis.
            // sudah_menimpa) belum sempat ditulis ke berkas state.
            $state = (isset($state) && is_array($state) && ! empty($state['token']))
                ? $state
                : (self::bacaState() ?? ['token' => $token ?? '', 'tahap' => 'gagal']);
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
            if (empty($state['sudah_menimpa'])) {
                // Belum ada berkas ditimpa: backup parsial tidak
                // diperlukan dan hanya memakan kuota.
                foreach ((array) ($state['backup_kode_parts'] ?? []) as $part) {
                    @unlink($part);
                }
                if (! empty($state['backup_db'])) {
                    @unlink($state['backup_db']);
                }
            }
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
        $lokal  = self::getLocalCommit();
        if (strtolower((string) $lokal['commit']) === strtolower((string) $remote['commit'])) {
            throw new Exception('Aplikasi sudah memakai commit terbaru (' . $remote['short_sha'] . '); tidak ada yang perlu diperbarui.');
        }
        // Syarat PHP dicek sebelum mengunduh apa pun, bukan sesudah ekstrak.
        $syaratPhp = self::ambilSyaratPhpRemote($remote['commit']);
        if ($syaratPhp !== null) {
            $log[] = "Syarat PHP paket baru: {$syaratPhp}; PHP server: " . PHP_VERSION;
            if (! self::phpMemenuhiSyarat($syaratPhp)) {
                throw new Exception('PHP server (' . PHP_VERSION . ") tidak memenuhi syarat paket baru ({$syaratPhp}). Pembaruan dibatalkan sebelum mengunduh/menimpa berkas; naikkan versi PHP hosting terlebih dahulu.");
            }
        }
        $log[] = 'Memulai pembaruan bertahap ke commit ' . $remote['short_sha']
            . ' (' . trim((string) ($remote['message'] ?? '')) . ')';
        $tempDir = FCPATH . 'desa/upload/cache/updater_' . bin2hex(random_bytes(8)) . '/';
        if (! @mkdir($tempDir, 0755, true)) {
            throw new Exception('Gagal membuat folder sementara updater.');
        }
        $state = [
            'token' => bin2hex(random_bytes(16)),
            'status' => 'berjalan',
            'mode' => 'penuh',
            'tahap' => 'unduh',
            'indeks' => 0,
            'remote' => $remote,
            'lokal_commit' => $lokal['commit'],
            'php_required' => $syaratPhp,
            'ukuran_db' => self::perkiraanUkuranDb(),
            'temp_dir' => $tempDir,
            'source_dir' => null,
            'ukuran_zip' => null,
            'backup_kode_parts' => [],
            'backup_ringan' => true,
            'backup_db' => null,
            'sudah_menimpa' => false,
            'tahap_migrasi' => false,
            'pesan' => 'Mengunduh paket pembaruan...',
            'heartbeat' => time(),
            'mulai' => date('Y-m-d H:i:s'),
        ];

        try {
            $rencana = self::rencanaDelta((string) $lokal['commit'], (string) $remote['commit'], $log);
            if ($rencana !== null) {
                // Preflight kuota delta: cadangan berkas lama + dump DB +
                // margin harus muat sebelum unduhan pertama dimulai.
                $butuh = $rencana['ukuran_backup_sumber'] + $state['ukuran_db'] + 16 * 1048576;
                self::cekRuangTulis($butuh, 'paket delta + backup ringan + backup database', $log);
                file_put_contents($tempDir . 'manifest-delta.json', json_encode($rencana));
                $state['mode'] = 'delta';
                $state['tahap'] = 'unduh_delta';
                $state['source_dir'] = $tempDir . 'extracted/';
                @mkdir($state['source_dir'], 0755, true);
                $state['total_delta'] = count($rencana['unduh']);
                $state['ukuran_backup_sumber'] = $rencana['ukuran_backup_sumber'];
                $state['pesan'] = 'Mengunduh ' . count($rencana['unduh']) . ' berkas berubah (delta)...';
                $log[] = 'Mode delta: ' . count($rencana['unduh']) . ' berkas diunduh, '
                    . count($rencana['hapus']) . ' berkas lama dihapus, '
                    . $rencana['dilewati'] . ' berkas terlindungi/root dilewati.';
            } else {
                $state['ukuran_zip'] = self::ukuranPaketRemote($remote['commit']);
                self::cekRuangTulis(self::perkiraanKebutuhanPaketPenuh($state), 'zip penuh + ekstrak + backup + database', $log);
                $log[] = 'Mode paket penuh (zip repo).';
            }
        } catch (Throwable $e) {
            self::removeDir($tempDir);
            throw $e;
        }
        self::tulisState($state);

        return $state;
    }

    protected static function perkiraanKebutuhanPaketPenuh(array $state): int
    {
        $db = (int) ($state['ukuran_db'] ?? 32 * 1048576);
        if (! empty($state['ukuran_zip'])) {
            // Zip + hasil ekstrak + backup ringan + margin.
            return (int) $state['ukuran_zip'] * 4 + $db + 16 * 1048576;
        }

        return 256 * 1048576 + $db;
    }

    protected static function jalankanPotongan(array &$state, array &$log, float $mulai): void
    {
        $anggaran = 40; // detik per request, jauh di bawah batas proxy ~100 dtk
        switch ($state['tahap']) {
            case 'unduh_delta':
                self::potonganUnduhDelta($state, $log, $mulai, $anggaran);
                break;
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
                // Delta: hanya berkas yang dinyatakan terhapus/berpindah
                // nama oleh Compare API. Jangan memakai manifest paket
                // penuh di sini — folder staging delta hanya berisi berkas
                // berubah, sisanya akan ikut terhapus.
                $terhapus = ($state['mode'] ?? 'penuh') === 'delta'
                    ? self::hapusBerkasDelta($state, $log)
                    : self::hapusBerkasLama($state['source_dir'], $log);
                $log[] = "Sinkronisasi: {$terhapus} berkas lama dihapus.";
                // Uji boot di request berikutnya: kode baru baru termuat
                // penuh saat request baru dimulai. Bila fatal, state tetap
                // 'uji_boot' dan pemulihan state macet me-rollback.
                $state['tahap'] = 'uji_boot';
                $state['pesan'] = 'Menguji kode baru...';
                break;
            case 'uji_boot':
                self::ujiBoot($state, $log);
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
                self::bersihkanBackupLama($state, $log);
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
        self::aturProxyCurl($ch);
        curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 20, CURLOPT_USERAGENT => 'OpenSID-GitHub-Updater']);
        curl_exec($ch);
        $ukuran = (int) curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
        $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($kode === 200 && $ukuran > 1000) ? $ukuran : null;
    }

    /**
     * Rencana delta dari GitHub Compare API (commit lokal...commit baru).
     * Mengembalikan null bila delta tidak aman — pemanggil memakai zip
     * penuh. Alasan selalu dicatat di log agar admin tahu kenapa.
     *
     * Tidak aman bila: commit lokal tidak dikenal/bukan SHA penuh, API
     * gagal, riwayat divergen/mundur, daftar berubah mencapai batas 300
     * berkas API (mungkin terpotong), path tidak aman, status berkas
     * tidak dikenal, atau checksum blob tidak tersedia.
     */
    protected static function rencanaDelta(string $lokal, string $remote, array &$log): ?array
    {
        if (! preg_match('/^[0-9a-f]{40}$/i', $lokal)) {
            $log[] = 'Delta dilewati: commit lokal tidak dikenal (' . $lokal . '), memakai zip penuh.';

            return null;
        }
        $url = sprintf(
            'https://api.github.com/repos/%s/%s/compare/%s...%s',
            self::REPO_OWNER,
            self::REPO_NAME,
            rawurlencode(strtolower($lokal)),
            rawurlencode(strtolower($remote))
        );
        $data = self::unduhJsonGithub($url, 20);
        if ($data === null) {
            $log[] = 'Delta dilewati: Compare API GitHub tidak dapat dihubungi, memakai zip penuh.';

            return null;
        }
        if (($data['status'] ?? '') !== 'ahead' || (int) ($data['behind_by'] ?? 0) > 0) {
            $log[] = 'Delta dilewati: riwayat commit lokal tidak lurus ke commit baru (status '
                . ($data['status'] ?? '?') . '), memakai zip penuh.';

            return null;
        }
        $files = $data['files'] ?? null;
        if (! is_array($files) || $files === []) {
            $log[] = 'Delta dilewati: Compare API tidak memberi daftar berkas berubah, memakai zip penuh.';

            return null;
        }
        if (count($files) >= 300) {
            $log[] = 'Delta dilewati: ' . count($files) . ' berkas berubah mencapai batas Compare API (300, daftar mungkin terpotong), memakai zip penuh.';

            return null;
        }

        $unduh = [];
        $hapus = [];
        $dilewati = 0;
        foreach ($files as $f) {
            $rel = str_replace('\\', '/', (string) ($f['filename'] ?? ''));
            $status = (string) ($f['status'] ?? '');
            if (! self::pathAman($rel)) {
                $log[] = 'Delta dilewati: path berkas tidak aman (' . $rel . '), memakai zip penuh.';

                return null;
            }
            if (self::dilindungi($rel)) {
                $dilewati++;
                continue;
            }
            if (in_array($status, ['added', 'modified', 'changed', 'copied', 'renamed'], true)) {
                $sha = strtolower((string) ($f['sha'] ?? ''));
                if (! preg_match('/^[0-9a-f]{40}$/', $sha)) {
                    $log[] = 'Delta dilewati: checksum berkas ' . $rel . ' tidak tersedia, memakai zip penuh.';

                    return null;
                }
                $unduh[$rel] = ['rel' => $rel, 'sha' => $sha];
                if ($status === 'renamed') {
                    $sebelumnya = str_replace('\\', '/', (string) ($f['previous_filename'] ?? ''));
                    if ($sebelumnya !== '' && $sebelumnya !== $rel && self::bolehDihapusDelta($sebelumnya)) {
                        $hapus[$sebelumnya] = true;
                    } elseif ($sebelumnya !== '' && $sebelumnya !== $rel) {
                        $dilewati++;
                    }
                }
            } elseif ($status === 'removed') {
                if (self::bolehDihapusDelta($rel)) {
                    $hapus[$rel] = true;
                } else {
                    // Sama seperti sinkronisasi paket penuh: berkas root
                    // dan desa/ tidak pernah dihapus updater.
                    $dilewati++;
                }
            } else {
                $log[] = 'Delta dilewati: status berkas tidak dikenal (' . $status . ' ' . $rel . '), memakai zip penuh.';

                return null;
            }
        }
        foreach (array_keys($unduh) as $rel) {
            unset($hapus[$rel]);
        }
        if ($unduh === [] && $hapus === []) {
            $log[] = 'Delta dilewati: semua berkas berubah terlindungi, memakai zip penuh.';

            return null;
        }

        $ukuranBackup = 0;
        foreach (array_merge(array_keys($unduh), array_keys($hapus)) as $rel) {
            if (is_file(FCPATH . $rel)) {
                $ukuranBackup += (int) filesize(FCPATH . $rel);
            }
        }

        return [
            'unduh' => array_values($unduh),
            'hapus' => array_keys($hapus),
            'dilewati' => $dilewati,
            'ukuran_backup_sumber' => $ukuranBackup,
        ];
    }

    protected static function pathAman(string $rel): bool
    {
        if ($rel === '' || $rel[0] === '/' || strpos($rel, '\\') !== false
            || strpos($rel, "\0") !== false || $rel === '.updater-manifest.json') {
            return false;
        }
        foreach (explode('/', $rel) as $segmen) {
            if ($segmen === '' || $segmen === '.' || $segmen === '..' || $segmen === '.git'
                || preg_match('/^[A-Za-z]:$/', $segmen)) {
                return false;
            }
        }

        return true;
    }

    /** Berkas yang boleh dihapus tahap sinkronisasi delta. */
    protected static function bolehDihapusDelta(string $rel): bool
    {
        return self::pathAman($rel) && ! self::dilindungi($rel)
            && strpos($rel, '/') !== false && strpos($rel, 'desa/') !== 0;
    }
    /** Hormati proxy dari environment server bila diatur admin hosting. */
    protected static function aturProxyCurl($ch): void
    {
        $proxy = getenv('https_proxy') ?: getenv('HTTPS_PROXY')
            ?: getenv('http_proxy') ?: getenv('HTTP_PROXY');
        if (is_string($proxy) && $proxy !== '') {
            curl_setopt($ch, CURLOPT_PROXY, $proxy);
        }
    }

    protected static function unduhJsonGithub(string $url, int $timeout): ?array
    {
        // Dua percobaan: kegagalan jaringan sesaat jangan langsung
        // memaksa unduhan zip penuh yang jauh lebih besar.
        for ($percobaan = 0; $percobaan < 2; $percobaan++) {
            $isi = null;
            $batas = max(5, intdiv($timeout, 2));
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                self::aturProxyCurl($ch);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_TIMEOUT => $batas,
                    CURLOPT_USERAGENT => 'OpenSID-GitHub-Updater',
                    CURLOPT_HTTPHEADER => ['Accept: application/vnd.github+json'],
                ]);
                $res = curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($code === 200 && is_string($res)) {
                    $isi = $res;
                } elseif ($code >= 400 && $code < 500 && ! in_array($code, [403, 429], true)) {
                    return null; // jawaban pasti GitHub, mengulang tidak menolong
                }
            }
            if ($isi === null && ini_get('allow_url_fopen')) {
                $ctx = stream_context_create(['http' => [
                    'header' => "User-Agent: OpenSID-GitHub-Updater\r\nAccept: application/vnd.github+json\r\n",
                    'timeout' => $batas,
                ]]);
                $res = @file_get_contents($url, false, $ctx);
                if (is_string($res) && $res !== '') {
                    $isi = $res;
                }
            }
            if ($isi !== null) {
                $data = json_decode($isi, true);

                return is_array($data) ? $data : null;
            }
        }

        return null;
    }

    /** SHA-1 blob Git sebuah berkas: sha1("blob <ukuran>\0" . isi). */
    protected static function blobSha(string $file): ?string
    {
        if (! is_file($file)) {
            return null;
        }
        $ctx = hash_init('sha1');
        hash_update($ctx, 'blob ' . filesize($file) . "\0");
        if (! hash_update_file($ctx, $file)) {
            return null;
        }

        return hash_final($ctx);
    }

    protected static function potonganUnduhDelta(array &$state, array &$log, float $mulai, int $anggaran): void
    {
        $manifestFile = $state['temp_dir'] . 'manifest-delta.json';
        $rencana = is_file($manifestFile)
            ? json_decode((string) file_get_contents($manifestFile), true)
            : null;
        if (! is_array($rencana) || ! isset($rencana['unduh']) || ! is_array($rencana['unduh'])) {
            self::alihKePaketPenuh($state, $log, 'manifest delta hilang/rusak');

            return;
        }
        $daftar = $rencana['unduh'];
        $i = (int) $state['indeks'];
        $cadanganRuang = (int) ($state['ukuran_backup_sumber'] ?? 0)
            + (int) ($state['ukuran_db'] ?? 0) + 16 * 1048576;
        while ($i < count($daftar) && (microtime(true) - $mulai) < $anggaran) {
            $rel = (string) $daftar[$i]['rel'];
            $sha = (string) $daftar[$i]['sha'];
            $tujuan = $state['source_dir'] . $rel;
            // Sudah terunduh di potongan sebelumnya, atau berkas lokal
            // ternyata sudah identik: tidak perlu diunduh/ditimpa.
            if (self::blobSha($tujuan) === $sha || self::blobSha(FCPATH . $rel) === $sha) {
                $i++;
                continue;
            }
            // Ruang untuk backup + DB harus tetap tersisa selama unduhan.
            self::cekRuangTulis($cadanganRuang, 'backup ringan + backup database sesudah unduhan delta', $log, false);
            $sisaWaktu = max(10, $anggaran - (int) (microtime(true) - $mulai));
            $hasil = self::unduhBerkasDelta((string) $state['remote']['commit'], $rel, $sha, $tujuan, $sisaWaktu);
            if ($hasil !== true) {
                self::alihKePaketPenuh($state, $log, $hasil);

                return;
            }
            $i++;
        }
        $state['indeks'] = $i;
        $state['pesan'] = 'Mengunduh berkas berubah (delta ' . $i . ' / ' . count($daftar) . ')...';
        if ($i >= count($daftar)) {
            $syarat = self::syaratPhpDariPaket($state['source_dir']) ?? ($state['php_required'] ?? null);
            if ($syarat !== null && ! self::phpMemenuhiSyarat($syarat)) {
                throw new Exception('PHP server (' . PHP_VERSION . ") tidak memenuhi syarat paket baru ({$syarat}). Pembaruan dibatalkan sebelum menimpa berkas.");
            }
            self::cekRuangTulis($cadanganRuang, 'backup ringan + backup database', $log);
            $state['tahap'] = 'backup_kode';
            $state['indeks'] = 0;
            $state['pesan'] = 'Mencadangkan berkas lama yang berubah...';
            $log[] = 'Unduhan delta selesai dan terverifikasi checksum; mulai backup ringan.';
        }
    }

    /** true bila berhasil; string alasan bila harus beralih ke zip penuh. */
    protected static function unduhBerkasDelta(string $commit, string $rel, string $sha, string $tujuan, int $timeout)
    {
        $url = sprintf(
            'https://raw.githubusercontent.com/%s/%s/%s/%s',
            self::REPO_OWNER,
            self::REPO_NAME,
            rawurlencode($commit),
            implode('/', array_map('rawurlencode', explode('/', $rel)))
        );
        $folder = dirname($tujuan);
        if (! is_dir($folder) && ! @mkdir($folder, 0755, true)) {
            return 'folder staging delta tidak dapat dibuat untuk ' . $rel;
        }
        foreach (glob($tujuan . '.part-*') ?: [] as $sisaPart) {
            @unlink($sisaPart);
        }
        // Dua percobaan dalam anggaran waktu yang sama: kegagalan
        // jaringan sesaat jangan langsung memaksa zip penuh.
        $part = null;
        $kode = 0;
        $checksumSalah = false;
        for ($percobaan = 0; $percobaan < 2; $percobaan++) {
            $part = $tujuan . '.part-' . bin2hex(random_bytes(4));
            $ok = false;
            $batas = max(5, intdiv($timeout, 2));
            if (function_exists('curl_init')) {
                $fp = fopen($part, 'wb');
                if (! $fp) {
                    return 'berkas staging delta tidak dapat dibuat untuk ' . $rel;
                }
                $ch = curl_init($url);
                self::aturProxyCurl($ch);
                curl_setopt_array($ch, [
                    CURLOPT_FILE => $fp,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_TIMEOUT => $batas,
                    CURLOPT_USERAGENT => 'OpenSID-GitHub-Updater',
                ]);
                $ok = curl_exec($ch) !== false && curl_errno($ch) === 0;
                $kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                fclose($fp);
            }
            if (! $ok && ini_get('allow_url_fopen')) {
                // Curl bisa gagal di instalasi tanpa CA bundle (mis. PHP
                // portable Windows) sementara stream memakai sertifikat
                // sistem; checksum blob tetap menjaga isi berkas.
                @unlink($part);
                $ctx = stream_context_create(['http' => [
                    'header' => "User-Agent: OpenSID-GitHub-Updater\r\n",
                    'timeout' => $batas,
                ]]);
                $isi = @file_get_contents($url, false, $ctx);
                $ok = is_string($isi) && @file_put_contents($part, $isi) !== false;
                $kode = $ok ? 200 : 0;
            }
            if ($ok && $kode === 200 && is_file($part) && self::blobSha($part) === $sha) {
                $checksumSalah = false;
                break;
            }
            $checksumSalah = $ok && $kode === 200;
            @unlink($part);
            $part = null;
            if ($kode >= 400 && $kode < 500 && ! in_array($kode, [403, 429], true)) {
                break;
            }
        }
        if ($part === null) {
            return $checksumSalah
                ? 'checksum berkas delta tidak cocok (' . $rel . ')'
                : 'unduhan berkas delta gagal (' . $rel . ', HTTP ' . $kode . ')';
        }
        if (is_file($tujuan)) {
            @unlink($tujuan);
        }
        if (! @rename($part, $tujuan)) {
            @unlink($part);

            return 'berkas delta tidak dapat dipindah ke staging (' . $rel . ')';
        }

        return true;
    }

    /**
     * Beralih dari delta ke zip penuh. Hanya dipanggil sebelum ada berkas
     * aplikasi ditimpa, jadi peralihan ini selalu aman.
     */
    protected static function alihKePaketPenuh(array &$state, array &$log, string $alasan): void
    {
        $state['ukuran_zip'] = self::ukuranPaketRemote((string) $state['remote']['commit']);
        self::cekRuangTulis(self::perkiraanKebutuhanPaketPenuh($state), 'zip penuh + ekstrak + backup + database', $log);
        $log[] = 'Paket delta tidak dilanjutkan: ' . $alasan
            . '. Beralih ke zip penuh; belum ada berkas aplikasi yang ditimpa.';
        self::removeDir($state['temp_dir'] . 'extracted');
        @unlink($state['temp_dir'] . 'manifest-delta.json');
        @unlink($state['temp_dir'] . 'manifest-rencana.json');
        @unlink($state['temp_dir'] . 'manifest-salin.json');
        $state['mode'] = 'penuh';
        $state['tahap'] = 'unduh';
        $state['indeks'] = 0;
        $state['source_dir'] = null;
        unset($state['total_delta'], $state['total_entri']);
        $state['pesan'] = 'Mengunduh paket penuh (zip)...';
    }

    protected static function hapusBerkasDelta(array $state, array &$log): int
    {
        $manifestFile = $state['temp_dir'] . 'manifest-delta.json';
        $rencana = is_file($manifestFile)
            ? json_decode((string) file_get_contents($manifestFile), true)
            : null;
        $terhapus = 0;
        foreach ((array) ($rencana['hapus'] ?? []) as $rel) {
            $rel = (string) $rel;
            if (! self::bolehDihapusDelta($rel)) {
                continue;
            }
            if (is_file(FCPATH . $rel)) {
                if (@unlink(FCPATH . $rel)) {
                    $terhapus++;
                } else {
                    $log[] = 'Gagal menghapus berkas lama: ' . $rel;
                }
            }
            // Bersihkan folder yang menjadi kosong, berhenti di root.
            $folder = dirname(FCPATH . $rel);
            while (strlen($folder) > strlen(rtrim(FCPATH, '/\\')) && @rmdir($folder)) {
                $folder = dirname($folder);
            }
        }

        return $terhapus;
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
        $statusHttp = 0;
        $abaikan = false;
        $errno = 0;
        if (! function_exists('curl_init')) {
            [$statusHttp, $errno, $abaikan] = self::unduhZipStream($url, $zipFile, $sudah, $mulai, $anggaran);
        } else {
            $fp = fopen($zipFile, $sudah > 0 ? 'ab' : 'wb');
            if (! $fp) {
                throw new Exception('Gagal membuat berkas unduhan zip.');
            }
            $ch = curl_init($url);
            self::aturProxyCurl($ch);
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
            if (! $abaikan && $errno !== 0 && ini_get('allow_url_fopen')
                && (! is_file($zipFile) || (int) filesize($zipFile) <= $sudah)) {
                // Curl gagal tanpa kemajuan (mis. CA bundle tidak ada di PHP
                // portable Windows): lanjutkan lewat stream sistem.
                [$statusHttp, $errno, $abaikan] = self::unduhZipStream($url, $zipFile, $sudah, $mulai, $anggaran);
            }
        }

        if ($abaikan) {
            @unlink($zipFile);
            $log[] = 'Server unduhan tidak mendukung lanjutan; unduhan diulang dari awal pada potongan berikutnya.';

            return;
        }
        $sekarang = is_file($zipFile) ? (int) filesize($zipFile) : 0;
        if ($total === null && $errno === 0 && in_array($statusHttp, [200, 206], true)) {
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

    /**
     * Unduh zip lewat stream (fallback tanpa curl/CA bundle), bisa
     * dilanjutkan dengan header Range. Mengembalikan
     * [statusHttp, errno, abaikanRange].
     */
    protected static function unduhZipStream(string $url, string $zipFile, int $sudah, float $mulai, int $anggaran): array
    {
        $header = "User-Agent: OpenSID-GitHub-Updater\r\n";
        if ($sudah > 0) {
            $header .= 'Range: bytes=' . $sudah . "-\r\n";
        }
        $ctx = stream_context_create(['http' => [
            'header' => $header,
            'timeout' => max(10, $anggaran - (int) (microtime(true) - $mulai)),
            'follow_location' => 1,
        ]]);
        $in = @fopen($url, 'rb', false, $ctx);
        if (! $in) {
            return [0, 1, false];
        }
        $status = 0;
        foreach ((array) ($http_response_header ?? []) as $baris) {
            if (preg_match('#^HTTP/\S+ (\d+)#', $baris, $m)) {
                $status = (int) $m[1];
            }
        }
        if ($sudah > 0 && $status === 200) {
            fclose($in);

            return [$status, 0, true];
        }
        if (! in_array($status, [200, 206], true)) {
            fclose($in);

            return [$status, 1, false];
        }
        $out = fopen($zipFile, $sudah > 0 ? 'ab' : 'wb');
        if (! $out) {
            fclose($in);
            throw new Exception('Gagal membuat berkas unduhan zip.');
        }
        while (! feof($in) && (microtime(true) - $mulai) < $anggaran) {
            $potong = fread($in, 65536);
            if ($potong === false || $potong === '') {
                break;
            }
            fwrite($out, $potong);
        }
        $selesai = feof($in);
        fclose($in);
        fclose($out);

        return [$status, $selesai ? 0 : 28, false];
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

    /**
     * Backup ringan: hanya berkas yang akan ditimpa atau dihapus.
     * Berkas baru dicatat di manifest (untuk dihapus saat rollback),
     * berkas identik tidak dicadangkan dan tidak disalin ulang.
     * Manifest ikut disimpan di dalam zip backup pertama agar rollback
     * manual tetap mungkin walau state proses hilang.
     */
    protected static function potonganBackupKode(array &$state, array &$log, float $mulai, int $anggaran): void
    {
        $rencana = self::bacaRencanaBackup($state);
        if ($rencana === null) {
            // Paket penuh: membandingkan hash seluruh paket bisa lama,
            // jadi rencana dibangun bertahap per potongan request.
            if (! self::bangunRencanaBackupPenuh($state, $log, $mulai, $anggaran)) {
                return;
            }
            $rencana = self::bacaRencanaBackup($state);
            if ($rencana === null) {
                throw new Exception('Rencana backup ringan gagal dibuat; pembaruan dibatalkan.');
            }
        }
        if (empty($state['cap_backup'])) {
            $butuh = (int) $rencana['ukuran_sumber'] + (int) ($state['ukuran_db'] ?? 0) + 16 * 1048576;
            self::cekRuangTulis($butuh, 'backup ringan + backup database', $log);
            $state['cap_backup'] = date('Ymd-His') . '-' . bin2hex(random_bytes(8));
            $state['total_backup'] = count($rencana['cadangkan']);
            $log[] = 'Backup ringan: ' . count($rencana['cadangkan']) . ' berkas dicadangkan ('
                . round($rencana['ukuran_sumber'] / 1048576, 2) . ' MB), '
                . count($rencana['ditambah']) . ' berkas baru, '
                . count($rencana['hapus']) . ' berkas dihapus, '
                . count($rencana['lewati']) . ' berkas identik dilewati.';
        }
        $daftar = $rencana['cadangkan'];
        $i = (int) $state['indeks'];
        $dir = self::folderBackup();
        $part = $dir . 'sebelum-update-' . $state['cap_backup'] . '-part' . (count($state['backup_kode_parts']) + 1) . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($part, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new Exception('Gagal membuat berkas backup sebelum update.');
        }
        if ($state['backup_kode_parts'] === []) {
            $zip->addFromString('.updater-manifest.json', json_encode([
                'mode' => $state['mode'] ?? 'penuh',
                'commit_lokal' => $state['lokal_commit'] ?? null,
                'commit_baru' => $state['remote']['commit'] ?? null,
                'cadangkan' => $rencana['cadangkan'],
                'ditambah' => $rencana['ditambah'],
                'hapus' => $rencana['hapus'],
            ], JSON_PRETTY_PRINT));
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
        if (! $zip->close() || ! is_file($part) || filesize($part) === 0) {
            @unlink($part);
            throw new Exception('Backup ringan sebelum update gagal; pembaruan dibatalkan.');
        }
        $state['backup_kode_parts'][] = $part;
        $state['indeks'] = $i;
        $state['pesan'] = 'Mencadangkan berkas yang berubah (' . $i . ' / ' . count($daftar) . ' berkas)...';
        if ($i >= count($daftar)) {
            $log[] = 'Backup ringan selesai dalam ' . count($state['backup_kode_parts'])
                . ' bagian zip (manifest rollback ada di bagian pertama).';
            $state['tahap'] = 'backup_db';
            $state['indeks'] = 0;
            $state['pesan'] = 'Mencadangkan database...';
        }
    }

    protected static function bacaRencanaBackup(array $state): ?array
    {
        $file = ($state['temp_dir'] ?? '') . 'manifest-rencana.json';
        if (! is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);

        return is_array($data) && isset($data['cadangkan'], $data['ditambah'], $data['hapus'])
            ? $data : null;
    }

    /**
     * Bangun rencana backup. Delta selesai seketika (daftar berubah dari
     * Compare API); paket penuh dibandingkan hash-nya bertahap.
     * Mengembalikan false bila masih perlu potongan berikutnya.
     */
    protected static function bangunRencanaBackupPenuh(array &$state, array &$log, float $mulai, int $anggaran): bool
    {
        $prosesFile = $state['temp_dir'] . 'manifest-rencana-proses.json';
        if (($state['mode'] ?? 'penuh') === 'delta') {
            $delta = json_decode((string) @file_get_contents($state['temp_dir'] . 'manifest-delta.json'), true) ?: [];
            $cadangkan = [];
            $ditambah = [];
            $lewati = [];
            $ukuran = 0;
            foreach ((array) ($delta['unduh'] ?? []) as $item) {
                $rel = (string) $item['rel'];
                if (! is_file(FCPATH . $rel)) {
                    $ditambah[] = $rel;
                } elseif (self::blobSha(FCPATH . $rel) === (string) $item['sha']) {
                    $lewati[] = $rel;
                } else {
                    $cadangkan[] = $rel;
                    $ukuran += (int) filesize(FCPATH . $rel);
                }
            }
            foreach ((array) ($delta['hapus'] ?? []) as $rel) {
                if (is_file(FCPATH . $rel) && ! in_array($rel, $cadangkan, true)) {
                    $cadangkan[] = $rel;
                    $ukuran += (int) filesize(FCPATH . $rel);
                }
            }
            self::simpanRencanaBackup($state, $cadangkan, $ditambah, (array) ($delta['hapus'] ?? []), $lewati, $ukuran);

            return true;
        }

        if (! is_file($prosesFile)) {
            $paket = array_values(array_filter(
                self::daftarBerkas($state['source_dir']),
                static fn ($rel) => ! self::dilindungi($rel)
            ));
            $manifest = array_fill_keys(self::daftarBerkas($state['source_dir']), true);
            $hapus = self::daftarTidakDiManifest($manifest);
            file_put_contents($prosesFile, json_encode([
                'paket' => $paket, 'hapus' => $hapus, 'indeks' => 0,
                'cadangkan' => [], 'ditambah' => [], 'lewati' => [], 'ukuran' => 0,
            ]));
            $state['total_backup'] = count($paket);
        }
        $proses = json_decode((string) file_get_contents($prosesFile), true);
        $i = (int) $proses['indeks'];
        while ($i < count($proses['paket']) && (microtime(true) - $mulai) < $anggaran) {
            $rel = $proses['paket'][$i];
            if (! is_file(FCPATH . $rel)) {
                $proses['ditambah'][] = $rel;
            } elseif (@sha1_file(FCPATH . $rel) === @sha1_file($state['source_dir'] . $rel)) {
                $proses['lewati'][] = $rel;
            } else {
                $proses['cadangkan'][] = $rel;
                $proses['ukuran'] += (int) filesize(FCPATH . $rel);
            }
            $i++;
        }
        $proses['indeks'] = $i;
        $state['pesan'] = 'Menyiapkan backup ringan (' . $i . ' / ' . count($proses['paket']) . ' berkas diperiksa)...';
        if ($i < count($proses['paket'])) {
            file_put_contents($prosesFile, json_encode($proses));

            return false;
        }
        foreach ($proses['hapus'] as $rel) {
            if (is_file(FCPATH . $rel) && ! in_array($rel, $proses['cadangkan'], true)) {
                $proses['cadangkan'][] = $rel;
                $proses['ukuran'] += (int) filesize(FCPATH . $rel);
            }
        }
        @unlink($prosesFile);
        self::simpanRencanaBackup($state, $proses['cadangkan'], $proses['ditambah'], $proses['hapus'], $proses['lewati'], (int) $proses['ukuran']);
        $log[] = 'Rencana backup ringan paket penuh selesai diperiksa.';

        return true;
    }

    protected static function simpanRencanaBackup(array $state, array $cadangkan, array $ditambah, array $hapus, array $lewati, int $ukuran): void
    {
        sort($cadangkan);
        sort($ditambah);
        sort($hapus);
        sort($lewati);
        file_put_contents($state['temp_dir'] . 'manifest-rencana.json', json_encode([
            'cadangkan' => array_values(array_unique($cadangkan)),
            'ditambah' => array_values(array_unique($ditambah)),
            'hapus' => array_values(array_unique($hapus)),
            'lewati' => array_values(array_unique($lewati)),
            'ukuran_sumber' => $ukuran,
        ]));
    }

    protected static function potonganSalin(array &$state, array &$log, float $mulai, int $anggaran): void
    {
        $manifestFile = $state['temp_dir'] . 'manifest-salin.json';
        if (! is_file($manifestFile)) {
            // Berkas identik (rencana backup ringan) tidak disalin ulang.
            $lewati = array_fill_keys((array) (self::bacaRencanaBackup($state)['lewati'] ?? []), true);
            $daftar = array_values(array_filter(
                self::daftarBerkas($state['source_dir']),
                static fn ($rel) => ! self::dilindungi($rel) && ! isset($lewati[$rel])
                    && strpos($rel, '.part-') === false
            ));
            // Urutan salin: berkas biasa, lalu vendor/, updater sendiri
            // paling akhir — meminimalkan jendela vendor campur versi.
            usort($daftar, static function ($a, $b) {
                $skor = static fn ($r) => $r === 'app/Libraries/GitHubUpdater.php' ? 2
                    : (strpos($r, 'vendor/') === 0 ? 1 : 0);

                return $skor($a) <=> $skor($b);
            });
            // Validasi staging sebelum menimpa apa pun: sintaks PHP berkas
            // baru harus lolos parse.
            foreach ($daftar as $rel) {
                if (substr($rel, -4) === '.php') {
                    try {
                        token_get_all((string) file_get_contents($state['source_dir'] . $rel), TOKEN_PARSE);
                    } catch (Throwable $e) {
                        throw new Exception('Berkas baru gagal uji sintaks (' . $rel . '): ' . $e->getMessage());
                    }
                }
            }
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
            $sementara = $tujuan . '.part-' . bin2hex(random_bytes(4));
            if (! @copy($state['source_dir'] . $rel, $sementara) || ! @rename($sementara, $tujuan)) {
                @unlink($sementara);
                $state['gagal_salin'][] = $rel;
            } elseif (substr($rel, -3) === '.sh' || strpos($rel, 'bin/') === 0) {
                @chmod($tujuan, 0755);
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
        $rencana = self::bacaRencanaRollback($state);
        if ($i === 0) {
            if ($rencana !== null) {
                // Backup ringan: hanya berkas baru yang dihapus, berkas
                // ditimpa/dihapus dipulihkan dari zip. Berkas lain tidak
                // disentuh sama sekali.
                $terhapus = 0;
                foreach ((array) ($rencana['ditambah'] ?? []) as $rel) {
                    $rel = (string) $rel;
                    if (self::pathAman($rel) && ! self::dilindungi($rel) && is_file(FCPATH . $rel)
                        && @unlink(FCPATH . $rel)) {
                        $terhapus++;
                    }
                }
                $log[] = 'Rollback backup ringan: ' . $terhapus . ' berkas baru dihapus, '
                    . 'memulihkan dari ' . count($parts) . ' bagian backup...';
            } else {
                // Proses lama (backup penuh sebelum versi ini): hapus
                // berkas baru yang tidak ada di backup.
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
        }
        while ($i < count($parts) && (microtime(true) - $mulai) < $anggaran) {
            $zip = new ZipArchive();
            if ($zip->open($parts[$i]) !== true) {
                throw new Exception('Rollback kode gagal pada bagian ' . basename($parts[$i])
                    . '; pulihkan manual dari desa/upload/backup-updater/.');
            }
            for ($j = 0; $j < $zip->numFiles; $j++) {
                $nama = str_replace('\\', '/', (string) $zip->getNameIndex($j));
                if ($nama === '.updater-manifest.json' || substr($nama, -1) === '/') {
                    continue;
                }
                if (! self::pathAman($nama) || ! $zip->extractTo(FCPATH, $zip->getNameIndex($j))) {
                    $zip->close();
                    throw new Exception('Rollback kode gagal pada berkas ' . $nama
                        . '; pulihkan manual dari desa/upload/backup-updater/.');
                }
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

    /** Rencana rollback dari state proses, atau manifest di zip backup. */
    protected static function bacaRencanaRollback(array $state): ?array
    {
        $rencana = self::bacaRencanaBackup($state);
        if ($rencana !== null) {
            return $rencana;
        }
        foreach ((array) ($state['backup_kode_parts'] ?? []) as $part) {
            $zip = new ZipArchive();
            if ($zip->open($part) === true) {
                $isi = $zip->getFromName('.updater-manifest.json');
                $zip->close();
                if (is_string($isi)) {
                    $data = json_decode($isi, true);
                    if (is_array($data) && isset($data['ditambah'])) {
                        return $data;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Uji boot kode baru pada request terpisah sesudah sinkronisasi:
     * paksa muat kelas inti vendor dan periksa kompatibilitas signature
     * trait/interface yang pernah menyebabkan fatal 500 (vendor campur
     * versi). Gagal -> exception -> rollback otomatis.
     */
    protected static function ujiBoot(array $state, array &$log): void
    {
        $autoload = FCPATH . 'vendor/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }
        foreach (['Illuminate\\Support\\Collection', 'Illuminate\\Support\\Traits\\Conditionable'] as $kelas) {
            if (class_exists($kelas) || trait_exists($kelas)) {
                $log[] = 'Uji boot: ' . $kelas . ' termuat.';
            }
        }
        if (trait_exists('Illuminate\\Support\\Traits\\Conditionable')
            && interface_exists('Illuminate\\Contracts\\Support\\Enumerable')) {
            $trait = new ReflectionClass('Illuminate\\Support\\Traits\\Conditionable');
            $iface = new ReflectionClass('Illuminate\\Contracts\\Support\\Enumerable');
            foreach (['when', 'unless'] as $metode) {
                if ($trait->hasMethod($metode) && $iface->hasMethod($metode)) {
                    $a = (string) $trait->getMethod($metode)->getParameters()[0]->getType();
                    $b = (string) $iface->getMethod($metode)->getParameters()[0]->getType();
                    if ($a !== $b && $b !== '') {
                        throw new Exception("Uji boot gagal: signature {$metode} tidak kompatibel ({$a} vs {$b}).");
                    }
                }
            }
        }
        $log[] = 'Uji boot kode baru lolos.';
    }

    /** Sisakan satu set backup updater terakhir; hapus yang lebih lama. */
    protected static function bersihkanBackupLama(array $state, array &$log): void
    {
        $simpan = array_map('basename', (array) ($state['backup_kode_parts'] ?? []));
        if (! empty($state['backup_db'])) {
            $simpan[] = basename($state['backup_db']);
        }
        $terhapus = 0;
        foreach ((array) glob(self::folderBackup() . 'sebelum-update-*') as $file) {
            if (is_file($file) && ! in_array(basename($file), $simpan, true) && @unlink($file)) {
                $terhapus++;
            }
        }
        foreach ((array) glob(self::folderBackup() . 'database-*.sql*') as $file) {
            if (is_file($file) && ! in_array(basename($file), $simpan, true) && @unlink($file)) {
                $terhapus++;
            }
        }
        if ($terhapus) {
            $log[] = "Backup updater lama dibersihkan: {$terhapus} berkas, satu set terakhir disimpan.";
        }
    }

    protected static function persenKemajuan(array $state): int
    {
        $bobot = ['unduh_delta' => [0, 40], 'unduh' => [0, 25], 'ekstrak' => [25, 40], 'backup_kode' => [40, 60],
            'backup_db' => [60, 65], 'salin' => [65, 90], 'sinkron' => [90, 92], 'uji_boot' => [92, 93],
            'migrasi' => [93, 100], 'selesai' => [100, 100], 'gagal' => [100, 100],
            'rollback_kode' => [0, 90], 'rollback_db' => [90, 100]];
        [$awal, $akhir] = $bobot[$state['tahap']] ?? [0, 100];
        $rasio = 0.0;
        $total = null;
        if ($state['tahap'] === 'unduh' && ! empty($state['ukuran_zip'])) {
            $zipFile = ($state['temp_dir'] ?? '') . 'update.zip';
            $rasio = is_file($zipFile) ? min(1, filesize($zipFile) / $state['ukuran_zip']) : 0;
        } elseif ($state['tahap'] === 'unduh_delta') {
            $total = $state['total_delta'] ?? null;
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

    /**
     * Preflight sebelum update: ekstensi, kemampuan tulis nyata (probe),
     * dan ruang tulis akun. Batas lama "disk bebas minimal 256 MB"
     * diganti perkiraan kebutuhan mode yang dipilih (delta jauh lebih
     * kecil), diperiksa di mulaiProses() dan ulang sebelum backup/salin.
     */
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
        foreach ([self::folderBackup(), FCPATH . 'desa/upload/cache/'] as $folder) {
            if (! is_dir($folder) && ! @mkdir($folder, 0755, true)) {
                throw new Exception('Folder kerja updater tidak dapat dibuat: ' . $folder . '. Periksa izin folder/kuota akun hosting.');
            }
            $probe = $folder . '.probe-' . bin2hex(random_bytes(6));
            $isi = str_repeat('OpenSIDOCR', 8192);
            if (@file_put_contents($probe, $isi) !== strlen($isi)) {
                @unlink($probe);
                throw new Exception('Folder kerja updater tidak dapat ditulis (' . $folder . '); kemungkinan kuota akun hosting habis atau izin folder salah. Bersihkan backup/unggahan lama atau naikkan kuota, lalu coba lagi.');
            }
            @unlink($probe);
        }
        $tersedia = self::ruangTulisTersedia($log, true);
        if ($tersedia !== null && $tersedia < 8 * 1048576) {
            throw new Exception('Ruang tulis tersisa hanya ' . round($tersedia / 1048576, 1)
                . ' MB; bersihkan backup lama/unggahan atau naikkan kuota akun hosting sebelum update.');
        }
    }

    /**
     * Ruang tulis efektif: nilai terkecil dari ruang bebas filesystem
     * dan sisa kuota akun Linux (bila perintah quota dapat dibaca).
     * disk_free_space() saja tidak mencerminkan kuota akun di shared
     * hosting. Null bila keduanya tidak terbaca.
     */
    protected static function ruangTulisTersedia(array &$log, bool $catat): ?int
    {
        static $cache = null;
        if (! $catat && $cache !== null && time() - $cache[0] < 10) {
            return $cache[1];
        }
        $bebasDisk = @disk_free_space(FCPATH);
        $sisaKuota = self::sisaKuotaAkun();
        $kandidat = [];
        if ($bebasDisk !== false) {
            $kandidat[] = (int) $bebasDisk;
        }
        if ($sisaKuota !== null) {
            $kandidat[] = $sisaKuota;
        }
        $tersedia = $kandidat === [] ? null : min($kandidat);
        $cache = [time(), $tersedia];
        if ($catat) {
            $log[] = 'Ruang bebas filesystem: ' . ($bebasDisk === false ? 'tidak terbaca' : round($bebasDisk / 1048576) . ' MB')
                . '; sisa kuota akun: ' . ($sisaKuota === null ? 'tidak terbaca dari PHP' : round($sisaKuota / 1048576) . ' MB')
                . '; ruang tulis efektif: ' . ($tersedia === null ? 'tidak diketahui' : round($tersedia / 1048576) . ' MB') . '.';
        }

        return $tersedia;
    }

    /** Sisa kuota blok akun Linux lewat perintah quota; null bila tak terbaca. */
    protected static function sisaKuotaAkun(): ?int
    {
        if (stripos(PHP_OS, 'WIN') === 0 || ! function_exists('exec')) {
            return null;
        }
        $nonaktif = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        if (in_array('exec', $nonaktif, true)) {
            return null;
        }
        $pengguna = null;
        if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
            $info = @posix_getpwuid(posix_geteuid());
            $pengguna = $info['name'] ?? null;
        }
        $pengguna = $pengguna ?: get_current_user();
        if (! is_string($pengguna) || ! preg_match('/^[A-Za-z0-9._-]+$/', $pengguna)) {
            return null;
        }
        $baris = [];
        $kode = 0;
        @exec('quota -w -u ' . escapeshellarg($pengguna) . ' 2>/dev/null', $baris, $kode);
        $sisa = null;
        foreach ($baris as $b) {
            $kolom = preg_split('/\s+/', trim($b));
            // Filesystem blocks quota limit grace files quota limit grace
            if (count($kolom) >= 4 && is_numeric($kolom[1]) && is_numeric($kolom[3]) && (int) $kolom[3] > 0) {
                $nilai = max(0, ((int) $kolom[3] - (int) $kolom[1]) * 1024);
                $sisa = $sisa === null ? $nilai : min($sisa, $nilai);
            }
        }

        return $sisa;
    }

    /** Perkiraan ukuran dump database; 32 MB bila tidak dapat diukur. */
    protected static function perkiraanUkuranDb(): int
    {
        try {
            if (function_exists('get_instance')) {
                $CI = &get_instance();
                if (isset($CI->db)) {
                    $row = $CI->db->query(
                        'SELECT COALESCE(SUM(data_length + index_length), 0) AS total '
                        . 'FROM information_schema.TABLES WHERE table_schema = DATABASE()'
                    )->row_array();
                    if (! empty($row['total'])) {
                        return (int) $row['total'];
                    }
                }
            }
        } catch (Throwable $e) {
            // Perkiraan saja; backup database tetap gerbang sebenarnya.
        }

        return 32 * 1048576;
    }

    /**
     * Gerbang ruang tulis: batalkan sebelum menimpa berkas bila ruang
     * efektif yang terbaca tidak cukup untuk perkiraan kebutuhan.
     */
    protected static function cekRuangTulis(int $butuh, string $konteks, array &$log, bool $catat = true): void
    {
        $tersedia = self::ruangTulisTersedia($log, false);
        if ($catat) {
            $log[] = 'Perkiraan kebutuhan ruang (' . $konteks . '): ' . round($butuh / 1048576, 1)
                . ' MB; ruang tulis efektif: '
                . ($tersedia === null ? 'tidak diketahui' : round($tersedia / 1048576, 1) . ' MB') . '.';
        }
        if ($tersedia !== null && $tersedia < $butuh) {
            throw new Exception('Ruang tulis tidak cukup untuk ' . $konteks . ': tersisa sekitar '
                . round($tersedia / 1048576, 1) . ' MB, butuh sekitar ' . round($butuh / 1048576, 1)
                . ' MB. Bersihkan backup lama di desa/upload/backup-updater/ dan unggahan tak terpakai, '
                . 'atau naikkan kuota akun hosting, lalu coba lagi. Belum ada berkas aplikasi yang ditimpa.');
        }
    }

    protected static function cekRuangDiskUntuk(string $sourceDir, array &$log): void
    {
        // Sesudah ekstrak paket penuh: backup ringan + dump DB masih
        // harus muat. Ukuran paket dipakai sebagai batas atas backup.
        $ukuranPaket = self::ukuranFolder($sourceDir);
        self::cekRuangTulis($ukuranPaket + self::perkiraanUkuranDb() + 16 * 1048576, 'backup ringan + backup database', $log);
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

    /**
     * Daftar berkas lokal di folder sistem yang tidak ada di manifest.
     * Hanya folder tingkat atas yang ada di manifest; desa/ dan berkas
     * root tidak pernah masuk daftar (data & berkas pemilik aman).
     */
    protected static function daftarTidakDiManifest(array $manifest): array
    {
        $folderSistem = [];
        foreach (array_keys($manifest) as $rel) {
            $pos = strpos($rel, '/');
            if ($pos !== false) {
                $folderSistem[substr($rel, 0, $pos)] = true;
            }
        }
        unset($folderSistem['desa']);

        $hasil = [];
        foreach (array_keys($folderSistem) as $folder) {
            $basis = FCPATH . $folder . '/';
            if (! is_dir($basis)) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($basis, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($it as $f) {
                if (! $f->isFile()) {
                    continue;
                }
                $rel = str_replace('\\', '/', substr($f->getPathname(), strlen(FCPATH)));
                if (! self::dilindungi($rel) && ! isset($manifest[$rel])) {
                    $hasil[] = $rel;
                }
            }
        }
        sort($hasil);

        return $hasil;
    }

    protected static function hapusTidakDiManifest(array $manifest, array &$log): int
    {
        $terhapus = 0;
        foreach (self::daftarTidakDiManifest($manifest) as $rel) {
            if (@unlink(FCPATH . $rel)) {
                $terhapus++;
            } else {
                $log[] = 'Gagal menghapus berkas lama: ' . $rel;
            }
            $folder = dirname(FCPATH . $rel);
            while (strlen($folder) > strlen(rtrim(FCPATH, '/\\')) && @rmdir($folder)) {
                $folder = dirname($folder);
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
