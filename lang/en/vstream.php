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
 * English language strings for mod_vstream.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'VStream Video';
$string['modulename'] = 'VStream Video';
$string['modulenameplural'] = 'VStream Videos';
$string['modulename_help'] = 'Embed DRM-protected VStream videos with automatic Moodle student watermarks, resume playback, and watch-percentage Activity Completion.';
$string['pluginadministration'] = 'VStream Video administration';

$string['vstream:addinstance'] = 'Add a new VStream Video activity';
$string['vstream:view'] = 'View VStream Video activity';
$string['vstream:manage'] = 'Manage VStream Video integration settings';

$string['name'] = 'Lesson title';
$string['videosource_heading'] = 'VStream video source';
$string['libraryuuid'] = 'VStream library';
$string['libraryuuid_help'] = 'Choose the VStream library containing this video, or leave on automatic to detect it from the pasted VStream player URL or default library.';
$string['library_select_auto'] = 'Automatic (use default library or URL)';
$string['videouuid'] = 'VStream player URL or Video UUID';
$string['videouuid_help'] = 'Paste a VStream player URL (e.g. https://app.v-stream.net/player/{uuid}) or enter the video UUID directly, or pick a video from your connected library above.';
$string['picker_label'] = 'Browse VStream library';
$string['picker_search_placeholder'] = 'Search videos by title...';
$string['picker_browse_btn'] = 'Load videos';
$string['picker_select_btn'] = 'Select';
$string['picker_loading'] = 'Loading VStream videos...';
$string['picker_empty'] = 'No videos matched your search in this library.';
$string['picker_error'] = 'Could not load videos from VStream. Check your connection settings.';

$string['playbackoptions_heading'] = 'Playback & display options';
$string['aspectratio'] = 'Aspect ratio';
$string['aspectratio_auto'] = 'Auto-detect (landscape & vertical)';
$string['autoplay'] = 'Autoplay video when opened';
$string['muted'] = 'Start muted';
$string['loopvideo'] = 'Loop playback';

$string['completionpercent'] = 'Require watch percentage';
$string['completionpercent_label'] = 'Student must watch at least';
$string['completiondetail:percent'] = 'Watch at least {$a}% of the video';
$string['progress_label'] = 'Watch progress';
$string['progress_completed'] = 'Completed';
$string['resetprogress'] = 'Delete all student VStream watch progress';
$string['nonewmodules'] = 'There are no VStream videos in this course yet.';

$string['quickconnect_heading'] = 'VStream Quick-Connect';
$string['quickconnect_intro'] = 'Connect this Moodle site to your VStream account in one click to sync libraries, enable local signed URLs, and allowlist your Moodle domain automatically.';
$string['quickconnect_btn'] = 'Connect to VStream';
$string['quickconnect_manage_btn'] = 'Manage VStream connection';
$string['quickconnect_reconnect_btn'] = 'Reconnect / update libraries';
$string['status_connected'] = 'Connected ({$a} libraries synced)';
$string['status_disconnected'] = 'Not connected yet';
$string['sync_libraries_btn'] = 'Sync libraries now';
$string['disconnect_btn'] = 'Disconnect';
$string['back_to_settings'] = 'Back to VStream settings';
$string['redeem_code_heading'] = 'Or redeem a Quick-Connect code';
$string['connect_code_label'] = 'Quick-Connect code (vsmd_*)';
$string['redeem_code_btn'] = 'Connect with code';
$string['connected_libraries_heading'] = 'Connected VStream libraries';
$string['library_name'] = 'Library name';

$string['connect_success'] = 'Your Moodle site is now connected to VStream with encrypted signing credentials.';
$string['connect_error_state'] = 'Security verification failed (invalid or expired session state). Please click Connect to VStream again.';
$string['connect_error_exchange'] = 'Could not complete VStream Quick-Connect: {$a}';
$string['sync_success'] = 'Synchronized {$a} VStream libraries successfully.';
$string['sync_error'] = 'Failed to synchronize VStream libraries: {$a}';
$string['disconnect_success'] = 'Disconnected this Moodle site from VStream and cleared stored credentials.';

$string['setting_api_base_url'] = 'VStream API Base URL';
$string['setting_api_base_url_desc'] = 'Base URL for VStream API requests (default: https://app.v-stream.net).';
$string['setting_player_base_url'] = 'VStream Player Base URL';
$string['setting_player_base_url_desc'] = 'Base URL for the VStream player iframe (default: https://app.v-stream.net).';
$string['setting_manual_api_key'] = 'Manual API Key (optional)';
$string['setting_manual_api_key_desc'] = 'Optional fallback if you prefer manual setup instead of Quick-Connect. Stored encrypted with AES-256-GCM.';
$string['setting_default_library_uuid'] = 'Default Library UUID';
$string['setting_default_library_uuid_desc'] = 'Default VStream video library UUID used when a lesson does not specify one.';
$string['setting_signing_mode'] = 'Playback token signing mode';
$string['setting_signing_mode_desc'] = 'Local signing generates HMAC-SHA256 tokens directly in Moodle with zero API latency.';
$string['setting_signing_mode_local'] = 'Local PHP signing (recommended, zero latency)';
$string['setting_signing_mode_api'] = 'VStream API token endpoint';
$string['setting_token_ttl'] = 'Playback token lifetime (seconds)';
$string['setting_token_ttl_desc'] = 'Validity duration for each signed playback URL (60 to 86400 seconds).';
$string['setting_lock_domain'] = 'Lock playback tokens to Moodle domain';
$string['setting_lock_domain_desc'] = 'Bind signed playback tokens to this Moodle hostname so shared links fail on other sites.';
$string['setting_watermark_enabled'] = 'Enable dynamic student watermark';
$string['setting_watermark_enabled_desc'] = 'Automatically stamp the logged-in Moodle student details inside each signed playback token.';
$string['setting_watermark_template'] = 'Student watermark template';
$string['setting_watermark_template_desc'] = 'Available placeholders: {name}, {first_name}, {last_name}, {email}, {username}, {id}, {idnumber}, {ip}, {site}, {course}.';
$string['setting_watermark_guest_label'] = 'Guest watermark label';
$string['setting_watermark_guest_label_desc'] = 'Fallback watermark text for guest viewers.';
$string['setting_resume_playback'] = 'Resume playback from last position';
$string['setting_resume_playback_desc'] = 'Save student timestamps and automatically resume where they left off.';
$string['setting_default_completion_percent'] = 'Default completion percentage';
$string['setting_default_completion_percent_desc'] = 'Default watch percentage pre-filled when teachers enable completion tracking (0–100).';

$string['missingidandcmid'] = 'Missing course module ID or VStream activity ID.';
$string['error_invalid_videouuid'] = 'Please enter a valid VStream Video UUID or VStream Player URL (e.g. https://app.v-stream.net/player/{uuid}).';
$string['error_invalid_completionpercent'] = 'Watch completion percentage must be between 0 and 100.';
$string['error_no_library'] = 'No VStream video library is configured yet. Connect VStream in Site administration first.';

$string['privacy:progress'] = 'VStream watch progress';
$string['privacy:metadata:vstream_progress'] = 'Stores per-student video watch timestamps, highest watched percentage, and completion status.';
$string['privacy:metadata:vstream_progress:vstreamid'] = 'The VStream activity instance ID.';
$string['privacy:metadata:vstream_progress:userid'] = 'The ID of the student watching the video.';
$string['privacy:metadata:vstream_progress:currenttime'] = 'Last saved playback position in seconds.';
$string['privacy:metadata:vstream_progress:duration'] = 'Total video duration in seconds.';
$string['privacy:metadata:vstream_progress:maxpercent'] = 'Highest watched percentage recorded for the student.';
$string['privacy:metadata:vstream_progress:completed'] = 'Whether the student met the required watch completion rule.';
$string['privacy:metadata:vstream_progress:timemodified'] = 'The time when playback progress was last updated.';
$string['privacy:metadata:vstream_player'] = 'Signed playback URLs sent to the VStream player include viewer identifier and optional dynamic watermark text to deter unauthorized redistribution.';
$string['privacy:metadata:vstream_player:userid'] = 'Pseudonymous Moodle viewer identifier embedded in the signed playback token.';
$string['privacy:metadata:vstream_player:watermark'] = 'Dynamic watermark text rendered over the video player according to site administrator configuration.';
