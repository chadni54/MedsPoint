<?php

namespace App\Shared\Support;

use App\Shared\Exceptions\ApiException;
use Generator;
use SimpleXMLElement;
use XMLReader;
use ZipArchive;

/** Reads the rows of an uploaded CSV file, or of the first sheet of an Excel file, as text. */
class SpreadsheetReader
{
    /** A small zip file can unpack to gigabytes. */
    private const MAX_UNPACKED_BYTES = 20 * 1024 * 1024;

    private const MAX_COLUMNS = 100;

    private const MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const RELATIONSHIPS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /**
     * @return Generator<int, array<int, string>> Row number as Excel shows it => trimmed cells by
     *                                            column, from 0. An Excel row leaves out its empty cells.
     */
    public static function rows(string $path): Generator
    {
        // The content decides, because a file can have the wrong extension.
        return file_get_contents($path, length: 4) === "PK\x03\x04" ? self::xlsx($path) : self::csv($path);
    }

    /** @return Generator<int, array<int, string>> */
    private static function csv(string $path): Generator
    {
        $text = self::utf8((string) file_get_contents($path));

        if (str_contains($text, "\0")) {
            throw self::unreadable();
        }

        $firstLine = strtok($text, "\r\n") ?: '';
        $separator = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $file = fopen('php://temp', 'w+b');

        try {
            fwrite($file, $text);
            rewind($file);

            for ($number = 1; ($cells = fgetcsv($file, separator: $separator, escape: '')) !== false; $number++) {
                yield $number => array_map(fn (?string $cell) => self::withoutFormulaMark(trim($cell ?? '')), $cells);
            }
        } finally {
            fclose($file);
        }
    }

    /** SpreadsheetFile puts a ' before a text that Excel could run as a formula. */
    private static function withoutFormulaMark(string $cell): string
    {
        return preg_replace("/\\A'(?=[=+\\-@])/", '', $cell) ?? $cell;
    }

    /** Excel saves a plain "CSV" in the Windows alphabet, and "CSV UTF-8" with a mark in front. */
    private static function utf8(string $text): string
    {
        return match (true) {
            str_starts_with($text, "\xEF\xBB\xBF") => mb_scrub(substr($text, 3), 'UTF-8'),
            str_starts_with($text, "\xFF\xFE") => mb_convert_encoding(substr($text, 2), 'UTF-8', 'UTF-16LE'),
            mb_check_encoding($text, 'UTF-8') => $text,
            default => mb_convert_encoding($text, 'UTF-8', 'Windows-1252'),
        };
    }

    /** @return Generator<int, array<int, string>> */
    private static function xlsx(string $path): Generator
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw self::unreadable();
        }

        try {
            $sheet = self::part($zip, self::firstSheetPath($zip)) ?? throw self::unreadable();
            $strings = self::sharedStrings(self::part($zip, 'xl/sharedStrings.xml'));
        } finally {
            $zip->close();
        }

        $number = 0;

        foreach (self::elements($sheet, 'row') as $row) {
            // Programs other than Excel may leave out the row and cell positions.
            $number = (int) ($row['r'] ?? $number + 1);
            $cells = [];
            $column = -1;

            foreach ($row->children(self::MAIN)->c as $cell) {
                $attributes = $cell->attributes();
                $column = isset($attributes['r']) ? self::columnIndex((string) $attributes['r']) : $column + 1;

                if ($column < self::MAX_COLUMNS) {
                    $cells[$column] = trim(self::cellText($cell, (string) $attributes['t'], $strings));
                }
            }

            yield $number => $cells;
        }
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        $sheet = null;

        foreach (self::elements(self::part($zip, 'xl/workbook.xml') ?? throw self::unreadable(), 'sheet') as $sheet) {
            break;
        }

        $id = (string) $sheet?->attributes(self::RELATIONSHIPS)['id'];

        foreach (self::elements(self::part($zip, 'xl/_rels/workbook.xml.rels') ?? throw self::unreadable(), 'Relationship') as $link) {
            if ((string) $link['Id'] === $id) {
                $target = (string) $link['Target'];

                return str_starts_with($target, '/') ? ltrim($target, '/') : "xl/{$target}";
            }
        }

        throw self::unreadable();
    }

    /** @return list<string> */
    private static function sharedStrings(?string $xml): array
    {
        $strings = [];

        foreach ($xml === null ? [] : self::elements($xml, 'si') as $item) {
            $strings[] = self::richText($item);
        }

        return $strings;
    }

    /** @param list<string> $strings */
    private static function cellText(SimpleXMLElement $cell, string $type, array $strings): string
    {
        $parts = $cell->children(self::MAIN);
        $value = (string) $parts->v;

        return match ($type) {
            's' => $strings[(int) $value] ?? '',
            'inlineStr' => self::richText($parts->is),
            // A formula that failed, such as #N/A.
            'e' => '',
            'str', 'b', 'd' => $value,
            // Long numbers can be stored as 7.700900123E9.
            default => preg_match('/\A\d+(\.\d+)?E\+?\d+\z/i', $value) === 1 ? sprintf('%.0F', (float) $value) : $value,
        };
    }

    /** A text can be split into parts with their own style. */
    private static function richText(SimpleXMLElement $item): string
    {
        $parts = $item->children(self::MAIN);
        $text = (string) $parts->t;

        foreach ($parts->r as $run) {
            $text .= $run->children(self::MAIN)->t;
        }

        return $text;
    }

    /** "C7" is column 2. */
    private static function columnIndex(string $reference): int
    {
        $index = 0;

        foreach (str_split(substr(preg_replace('/[^A-Z]/', '', $reference), 0, 3)) as $letter) {
            $index = $index * 26 + ord($letter ?: 'A') - 64;
        }

        return $index - 1;
    }

    private static function part(ZipArchive $zip, string $name): ?string
    {
        if ($zip->locateName($name) === false) {
            return null;
        }

        // Reads one byte too many on purpose: the size written in the zip file can be false.
        $content = $zip->getFromName($name, self::MAX_UNPACKED_BYTES + 1);

        if ($content === false || strlen($content) > self::MAX_UNPACKED_BYTES) {
            throw self::unreadable();
        }

        return $content;
    }

    /** @return Generator<int, SimpleXMLElement> Read one by one to keep memory use low. */
    private static function elements(string $xml, string $name): Generator
    {
        $previous = libxml_use_internal_errors(true);
        $reader = new XMLReader;

        try {
            if (! $reader->XML($xml, flags: LIBXML_NONET)) {
                throw self::unreadable();
            }

            while ($reader->read()) {
                // Excel never writes one. It could define entities that read files or use up memory.
                if ($reader->nodeType === XMLReader::DOC_TYPE) {
                    throw self::unreadable();
                }

                if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === $name) {
                    $element = simplexml_load_string($reader->readOuterXml(), options: LIBXML_NONET);

                    if ($element === false) {
                        throw self::unreadable();
                    }

                    yield $element;
                }
            }

            if (libxml_get_errors() !== []) {
                throw self::unreadable();
            }
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private static function unreadable(): ApiException
    {
        return new ApiException('This file could not be read. Save it as CSV or Excel (.xlsx) and try again.', 422, errorCode: 'FILE_UNREADABLE');
    }
}
