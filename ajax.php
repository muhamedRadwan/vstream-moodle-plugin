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
 * Authenticated Moodle AJAX handler for student progress persistence and teacher video picker.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../config.php');

header('Content-Type: application/json; charset=utf-8');

try {
    require_sesskey();

    $action = required_param('action', PARAM_ALPHANUMEXT);

    if ($action === 'save_progress') {
        $cmid = required_param('cmid', PARAM_INT);
        $currenttime = optional_param('currenttime', 0.0, PARAM_FLOAT);
        $duration = optional_param('duration', 0.0, PARAM_FLOAT);
        $percent = optional_param('percent', 0.0, PARAM_FLOAT);
        $ended = (bool) optional_param('ended', 0, PARAM_INT);

        $cm = get_coursemodule_from_id('vstream', $cmid, 0, false, MUST_EXIST);
        $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
        $vstream = $DB->get_record('vstream', ['id' => $cm->instance], '*', MUST_EXIST);

        require_login($course, true, $cm);
        $context = context_module::instance($cm->id);
        require_capability('mod/vstream:view', $context);

        if (isguestuser()) {
            echo json_encode(['ok' => true, 'guest' => true]);
            exit;
        }

        $result = \mod_vstream\progress_service::record_progress(
            $vstream,
            $course,
            $cm,
            (int) $USER->id,
            (float) $currenttime,
            (float) $duration,
            (float) $percent,
            $ended
        );

        echo json_encode(['ok' => true, 'data' => $result]);
        exit;
    }

    if ($action === 'list_videos') {
        $courseid = required_param('courseid', PARAM_INT);
        $libraryuuid = optional_param('libraryuuid', '', PARAM_ALPHANUMEXT);
        $search = optional_param('search', '', PARAM_TEXT);
        $page = optional_param('page', 1, PARAM_INT);

        $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
        require_login($course);
        $context = context_course::instance($course->id);
        require_capability('mod/vstream:addinstance', $context);

        $vsettings = new \mod_vstream\settings();
        $apiclient = new \mod_vstream\api_client($vsettings);
        $targetlib = $libraryuuid !== '' ? $libraryuuid : $vsettings->get_default_library_uuid();

        if ($targetlib === '') {
            $libs = $vsettings->get_libraries();
            $first = array_key_first($libs);
            $targetlib = is_string($first) ? $first : '';
        }

        if ($targetlib === '') {
            echo json_encode(['ok' => false, 'error' => get_string('error_no_library', 'mod_vstream')]);
            exit;
        }

        $res = $apiclient->list_videos($targetlib, $search, $page, 25);
        if (!$res['ok']) {
            http_response_code(max(400, (int) $res['status']));
            echo json_encode(['ok' => false, 'error' => $res['error']]);
            exit;
        }

        $items = [];
        foreach ($apiclient->extract_collection($res['data']) as $video) {
            $items[] = [
                'uuid' => (string) ($video['uuid'] ?? ''),
                'title' => (string) ($video['title'] ?? ''),
                'status' => (string) ($video['status'] ?? ''),
                'duration_label' => (string) ($video['duration_label'] ?? ''),
                'library_uuid' => $targetlib,
            ];
        }

        echo json_encode(['ok' => true, 'library_uuid' => $targetlib, 'videos' => $items]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Unsupported action.']);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
