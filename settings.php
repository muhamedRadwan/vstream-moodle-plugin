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
 * Admin settings page for mod_vstream.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $vstreamsettings = new \mod_vstream\settings();
    $connecturl = new \moodle_url('/mod/vstream/connect.php');
    $isconnected = $vstreamsettings->is_connected();
    $libcount = count($vstreamsettings->get_libraries());

    $statusbadge = $isconnected
        ? '<span class="vstream-connect-status is-connected">'
            . s(get_string('status_connected', 'mod_vstream', $libcount))
            . '</span>'
        : '<span class="vstream-connect-status is-disconnected">'
            . s(get_string('status_disconnected', 'mod_vstream'))
            . '</span>';

    $quickconnecthtml = '<div class="vstream-connect-card">'
        . '<p>' . $statusbadge . '</p>'
        . '<p>' . s(get_string('quickconnect_intro', 'mod_vstream')) . '</p>'
        . '<p><a class="btn btn-primary" href="' . s($connecturl->out(false)) . '">'
        . s(get_string($isconnected ? 'quickconnect_manage_btn' : 'quickconnect_btn', 'mod_vstream'))
        . '</a></p>'
        . '</div>';

    $settings->add(new \admin_setting_heading(
        'mod_vstream/quickconnect_heading',
        get_string('quickconnect_heading', 'mod_vstream'),
        $quickconnecthtml
    ));

    $settings->add(new \admin_setting_configtext(
        'mod_vstream/api_base_url',
        get_string('setting_api_base_url', 'mod_vstream'),
        get_string('setting_api_base_url_desc', 'mod_vstream'),
        \mod_vstream\settings::DEFAULT_API_BASE_URL,
        PARAM_URL
    ));

    $settings->add(new \admin_setting_configtext(
        'mod_vstream/player_base_url',
        get_string('setting_player_base_url', 'mod_vstream'),
        get_string('setting_player_base_url_desc', 'mod_vstream'),
        \mod_vstream\settings::DEFAULT_PLAYER_BASE_URL,
        PARAM_URL
    ));

    $settings->add(new \admin_setting_configpasswordunmask(
        'mod_vstream/manual_api_key',
        get_string('setting_manual_api_key', 'mod_vstream'),
        get_string('setting_manual_api_key_desc', 'mod_vstream'),
        ''
    ));

    $settings->add(new \admin_setting_configtext(
        'mod_vstream/default_library_uuid',
        get_string('setting_default_library_uuid', 'mod_vstream'),
        get_string('setting_default_library_uuid_desc', 'mod_vstream'),
        '',
        PARAM_ALPHANUMEXT
    ));

    $settings->add(new \admin_setting_configselect(
        'mod_vstream/signing_mode',
        get_string('setting_signing_mode', 'mod_vstream'),
        get_string('setting_signing_mode_desc', 'mod_vstream'),
        'local',
        [
            'local' => get_string('setting_signing_mode_local', 'mod_vstream'),
            'api' => get_string('setting_signing_mode_api', 'mod_vstream'),
        ]
    ));

    $settings->add(new \admin_setting_configtext(
        'mod_vstream/token_ttl_seconds',
        get_string('setting_token_ttl', 'mod_vstream'),
        get_string('setting_token_ttl_desc', 'mod_vstream'),
        '7200',
        PARAM_INT
    ));

    $settings->add(new \admin_setting_configcheckbox(
        'mod_vstream/lock_to_site_domain',
        get_string('setting_lock_domain', 'mod_vstream'),
        get_string('setting_lock_domain_desc', 'mod_vstream'),
        1
    ));

    $settings->add(new \admin_setting_configcheckbox(
        'mod_vstream/watermark_enabled',
        get_string('setting_watermark_enabled', 'mod_vstream'),
        get_string('setting_watermark_enabled_desc', 'mod_vstream'),
        1
    ));

    $settings->add(new \admin_setting_configtext(
        'mod_vstream/watermark_template',
        get_string('setting_watermark_template', 'mod_vstream'),
        get_string('setting_watermark_template_desc', 'mod_vstream'),
        '{name} • {email} • #{id}',
        PARAM_TEXT
    ));

    $settings->add(new \admin_setting_configtext(
        'mod_vstream/watermark_guest_label',
        get_string('setting_watermark_guest_label', 'mod_vstream'),
        get_string('setting_watermark_guest_label_desc', 'mod_vstream'),
        'Guest',
        PARAM_TEXT
    ));

    $settings->add(new \admin_setting_configcheckbox(
        'mod_vstream/resume_playback',
        get_string('setting_resume_playback', 'mod_vstream'),
        get_string('setting_resume_playback_desc', 'mod_vstream'),
        1
    ));

    $settings->add(new \admin_setting_configtext(
        'mod_vstream/default_completion_percent',
        get_string('setting_default_completion_percent', 'mod_vstream'),
        get_string('setting_default_completion_percent_desc', 'mod_vstream'),
        '90',
        PARAM_INT
    ));
}
