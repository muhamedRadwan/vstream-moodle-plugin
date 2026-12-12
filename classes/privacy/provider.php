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
 * Privacy Subsystem implementation for mod_vstream (GDPR compliance).
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_vstream\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

/**
 * GDPR Privacy API provider for mod_vstream.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {

    /**
     * Describe personal data stored locally and transmitted to VStream.
     *
     * @param collection $collection Metadata collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'vstream_progress',
            [
                'vstreamid' => 'privacy:metadata:vstream_progress:vstreamid',
                'userid' => 'privacy:metadata:vstream_progress:userid',
                'currenttime' => 'privacy:metadata:vstream_progress:currenttime',
                'duration' => 'privacy:metadata:vstream_progress:duration',
                'maxpercent' => 'privacy:metadata:vstream_progress:maxpercent',
                'completed' => 'privacy:metadata:vstream_progress:completed',
                'timemodified' => 'privacy:metadata:vstream_progress:timemodified',
            ],
            'privacy:metadata:vstream_progress'
        );

        $collection->add_external_location_link(
            'vstream_player',
            [
                'userid' => 'privacy:metadata:vstream_player:userid',
                'watermark' => 'privacy:metadata:vstream_player:watermark',
            ],
            'privacy:metadata:vstream_player'
        );

        return $collection;
    }

    /**
     * Get the list of contexts containing user information for the specified user.
     *
     * @param int $userid User ID.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {vstream} v ON v.id = cm.instance
                  JOIN {vstream_progress} vp ON vp.vstreamid = v.id
                 WHERE vp.userid = :userid";
        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_MODULE,
            'modname' => 'vstream',
            'userid' => $userid,
        ]);
        return $contextlist;
    }

    /**
     * Get users who have data within a specific module context.
     *
     * @param userlist $userlist User list container.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $sql = "SELECT vp.userid
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {vstream} v ON v.id = cm.instance
                  JOIN {vstream_progress} vp ON vp.vstreamid = v.id
                 WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', $sql, [
            'modname' => 'vstream',
            'cmid' => $context->instanceid,
        ]);
    }

    /**
     * Export all user data for the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $cm = get_coursemodule_from_id('vstream', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $progress = $DB->get_record('vstream_progress', [
                'vstreamid' => (int) $cm->instance,
                'userid' => $userid,
            ]);
            if (!$progress) {
                continue;
            }
            writer::with_context($context)->export_data(
                [get_string('privacy:progress', 'mod_vstream')],
                (object) [
                    'currenttime' => (float) $progress->currenttime,
                    'duration' => (float) $progress->duration,
                    'maxpercent' => (int) $progress->maxpercent,
                    'completed' => (bool) $progress->completed,
                    'timemodified' => \core_privacy\local\request\transform::datetime($progress->timemodified),
                ]
            );
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param \context $context Context to delete data in.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if (!$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('vstream', $context->instanceid);
        if (!$cm) {
            return;
        }
        $DB->delete_records('vstream_progress', ['vstreamid' => (int) $cm->instance]);
    }

    /**
     * Delete all user data for a single user across approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $cm = get_coursemodule_from_id('vstream', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $DB->delete_records('vstream_progress', [
                'vstreamid' => (int) $cm->instance,
                'userid' => $userid,
            ]);
        }
    }

    /**
     * Delete multiple users within a single module context.
     *
     * @param approved_userlist $userlist Approved users list.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('vstream', $context->instanceid);
        if (!$cm) {
            return;
        }
        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }
        list($insql, $inparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $inparams['vstreamid'] = (int) $cm->instance;
        $DB->delete_records_select('vstream_progress', "vstreamid = :vstreamid AND userid {$insql}", $inparams);
    }
}
