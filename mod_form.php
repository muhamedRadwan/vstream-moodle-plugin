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
 * Activity creation/editing form for mod_vstream (compatible with Moodle 4.0–5.x completion suffixes).
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

use mod_vstream\embed_renderer;
use mod_vstream\settings;

/**
 * Moodle activity form for VStream Video lessons.
 */
class mod_vstream_mod_form extends moodleform_mod {
    /**
     * Define form fields.
     *
     * @return void
     */
    public function definition(): void {
        global $CFG, $PAGE, $COURSE;

        $mform = $this->_form;
        $vsettings = new settings();
        $libraries = $vsettings->get_libraries();
        $defaultlib = $vsettings->get_default_library_uuid();

        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('name', 'mod_vstream'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $this->standard_intro_elements();

        $mform->addElement('header', 'videosource', get_string('videosource_heading', 'mod_vstream'));
        $mform->setExpanded('videosource', true);

        // Library selector (if connected) or text field for manual UUID.
        if (!empty($libraries)) {
            $liboptions = ['' => get_string('library_select_auto', 'mod_vstream')];
            foreach ($libraries as $uuid => $lib) {
                $liboptions[$uuid] = (string) ($lib['name'] ?? $uuid);
            }
            $mform->addElement('select', 'libraryuuid', get_string('libraryuuid', 'mod_vstream'), $liboptions);
            if ($defaultlib !== '' && isset($liboptions[$defaultlib])) {
                $mform->setDefault('libraryuuid', $defaultlib);
            }
        } else {
            $mform->addElement('text', 'libraryuuid', get_string('libraryuuid', 'mod_vstream'), ['size' => '48']);
            $mform->setType('libraryuuid', PARAM_ALPHANUMEXT);
            if ($defaultlib !== '') {
                $mform->setDefault('libraryuuid', $defaultlib);
            }
        }
        $mform->addHelpButton('libraryuuid', 'libraryuuid', 'mod_vstream');

        // Interactive library video picker panel (populated via ajax.php when connected).
        if ($vsettings->is_connected()) {
            $ajaxurl = (new moodle_url('/mod/vstream/ajax.php'))->out(false);
            $courseid = isset($COURSE->id) ? (int) $COURSE->id : 0;
            $pickerhtml = '<div class="vstream-picker-panel" id="vstream-mod-form-picker"'
                . ' data-ajax-url="' . s($ajaxurl) . '"'
                . ' data-sesskey="' . s(sesskey()) . '"'
                . ' data-courseid="' . $courseid . '"'
                . ' data-label-select="' . s(get_string('picker_select_btn', 'mod_vstream')) . '"'
                . ' data-label-empty="' . s(get_string('picker_empty', 'mod_vstream')) . '"'
                . ' data-label-loading="' . s(get_string('picker_loading', 'mod_vstream')) . '"'
                . ' data-label-error="' . s(get_string('picker_error', 'mod_vstream')) . '">'
                . '<div class="vstream-picker-row">'
                . '<input type="search" id="vstream-picker-search" class="form-control" '
                . 'placeholder="' . s(get_string('picker_search_placeholder', 'mod_vstream')) . '">'
                . '<button type="button" id="vstream-picker-load-btn" class="btn btn-secondary">'
                . s(get_string('picker_browse_btn', 'mod_vstream')) . '</button>'
                . '</div>'
                . '<div id="vstream-picker-results" class="vstream-picker-list" style="display:none;"></div>'
                . '</div>';
            $mform->addElement('static', 'vstreampicker', get_string('picker_label', 'mod_vstream'), $pickerhtml);
            $PAGE->requires->js(new moodle_url('/mod/vstream/assets/js/mod-form-picker.js'));
        }

        // Video UUID or pasted VStream Player URL input.
        $mform->addElement('text', 'videouuid', get_string('videouuid', 'mod_vstream'), [
            'size' => '64',
            'placeholder' => 'https://app.v-stream.net/player/xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx',
        ]);
        $mform->setType('videouuid', PARAM_RAW_TRIMMED);
        $mform->addRule('videouuid', null, 'required', null, 'client');
        $mform->addHelpButton('videouuid', 'videouuid', 'mod_vstream');

        // Playback display options.
        $mform->addElement('header', 'playbackoptions', get_string('playbackoptions_heading', 'mod_vstream'));

        $mform->addElement('select', 'aspectratio', get_string('aspectratio', 'mod_vstream'), [
            'auto' => get_string('aspectratio_auto', 'mod_vstream'),
            '16:9' => '16:9',
            '4:3' => '4:3',
            '9:16' => '9:16',
            '21:9' => '21:9',
        ]);
        $mform->setDefault('aspectratio', 'auto');

        $mform->addElement('advcheckbox', 'autoplay', get_string('autoplay', 'mod_vstream'));
        $mform->addElement('advcheckbox', 'muted', get_string('muted', 'mod_vstream'));
        $mform->addElement('advcheckbox', 'loopvideo', get_string('loopvideo', 'mod_vstream'));

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Validate pasted VStream Player URL or Video UUID.
     *
     * @param array<string, mixed> $data Submitted values.
     * @param array<string, mixed> $files Uploaded files.
     * @return array<string, string>
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        $raw = trim((string) ($data['videouuid'] ?? ''));
        if ($raw === '' || embed_renderer::parse_video_reference($raw) === null) {
            $errors['videouuid'] = get_string('error_invalid_videouuid', 'mod_vstream');
        }

        $suffix = method_exists($this, 'get_suffix') ? $this->get_suffix() : '';
        $pctkey = 'completionpercent' . $suffix;
        if (isset($data[$pctkey]) && $data[$pctkey] !== '') {
            $pct = (int) $data[$pctkey];
            if ($pct < 0 || $pct > 100) {
                $errors[$pctkey] = get_string('error_invalid_completionpercent', 'mod_vstream');
            }
        }

        return $errors;
    }

    /**
     * Add custom Moodle Activity Completion rule (watch percentage) with Moodle 4.3+ suffix support.
     *
     * @return array<int, string>
     */
    public function add_completion_rules(): array {
        $mform = $this->_form;
        $suffix = method_exists($this, 'get_suffix') ? $this->get_suffix() : '';
        $enabledkey = 'completionpercentenabled' . $suffix;
        $pctkey = 'completionpercent' . $suffix;
        $groupkey = 'completionpercentgroup' . $suffix;

        $vsettings = new settings();
        $defaultpct = $vsettings->get_default_completion_percent();

        $group = [
            $mform->createElement('checkbox', $enabledkey, '', get_string('completionpercent_label', 'mod_vstream')),
            $mform->createElement('text', $pctkey, '', ['size' => 3]),
            $mform->createElement('static', 'completionpercentsuffix' . $suffix, '', '%'),
        ];
        $mform->setType($pctkey, PARAM_INT);
        $mform->setDefault($pctkey, $defaultpct);
        $mform->addGroup($group, $groupkey, get_string('completionpercent', 'mod_vstream'), [' '], false);
        $mform->disabledIf($pctkey, $enabledkey, 'notchecked');

        return [$groupkey];
    }

    /**
     * Determine whether custom completion rule is enabled on submission.
     *
     * @param array<string, mixed> $data Form data.
     * @return bool
     */
    public function completion_rule_enabled($data): bool {
        $suffix = method_exists($this, 'get_suffix') ? $this->get_suffix() : '';
        return !empty($data['completionpercentenabled' . $suffix]) && (int) ($data['completionpercent' . $suffix] ?? 0) > 0;
    }

    /**
     * Pre-populate checkbox state when editing an existing VStream activity.
     *
     * @param array<string, mixed> $defaultvalues Default values array passed by reference.
     * @return void
     */
    public function data_preprocessing(&$defaultvalues): void {
        parent::data_preprocessing($defaultvalues);
        $suffix = method_exists($this, 'get_suffix') ? $this->get_suffix() : '';
        $existingpct = (int) ($defaultvalues['completionpercent'] ?? 0);
        $defaultvalues['completionpercentenabled' . $suffix] = $existingpct > 0 ? 1 : 0;
        if ($existingpct > 0) {
            $defaultvalues['completionpercent' . $suffix] = $existingpct;
        }
    }

    /**
     * Normalize custom completion values on save so disabled rules persist as 0.
     *
     * @param stdClass $data Form data object.
     * @return void
     */
    public function data_postprocessing($data): void {
        parent::data_postprocessing($data);
        $suffix = method_exists($this, 'get_suffix') ? $this->get_suffix() : '';
        $enabledkey = 'completionpercentenabled' . $suffix;
        $pctkey = 'completionpercent' . $suffix;

        if (!empty($data->completionunlocked)) {
            $completion = $data->{'completion' . $suffix} ?? ($data->completion ?? 0);
            $auto = defined('COMPLETION_TRACKING_AUTOMATIC') ? COMPLETION_TRACKING_AUTOMATIC : 2;
            if ((int) $completion !== $auto || empty($data->{$enabledkey})) {
                $data->completionpercent = 0;
            } else {
                $data->completionpercent = max(1, min(100, (int) ($data->{$pctkey} ?? 90)));
            }
        }
    }
}
