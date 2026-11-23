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
 * Tests for the allocation importer.
 *
 * @package    workshopallocation_upload
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \workshopallocation_upload\importer
 */
final class importer_test extends \advanced_testcase {
    /** @var \workshop */
    private $workshop;
    /** @var \stdClass[] Students by short name. */
    private $users = [];
    /** @var \mod_workshop_generator */
    private $gen;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $record = $this->getDataGenerator()->create_module('workshop', ['course' => $course->id, 'useselfassessment' => 0]);
        $cm = get_coursemodule_from_instance('workshop', $record->id, $course->id, false, MUST_EXIST);
        $this->workshop = new \workshop($record, $cm, $course);
        $this->gen = $this->getDataGenerator()->get_plugin_generator('mod_workshop');
        foreach (['ana', 'ben', 'chen', 'dina'] as $i => $name) {
            $this->users[$name] = $this->getDataGenerator()->create_and_enrol($course, 'student', [
                'username' => $name, 'email' => $name . '@example.com', 'idnumber' => 'S' . ($i + 1),
            ]);
        }
        foreach (['ana', 'ben', 'chen'] as $name) {
            $this->gen->create_submission($this->workshop->id, $this->users[$name]->id);
        }
    }

    /**
     * Run the importer and return the result.
     *
     * @param array $rows
     * @param string $field
     * @param bool $removeothers
     * @return \workshop_allocation_result
     */
    private function run_import(array $rows, string $field = 'email', bool $removeothers = false): \workshop_allocation_result {
        $allocator = $this->workshop->allocator_instance('manual');
        $result = new \workshop_allocation_result($allocator);
        (new importer($this->workshop))->run($rows, $field, $removeothers, $result);
        return $result;
    }

    /**
     * Pairs that exist now, as "reviewer>author" usernames.
     *
     * @return string[]
     */
    private function pairs(): array {
        $pairs = [];
        foreach ($this->workshop->get_all_assessments() as $a) {
            $pairs[] = \core_user::get_user($a->reviewerid)->username . '>' . \core_user::get_user($a->authorid)->username;
        }
        sort($pairs);
        return $pairs;
    }

    /**
     * Log lines of a type.
     *
     * @param \workshop_allocation_result $result
     * @param string $type
     * @return string[]
     */
    private function logs(\workshop_allocation_result $result, string $type): array {
        $out = [];
        foreach ($result->get_logs() as $log) {
            if ($log->type === $type) {
                $out[] = $log->message;
            }
        }
        return $out;
    }

    public function test_adds_pairs_by_email(): void {
        $result = $this->run_import([
            ['Reviewer', 'Author'],
            ['ben@example.com', 'ana@example.com'],
            ['ana@example.com', 'ben@example.com'],
            ['dina@example.com', 'chen@example.com'],
        ]);
        $this->assertSame(\workshop_allocation_result::STATUS_EXECUTED, $result->get_status());
        $this->assertSame(['ana>ben', 'ben>ana', 'dina>chen'], $this->pairs());
        $this->assertSame([], $this->logs($result, 'error'));
    }

    public function test_identifies_users_by_username_or_id_number(): void {
        $this->run_import([['reviewer', 'author'], ['ben', 'ana']], 'username');
        $this->run_import([['author', 'reviewer'], ['S3', 'S4']], 'idnumber');
        $this->assertSame(['ben>ana', 'dina>chen'], $this->pairs());
    }

    public function test_an_existing_pair_is_kept_once(): void {
        $this->run_import([['reviewer', 'author'], ['ben', 'ana']], 'username');
        $result = $this->run_import([['reviewer', 'author'], ['ben', 'ana'], ['ben', 'ana']], 'username');
        $this->assertSame(['ben>ana'], $this->pairs());
        $this->assertSame([], $this->logs($result, 'error'));
    }

    public function test_bad_rows_are_reported_and_skipped(): void {
        $outsider = $this->getDataGenerator()->create_user(['username' => 'zoe', 'email' => 'zoe@example.com']);
        $result = $this->run_import([
            ['reviewer', 'author'],
            ['nobody', 'ana'],
            ['ben', 'dina'],
            ['zoe', 'ana'],
            ['ana', 'ana'],
            ['', 'ben'],
            ['chen', 'ben'],
        ], 'username');
        $this->assertSame(['chen>ben'], $this->pairs());
        $errors = implode("\n", $this->logs($result, 'error'));
        $this->assertStringContainsString(get_string(
            'errorunknownuser',
            'workshopallocation_upload',
            ['line' => 2, 'value' => 'nobody']
        ), $errors);
        $this->assertStringContainsString(get_string(
            'errornosubmission',
            'workshopallocation_upload',
            ['line' => 3, 'name' => fullname($this->users['dina'])]
        ), $errors);
        $this->assertStringContainsString(get_string(
            'errornotreviewer',
            'workshopallocation_upload',
            ['line' => 4, 'name' => fullname($outsider)]
        ), $errors);
        $this->assertStringContainsString(get_string(
            'errorself',
            'workshopallocation_upload',
            ['line' => 5, 'name' => fullname($this->users['ana'])]
        ), $errors);
        $this->assertStringContainsString(get_string('errorempty', 'workshopallocation_upload', 6), $errors);
    }

    public function test_self_assessment_allowed_when_the_workshop_allows_it(): void {
        $this->workshop->useselfassessment = 1;
        $this->run_import([['reviewer', 'author'], ['ana', 'ana']], 'username');
        $this->assertSame(['ana>ana'], $this->pairs());
    }

    public function test_an_email_shared_by_two_users_is_refused(): void {
        $course = get_course($this->workshop->course->id);
        $twin = $this->getDataGenerator()->create_and_enrol($course, 'student', ['email' => 'ben@example.com']);
        $result = $this->run_import([['reviewer', 'author'], ['ben@example.com', 'ana@example.com']]);
        $this->assertSame([], $this->pairs());
        $this->assertStringContainsString(get_string(
            'errormanyusers',
            'workshopallocation_upload',
            ['line' => 2, 'value' => 'ben@example.com']
        ), implode("\n", $this->logs($result, 'error')));
    }

    public function test_missing_columns_fail_the_whole_file(): void {
        $result = $this->run_import([['email', 'grade'], ['ben@example.com', '5']]);
        $this->assertSame(\workshop_allocation_result::STATUS_FAILED, $result->get_status());
        $this->assertSame(get_string('errorcolumns', 'workshopallocation_upload'), $result->get_message());
        $this->assertSame([], $this->pairs());
    }

    public function test_remove_others_keeps_assessed_pairs(): void {
        $subs = $this->workshop->get_submissions();
        $byauthor = [];
        foreach ($subs as $s) {
            $byauthor[$s->authorid] = $s->id;
        }
        $this->gen->create_assessment($byauthor[$this->users['ana']->id], $this->users['dina']->id);
        $this->gen->create_assessment($byauthor[$this->users['ben']->id], $this->users['dina']->id, ['grade' => 80]);

        $result = $this->run_import([['reviewer', 'author'], ['chen', 'ana']], 'username', true);
        $this->assertSame(['chen>ana', 'dina>ben'], $this->pairs());
        $this->assertCount(1, $this->logs($result, 'error'));
    }

    public function test_without_remove_others_existing_pairs_stay(): void {
        $subs = $this->workshop->get_submissions();
        $first = reset($subs);
        $this->gen->create_assessment($first->id, $this->users['dina']->id);
        $this->run_import([['reviewer', 'author'], ['chen', 'ana']], 'username');
        $this->assertCount(2, $this->pairs());
    }

    public function test_export_rows_lists_current_pairs(): void {
        $this->run_import([['reviewer', 'author'], ['ben', 'ana'], ['dina', 'chen']], 'username');
        $rows = (new importer($this->workshop))->export_rows('email');
        $this->assertSame(['reviewer', 'author'], $rows[0]);
        $body = array_slice($rows, 1);
        sort($body);
        $this->assertSame([['ben@example.com', 'ana@example.com'], ['dina@example.com', 'chen@example.com']], $body);
    }
}
