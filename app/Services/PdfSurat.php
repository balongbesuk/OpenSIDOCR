<?php

namespace App\Services;

use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use RuntimeException;
use Throwable;

defined('BASEPATH') || exit('No direct script access allowed');

/**
 * Mesin PDF surat/laporan berbasis mPDF, pengganti spipu/html2pdf + TCPDF.
 *
 * Menerjemahkan markup khusus html2pdf yang dipakai template surat dan
 * lampiran (<page>, <page_header>, <page_footer>, [[page_cu]], [[page_nb]])
 * ke mPDF, dengan orientasi, ukuran kertas, margin (mm) dan font yang setara.
 *
 * Resource remote (http/https/ftp/file/...) dari template atau isian surat
 * selalu diblokir (anti-SSRF, setara resetAllowedHosts() pada html2pdf lama):
 * gambar harus berkas lokal atau data:image. Tautan <a href> tidak diambil
 * isinya oleh mPDF, jadi tetap dibiarkan.
 */
class PdfSurat
{
    /**
     * Render HTML menjadi PDF.
     *
     * @param string $html    HTML, boleh berisi segmen <page> ala html2pdf
     * @param string $nama    nama berkas (untuk dest F/FI/FD/I/D)
     * @param string $dest    I = tampil di browser, D = unduh, F = simpan,
     *                        FI = simpan + tampil, FD = simpan + unduh, S = string
     * @param array  $options orientation (P/L/Potrait/Landscape), format
     *                        (A4/F4/210x330/[lebar,tinggi] mm), margins
     *                        [kiri, atas, kanan, bawah] mm, font, title
     *
     * @return string|null isi PDF bila $dest = 'S'
     *
     * @throws RuntimeException bila render gagal
     */
    public static function output(string $html, string $nama, string $dest = 'I', array $options = []): ?string
    {
        $dest = strtoupper($dest);
        if (! in_array($dest, ['I', 'D', 'F', 'S', 'FI', 'FD'], true)) {
            throw new RuntimeException("Tujuan output PDF tidak dikenal: {$dest}");
        }

        $margins = $options['margins'] ?? [5, 5, 5, 8];
        $margins = [
            (float) ($margins[0] ?? 5),
            (float) ($margins[1] ?? 5),
            (float) ($margins[2] ?? ($margins[0] ?? 5)),
            (float) ($margins[3] ?? 8),
        ];
        $orientation = self::orientation($options['orientation'] ?? 'P');
        $format      = self::format($options['format'] ?? 'A4', $orientation);
        $font        = self::font($options['font'] ?? 'arial');

        $html = self::blokirRemote($html);
        $html = self::petakanFont($html);
        $html = self::sesuaikanTabel($html);

        // Kumpulkan <style> agar berlaku untuk semua segmen halaman.
        $css  = '';
        $html = preg_replace_callback('/<style[^>]*>(.*?)<\/style>/is', static function ($m) use (&$css) {
            $css .= $m[1] . "\n";

            return '';
        }, $html);

        $segmen = self::segmen($html);

        try {
            $mpdf = null;
            foreach ($segmen as $i => $seg) {
                $attr       = $seg['attr'];
                $segOrient  = isset($attr['orientation']) ? self::orientation($attr['orientation']) : $orientation;
                $segFormat  = isset($attr['format']) ? self::format($attr['format'], $segOrient) : $format;
                $backTop    = self::mm($attr['backtop'] ?? 0);
                $backBottom = self::mm($attr['backbottom'] ?? 0);
                $backLeft   = self::mm($attr['backleft'] ?? 0);
                $backRight  = self::mm($attr['backright'] ?? 0);

                // Setara html2pdf: header di margin atas dasar, isi mulai
                // margin atas dasar + backtop (begitu pula footer/backbottom).
                $page = [
                    'orientation'   => $segOrient,
                    'sheet-size'    => $segFormat,
                    'margin-left'   => $margins[0] + $backLeft,
                    'margin-right'  => $margins[2] + $backRight,
                    'margin-top'    => $margins[1] + $backTop,
                    'margin-bottom' => $margins[3] + $backBottom,
                    'margin-header' => $margins[1],
                    'margin-footer' => $margins[3],
                ];

                if ($mpdf === null) {
                    $mpdf = new Mpdf([
                        // Font inti saja (helvetica/times/courier, metrik
                        // AFM bawaan mPDF): folder ttfonts mPDF (88 MB
                        // font biner) tidak diperlukan dan tidak ikut
                        // didistribusikan, jadi repo tetap lengkap untuk
                        // deploy/updater tanpa berkas biner font.
                        'mode'              => 'utf-8-c',
                        'fontDir'           => [],
                        'backupSubsFont'    => [],
                        'backupSIPFont'     => '',
                        'format'            => $page['sheet-size'],
                        'orientation'       => $page['orientation'],
                        'margin_left'       => $page['margin-left'],
                        'margin_right'      => $page['margin-right'],
                        'margin_top'        => $page['margin-top'],
                        'margin_bottom'     => $page['margin-bottom'],
                        'margin_header'     => $page['margin-header'],
                        'margin_footer'     => $page['margin-footer'],
                        'default_font'      => $font,
                        'default_font_size' => 10,
                        'tempDir'           => sys_get_temp_dir() . '/mpdf',
                    ]);
                    if (! empty($options['title'])) {
                        $mpdf->SetTitle($options['title']);
                    }
                    // Line-height rapat setara html2pdf; ditulis sebelum CSS
                    // template agar aturan template tetap menang.
                    $mpdf->WriteHTML('div, p, td, th, li, span { line-height: 1.0; }' . $css, \Mpdf\HTMLParserMode::HEADER_CSS);
                } else {
                    $mpdf->AddPageByArray($page);
                }

                // mPDF tidak mewarisi font-size/family div pembungkus ke
                // tabel di dalamnya (html2pdf mewarisi). Teruskan lewat CSS
                // berspesifisitas rendah agar aturan template tetap menang.
                $gayaSegmen = $attr['style'] ?? '';
                $cssSegmen  = '';
                if (preg_match('/font-size\s*:\s*([\d.]+(?:pt|px|mm|em|%))/i', $gayaSegmen, $fs)) {
                    $cssSegmen .= 'div table { font-size: ' . $fs[1] . '; }';
                } else {
                    $cssSegmen .= 'div table { font-size: 10pt; }';
                }
                if (preg_match('/font-family\s*:\s*([^;]+)/i', $gayaSegmen, $ff)) {
                    $cssSegmen .= 'div table { font-family: ' . trim($ff[1]) . '; }';
                }
                $mpdf->WriteHTML($cssSegmen, \Mpdf\HTMLParserMode::HEADER_CSS);

                $bungkus = static function ($teks) use ($gayaSegmen) {
                    return $teks === '' ? '' : '<div style="' . htmlspecialchars($gayaSegmen, ENT_QUOTES) . '">' . $teks . '</div>';
                };
                $mpdf->SetHTMLHeader($bungkus($seg['header']));
                $mpdf->SetHTMLFooter($bungkus($seg['footer']));

                $isi = $bungkus($seg['isi']);
                if (trim(strip_tags($isi)) !== '' || stripos($isi, '<img') !== false || stripos($isi, '<table') !== false) {
                    $mpdf->WriteHTML($isi);
                }
            }

            if ($mpdf === null) {
                throw new RuntimeException('Tidak ada isi untuk dijadikan PDF.');
            }

            switch ($dest) {
                case 'S':
                    return $mpdf->Output($nama, Destination::STRING_RETURN);
                case 'F':
                    $mpdf->Output($nama, Destination::FILE);

                    return null;
                case 'FI':
                    $mpdf->Output($nama, Destination::FILE);
                    self::kirimBrowser($nama, false);

                    return null;
                case 'FD':
                    $mpdf->Output($nama, Destination::FILE);
                    self::kirimBrowser($nama, true);

                    return null;
                case 'D':
                    $mpdf->Output($nama, Destination::DOWNLOAD);

                    return null;
                default: // I
                    $mpdf->Output($nama, Destination::INLINE);

                    return null;
            }
        } catch (RuntimeException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new RuntimeException($e->getMessage(), 0, $e);
        }
    }

    private static function kirimBrowser(string $path, bool $unduh): void
    {
        $data = file_get_contents($path);
        if (! headers_sent()) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: ' . ($unduh ? 'attachment' : 'inline') . '; filename="' . basename($path) . '"');
            header('Content-Length: ' . strlen($data));
            header('Cache-Control: private, max-age=0, must-revalidate');
        }
        echo $data;
    }

    /** 'L'/'Landscape' => 'L', selain itu 'P' (termasuk 'Potrait'). */
    private static function orientation($orientation): string
    {
        return stripos(trim((string) $orientation), 'l') === 0 ? 'L' : 'P';
    }

    /**
     * Ukuran kertas mPDF: nama (A4, A3, Letter, ...), 'F4'/'210x330',
     * atau [lebar, tinggi] mm. Landscape menukar sisi bila perlu,
     * setara TCPDF.
     *
     * @return array|string
     */
    private static function format($format, string $orientation)
    {
        if (is_array($format)) {
            $w = (float) $format[0];
            $h = (float) $format[1];
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*x\s*(\d+(?:\.\d+)?)$/i', trim((string) $format), $m)) {
            $w = (float) $m[1];
            $h = (float) $m[2];
        } else {
            $nama = strtoupper(trim((string) $format));
            if (in_array($nama, ['F4', 'FOLIO', 'F'], true)) {
                $w = 210;
                $h = 330;
            } elseif (in_array($nama, ['A3', 'A4', 'A5', 'A6', 'LETTER', 'LEGAL', 'TABLOID', 'EXECUTIVE'], true)) {
                return $nama === 'LETTER' || $nama === 'LEGAL' || $nama === 'TABLOID' || $nama === 'EXECUTIVE'
                    ? ucfirst(strtolower($nama))
                    : $nama;
            } else {
                return 'A4';
            }
        }

        // mPDF menukar sisi sendiri untuk landscape; berikan basis portrait
        // (sisi pendek x sisi panjang), setara perilaku TCPDF.
        return [min($w, $h), max($w, $h)];
    }

    /** Font surat (nama web) ke font inti mPDF/TCPDF yang setara metriknya. */
    private static function font($font): string
    {
        $font = strtolower(str_replace(['_', '-'], ' ', trim((string) $font)));
        $peta = [
            'times new roman' => 'times',
            'times'           => 'times',
            'georgia'         => 'times',
            'bookman old style' => 'times',
            'cambria'         => 'times',
            'courier new'     => 'courier',
            'courier'         => 'courier',
            'andale mono'     => 'courier',
        ];

        return $peta[$font] ?? 'helvetica';
    }

    /** Samakan font-family di CSS/inline style dengan font inti di atas. */
    private static function petakanFont(string $html): string
    {
        return preg_replace_callback(
            '/font-family\s*:\s*([^;"}]+)/i',
            static function ($m) {
                $keluarga = explode(',', $m[1]);
                $pertama  = trim($keluarga[0], " \t\"'");

                return 'font-family: ' . self::font($pertama);
            },
            $html
        );
    }


    /**
     * Penyesuaian markup tabel lama agar layout mPDF setara html2pdf:
     * - <col> (diabaikan mPDF) menjadi baris dummy penentu lebar kolom;
     * - kelompok <div class="... inline kotak ..."> (kotak digit DTKS;
     *   inline-block mPDF tidak menghormati width) menjadi tabel bersarang;
     * - width:100% pada sel colspan>1 dibuang (mengacaukan lebar kolom mPDF).
     */
    private static function sesuaikanTabel(string $html): string
    {
        $html = preg_replace_callback(
            '/(<table\b[^>]*>)\s*(?:<colgroup\b[^>]*>)?((?:\s*<col\b[^>]*>)+)\s*(?:<\/colgroup>)?/i',
            static function ($m) {
                $sel = '';
                if (preg_match_all('/<col\b([^>]*)>/i', $m[2], $cols)) {
                    foreach ($cols[1] as $attrTeks) {
                        $attr  = self::atribut($attrTeks);
                        $lebar = null;
                        if (isset($attr['style']) && preg_match('/width\s*:\s*([\d.]+%)/i', $attr['style'], $w)) {
                            $lebar = $w[1];
                        } elseif (isset($attr['width'])) {
                            $lebar = $attr['width'];
                        }
                        if ($lebar === null) {
                            continue;
                        }
                        $span = max(1, (int) ($attr['span'] ?? 1));
                        $sel .= str_repeat(
                            '<td style="width:' . $lebar . ';font-size:1pt;line-height:0;padding:0;border:none">&nbsp;</td>',
                            $span
                        );
                    }
                }

                return $sel === '' ? $m[1] : $m[1] . '<tr>' . $sel . '</tr>';
            },
            $html
        );

        $html = preg_replace_callback(
            '/(?:<div\s+class="(?=[^"]*\binline\b)(?=[^"]*\bkotak\b)[^"]*"[^>]*>.*?<\/div>\s*)+/is',
            static function ($m) {
                preg_match_all('/<div\s+class="([^"]*)"[^>]*>(.*?)<\/div>/is', $m[0], $divs, PREG_SET_ORDER);
                $sel   = '';
                $geser = '';
                foreach ($divs as $i => $div) {
                    $lebar  = preg_match('/\bw-(\d+)\b/', $div[1], $w) ? $w[1] . 'px' : '25px';
                    // Tinggi div inline lama diabaikan html2pdf; pakai
                    // tinggi sebaris teks agar baris tidak membengkak.
                    $tinggi = '12px';
                    if ($i === 0 && preg_match('/\bml-(\d+)\b/', $div[1], $ml)) {
                        $geser = 'margin-left:' . $ml[1] . 'px;';
                    }
                    $isi = trim($div[2]) === '' ? '&nbsp;' : $div[2];
                    $sel .= '<td style="border:1px solid #000;width:' . $lebar . ';height:' . $tinggi
                        . ';text-align:center;vertical-align:middle;padding:0">' . $isi . '</td>';
                }

                return '<table style="width:auto;border-collapse:collapse;border:none;margin:0;' . $geser
                    . '"><tr>' . $sel . '</tr></table>';
            },
            $html
        );

        return preg_replace(
            '/(<t[dh]\b[^>]*\bcolspan\s*=\s*"?([2-9]|\d{2,})"?[^>]*\bstyle\s*=\s*")([^"]*?)width\s*:\s*100%\s*;?/i',
            '$1$3',
            $html
        );
    }

    /**
     * Blokir resource remote: src/background/url()/@import/link/script
     * yang menunjuk keluar server diganti/dibuang. Berkas lokal dan
     * data:image tetap boleh.
     */
    private static function blokirRemote(string $html): string
    {
        $remote = '(?:https?|ftp|file|php|phar|expect|zip|rar|ogg|data(?!:image\/)):[^"\')\s]*|\/\/[^"\')\s]*';

        // <link>, <script>, <iframe>, <object>, <embed> tidak pernah dipakai template surat.
        $html = preg_replace('/<(link|script|iframe|object|embed)\b[^>]*>(?:.*?<\/\1>)?/is', '', $html);
        // @import di CSS
        $html = preg_replace('/@import[^;]+;/i', '', $html);
        // url(...) remote di CSS/inline style
        $html = preg_replace('/url\(\s*["\']?(?:' . $remote . ')["\']?\s*\)/i', 'url()', $html);
        // src= remote (img dan sejenisnya) -> gambar transparan 1px
        $html = preg_replace(
            '/(\bsrc\s*=\s*")(?:' . $remote . ')(")/i',
            '$1data:image/gif;base64,R0lGODlhAQABAAAAACw=$2',
            $html
        );
        $html = preg_replace(
            "/(\\bsrc\\s*=\\s*')(?:{$remote})(')/i",
            '$1data:image/gif;base64,R0lGODlhAQABAAAAACw=$2',
            $html
        );
        // background= remote
        $html = preg_replace('/(\bbackground\s*=\s*")(?:' . $remote . ')(")/i', '$1$2', $html);

        return $html;
    }

    /**
     * Pecah HTML menjadi segmen <page>...</page> ala html2pdf.
     * Isi di luar <page> menjadi segmen tersendiri dengan pengaturan dasar.
     *
     * @return array<int, array{attr: array, header: string, footer: string, isi: string}>
     */
    private static function segmen(string $html): array
    {
        $hasil = [];
        $pos   = 0;
        if (preg_match_all('/<page\b([^>]*)>(.*?)<\/page\s*>/is', $html, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as $i => $utuh) {
                $sebelum = substr($html, $pos, $utuh[1] - $pos);
                if (trim(strip_tags($sebelum)) !== '') {
                    $hasil[] = self::buatSegmen([], $sebelum);
                }
                $hasil[] = self::buatSegmen(self::atribut($matches[1][$i][0]), $matches[2][$i][0]);
                $pos     = $utuh[1] + strlen($utuh[0]);
            }
        }
        $sisa = substr($html, $pos);
        if (trim(strip_tags($sisa)) !== '' || $hasil === []) {
            $hasil[] = self::buatSegmen([], $sisa);
        }

        return $hasil;
    }

    private static function buatSegmen(array $attr, string $isi): array
    {
        $header = '';
        $footer = '';
        $isi    = preg_replace_callback('/<page_header\b[^>]*>(.*?)<\/page_header\s*>/is', static function ($m) use (&$header) {
            $header = $m[1];

            return '';
        }, $isi);
        $isi = preg_replace_callback('/<page_footer\b[^>]*>(.*?)<\/page_footer\s*>/is', static function ($m) use (&$footer) {
            $footer = $m[1];

            return '';
        }, $isi);

        $ganti = static function ($teks) {
            $teks = str_replace(['[[page_cu]]', '[[page_nb]]'], ['{PAGENO}', '{nbpg}'], $teks);
            // <pagebreak> ala html2pdf
            return preg_replace('/<pagebreak\b[^>]*\/?>(?:<\/pagebreak\s*>)?/i', '<pagebreak />', $teks);
        };

        return [
            'attr'   => $attr,
            'header' => $ganti($header),
            'footer' => $ganti($footer),
            'isi'    => $ganti($isi),
        ];
    }

    /** Atribut tag; bila berulang, yang terakhir menang (perilaku html2pdf). */
    private static function atribut(string $teks): array
    {
        $attr = [];
        if (preg_match_all('/([a-zA-Z-]+)\s*=\s*"([^"]*)"|([a-zA-Z-]+)\s*=\s*\'([^\']*)\'/', $teks, $m, PREG_SET_ORDER)) {
            foreach ($m as $a) {
                $attr[strtolower($a[1] !== '' ? $a[1] : $a[3])] = $a[1] !== '' ? $a[2] : $a[4];
            }
        }

        return $attr;
    }

    /** Nilai panjang ke mm ('35mm', '3.5cm', 35). */
    private static function mm($nilai): float
    {
        if (is_numeric($nilai)) {
            return (float) $nilai;
        }
        if (preg_match('/^([\d.]+)\s*(mm|cm|in|pt|px)?$/i', trim((string) $nilai), $m)) {
            $angka = (float) $m[1];
            switch (strtolower($m[2] ?? 'mm')) {
                case 'cm':
                    return $angka * 10;
                case 'in':
                    return $angka * 25.4;
                case 'pt':
                    return $angka * 25.4 / 72;
                case 'px':
                    return $angka * 25.4 / 96;
                default:
                    return $angka;
            }
        }

        return 0.0;
    }
}
