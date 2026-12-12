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
 * Upgrade steps for mod_vstream.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Execute mod_vstream database upgrade steps between plugin versions.
 *
 * @param int $oldversion The version we are upgrading from.
 * @return bool True on successful upgrade.
 */
function xmldb_vstream_upgrade($oldversion = 0): bool {
    global $DB;

    if (isset($DB) && method_exists($DB, 'get_manager')) {
        $dbman = $DB->get_manager();
        unset($dbman);
    }

    // Initial 1.0.0 schema is installed via db/install.xml.
    // Future schema upgrades will be added here guarded by `if ($oldversion < YYYYMMDDXX)`.
    unset($oldversion);

    return true;
}
