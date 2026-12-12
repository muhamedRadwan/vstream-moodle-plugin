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
 * Restore task definition for mod_vstream.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/vstream/backup/moodle2/restore_vstream_stepslib.php');

/**
 * Provides the steps to perform one complete restore of a VStream activity instance.
 */
class restore_vstream_activity_task extends restore_activity_task {
    /**
     * No specific settings for this activity.
     *
     * @return void
     */
    protected function define_my_settings(): void {
    }

    /**
     * Defines restore steps.
     *
     * @return void
     */
    protected function define_my_steps(): void {
        $this->add_step(new restore_vstream_activity_structure_step('vstream_structure', 'vstream.xml'));
    }

    /**
     * Define decode contents.
     *
     * @return array<int, restore_decode_content>
     */
    public static function define_decode_contents(): array {
        return [
            new restore_decode_content('vstream', ['intro'], 'vstream'),
        ];
    }

    /**
     * Define decode rules.
     *
     * @return array<int, restore_decode_rule>
     */
    public static function define_decode_rules(): array {
        return [
            new restore_decode_rule('VSTREAMINDEX', '/mod/vstream/index.php?id=$1', 'course'),
            new restore_decode_rule('VSTREAMVIEWBYID', '/mod/vstream/view.php?id=$1', 'course_module'),
        ];
    }
}
