<?php
/**
 * Shim kompatibilitas API OpenSpout 3 -> 4.28.
 * Kode aplikasi lama memakai Factory/Builder yang dihapus di OpenSpout 4+.
 * Shim ini memetakan panggilan lama ke API OpenSpout 4.28 (versi terakhir
 * yang mendukung PHP 8.2; 4.29+ mensyaratkan PHP 8.3+, 5.x PHP 8.4+).
 */

namespace OpenSpout\Writer\Common\Creator\Style;

use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;

class BorderBuilder
{
    /** @var BorderPart[] */
    private array $parts = [];

    private function add(string $name, $color, $width, $style): static
    {
        $this->parts[] = new BorderPart(
            $name,
            $color ?: Color::BLACK,
            $width ?: Border::WIDTH_MEDIUM,
            $style ?: Border::STYLE_SOLID
        );
        return $this;
    }

    public function setBorderTop($color = null, $width = null, $style = null): static { return $this->add(Border::TOP, $color, $width, $style); }
    public function setBorderBottom($color = null, $width = null, $style = null): static { return $this->add(Border::BOTTOM, $color, $width, $style); }
    public function setBorderLeft($color = null, $width = null, $style = null): static { return $this->add(Border::LEFT, $color, $width, $style); }
    public function setBorderRight($color = null, $width = null, $style = null): static { return $this->add(Border::RIGHT, $color, $width, $style); }
    public function build(): Border { return new Border(...$this->parts); }
}

class StyleBuilder
{
    private Style $style;
    public function __construct() { $this->style = new Style(); }
    public function setFontBold(bool $v = true): static { if ($v) { $this->style->setFontBold(); } return $this; }
    public function setFontItalic(bool $v = true): static { if ($v) { $this->style->setFontItalic(); } return $this; }
    public function setFontSize(int $v): static { $this->style->setFontSize($v); return $this; }
    public function setFontColor(string $v): static { $this->style->setFontColor($v); return $this; }
    public function setFontName(string $v): static { $this->style->setFontName($v); return $this; }
    public function setBackgroundColor(string $v): static { $this->style->setBackgroundColor($v); return $this; }
    public function setBorder(Border $v): static { $this->style->setBorder($v); return $this; }
    public function build(): Style { return $this->style; }
}

namespace OpenSpout\Writer\Common\Creator;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class WriterEntityFactory
{
    public static function createXLSXWriter(): XlsxWriter { return new XlsxWriter(); }
    public static function createCSVWriter(): CsvWriter { return new CsvWriter(); }
    public static function createODSWriter(): \OpenSpout\Writer\ODS\Writer { return new \OpenSpout\Writer\ODS\Writer(); }

    public static function createRowFromArray(array $values, ?Style $style = null): Row
    {
        return Row::fromValues(array_values($values), $style);
    }

    public static function createRow(array $cells): Row { return new Row(array_values($cells)); }

    public static function createCell($value, ?Style $style = null): Cell
    {
        return Cell::fromValue($value, $style);
    }
}

namespace OpenSpout\Reader\Common\Creator;

use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ODS\Options as OdsOptions;
use OpenSpout\Reader\ODS\Reader as OdsReader;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * Penjaga berkas XLSX/ODS sebelum dibaca OpenSpout 4.28.
 * Advisory GHSA-84qc-g7hh-cwgg (atribut tak terbatas pada elemen XML
 * menyebabkan memory exhaustion) baru diperbaiki di OpenSpout 5.16.1
 * yang mensyaratkan PHP 8.4. Selama masih di PHP 8.2, berkas dengan
 * elemen XML ber-atribut berlebihan atau isi unzip terlalu besar
 * ditolak sebelum reader menyentuhnya.
 */
class SpreadsheetGuard
{
    private const MAX_ATTRIBUTES_PER_ELEMENT = 100;
    private const MAX_UNCOMPRESSED_BYTES = 100 * 1024 * 1024;
    private const MAX_ENTRIES = 10000;

    public static function check(string $file): void
    {
        if (!class_exists(\ZipArchive::class) || !class_exists(\XMLReader::class)) {
            return;
        }

        $zip = new \ZipArchive();
        if ($zip->open($file) !== true) {
            return; // bukan zip valid; biarkan reader yang melaporkan error
        }

        try {
            if ($zip->numFiles > self::MAX_ENTRIES) {
                throw new \RuntimeException('Berkas spreadsheet ditolak: jumlah entri terlalu banyak.');
            }

            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false) {
                    continue;
                }
                $total += $stat['size'];
                if ($total > self::MAX_UNCOMPRESSED_BYTES) {
                    throw new \RuntimeException('Berkas spreadsheet ditolak: isi terlalu besar.');
                }
                if (preg_match('/\.(xml|rels)$/i', $stat['name'])) {
                    self::checkXmlEntry($zip, $i);
                }
            }
        } finally {
            $zip->close();
        }
    }

    private static function checkXmlEntry(\ZipArchive $zip, int $index): void
    {
        $stream = $zip->getStreamIndex($index);
        if ($stream === false) {
            return;
        }
        $tmp = tempnam(sys_get_temp_dir(), 'opensid-xml-');
        if ($tmp === false) {
            fclose($stream);
            return;
        }
        try {
            $out = fopen($tmp, 'wb');
            stream_copy_to_stream($stream, $out);
            fclose($out);
            fclose($stream);

            $reader = new \XMLReader();
            if (!$reader->open($tmp, null, LIBXML_NONET)) {
                return;
            }
            try {
                while ($reader->read()) {
                    if ($reader->nodeType === \XMLReader::ELEMENT
                        && $reader->attributeCount > self::MAX_ATTRIBUTES_PER_ELEMENT) {
                        throw new \RuntimeException('Berkas spreadsheet ditolak: elemen XML ber-atribut berlebihan.');
                    }
                }
            } finally {
                $reader->close();
            }
        } finally {
            @unlink($tmp);
        }
    }
}

/** Pembungkus reader XLSX agar setShouldPreserveEmptyRows() lama tetap bekerja. */
class XlsxReaderCompat
{
    private ?XlsxReader $reader = null;
    private bool $preserveEmptyRows = false;

    public function setShouldPreserveEmptyRows(bool $v = true): void { $this->preserveEmptyRows = $v; }

    public function open(string $file): void
    {
        SpreadsheetGuard::check($file);
        $options = new XlsxOptions();
        $options->SHOULD_PRESERVE_EMPTY_ROWS = $this->preserveEmptyRows;
        $this->reader = new XlsxReader($options);
        $this->reader->open($file);
    }

    public function getSheetIterator() { return $this->reader->getSheetIterator(); }
    public function close(): void { $this->reader?->close(); }
}

/** Pembungkus reader ODS dengan penjaga yang sama. */
class OdsReaderCompat
{
    private ?OdsReader $reader = null;
    private bool $preserveEmptyRows = false;

    public function setShouldPreserveEmptyRows(bool $v = true): void { $this->preserveEmptyRows = $v; }

    public function open(string $file): void
    {
        SpreadsheetGuard::check($file);
        $options = new OdsOptions();
        $options->SHOULD_PRESERVE_EMPTY_ROWS = $this->preserveEmptyRows;
        $this->reader = new OdsReader($options);
        $this->reader->open($file);
    }

    public function getSheetIterator() { return $this->reader->getSheetIterator(); }
    public function close(): void { $this->reader?->close(); }
}

class ReaderEntityFactory
{
    public static function createXLSXReader(): XlsxReaderCompat { return new XlsxReaderCompat(); }
    public static function createCSVReader(): CsvReader { return new CsvReader(); }
    public static function createODSReader(): OdsReaderCompat { return new OdsReaderCompat(); }

    public static function createReaderFromFile(string $file)
    {
        return match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'csv' => new CsvReader(),
            'ods' => new OdsReaderCompat(),
            default => new XlsxReaderCompat(),
        };
    }
}
