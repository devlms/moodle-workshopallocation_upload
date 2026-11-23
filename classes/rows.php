<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace workshopallocation_upload;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\RichText\RichText;

/**
 * Reads rows of cells from pasted text, CSV, .xlsx or .ods.
 *
 * @package    workshopallocation_upload
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rows {
    /** @var int Most rows read. */
    public const MAX_ROWS = 20000;

    /**
     * Rows from pasted text or CSV content: tabs, semicolons or commas, blank rows skipped, cells trimmed.
     *
     * @param string $text
     * @return string[][]
     */
    public static function from_text(string $text): array {
        if (str_starts_with($text, "\xEF\xBB\xBF")) {
            $text = substr($text, 3);
        }
        $lines = preg_split('/\r\n|\r|\n/', $text);
        $delimiter = null;
        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            if ($delimiter === null) {
                $delimiter = self::guess_delimiter($line);
            }
            $cells = array_map(fn($c) => trim((string) $c), str_getcsv(trim($line), $delimiter, '"', ''));
            $cells = array_map(fn($c) => (strlen($c) > 1 && $c[0] === '"' && substr($c, -1) === '"') ?
                trim(str_replace('""', '"', substr($c, 1, -1))) : $c, $cells);
            if (implode('', $cells) === '') {
                continue;
            }
            $rows[] = $cells;
            if (count($rows) > self::MAX_ROWS) {
                break;
            }
        }
        return $rows;
    }

    /**
     * Rows from an uploaded file, recognised by its content.
     *
     * @param string $path
     * @return string[][]
     * @throws \moodle_exception When the file cannot be read.
     */
    public static function from_file(string $path): array {
        $start = (string) file_get_contents($path, false, null, 0, 4);
        if ($start === "PK\x03\x04") {
            return self::from_spreadsheet($path);
        }
        $text = (string) file_get_contents($path);
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new \moodle_exception('errornotutf8', 'workshopallocation_upload');
        }
        if (str_contains($text, "\0")) {
            throw new \moodle_exception('errornotspreadsheet', 'workshopallocation_upload');
        }
        return self::from_text($text);
    }

    /**
     * Pick the separator used in the first line.
     *
     * @param string $line
     * @return string
     */
    private static function guess_delimiter(string $line): string {
        if (str_contains($line, "\t")) {
            return "\t";
        }
        return substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
    }

    /**
     * Rows of the first sheet of an .xlsx or .ods file.
     *
     * @param string $path
     * @return string[][]
     */
    private static function from_spreadsheet(string $path): array {
        $reader = null;
        foreach ([new \PhpOffice\PhpSpreadsheet\Reader\Xlsx(), new \PhpOffice\PhpSpreadsheet\Reader\Ods()] as $candidate) {
            try {
                if ($candidate->canRead($path)) {
                    $reader = $candidate;
                    break;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }
        if (!$reader) {
            throw new \moodle_exception('errornotspreadsheet', 'workshopallocation_upload');
        }
        $reader->setReadDataOnly(true);
        $reader->setReadEmptyCells(false);
        try {
            $names = $reader->listWorksheetNames($path);
            if ($names) {
                $reader->setLoadSheetsOnly([reset($names)]);
            }
            $spreadsheet = $reader->load($path);
        } catch (\Throwable $e) {
            throw new \moodle_exception('errornotspreadsheet', 'workshopallocation_upload', '', null, $e->getMessage());
        }
        $sheet = $spreadsheet->getSheet(0);
        $maxrow = min($sheet->getHighestDataRow(), self::MAX_ROWS);
        $maxcol = min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), 50);
        $rows = [];
        for ($r = 1; $r <= $maxrow; $r++) {
            $row = [];
            for ($c = 1; $c <= $maxcol; $c++) {
                $row[] = self::cell_text($sheet->getCell(Coordinate::stringFromColumnIndex($c) . $r));
            }
            if (implode('', $row) !== '') {
                $rows[] = $row;
            }
        }
        $spreadsheet->disconnectWorksheets();
        return $rows;
    }

    /**
     * A cell as trimmed text; numbers such as ID numbers without ".0", formulas as their last value.
     *
     * @param Cell $cell
     * @return string
     */
    private static function cell_text(Cell $cell): string {
        $value = $cell->getValue();
        if ($cell->isFormula()) {
            $value = $cell->getOldCalculatedValue();
        }
        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }
        if (is_float($value) && $value == floor($value) && abs($value) < 1e15) {
            return sprintf('%d', $value);
        }
        if (is_bool($value) || $value === null) {
            return '';
        }
        return trim((string) $value);
    }
}
