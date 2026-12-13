<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class ExcelExportService
{
    /**
     * Xuất file .xlsx chuẩn OpenXML với tiêu đề, màu sắc Soul Wine, viền bảng và tự căn độ rộng cột.
     */
    public static function download(string $filename, string $title, string $subtitle, array $data): StreamedResponse
    {
        if (!str_ends_with(strtolower($filename), '.xlsx')) {
            $filename = preg_replace('/\.[^.]+$/', '', $filename) . '.xlsx';
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'sw_xlsx_');
        self::buildXlsx($tmpFile, $title, $subtitle, $data);

        return response()->streamDownload(function () use ($tmpFile) {
            readfile($tmpFile);
            @unlink($tmpFile);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private static function buildXlsx(string $path, string $title, string $subtitle, array $data): void
    {
        $cols = $data['cols'] ?? [];
        $rows = $data['rows'] ?? [];
        $foot = $data['foot'] ?? [];
        $colCount = max(1, count($cols));

        // Calculate auto-fit column widths (in Excel character units)
        $widths = [];
        foreach ($cols as $i => $c) {
            $widths[$i] = mb_strlen((string) ($c['label'] ?? ''), 'UTF-8') + 4;
        }
        foreach ($rows as $row) {
            foreach ($row['cells'] ?? [] as $i => $cell) {
                $len = mb_strlen((string) ($cell['v'] ?? ''), 'UTF-8') + 3;
                $widths[$i] = max($widths[$i] ?? 12, $len);
            }
        }
        foreach ($foot as $i => $f) {
            $len = mb_strlen((string) ($f['v'] ?? ''), 'UTF-8') + 3;
            $widths[$i] = max($widths[$i] ?? 12, $len);
        }
        foreach ($widths as $i => $w) {
            $widths[$i] = min(48, max(12, $w));
        }

        // Build sheet1.xml
        $sheetRows = [];
        $rNum = 1;

        // Row 1: Title
        $sheetRows[] = self::xmlRow($rNum++, [
            ['col' => 0, 'val' => $title, 'style' => 1],
        ], 28);

        // Row 2: Subtitle
        $sheetRows[] = self::xmlRow($rNum++, [
            ['col' => 0, 'val' => $subtitle, 'style' => 2],
        ], 20);

        // Row 3: Blank spacer
        $sheetRows[] = self::xmlRow($rNum++, [], 10);

        // Row 4: Table header
        $hdrCells = [];
        foreach ($cols as $i => $c) {
            $align = ($c['align'] ?? 'left') === 'right' ? 4 : 3;
            $hdrCells[] = ['col' => $i, 'val' => (string) ($c['label'] ?? ''), 'style' => $align];
        }
        $sheetRows[] = self::xmlRow($rNum++, $hdrCells, 26);

        // Data rows (zebra shading)
        foreach ($rows as $idx => $row) {
            $isAlt = ($idx % 2 === 1);
            $rCells = [];
            foreach ($row['cells'] ?? [] as $i => $cell) {
                $isRight = (($cols[$i]['align'] ?? ($cell['align'] ?? 'left')) === 'right');
                // Style: 5=left, 6=right, 7=left-alt, 8=right-alt
                $style = $isRight ? ($isAlt ? 8 : 6) : ($isAlt ? 7 : 5);
                $rCells[] = ['col' => $i, 'val' => (string) ($cell['v'] ?? ''), 'style' => $style];
            }
            $sheetRows[] = self::xmlRow($rNum++, $rCells, 20);
        }

        // Footer row
        if (!empty($foot)) {
            $fCells = [];
            foreach ($foot as $i => $f) {
                $isRight = (($cols[$i]['align'] ?? ($f['align'] ?? 'left')) === 'right');
                $fCells[] = ['col' => $i, 'val' => (string) ($f['v'] ?? ''), 'style' => $isRight ? 10 : 9];
            }
            $sheetRows[] = self::xmlRow($rNum++, $fCells, 22);
        }

        $lastCol = self::colLetter($colCount - 1);
        $colsXml = "<cols>";
        foreach ($widths as $i => $w) {
            $cIdx = $i + 1;
            $colsXml .= "<col min=\"{$cIdx}\" max=\"{$cIdx}\" width=\"{$w}\" customWidth=\"1\"/>";
        }
        $colsXml .= "</cols>";

        $mergeXml = $colCount > 1
            ? "<mergeCells count=\"2\"><mergeCell ref=\"A1:{$lastCol}1\"/><mergeCell ref=\"A2:{$lastCol}2\"/></mergeCells>"
            : "";

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . $colsXml
            . '<sheetData>' . implode('', $sheetRows) . '</sheetData>'
            . $mergeXml
            . '</worksheet>';

        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
        $zip->addFromString('_rels/.rels', self::rootRelsXml());
        $zip->addFromString('xl/workbook.xml', self::workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml());
        $zip->addFromString('xl/styles.xml', self::stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();
    }

    private static function xmlRow(int $rNum, array $cells, int $height): string
    {
        $inner = '';
        foreach ($cells as $c) {
            $ref = self::colLetter($c['col']) . $rNum;
            $val = htmlspecialchars($c['val'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $style = $c['style'];
            $inner .= "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$style}\"><is><t>{$val}</t></is></c>";
        }
        return "<row r=\"{$rNum}\" ht=\"{$height}\" customHeight=\"1\">{$inner}</row>";
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = intdiv($index, 26) - 1;
        }
        return $letter;
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="BaoCao" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private static function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private static function stylesXml(): string
    {
        // Style indices:
        // 0: default
        // 1: Title (14pt bold wine)
        // 2: Subtitle (10pt italic muted)
        // 3: Header left (11pt bold white on wine #8B1E2D)
        // 4: Header right (11pt bold white on wine #8B1E2D)
        // 5: Data left
        // 6: Data right
        // 7: Data left alt (#FAF6F5)
        // 8: Data right alt (#FAF6F5)
        // 9: Footer left (bold on #F6ECEA)
        // 10: Footer right (bold on #F6ECEA)
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="5">'
            . '  <font><sz val="11"/><color rgb="FF241417"/><name val="Arial"/></font>'
            . '  <font><b/><sz val="14"/><color rgb="FF8B1E2D"/><name val="Arial"/></font>'
            . '  <font><i/><sz val="10"/><color rgb="FF6B5559"/><name val="Arial"/></font>'
            . '  <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>'
            . '  <font><b/><sz val="11"/><color rgb="FF241417"/><name val="Arial"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '  <fill><patternFill patternType="none"/></fill>'
            . '  <fill><patternFill patternType="gray125"/></fill>'
            . '  <fill><patternFill patternType="solid"><fgColor rgb="FF8B1E2D"/></patternFill></fill>'
            . '  <fill><patternFill patternType="solid"><fgColor rgb="FFFAF6F5"/></patternFill></fill>'
            . '  <fill><patternFill patternType="solid"><fgColor rgb="FFF6ECEA"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="3">'
            . '  <border><left/><right/><top/><bottom/><diagonal/></border>'
            . '  <border>'
            . '    <left style="thin"><color rgb="FFD6C8C5"/></left>'
            . '    <right style="thin"><color rgb="FFD6C8C5"/></right>'
            . '    <top style="thin"><color rgb="FFD6C8C5"/></top>'
            . '    <bottom style="thin"><color rgb="FFD6C8C5"/></bottom>'
            . '  </border>'
            . '  <border>'
            . '    <left style="thin"><color rgb="FFD6C8C5"/></left>'
            . '    <right style="thin"><color rgb="FFD6C8C5"/></right>'
            . '    <top style="medium"><color rgb="FF8B1E2D"/></top>'
            . '    <bottom style="thin"><color rgb="FFD6C8C5"/></bottom>'
            . '  </border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="11">'
            . '  <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '  <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '  <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '  <xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            . '  <xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1"/></xf>'
            . '  <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '  <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '  <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '  <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '  <xf numFmtId="0" fontId="4" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '  <xf numFmtId="0" fontId="4" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }
}

