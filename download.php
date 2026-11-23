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
 * Download the current allocations as CSV, ready to edit and upload again.
 *
 * @package    workshopallocation_upload
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/workshop/locallib.php');
require_once($CFG->libdir . '/csvlib.class.php');

$cmid = required_param('cmid', PARAM_INT);
$field = optional_param('field', 'email', PARAM_ALPHA);
if (!in_array($field, \workshopallocation_upload\importer::FIELDS, true)) {
    $field = 'email';
}

$cm = get_coursemodule_from_id('workshop', $cmid, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$record = $DB->get_record('workshop', ['id' => $cm->instance], '*', MUST_EXIST);
require_login($course, false, $cm);
require_capability('mod/workshop:allocate', context_module::instance($cm->id));

$workshop = new workshop($record, $cm, $course);
$rows = (new \workshopallocation_upload\importer($workshop))->export_rows($field);
$filename = clean_filename(format_string($workshop->name) . ' allocations');
csv_export_writer::download_array($filename, $rows);
