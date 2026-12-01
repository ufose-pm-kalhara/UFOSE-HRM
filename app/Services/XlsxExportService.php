<?php
/**
 * XlsxExportService — Pure-PHP multi-sheet OOXML (.xlsx) workbook generator
 * with styled headers, column widths, alignments, alternating fills, formulas, and embedded native charts.
 */

namespace App\Services;

class XlsxExportService
{
    private array $sheets = [];

    /**
     * Add a worksheet definition.
     *
     * @param string $title Sheet tab name (<= 31 chars)
     * @param array $rows Each row: ['cells' => [['v' => val, 't' => 's'|'n'|'f', 's' => styleIndex], ...], 'height' => float]
     * @param array $colWidths Column widths in character units (1-based index => width)
     * @param array $merges Array of merge ranges e.g. ['A1:H1']
     * @param array|null $chart Optional native bar chart spec ['title' => ..., 'categories' => 'B6:B15', 'values' => 'C6:C15', 'seriesName' => 'Total Hours', 'fromCol' => 0, 'fromRow' => 14, 'toCol' => 7, 'toRow' => 30]
     */
    public function addSheet(string $title, array $rows, array $colWidths = [], array $merges = [], ?array $chart = null): void
    {
        $cleanTitle = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '', $title);
        $cleanTitle = substr(trim($cleanTitle) ?: 'Sheet', 0, 31);
        $this->sheets[] = [
            'title' => $cleanTitle,
            'rows' => $rows,
            'colWidths' => $colWidths,
            'merges' => $merges,
            'chart' => $chart,
        ];
    }

    /**
     * Style indices used in styles.xml:
     * 0: Default body left
     * 1: Title banner (dark emerald #064E3B, white 14pt bold, left)
     * 2: Subtitle banner (soft emerald #ECFDF5, dark #065F46 italic, left)
     * 3: Section heading (#D1FAE5, dark #064E3B bold, left)
     * 4: Table header left (#059669, white bold)
     * 5: Table header center (#059669, white bold)
     * 6: Table header right (#059669, white bold)
     * 7: Body left (even white)
     * 8: Body center (even white)
     * 9: Body right (even white, numeric 0.00)
     * 10: Body left (odd #F8FAFC)
     * 11: Body center (odd #F8FAFC)
     * 12: Body right (odd #F8FAFC, numeric 0.00)
     * 13: Total/Summary row left (#E2E8F0, bold)
     * 14: Total/Summary row center (#E2E8F0, bold)
     * 15: Total/Summary row right (#E2E8F0, bold 0.00)
     * 16: Status pill green (#DCFCE7, text #166534 bold center)
     * 17: Status pill amber (#FEF3C7, text #92400E bold center)
     * 18: Status pill red (#FEE2E2, text #991B1B bold center)
     * 19: Body integer right (even)
     * 20: Body integer right (odd)
     * 21: Total integer right (#E2E8F0, bold)
     */
    public function download(string $filename): void
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('PHP ZipArchive extension is required for XLSX export.');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'ufose_xlsx_');
        $zip = new \ZipArchive();
        if ($zip->open($tmpFile, \ZipArchive::OVERWRITE | \ZipArchive::CREATE) !== true) {
            throw new \RuntimeException('Could not initialize XLSX archive.');
        }

        $hasAnyChart = false;
        foreach ($this->sheets as $s) {
            if (!empty($s['chart'])) {
                $hasAnyChart = true;
                break;
            }
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml($hasAnyChart));
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());

        $chartIdx = 1;
        foreach ($this->sheets as $idx => $sheet) {
            $sNum = $idx + 1;
            $hasChart = !empty($sheet['chart']);
            $zip->addFromString("xl/worksheets/sheet{$sNum}.xml", $this->buildSheetXml($sheet, $hasChart ? $chartIdx : null));

            if ($hasChart) {
                $zip->addFromString(
                    "xl/worksheets/_rels/sheet{$sNum}.xml.rels",
                    '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing' . $chartIdx . '.xml"/>'
                    . '</Relationships>'
                );
                $zip->addFromString("xl/drawings/drawing{$chartIdx}.xml", $this->buildDrawingXml($sheet['chart'], $chartIdx));
                $zip->addFromString(
                    "xl/drawings/_rels/drawing{$chartIdx}.xml.rels",
                    '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/chart" Target="../charts/chart' . $chartIdx . '.xml"/>'
                    . '</Relationships>'
                );
                $zip->addFromString("xl/charts/chart{$chartIdx}.xml", $this->buildBarChartXml($sheet['title'], $sheet['chart']));
                $chartIdx++;
            }
        }

        $zip->close();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
        header('Content-Length: ' . filesize($tmpFile));
        header('Cache-Control: max-age=0');
        readfile($tmpFile);
        @unlink($tmpFile);
        exit;
    }

    private function esc(mixed $val): string
    {
        return htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function colLetter(int $zeroIdx): string
    {
        $n = $zeroIdx + 1;
        $str = '';
        while ($n > 0) {
            $m = ($n - 1) % 26;
            $str = chr(65 + $m) . $str;
            $n = intdiv($n - $m - 1, 26);
        }
        return $str;
    }

    private function buildContentTypesXml(bool $hasCharts): string
    {
        $overrides = '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

        $chartIdx = 1;
        foreach ($this->sheets as $i => $s) {
            $num = $i + 1;
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $num . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            if (!empty($s['chart'])) {
                $overrides .= '<Override PartName="/xl/drawings/drawing' . $chartIdx . '.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
                $overrides .= '<Override PartName="/xl/charts/chart' . $chartIdx . '.xml" ContentType="application/vnd.openxmlformats-officedocument.drawingml.chart+xml"/>';
                $chartIdx++;
            }
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . $overrides
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookRelsXml(): string
    {
        $rels = '';
        $count = count($this->sheets);
        for ($i = 1; $i <= $count; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $rels .= '<Relationship Id="rId' . ($count + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels . '</Relationships>';
    }

    private function buildWorkbookXml(): string
    {
        $sheetsXml = '';
        foreach ($this->sheets as $i => $sheet) {
            $id = $i + 1;
            $sheetsXml .= '<sheet name="' . $this->esc($sheet['title']) . '" sheetId="' . $id . '" r:id="rId' . $id . '"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetsXml . '</sheets></workbook>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <numFmts count="2">
    <numFmt numFmtId="164" formatCode="0.00"/>
    <numFmt numFmtId="165" formatCode="#,##0.00;(#,##0.00);&quot;-&quot;"/>
  </numFmts>
  <fonts count="8">
    <font><sz val="10"/><name val="Calibri"/><color rgb="FF1E293B"/></font>
    <font><b/><sz val="14"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>
    <font><i/><sz val="10"/><name val="Calibri"/><color rgb="FF065F46"/></font>
    <font><b/><sz val="11"/><name val="Calibri"/><color rgb="FF064E3B"/></font>
    <font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>
    <font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF166534"/></font>
    <font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF92400E"/></font>
    <font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF991B1B"/></font>
  </fonts>
  <fills count="11">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF064E3B"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFD1FAE5"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF059669"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFCBD5E1"/></left>
      <right style="thin"><color rgb="FFCBD5E1"/></right>
      <top style="thin"><color rgb="FFCBD5E1"/></top>
      <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="26">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="1" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="3" borderId="1" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
    <xf numFmtId="0" fontId="3" fillId="4" borderId="1" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
    <xf numFmtId="0" fontId="4" fillId="5" borderId="1" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="5" borderId="1" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="5" borderId="1" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="164" fontId="0" fillId="0" borderId="1" applyFont="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="6" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="6" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="164" fontId="0" fillId="6" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="0" fontId="3" fillId="7" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
    <xf numFmtId="0" fontId="3" fillId="7" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="164" fontId="3" fillId="7" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="0" fontId="5" fillId="8" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="6" fillId="9" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="7" fillId="10" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="1" fontId="0" fillId="0" borderId="1" applyFont="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="1" fontId="0" fillId="6" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="1" fontId="3" fillId="7" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="165" fontId="0" fillId="0" borderId="1" applyFont="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="165" fontId="0" fillId="6" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="165" fontId="3" fillId="7" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="165" fontId="3" fillId="4" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
  </cellXfs>
</styleSheet>';
    }

    private function buildSheetXml(array $sheet, ?int $chartId): string
    {
        $colsXml = '';
        if (!empty($sheet['colWidths'])) {
            $colsXml = '<cols>';
            foreach ($sheet['colWidths'] as $colIdx => $width) {
                $colsXml .= '<col min="' . (int) $colIdx . '" max="' . (int) $colIdx . '" width="' . (float) $width . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $rowsXml = '';
        foreach ($sheet['rows'] as $rIdx => $rowSpec) {
            $rNum = $rIdx + 1;
            $ht = !empty($rowSpec['height']) ? ' ht="' . (float) $rowSpec['height'] . '" customHeight="1"' : ' ht="20" customHeight="1"';
            $rowsXml .= '<row r="' . $rNum . '"' . $ht . '>';
            foreach ($rowSpec['cells'] as $cIdx => $cell) {
                $ref = $this->colLetter($cIdx) . $rNum;
                $s = (int) ($cell['s'] ?? 0);
                $type = $cell['t'] ?? (is_numeric($cell['v'] ?? '') ? 'n' : 's');
                $val = $cell['v'] ?? '';

                if ($type === 'f') {
                    $rowsXml .= '<c r="' . $ref . '" s="' . $s . '"><f>' . $this->esc($val) . '</f></c>';
                } elseif ($type === 'n') {
                    $rowsXml .= '<c r="' . $ref . '" s="' . $s . '"><v>' . (float) $val . '</v></c>';
                } else {
                    $rowsXml .= '<c r="' . $ref . '" t="inlineStr" s="' . $s . '"><is><t>' . $this->esc($val) . '</t></is></c>';
                }
            }
            $rowsXml .= '</row>';
        }

        $mergesXml = '';
        if (!empty($sheet['merges'])) {
            $mergesXml = '<mergeCells count="' . count($sheet['merges']) . '">';
            foreach ($sheet['merges'] as $m) {
                $mergesXml .= '<mergeCell ref="' . $this->esc($m) . '"/>';
            }
            $mergesXml .= '</mergeCells>';
        }

        $drawingXml = $chartId ? '<drawing r:id="rId1"/>' : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $mergesXml
            . $drawingXml
            . '</worksheet>';
    }

    private function buildDrawingXml(array $chart, int $id): string
    {
        $fc = (int) ($chart['fromCol'] ?? 0);
        $fr = (int) ($chart['fromRow'] ?? 10);
        $tc = (int) ($chart['toCol'] ?? 7);
        $tr = (int) ($chart['toRow'] ?? 26);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <xdr:twoCellAnchor>
    <xdr:from><xdr:col>' . $fc . '</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>' . $fr . '</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from>
    <xdr:to><xdr:col>' . $tc . '</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>' . $tr . '</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:to>
    <xdr:graphicFrame macro="">
      <xdr:nvGraphicFramePr>
        <xdr:cNvPr id="' . ($id + 1) . '" name="Chart ' . $id . '"/>
        <xdr:cNvGraphicFramePr/>
      </xdr:nvGraphicFramePr>
      <xdr:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/></xdr:xfrm>
      <a:graphic>
        <a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/chart">
          <c:chart xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" r:id="rId1"/>
        </a:graphicData>
      </a:graphic>
    </xdr:graphicFrame>
    <xdr:clientData/>
  </xdr:twoCellAnchor>
</xdr:wsDr>';
    }

    private function buildBarChartXml(string $sheetTitle, array $chart): string
    {
        $title = $this->esc($chart['title'] ?? 'Performance Chart');
        $series = $this->esc($chart['seriesName'] ?? 'Total Hours');
        $cats = $this->esc("'{$sheetTitle}'!" . $chart['categories']);
        $vals = $this->esc("'{$sheetTitle}'!" . $chart['values']);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<c:chartSpace xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">
  <c:chart>
    <c:title><c:tx><c:rich><a:bodyPr/><a:lstStyle/><a:p><a:r><a:rPr lang="en-US" sz="1200" b="1"/><a:t>' . $title . '</a:t></a:r></a:p></c:rich></c:tx><c:overlay val="0"/></c:title>
    <c:plotArea>
      <c:layout/>
      <c:barChart>
        <c:barDir val="col"/>
        <c:grouping val="clustered"/>
        <c:ser>
          <c:idx val="0"/><c:order val="0"/>
          <c:tx><c:v>' . $series . '</c:v></c:tx>
          <c:spPr><a:solidFill><a:srgbClr val="10B981"/></a:solidFill></c:spPr>
          <c:cat><c:strRef><c:f>' . $cats . '</c:f></c:strRef></c:cat>
          <c:val><c:numRef><c:f>' . $vals . '</c:f></c:numRef></c:val>
        </c:ser>
        <c:axId val="1"/><c:axId val="2"/>
      </c:barChart>
      <c:catAx><c:axId val="1"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:delete val="0"/><c:axPos val="b"/><c:crossAx val="2"/></c:catAx>
      <c:valAx><c:axId val="2"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:delete val="0"/><c:axPos val="l"/><c:majorGridlines/><c:crossAx val="1"/></c:valAx>
    </c:plotArea>
    <c:legend><c:legendPos val="b"/><c:overlay val="0"/></c:legend>
    <c:plotVisOnly val="1"/>
  </c:chart>
</c:chartSpace>';
    }
}
