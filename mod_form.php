<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * URL configuration form
 *
 * @package    mod_ubicast
 * @copyright  2013 UbiCast {@link https://www.ubicast.eu}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

require_once($CFG->dirroot . '/course/moodleform_mod.php');

class mod_ubicast_mod_form extends moodleform_mod {
    public function definition() {
        global $CFG, $COURSE;
        $mform = $this->_form;

        $config = get_config('ubicast');

        // Adding the "general" fieldset, where all the common settings are shown.
        $mform->addElement('header', 'general', get_string('general', 'form'));
        // Adding the standard "name" field.
        $mform->addElement('text', 'name', get_string('name'),
            ['size' => '255']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        // Adding the optional "intro" and "introformat" pair of fields.
        $this->standard_intro_elements();

        // Adding the "content" fieldset, where all the ubicast related settings are shown.
        $mform->addElement('header', 'resource_mod_ubicast', get_string('form_resource_header', 'ubicast'));
        $mform->addElement('html', '
            <div class="fitem">
                <div class="felement" style="margin: 0;">
                    <iframe class="ubicast-iframe" style="margin: 0; width: 450px; height: 10px;" src="" frameborder="0"></iframe>
                </div>
            </div>
            <script type="text/javascript" src="' . $CFG->wwwroot . '/mod/ubicast/statics/media_selector.js?_=m12"></script>
            <script type="text/javascript">
                var mainMediaSelector = new window.MediaSelector({
                    moodleURL: "' . $CFG->wwwroot . '/mod/ubicast/lti.php?id=' . $COURSE->id . '",
                    nudgisURL: "' . $config->ubicast_url . '",
                    filterBySpeaker: ' . $config->ubicast_speakerfilter . ',
                    target: "id_resource_mod_ubicast"
                });
            </script>');
        // A pasted URL is replaced by the resource ID it contains by the media selector script
        // (client side) and by \mod_ubicast\local\resource_id::clean() (server side).
        $mform->addElement('text', 'mediaid', get_string('form_resource', 'ubicast'), ['size' => '20']);
        $mform->addHelpButton('mediaid', 'form_resource', 'ubicast');
        $mform->setType('mediaid', PARAM_TEXT);
        $mform->addRule('mediaid', null, 'required', null, 'client');

        // Add standard elements, common to all modules.
        $this->standard_coursemodule_elements();

        // Add standard buttons, common to all modules.
        $this->add_action_buttons();
    }

    /**
     * Validate the form data.
     *
     * @param array $data Array of ("fieldname" => value) of submitted data.
     * @param array $files Array of uploaded files "element_name" => tmp_file_path.
     * @return array Array of ("fieldname" => error message).
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $mediaid = $data['mediaid'] ?? '';
        if (\mod_ubicast\local\resource_id::is_invalid($mediaid)) {
            $errors['mediaid'] = get_string('form_resource_invalid', 'ubicast');
        } else if (\mod_ubicast\local\resource_id::clean($mediaid) === '') {
            $errors['mediaid'] = get_string('required');
        }
        return $errors;
    }
}
