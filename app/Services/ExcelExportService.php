<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ExcelExportService
{
    /**
     * Generate and return a downloadable .xlsx file response.
     *
     * @param  string  $filename  Filename with .xlsx extension (e.g. "Attendance_Report_24-11-2026.xlsx")
     * @param  string  $sheetTitle  Worksheet title (max 31 characters)
     * @param  array<int, string>  $headers  List of column header labels
     * @param  array<int, array<int, mixed>>  $rows  List of row data matching headers
     * @param  array<int, float|int>  $columnWidths  Optional custom column widths (1-based index)
     */
    public function download(
        string $filename,
        string $sheetTitle,
        array $headers,
        array $rows,
        array $columnWidths = []
    ): BinaryFileResponse {
        $tempFilePath = $this->createXlsxFile($sheetTitle, $headers, $rows, $columnWidths);

        $response = response()->download($tempFilePath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0, must-revalidate',
            'Pragma' => 'public',
        ]);

        return $response->deleteFileAfterSend(true);
    }

    /**
     * Create a standard OpenXML .xlsx archive file on disk and return its path.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, float|int>  $columnWidths
     */
    public function createXlsxFile(
        string $sheetTitle,
        array $headers,
        array $rows,
        array $columnWidths = []
    ): string {
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        if (! $tempFile) {
            throw new RuntimeException('Failed to allocate temporary file for Excel export.');
        }

        $zip = new ZipArchive;
        $opened = $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($opened !== true) {
            throw new RuntimeException("Unable to open Excel zip archive at [{$tempFile}]. Code: {$opened}");
        }

        // 1. Package Relationships
        $zip->addFromString('_rels/.rels', $this->getRelsXml());

        // 2. Content Types declaration
        $zip->addFromString('[Content_Types].xml', $this->getContentTypesXml());

        // 3. Workbook Relationships
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->getWorkbookRelsXml());

        // 4. Workbook Definition
        $zip->addFromString('xl/workbook.xml', $this->getWorkbookXml($sheetTitle));

        // 5. Styles & Formatting (Navy header, borders, alternating zebra rows)
        $zip->addFromString('xl/styles.xml', $this->getStylesXml());

        // 6. Primary Worksheet
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->getSheetXml($headers, $rows, $columnWidths));

        $zip->close();

        return $tempFile;
    }

    /**
     * OpenXML Package Relationships XML.
     */
    protected function getRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    /**
     * OpenXML Content Types XML.
     */
    protected function getContentTypesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML;
    }

    /**
     * OpenXML Workbook Relationships XML.
     */
    protected function getWorkbookRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
    }

    /**
     * OpenXML Workbook Definition XML.
     */
    protected function getWorkbookXml(string $sheetTitle): string
    {
        $safeTitle = substr(preg_replace('/[\\\\\\/?*[\\]:]/', '', $sheetTitle), 0, 31);
        if ($safeTitle === '') {
            $safeTitle = 'Sheet1';
        }
        $escapedTitle = htmlspecialchars($safeTitle, ENT_XML1, 'UTF-8');

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <bookViews>
    <workbookView xWindow="0" yWindow="0" windowWidth="20480" windowHeight="10240"/>
  </bookViews>
  <sheets>
    <sheet name="{$escapedTitle}" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML;
    }

    /**
     * OpenXML Styles XML defining fonts, navy header fill, alternating zebra fills, and borders.
     */
    protected function getStylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <!-- Font 0: Body regular (Calibri 10pt) -->
    <font>
      <sz val="10"/>
      <color rgb="FF1E293B"/>
      <name val="Calibri"/>
      <family val="2"/>
    </font>
    <!-- Font 1: Header bold white (Calibri 11pt) -->
    <font>
      <b/>
      <sz val="11"/>
      <color rgb="FFFFFFFF"/>
      <name val="Calibri"/>
      <family val="2"/>
    </font>
  </fonts>
  <fills count="4">
    <!-- Fill 0: none -->
    <fill><patternFill patternType="none"/></fill>
    <!-- Fill 1: gray125 -->
    <fill><patternFill patternType="gray125"/></fill>
    <!-- Fill 2: Navy header #0F172A -->
    <fill>
      <patternFill patternType="solid">
        <fgColor rgb="FF0F172A"/>
        <bgColor indexed="64"/>
      </patternFill>
    </fill>
    <!-- Fill 3: Subtle zebra row #F8FAFC -->
    <fill>
      <patternFill patternType="solid">
        <fgColor rgb="FFF8FAFC"/>
        <bgColor indexed="64"/>
      </patternFill>
    </fill>
  </fills>
  <borders count="2">
    <!-- Border 0: none -->
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <!-- Border 1: Thin border #CBD5E1 -->
    <border>
      <left style="thin"><color rgb="FFCBD5E1"/></left>
      <right style="thin"><color rgb="FFCBD5E1"/></right>
      <top style="thin"><color rgb="FFCBD5E1"/></top>
      <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="3">
    <!-- 0: Standard body cell (Font 0, Fill 0, Border 1, left align) -->
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="left" vertical="center" wrapText="0"/>
    </xf>
    <!-- 1: Header cell (Font 1, Fill 2 Navy, Border 1, center align, wrap) -->
    <xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="center" vertical="center" wrapText="1"/>
    </xf>
    <!-- 2: Alternating zebra body cell (Font 0, Fill 3, Border 1, left align) -->
    <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="left" vertical="center" wrapText="0"/>
    </xf>
  </cellXfs>
  <cellStyles count="1">
    <cellStyle name="Normal" xfId="0" builtinId="0"/>
  </cellStyles>
</styleSheet>
XML;
    }

    /**
     * OpenXML Worksheet XML with frozen top row, custom column widths, and escaped data rows.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, float|int>  $columnWidths
     */
    protected function getSheetXml(array $headers, array $rows, array $columnWidths = []): string
    {
        $numCols = count($headers);
        $numRows = count($rows) + 1; // +1 for header
        $lastColLetter = $this->getColumnLetter($numCols > 0 ? $numCols : 1);
        $dimension = "A1:{$lastColLetter}{$numRows}";

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'."\n";
        $xml .= '  <dimension ref="'.$dimension.'"/>'."\n";
        $xml .= '  <sheetViews>'."\n";
        $xml .= '    <sheetView tabSelected="1" workbookViewId="0">'."\n";
        $xml .= '      <pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'."\n";
        $xml .= '    </sheetView>'."\n";
        $xml .= '  </sheetViews>'."\n";
        $xml .= '  <sheetFormatPr defaultRowHeight="20"/>'."\n";

        // Column widths
        if ($numCols > 0) {
            $xml .= '  <cols>'."\n";
            for ($colIdx = 1; $colIdx <= $numCols; $colIdx++) {
                $width = $columnWidths[$colIdx] ?? $columnWidths[$colIdx - 1] ?? null;
                if ($width === null) {
                    $headerLen = isset($headers[$colIdx - 1]) ? mb_strlen($headers[$colIdx - 1]) : 10;
                    $width = max(12, min(45, $headerLen + 4));
                }
                $xml .= '    <col min="'.$colIdx.'" max="'.$colIdx.'" width="'.$width.'" customWidth="1"/>'."\n";
            }
            $xml .= '  </cols>'."\n";
        }

        $xml .= '  <sheetData>'."\n";

        // Row 1: Headers (Style 1: Bold Navy)
        $xml .= '    <row r="1" ht="28" customHeight="1">'."\n";
        foreach ($headers as $cIdx => $title) {
            $coord = $this->getColumnLetter($cIdx + 1).'1';
            $escaped = htmlspecialchars((string) $title, ENT_XML1, 'UTF-8');
            $xml .= '      <c r="'.$coord.'" s="1" t="inlineStr"><is><t>'.$escaped.'</t></is></c>'."\n";
        }
        $xml .= '    </row>'."\n";

        // Rows 2..N: Data rows (Alternating styles 0 and 2)
        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 2;
            $styleIdx = ($rIdx % 2 === 0) ? 0 : 2;
            $xml .= '    <row r="'.$rowNum.'" ht="22" customHeight="1">'."\n";
            $colNum = 1;
            foreach ($row as $val) {
                $coord = $this->getColumnLetter($colNum).$rowNum;
                $escaped = htmlspecialchars((string) ($val ?? ''), ENT_XML1, 'UTF-8');
                $xml .= '      <c r="'.$coord.'" s="'.$styleIdx.'" t="inlineStr"><is><t>'.$escaped.'</t></is></c>'."\n";
                $colNum++;
            }
            $xml .= '    </row>'."\n";
        }

        $xml .= '  </sheetData>'."\n";
        $xml .= '</worksheet>';

        return $xml;
    }

    /**
     * Convert a 1-based column number to Excel column letters (1 -> A, 26 -> Z, 27 -> AA).
     */
    public function getColumnLetter(int $colIndex): string
    {
        $letter = '';
        while ($colIndex > 0) {
            $mod = ($colIndex - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $colIndex = intdiv($colIndex - 1, 26);
        }

        return $letter;
    }
}
