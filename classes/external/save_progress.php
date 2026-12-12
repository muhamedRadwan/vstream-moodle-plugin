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
 * External web service to persist student video progress and evaluate Moodle Activity Completion.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_vstream\external;

use mod_vstream\progress_service;

defined('MOODLE_INTERNAL') || die();

global $CFG;
if (isset($CFG->libdir) && is_file($CFG->libdir . '/externallib.php') && !class_exists('\core_external\external_api', false)) {
    require_once($CFG->libdir . '/externallib.php');
}

/**
 * Moodle External API function `mod_vstream_save_progress`.
 */
class save_progress extends \external_api {
    /**
     * Parameter definition.
     *
     * @return \external_function_parameters
     */
    public static function execute_parameters(): \external_function_parameters {
        return new \external_function_parameters([
            'cmid' => new \external_value(PARAM_INT, 'Course module ID'),
            'currenttime' => new \external_value(PARAM_FLOAT, 'Current playback timestamp in seconds', VALUE_DEFAULT, 0.0),
            'duration' => new \external_value(PARAM_FLOAT, 'Total video duration in seconds', VALUE_DEFAULT, 0.0),
            'percent' => new \external_value(PARAM_FLOAT, 'Reported watched percentage (0-100)', VALUE_DEFAULT, 0.0),
            'ended' => new \external_value(PARAM_BOOL, 'Whether playback reached the end', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Execute progress save and completion evaluation.
     *
     * @param int $cmid Course module ID.
     * @param float $currenttime Playback timestamp in seconds.
     * @param float $duration Duration in seconds.
     * @param float $percent Watch percentage.
     * @param bool $ended Ended flag.
     * @return array<string, mixed>
     */
    public static function execute(
        int $cmid,
        float $currenttime = 0.0,
        float $duration = 0.0,
        float $percent = 0.0,
        bool $ended = false
    ): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'currenttime' => $currenttime,
            'duration' => $duration,
            'percent' => $percent,
            'ended' => $ended,
        ]);

        $cm = get_coursemodule_from_id('vstream', $params['cmid'], 0, false, MUST_EXIST);
        $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
        $vstream = $DB->get_record('vstream', ['id' => $cm->instance], '*', MUST_EXIST);

        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/vstream:view', $context);

        return progress_service::record_progress(
            $vstream,
            $course,
            $cm,
            (int) $USER->id,
            (float) $params['currenttime'],
            (float) $params['duration'],
            (float) $params['percent'],
            (bool) $params['ended']
        );
    }

    /**
     * Return value schema.
     *
     * @return \external_single_structure
     */
    public static function execute_returns(): \external_single_structure {
        return new \external_single_structure([
            'currenttime' => new \external_value(PARAM_FLOAT, 'Persisted resume timestamp'),
            'duration' => new \external_value(PARAM_FLOAT, 'Video duration in seconds'),
            'maxpercent' => new \external_value(PARAM_INT, 'Highest watched percentage (0-100)'),
            'completed' => new \external_value(PARAM_BOOL, 'Whether activity completion threshold was met'),
            'completion_triggered' => new \external_value(PARAM_BOOL, 'Whether Moodle completion state transitioned to complete'),
        ]);
    }
}
