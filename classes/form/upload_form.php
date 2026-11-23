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

namespace workshopallocation_upload\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * The list of pairs: a file or pasted text.
 *
 * @package    workshopallocation_upload
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class upload_form extends \moodleform {
    /**
     * Fields.
     */
    public function definition() {
        $mform = $this->_form;
        $mform->addElement(
            'filepicker',
            'userfile',
            get_string('file', 'workshopallocation_upload'),
            null,
            ['accepted_types' => ['.csv', '.txt', '.xlsx', '.ods']]
        );
        $mform->addElement('textarea', 'paste', get_string('paste', 'workshopallocation_upload'), ['rows' => 8, 'cols' => 60]);
        $mform->setType('paste', PARAM_RAW);
        $mform->addHelpButton('paste', 'paste', 'workshopallocation_upload');

        $fields = [];
        foreach (\workshopallocation_upload\importer::FIELDS as $field) {
            $fields[$field] = get_string($field);
        }
        $mform->addElement('select', 'identifyby', get_string('identifyby', 'workshopallocation_upload'), $fields);
        $mform->addElement('advcheckbox', 'removeothers', get_string('removeothers', 'workshopallocation_upload'));
        $mform->addHelpButton('removeothers', 'removeothers', 'workshopallocation_upload');
        $this->add_action_buttons(false, get_string('upload', 'workshopallocation_upload'));
    }

    /**
     * A file or a pasted list is needed.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $draft = file_get_drafarea_files($data['userfile'] ?? 0);
        if (empty($draft->list) && trim($data['paste'] ?? '') === '') {
            $errors['paste'] = get_string('errornofile', 'workshopallocation_upload');
        }
        return $errors;
    }
}
