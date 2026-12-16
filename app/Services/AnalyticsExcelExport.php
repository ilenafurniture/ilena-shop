<?php

namespace App\Services;

/** Minimal OOXML workbook writer using PHP's bundled ZipArchive extension. */
final class AnalyticsExcelExport
{
    /** @param array<string, array<int, array<int, mixed>>> $sheets */
    public function build(array $sheets): string
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('Ekspor Excel memerlukan ekstensi ZipArchive.');
        }
        $path = tempnam(sys_get_temp_dir(), 'ilena-analytics-');
        if ($path === false) throw new \RuntimeException('File sementara ekspor Excel tidak dapat dibuat.');

        try {
            $zip = new \ZipArchive();
            if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) throw new \RuntimeException('Workbook Excel gagal dibuka.');
            $sheetNames = [];
            $index = 0;
            foreach ($sheets as $name => $rows) {
                $index++;
                $safe = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', (string) $name) ?? 'Laporan', 0, 31);
                if (in_array($safe, $sheetNames, true)) $safe = mb_substr($safe, 0, 26) . '-' . $index;
                $sheetNames[] = $safe;
                $zip->addFromString('xl/worksheets/sheet' . $index . '.xml', $this->worksheet($rows));
            }
            if ($index === 0) {
                $index = 1;
                $sheetNames[] = 'Laporan';
                $zip->addFromString('xl/worksheets/sheet1.xml', $this->worksheet([]));
            }

            $zip->addFromString('[Content_Types].xml', $this->contentTypes($index));
            $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $zip->addFromString('xl/workbook.xml', $this->workbook($sheetNames));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationships($index));
            $zip->addFromString('xl/styles.xml', $this->styles());
            if (! $zip->close()) throw new \RuntimeException('Workbook Excel gagal disimpan.');
            $bytes = file_get_contents($path);
            if ($bytes === false) throw new \RuntimeException('Workbook Excel gagal dibaca.');
            return $bytes;
        } finally {
            if (is_file($path)) @unlink($path);
        }
    }

    private function worksheet(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach (array_values($rows) as $rowIndex => $row) {
            $number = $rowIndex + 1;
            $xml .= '<row r="' . $number . '">';
            foreach (array_values($row) as $columnIndex => $value) {
                $reference = $this->columnName($columnIndex + 1) . $number;
                if (is_int($value) || is_float($value)) {
                    $xml .= '<c r="' . $reference . '"><v>' . (string) $value . '</v></c>';
                } else {
                    $text = htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= '<c r="' . $reference . '" t="inlineStr"><is><t xml:space="preserve">' . $text . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        return $xml . '</sheetData></worksheet>';
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $name = chr(65 + $remainder) . $name;
            $number = intdiv($number - 1, 26);
        }
        return $name;
    }

    private function workbook(array $names): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        foreach ($names as $i => $name) $xml .= '<sheet name="' . htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
        return $xml . '</sheets></workbook>';
    }

    private function workbookRelationships(int $count): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        for ($i = 1; $i <= $count; $i++) $xml .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        $xml .= '<Relationship Id="rId' . ($count + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        return $xml . '</Relationships>';
    }

    private function contentTypes(int $count): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        for ($i = 1; $i <= $count; $i++) $xml .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        return $xml . '</Types>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="1"><font><sz val="11"/><name val="Aptos"/></font></fonts><fills count="1"><fill><patternFill patternType="none"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }
}
