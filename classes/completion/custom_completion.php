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
 * Custom activity completion rules for mod_vstream (Moodle 4.0–5.x native completion API).
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace mod_vstream\completion;

use core_completion\activity_custom_completion;

defined('MOODLE_INTERNAL') || die();

/**
 * Evaluates percentage-watched activity completion for VStream video lessons.
 */
class custom_completion extends activity_custom_completion {
    /**
     * Fetch the completion state for a given custom rule.
     *
     * @param string $rule The completion rule name.
     * @return int COMPLETION_COMPLETE or COMPLETION_INCOMPLETE.
     */
    public function get_state(string $rule): int {
        global $DB;

        $this->validate_rule($rule);

        $vstream = $DB->get_record('vstream', ['id' => $this->cm->instance], 'id, completionpercent', MUST_EXIST);
        $required = max(0, min(100, (int) $vstream->completionpercent));

        if ($required <= 0) {
            return COMPLETION_COMPLETE;
        }

        $progress = $DB->get_record('vstream_progress', [
            'vstreamid' => (int) $vstream->id,
            'userid' => (int) $this->userid,
        ]);

        if (!$progress) {
            return COMPLETION_INCOMPLETE;
        }

        $iscomplete = ((int) $progress->completed === 1) || ((int) $progress->maxpercent >= $required);
        return $iscomplete ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    /**
     * Fetch the list of custom completion rules defined by mod_vstream.
     *
     * @return array<int, string>
     */
    public static function get_defined_custom_rules(): array {
        return ['completionpercent'];
    }

    /**
     * Returns localized descriptions of custom completion rules for activity cards.
     *
     * @return array<string, string>
     */
    public function get_custom_rule_descriptions(): array {
        $required = (int) ($this->cm->customdata['customcompletionrules']['completionpercent'] ?? 0);
        return [
            'completionpercent' => get_string('completiondetail:percent', 'mod_vstream', $required),
        ];
    }

    /**
     * Returns display sort order for completion conditions.
     *
     * @return array<int, string>
     */
    public function get_sort_order(): array {
        return [
            'completionview',
            'completionpercent',
        ];
    }
}
