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
 * Mobile output class for ubicast
 *
 * @package    mod_ubicast
 * @copyright  2013 UbiCast {@link https://www.ubicast.eu}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace mod_ubicast\output;

use context_module;
use moodle_url;

/**
 * Mobile output class for ubicast
 *
 * @package    mod_ubicast
 */
class mobile {
    /**
     * Returns the ubicast course view for the mobile app.
     *
     * The app cannot perform the LTI launch itself, so the button opens the Moodle
     * launch page in the browser. The app automatically logs the user in on the
     * browser side (auto-login key) when the URL belongs to the Moodle site, then
     * the launch page posts the signed LTI request to Nudgis.
     *
     * @param mixed $args
     * @throws \moodle_exception
     * @return array HTML, javascript and other data.
     */
    public static function mobile_course_view($args) {
        global $CFG, $DB, $OUTPUT;
        require_once($CFG->libdir . '/completionlib.php');

        $args = (object) $args;
        $cm = get_coursemodule_from_id('ubicast', $args->cmid, 0, false, MUST_EXIST);
        $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);

        if (!$ubicastresource = $DB->get_record('ubicast', ['id' => $cm->instance])) {
            throw new \moodle_exception('course module is incorrect');
        }

        require_login($course, false, $cm, true, true);
        $context = context_module::instance($cm->id);
        require_capability('mod/ubicast:view', $context);

        // Same as view.php: log the view and update the completion state.
        $event = \mod_ubicast\event\course_module_viewed::create([
            'objectid' => $cm->instance,
            'context' => $context,
        ]);
        $event->add_record_snapshot('course', $course);
        $event->add_record_snapshot('ubicast', $ubicastresource);
        $event->trigger();

        $completion = new \completion_info($course);
        $completion->set_module_viewed($cm);

        $config = get_config('ubicast');
        if (!empty($config->ubicast_ltikey) && !empty($config->ubicast_ltisecret)) {
            $launchurl = (new moodle_url('/mod/ubicast/launch.php', [
                'id' => $cm->id,
                'mediaid' => $ubicastresource->mediaid,
            ]))->out(false);
        } else {
            // Without LTI credentials, there is no launch: use the public media page (same as view.php).
            $launchurl = trim($config->ubicast_url) . '/permalink/' . $ubicastresource->mediaid . '/';
        }

        $data = [
            'launch_activity_mobile' => get_string('launch_activity_mobile', 'mod_ubicast'),
            'launchurl' => $launchurl,
        ];
        return [
            'templates' => [
                [
                    'id' => 'main',
                    'html' => $OUTPUT->render_from_template('mod_ubicast/mobile_view_page', $data),
                ],
            ],
        ];
    }

}
