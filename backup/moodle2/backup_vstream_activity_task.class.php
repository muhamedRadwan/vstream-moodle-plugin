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
 * Backup task definition for mod_vstream.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/vstream/backup/moodle2/backup_vstream_stepslib.php');

/**
 * Provides the steps to perform one complete backup of a VStream activity instance.
 */
class backup_vstream_activity_task extends backup_activity_task {
    /**
     * No specific settings for this activity.
     *
     * @return void
     */
    protected function define_my_settings(): void {
    }

    /**
     * Defines backup steps.
     *
     * @return void
     */
    protected function define_my_steps(): void {
        $this->add_step(new backup_vstream_activity_structure_step('vstream_structure', 'vstream.xml'));
    }

    /**
     * Encodes URLs to view.php and index.php scripts.
     *
     * @param string $content HTML content.
     * @return string Encoded content.
     */
    public static function encode_content_links($content) {
        global $CFG;
        $base = preg_quote($CFG->wwwroot, '/');

        $search = '/(' . $base . '\/mod\/vstream\/index\.php\?id\=)([0-9]+)/';
        $content = preg_replace($search, '$@VSTREAMINDEX*$2@$', $content);

        $search = '/(' . $base . '\/mod\/vstream\/view\.php\?id\=)([0-9]+)/';
        $content = preg_replace($search, '$@VSTREAMVIEWBYID*$2@$', $content);

        return $content;
    }
}
