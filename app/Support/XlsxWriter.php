<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Minimal Excel (.xlsx) writer: one sheet, a bold frozen header row, autofilter,
 * numbers stored as numbers, text as inline strings (UTF-8, so Khmer is kept).
 * Needs only ext-zip — no GD and no extra package.
 */
class XlsxWriter
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int, scalar|null>>  $rows
     * @param  list<string>  $titleLines  optional lines written above the header (report name, filters, date)
     */
    public static function write(string $path, string $sheetName, array $headers, iterable $rows, array $titleLines = []): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is required to create Excel files.');
        }

        $sheetName = mb_substr(preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/u', ' ', $sheetName) ?: 'Report', 0, 31);
        $cols = count($headers);
        $r = 0;
        $xmlRows = '';
        $widths = array_map(fn ($h) => min(60, max(10, mb_strlen((string) $h) + 2)), $headers);

        foreach ($titleLines as $i => $line) {
            $r++;
            $xmlRows .= '<row r="'.$r.'">'.self::cell(0, $r, $line, $i === 0 ? 2 : 3).'</row>';
        }
        if ($titleLines) {
            $r++; // blank spacer row
        }
        $r++;
        $headerRow = $r;
        $xmlRows .= '<row r="'.$r.'">';
        foreach ($headers as $c => $h) {
            $xmlRows .= self::cell($c, $r, $h, 1);
        }
        $xmlRows .= '</row>';

        foreach ($rows as $row) {
            $r++;
            $xmlRows .= '<row r="'.$r.'">';
            foreach (array_values($row) as $c => $v) {
                $xmlRows .= self::cell($c, $r, $v, 0);
                $widths[$c] = min(60, max($widths[$c] ?? 10, mb_strlen((string) $v) + 2));
            }
            $xmlRows .= '</row>';
        }

        $lastCol = self::col(max($cols - 1, 0));
        $colsXml = '<cols>';
        foreach ($widths as $c => $w) {
            $colsXml .= '<col min="'.($c + 1).'" max="'.($c + 1).'" width="'.$w.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="'.$headerRow.'" topLeftCell="A'.($headerRow + 1).'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .$colsXml.'<sheetData>'.$xmlRows.'</sheetData>'
            .($r > $headerRow ? '<autoFilter ref="A'.$headerRow.':'.$lastCol.$r.'"/>' : '')
            .'</worksheet>';

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the Excel file.');
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.self::esc($sheetName).'" sheetId="1" r:id="rId1"/></sheets>'
            .($r > $headerRow ? '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\''.self::esc(str_replace("'", "''", $sheetName)).'\'!$A$'.$headerRow.':$'.$lastCol.'$'.$r.'</definedName></definedNames>' : '')
            .'</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');
        // Styles: 0 normal, 1 header (bold, filled, border), 2 title (bold 14), 3 muted subtitle.
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF1B2A6B"/><name val="Calibri"/></font><font><sz val="10"/><color rgb="FF6B7280"/><name val="Calibri"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0568A0"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFD7DBE7"/></left><right style="thin"><color rgb="FFD7DBE7"/></right><top style="thin"><color rgb="FFD7DBE7"/></top><bottom style="thin"><color rgb="FFD7DBE7"/></bottom><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            .'</styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();
    }

    private static function cell(int $c, int $r, mixed $v, int $style): string
    {
        $ref = self::col($c).$r;
        if ($v === null || $v === '') {
            return '<c r="'.$ref.'" s="'.$style.'"/>';
        }
        if ((is_int($v) || is_float($v)) && is_finite((float) $v)) {
            return '<c r="'.$ref.'" s="'.$style.'"><v>'.$v.'</v></c>';
        }
        $text = (string) $v;
        // Do not let spreadsheet software run cell text as a formula.
        if (preg_match('/^[=+\-@]/', $text)) {
            $text = "'".$text;
        }

        return '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.self::esc($text).'</t></is></c>';
    }

    private static function col(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    private static function esc(string $s): string
    {
        // Strip characters that are invalid in XML 1.0.
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $s) ?? '';

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
