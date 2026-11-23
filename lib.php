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
 * Upload allocations: who reviews whom, from a file or a pasted list.
 *
 * @package    workshopallocation_upload
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../lib.php');
require_once(__DIR__ . '/../../locallib.php');

/**
 * Allocator: the class name is fixed by workshop::allocator_instance().
 *
 * @package    workshopallocation_upload
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workshop_upload_allocator implements workshop_allocator {
    /** @var workshop */
    protected $workshop;

    /** @var \workshopallocation_upload\form\upload_form */
    protected $mform;

    /**
     * Constructor.
     *
     * @param workshop $workshop
     */
    public function __construct(workshop $workshop) {
        $this->workshop = $workshop;
    }

    /**
     * Read the submitted list and allocate.
     *
     * @return workshop_allocation_result
     */
    public function init() {
        global $PAGE;
        $result = new workshop_allocation_result($this);
        $this->mform = new \workshopallocation_upload\form\upload_form($PAGE->url);
        if ($this->mform->is_cancelled() || !($data = $this->mform->get_data())) {
            $result->set_status(workshop_allocation_result::STATUS_VOID);
            return $result;
        }
        require_sesskey();
        $path = $this->mform->save_temp_file('userfile');
        try {
            if ($path) {
                $rows = \workshopallocation_upload\rows::from_file($path);
            } else {
                $rows = \workshopallocation_upload\rows::from_text($data->paste);
            }
            $importer = new \workshopallocation_upload\importer($this->workshop);
            $importer->run($rows, $data->identifyby, !empty($data->removeothers), $result);
        } catch (moodle_exception $e) {
            $result->set_status(workshop_allocation_result::STATUS_FAILED, $e->getMessage());
        } finally {
            if ($path) {
                @unlink($path);
            }
        }
        return $result;
    }

    /**
     * The form, with a link to download the current pairs.
     *
     * @return string HTML
     */
    public function ui() {
        global $OUTPUT;
        $out = $OUTPUT->box(get_string('intro', 'workshopallocation_upload'));
        $links = [];
        foreach (\workshopallocation_upload\importer::FIELDS as $field) {
            $url = new moodle_url(
                '/mod/workshop/allocation/upload/download.php',
                ['cmid' => $this->workshop->cm->id, 'field' => $field]
            );
            $links[] = html_writer::link($url, get_string($field));
        }
        $out .= html_writer::tag('p', get_string('download', 'workshopallocation_upload') . ': ' . implode(' | ', $links));
        $out .= $this->mform->render();
        return $out;
    }

    /**
     * Nothing stored per workshop.
     *
     * @param int $workshopid
     */
    public static function delete_instance($workshopid) {
    }
}
