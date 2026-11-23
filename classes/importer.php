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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/workshop/locallib.php');
require_once($CFG->dirroot . '/mod/workshop/allocation/lib.php');

/**
 * Turns a list of reviewer and author pairs into workshop allocations.
 *
 * @package    workshopallocation_upload
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class importer {
    /** @var string[] Fields users can be identified by. */
    public const FIELDS = ['email', 'username', 'idnumber'];

    /** @var \workshop */
    private $workshop;

    /** @var array Cache of resolved identifiers. */
    private $resolved = [];

    /**
     * Constructor.
     *
     * @param \workshop $workshop
     */
    public function __construct(\workshop $workshop) {
        $this->workshop = $workshop;
    }

    /**
     * Add the pairs in the rows; optionally remove ungraded pairs that are not listed.
     *
     * @param string[][] $rows First row is the header with "reviewer" and "author" columns.
     * @param string $field email, username or idnumber.
     * @param bool $removeothers Remove ungraded allocations missing from the rows.
     * @param \workshop_allocation_result $result Receives the log and the status.
     */
    public function run(array $rows, string $field, bool $removeothers, \workshop_allocation_result $result): void {
        if (!in_array($field, self::FIELDS, true)) {
            throw new \coding_exception('Unknown identifier field ' . $field);
        }
        $header = array_map(fn($h) => \core_text::strtolower(trim((string) $h)), $rows[0] ?? []);
        $rcol = array_search('reviewer', $header, true);
        $acol = array_search('author', $header, true);
        if ($rcol === false || $acol === false) {
            $message = get_string('errorcolumns', 'workshopallocation_upload');
            $result->set_status(\workshop_allocation_result::STATUS_FAILED, $message);
            return;
        }

        $reviewers = $this->workshop->get_potential_reviewers(false);
        $wanted = [];
        $added = $existing = $skipped = 0;
        $details = [];
        foreach (array_slice($rows, 1) as $i => $row) {
            $line = $i + 2;
            $error = $this->check_row($row, $rcol, $acol, $line, $field, $reviewers, $pair);
            if ($error !== null) {
                $result->log($error, 'error', 1);
                $skipped++;
                continue;
            }
            [$reviewer, $author, $submission] = $pair;
            $wanted[$submission->id][$reviewer->id] = true;
            $a = ['reviewer' => fullname($reviewer), 'author' => fullname($author)];
            $status = $this->workshop->add_allocation($submission, $reviewer->id, 1, true);
            if ($status === \workshop::ALLOCATION_EXISTS) {
                $existing++;
                $details[] = [get_string('existing', 'workshopallocation_upload', $a), 'info'];
            } else {
                $added++;
                $details[] = [get_string('added', 'workshopallocation_upload', $a), 'ok'];
            }
        }

        $removed = 0;
        if ($removeothers) {
            $delete = [];
            foreach ($this->workshop->get_all_assessments() as $assessment) {
                if (!empty($wanted[$assessment->submissionid][$assessment->reviewerid])) {
                    continue;
                }
                $a = [
                    'reviewer' => fullname(\core_user::get_user($assessment->reviewerid)),
                    'author' => fullname(\core_user::get_user($assessment->authorid)),
                ];
                if (!is_null($assessment->grade)) {
                    $result->log(get_string('errorkeptassessed', 'workshopallocation_upload', $a), 'error', 1);
                    continue;
                }
                $delete[] = $assessment->id;
                $details[] = [get_string('removed', 'workshopallocation_upload', $a), 'info'];
            }
            if ($delete) {
                $this->workshop->delete_assessment($delete);
            }
            $removed = count($delete);
        }

        $result->log(get_string('countadded', 'workshopallocation_upload', $added));
        $result->log(get_string('countexisting', 'workshopallocation_upload', $existing), 'info');
        if ($removeothers) {
            $result->log(get_string('countremoved', 'workshopallocation_upload', $removed), 'info');
        }
        if ($skipped) {
            $result->log(get_string('countskipped', 'workshopallocation_upload', $skipped), 'error');
        }
        foreach ($details as [$message, $type]) {
            $result->log($message, $type, 1);
        }
        $result->set_status(\workshop_allocation_result::STATUS_EXECUTED, get_string('done', 'workshopallocation_upload'));
    }

    /**
     * The current allocations as rows, for download and editing.
     *
     * @param string $field email, username or idnumber.
     * @return string[][]
     */
    public function export_rows(string $field): array {
        if (!in_array($field, self::FIELDS, true)) {
            throw new \coding_exception('Unknown identifier field ' . $field);
        }
        $rows = [['reviewer', 'author']];
        foreach ($this->workshop->get_all_assessments() as $assessment) {
            $rows[] = [
                (string) \core_user::get_user($assessment->reviewerid)->$field,
                (string) \core_user::get_user($assessment->authorid)->$field,
            ];
        }
        return $rows;
    }

    /**
     * Check one row; on success $pair holds [reviewer, author, submission].
     *
     * @param array $row
     * @param int $rcol
     * @param int $acol
     * @param int $line
     * @param string $field
     * @param array $reviewers Potential reviewers by id.
     * @param array|null $pair Output.
     * @return string|null Error message, or null when the row is good.
     */
    private function check_row(array $row, int $rcol, int $acol, int $line, string $field, array $reviewers, &$pair): ?string {
        $pair = null;
        $values = [trim((string) ($row[$rcol] ?? '')), trim((string) ($row[$acol] ?? ''))];
        if ($values[0] === '' || $values[1] === '') {
            return get_string('errorempty', 'workshopallocation_upload', $line);
        }
        $users = [];
        foreach ($values as $value) {
            $ids = $this->resolve($field, $value);
            if (count($ids) !== 1) {
                $key = $ids ? 'errormanyusers' : 'errorunknownuser';
                return get_string($key, 'workshopallocation_upload', ['line' => $line, 'value' => $value]);
            }
            $users[] = \core_user::get_user(reset($ids));
        }
        [$reviewer, $author] = $users;
        if (!isset($reviewers[$reviewer->id])) {
            return get_string('errornotreviewer', 'workshopallocation_upload', ['line' => $line, 'name' => fullname($reviewer)]);
        }
        $submission = $this->workshop->get_submission_by_author($author->id);
        if (!$submission) {
            return get_string('errornosubmission', 'workshopallocation_upload', ['line' => $line, 'name' => fullname($author)]);
        }
        if ($reviewer->id == $author->id && empty($this->workshop->useselfassessment)) {
            return get_string('errorself', 'workshopallocation_upload', ['line' => $line, 'name' => fullname($author)]);
        }
        $pair = [$reviewer, $author, $submission];
        return null;
    }

    /**
     * Ids of the users matching an identifier (at most two, enough to know it is ambiguous).
     *
     * @param string $field
     * @param string $value
     * @return int[]
     */
    private function resolve(string $field, string $value): array {
        global $DB, $CFG;
        $key = $field . "\0" . $value;
        if (!isset($this->resolved[$key])) {
            $casesensitive = $field !== 'email';
            $select = $DB->sql_equal($field, ':value', $casesensitive, $casesensitive) .
                ' AND deleted = 0 AND mnethostid = :mnethostid';
            $this->resolved[$key] = array_keys($DB->get_records_select(
                'user',
                $select,
                ['value' => $value, 'mnethostid' => $CFG->mnet_localhost_id],
                '',
                'id',
                0,
                2
            ));
        }
        return $this->resolved[$key];
    }
}
