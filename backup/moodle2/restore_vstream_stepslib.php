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
 * Restore structure step for mod_vstream.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Structure step to restore one VStream activity instance and optional user progress.
 */
class restore_vstream_activity_structure_step extends restore_activity_structure_step {
    /**
     * Define restore paths.
     *
     * @return array<int, restore_path_element>
     */
    protected function define_structure() {
        $paths = [];
        $userinfo = $this->get_setting_value('userinfo');

        $paths[] = new restore_path_element('vstream', '/activity/vstream');
        if ($userinfo) {
            $paths[] = new restore_path_element('vstream_progress', '/activity/vstream/progresses/progress');
        }

        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restore a vstream record.
     *
     * @param array<string, mixed> $data Backup data.
     * @return void
     */
    protected function process_vstream($data): void {
        global $DB;

        $data = (object) $data;
        $data->course = $this->get_courseid();
        $data->timecreated = $this->apply_date_offset($data->timecreated ?? time());
        $data->timemodified = $this->apply_date_offset($data->timemodified ?? time());

        $newitemid = $DB->insert_record('vstream', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Restore a student progress record.
     *
     * @param array<string, mixed> $data Backup data.
     * @return void
     */
    protected function process_vstream_progress($data): void {
        global $DB;

        $data = (object) $data;
        $data->vstreamid = $this->get_new_parentid('vstream');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        $data->timecreated = $this->apply_date_offset($data->timecreated ?? time());
        $data->timemodified = $this->apply_date_offset($data->timemodified ?? time());

        $DB->insert_record('vstream_progress', $data);
    }

    /**
     * Restore intro embedded files.
     *
     * @return void
     */
    protected function after_execute(): void {
        $this->add_related_files('mod_vstream', 'intro', null);
    }
}
