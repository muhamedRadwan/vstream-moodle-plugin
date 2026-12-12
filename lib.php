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
 * Core Moodle activity hooks for mod_vstream.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use mod_vstream\embed_renderer;

/**
 * Declare supported Moodle features for mod_vstream.
 *
 * @param string $feature FEATURE_* constant.
 * @return mixed True/false/constant or null if unknown.
 */
function vstream_supports(string $feature) {
    if (defined('FEATURE_MOD_PURPOSE') && $feature === FEATURE_MOD_PURPOSE) {
        return defined('MOD_PURPOSE_CONTENT') ? MOD_PURPOSE_CONTENT : 'content';
    }

    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_COMPLETION_HAS_RULES:
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
        case FEATURE_GRADE_HAS_GRADE:
            return false;
        default:
            return null;
    }
}

/**
 * Normalize video reference fields on an activity form payload before DB write.
 *
 * @param stdClass $data Form data object.
 * @return stdClass
 */
function vstream_normalize_instance_record(stdClass $data): stdClass {
    $rawref = trim((string) ($data->videouuid ?? ''));
    $parsed = embed_renderer::parse_video_reference($rawref);
    if ($parsed !== null) {
        $data->videouuid = $parsed['video_uuid'];
        if (empty($data->libraryuuid) && $parsed['library_uuid'] !== '') {
            $data->libraryuuid = $parsed['library_uuid'];
        }
    } else {
        $data->videouuid = $rawref;
    }

    $data->libraryuuid = trim((string) ($data->libraryuuid ?? ''));
    $data->aspectratio = embed_renderer::normalize_aspect_ratio((string) ($data->aspectratio ?? 'auto'));
    $data->autoplay = !empty($data->autoplay) ? 1 : 0;
    $data->muted = !empty($data->muted) ? 1 : 0;
    $data->loopvideo = !empty($data->loopvideo) ? 1 : 0;
    $data->completionpercent = max(0, min(100, (int) ($data->completionpercent ?? 0)));

    return $data;
}

/**
 * Create a new VStream activity instance.
 *
 * @param stdClass $data Form data.
 * @param moodleform|null $mform Optional form instance.
 * @return int Inserted record ID.
 */
function vstream_add_instance(stdClass $data, $mform = null): int {
    global $DB;

    $data = vstream_normalize_instance_record($data);
    $now = time();
    $data->timecreated = $now;
    $data->timemodified = $now;

    return (int) $DB->insert_record('vstream', $data);
}

/**
 * Update an existing VStream activity instance.
 *
 * @param stdClass $data Form data.
 * @param moodleform|null $mform Optional form instance.
 * @return bool
 */
function vstream_update_instance(stdClass $data, $mform = null): bool {
    global $DB;

    $data = vstream_normalize_instance_record($data);
    $data->timemodified = time();
    $data->id = (int) $data->instance;

    return (bool) $DB->update_record('vstream', $data);
}

/**
 * Delete a VStream activity instance and all associated student progress records.
 *
 * @param int $id Activity instance ID.
 * @return bool
 */
function vstream_delete_instance(int $id): bool {
    global $DB;

    if (!$DB->record_exists('vstream', ['id' => $id])) {
        return false;
    }

    $DB->delete_records('vstream_progress', ['vstreamid' => $id]);
    $DB->delete_records('vstream', ['id' => $id]);

    return true;
}

/**
 * Attach custom completion rule metadata to coursemodule info for Moodle 4.x/5.x activity cards.
 *
 * @param stdClass $coursemodule Course module record.
 * @return cached_cm_info|null
 */
function vstream_get_coursemodule_info($coursemodule) {
    global $DB;

    $vstream = $DB->get_record(
        'vstream',
        ['id' => $coursemodule->instance],
        'id, name, intro, introformat, completionpercent'
    );
    if (!$vstream) {
        return null;
    }

    $info = new cached_cm_info();
    $info->name = $vstream->name;

    if (!empty($coursemodule->showdescription)) {
        $info->content = format_module_intro('vstream', $vstream, $coursemodule->id, false);
    }

    $auto = defined('COMPLETION_TRACKING_AUTOMATIC') ? COMPLETION_TRACKING_AUTOMATIC : 2;
    if ((int) ($coursemodule->completion ?? 0) === $auto && (int) $vstream->completionpercent > 0) {
        $info->customdata['customcompletionrules']['completionpercent'] = (int) $vstream->completionpercent;
    }

    return $info;
}

/**
 * Reset student watch progress when a Moodle course is reset.
 *
 * @param stdClass $data Reset form data.
 * @return array<int, array<string, mixed>>
 */
function vstream_reset_userdata(stdClass $data): array {
    global $DB;

    $status = [];
    if (!empty($data->reset_vstream_progress)) {
        $instances = $DB->get_records('vstream', ['course' => (int) $data->courseid], '', 'id');
        if (!empty($instances)) {
            list($insql, $params) = $DB->get_in_or_equal(array_keys($instances), SQL_PARAMS_NAMED);
            $DB->delete_records_select('vstream_progress', "vstreamid {$insql}", $params);
        }
        $status[] = [
            'component' => get_string('modulenameplural', 'mod_vstream'),
            'item' => get_string('resetprogress', 'mod_vstream'),
            'error' => false,
        ];
    }

    return $status;
}

/**
 * Add mod_vstream reset checkbox to Moodle course reset form.
 *
 * @param MoodleQuickForm $mform Course reset form.
 * @return void
 */
function vstream_reset_course_form_definition($mform): void {
    $mform->addElement('header', 'vstreamheader', get_string('modulenameplural', 'mod_vstream'));
    $mform->addElement('advcheckbox', 'reset_vstream_progress', get_string('resetprogress', 'mod_vstream'));
}

/**
 * Default values for course reset form.
 *
 * @param stdClass $course Course record.
 * @return array<string, int>
 */
function vstream_reset_course_form_defaults(stdClass $course): array {
    return ['reset_vstream_progress' => 1];
}
