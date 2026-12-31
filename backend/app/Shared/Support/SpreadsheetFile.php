<?php

namespace App\Shared\Support;

use RuntimeException;
use ZipArchive;

/**
 * Writes rows of text to a CSV or Excel file. Every method returns an open temporary file,
 * which the system removes when it is closed.
 */
class SpreadsheetFile
{
    /**
     * @param  iterable<list<string>>  $rows
     * @return resource
     */
    public static function csv(iterable $rows)
    {
        $file = self::temporaryFile();
        // Tells Excel that the file is UTF-8.
        fwrite($file, "\xEF\xBB\xBF");

        foreach ($rows as $row) {
            fputcsv($file, array_map(self::withoutFormula(...), $row), escape: '', eol: "\r\n");
        }

        rewind($file);

        return $file;
    }

    /**
     * A workbook with one sheet. Cells are "inlineStr", which Excel never runs as a formula.
     *
     * @param  iterable<list<string>>  $rows
     * @return resource
     */
    public static function xlsx(iterable $rows, string $sheetName)
    {
        // ZipArchive works with paths only. Both files are deleted here, whatever happens.
        $sheetPath = tempnam(sys_get_temp_dir(), 'sheet');
        $zipPath = tempnam(sys_get_temp_dir(), 'xlsx');

        try {
            self::writeSheet($sheetPath, $rows);
            self::zipWorkbook($zipPath, $sheetPath, $sheetName);

            $file = self::temporaryFile();
            $zip = fopen($zipPath, 'rb');
            stream_copy_to_stream($zip, $file);
            fclose($zip);
            rewind($file);

            return $file;
        } finally {
            @unlink($sheetPath);
            @unlink($zipPath);
        }
    }

    /** Excel can run a CSV cell that starts with one of these as a formula. */
    private static function withoutFormula(string $value): string
    {
        return preg_match('/\A[=+\-@\t\r\n]/', $value) === 1 ? "'{$value}" : $value;
    }

    /** @param iterable<list<string>> $rows */
    private static function writeSheet(string $path, iterable $rows): void
    {
        $sheet = fopen($path, 'wb');

        try {
            fwrite($sheet, self::XML.'<worksheet xmlns="'.self::MAIN.'"><sheetData>');

            foreach ($rows as $row) {
                $cells = array_map(
                    fn (string $value) => '<c t="inlineStr"><is><t xml:space="preserve">'.self::xmlText($value).'</t></is></c>',
                    $row,
                );
                fwrite($sheet, '<row>'.implode('', $cells).'</row>');
            }

            fwrite($sheet, '</sheetData></worksheet>');
        } finally {
            fclose($sheet);
        }
    }

    private static function zipWorkbook(string $zipPath, string $sheetPath, string $sheetName): void
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The Excel file could not be created.');
        }

        $zip->addFromString('[Content_Types].xml', self::XML
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', self::XML
            .'<Relationships xmlns="'.self::PACKAGE_RELATIONSHIPS.'">'
            .'<Relationship Id="rId1" Type="'.self::RELATIONSHIPS.'/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', self::XML
            .'<workbook xmlns="'.self::MAIN.'" xmlns:r="'.self::RELATIONSHIPS.'">'
            .'<sheets><sheet name="'.self::xmlText($sheetName).'" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::XML
            .'<Relationships xmlns="'.self::PACKAGE_RELATIONSHIPS.'">'
            .'<Relationship Id="rId1" Type="'.self::RELATIONSHIPS.'/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>');
        $zip->addFile($sheetPath, 'xl/worksheets/sheet1.xml');

        if (! $zip->close()) {
            throw new RuntimeException('The Excel file could not be saved.');
        }
    }

    /** XML does not allow control characters, even when escaped. */
    private static function xmlText(string $value): string
    {
        $clean = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** @return resource */
    private static function temporaryFile()
    {
        return tmpfile() ?: throw new RuntimeException('A temporary file could not be created.');
    }

    private const XML = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

    private const MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const RELATIONSHIPS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const PACKAGE_RELATIONSHIPS = 'http://schemas.openxmlformats.org/package/2006/relationships';
}
