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

use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Tests for reading rows from pasted text and files.
 *
 * @package    workshopallocation_upload
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \workshopallocation_upload\rows
 */
final class rows_test extends \advanced_testcase {
    /**
     * Separators people paste or save.
     *
     * @return array
     */
    public static function text_provider(): array {
        return [
            'pasted from a spreadsheet (tabs)' => ["Reviewer\tAuthor\nben@example.com\tana@example.com\n"],
            'csv with commas' => ["Reviewer,Author\r\nben@example.com,ana@example.com\r\n"],
            'csv with semicolons and BOM' => ["\xEF\xBB\xBFReviewer;Author\nben@example.com;ana@example.com"],
            'quoted cells and blank lines' => ["\"Reviewer\",\"Author\"\n\n \"ben@example.com\" , \"ana@example.com\"\n\n"],
        ];
    }

    /**
     * Each separator gives the same rows.
     *
     * @dataProvider text_provider
     * @param string $text
     */
    public function test_from_text(string $text): void {
        $this->assertSame([['Reviewer', 'Author'], ['ben@example.com', 'ana@example.com']], rows::from_text($text));
    }

    public function test_from_xlsx_file(): void {
        $s = new Spreadsheet();
        $s->getActiveSheet()->fromArray([['Reviewer', 'Author'], [null, null], ['S2', 'S1']]);
        $path = make_request_directory() . '/pairs.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($s))->save($path);
        $this->assertSame([['Reviewer', 'Author'], ['S2', 'S1']], rows::from_file($path));
    }

    public function test_from_csv_file(): void {
        $path = make_request_directory() . '/pairs.csv';
        file_put_contents($path, "Reviewer;Author\nben;ana\n");
        $this->assertSame([['Reviewer', 'Author'], ['ben', 'ana']], rows::from_file($path));
    }

    public function test_csv_that_is_not_utf8_is_refused(): void {
        $path = make_request_directory() . '/pairs.csv';
        file_put_contents($path, "Reviewer,Author\nJos\xE9,ana\n");
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('errornotutf8', 'workshopallocation_upload'));
        rows::from_file($path);
    }
}
