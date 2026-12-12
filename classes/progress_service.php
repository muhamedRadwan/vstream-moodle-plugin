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
 * Per-student playback progress persistence and Moodle Activity Completion evaluator.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_vstream;

defined('MOODLE_INTERNAL') || die();

/**
 * Saves watch progress monotonically and notifies Moodle completion_info when threshold is met.
 */
class progress_service {
    /**
     * Load existing progress record for a user & activity instance.
     *
     * @param int $vstreamid Activity instance ID.
     * @param int $userid Moodle user ID.
     * @return \stdClass|null
     */
    public static function get_user_progress(int $vstreamid, int $userid): ?\stdClass {
        global $DB;
        if ($vstreamid <= 0 || $userid <= 0) {
            return null;
        }
        $record = $DB->get_record('vstream_progress', [
            'vstreamid' => $vstreamid,
            'userid' => $userid,
        ]);
        return $record ?: null;
    }

    /**
     * Upsert watch progress for a student and evaluate completion threshold.
     *
     * @param \stdClass $vstream Activity instance record from `vstream` table.
     * @param \stdClass $course Moodle course record.
     * @param \stdClass $cm Course module record.
     * @param int $userid Moodle user ID.
     * @param float $currenttime Current playback position in seconds.
     * @param float $duration Total video duration in seconds.
     * @param float $percent Reported watch percentage (0..100).
     * @param bool $ended Whether the player emitted the `ended` event.
     * @return array{currenttime: float, duration: float, maxpercent: int, completed: bool, completion_triggered: bool}
     */
    public static function record_progress(
        \stdClass $vstream,
        \stdClass $course,
        \stdClass $cm,
        int $userid,
        float $currenttime,
        float $duration,
        float $percent,
        bool $ended = false
    ): array {
        global $DB;

        $safeduration = is_finite($duration) && $duration > 0 ? round($duration, 3) : 0.0;
        $safetime = is_finite($currenttime) && $currenttime > 0 ? round($currenttime, 3) : 0.0;
        if ($safeduration > 0 && $safetime > $safeduration) {
            $safetime = $safeduration;
        }

        $computedpct = 0;
        if ($ended) {
            $computedpct = 100;
        } elseif ($safeduration > 0) {
            $computedpct = (int) round(($safetime / $safeduration) * 100);
        } elseif (is_finite($percent) && $percent > 0) {
            $computedpct = (int) round($percent);
        }
        $computedpct = max(0, min(100, $computedpct));

        $now = time();
        $threshold = max(0, min(100, (int) ($vstream->completionpercent ?? 0)));
        $existing = self::get_user_progress((int) $vstream->id, $userid);

        $prevmax = $existing ? max(0, min(100, (int) $existing->maxpercent)) : 0;
        $prevcompleted = $existing ? ((int) $existing->completed === 1) : false;

        $newmax = max($prevmax, $computedpct);
        $meetsrule = ($threshold > 0) && ($ended || $newmax >= $threshold);
        $nowcompleted = $prevcompleted || $meetsrule;

        // Reset saved resume position back to 0 when the video finishes cleanly so replay starts from beginning.
        $persistedtime = ($ended && $safeduration > 0) ? 0.0 : $safetime;

        if ($existing) {
            $existing->currenttime = $persistedtime;
            $existing->duration = $safeduration > 0 ? $safeduration : (float) $existing->duration;
            $existing->maxpercent = $newmax;
            $existing->completed = $nowcompleted ? 1 : 0;
            $existing->timemodified = $now;
            $DB->update_record('vstream_progress', $existing);
        } else {
            $record = new \stdClass();
            $record->vstreamid = (int) $vstream->id;
            $record->userid = $userid;
            $record->currenttime = $persistedtime;
            $record->duration = $safeduration;
            $record->maxpercent = $newmax;
            $record->completed = $nowcompleted ? 1 : 0;
            $record->timecreated = $now;
            $record->timemodified = $now;
            $DB->insert_record('vstream_progress', $record);
        }

        $completiontriggered = false;
        if ($meetsrule && !$prevcompleted) {
            $completiontriggered = self::notify_moodle_completion($course, $cm, $userid);
        }

        return [
            'currenttime' => $persistedtime,
            'duration' => $safeduration,
            'maxpercent' => $newmax,
            'completed' => $nowcompleted,
            'completion_triggered' => $completiontriggered,
        ];
    }

    /**
     * Notify Moodle's completion_info subsystem when custom completion criteria are satisfied.
     *
     * @param \stdClass $course Course record.
     * @param \stdClass $cm Course module record.
     * @param int $userid User ID.
     * @return bool True when Moodle completion update was invoked.
     */
    private static function notify_moodle_completion(\stdClass $course, \stdClass $cm, int $userid): bool {
        global $CFG;
        if (isset($CFG->libdir) && is_file($CFG->libdir . '/completionlib.php')) {
            require_once($CFG->libdir . '/completionlib.php');
        }
        if (!class_exists('\completion_info')) {
            return false;
        }

        $completion = new \completion_info($course);
        if (!$completion->is_enabled($cm)) {
            return false;
        }

        $state = defined('COMPLETION_COMPLETE') ? COMPLETION_COMPLETE : 1;
        $completion->update_state($cm, $state, $userid);
        return true;
    }
}
