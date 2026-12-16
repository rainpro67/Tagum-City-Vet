<?php

namespace App\Services;

use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class IncidentXlsxExporter
{
    /**
     * Generate a styled .xlsx spreadsheet matching the official Reported Incidents Log form.
     */
    public static function build(Collection $incidents): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'vrms_inc_');
        if ($tempPath === false) {
            throw new RuntimeException('Unable to allocate temporary file for XLSX export.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tempPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            throw new RuntimeException('Unable to create XLSX archive.');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
        $zip->addFromString('_rels/.rels', self::rootRelsXml());
        $zip->addFromString('xl/workbook.xml', self::workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml());
        $zip->addFromString('xl/styles.xml', self::stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::sheetXml($incidents));
        $zip->close();

        $binary = file_get_contents($tempPath);
        @unlink($tempPath);

        return $binary === false ? '' : $binary;
    }

    private static function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private static function strCell(int $col, int $row, string $value, int $style = 0): string
    {
        $ref = self::colLetter($col) . $row;
        $safe = self::xmlEscape($value);

        return "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$style}\"><is><t xml:space=\"preserve\">{$safe}</t></is></c>";
    }

    private static function numCell(int $col, int $row, int|float $value, int $style = 0): string
    {
        $ref = self::colLetter($col) . $row;

        return "<c r=\"{$ref}\" s=\"{$style}\"><v>{$value}</v></c>";
    }

    private static function sheetXml(Collection $incidents): string
    {
        $printedText = 'Printed: ' . now()->format('F j, Y') . ' · ' . $incidents->count() . ' record(s)';
        $rowsXml = [];

        $rowsXml[] = '<row r="1" ht="18" customHeight="1">' . self::strCell(1, 1, 'Republic of the Philippines', 1) . '</row>';
        $rowsXml[] = '<row r="2" ht="20" customHeight="1">' . self::strCell(1, 2, 'Tagum City Veterinary Office', 1) . '</row>';
        $rowsXml[] = '<row r="3" ht="24" customHeight="1">' . self::strCell(1, 3, 'Reported Incidents Log', 2) . '</row>';
        $rowsXml[] = '<row r="4" ht="18" customHeight="1">' . self::strCell(1, 4, $printedText, 3) . '</row>';
        $rowsXml[] = '<row r="5" ht="10" customHeight="1"/>';

        $headers = ['NO.', 'DATE', 'INCIDENT NO.', 'REPORTED BY', 'LOCATION', 'TYPE', 'ANIMAL', 'STATUS', 'DAYS'];
        $headerCells = [];
        foreach ($headers as $idx => $h) {
            $headerCells[] = self::strCell($idx + 1, 6, $h, 4);
        }
        $rowsXml[] = '<row r="6" ht="24" customHeight="1">' . implode('', $headerCells) . '</row>';

        $rowNum = 7;
        foreach ($incidents->values() as $idx => $inc) {
            $dateStr = $inc->incident_date ? $inc->incident_date->format('m/d/y') : '—';
            $reporter = trim(($inc->reporter_name ?: 'Anonymous') . ($inc->contact ? "\n" . preg_replace('/\s+/', '', $inc->contact) : ''));
            $location = ($inc->landmark ? $inc->landmark . ' · ' : '') . 'Brgy. ' . $inc->barangay . ($inc->purok ? ', Purok ' . $inc->purok : '');
            $typeText = $inc->type_label . ($inc->specific_details ? "\n" . $inc->specific_details : '');

            $cells = [
                self::numCell(1, $rowNum, $idx + 1, 5),
                self::strCell(2, $rowNum, $dateStr, 5),
                self::strCell(3, $rowNum, (string) $inc->incident_no, 5),
                self::strCell(4, $rowNum, $reporter, 6),
                self::strCell(5, $rowNum, $location, 6),
                self::strCell(6, $rowNum, $typeText, 6),
                self::strCell(7, $rowNum, (string) $inc->animal, 5),
                self::strCell(8, $rowNum, (string) $inc->status_label, 5),
                self::numCell(9, $rowNum, (int) $inc->days_open, 5),
            ];

            $rowsXml[] = '<row r="' . $rowNum . '" ht="28" customHeight="1">' . implode('', $cells) . '</row>';
            $rowNum++;
        }

        $widths = [6, 12, 16, 24, 34, 24, 12, 14, 8];
        $colsXml = [];
        foreach ($widths as $i => $w) {
            $col = $i + 1;
            $colsXml[] = "<col min=\"{$col}\" max=\"{$col}\" width=\"{$w}\" customWidth=\"1\"/>";
        }

        $merges = '<mergeCells count="4">'
            . '<mergeCell ref="A1:I1"/>'
            . '<mergeCell ref="A2:I2"/>'
            . '<mergeCell ref="A3:I3"/>'
            . '<mergeCell ref="A4:I4"/>'
            . '</mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<cols>' . implode('', $colsXml) . '</cols>'
            . '<sheetData>' . implode('', $rowsXml) . '</sheetData>'
            . $merges
            . '<pageSetup orientation="landscape" paperSize="9"/>'
            . '</worksheet>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="5">'
            . '<font><sz val="10"/><name val="Calibri"/><color rgb="FF17261D"/></font>'
            . '<font><sz val="10"/><b/><name val="Calibri"/><color rgb="FF17261D"/></font>'
            . '<font><sz val="15"/><b/><name val="Calibri"/><color rgb="FF136C3A"/></font>'
            . '<font><sz val="9"/><name val="Calibri"/><color rgb="FF66756C"/></font>'
            . '<font><sz val="9"/><b/><name val="Calibri"/><color rgb="FF175231"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDFEEE4"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFD1E2D7"/></left><right style="thin"><color rgb="FFD1E2D7"/></right><top style="thin"><color rgb="FFD1E2D7"/></top><bottom style="thin"><color rgb="FFD1E2D7"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="2" borderId="1" xfId="0"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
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
            . '<sheets><sheet name="Reported Incidents Log" sheetId="1" r:id="rId1"/></sheets>'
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
}
