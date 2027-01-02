<?php

namespace App\Libraries;

use Exception;

/**
 * KkScanOcrParser — Library OCR untuk scan/foto Kartu Keluarga
 *
 * Engine: RapidOCR (berbasis model PaddleOCR PP-OCRv4)
 * Paket aktif: 'rapidocr' (pengganti 'rapidocr_onnxruntime' yang sudah deprecated)
 *
 * Catatan soal bahasa Indonesia:
 * - RapidOCR/PaddleOCR menggunakan model 'latin' yang sudah mencakup bahasa Indonesia
 * - TIDAK perlu ind.traineddata (itu khusus Tesseract, engine berbeda)
 * - Model latin PP-OCRv4 sudah sangat akurat untuk teks cetak latin/Indonesia
 */

class KkScanOcrParser
{
    public static function getUserHomeDir(): string
    {
        $home = getenv('HOME') ?: ($_SERVER['HOME'] ?? '');
        if (! empty($home) && is_dir($home)) {
            return rtrim($home, '/\\');
        }

        if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $pw = @posix_getpwuid(posix_geteuid());
            if (! empty($pw['dir']) && is_dir($pw['dir'])) {
                return rtrim($pw['dir'], '/\\');
            }
        }

        $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? FCPATH;
        if (preg_match('#^(/home[^/]*/[^/]+)#', $docRoot, $m) && is_dir($m[1])) {
            return $m[1];
        }

        $user = get_current_user();
        if (! empty($user) && is_dir("/home/{$user}")) {
            return "/home/{$user}";
        }

        return '';
    }

    public static function getRapidOcrBinary(): string
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $localWin = FCPATH . 'bin/rapidocr/win64/rapidocr.exe';
            if (file_exists($localWin)) {
                return $localWin;
            }

            return 'rapidocr';
        }

        $localLinux = FCPATH . 'bin/rapidocr/linux64/rapidocr';
        if (file_exists($localLinux)) {
            return $localLinux;
        }

        $home = self::getUserHomeDir();
        if (! empty($home) && file_exists($home . '/.local/bin/rapidocr')) {
            return $home . '/.local/bin/rapidocr';
        }

        $userHomeBin = '/home/' . get_current_user() . '/.local/bin/rapidocr';
        if (file_exists($userHomeBin)) {
            return $userHomeBin;
        }

        // Prioritas: paket baru 'rapidocr' (aktif maintained, PP-OCRv4)
        // Fallback: paket lama 'rapidocr_onnxruntime' (deprecated tapi masih bisa jalan)
        return 'python3 -m rapidocr';
    }

    public static function getEngineInfo(): array
    {
        $bin         = self::getRapidOcrBinary();
        $hasLocalBin = file_exists($bin);
        $hasExec     = function_exists('exec');

        $isWin        = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
        $pyCandidates = $isWin ? ['python', 'python3'] : ['python3', '/usr/bin/python3', '/usr/local/bin/python3', 'python'];

        $hasPython     = false;
        $pythonBinary  = null;
        $pythonVersion = null;

        if ($hasExec) {
            foreach ($pyCandidates as $py) {
                $vOut  = [];
                $vCode = 1;
                @exec("{$py} --version 2>&1", $vOut, $vCode);
                if ($vCode === 0 && ! empty($vOut)) {
                    $hasPython     = true;
                    $pythonBinary  = $py;
                    $pythonVersion = trim(implode(' ', $vOut));
                    break;
                }
            }
        }

        $hasNew      = false;
        $hasOld      = false;
        $hasOnnx     = false;
        $hasOpencv   = false;
        $engineWorks = false;
        $versions    = [
            'rapidocr'               => '',
            'onnxruntime'            => '',
            'opencv-python-headless' => '',
        ];

        if ($hasPython && $hasExec) {
            $userHome = self::getUserHomeDir();
            $prefix   = '';
            if (! $isWin) {
                $prefix = 'export PYTHONIOENCODING=utf-8; export RAPIDOCR_HOME=/tmp/.rapidocr; export PADDLE_HOME=/tmp/.paddleocr; ';
                if (! empty($userHome)) {
                    $prefix .= 'export REAL_USER_HOME=' . escapeshellarg($userHome) . '; ';
                }
            }

            $checkPy = <<<'PYTHON'
import os, sys, glob

candidate_homes = []
if os.environ.get('REAL_USER_HOME'):
    candidate_homes.append(os.environ['REAL_USER_HOME'])
if os.environ.get('HOME') and os.environ.get('HOME') != '/tmp':
    candidate_homes.append(os.environ['HOME'])
try:
    import pwd
    candidate_homes.append(pwd.getpwuid(os.getuid()).pw_dir)
except Exception:
    pass
try:
    h = os.path.expanduser('~')
    if h and h != '/tmp':
        candidate_homes.append(h)
except Exception:
    pass

patterns = []
for h in set(candidate_homes):
    if h and os.path.isdir(h):
        patterns.append(os.path.join(h, '.local/lib/python*/site-packages'))
        patterns.append(os.path.join(h, 'virtualenv/*/lib/python*/site-packages'))
        patterns.append(os.path.join(h, '.local/share/virtualenvs/*/lib/python*/site-packages'))

patterns.extend([
    '/root/.local/lib/python*/site-packages',
    '/var/www/.local/lib/python*/site-packages',
])

for pat in patterns:
    try:
        for sp in glob.glob(pat):
            if sp not in sys.path and os.path.isdir(sp):
                sys.path.insert(0, sp)
    except Exception:
        pass

r = 0
o = 0
ort = 0
c = 0
works = 0

try:
    import rapidocr
    r = 1
except Exception:
    pass

try:
    import rapidocr_onnxruntime
    o = 1
except Exception:
    pass

try:
    import onnxruntime
    ort = 1
except Exception:
    pass

try:
    import cv2
    c = 1
except Exception:
    pass

try:
    if r and ort:
        from rapidocr import RapidOCR
        engine = RapidOCR()
        works = 1
    elif o:
        from rapidocr_onnxruntime import RapidOCR
        engine = RapidOCR()
        works = 1
except Exception:
    pass

try:
    import importlib.metadata as importlib_metadata
except Exception:
    importlib_metadata = None

def get_ver(pkg):
    if not importlib_metadata:
        return ''
    try:
        return importlib_metadata.version(pkg)
    except Exception:
        return ''

print(f"{r},{o},{ort},{c},{works}|{get_ver('rapidocr')}|{get_ver('onnxruntime')}|{get_ver('opencv-python-headless') or get_ver('opencv-python')}")
PYTHON;

            $scriptCheckPath = sys_get_temp_dir() . '/ocr_check_' . md5(uniqid((string) mt_rand(), true)) . '.py';
            @file_put_contents($scriptCheckPath, $checkPy);

            $cmd  = "{$prefix}{$pythonBinary} " . escapeshellarg($scriptCheckPath) . ' 2>&1';
            $out  = [];
            $code = 1;
            @exec($cmd, $out, $code);
            @unlink($scriptCheckPath);

            $last   = trim(end($out) ?: '');
            $chunks = explode('|', $last);
            $parts  = explode(',', $chunks[0] ?? '');
            if (count($parts) === 5) {
                $hasNew      = ($parts[0] === '1');
                $hasOld      = ($parts[1] === '1');
                $hasOnnx     = ($parts[2] === '1');
                $hasOpencv   = ($parts[3] === '1');
                $engineWorks = ($parts[4] === '1');
            }
            if (count($chunks) >= 4) {
                $versions['rapidocr']               = trim($chunks[1]);
                $versions['onnxruntime']            = trim($chunks[2]);
                $versions['opencv-python-headless'] = trim($chunks[3]);
            }
        }

        // Hitung dependensi yang kurang
        $missingPackages = [];
        if ($hasNew && ! $hasOnnx) {
            $missingPackages[] = 'onnxruntime';
        }
        if (! $hasNew && ! $hasOld) {
            $missingPackages[] = 'rapidocr';
            if (! $hasOnnx) {
                $missingPackages[] = 'onnxruntime';
            }
        }
        if (! $hasOpencv) {
            $missingPackages[] = 'opencv-python-headless';
        }

        $isAvailable = $hasLocalBin || $engineWorks;

        return [
            'is_available'     => $isAvailable,
            'has_exec'         => $hasExec,
            'has_python'       => $hasPython,
            'python_binary'    => $pythonBinary,
            'python_version'   => $pythonVersion,
            'has_new'          => $hasNew,
            'has_old'          => $hasOld,
            'has_onnx'         => $hasOnnx,
            'has_opencv'       => $hasOpencv,
            'engine_works'     => $engineWorks,
            'is_latest'        => ($hasNew && $hasOnnx && $hasOpencv && $engineWorks),
            'versions'         => $versions,
            'missing_packages' => $missingPackages,
        ];
    }

    /**
     * Cek versi terbaru paket OCR di PyPI dibandingkan dengan yang terpasang di server.
     */
    public static function checkPypiUpdates(): array
    {
        $info      = self::getEngineInfo();
        $installed = $info['versions'] ?? [];
        $pyVer     = preg_replace('/^Python\s+/i', '', trim((string) ($info['python_version'] ?? '')));
        $packages  = ['rapidocr', 'onnxruntime', 'opencv-python-headless'];
        $results   = [];
        $hasUpdate = false;

        foreach ($packages as $pkg) {
            $curVer       = $installed[$pkg] ?? '';
            $latest       = '';
            $reqPython    = '';
            $incompatible = false;
            $error        = '';
            $url          = "https://pypi.org/pypi/{$pkg}/json";

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_USERAGENT, 'OpenSIDOCR/1.0');
            $raw  = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err  = curl_error($ch);
            curl_close($ch);

            // Fallback ke Python urllib (memakai CA store OS / certifi saat php.ini Windows belum punya curl.cainfo)
            if (($code !== 200 || empty($raw)) && ! empty($info['has_python']) && ! empty($info['has_exec'])) {
                $pyBin  = $info['python_binary'] ?: 'python3';
                $pyCode = 'import urllib.request,json; r=urllib.request.urlopen(' . json_encode($url) . ',timeout=5); d=json.loads(r.read().decode())["info"]; print(d.get("version","") + "|" + (d.get("requires_python") or ""))';
                $pyOut  = [];
                $pyExit = 1;
                @exec($pyBin . ' -c ' . escapeshellarg($pyCode) . ' 2>&1', $pyOut, $pyExit);
                if ($pyExit === 0 && ! empty($pyOut)) {
                    $parts     = explode('|', trim((string) end($pyOut)), 2);
                    $latest    = trim($parts[0] ?? '');
                    $reqPython = trim($parts[1] ?? '');
                    $err       = '';
                }
            } elseif ($code === 200 && ! empty($raw)) {
                $json      = json_decode($raw, true);
                $latest    = trim((string) ($json['info']['version'] ?? ''));
                $reqPython = trim((string) ($json['info']['requires_python'] ?? ''));
            }

            if ($latest === '') {
                $error = $err ?: "HTTP {$code}";
            } elseif ($pyVer !== '' && preg_match('/>=\s*([0-9]+(?:\.[0-9]+)*)/', $reqPython, $m)) {
                if (version_compare($pyVer, $m[1], '<')) {
                    $incompatible = true;
                }
            }

            $outdated = ! $incompatible && (($curVer === '') || ($latest !== '' && version_compare($curVer, $latest, '<')));
            if ($outdated) {
                $hasUpdate = true;
            }

            $results[] = [
                'name'            => $pkg,
                'installed'       => $curVer,
                'latest'          => $latest,
                'requires_python' => $reqPython,
                'incompatible'    => $incompatible,
                'outdated'        => $outdated,
                'error'           => $error,
            ];
        }

        return [
            'status'     => true,
            'has_update' => $hasUpdate,
            'packages'   => $results,
        ];
    }

    public static function isAvailable(): bool
    {
        $bin = self::getRapidOcrBinary();
        if (file_exists($bin)) {
            return true;
        }

        $info = self::getEngineInfo();

        return ! empty($info['is_available']);
    }

    /**
     * Ekstrak gambar JPEG dari berkas PDF jika berupa PDF scan
     */
    public static function extractImageFromPdf(string $pdfPath): ?string
    {
        $tmpJpg = sys_get_temp_dir() . '/ocr_pdf_' . md5($pdfPath . @filemtime($pdfPath)) . '.jpg';

        // 1. Coba PyMuPDF via python/python3 jika tersedia (kualitas rendering 300 DPI sangat tinggi)
        $escapedPdf = escapeshellarg($pdfPath);
        $escapedJpg = escapeshellarg($tmpJpg);
        $pyCode     = 'import sys, fitz; doc = fitz.open(sys.argv[1]); page = doc[0]; pix = page.get_pixmap(dpi=300); pix.save(sys.argv[2])';

        $cmdPy3 = "python3 -c " . escapeshellarg($pyCode) . " {$escapedPdf} {$escapedJpg} 2>&1";
        @exec($cmdPy3, $outPy3, $codePy3);
        if ($codePy3 === 0 && file_exists($tmpJpg) && filesize($tmpJpg) > 10000) {
            return $tmpJpg;
        }

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $cmdWin = "python -c " . escapeshellarg($pyCode) . " {$escapedPdf} {$escapedJpg} 2>&1";
            @exec($cmdWin, $outWin, $codeWin);
            if ($codeWin === 0 && file_exists($tmpJpg) && filesize($tmpJpg) > 10000) {
                return $tmpJpg;
            }
        }

        // 2. Fallback ekstraksi stream JPEG terbesar di dalam file PDF
        $content = @file_get_contents($pdfPath);
        if (! $content) {
            return null;
        }

        $offset = 0;
        $images = [];
        while (($start = strpos($content, "\xFF\xD8\xFF", $offset)) !== false) {
            $end = strpos($content, "\xFF\xD9", $start);
            if ($end !== false) {
                $len = ($end + 2) - $start;
                $images[] = substr($content, $start, $len);
                $offset = $end + 2;
            } else {
                break;
            }
        }

        if (! empty($images)) {
            usort($images, static function ($a, $b) {
                return strlen($b) <=> strlen($a);
            });
            $largest = $images[0];
            if (strlen($largest) > 5000) {
                file_put_contents($tmpJpg, $largest);

                return $tmpJpg;
            }
        }

        return null;
    }

    /**
     * Preprocessing gambar sebelum OCR untuk meningkatkan akurasi
     *
     * Pipeline: Grayscale → CLAHE → Mild Sharpen (fallback kontras saja;
     * pelurusan sudut/perspektif ditangani luruskanDokumen()).
     * Menggunakan OpenCV via Python (sudah terinstal sebagai dependensi RapidOCR)
     *
     * @return string Path ke gambar hasil preprocessing (atau path asli jika gagal)
     */
    public static function preprocessImage(string $imagePath): string
    {
        $preprocessedPath = sys_get_temp_dir() . '/ocr_preprocess_' . md5($imagePath . @filemtime($imagePath)) . '.jpg';

        // Jika sudah pernah diproses, langsung gunakan cache
        if (file_exists($preprocessedPath) && filesize($preprocessedPath) > 1000) {
            return $preprocessedPath;
        }

        $escapedInput  = escapeshellarg($imagePath);
        $escapedOutput = escapeshellarg($preprocessedPath);

        // Python script: Sisipkan site-packages -> Grayscale -> CLAHE (Kontras) -> Mild Sharpen (0.02 detik)
        $pyScript = <<<'PYTHON'
import os, sys, tempfile, glob

candidate_homes = []
if os.environ.get('REAL_USER_HOME'):
    candidate_homes.append(os.environ['REAL_USER_HOME'])
if os.environ.get('HOME') and os.environ.get('HOME') != '/tmp':
    candidate_homes.append(os.environ['HOME'])
try:
    import pwd
    candidate_homes.append(pwd.getpwuid(os.getuid()).pw_dir)
except Exception:
    pass
try:
    h = os.path.expanduser('~')
    if h and h != '/tmp':
        candidate_homes.append(h)
except Exception:
    pass

patterns = []
for h in set(candidate_homes):
    if h and os.path.isdir(h):
        patterns.append(os.path.join(h, '.local/lib/python*/site-packages'))
        patterns.append(os.path.join(h, 'virtualenv/*/lib/python*/site-packages'))
        patterns.append(os.path.join(h, '.local/share/virtualenvs/*/lib/python*/site-packages'))

patterns.extend([
    '/root/.local/lib/python*/site-packages',
    '/var/www/.local/lib/python*/site-packages',
])

for pat in patterns:
    try:
        for sp in glob.glob(pat):
            if sp not in sys.path and os.path.isdir(sp):
                sys.path.insert(0, sp)
    except Exception:
        pass

import cv2, numpy as np

try:
    img = cv2.imread(sys.argv[1])
    if img is None:
        sys.exit(1)

    # 0. Downscale resolusi maksimal 1400px agar tidak melebihi kuota RAM shared hosting (std::bad_alloc)
    ih, iw = img.shape[:2]
    max_d = 1400
    if max(ih, iw) > max_d:
        scale = max_d / float(max(ih, iw))
        img = cv2.resize(img, (int(iw * scale), int(ih * scale)), interpolation=cv2.INTER_AREA)

    # 1. Grayscale
    gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)

    # 2. CLAHE (Contrast Limited Adaptive Histogram Equalization) — perbaiki kontras lokal tanpa merusak karakter
    clahe = cv2.createCLAHE(clipLimit=2.0, tileGridSize=(8, 8))
    enhanced = clahe.apply(gray)

    # 3. Mild sharpen — pertajam tepi karakter teks
    kernel = np.array([[0, -0.5, 0], [-0.5, 3, -0.5], [0, -0.5, 0]])
    sharpened = cv2.filter2D(enhanced, -1, kernel)

    cv2.imwrite(sys.argv[2], sharpened, [cv2.IMWRITE_JPEG_QUALITY, 95])
    print('OK')
except Exception as e:
    print(f'FAIL:{e}')
    sys.exit(1)
PYTHON;

        $scriptPath = sys_get_temp_dir() . '/ocr_prep_' . md5(uniqid((string) mt_rand(), true)) . '.py';
        file_put_contents($scriptPath, $pyScript);

        $isWin    = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
        $userHome = self::getUserHomeDir();
        $prefix   = '';
        if (! $isWin) {
            $prefix = 'export PYTHONIOENCODING=utf-8; ';
            if (! empty($userHome)) {
                $prefix .= 'export REAL_USER_HOME=' . escapeshellarg($userHome) . '; ';
            }
        }

        $cmd = "{$prefix}python3 " . escapeshellarg($scriptPath) . " {$escapedInput} {$escapedOutput} 2>&1";
        $output = [];
        @exec($cmd, $output, $code);

        // Fallback Windows: coba 'python' jika 'python3' tidak ditemukan
        if ($code !== 0 && $isWin) {
            $cmd = "python " . escapeshellarg($scriptPath) . " {$escapedInput} {$escapedOutput} 2>&1";
            @exec($cmd, $output, $code);
        }

        @unlink($scriptPath);

        // Jika preprocessing berhasil, gunakan gambar hasil olahan
        if ($code === 0 && file_exists($preprocessedPath) && filesize($preprocessedPath) > 1000) {
            log_message('info', 'OCR Preprocessing berhasil: ' . basename($imagePath));

            return $preprocessedPath;
        }

        // Jika gagal (OpenCV tidak tersedia, dll), gunakan gambar asli — OCR tetap jalan
        log_message('info', 'OCR Preprocessing dilewati, menggunakan gambar asli');

        return $imagePath;
    }


    /**
     * Deteksi empat sudut KK pada foto dan luruskan perspektifnya sebelum OCR.
     *
     * OpenCV murni (sudah terpasang sebagai dependensi RapidOCR, tanpa paket
     * baru): Canny grayscale + tiap kanal BGR dan Otsu dua polaritas,
     * approxPolyDP, validasi ketat (konveks, luas 12-98,5% bingkai, rasio
     * landscape KK 1,12-2,05, sisi berhadapan tidak timpang, sudut interior
     * 50-130 derajat, dukungan tepi, skor keyakinan >= 0,65).
     * Bila ragu/gagal di tahap mana pun, kembalikan foto asli apa adanya
     * sehingga OCR tetap berjalan seperti sebelumnya.
     *
     * @return string Path gambar lurus, atau $imagePath bila tidak yakin
     */
    /** Meta deteksi terakhir: sudut ternormalisasi, skor, peringatan kualitas. */
    public static array $lastScanMeta = [];

    public static function getLastScanMeta(): array
    {
        return self::$lastScanMeta;
    }

    public static function luruskanDokumen(string $imagePath): string
    {
        $hasil = self::deteksiDanLuruskan($imagePath);

        return $hasil['path_lurus'] ?: $imagePath;
    }

    /**
     * Deteksi sudut otomatis (atau warp dari titik manual operator) +
     * analisa kualitas foto dalam satu proses Python/OpenCV.
     *
     * @param array|null $titikManual 4 titik [[x,y],...] ternormalisasi 0..1
     *                                urutan kiri-atas, kanan-atas, kanan-bawah, kiri-bawah
     * @return array{path_lurus:?string,sudut:?array,skor:float,sumber:string,
     *               peringatan:array<int,array{kode:string,pesan:string}>,
     *               lebar:int,tinggi:int,luas_rasio:?float}
     */
    public static function deteksiDanLuruskan(string $imagePath, ?array $titikManual = null): array
    {
        $meta = [
            'path_lurus' => null, 'sudut' => null, 'skor' => 0.0,
            'sumber' => $titikManual ? 'manual' : 'otomatis',
            'peringatan' => [], 'lebar' => 0, 'tinggi' => 0, 'luas_rasio' => null,
        ];
        $size = @getimagesize($imagePath);
        if ($size) {
            $meta['lebar'] = (int) $size[0];
            $meta['tinggi'] = (int) $size[1];
            if (max($size[0], $size[1]) < 900) {
                $meta['peringatan'][] = ['kode' => 'resolusi_rendah', 'pesan' => 'Resolusi foto rendah. Foto ulang lebih dekat agar tulisan KK terbaca jelas.'];
            }
        }
        if ($titikManual !== null) {
            $galat = self::validasiTitikManual($titikManual, $meta['tinggi'] > 0 ? $meta['lebar'] / $meta['tinggi'] : 1.0);
            if ($galat !== '') {
                $meta['peringatan'][] = ['kode' => 'titik_tidak_valid', 'pesan' => $galat];
                self::$lastScanMeta = $meta;

                return $meta;
            }
        }

        $lurusPath = sys_get_temp_dir() . '/ocr_lurus_' . bin2hex(random_bytes(8)) . '.jpg';
        $titikJson = $titikManual ? json_encode(array_values($titikManual)) : '';

        $pyScript = <<<'PYTHON'
import os, sys, glob, json

candidate_homes = []
if os.environ.get('REAL_USER_HOME'):
    candidate_homes.append(os.environ['REAL_USER_HOME'])
if os.environ.get('HOME') and os.environ.get('HOME') != '/tmp':
    candidate_homes.append(os.environ['HOME'])
try:
    import pwd
    candidate_homes.append(pwd.getpwuid(os.getuid()).pw_dir)
except Exception:
    pass
try:
    h = os.path.expanduser('~')
    if h and h != '/tmp':
        candidate_homes.append(h)
except Exception:
    pass

patterns = []
for h in set(candidate_homes):
    if h and os.path.isdir(h):
        patterns.append(os.path.join(h, '.local/lib/python*/site-packages'))
        patterns.append(os.path.join(h, 'virtualenv/*/lib/python*/site-packages'))
        patterns.append(os.path.join(h, '.local/share/virtualenvs/*/lib/python*/site-packages'))
patterns.extend([
    '/root/.local/lib/python*/site-packages',
    '/var/www/.local/lib/python*/site-packages',
])
for pat in patterns:
    try:
        for sp in glob.glob(pat):
            if sp not in sys.path and os.path.isdir(sp):
                sys.path.insert(0, sp)
    except Exception:
        pass

__DETEKTOR__

def kualitas(img, quad):
    """Kode peringatan kualitas; ambang dikalibrasi pada KK dummy sintetis."""
    kode = []
    h, w = img.shape[:2]
    skala = 1000.0 / max(h, w) if max(h, w) > 1000 else 1.0
    kecil = cv2.resize(img, (int(w * skala), int(h * skala))) if skala < 1 else img
    gray = cv2.cvtColor(kecil, cv2.COLOR_BGR2GRAY)
    var_lap = float(cv2.Laplacian(gray, cv2.CV_64F).var())
    if var_lap < 60:
        kode.append('buram')
    # silau: area sangat terang jenuh yang luas (pantulan flash/plastik)
    jenuh = float((gray >= 248).mean())
    if jenuh > 0.18:
        kode.append('silau')
    luas_rasio = None
    if quad is not None:
        luas_rasio = float(cv2.contourArea(np.float32(quad)) / float(w * h))
        if luas_rasio < 0.30:
            kode.append('kk_kecil')
        m = 0.006
        if any(x <= w * m or x >= w * (1 - m) or y <= h * m or y >= h * (1 - m) for x, y in quad):
            kode.append('sudut_terpotong')
    return kode, var_lap, jenuh, luas_rasio

try:
    img = cv2.imread(sys.argv[1])
    if img is None:
        print(json.dumps({'ok': False, 'alasan': 'tidak-terbaca', 'peringatan': []}))
        sys.exit(2)
    ih, iw = img.shape[:2]
    if max(ih, iw) > 1600:
        s = 1600 / float(max(ih, iw))
        img = cv2.resize(img, (int(iw * s), int(ih * s)), interpolation=cv2.INTER_AREA)
    h, w = img.shape[:2]
    quad = None
    skor = 0.0
    titik = sys.argv[3] if len(sys.argv) > 3 else ''
    if titik:
        pts = json.loads(titik)
        quad = np.float32([[float(x) * w, float(y) * h] for x, y in pts])
        skor = 1.0
    else:
        hasil = deteksi_sudut(img)
        if hasil is not None:
            quad, skor, tepi = hasil
    kode, var_lap, jenuh, luas_rasio = kualitas(img, quad)
    out = {'ok': False, 'skor': round(float(skor), 3), 'peringatan': kode,
           'var_lap': round(var_lap, 1), 'jenuh': round(jenuh, 3),
           'luas_rasio': None if luas_rasio is None else round(luas_rasio, 3),
           'lebar': w, 'tinggi': h, 'sudut': None}
    if quad is None:
        out['alasan'] = 'sudut-tidak-yakin'
        print(json.dumps(out))
        sys.exit(2)
    out['sudut'] = [[round(float(x) / w, 4), round(float(y) / h, 4)] for x, y in quad]
    lurus = luruskan(img, quad)
    if lurus is None or lurus.size == 0:
        out['alasan'] = 'warp-gagal'
        print(json.dumps(out))
        sys.exit(2)
    cv2.imwrite(sys.argv[2], lurus, [cv2.IMWRITE_JPEG_QUALITY, 95])
    out['ok'] = True
    print(json.dumps(out))
except SystemExit:
    raise
except Exception as e:
    print(json.dumps({'ok': False, 'alasan': str(e)[:120], 'peringatan': []}))
    sys.exit(2)
PYTHON;
        $pyScript = str_replace('__DETEKTOR__', self::skripDeteksiSudut(), $pyScript);

        $scriptPath = sys_get_temp_dir() . '/ocr_lurus_' . md5(uniqid((string) mt_rand(), true)) . '.py';
        file_put_contents($scriptPath, $pyScript);

        $isWin    = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
        $userHome = self::getUserHomeDir();
        $prefix   = '';
        if (! $isWin) {
            $prefix = 'export PYTHONIOENCODING=utf-8; ';
            if (! empty($userHome)) {
                $prefix .= 'export REAL_USER_HOME=' . escapeshellarg($userHome) . '; ';
            }
        }

        $args = escapeshellarg($imagePath) . ' ' . escapeshellarg($lurusPath) . ' ' . escapeshellarg($titikJson);
        $cmd = "{$prefix}python3 " . escapeshellarg($scriptPath) . " {$args} 2>&1";
        $output = [];
        @exec($cmd, $output, $code);

        if ($code !== 0 && $isWin && empty($output)) {
            $cmd = 'python ' . escapeshellarg($scriptPath) . " {$args} 2>&1";
            @exec($cmd, $output, $code);
        }

        @unlink($scriptPath);

        $pesanKualitas = [
            'buram'           => 'Foto terlihat buram. Tahan HP lebih stabil dan ketuk layar untuk fokus, lalu foto ulang bila hasil kurang lengkap.',
            'silau'           => 'Foto terlalu silau/terang di sebagian area. Matikan flash dan hindari pantulan plastik saat foto ulang.',
            'kk_kecil'        => 'KK tampak kecil di dalam foto. Foto ulang lebih dekat, isi bingkai dengan KK.',
            'sudut_terpotong' => 'Sudut KK menyentuh tepi foto, mungkin terpotong. Foto ulang dengan keempat sudut KK masuk bingkai.',
        ];
        $data = json_decode(trim(implode("\n", $output)), true);
        if (is_array($data)) {
            $meta['skor'] = (float) ($data['skor'] ?? 0);
            $meta['sudut'] = $data['sudut'] ?? null;
            $meta['luas_rasio'] = $data['luas_rasio'] ?? null;
            if (! empty($data['lebar'])) {
                $meta['lebar'] = (int) $data['lebar'];
                $meta['tinggi'] = (int) $data['tinggi'];
            }
            foreach ((array) ($data['peringatan'] ?? []) as $kode) {
                if (isset($pesanKualitas[$kode])) {
                    $meta['peringatan'][] = ['kode' => $kode, 'pesan' => $pesanKualitas[$kode]];
                }
            }
            if (! empty($data['ok']) && file_exists($lurusPath) && filesize($lurusPath) > 1000) {
                $meta['path_lurus'] = $lurusPath;
                log_message('info', 'OCR deteksi sudut (' . $meta['sumber'] . '): KK diluruskan, skor ' . $meta['skor']);
            } else {
                @unlink($lurusPath);
                if ($titikManual === null) {
                    $meta['peringatan'][] = ['kode' => 'sudut_tidak_terdeteksi', 'pesan' => 'Sudut KK tidak terdeteksi otomatis. Atur empat titik sudut secara manual, atau foto ulang dengan latar kontras dan keempat sudut KK masuk bingkai.'];
                }
                log_message('info', 'OCR deteksi sudut dilewati, foto asli dipakai (' . ($data['alasan'] ?? 'gagal') . ')');
            }
        } else {
            @unlink($lurusPath);
            log_message('info', 'OCR deteksi sudut dilewati, foto asli dipakai (output tidak dikenal)');
        }
        self::$lastScanMeta = $meta;

        return $meta;
    }

    /**
     * Validasi titik sudut manual dari browser (koordinat ternormalisasi).
     * Mengembalikan pesan galat, atau '' bila valid. Urutan titik wajib
     * kiri-atas, kanan-atas, kanan-bawah, kiri-bawah.
     */
    public static function validasiTitikManual($titik, float $aspek = 1.0): string
    {
        if (! is_array($titik) || count($titik) !== 4) {
            return 'Empat titik sudut KK belum lengkap.';
        }
        $pts = [];
        foreach ($titik as $t) {
            if (! is_array($t) || count($t) !== 2 || ! is_numeric($t[0]) || ! is_numeric($t[1])) {
                return 'Titik sudut KK tidak valid.';
            }
            $x = (float) $t[0];
            $y = (float) $t[1];
            if ($x < 0 || $x > 1 || $y < 0 || $y > 1) {
                return 'Titik sudut harus berada di dalam foto.';
            }
            $pts[] = [$x, $y];
        }
        // Luas poligon (shoelace) dan tanda silang tiap sudut: konveks + tidak silang.
        $luas2 = 0.0;
        $tanda = 0;
        for ($i = 0; $i < 4; $i++) {
            [$x1, $y1] = $pts[$i];
            [$x2, $y2] = $pts[($i + 1) % 4];
            [$x3, $y3] = $pts[($i + 2) % 4];
            $luas2 += $x1 * $y2 - $x2 * $y1;
            $silang = ($x2 - $x1) * ($y3 - $y2) - ($y2 - $y1) * ($x3 - $x2);
            if (abs($silang) < 1e-6) {
                return 'Titik sudut terlalu segaris. Geser titik ke sudut KK yang sebenarnya.';
            }
            $t = $silang > 0 ? 1 : -1;
            if ($tanda === 0) {
                $tanda = $t;
            } elseif ($t !== $tanda) {
                return 'Garis sudut saling silang. Urutkan titik: kiri atas, kanan atas, kanan bawah, kiri bawah.';
            }
        }
        $luas = abs($luas2) / 2;
        if ($luas < 0.08) {
            return 'Area KK yang ditandai terlalu kecil. Periksa kembali titik sudutnya.';
        }
        if ($luas > 0.995) {
            return 'Area yang ditandai hampir seluruh foto. Periksa kembali titik sudutnya.';
        }
        $jarak = static fn (array $a, array $b): float => sqrt((($a[0] - $b[0]) * $aspek) ** 2 + ($a[1] - $b[1]) ** 2);
        $lebar = max($jarak($pts[0], $pts[1]), $jarak($pts[3], $pts[2]));
        $tinggi = max($jarak($pts[0], $pts[3]), $jarak($pts[1], $pts[2]));
        if ($tinggi <= 0 || $lebar / $tinggi < 1.05 || $lebar / $tinggi > 2.2) {
            return 'Bentuk area tidak seperti KK landscape. Periksa kembali titik sudutnya.';
        }

        return '';
    }

    /**
     * Nilai kelengkapan hasil parse untuk memilih kandidat OCR terbaik.
     * Tanpa mencatat nomor KK/NIK ke log.
     *
     * @return array{skor:int,lengkap:bool}
     */
    public static function nilaiKelengkapan(array $parsed): array
    {
        $skor = 0;
        $noKk = preg_replace('/[^0-9]/', '', (string) ($parsed['header']['no_kk'] ?? ''));
        if (strlen($noKk) === 16) {
            $skor += 40;
        } elseif ($noKk !== '') {
            $skor += 10;
        }
        foreach (['kepala_keluarga', 'alamat', 'rt', 'rw', 'desa', 'kecamatan'] as $f) {
            if (trim((string) ($parsed['header'][$f] ?? '')) !== '') {
                $skor += 2;
            }
        }
        $anggotaLengkap = 0;
        foreach ((array) ($parsed['members'] ?? []) as $m) {
            $nik = preg_replace('/[^0-9]/', '', (string) ($m['nik'] ?? ''));
            if (strlen($nik) === 16) {
                $skor += 12;
            } elseif ($nik !== '') {
                $skor += 3;
            }
            $inti = 0;
            foreach (['nama', 'sex', 'tanggallahir', 'hubungan'] as $f) {
                if (trim((string) ($m[$f] ?? '')) !== '') {
                    $skor += 2;
                    $inti++;
                }
            }
            if (strlen($nik) === 16 && trim((string) ($m['nama'] ?? '')) !== '' && $inti >= 3) {
                $anggotaLengkap++;
            }
        }
        $jumlah = count((array) ($parsed['members'] ?? []));
        $lengkap = strlen($noKk) === 16 && $jumlah > 0 && $anggotaLengkap === $jumlah;

        return ['skor' => $skor, 'lengkap' => $lengkap];
    }

    /**
     * Kode Python deteksi sudut (OpenCV) yang disisipkan ke skrip sementara.
     * Ambang skor 0,65: di bawah itu hasil lurus tidak dipercaya.
     */
    private static function skripDeteksiSudut(): string
    {
        return <<<'PYTHON'
import cv2
import numpy as np


def urutkan_sudut(pts):
    pts = np.asarray(pts, dtype=np.float32).reshape(4, 2)
    s = pts.sum(axis=1)
    d = np.diff(pts, axis=1).ravel()
    return np.float32([pts[np.argmin(s)], pts[np.argmin(d)],
                       pts[np.argmax(s)], pts[np.argmax(d)]])  # TL TR BR BL


def _sudut_interior(quad):
    angs = []
    for i in range(4):
        a = quad[i - 1] - quad[i]
        b = quad[(i + 1) % 4] - quad[i]
        cosang = np.dot(a, b) / (np.linalg.norm(a) * np.linalg.norm(b) + 1e-9)
        angs.append(np.degrees(np.arccos(np.clip(cosang, -1, 1))))
    return angs


def _dukungan_tepi(gray, quad):
    """Rata-rata magnitudo gradien sepanjang keliling segiempat (0..~1)."""
    gx = cv2.Sobel(gray, cv2.CV_32F, 1, 0, ksize=3)
    gy = cv2.Sobel(gray, cv2.CV_32F, 0, 1, ksize=3)
    mag = cv2.magnitude(gx, gy)
    h, w = gray.shape
    vals = []
    for i in range(4):
        p1, p2 = quad[i], quad[(i + 1) % 4]
        n = max(int(np.linalg.norm(p2 - p1)), 1)
        xs = np.linspace(p1[0], p2[0], n).astype(int)
        ys = np.linspace(p1[1], p2[1], n).astype(int)
        ok = (xs >= 1) & (xs < w - 1) & (ys >= 1) & (ys < h - 1)
        if ok.sum() > 10:
            vals.append(mag[ys[ok], xs[ok]].mean())
    return float(np.mean(vals)) / 255.0 if vals else 0.0


def _validasi_dan_skor(quad, img_area, gray):
    quad = urutkan_sudut(quad)
    if not cv2.isContourConvex(quad.astype(np.int32).reshape(-1, 1, 2)):
        return None
    area = cv2.contourArea(quad)
    rasio_luas = area / float(img_area)
    if rasio_luas < 0.12 or rasio_luas > 0.985:
        return None
    tl, tr, br, bl = quad
    lebar = max(np.linalg.norm(tr - tl), np.linalg.norm(br - bl))
    tinggi = max(np.linalg.norm(bl - tl), np.linalg.norm(br - tr))
    if tinggi < 50 or lebar < 80:
        return None
    rasio = lebar / tinggi
    if rasio < 1.12 or rasio > 2.05:  # KK landscape ~1.41, beri toleransi perspektif
        return None
    # sisi berhadapan tidak boleh timpang ekstrem (perspektif wajar saja)
    atas, bawah = np.linalg.norm(tr - tl), np.linalg.norm(br - bl)
    kiri, kanan = np.linalg.norm(bl - tl), np.linalg.norm(br - tr)
    if min(atas, bawah) / max(atas, bawah) < 0.55:
        return None
    if min(kiri, kanan) / max(kiri, kanan) < 0.55:
        return None
    angs = _sudut_interior(quad)
    if min(angs) < 50 or max(angs) > 130:
        return None
    tepi = _dukungan_tepi(gray, quad)
    # skor: dukungan tepi dominan, bonus luas wajar & rasio dekat 1.41 & sudut siku
    skor = (min(tepi, 1.0) * 0.55
            + (1 - min(abs(rasio - 1.41) / 0.7, 1)) * 0.15
            + min(rasio_luas / 0.6, 1) * 0.15
            + (1 - min(np.mean([abs(a - 90) for a in angs]) / 40, 1)) * 0.15)
    return quad, float(skor), float(tepi)


def deteksi_sudut(img):
    """-> (quad 4x2 float32 TL/TR/BR/BL, skor, dukungan_tepi) atau None."""
    h, w = img.shape[:2]
    skala = 1000.0 / max(h, w) if max(h, w) > 1000 else 1.0
    kecil = cv2.resize(img, (int(w * skala), int(h * skala))) if skala < 1 else img.copy()
    gray = cv2.cvtColor(kecil, cv2.COLOR_BGR2GRAY)
    gray_blur = cv2.GaussianBlur(gray, (5, 5), 0)

    peta_tepi = []
    peta_tepi.append(cv2.Canny(gray_blur, 50, 150))
    for ch in cv2.split(cv2.GaussianBlur(kecil, (5, 5), 0)):
        peta_tepi.append(cv2.Canny(ch, 50, 150))
    _, otsu = cv2.threshold(gray_blur, 0, 255, cv2.THRESH_BINARY + cv2.THRESH_OTSU)
    peta_tepi.append(otsu)
    peta_tepi.append(cv2.bitwise_not(otsu))

    kandidat = []
    kernel = cv2.getStructuringElement(cv2.MORPH_RECT, (5, 5))
    for peta in peta_tepi:
        tutup = cv2.morphologyEx(peta, cv2.MORPH_CLOSE, kernel, iterations=2)
        cnts, _ = cv2.findContours(tutup, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
        cnts = sorted(cnts, key=cv2.contourArea, reverse=True)[:6]
        for c in cnts:
            peri = cv2.arcLength(c, True)
            for eps in (0.01, 0.02, 0.03, 0.04):
                approx = cv2.approxPolyDP(c, eps * peri, True)
                if len(approx) == 4:
                    hasil = _validasi_dan_skor(approx.reshape(4, 2).astype(np.float32),
                                               kecil.shape[0] * kecil.shape[1], gray)
                    if hasil:
                        kandidat.append(hasil)
                    break
            # fallback: convex hull -> approx (tepi KK kadang patah)
            hull = cv2.convexHull(c)
            peri = cv2.arcLength(hull, True)
            for eps in (0.01, 0.02, 0.03):
                approx = cv2.approxPolyDP(hull, eps * peri, True)
                if len(approx) == 4:
                    hasil = _validasi_dan_skor(approx.reshape(4, 2).astype(np.float32),
                                               kecil.shape[0] * kecil.shape[1], gray)
                    if hasil:
                        kandidat.append(hasil)
                    break

    if not kandidat:
        return None
    # gabung kandidat nyaris sama: ambil skor tertinggi; syarat keyakinan minimum
    kandidat.sort(key=lambda k: k[1], reverse=True)
    quad, skor, tepi = kandidat[0]
    if skor < 0.65 or tepi < 0.06:
        return None
    return quad / skala, skor, tepi


def luruskan(img, quad, margin_ratio=0.012):
    """Warp perspektif ke persegi landscape; margin kecil agar tepi tak terpotong."""
    tl, tr, br, bl = quad
    lebar = int(max(np.linalg.norm(tr - tl), np.linalg.norm(br - bl)))
    tinggi = int(max(np.linalg.norm(bl - tl), np.linalg.norm(br - tr)))
    mx, my = int(lebar * margin_ratio), int(tinggi * margin_ratio)
    dst = np.float32([[mx, my], [lebar + mx - 1, my],
                      [lebar + mx - 1, tinggi + my - 1], [mx, tinggi + my - 1]])
    M = cv2.getPerspectiveTransform(np.float32(quad), dst)
    return cv2.warpPerspective(img, M, (lebar + 2 * mx, tinggi + 2 * my),
                               borderMode=cv2.BORDER_REPLICATE)
PYTHON;
    }

    public static string $lastError = '';

    public static function getLastError(): string
    {
        return self::$lastError;
    }

    /**
     * Jalankan RapidOCR pada gambar dan dapatkan array elemen JSON
     *
     * Prioritas engine:
     * 1. Binary lokal (bin/rapidocr/)
     * 2. Python Runner Script (Auto-detect library, writable HOME, multi-package support)
     */
    public static function executeOcr(string $imagePath): array
    {
        $ext              = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
        $tempInputWithExt = null;
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'bmp'])) {
            $tempInputWithExt = sys_get_temp_dir() . '/ocr_in_' . md5($imagePath . uniqid('', true)) . '.jpg';
            @copy($imagePath, $tempInputWithExt);
            $targetOcrFile = $tempInputWithExt;
        } else {
            $targetOcrFile = $imagePath;
        }
        $escapedImage = escapeshellarg($targetOcrFile);

        // 1. Coba binary executable lokal jika ada (win64 / linux64)
        $bin = self::getRapidOcrBinary();
        if (file_exists($bin)) {
            $escapedBin = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') ? '"' . $bin . '"' : escapeshellarg($bin);
            $cmd        = "{$escapedBin} {$escapedImage} 2>&1";
            $outputArray = [];
            @exec($cmd, $outputArray, $returnVar);

            $jsonStr = implode("\n", $outputArray);
            $items   = json_decode($jsonStr, true);
            if (is_array($items) && ! empty($items)) {
                if ($tempInputWithExt && file_exists($tempInputWithExt)) {
                    @unlink($tempInputWithExt);
                }
                return $items;
            }
        }

        // 2. Python Runner Script (Bulletproof untuk cPanel, Docker, VPS, Linux & Windows)
        $pyScript = <<<'PYTHON'
import os, sys, tempfile, glob, json

# 1. Kumpulkan kemungkinan direktori home pengguna hosting untuk sys.path
candidate_homes = []
if os.environ.get('REAL_USER_HOME'):
    candidate_homes.append(os.environ['REAL_USER_HOME'])
if os.environ.get('HOME') and os.environ.get('HOME') != '/tmp':
    candidate_homes.append(os.environ['HOME'])
try:
    import pwd
    candidate_homes.append(pwd.getpwuid(os.getuid()).pw_dir)
except Exception:
    pass
try:
    h = os.path.expanduser('~')
    if h and h != '/tmp':
        candidate_homes.append(h)
except Exception:
    pass

# 2. Sisipkan direktori site-packages lokal jika paket diinstall via pip --user atau virtualenv
patterns = []
for h in set(candidate_homes):
    if h and os.path.isdir(h):
        patterns.append(os.path.join(h, '.local/lib/python*/site-packages'))
        patterns.append(os.path.join(h, 'virtualenv/*/lib/python*/site-packages'))
        patterns.append(os.path.join(h, '.local/share/virtualenvs/*/lib/python*/site-packages'))

patterns.extend([
    '/root/.local/lib/python*/site-packages',
    '/var/www/.local/lib/python*/site-packages',
])

for pat in patterns:
    try:
        for sp in glob.glob(pat):
            if sp not in sys.path and os.path.isdir(sp):
                sys.path.insert(0, sp)
    except Exception:
        pass

# 3. Pastikan folder cache model RapidOCR/PaddleOCR writable (/tmp)
tmp_dir = tempfile.gettempdir()
os.environ['RAPIDOCR_HOME'] = os.environ.get('RAPIDOCR_HOME') or os.path.join(tmp_dir, '.rapidocr')
os.environ['PADDLE_HOME'] = os.environ.get('PADDLE_HOME') or os.path.join(tmp_dir, '.paddleocr')
os.environ['PYTHONIOENCODING'] = 'utf-8'

# Batasi alokasi thread & memori ONNX Runtime / BLAS agar hemat RAM di shared hosting
os.environ['OMP_NUM_THREADS'] = '1'
os.environ['OPENBLAS_NUM_THREADS'] = '1'
os.environ['MKL_NUM_THREADS'] = '1'
os.environ['VECLIB_MAXIMUM_THREADS'] = '1'
os.environ['NUMEXPR_NUM_THREADS'] = '1'

try:
    if 'HOME' not in os.environ or not os.access(os.environ.get('HOME', '/'), os.W_OK):
        os.environ['HOME'] = tmp_dir
except Exception:
    os.environ['HOME'] = tmp_dir

# 4. Jalankan Engine RapidOCR (Low-Memory Mode untuk Shared Hosting)
try:
    try:
        from rapidocr import RapidOCR
    except ImportError:
        from rapidocr_onnxruntime import RapidOCR

    # Inisialisasi engine dengan mode hemat memori
    try:
        engine = RapidOCR(rec_batch_num=1, intra_op_num_threads=1)
    except Exception:
        try:
            engine = RapidOCR()
            if hasattr(engine, 'cfg') and hasattr(engine.cfg, 'Rec'):
                engine.cfg.Rec.rec_batch_num = 1
        except Exception:
            engine = RapidOCR()

    # Pastikan ukuran gambar tidak melebihi 1400px untuk mencegah std::bad_alloc (Out of Memory)
    target_input = sys.argv[1]
    try:
        import cv2
        raw_img = cv2.imread(sys.argv[1])
        if raw_img is not None:
            ih, iw = raw_img.shape[:2]
            max_d = 1400
            if max(ih, iw) > max_d:
                scale = max_d / float(max(ih, iw))
                raw_img = cv2.resize(raw_img, (int(iw * scale), int(ih * scale)), interpolation=cv2.INTER_AREA)
            target_input = raw_img
    except Exception:
        target_input = sys.argv[1]

    res = engine(target_input)
    def to_clean_box(b):
        try:
            if hasattr(b, 'tolist'):
                b = b.tolist()
            # Jika array 3D berlapis [[[x, y], ...]]
            while isinstance(b, (list, tuple)) and len(b) == 1 and isinstance(b[0], (list, tuple)):
                b = b[0]
            # Jika flat 8 angka: [x1, y1, x2, y2, x3, y3, x4, y4]
            if isinstance(b, (list, tuple)) and len(b) == 8 and isinstance(b[0], (int, float)):
                return [[float(b[0]), float(b[1])], [float(b[2]), float(b[3])], [float(b[4]), float(b[5])], [float(b[6]), float(b[7])]]
            # Jika flat 4 angka: [xmin, ymin, xmax, ymax]
            if isinstance(b, (list, tuple)) and len(b) == 4 and isinstance(b[0], (int, float)):
                return [[float(b[0]), float(b[1])], [float(b[2]), float(b[1])], [float(b[2]), float(b[3])], [float(b[0]), float(b[3])]]
            # Jika daftar titik standar: [[x, y], ...]
            if isinstance(b, (list, tuple)):
                pts = []
                for pt in b:
                    if hasattr(pt, 'tolist'):
                        pt = pt.tolist()
                    if isinstance(pt, (list, tuple)) and len(pt) >= 2:
                        pts.append([float(pt[0]), float(pt[1])])
                if len(pts) >= 4:
                    return pts
            return b
        except Exception:
            return b

    def to_clean_score(s):
        try:
            if hasattr(s, 'mean'):
                return float(s.mean())
            if hasattr(s, 'flatten'):
                flat = s.flatten()
                if len(flat) > 0:
                    return float(flat.mean() if hasattr(flat, 'mean') else flat[0])
                return 1.0
            if isinstance(s, (list, tuple)):
                if len(s) > 0:
                    return float(sum(float(x) for x in s) / len(s))
                return 1.0
            return float(s)
        except Exception:
            return 1.0

    def to_clean_text(t):
        try:
            if isinstance(t, (list, tuple)):
                return ' '.join(str(x) for x in t)
            return str(t)
        except Exception:
            return ''

    items = []

    # Pola 1: Format objek resmi RapidOCROutput (versi PP-OCRv4 terbaru di server)
    if hasattr(res, 'boxes') and hasattr(res, 'txts') and res.boxes is not None and res.txts is not None:
        boxes = res.boxes
        txts = res.txts
        scores = getattr(res, 'scores', None)
        for i in range(len(txts)):
            b = to_clean_box(boxes[i])
            t = to_clean_text(txts[i])
            s = to_clean_score(scores[i]) if (scores is not None and i < len(scores)) else 1.0
            items.append({'box': b, 'text': t, 'score': s})
    else:
        # Pola 2 & 3: Format tuple / list (res = (boxes, rec_res) atau res = [[box, text, score], ...])
        raw_0 = None
        raw_1 = None
        if isinstance(res, (tuple, list)):
            if len(res) > 0:
                raw_0 = res[0]
            if len(res) > 1:
                raw_1 = res[1]

        is_old_split = False
        if raw_0 is not None and raw_1 is not None and hasattr(raw_0, '__len__') and hasattr(raw_1, '__len__'):
            try:
                if len(raw_0) > 0 and len(raw_1) == len(raw_0):
                    first_rec = raw_1[0]
                    if isinstance(first_rec, (tuple, list, str)):
                        is_old_split = True
            except Exception:
                is_old_split = False

        if is_old_split:
            for i in range(len(raw_0)):
                b = to_clean_box(raw_0[i])
                rec = raw_1[i]
                if isinstance(rec, (tuple, list)):
                    txt = to_clean_text(rec[0])
                    sc = to_clean_score(rec[1]) if len(rec) > 1 else 1.0
                else:
                    txt = to_clean_text(rec)
                    sc = 1.0
                items.append({'box': b, 'text': txt, 'score': sc})
        else:
            cand_boxes = raw_0 if raw_0 is not None else res
            if cand_boxes is not None:
                for r in cand_boxes:
                    if r is None or not hasattr(r, '__len__') or len(r) < 2:
                        continue
                    box = to_clean_box(r[0])
                    if len(r) >= 3:
                        text = to_clean_text(r[1])
                        score = to_clean_score(r[2])
                    elif len(r) == 2:
                        if isinstance(r[1], (tuple, list)) and len(r[1]) >= 2:
                            text = to_clean_text(r[1][0])
                            score = to_clean_score(r[1][1])
                        else:
                            text = to_clean_text(r[1])
                            score = 1.0
                    else:
                        continue
                    items.append({'box': box, 'text': text, 'score': score})

    # ensure_ascii=True menjamin output murni karakter ASCII (aman di semua console/shell encoding)
    print('__OCR_JSON_START__' + json.dumps(items, ensure_ascii=True) + '__OCR_JSON_END__')
except Exception as e:
    import traceback
    err_tb = traceback.format_exc()
    err_str = str(e)
    if 'bad_alloc' in err_tb or 'bad_alloc' in err_str:
        err_str = 'Server hosting kehabisan memori RAM (Out of Memory / std::bad_alloc). Batas RAM akun shared hosting tidak mencukupi untuk memproses foto resolusi ini.'
    print('__OCR_ERROR_START__' + err_str + '\n' + err_tb + '__OCR_ERROR_END__')
    print('__OCR_JSON_START__[]__OCR_JSON_END__')
PYTHON;

        $scriptPath = sys_get_temp_dir() . '/rapidocr_run_' . md5(uniqid((string) mt_rand(), true)) . '.py';
        file_put_contents($scriptPath, $pyScript);

        $userHome     = self::getUserHomeDir();
        $isWin        = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
        $pyCandidates = $isWin 
            ? ['python', 'python3'] 
            : ['python3', '/usr/bin/python3', '/usr/local/bin/python3', 'python'];

        $lastCmdOutput = '';
        $lastErrorMsg  = '';

        foreach ($pyCandidates as $pyCmd) {
            $prefix = '';
            if (! $isWin) {
                $prefix = 'export PYTHONIOENCODING=utf-8; export RAPIDOCR_HOME=/tmp/.rapidocr; export PADDLE_HOME=/tmp/.paddleocr; export OMP_NUM_THREADS=1; export OPENBLAS_NUM_THREADS=1; ';
                if (! empty($userHome)) {
                    $prefix .= 'export REAL_USER_HOME=' . escapeshellarg($userHome) . '; ';
                }
            }
            $cmd = "{$prefix}{$pyCmd} " . escapeshellarg($scriptPath) . " {$escapedImage} 2>&1";
            $outputArray = [];
            @exec($cmd, $outputArray, $returnVar);

            $rawOutput     = implode("\n", $outputArray);
            $lastCmdOutput = $rawOutput;

            if (preg_match('/__OCR_ERROR_START__(.*?)__OCR_ERROR_END__/s', $rawOutput, $errMatch)) {
                $lastErrorMsg = trim($errMatch[1]);
            }

            if (preg_match('/__OCR_JSON_START__(.*?)__OCR_JSON_END__/s', $rawOutput, $jsonMatch)) {
                $items = json_decode($jsonMatch[1], true);
                if (is_array($items) && ! empty($items)) {
                    @unlink($scriptPath);
                    if ($tempInputWithExt && file_exists($tempInputWithExt)) {
                        @unlink($tempInputWithExt);
                    }
                    self::$lastError = '';
                    return $items;
                }
            }
        }

        @unlink($scriptPath);
        if ($tempInputWithExt && file_exists($tempInputWithExt)) {
            @unlink($tempInputWithExt);
        }

        $errFinal = $lastErrorMsg ?: substr($lastCmdOutput, 0, 800);
        self::$lastError = $errFinal;
        log_message('error', 'RapidOCR Execution Failed. CMD Output: ' . $errFinal);

        return [];
    }

    /**
     * Putar gambar dengan sudut tertentu (+90, -90, 180)
     */
    public static function rotateImage(string $imagePath, int $angle): string
    {
        if (! function_exists('imagecreatefromjpeg') || ! function_exists('imagerotate')) {
            return $imagePath;
        }

        $img = @imagecreatefromstring(file_get_contents($imagePath));
        if (! $img) {
            return $imagePath;
        }

        $rotated = imagerotate($img, $angle, 0);
        if (! $rotated) {
            imagedestroy($img);

            return $imagePath;
        }

        $rotatedPath = sys_get_temp_dir() . '/ocr_rot_' . md5($imagePath . $angle) . '.jpg';
        imagejpeg($rotated, $rotatedPath, 92);
        imagedestroy($img);
        imagedestroy($rotated);

        return $rotatedPath;
    }

    /**
     * Pastikan orientasi gambar Kartu Keluarga dalam posisi Landscape (Lebar > Tinggi)
     */
    public static function autoEnsureLandscape(string $imagePath): string
    {
        // 1. Koreksi orientasi EXIF jika ada (foto kamera smartphone)
        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data($imagePath);
            if (! empty($exif['Orientation'])) {
                $angle = 0;
                switch ($exif['Orientation']) {
                    case 3:
                        $angle = 180;
                        break;
                    case 6:
                        $angle = -90;
                        break;
                    case 8:
                        $angle = 90;
                        break;
                }
                if ($angle !== 0) {
                    $imagePath = self::rotateImage($imagePath, $angle);
                }
            }
        }

        // 2. Jika tinggi > lebar (Portrait), putar 90 derajat ke Landscape
        $size = @getimagesize($imagePath);
        if ($size && $size[0] < $size[1]) {
            return self::rotateImage($imagePath, 90);
        }

        return $imagePath;
    }

    /**
     * Perkecil resolusi gambar (Downscale) maksimal 1400px untuk menghemat RAM shared hosting
     * Mencegah crash error std::bad_alloc (Out of Memory) pada ONNX Runtime
     */
    public static function resizeForOcr(string $imagePath, int $maxDimension = 1400): string
    {
        $size = @getimagesize($imagePath);
        if (! $size) {
            return $imagePath;
        }

        $w = $size[0];
        $h = $size[1];

        // Jika ukuran gambar sudah hemat RAM (<= maxDimension), tidak perlu resize
        if ($w <= $maxDimension && $h <= $maxDimension) {
            return $imagePath;
        }

        if (! function_exists('imagecreatefromjpeg') || ! function_exists('imagecreatetruecolor')) {
            return $imagePath;
        }

        if ($w >= $h) {
            $newW = $maxDimension;
            $newH = (int) round(($h / $w) * $maxDimension);
        } else {
            $newH = $maxDimension;
            $newW = (int) round(($w / $h) * $maxDimension);
        }

        $data = @file_get_contents($imagePath);
        if (! $data) {
            return $imagePath;
        }

        $src = @imagecreatefromstring($data);
        if (! $src) {
            return $imagePath;
        }

        $dst = imagecreatetruecolor($newW, $newH);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);

        $resizedPath = sys_get_temp_dir() . '/ocr_res_' . md5($imagePath . @filemtime($imagePath)) . '.jpg';
        imagejpeg($dst, $resizedPath, 90);

        imagedestroy($src);
        imagedestroy($dst);

        return $resizedPath;
    }

    /**
     * Jalankan OCR pada kandidat gambar berurutan dan pilih hasil paling
     * lengkap. Berhenti dini bila kandidat sudah lengkap (hemat shared
     * hosting) atau server kehabisan memori. Tahap utama (hasil lurus vs
     * foto asli) wajib membandingkan semua kandidat: hasil 1 anggota yang
     * tampak lengkap bisa menyembunyikan anggota lain yang terbaca di
     * kandidat berikutnya (temuan uji live v1.2.20).
     *
     * @param array<int,array{nama:string,path:string}> $kandidat
     * @return array{hasil:array,terpilih:string,skor:int,lengkap:bool,jumlah_anggota:int}
     */
    private static function ocrKandidatTerbaik(array $kandidat, array &$createdTempFiles, bool $berhentiDini = true): array
    {
        $terbaik = ['status' => false, 'header' => [], 'members' => []];
        $namaTerpilih = '';
        $skorTerbaik = -1;
        $lengkap = false;

        foreach ($kandidat as $k) {
            if (empty($k['path']) || ! file_exists($k['path'])) {
                continue;
            }
            $items = self::executeOcr($k['path']);
            $hasil = self::parseRapidOcrData($items);
            $nilai = self::nilaiKelengkapan($hasil);
            log_message('info', 'OCR kandidat ' . $k['nama'] . ': skor kelengkapan ' . $nilai['skor'] . ($nilai['lengkap'] ? ' (lengkap)' : ''));
            if ($nilai['skor'] > $skorTerbaik) {
                $terbaik = $hasil;
                $namaTerpilih = $k['nama'];
                $skorTerbaik = $nilai['skor'];
                $lengkap = $nilai['lengkap'];
            }
            if ($berhentiDini && $nilai['lengkap']) {
                break;
            }
            if (strpos(self::$lastError, 'bad_alloc') !== false || strpos(self::$lastError, 'Out of Memory') !== false) {
                self::$lastError = 'Server hosting kehabisan RAM (Out of Memory / std::bad_alloc). Batas RAM akun shared hosting ini terlalu kecil untuk memproses foto Kartu Keluarga. Silakan gunakan menu Impor PDF KK atau kompres resolusi foto menjadi lebih kecil.';
                break;
            }
        }

        return [
            'hasil' => $terbaik, 'terpilih' => $namaTerpilih, 'skor' => max($skorTerbaik, 0),
            'lengkap' => $lengkap, 'jumlah_anggota' => count((array) ($terbaik['members'] ?? [])),
        ];
    }

    /**
     * Parse foto KK unggahan. Hasil menyertakan 'scan_meta' (sudut, skor,
     * peringatan kualitas, kandidat terpilih). Bila $simpanGambarKerja,
     * salinan gambar kerja + hasil lurus disimpan sebagai berkas sementara
     * acak dan path-nya ada di scan_meta — pemanggil wajib menghapusnya.
     */
    public static function parseImage(string $imagePath, string $originalFilename = '', bool $simpanGambarKerja = false): array
    {
        $targetImage = $imagePath;
        $ext         = strtolower(pathinfo($originalFilename ?: $imagePath, PATHINFO_EXTENSION));
        $createdTempFiles = [];

        if ($ext === 'pdf') {
            $extracted = self::extractImageFromPdf($imagePath);
            if ($extracted) {
                $targetImage = $extracted;
                $createdTempFiles[] = $extracted;
            }
        }

        // Pastikan posisi gambar Landscape dan ukuran aman untuk memori hosting
        $landscapeImage = self::autoEnsureLandscape($targetImage);
        if ($landscapeImage !== $targetImage && $landscapeImage !== $imagePath) {
            $createdTempFiles[] = $landscapeImage;
        }

        $fixedImage = self::resizeForOcr($landscapeImage, 1400);
        if ($fixedImage !== $landscapeImage && $fixedImage !== $imagePath) {
            $createdTempFiles[] = $fixedImage;
        }

        // Deteksi sudut + kualitas; ragu/gagal -> foto asli (perilaku lama).
        $meta = self::deteksiDanLuruskan($fixedImage);
        $lurusImage = $meta['path_lurus'];
        if ($lurusImage) {
            $createdTempFiles[] = $lurusImage;
        }

        try {
            $kandidat = [];
            if ($lurusImage) {
                $kandidat[] = ['nama' => 'hasil lurus otomatis', 'path' => $lurusImage];
            }
            $kandidat[] = ['nama' => 'foto asli', 'path' => $fixedImage];

            // Bandingkan hasil lurus dan foto asli selalu (maks 2 OCR):
            // berhenti dini pada 1 anggota lengkap pernah menyembunyikan
            // anggota lain. Kontras+sharpen dicoba bila belum lengkap atau
            // anggota terbaca < 3; rotasi hanya bila masih belum lengkap.
            $pilih = self::ocrKandidatTerbaik($kandidat, $createdTempFiles, false);
            $result = $pilih['hasil'];

            if ((! $pilih['lengkap'] || $pilih['jumlah_anggota'] < 3) && strpos(self::$lastError, 'kehabisan RAM') === false) {
                $preprocessed = self::preprocessImage($lurusImage ?: $fixedImage);
                if ($preprocessed !== ($lurusImage ?: $fixedImage)) {
                    $createdTempFiles[] = $preprocessed;
                    $pilih2 = self::ocrKandidatTerbaik(
                        [['nama' => 'kontras+sharpen', 'path' => $preprocessed]],
                        $createdTempFiles
                    );
                    if ($pilih2['skor'] > $pilih['skor']) {
                        $pilih = $pilih2;
                        $result = $pilih2['hasil'];
                    }
                }
            }
            if (! $pilih['lengkap'] && strpos(self::$lastError, 'kehabisan RAM') === false) {
                $lanjutan = [];
                foreach ([90, -90, 180] as $angle) {
                    $rotatedPath = self::rotateImage($fixedImage, $angle);
                    if ($rotatedPath !== $fixedImage) {
                        $createdTempFiles[] = $rotatedPath;
                        $lanjutan[] = ['nama' => 'rotasi ' . $angle, 'path' => $rotatedPath];
                    }
                }
                if ($lanjutan) {
                    $pilih2 = self::ocrKandidatTerbaik($lanjutan, $createdTempFiles);
                    if ($pilih2['skor'] > $pilih['skor']) {
                        $pilih = $pilih2;
                        $result = $pilih2['hasil'];
                    }
                }
            }

            $meta['kandidat_terpilih'] = $pilih['terpilih'];
            $meta['skor_kelengkapan'] = $pilih['skor'];
            $meta['lengkap'] = $pilih['lengkap'];
            unset($meta['path_lurus']);

            if ($simpanGambarKerja) {
                $kerja = sys_get_temp_dir() . '/ocr_kerja_' . bin2hex(random_bytes(8)) . '.jpg';
                if (@copy($fixedImage, $kerja)) {
                    $meta['berkas_kerja'] = $kerja;
                }
                if ($lurusImage) {
                    $lurusSimpan = sys_get_temp_dir() . '/ocr_lurus_' . bin2hex(random_bytes(8)) . '.jpg';
                    if (@copy($lurusImage, $lurusSimpan)) {
                        $meta['berkas_lurus'] = $lurusSimpan;
                    }
                }
            }
            $result['scan_meta'] = $meta;
            self::$lastScanMeta = $meta;

            return $result;
        } finally {
            foreach (array_unique($createdTempFiles) as $tmp) {
                if ($tmp && $tmp !== $imagePath && file_exists($tmp)) {
                    @unlink($tmp);
                }
            }
        }
    }

    /**
     * Scan ulang dari gambar kerja yang sudah tersimpan di sesi operator:
     * warp dari titik manual operator, atau foto asli bila $titikManual null.
     * Hasil menyertakan scan_meta termasuk berkas_lurus baru (pemanggil
     * mengganti berkas lama dan menghapusnya).
     */
    public static function parseGambarKerja(string $gambarKerja, ?array $titikManual = null): array
    {
        $createdTempFiles = [];
        $meta = [
            'sudut' => $titikManual, 'skor' => $titikManual ? 1.0 : 0.0,
            'sumber' => $titikManual ? 'manual' : 'asli', 'peringatan' => [],
            'lebar' => 0, 'tinggi' => 0, 'luas_rasio' => null,
        ];
        $lurusImage = null;
        if ($titikManual !== null) {
            $meta = self::deteksiDanLuruskan($gambarKerja, $titikManual);
            $lurusImage = $meta['path_lurus'];
            if ($lurusImage) {
                $createdTempFiles[] = $lurusImage;
            }
        }

        try {
            $kandidat = [];
            if ($lurusImage) {
                $kandidat[] = ['nama' => 'hasil lurus manual', 'path' => $lurusImage];
            }
            $kandidat[] = ['nama' => 'foto asli', 'path' => $gambarKerja];
            $pilih = self::ocrKandidatTerbaik($kandidat, $createdTempFiles, false);
            $result = $pilih['hasil'];

            if ((! $pilih['lengkap'] || $pilih['jumlah_anggota'] < 3) && strpos(self::$lastError, 'kehabisan RAM') === false) {
                $preprocessed = self::preprocessImage($lurusImage ?: $gambarKerja);
                if ($preprocessed !== ($lurusImage ?: $gambarKerja)) {
                    $createdTempFiles[] = $preprocessed;
                    $pilih2 = self::ocrKandidatTerbaik(
                        [['nama' => 'kontras+sharpen', 'path' => $preprocessed]],
                        $createdTempFiles
                    );
                    if ($pilih2['skor'] > $pilih['skor']) {
                        $pilih = $pilih2;
                        $result = $pilih2['hasil'];
                    }
                }
            }

            $meta['kandidat_terpilih'] = $pilih['terpilih'];
            $meta['skor_kelengkapan'] = $pilih['skor'];
            $meta['lengkap'] = $pilih['lengkap'];
            unset($meta['path_lurus']);
            if ($lurusImage) {
                $lurusSimpan = sys_get_temp_dir() . '/ocr_lurus_' . bin2hex(random_bytes(8)) . '.jpg';
                if (@copy($lurusImage, $lurusSimpan)) {
                    $meta['berkas_lurus'] = $lurusSimpan;
                }
            }
            $result['scan_meta'] = $meta;
            self::$lastScanMeta = $meta;

            return $result;
        } finally {
            foreach (array_unique($createdTempFiles) as $tmp) {
                if ($tmp && $tmp !== $gambarKerja && file_exists($tmp)) {
                    @unlink($tmp);
                }
            }
        }
    }

    /**
     * Ekstrak koordinat [x, y, maxX, maxY] dari berbagai variasi format box RapidOCR
     * Mendukung: 2D 4-titik [[x,y],...], 3D nested [[[x,y],...]], flat 8 angka, flat 4 angka, dan flat 2 angka [x,y]
     */
    public static function extractBoxCoords($box): array
    {
        if (! is_array($box) || empty($box)) {
            return [0.0, 0.0, 0.0, 0.0];
        }

        // Unwrap jika nested array: [[[x, y], ...]]
        while (isset($box[0]) && is_array($box[0]) && count($box) === 1 && (is_array($box[0][0] ?? null) || is_numeric($box[0][0] ?? null))) {
            $box = $box[0];
        }

        // Format 1: Standar 4 titik [[x1, y1], [x2, y2], [x3, y3], [x4, y4]]
        if (isset($box[0]) && is_array($box[0])) {
            $x    = (float) ($box[0][0] ?? 0);
            $y    = (float) ($box[0][1] ?? 0);
            $maxX = isset($box[1][0]) ? (float) $box[1][0] : $x;
            $maxY = isset($box[2][1]) ? (float) $box[2][1] : $y;

            return [$x, $y, $maxX, $maxY];
        }

        // Format 2: Flat list 8 angka [x1, y1, x2, y2, x3, y3, x4, y4]
        if (count($box) >= 8 && is_numeric($box[0])) {
            $x    = (float) $box[0];
            $y    = (float) $box[1];
            $maxX = (float) $box[2];
            $maxY = (float) $box[5];

            return [$x, $y, $maxX, $maxY];
        }

        // Format 3: Flat list 4 angka [xmin, ymin, xmax, ymax]
        if (count($box) >= 4 && is_numeric($box[0])) {
            $x    = (float) $box[0];
            $y    = (float) $box[1];
            $maxX = (float) $box[2];
            $maxY = (float) $box[3];

            return [$x, $y, $maxX, $maxY];
        }

        // Format 4: Flat list 2 angka [x, y] (Format titik koordinat tunggal)
        if (count($box) >= 2 && is_numeric($box[0])) {
            $x = (float) $box[0];
            $y = (float) ($box[1] ?? 0);

            return [$x, $y, $x, $y];
        }

        return [0.0, 0.0, 0.0, 0.0];
    }

    public static function parseRapidOcrData(array $items): array
    {
        $header = [
            'no_kk'           => '',
            'kepala_keluarga' => '',
            'alamat'          => '',
            'rt'              => '001',
            'rw'              => '001',
            'desa'            => '',
            'kecamatan'       => '',
            'kabupaten'       => '',
            'provinsi'        => '',
            'tgl_cetak'       => date('Y-m-d'),
        ];

        if (empty($items)) {
            return [
                'header'   => $header,
                'members'  => [],
                'raw_text' => '',
            ];
        }

        // Hitung estimasi tinggi gambar dari Y max untuk menentukan threshold Y yang proporsional
        $maxY = 720;
        foreach ($items as $it) {
            [$bx, $by, $bMaxX, $bMaxY] = self::extractBoxCoords($it['box'] ?? null);
            if ($by > $maxY) {
                $maxY = $by;
            }
            if ($bMaxY > $maxY) {
                $maxY = $bMaxY;
            }
        }
        $yThreshold = max(6, (int) round(8 * ($maxY / 720)));

        // Kelompokkan item menjadi baris-baris horizontal
        $lines = [];
        foreach ($items as $item) {
            $text = trim($item['text'] ?? '');
            if ($text === '') {
                continue;
            }
            [$x, $y, $maxX, $curMaxY] = self::extractBoxCoords($item['box'] ?? null);

            $itemHasNik = (bool) preg_match('/\b\d{16}\b/', $text);

            $foundLine = false;
            foreach ($lines as &$line) {
                if (abs($line['y'] - $y) <= $yThreshold) {
                    $lineHasNik = false;
                    foreach ($line['items'] as $li) {
                        if (preg_match('/\b\d{16}\b/', $li['text'])) {
                            $lineHasNik = true;
                            break;
                        }
                    }

                    if ($itemHasNik && $lineHasNik) {
                        continue;
                    }

                    $line['items'][] = ['x' => $x, 'text' => $text];
                    $foundLine       = true;

                    break;
                }
            }
            if (! $foundLine) {
                $lines[] = [
                    'y'     => $y,
                    'items' => [['x' => $x, 'text' => $text]],
                ];
            }
        }

        // Fallback jika pengelompokan baris menghasilkan <= 2 baris (misal koordinat Y seragam/gagal)
        if (count($lines) <= 2 && count($items) > 10) {
            $fallbackLines = [];
            $curLine       = [];
            foreach ($items as $item) {
                $text = trim($item['text'] ?? '');
                if ($text === '') {
                    continue;
                }
                [$x, $y, $maxX, $maxY] = self::extractBoxCoords($item['box'] ?? null);

                // Baris baru jika penomoran tabel 1..10 atau kata kunci field formulir
                $isNewRow = (bool) preg_match('/^\b(1|2|3|4|5|6|7|8|9|10)\b$/', $text)
                    || (bool) preg_match('/^(?:Nama\s*Kepala|Alamat|RT\s*[\/\-]?\s*RW|Desa|Kecamatan|Kabupaten|Kode\s*Pos|No\b)/i', $text);

                if ($isNewRow && ! empty($curLine)) {
                    $fallbackLines[] = ['y' => 0, 'items' => $curLine];
                    $curLine         = [];
                }
                $curLine[] = ['x' => $x, 'text' => $text];
            }
            if (! empty($curLine)) {
                $fallbackLines[] = ['y' => 0, 'items' => $curLine];
            }
            if (count($fallbackLines) > count($lines)) {
                $lines = $fallbackLines;
            }
        }

        // 1. Urutkan baris dari ATAS ke BAWAH (posisi Y) — Sangat krusial agar urutan dokumen teratur
        usort($lines, static function ($a, $b) {
            return $a['y'] <=> $b['y'];
        });

        // 2. Urutkan item dalam tiap baris dari KIRI ke KANAN (posisi X)
        $rawLineTexts = [];
        foreach ($lines as &$line) {
            usort($line['items'], static function ($a, $b) {
                return $a['x'] <=> $b['x'];
            });
            $line['full_text'] = implode(' ', array_column($line['items'], 'text'));
            $rawLineTexts[]    = $line['full_text'];
        }
        unset($line); // Hapus referensi dangling PHP

        // 3. Ekstraksi Nomor KK Terlebih Dahulu
        // Prioritas 1: Baris atas dokumen (6 baris pertama)
        foreach (array_slice($rawLineTexts, 0, 8) as $l) {
            if (preg_match('/(?:KARTU\s*KELUARGA|\bNo\b|\bNo\.?)\s*[\.\:\=\s]*(\d{16})/iu', $l, $m)) {
                $header['no_kk'] = $m[1];
                break;
            }
            if (empty($header['no_kk']) && preg_match('/\b(\d{16})\b/', $l, $m)) {
                $header['no_kk'] = $m[1];
                break;
            }
        }

        // Prioritas 2: Cari langsung di kotak item OCR yang berada di 300px teratas
        if (empty($header['no_kk'])) {
            foreach ($items as $it) {
                $t = trim($it['text'] ?? '');
                [$bx, $by, $bmx, $bmy] = self::extractBoxCoords($it['box'] ?? null);
                if ($by < 350) {
                    if (preg_match('/(?:KARTU\s*KELUARGA|\bNo\b|\bNo\.?)\s*[\.\:\=\s]*(\d{16})/i', $t, $m)) {
                        $header['no_kk'] = $m[1];
                        break;
                    }
                    if (preg_match('/\b(\d{16})\b/', $t, $m)) {
                        $header['no_kk'] = $m[1];
                        break;
                    }
                }
            }
        }

        // Prioritas 3: Cari 16-digit angka pertama yang diawali kode provinsi standar (11-99)
        if (empty($header['no_kk'])) {
            foreach ($rawLineTexts as $l) {
                $up = strtoupper($l);
                if (strpos($up, 'TANDA TANGAN') !== false || strpos($up, 'KEPALA DINAS') !== false || strpos($up, 'NIP') !== false) {
                    break;
                }
                if (preg_match('/\b([1-9]\d{15})\b/', $l, $m)) {
                    $header['no_kk'] = $m[1];
                    break;
                }
            }
        }

        // 4. Ekstraksi data Header KK lainnya
        foreach ($rawLineTexts as $line) {
            $upperLine = strtoupper($line);
            if (strpos($upperLine, 'TANDA TANGAN') !== false || strpos($upperLine, 'NIP') !== false || strpos($upperLine, 'BSRE') !== false) {
                continue;
            }

            if (preg_match('/Nama\s*[\/\.\-]?\s*Kepala\s*Keluarga\s*[:=：＝\s]*(.+)/iu', $line, $m)) {
                $rawNama                   = preg_replace('/(Kecamatan|Alamat|RT|RW|Kabupaten|Desa).*/iu', '', $m[1]);
                $header['kepala_keluarga'] = self::splitConcatenatedName(strtoupper(trim(preg_replace('/[^a-zA-Z\s\,\.\']/u', '', $rawNama))));
            }
            if (preg_match('/Alamat\s*[:=：＝\s]*(.+)/u', $line, $m)) {
                $rawAlamat        = preg_replace('/(Kabupaten|Kecamatan|Desa|Kode\s+Pos|RT|RW).*/iu', '', $m[1]);
                $header['alamat'] = self::splitConcatenatedName(strtoupper(trim(preg_replace('/[^a-zA-Z0-9\s\.\,\/]/u', '', $rawAlamat))));
            }
            if (preg_match('/RT\s*[\/\.\-]?\s*RW\s*[:=：＝\s]*(\d+)\s*[\/\.\-]\s*(\d+)/u', $line, $m)) {
                $header['rt'] = sprintf('%03d', (int) $m[1]);
                $header['rw'] = sprintf('%03d', (int) $m[2]);
            }
            if (preg_match('/Desa\s*[\/\.\-]?\s*Kelurahan\s*[:=：＝\s]*(.+)/u', $line, $m)) {
                $rawDesa        = preg_replace('/(Provinsi|Kecamatan|Kabupaten|Kode).*/iu', '', $m[1]);
                $header['desa'] = strtoupper(trim(preg_replace('/[^a-zA-Z\s]/u', '', $rawDesa)));
            }
            if (preg_match('/Kecamatan\s*[:=：＝\s]*(.+)/u', $line, $m)) {
                $rawKec              = preg_replace('/(Kabupaten|Provinsi|Desa|Kode).*/iu', '', $m[1]);
                $header['kecamatan'] = strtoupper(trim(preg_replace('/[^a-zA-Z\s]/u', '', $rawKec)));
            }
            if (preg_match('/Kabupaten\s*[\/\.\-]?\s*Kota\s*[:=：＝\s]*(.+)/u', $line, $m)) {
                $rawKab              = preg_replace('/(Provinsi|Kode\s+Pos).*/iu', '', $m[1]);
                $header['kabupaten'] = strtoupper(trim(preg_replace('/[^a-zA-Z\s]/u', '', $rawKab)));
            }
            if (preg_match('/Provinsi\s*[:=：＝\s]*(.+)/u', $line, $m)) {
                $header['provinsi'] = strtoupper(trim(preg_replace('/[^a-zA-Z\s]/u', '', $m[1])));
            }
            if (preg_match('/Dikeluarkan\s+Tanggal\s*[:=：＝\s]*(\d{2}[\-\/]\d{2}[\-\/]\d{4})/iu', $line, $m)) {
                $header['tgl_cetak'] = self::formatDate($m[1]);
            }
        }

        // Ekstraksi Data Anggota Keluarga (Tabel 1 & Tabel 2)
        $members = self::extractMembersFromRapidOcr($rawLineTexts, $header['no_kk']);

        // Jika kepala keluarga belum terisi tapi anggota ditemukan, gunakan nama anggota pertama
        if (empty($header['kepala_keluarga']) && ! empty($members[0]['nama'])) {
            $header['kepala_keluarga'] = $members[0]['nama'];
        }

        if (empty($header['no_kk']) || empty($members)) {
            $sampleLines = implode(' // ', array_slice($rawLineTexts, 0, 3));
            if (strlen($sampleLines) > 60) {
                $sampleLines = substr($sampleLines, 0, 57) . '...';
            }
            self::$lastError = 'Hasil OCR: ' . count($items) . ' blok teks (' . count($rawLineTexts) . ' baris, L0-2: ' . $sampleLines . '). No KK: ' . ($header['no_kk'] ?: 'KOSONG') . ', Anggota: ' . count($members) . ' orang.';
            log_message('info', self::$lastError);
        }

        return [
            'header'   => $header,
            'members'  => $members,
            'raw_text' => implode("\n", $rawLineTexts),
        ];
    }

    private static function extractMembersFromRapidOcr(array $lines, string $headerNoKk = ''): array
    {
        $table1Rows = [];
        $table2Rows = [];

        $inTable2Section = false;

        foreach ($lines as $line) {
            $upperLine = strtoupper(trim($line));

            // Deteksi batas Tabel 2 (Status Perkawinan & Nama Orang Tua)
            $upperNoSpace = preg_replace('/\s+/', '', $upperLine);
            if (strpos($upperNoSpace, 'DOKUMENIMIGRASI') !== false || strpos($upperNoSpace, 'NAMAORANGTUA') !== false || strpos($upperNoSpace, 'STATUSPERKAWINAN') !== false || strpos($upperNoSpace, 'STATUSHUBUNGAN') !== false) {
                $inTable2Section = true;
                continue;
            }

            if (strpos($upperLine, 'DIKELUARKAN') !== false || strpos($upperLine, 'KEPALA DINAS') !== false || strpos($upperLine, 'KEPALADINAS') !== false || strpos($upperLine, 'TANDA TANGAN') !== false) {
                $inTable2Section = false;
                continue;
            }

            if (strpos($upperLine, 'NIP') !== false || strpos($upperLine, 'BSRE') !== false) {
                continue;
            }

            // Ekstrak baris Tabel 1: Setiap baris yang memiliki NIK 16 digit yang BUKAN No KK
            $nik = '';
            $nama = '';

            // Prioritas 1: NIK 16 digit murni
            if (preg_match('/\b(\d{16})\b/', $line, $mNik)) {
                $candNik = $mNik[1];
                if (empty($headerNoKk) || $candNik !== $headerNoKk) {
                    $nik = $candNik;
                    $posNik = strpos($line, $nik);
                    $beforeNik = trim(substr($line, 0, $posNik));
                    $namaRaw = preg_replace('/^\d+[\s\|\.\/]+/', '', $beforeNik);
                    $nama = self::splitConcatenatedName(strtoupper(trim(preg_replace('/[^a-zA-Z\s\,\.\']/u', '', $namaRaw))));
                }
            }

            // Prioritas 2: Fuzzy Digit per-token jika ada 16-digit angka tertukar huruf (O->0, I->1, dll)
            if (empty($nik)) {
                $tokens = preg_split('/\s+/', $line);
                foreach ($tokens as $tok) {
                    $cleanedTok = self::cleanOcrDigitString($tok);
                    if (strlen($cleanedTok) === 16) {
                        if (! empty($headerNoKk) && $cleanedTok === $headerNoKk) {
                            continue;
                        }
                        $nik = $cleanedTok;
                        $posTok = strpos($line, $tok);
                        $beforeTok = trim(substr($line, 0, $posTok));
                        $namaRaw = preg_replace('/^\d+[\s\|\.\/]+/', '', $beforeTok);
                        $nama = self::splitConcatenatedName(strtoupper(trim(preg_replace('/[^a-zA-Z\s\,\.\']/u', '', $namaRaw))));
                        break;
                    }
                }
            }

            if (! empty($nik)) {
                $tglLahir = '';
                if (preg_match('/(\d{2}[\-\/]\d{2}[\-\/]\d{4})/', $line, $dateMatch)) {
                    $tglLahir = self::formatDate($dateMatch[1]);
                }

                $tempatLahir = '';
                if (preg_match('/(JOMBANG|SRAGEN|SURABAYA|MALANG|KEDIRI|BLITAR|MOJOKERTO|NGAWI|MAGETAN|MADIUN|PONOROGO|TULUNGAGUNG|TRENGGALEK|SIDOARJO|GRESIK|LAMONGAN|TUBAN|BOJONEGORO|NGANJUK|PASURUAN|PROBOLINGGO|LUMAJANG|BONDOWOSO|SITUBONDO|JEMBER|BANYUWANGI|BANGKALAN|SAMPANG|PAMEKASAN|SUMENEP|JAKARTA|BANDUNG|SEMARANG|YOGYAKARTA)/i', $line, $tmMatch)) {
                    $tempatLahir = strtoupper($tmMatch[1]);
                }

                $pendidikan = 'SLTA/SEDERAJAT';
                if (preg_match('/STRATA\s*(?:III|3)\b/i', $upperLine) || preg_match('/\bS3\b/i', $upperLine)) {
                    $pendidikan = 'STRATA III';
                } elseif (preg_match('/STRATA\s*(?:II|2)\b/i', $upperLine) || preg_match('/\bS2\b/i', $upperLine)) {
                    $pendidikan = 'STRATA II';
                } elseif (strpos($upperLine, 'DIPLOMA IV') !== false || preg_match('/STRATA\s*(?:I|1)\b/i', $upperLine) || preg_match('/\bS1\b/i', $upperLine) || strpos($upperLine, 'S.PD') !== false) {
                    $pendidikan = 'DIPLOMA IV/ STRATA I';
                } elseif (strpos($upperLine, 'DIPLOMA III') !== false || strpos($upperLine, 'AKADEMI') !== false || strpos($upperLine, 'S.MUDA') !== false || preg_match('/\bD3\b/i', $upperLine)) {
                    $pendidikan = 'AKADEMI/ DIPLOMA III/S. MUDA';
                } elseif (preg_match('/DIPLOMA\s*(?:I\s*[\/\-]\s*II|1\s*[\/\-]\s*2)\b/i', $upperLine) || strpos($upperLine, 'DIPLOMA I/II') !== false || strpos($upperLine, 'DIPLOMA I / II') !== false) {
                    $pendidikan = 'DIPLOMA I/II';
                } elseif (preg_match('/(?:BELUM|TIDAK|BLM)\s*TAMAT\s*SD/i', $upperLine) || (strpos($upperLine, 'BELUM') !== false && strpos($upperLine, 'SD') !== false)) {
                    $pendidikan = 'BELUM TAMAT SD/SEDERAJAT';
                } elseif (preg_match('/TAMAT\s*SD/i', $upperLine) || preg_match('/\bSD[\/\s\.\,vV\-]*SEDERA/i', $upperLine) || strpos($upperLine, 'TAMAT SD') !== false || strpos($upperLine, 'SD/SEDERAJAT') !== false || strpos($upperLine, 'SDVSEDERAIAT') !== false) {
                    $pendidikan = 'TAMAT SD/SEDERAJAT';
                } elseif (preg_match('/(?:TIDAK|BELUM|BLM)\s*(?:PERNAH\s*)?SEKOLAH/i', $upperLine) || (strpos($upperLine, 'TIDAK') !== false && strpos($upperLine, 'SEKOLAH') !== false)) {
                    $pendidikan = 'TIDAK/BLM SEKOLAH';
                } elseif (preg_match('/\b(SLTP|SMP|MTS)\b/i', $upperLine) || preg_match('/SLTP[\/\s\.\,vV\-]*SEDERA/i', $upperLine)) {
                    $pendidikan = 'SLTP/SEDERAJAT';
                } elseif (preg_match('/\b(SLTA|SMA|SMK|MA)\b/i', $upperLine) || preg_match('/SLTA[\/\s\.\,vV\-]*SEDERA/i', $upperLine) || strpos($upperLine, 'SLTASEDERAJAT') !== false) {
                    $pendidikan = 'SLTA/SEDERAJAT';
                }

                $pekerjaan = 'BELUM/TIDAK BEKERJA';
                if (preg_match('/BURUH\s*(?:TANI|PERKEBUNAN)/i', $upperLine)) {
                    $pekerjaan = 'BURUH TANI/PERKEBUNAN';
                } elseif (preg_match('/BURUH\s*NELAYAN/i', $upperLine)) {
                    $pekerjaan = 'BURUH NELAYAN/PERIKANAN';
                } elseif (preg_match('/BURUH\s*PETERNAKAN/i', $upperLine)) {
                    $pekerjaan = 'BURUH PETERNAKAN';
                } elseif (preg_match('/BURUH\s*HARIAN\s*LEPAS/i', $upperLine) || preg_match('/BURUHHARIAN\s*LEPAS/i', $upperLine) || preg_match('/\bBURUH\b/i', $upperLine)) {
                    $pekerjaan = 'BURUH HARIAN LEPAS';
                } elseif (preg_match('/MENGURUS\s*RUMAH\s*TANGGA/i', $upperLine) || strpos($upperLine, 'MENGURUS') !== false || strpos($upperLine, 'RUMAH TANGGA') !== false) {
                    $pekerjaan = 'MENGURUS RUMAH TANGGA';
                } elseif (preg_match('/\b(GURU|DOSEN)\b/i', $upperLine)) {
                    $pekerjaan = 'GURU';
                } elseif (strpos($upperLine, 'PELAJAR') !== false || strpos($upperLine, 'MAHASISWA') !== false) {
                    $pekerjaan = 'PELAJAR/MAHASISWA';
                } elseif (preg_match('/\b(PNS|ASN|PEGAWAI NEGERI)\b/i', $upperLine)) {
                    $pekerjaan = 'PEGAWAI NEGERI SIPIL (PNS)';
                } elseif (preg_match('/\b(TNI|TENTARA)\b/i', $upperLine)) {
                    $pekerjaan = 'TENTARA NASIONAL INDONESIA (TNI)';
                } elseif (preg_match('/\b(POLRI|POLISI)\b/i', $upperLine)) {
                    $pekerjaan = 'KEPOLISIAN RI (POLRI)';
                } elseif (strpos($upperLine, 'PENSIUNAN') !== false || strpos($upperLine, 'PENSIUN') !== false) {
                    $pekerjaan = 'PENSIUNAN';
                } elseif (strpos($upperLine, 'PERANGKAT DESA') !== false) {
                    $pekerjaan = 'PERANGKAT DESA';
                } elseif (strpos($upperLine, 'KEPALA DESA') !== false) {
                    $pekerjaan = 'KEPALA DESA';
                } elseif (strpos($upperLine, 'WIRASWASTA') !== false || strpos($upperLine, 'WIRA SWASTA') !== false) {
                    $pekerjaan = 'WIRASWASTA';
                } elseif (preg_match('/ANGGOTA\s*LEMBAGA\s*TINGGI/i', $upperLine) || strpos($upperLine, 'LEMBAGA TINGGI') !== false || strpos($upperLine, 'PEKERJAAN LAIN') !== false) {
                    $pekerjaan = 'LAINNYA';
                } elseif (strpos($upperLine, 'KARYAWAN BUMN') !== false) {
                    $pekerjaan = 'KARYAWAN BUMN';
                } elseif (strpos($upperLine, 'KARYAWAN BUMD') !== false) {
                    $pekerjaan = 'KARYAWAN BUMD';
                } elseif (strpos($upperLine, 'KARYAWAN') !== false || (strpos($upperLine, 'SWASTA') !== false && strpos($upperLine, 'WIRA') === false)) {
                    $pekerjaan = 'KARYAWAN SWASTA';
                } elseif (preg_match('/\b(PETANI|PEKEBUN)\b/i', $upperLine)) {
                    $pekerjaan = 'PETANI/PEKEBUN';
                } elseif (strpos($upperLine, 'PETERNAK') !== false) {
                    $pekerjaan = 'PETERNAK';
                } elseif (strpos($upperLine, 'NELAYAN') !== false) {
                    $pekerjaan = 'NELAYAN/PERIKANAN';
                } elseif (strpos($upperLine, 'PEDAGANG') !== false || strpos($upperLine, 'PERDAGANGAN') !== false) {
                    $pekerjaan = 'PERDAGANGAN';
                } elseif (preg_match('/\b(SOPIR|SUPIR|DRIVER)\b/i', $upperLine)) {
                    $pekerjaan = 'SOPIR';
                } elseif (preg_match('/\bTUKANG\b/i', $upperLine)) {
                    $pekerjaan = 'TUKANG BATU';
                } elseif ((strpos($upperLine, 'BELUM') !== false && strpos($upperLine, 'BEKERJA') !== false) || strpos($upperLine, 'TIDAK BEKERJA') !== false || strpos($upperLine, 'BELUMTIDAK') !== false) {
                    $pekerjaan = 'BELUM/TIDAK BEKERJA';
                }

                $sex = (strpos($upperLine, 'PEREMPUAN') !== false) ? 'PEREMPUAN' : 'LAKI-LAKI';

                $table1Rows[] = [
                    'nik'          => $nik,
                    'nama'         => $nama,
                    'sex'          => $sex,
                    'tempatlahir'  => $tempatLahir,
                    'tanggallahir' => $tglLahir,
                    'agama'        => self::deteksiAgama($upperLine) ?: 'ISLAM',
                    'pendidikan'   => $pendidikan,
                    'pekerjaan'    => $pekerjaan,
                ];
            }

            // Deteksi baris Tabel 2 (Status Hubungan & Nama Orang Tua: Ayah/Ibu)
            if ($inTable2Section && preg_match('/(\bKAW[I|N]\b|\bBELUMKAWIN\b|KEPALA\s*KELUARGA|\bISTRI\b|\bANAK\b|\bMENANTU\b|\bCUCU\b|\bMERTUA\b|\bFAMIL[I|Y]\b|\bWNI\b)/i', $upperLine)) {
                if (strpos($upperLine, 'PERKAWINAN') !== false || strpos($upperLine, 'KEWARGANEGARAAN') !== false || (strpos($upperLine, 'AYAH') !== false && strpos($upperLine, 'IBU') !== false) || strpos($upperLine, 'PASPOR') !== false || strpos($upperLine, 'KITAS') !== false || strpos($upperLine, 'KITAP') !== false || strpos($upperLine, 'IMIGRASI') !== false) {
                    continue;
                }

                $tglKawin = '';
                if (preg_match('/(\d{2}[\-\/]\d{2}[\-\/]\d{4})/', $line, $dateMatch)) {
                    $tglKawin = self::formatDate($dateMatch[1]);
                }

                $namaAyah = '-';
                $namaIbu  = '-';

                // Jika baris memuat status Kewarganegaraan WNI / WNA, ambil nama di belakang WNI/WNA
                if (preg_match('/\b(?:WNI|WNA)\b\s+(.+)$/i', trim($line), $wniMatch)) {
                    $parentsStr = trim($wniMatch[1]);
                    $words      = preg_split('/\s+/', $parentsStr);
                    $cleanWords = [];
                    foreach ($words as $w) {
                        $wClean = trim(preg_replace('/[^a-zA-Z\s\,\.\']/', '', $w));
                        if (strlen($wClean) >= 2) {
                            $cleanWords[] = strtoupper($wClean);
                        }
                    }
                    if (count($cleanWords) === 3) {
                        if (in_array($cleanWords[1], ['NING', 'SITI', 'SRI', 'HJ', 'DRA', 'ST', 'IR', 'AMAH'])) {
                            $namaAyah = $cleanWords[0];
                            $namaIbu  = $cleanWords[1] . ' ' . $cleanWords[2];
                        } else {
                            $namaIbu  = array_pop($cleanWords);
                            $namaAyah = implode(' ', $cleanWords);
                        }
                    } elseif (count($cleanWords) >= 2) {
                        $namaIbu  = array_pop($cleanWords);
                        $namaAyah = implode(' ', $cleanWords);
                    } elseif (count($cleanWords) === 1) {
                        $namaAyah = $cleanWords[0];
                    }
                } else {
                    $cleanWords = [];
                    $words      = preg_split('/\s+/', trim($line));
                    foreach ($words as $w) {
                        $wClean = trim(preg_replace('/[^a-zA-Z\s\,\.\']/', '', $w));
                        if (strlen($wClean) >= 2 && ! in_array(strtoupper($wClean), ['KAWIN', 'TERCATAT', 'KAWINTERCATAT', 'BELUMKAWIN', 'BELUM', 'CERAI', 'HIDUP', 'MATI', 'KEPALAKELUARGA', 'KEPALA', 'KELUARGA', 'ISTRI', 'ANAK', 'MENANTU', 'CUCU', 'MERTUA', 'FAMILI', 'FAMILY', 'LAIN', 'LAINNYA', 'PEMBANTU', 'MEMBANTU', 'WNI', 'WNA', 'NO', 'PASPOR', 'KITAS', 'KITAP', 'STATUS', 'PERKAWINAN', 'DALAM', 'KEWARGANEGARAAN', 'IMIGRASI', 'NAMA', 'ORANG', 'TUA', 'AYAH', 'IBU'])) {
                            $cleanWords[] = strtoupper($wClean);
                        }
                    }
                    if (count($cleanWords) === 3) {
                        if (in_array($cleanWords[1], ['NING', 'SITI', 'SRI', 'HJ', 'DRA', 'ST', 'IR', 'AMAH'])) {
                            $namaAyah = $cleanWords[0];
                            $namaIbu  = $cleanWords[1] . ' ' . $cleanWords[2];
                        } else {
                            $namaIbu  = array_pop($cleanWords);
                            $namaAyah = implode(' ', $cleanWords);
                        }
                    } elseif (count($cleanWords) >= 2) {
                        $namaIbu  = array_pop($cleanWords);
                        $namaAyah = implode(' ', $cleanWords);
                    } elseif (count($cleanWords) === 1) {
                        $namaAyah = $cleanWords[0];
                    }
                }

                $statusKawin = '';
                $upperCleanLine = strtoupper(preg_replace('/\s+/', ' ', $line));
                if (strpos($upperCleanLine, 'CERAI BELUM TERCATAT') !== false || strpos($upperCleanLine, 'CERAIBELUMTERCATAT') !== false) {
                    $statusKawin = 'CERAI BELUM TERCATAT';
                } elseif (strpos($upperCleanLine, 'CERAI TERCATAT') !== false || strpos($upperCleanLine, 'CERAITERCATAT') !== false) {
                    $statusKawin = 'CERAI TERCATAT';
                } elseif (strpos($upperCleanLine, 'CERAI HIDUP') !== false || strpos($upperCleanLine, 'CERAIHIDUP') !== false) {
                    $statusKawin = 'CERAI HIDUP';
                } elseif (strpos($upperCleanLine, 'CERAI MATI') !== false || strpos($upperCleanLine, 'CERAIMATI') !== false) {
                    $statusKawin = 'CERAI MATI';
                } elseif (strpos($upperCleanLine, 'KAWIN BELUM TERCATAT') !== false || strpos($upperCleanLine, 'KAWINBELUMTERCATAT') !== false) {
                    $statusKawin = 'KAWIN BELUM TERCATAT';
                } elseif (strpos($upperCleanLine, 'KAWIN TERCATAT') !== false || strpos($upperCleanLine, 'KAWINTERCATAT') !== false) {
                    $statusKawin = 'KAWIN TERCATAT';
                } elseif (strpos($upperCleanLine, 'BELUM KAWIN') !== false || strpos($upperCleanLine, 'BELUMKAWIN') !== false) {
                    $statusKawin = 'BELUM KAWIN';
                } elseif (preg_match('/\bKAWIN\b/', $upperCleanLine)) {
                    $statusKawin = 'KAWIN';
                }

                $statusHub = '';
                if (preg_match('/\b(FAMILI\s*LAIN(?:NYA)?|FAMILY\s*LAIN(?:NYA)?|FAMILI|FAMILY)\b/i', $upperCleanLine)) {
                    $statusHub = 'FAMILI LAIN';
                } elseif (preg_match('/\b(KEPALA\s*KELUARGA)\b/i', $upperCleanLine)) {
                    $statusHub = 'KEPALA KELUARGA';
                } elseif (preg_match('/\b(SUAMI)\b/i', $upperCleanLine)) {
                    $statusHub = 'SUAMI';
                } elseif (preg_match('/\b(ISTRI)\b/i', $upperCleanLine)) {
                    $statusHub = 'ISTRI';
                } elseif (preg_match('/\b(ANAK)\b/i', $upperCleanLine)) {
                    $statusHub = 'ANAK';
                } elseif (preg_match('/\b(MENANTU)\b/i', $upperCleanLine)) {
                    $statusHub = 'MENANTU';
                } elseif (preg_match('/\b(CUCU)\b/i', $upperCleanLine)) {
                    $statusHub = 'CUCU';
                } elseif (preg_match('/\b(ORANG\s*TUA|ORANGTUA)\b/i', $upperCleanLine)) {
                    $statusHub = 'ORANG TUA';
                } elseif (preg_match('/\b(MERTUA)\b/i', $upperCleanLine)) {
                    $statusHub = 'MERTUA';
                } elseif (preg_match('/\b(PEMBANTU|MEMBANTU)\b/i', $upperCleanLine)) {
                    $statusHub = 'PEMBANTU';
                } elseif (preg_match('/\b(LAINNYA)\b/i', $upperCleanLine)) {
                    $statusHub = 'LAINNYA';
                }

                if ($namaAyah !== '-' || $namaIbu !== '-' || ! empty($statusKawin) || ! empty($statusHub)) {
                    $table2Rows[] = [
                        'status_kawin'      => $statusKawin,
                        'hubungan'          => $statusHub,
                        'nama_ayah'         => self::splitConcatenatedName($namaAyah),
                        'nama_ibu'          => self::splitConcatenatedName($namaIbu),
                        'tanggalperkawinan' => $tglKawin,
                    ];
                }
            }
        }

        // Penggabungan data Tabel 1 & Tabel 2 secara urut baris dengan hirarki SHDK baku KK Indonesia
        $members = [];
        foreach ($table1Rows as $idx => $t1) {
            $t2 = $table2Rows[$idx] ?? [];

            if (! empty($t2['hubungan'])) {
                $finalHub   = $t2['hubungan'];
                $finalKawin = ! empty($t2['status_kawin']) ? $t2['status_kawin'] : ($idx === 0 ? 'KAWIN' : 'BELUM KAWIN');
            } elseif ($idx === 0) {
                $finalHub   = 'KEPALA KELUARGA';
                $finalKawin = ! empty($t2['status_kawin']) ? $t2['status_kawin'] : 'KAWIN';
            } elseif ($idx === 1 && $t1['sex'] === 'PEREMPUAN') {
                $finalHub   = 'ISTRI';
                $finalKawin = ! empty($t2['status_kawin']) ? $t2['status_kawin'] : 'KAWIN';
            } else {
                $finalHub   = 'ANAK';
                $finalKawin = ! empty($t2['status_kawin']) ? $t2['status_kawin'] : 'BELUM KAWIN';
            }

            $members[] = [
                'no'                => $idx + 1,
                'nama'              => $t1['nama'] ?: 'ANGGOTA ' . ($idx + 1),
                'nik'               => $t1['nik'],
                'sex'               => $t1['sex'],
                'tempatlahir'       => $t1['tempatlahir'],
                'tanggallahir'      => $t1['tanggallahir'],
                'agama'             => $t1['agama'],
                'pendidikan'        => $t1['pendidikan'],
                'pekerjaan'         => $t1['pekerjaan'],
                'golongan_darah'    => 'TIDAK TAHU',
                'status_kawin'      => $finalKawin,
                'tanggalperkawinan' => $t2['tanggalperkawinan'] ?? '',
                'hubungan'          => $finalHub,
                'kewarganegaraan'   => 'WNI',
                'nama_ayah'         => $t2['nama_ayah'] ?? '-',
                'nama_ibu'          => $t2['nama_ibu'] ?? '-',
            ];
        }

        return $members;
    }

    private static function deteksiAgama(string $upperLine): string
    {
        foreach (['ISLAM', 'KRISTEN', 'KATHOLIK', 'KATOLIK', 'HINDU', 'BUDHA', 'BUDDHA', 'KHONGHUCU', 'KEPERCAYAAN'] as $agama) {
            if (strpos($upperLine, $agama) !== false) {
                return $agama === 'KATHOLIK' ? 'KATOLIK' : ($agama === 'BUDDHA' ? 'BUDHA' : $agama);
            }
        }

        return '';
    }

    public static function splitConcatenatedName(string $name): string
    {
        $name = trim($name);
        if ($name === '' || $name === '-') {
            return $name;
        }

        // Sisipkan spasi setelah titik jika belum ada spasi (misal: MOH.AJIR -> MOH. AJIR, ST.MAIMUNAH -> ST. MAIMUNAH)
        $name = preg_replace('/([A-Z0-9]{2,})\.([A-Z0-9])/i', '$1. $2', $name);

        $tokens = [
            'MUCHAMMAD', 'MOCHAMAD', 'MUHAMMAD', 'MOHAMMAD', 'FITRIONO', 'ARDIANSAH', 'ARDIANSYAH',
            'ARDIAN', 'AFIFAH', 'PURNOMO', 'PURNAMA', 'SULIANAH', 'SUNARTI', 'MUJIONO', 'SOLIKAN',
            'RIFAH', 'KASMINAH', 'MARIJAN', 'MUKTI', 'NGALI', 'ALIYUL', 'ANDIM', 'ANISYAH',
            'NAFFISA', 'IZZAH', 'INAYAH', 'HAIDAR', 'INTAN', 'RAHMAWATI', 'FADILAH', 'SYAFA',
            'PRATIWI', 'SULAMI', 'BASORI', 'RAHMA', 'WATI', 'PUTRI', 'PUTRA', 'NURUL', 'KHUSNAH',
            'KHASANAH', 'AULIA', 'SITI', 'AGUS', 'SRI', 'DWI', 'TRI', 'CATUR', 'EKO', 'BAYU',
            'RIZKY', 'FEBRI', 'RAMADHAN', 'KURNIAWAN', 'SETIAWAN', 'HERMAWAN', 'LESTARI', 'PURWANTI',
            'SUSANTI', 'MAHARANI', 'WULANDARI', 'FEBRIANI', 'SEPTIANI', 'APRILLIA', 'KUSUMA',
            'FIRMANSYAH', 'HIDAYAT', 'PRATAMA', 'SULISTYO', 'SAPUTRA', 'SAPUTRI', 'FATIMAH',
            'ZAHRA', 'BAMBANG', 'HARIYANTO', 'SUDARMAN', 'HERU', 'SUPRIYANTO', 'SURYADI',
            'WIBOWO', 'WIJAYA', 'FACHRUDIN', 'SUSILO', 'CHANDRA', 'BUDI', 'SANTOSO', 'HADI',
            'MULYONO', 'IRWAN', 'INDRA', 'REZA', 'ALAMSIAH', 'FIRDAUS', 'ROHMAN', 'RAHMAN',
            'SOFYAN', 'SEPTIAN', 'ANDI', 'AHMAD', 'ACHMAD', 'AMIR', 'AJIR', 'ANWAR',
            'HIDAYATULLAH', 'HASAN', 'HUSEIN', 'ISKANDAR', 'ILHAM', 'IWAN', 'JAMAL', 'JOKO',
            'KARTIKA', 'LUKMAN', 'MAULANA', 'NOVI', 'NUGROHO', 'OKTA', 'PERDANA', 'RATNA',
            'RIZAL', 'RUDI', 'SAIFUL', 'SLAMET', 'SUGIARTO', 'SUKARNO', 'SUHARTO', 'SYAMSUL',
            'TAUFIK', 'UTAMI', 'WAHYU', 'WIBISONO', 'YULIA', 'YULI', 'YUNUS', 'YUSUF', 'ZULKARNAIN',
            'ANI', 'EDI', 'DSN', 'BALONG', 'BESUK', 'BESOK', 'DUSUN', 'KAMPUNG', 'KMP', 'JL', 'JLN'
        ];

        usort($tokens, static function ($a, $b) {
            return strlen($b) <=> strlen($a);
        });

        $words      = preg_split('/\s+/', $name);
        $finalWords = [];

        foreach ($words as $word) {
            $cleanWord = trim($word);
            if ($cleanWord === '' || strlen($cleanWord) <= 3) {
                $finalWords[] = $cleanWord;
                continue;
            }

            $remaining = strtoupper($cleanWord);
            $subWords  = [];

            while (strlen($remaining) > 0) {
                $matched = false;
                foreach ($tokens as $token) {
                    if (strpos($remaining, $token) === 0) {
                        $subWords[] = $token;
                        $remaining  = substr($remaining, strlen($token));
                        $matched    = true;
                        break;
                    }
                }
                if (! $matched) {
                    $subWords[] = $remaining;
                    break;
                }
            }

            $finalWords[] = implode(' ', $subWords);
        }

        return implode(' ', array_filter($finalWords));
    }

    private static function formatDate(string $dateStr): string
    {
        $parts = preg_split('/[\-\/]/', $dateStr);
        if (count($parts) === 3) {
            return sprintf('%04d-%02d-%02d', (int) $parts[2], (int) $parts[1], (int) $parts[0]);
        }

        return '';
    }

    public static function cleanOcrDigitString(string $str): string
    {
        $map = [
            'O' => '0', 'o' => '0', 'D' => '0',
            'I' => '1', 'l' => '1', 'i' => '1', '|' => '1',
            'Z' => '2', 'z' => '2',
            'S' => '5', 's' => '5',
            'B' => '8', 'b' => '8',
            'g' => '9', 'q' => '9',
        ];
        $converted = strtr($str, $map);

        return preg_replace('/[^0-9]/', '', $converted);
    }
}
