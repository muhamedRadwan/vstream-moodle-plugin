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
 * Lesson view page rendering the signed, DRM-safe VStream player and progress bridge.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

$id = optional_param('id', 0, PARAM_INT);
$v = optional_param('v', 0, PARAM_INT);

if ($id) {
    $cm = get_coursemodule_from_id('vstream', $id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
    $vstream = $DB->get_record('vstream', ['id' => $cm->instance], '*', MUST_EXIST);
} elseif ($v) {
    $vstream = $DB->get_record('vstream', ['id' => $v], '*', MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $vstream->course], '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('vstream', $vstream->id, $course->id, false, MUST_EXIST);
} else {
    throw new moodle_exception('missingidandcmid', 'mod_vstream');
}

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/vstream:view', $context);

// Trigger Moodle course_module_viewed event & view-based completion.
$event = \mod_vstream\event\course_module_viewed::create([
    'objectid' => $vstream->id,
    'context' => $context,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('vstream', $vstream);
$event->trigger();

$completion = new completion_info($course);
$completion->set_module_viewed($cm);

$PAGE->set_url('/mod/vstream/view.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($vstream->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$vsettings = new \mod_vstream\settings();
$signer = new \mod_vstream\token_signer();
$apiclient = new \mod_vstream\api_client($vsettings);
$renderer = new \mod_vstream\embed_renderer($vsettings, $signer, $apiclient);

$isrealuser = isloggedin() && !isguestuser();
$progress = $isrealuser ? \mod_vstream\progress_service::get_user_progress((int) $vstream->id, (int) $USER->id) : null;
$resumetime = ($progress && $vsettings->is_resume_playback_enabled()) ? (float) $progress->currenttime : 0.0;
$maxpercent = $progress ? (int) $progress->maxpercent : 0;
$iscompleted = $progress ? ((int) $progress->completed === 1) : false;

$payload = $renderer->resolve_embed_payload([
    'video_uuid' => $vstream->videouuid,
    'library_uuid' => $vstream->libraryuuid,
    'user' => $USER,
    'site_name' => isset($SITE->fullname) ? (string) $SITE->fullname : '',
    'course_name' => (string) ($course->shortname ?: $course->fullname),
    'autoplay' => (bool) $vstream->autoplay,
    'muted' => (bool) $vstream->muted,
    'loop' => (bool) $vstream->loopvideo,
    'aspect_ratio' => (string) $vstream->aspectratio,
]);

$bridgeconfig = [
    'ajaxUrl' => (new moodle_url('/mod/vstream/ajax.php'))->out(false),
    'sesskey' => sesskey(),
    'cmid' => (int) $cm->id,
    'playerOrigin' => (string) ($payload['player_origin'] ?? ''),
    'isLoggedIn' => $isrealuser,
    'resumePlayback' => $vsettings->is_resume_playback_enabled(),
    'completionPercent' => (int) $vstream->completionpercent,
    'completedLabel' => get_string('progress_completed', 'mod_vstream'),
];

$PAGE->requires->js(new moodle_url('/mod/vstream/assets/js/player-bridge.js'));

echo $OUTPUT->header();

if (!empty($vstream->intro) && !method_exists($PAGE->activityheader, 'is_title_allowed')) {
    echo $OUTPUT->box(format_module_intro('vstream', $vstream, $cm->id), 'generalbox mod_introbox', 'vstreamintro');
}

echo '<script>window.vstreamMoodleBridgeConfig = '
    . json_encode($bridgeconfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    . ';</script>';

echo $renderer->render_player_html($payload, [
    'cmid' => (int) $cm->id,
    'title' => format_string($vstream->name),
    'resume_time' => $resumetime,
    'completion_percent' => (int) $vstream->completionpercent,
    'show_progress_bar' => $isrealuser && ((int) $vstream->completionpercent > 0 || $vsettings->is_resume_playback_enabled()),
    'max_percent' => $maxpercent,
    'completed' => $iscompleted,
    'progress_label' => get_string('progress_label', 'mod_vstream'),
    'completed_label' => get_string('progress_completed', 'mod_vstream'),
    'error_message' => get_string('error_invalid_videouuid', 'mod_vstream'),
]);

echo $OUTPUT->footer();
