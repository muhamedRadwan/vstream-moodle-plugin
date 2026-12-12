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
 * Backup structure step for mod_vstream.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Defines the complete vstream structure for Moodle 2 backup.
 */
class backup_vstream_activity_structure_step extends backup_activity_structure_step {
    /**
     * Define structure elements.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $vstream = new backup_nested_element('vstream', ['id'], [
            'name',
            'intro',
            'introformat',
            'libraryuuid',
            'videouuid',
            'aspectratio',
            'autoplay',
            'muted',
            'loopvideo',
            'completionpercent',
            'timecreated',
            'timemodified',
        ]);

        $progresses = new backup_nested_element('progresses');
        $progress = new backup_nested_element('progress', ['id'], [
            'userid',
            'currenttime',
            'duration',
            'maxpercent',
            'completed',
            'timecreated',
            'timemodified',
        ]);

        $vstream->add_child($progresses);
        $progresses->add_child($progress);

        $vstream->set_source_table('vstream', ['id' => backup::VAR_ACTIVITYID]);
        if ($userinfo) {
            $progress->set_source_table('vstream_progress', ['vstreamid' => backup::VAR_PARENTID]);
            $progress->annotate_ids('user', 'userid');
        }

        $vstream->annotate_files('mod_vstream', 'intro', null);

        return $this->prepare_activity_structure($vstream);
    }
}
