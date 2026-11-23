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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

use Behat\Gherkin\Node\TableNode;

/**
 * Steps for workshopallocation_upload.
 *
 * @package    workshopallocation_upload
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_workshopallocation_upload extends behat_base {
    /**
     * Create workshop submissions (mod_workshop has no Behat generator for them).
     *
     * @Given /^the following workshop submissions exist in "(?P<workshop_string>(?:[^"]|\\")*)":$/
     * @param string $workshopname
     * @param TableNode $table Columns: author (username), title.
     */
    public function the_following_workshop_submissions_exist(string $workshopname, TableNode $table): void {
        global $DB;
        $workshopid = $DB->get_field('workshop', 'id', ['name' => $workshopname], MUST_EXIST);
        $generator = testing_util::get_data_generator()->get_plugin_generator('mod_workshop');
        foreach ($table->getHash() as $row) {
            $userid = $DB->get_field('user', 'id', ['username' => $row['author']], MUST_EXIST);
            $generator->create_submission($workshopid, $userid, ['title' => $row['title']]);
        }
    }
}
