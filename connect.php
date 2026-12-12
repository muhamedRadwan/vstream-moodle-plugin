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
 * 1-Click Quick-Connect handler & library sync management page for Moodle administrators.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

$PAGE->set_url(new moodle_url('/mod/vstream/connect.php'));
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('quickconnect_heading', 'mod_vstream'));
$PAGE->set_heading(get_string('quickconnect_heading', 'mod_vstream'));

$vsettings = new \mod_vstream\settings();
$apiclient = new \mod_vstream\api_client($vsettings);

$action = optional_param('action', '', PARAM_ALPHANUMEXT);
$connectcode = optional_param('vstream_connect_code', '', PARAM_RAW_TRIMMED);
$connectstate = optional_param('vstream_connect_state', '', PARAM_RAW_TRIMMED);
$prefillcode = optional_param('vstream_prefill_code', '', PARAM_RAW_TRIMMED);
$overrideapibase = optional_param('vstream_api_base', '', PARAM_URL);
$overrideplayerbase = optional_param('vstream_player_base', '', PARAM_URL);

$notice = '';
$noticetype = \core\output\notification::NOTIFY_INFO;

// Flow A: Launch VStream Dashboard Quick-Connect with CSRF state bound to admin session.
if ($action === 'start' && confirm_sesskey()) {
    $state = bin2hex(random_bytes(24));
    $SESSION->mod_vstream_connect_state = $state;

    $dashboardbase = $vsettings->get_player_base_url();
    $returnurl = (new moodle_url('/mod/vstream/connect.php'))->out(false);
    $sitename = isset($SITE->fullname) ? (string) $SITE->fullname : parse_url($CFG->wwwroot, PHP_URL_HOST);

    $query = http_build_query([
        'site_url' => $CFG->wwwroot,
        'site_name' => $sitename,
        'return_url' => $returnurl,
        'state' => $state,
    ], '', '&', PHP_QUERY_RFC3986);

    redirect($dashboardbase . '/dashboard/integrations/moodle-connect?' . $query);
}

// Flow A callback: Redeem `vsmd_*` automatically ONLY when CSRF state matches admin session.
if ($connectcode !== '' && $connectstate !== '') {
    $expectedstate = (string) ($SESSION->mod_vstream_connect_state ?? '');
    unset($SESSION->mod_vstream_connect_state);

    if ($expectedstate === '' || !hash_equals($expectedstate, $connectstate)) {
        $notice = get_string('connect_error_state', 'mod_vstream');
        $noticetype = \core\output\notification::NOTIFY_ERROR;
    } else {
        if ($overrideapibase !== '') {
            $vsettings->set('api_base_url', \mod_vstream\settings::normalize_http_base_url($overrideapibase, $vsettings->get_api_base_url()));
        }
        if ($overrideplayerbase !== '') {
            $vsettings->set('player_base_url', \mod_vstream\settings::normalize_http_base_url($overrideplayerbase, $vsettings->get_player_base_url()));
        }
        $res = $apiclient->exchange_connect_code($connectcode, $CFG->wwwroot);
        if ($res['ok'] && !empty($res['data']['data'])) {
            $vsettings->apply_connect_payload($res['data']['data']);
            redirect(
                new moodle_url('/mod/vstream/connect.php'),
                get_string('connect_success', 'mod_vstream'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
        $notice = get_string('connect_error_exchange', 'mod_vstream', $res['error']);
        $noticetype = \core\output\notification::NOTIFY_ERROR;
    }
}

// Flow B / Manual code redemption via explicit POST + sesskey.
if ($action === 'redeem' && data_submitted() && confirm_sesskey()) {
    $submittedcode = required_param('connect_code', PARAM_RAW_TRIMMED);
    $submittedapi = optional_param('api_base_url', '', PARAM_URL);
    $submittedplayer = optional_param('player_base_url', '', PARAM_URL);

    if ($submittedapi !== '') {
        $vsettings->set('api_base_url', \mod_vstream\settings::normalize_http_base_url($submittedapi, $vsettings->get_api_base_url()));
    }
    if ($submittedplayer !== '') {
        $vsettings->set('player_base_url', \mod_vstream\settings::normalize_http_base_url($submittedplayer, $vsettings->get_player_base_url()));
    }

    $res = $apiclient->exchange_connect_code($submittedcode, $CFG->wwwroot);
    if ($res['ok'] && !empty($res['data']['data'])) {
        $vsettings->apply_connect_payload($res['data']['data']);
        redirect(
            new moodle_url('/mod/vstream/connect.php'),
            get_string('connect_success', 'mod_vstream'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    $notice = get_string('connect_error_exchange', 'mod_vstream', $res['error']);
    $noticetype = \core\output\notification::NOTIFY_ERROR;
}

if ($action === 'sync' && data_submitted() && confirm_sesskey()) {
    $syncres = $apiclient->sync_libraries();
    if ($syncres['ok']) {
        $notice = get_string('sync_success', 'mod_vstream', count($syncres['libraries']));
        $noticetype = \core\output\notification::NOTIFY_SUCCESS;
    } else {
        $notice = get_string('sync_error', 'mod_vstream', $syncres['error']);
        $noticetype = \core\output\notification::NOTIFY_ERROR;
    }
}

if ($action === 'disconnect' && data_submitted() && confirm_sesskey()) {
    $vsettings->disconnect();
    redirect(
        new moodle_url('/mod/vstream/connect.php'),
        get_string('disconnect_success', 'mod_vstream'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();

if ($notice !== '') {
    echo $OUTPUT->notification($notice, $noticetype);
}

$isconnected = $vsettings->is_connected();
$libraries = $vsettings->get_libraries();
$starturl = new moodle_url('/mod/vstream/connect.php', ['action' => 'start', 'sesskey' => sesskey()]);
$settingsurl = new moodle_url('/admin/settings.php', ['section' => 'modsettingvstream']);

echo '<div class="vstream-connect-card">';
echo '<p><span class="vstream-connect-status ' . ($isconnected ? 'is-connected' : 'is-disconnected') . '">'
    . s($isconnected
        ? get_string('status_connected', 'mod_vstream', count($libraries))
        : get_string('status_disconnected', 'mod_vstream'))
    . '</span></p>';
echo '<p>' . s(get_string('quickconnect_intro', 'mod_vstream')) . '</p>';

echo '<div class="d-flex flex-wrap gap-2 mb-3">';
echo '<a class="btn btn-primary mr-2 mb-2" href="' . s($starturl->out(false)) . '">'
    . s(get_string($isconnected ? 'quickconnect_reconnect_btn' : 'quickconnect_btn', 'mod_vstream'))
    . '</a>';

if ($isconnected) {
    echo '<form method="post" action="' . s((new moodle_url('/mod/vstream/connect.php'))->out(false)) . '" class="d-inline mr-2 mb-2">';
    echo '<input type="hidden" name="sesskey" value="' . s(sesskey()) . '">';
    echo '<input type="hidden" name="action" value="sync">';
    echo '<button type="submit" class="btn btn-secondary">' . s(get_string('sync_libraries_btn', 'mod_vstream')) . '</button>';
    echo '</form>';

    echo '<form method="post" action="' . s((new moodle_url('/mod/vstream/connect.php'))->out(false)) . '" class="d-inline mr-2 mb-2">';
    echo '<input type="hidden" name="sesskey" value="' . s(sesskey()) . '">';
    echo '<input type="hidden" name="action" value="disconnect">';
    echo '<button type="submit" class="btn btn-outline-danger">' . s(get_string('disconnect_btn', 'mod_vstream')) . '</button>';
    echo '</form>';
}

echo '<a class="btn btn-link mb-2" href="' . s($settingsurl->out(false)) . '">'
    . s(get_string('back_to_settings', 'mod_vstream')) . '</a>';
echo '</div>';

// Manual Quick-Connect Code form (also pre-filled by Flow B Dashboard-initiated redirect).
echo '<hr>';
echo '<h5>' . s(get_string('redeem_code_heading', 'mod_vstream')) . '</h5>';
echo '<form method="post" action="' . s((new moodle_url('/mod/vstream/connect.php'))->out(false)) . '">';
echo '<input type="hidden" name="sesskey" value="' . s(sesskey()) . '">';
echo '<input type="hidden" name="action" value="redeem">';
if ($overrideapibase !== '') {
    echo '<input type="hidden" name="api_base_url" value="' . s($overrideapibase) . '">';
}
if ($overrideplayerbase !== '') {
    echo '<input type="hidden" name="player_base_url" value="' . s($overrideplayerbase) . '">';
}
echo '<div class="form-group mb-2">';
echo '<label for="vstream_connect_code_input">' . s(get_string('connect_code_label', 'mod_vstream')) . '</label>';
echo '<input id="vstream_connect_code_input" type="text" name="connect_code" class="form-control" '
    . 'placeholder="vsmd_..." value="' . s($prefillcode) . '" required>';
echo '</div>';
echo '<button type="submit" class="btn btn-success">' . s(get_string('redeem_code_btn', 'mod_vstream')) . '</button>';
echo '</form>';

if (!empty($libraries)) {
    echo '<hr>';
    echo '<h5>' . s(get_string('connected_libraries_heading', 'mod_vstream')) . '</h5>';
    echo '<table class="generaltable">';
    echo '<thead><tr><th>' . s(get_string('library_name', 'mod_vstream')) . '</th><th>UUID</th></tr></thead><tbody>';
    foreach ($libraries as $lib) {
        echo '<tr><td>' . s((string) ($lib['name'] ?? '')) . '</td><td><code>'
            . s((string) ($lib['library_uuid'] ?? '')) . '</code></td></tr>';
    }
    echo '</tbody></table>';
}

echo '</div>';

echo $OUTPUT->footer();
