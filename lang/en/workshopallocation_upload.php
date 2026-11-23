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

/**
 * Strings for workshopallocation_upload.
 *
 * @package    workshopallocation_upload
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['added'] = 'New assessment to be done: {$a->reviewer} is reviewer of {$a->author}';
$string['countadded'] = 'Pairs added: {$a}';
$string['countexisting'] = 'Pairs already there: {$a}';
$string['countremoved'] = 'Pairs removed: {$a}';
$string['countskipped'] = 'Rows skipped: {$a}';
$string['done'] = 'The allocations from your list were saved. Check the skipped rows below.';
$string['download'] = 'Download the current allocations';
$string['errorcolumns'] = 'The first row must name a "reviewer" column and an "author" column.';
$string['errorempty'] = 'Row {$a}: the reviewer or the author is empty.';
$string['errorkeptassessed'] = 'Kept {$a->reviewer} reviewing {$a->author}: the assessment is already graded.';
$string['errormanyusers'] = 'Row {$a->line}: "{$a->value}" matches more than one user.';
$string['errornofile'] = 'Upload a file or paste the list.';
$string['errornosubmission'] = 'Row {$a->line}: {$a->name} has no submission in this workshop.';
$string['errornotreviewer'] = 'Row {$a->line}: {$a->name} cannot review in this workshop.';
$string['errornotspreadsheet'] = 'This file could not be read. Upload a CSV saved as UTF-8, an Excel (.xlsx) or a LibreOffice (.ods) file.';
$string['errornotutf8'] = 'This CSV file is not UTF-8. In Excel, save it as "CSV UTF-8", or upload the .xlsx file itself.';
$string['errorself'] = 'Row {$a->line}: {$a->name} cannot review their own submission (self-assessment is off in this workshop).';
$string['errorunknownuser'] = 'Row {$a->line}: no user found for "{$a->value}".';
$string['existing'] = 'Already allocated: {$a->reviewer} is reviewer of {$a->author}';
$string['file'] = 'File';
$string['identifyby'] = 'Users are identified by';
$string['intro'] = 'Give the list of who reviews whom: one row per pair, with a "reviewer" column and an "author" column. Upload a CSV, Excel (.xlsx) or LibreOffice (.ods) file, or paste the two columns from a spreadsheet.';
$string['paste'] = 'Or paste the list';
$string['paste_help'] = 'Copy the header row and the pairs from a spreadsheet and paste them here. Tabs, commas and semicolons all work.';
$string['pluginname'] = 'Upload allocations';
$string['privacy:metadata'] = 'The upload allocation plugin does not store any personal data. Allocations are stored by the Workshop activity.';
$string['removed'] = 'Removed: {$a->reviewer} no longer reviews {$a->author}';
$string['removeothers'] = 'Remove allocations that are not in the list';
$string['removeothers_help'] = 'Pairs that are not in your list are removed, unless the reviewer has already graded the submission.';
$string['upload'] = 'Allocate';
