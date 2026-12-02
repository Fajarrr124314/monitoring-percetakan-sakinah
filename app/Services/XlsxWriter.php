<?php

namespace App\Services;

/**
 * Generator file Excel (.xlsx) OOXML murni menggunakan zlib (tanpa perlu ekstensi ext-zip).
 * Mendukung banyak sheet, judul laporan, header bergaya, format angka ribuan #,##0,
 * baris total, dan lebar kolom otomatis.
 */
class XlsxWriter
{
    /** @var array<int, array{name: string, columns: array<int, int>, rows: array<int, array>}> */
    private array $sheets = [];

    public function addSheet(string $name, array $columnWidths, array $rows): self
    {
        $cleanName = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '-', $name) ?: 'Sheet1', 0, 31);
        $this->sheets[] = [
            'name' => $cleanName,
            'columns' => $columnWidths,
            'rows' => $rows,
        ];
        return $this;
    }

    /** Menghasilkan biner file .xlsx valid yang siap diunduh oleh Excel / LibreOffice. */
    public function toBinary(): string
    {
        $files = [];
        $sheetCount = count($this->sheets);

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

        $workbookSheets = '';
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';

        for ($i = 0; $i < $sheetCount; $i++) {
            $idx = $i + 1;
            $sheetName = self::xml($this->sheets[$i]['name']);
            $contentTypes .= '<Override PartName="/xl/worksheets/sheet' . $idx . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookSheets .= '<sheet name="' . $sheetName . '" sheetId="' . $idx . '" r:id="rId' . $idx . '"/>';
            $workbookRels .= '<Relationship Id="rId' . $idx . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $idx . '.xml"/>';
            $files["xl/worksheets/sheet{$idx}.xml"] = $this->buildSheetXml($this->sheets[$i]);
        }

        $stylesRid = $sheetCount + 1;
        $workbookRels .= '<Relationship Id="rId' . $stylesRid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
        $contentTypes .= '</Types>';

        $files['[Content_Types].xml'] = $contentTypes;
        $files['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
        $files['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $workbookSheets . '</sheets></workbook>';
        $files['xl/_rels/workbook.xml.rels'] = $workbookRels;
        $files['xl/styles.xml'] = $this->buildStylesXml();

        return $this->packZip($files);
    }

    /**
     * Style index:
     * 0 = normal text
     * 1 = title bold 13pt
     * 2 = subtitle muted 9.5pt
     * 3 = table header (Espresso #3B2322 bg, white bold, border)
     * 4 = data text bordered
     * 5 = data center bordered
     * 6 = data number #,##0 right bordered
     * 7 = total label bold bordered (warm tint)
     * 8 = total number #,##0 bold bordered (warm tint)
     */
    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
            . '<fonts count="4">'
            . '<font><sz val="10"/><name val="Calibri"/><color rgb="FF1F1615"/></font>'
            . '<font><b/><sz val="13"/><name val="Calibri"/><color rgb="FF3B2322"/></font>'
            . '<font><sz val="9"/><name val="Calibri"/><color rgb="FF6B5B58"/></font>'
            . '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF3B2322"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF4EFE8"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFDAD2C7"/></left>'
            . '<right style="thin"><color rgb="FFDAD2C7"/></right>'
            . '<top style="thin"><color rgb="FFDAD2C7"/></top>'
            . '<bottom style="thin"><color rgb="FFDAD2C7"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="9">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function buildSheetXml(array $sheet): string
    {
        $colsXml = '<cols>';
        foreach ($sheet['columns'] as $i => $w) {
            $colNum = $i + 1;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $rowsXml = '';
        foreach ($sheet['rows'] as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $ht = $row['_height'] ?? null;
            $htAttr = $ht ? ' ht="' . $ht . '" customHeight="1"' : '';
            $rowsXml .= '<row r="' . $rowNum . '"' . $htAttr . '>';

            $cells = $row['_cells'] ?? $row;
            foreach ($cells as $cIdx => $cell) {
                $colRef = self::colLetter($cIdx) . $rowNum;
                if (is_array($cell)) {
                    $val = $cell['v'] ?? '';
                    $style = (int) ($cell['s'] ?? 0);
                    $type = $cell['t'] ?? (is_int($val) || is_float($val) ? 'n' : 's');
                } else {
                    $val = $cell;
                    $style = 4;
                    $type = is_int($val) || is_float($val) ? 'n' : 's';
                }

                if ($type === 'n') {
                    $rowsXml .= '<c r="' . $colRef . '" t="n" s="' . $style . '"><v>' . $val . '</v></c>';
                } else {
                    $rowsXml .= '<c r="' . $colRef . '" t="inlineStr" s="' . $style . '"><is><t xml:space="preserve">' . self::xml((string) $val) . '</t></is></c>';
                }
            }
            $rowsXml .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        $n = $index + 1;
        while ($n > 0) {
            $mod = ($n - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $n = intdiv($n - $mod, 26);
        }
        return $letter;
    }

    private static function xml(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** Membuat arsip ZIP valid menggunakan deflate (zlib). */
    private function packZip(array $files): string
    {
        $data = '';
        $central = '';
        $offset = 0;
        $count = 0;

        foreach ($files as $name => $content) {
            $nameLen = strlen($name);
            $uncompLen = strlen($content);
            $crc = crc32($content);
            $comp = gzdeflate($content, 6);
            $compLen = strlen($comp);

            // Local file header (30 bytes + filename)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20, // version needed
                0,  // flags
                8,  // deflate
                0,  // mod time
                0x5421, // mod date
                $crc,
                $compLen,
                $uncompLen,
                $nameLen,
                0
            ) . $name;

            $data .= $localHeader . $comp;

            // Central directory header (46 bytes + filename)
            $central .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0,
                8,
                0,
                0x5421,
                $crc,
                $compLen,
                $uncompLen,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $name;

            $offset += strlen($localHeader) + $compLen;
            $count++;
        }

        $centralOffset = strlen($data);
        $centralSize = strlen($central);

        $eocd = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $count,
            $count,
            $centralSize,
            $centralOffset,
            0
        );

        return $data . $central . $eocd;
    }
}
