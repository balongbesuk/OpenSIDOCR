<?php
/**
 * Shim kompatibilitas API OpenSpout 3 -> 5.
 * Kode aplikasi lama memakai Factory/Builder yang dihapus di OpenSpout 4+.
 * Shim ini memetakan panggilan lama ke API OpenSpout 5 yang aman.
 */

namespace OpenSpout\Writer\Common\Creator\Style;

use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderStyle;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;

class BorderBuilder
{
    /** @var BorderPart[] */
    private array $parts = [];

    private function add(BorderName $name, $color, $width, $style): static
    {
        $this->parts[] = new BorderPart(
            $name,
            $color ?: Color::BLACK,
            $width instanceof BorderWidth ? $width : BorderWidth::from($width ?: 'medium'),
            $style instanceof BorderStyle ? $style : BorderStyle::from($style ?: 'solid')
        );
        return $this;
    }

    public function setBorderTop($color = null, $width = null, $style = null): static { return $this->add(BorderName::TOP, $color, $width, $style); }
    public function setBorderBottom($color = null, $width = null, $style = null): static { return $this->add(BorderName::BOTTOM, $color, $width, $style); }
    public function setBorderLeft($color = null, $width = null, $style = null): static { return $this->add(BorderName::LEFT, $color, $width, $style); }
    public function setBorderRight($color = null, $width = null, $style = null): static { return $this->add(BorderName::RIGHT, $color, $width, $style); }
    public function build(): Border { return new Border(...$this->parts); }
}

class StyleBuilder
{
    private Style $style;
    public function __construct() { $this->style = new Style(); }
    public function setFontBold(bool $v = true): static { $this->style = $this->style->withFontBold($v); return $this; }
    public function setFontItalic(bool $v = true): static { $this->style = $this->style->withFontItalic($v); return $this; }
    public function setFontSize(int $v): static { $this->style = $this->style->withFontSize($v); return $this; }
    public function setFontColor(string $v): static { $this->style = $this->style->withFontColor($v); return $this; }
    public function setFontName(string $v): static { $this->style = $this->style->withFontName($v); return $this; }
    public function setBackgroundColor(string $v): static { $this->style = $this->style->withBackgroundColor($v); return $this; }
    public function setBorder(Border $v): static { $this->style = $this->style->withBorder($v); return $this; }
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
        $values = array_values($values);
        return $style ? Row::fromValuesWithStyle($values, $style) : Row::fromValues($values);
    }

    public static function createRow(array $cells): Row { return new Row(array_values($cells)); }

    public static function createCell($value, ?Style $style = null): Cell
    {
        $cell = Cell::fromValue($value);
        return $style ? $cell->withStyle($style) : $cell;
    }
}

namespace OpenSpout\Reader\Common\Creator;

use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ODS\Reader as OdsReader;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/** Pembungkus reader XLSX agar setShouldPreserveEmptyRows() lama tetap bekerja. */
class XlsxReaderCompat
{
    private ?XlsxReader $reader = null;
    private bool $preserveEmptyRows = false;

    public function setShouldPreserveEmptyRows(bool $v = true): void { $this->preserveEmptyRows = $v; }

    public function open(string $file): void
    {
        $this->reader = new XlsxReader(new XlsxOptions(SHOULD_PRESERVE_EMPTY_ROWS: $this->preserveEmptyRows));
        $this->reader->open($file);
    }

    public function getSheetIterator() { return $this->reader->getSheetIterator(); }
    public function close(): void { $this->reader?->close(); }
}

class ReaderEntityFactory
{
    public static function createXLSXReader(): XlsxReaderCompat { return new XlsxReaderCompat(); }
    public static function createCSVReader(): CsvReader { return new CsvReader(); }
    public static function createODSReader(): OdsReader { return new OdsReader(); }

    public static function createReaderFromFile(string $file)
    {
        return match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'csv' => new CsvReader(),
            'ods' => new OdsReader(),
            default => new XlsxReaderCompat(),
        };
    }
}
