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
 * Signed iframe builder, VStream player URL parser, and DRM-safe Moodle embed renderer.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_vstream;

defined('MOODLE_INTERNAL') || die();

/**
 * Builds signed VStream player embed URLs and DirectComposition-safe iframe markup for Moodle.
 */
class embed_renderer {
    /** @var settings Plugin settings. */
    private settings $settings;

    /** @var token_signer Local HMAC token signer. */
    private token_signer $signer;

    /** @var api_client VStream REST API client. */
    private api_client $apiclient;

    /**
     * Constructor.
     *
     * @param settings $settings Plugin settings.
     * @param token_signer $signer Local token signer.
     * @param api_client $apiclient REST API client.
     */
    public function __construct(settings $settings, token_signer $signer, api_client $apiclient) {
        $this->settings = $settings;
        $this->signer = $signer;
        $this->apiclient = $apiclient;
    }

    /**
     * Parse either a raw Video UUID or any VStream player/embed URL into video_uuid + optional library_uuid.
     *
     * Accepted formats:
     * - Raw UUID: `a1b2c3d4-...`
     * - Player URL: `https://app.v-stream.net/player/{video_uuid}?library={lib_uuid}`
     * - Embed/Play URL: `https://app.v-stream.net/play/{library_uuid}/{video_uuid}`
     * - Embed URL: `https://app.v-stream.net/embed/{library_uuid}/{video_uuid}`
     *
     * @param string $input Raw form input (UUID or pasted URL).
     * @return array{video_uuid: string, library_uuid: string}|null Parsed identifiers or null when invalid.
     */
    public static function parse_video_reference(string $input): ?array {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }

        // Direct UUID / slug input (no scheme or slash).
        if (preg_match('/^[A-Za-z0-9_-]{4,80}$/', $trimmed) === 1) {
            return [
                'video_uuid' => $trimmed,
                'library_uuid' => '',
            ];
        }

        $parts = parse_url($trimmed);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $path = trim((string) ($parts['path'] ?? ''), '/');
        $query = [];
        if (!empty($parts['query'])) {
            parse_str((string) $parts['query'], $query);
        }

        $querylib = '';
        if (!empty($query['library']) && is_string($query['library']) && preg_match('/^[A-Za-z0-9_-]{4,80}$/', $query['library'])) {
            $querylib = $query['library'];
        } elseif (!empty($query['library_id']) && is_string($query['library_id']) && preg_match('/^[A-Za-z0-9_-]{4,80}$/', $query['library_id'])) {
            $querylib = $query['library_id'];
        }

        // /player/{video_uuid}
        if (preg_match('#^player/([A-Za-z0-9_-]{4,80})$#i', $path, $m) === 1) {
            return [
                'video_uuid' => $m[1],
                'library_uuid' => $querylib,
            ];
        }

        // /play/{library_uuid}/{video_uuid} or /embed/{library_uuid}/{video_uuid}
        if (preg_match('#^(?:play|embed)/([A-Za-z0-9_-]{4,80})/([A-Za-z0-9_-]{4,80})$#i', $path, $m) === 1) {
            return [
                'video_uuid' => $m[2],
                'library_uuid' => $m[1],
            ];
        }

        return null;
    }

    /**
     * Resolve signed playback URL and metadata for rendering a Moodle VStream activity.
     *
     * @param array<string, mixed> $args Activity & context args:
     *   video_uuid, library_uuid, user, client_ip, site_name, site_host, course_name,
     *   autoplay, muted, loop, aspect_ratio.
     * @return array<string, mixed>
     */
    public function resolve_embed_payload(array $args): array {
        $parsed = self::parse_video_reference((string) ($args['video_uuid'] ?? ''));
        if ($parsed === null) {
            return [
                'allowed' => false,
                'reason' => 'invalid_video',
            ];
        }

        $videouuid = $parsed['video_uuid'];
        $libraryuuid = trim((string) ($args['library_uuid'] ?? ''));
        if ($libraryuuid === '') {
            $libraryuuid = $parsed['library_uuid'];
        }
        if ($libraryuuid === '') {
            $libraryuuid = $this->settings->get_default_library_uuid();
        }

        $user = isset($args['user']) && is_object($args['user']) ? $args['user'] : null;
        $userid = ($user && isset($user->id)) ? (int) $user->id : 0;
        $viewerid = $userid > 0 ? ('moodle_' . $userid) : 'guest';
        $clientip = trim((string) ($args['client_ip'] ?? self::detect_client_ip()));
        $sitename = trim((string) ($args['site_name'] ?? ''));
        $coursename = trim((string) ($args['course_name'] ?? ''));
        $sitehost = trim((string) ($args['site_host'] ?? self::current_site_host()));
        $alloweddomain = $this->settings->is_lock_to_site_domain() && $sitehost !== '' ? $sitehost : null;

        $watermarktext = null;
        if ($this->settings->is_watermark_enabled()) {
            $renderedwmk = token_signer::render_watermark_template(
                $this->settings->get_watermark_template(),
                $user,
                $clientip,
                $sitename,
                $coursename,
                $this->settings->get_watermark_guest_label()
            );
            if ($renderedwmk !== '') {
                $watermarktext = $renderedwmk;
            }
        }

        $signingmode = $this->settings->get_signing_mode();
        $ttlseconds = $this->settings->get_token_ttl_seconds();
        $libraryallowed = $this->settings->is_library_allowed($libraryuuid);
        $token = '';

        if ($libraryallowed) {
            $creds = $this->settings->get_signing_credentials_for_library($libraryuuid);
            if ($signingmode === 'local' && $creds['signing_secret'] === '' && $this->settings->get_api_key() !== '') {
                $creds = $this->apiclient->ensure_library_signing_credentials($libraryuuid);
            }

            if ($signingmode === 'local' && $creds['signing_secret'] !== '') {
                $token = $this->signer->sign_token([
                    'library_uuid' => $libraryuuid,
                    'video_uuid' => $videouuid,
                    'signing_key_id' => $creds['signing_key_id'] ?: 'default',
                    'signing_secret' => $creds['signing_secret'],
                    'viewer_id' => $viewerid,
                    'watermark_text' => $watermarktext,
                    'allowed_domain' => $alloweddomain,
                    'ttl_seconds' => $ttlseconds,
                ]);
            } elseif ($this->settings->get_api_key() !== '') {
                $apires = $this->apiclient->generate_playback_token($libraryuuid, [
                    'video_uuid' => $videouuid,
                    'viewer_id' => $viewerid,
                    'watermark_text' => $watermarktext,
                    'allowed_domain' => $alloweddomain,
                    'ttl_seconds' => $ttlseconds,
                ]);
                if ($apires['ok'] && !empty($apires['data']['data']['token'])) {
                    $token = (string) $apires['data']['data']['token'];
                } elseif ($apires['ok'] && !empty($apires['data']['token'])) {
                    $token = (string) $apires['data']['token'];
                }
            }
        }

        $playerbase = $this->settings->get_player_base_url();
        $embedurl = $playerbase . '/player/' . rawurlencode($videouuid);
        $query = [];

        if ($libraryuuid !== '') {
            $query['library'] = $libraryuuid;
        }
        if ($token !== '') {
            $query['token'] = $token;
        } elseif ($watermarktext !== null && $watermarktext !== '') {
            $query['user_info'] = $watermarktext;
        }

        if (!empty($args['autoplay'])) {
            $query['autoplay'] = '1';
        }
        if (!empty($args['muted'])) {
            $query['muted'] = '1';
        }
        if (!empty($args['loop'])) {
            $query['loop'] = '1';
        }

        if (!empty($query)) {
            $embedurl .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        return [
            'allowed' => true,
            'video_uuid' => $videouuid,
            'library_uuid' => $libraryuuid,
            'embed_url' => $embedurl,
            'player_origin' => settings::extract_origin($playerbase),
            'signed' => $token !== '',
            'token' => $token,
            'watermark_text' => $watermarktext,
            'aspect_ratio' => self::normalize_aspect_ratio((string) ($args['aspect_ratio'] ?? 'auto')),
        ];
    }

    /**
     * Render responsive, DirectComposition DRM-safe HTML wrapper + iframe for Moodle.
     *
     * @param array<string, mixed> $payload Resolved payload from resolve_embed_payload().
     * @param array<string, mixed> $uiargs Additional data attributes: cmid, title, resume_time, completion_percent, max_percent, completed.
     * @return string Safe HTML markup.
     */
    public function render_player_html(array $payload, array $uiargs = []): string {
        if (empty($payload['allowed']) || empty($payload['embed_url'])) {
            $msg = htmlspecialchars((string) ($uiargs['error_message'] ?? 'Invalid VStream video configuration.'), ENT_QUOTES, 'UTF-8');
            return '<div class="vstream-notice-card" role="alert">' . $msg . '</div>';
        }

        $aspect = self::normalize_aspect_ratio((string) ($payload['aspect_ratio'] ?? 'auto'));
        $padding = self::aspect_padding_percent($aspect);
        $isportrait = ($aspect === '9:16');
        $wrapperclasses = 'vstream-player-wrapper' . ($isportrait ? ' is-portrait' : '');

        $cmid = (int) ($uiargs['cmid'] ?? 0);
        $resumetime = max(0, (float) ($uiargs['resume_time'] ?? 0));
        $completionpercent = max(0, min(100, (int) ($uiargs['completion_percent'] ?? 0)));
        $title = htmlspecialchars((string) ($uiargs['title'] ?? 'VStream Video Player'), ENT_QUOTES, 'UTF-8');
        $videouuid = htmlspecialchars((string) $payload['video_uuid'], ENT_QUOTES, 'UTF-8');
        $origin = htmlspecialchars((string) ($payload['player_origin'] ?? ''), ENT_QUOTES, 'UTF-8');
        $embedurl = htmlspecialchars((string) $payload['embed_url'], ENT_QUOTES, 'UTF-8');
        $aspectmode = htmlspecialchars($aspect, ENT_QUOTES, 'UTF-8');

        $html = '<div class="vstream-moodle-container">';
        $html .= '<div class="' . $wrapperclasses . '"'
            . ' style="padding-bottom:' . $padding . ';"'
            . ' data-vstream-video="' . $videouuid . '"'
            . ' data-vstream-origin="' . $origin . '"'
            . ' data-vstream-cmid="' . $cmid . '"'
            . ' data-vstream-aspect-mode="' . $aspectmode . '"'
            . ' data-vstream-resume-time="' . number_format($resumetime, 3, '.', '') . '"'
            . ' data-vstream-complete-threshold="' . $completionpercent . '">';
        $html .= '<iframe class="vstream-player-iframe"'
            . ' src="' . $embedurl . '"'
            . ' title="' . $title . '"'
            . ' loading="eager"'
            . ' referrerpolicy="strict-origin-when-cross-origin"'
            . ' allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture; fullscreen"'
            . ' allowfullscreen></iframe>';
        $html .= '</div>';

        if (!empty($uiargs['show_progress_bar'])) {
            $maxpct = max(0, min(100, (int) ($uiargs['max_percent'] ?? 0)));
            $isdone = !empty($uiargs['completed']);
            $badgeclass = 'vstream-progress-badge' . ($isdone ? ' is-completed' : '');
            $progresslabel = htmlspecialchars((string) ($uiargs['progress_label'] ?? 'Watch progress'), ENT_QUOTES, 'UTF-8');
            $badgetext = htmlspecialchars(
                $isdone
                    ? (string) ($uiargs['completed_label'] ?? 'Completed')
                    : ($maxpct . '%'),
                ENT_QUOTES,
                'UTF-8'
            );

            $html .= '<div class="vstream-progress-bar-card" data-vstream-progress-card="' . $cmid . '">';
            $html .= '<span>' . $progresslabel . '</span>';
            $html .= '<div class="vstream-progress-track"><div class="vstream-progress-fill" style="width:' . $maxpct . '%;"></div></div>';
            $html .= '<span class="' . $badgeclass . '">' . $badgetext . '</span>';
            $html .= '</div>';
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * Normalize allowed aspect ratio values.
     *
     * @param string $ratio Raw aspect ratio.
     * @return string
     */
    public static function normalize_aspect_ratio(string $ratio): string {
        $clean = strtolower(trim($ratio));
        if (in_array($clean, ['auto', '16:9', '4:3', '9:16', '21:9'], true)) {
            return $clean;
        }
        return 'auto';
    }

    /**
     * Map aspect ratio string to CSS padding-bottom percentage.
     *
     * @param string $ratio Normalized ratio.
     * @return string CSS percentage string.
     */
    public static function aspect_padding_percent(string $ratio): string {
        switch ($ratio) {
            case '4:3':
                return '75%';
            case '9:16':
                return '177.7778%';
            case '21:9':
                return '42.8571%';
            case '16:9':
            case 'auto':
            default:
                return '56.25%';
        }
    }

    /**
     * Resolve current Moodle site host from $CFG->wwwroot.
     *
     * @return string Lowercase hostname or empty string.
     */
    public static function current_site_host(): string {
        global $CFG;
        if (isset($CFG->wwwroot) && is_string($CFG->wwwroot)) {
            $host = parse_url($CFG->wwwroot, PHP_URL_HOST);
            if (is_string($host) && $host !== '') {
                return strtolower($host);
            }
        }
        return '';
    }

    /**
     * Detect viewer IP address using Moodle helper or REMOTE_ADDR fallback.
     *
     * @return string
     */
    public static function detect_client_ip(): string {
        if (function_exists('getremoteaddr')) {
            return (string) getremoteaddr('');
        }
        return isset($_SERVER['REMOTE_ADDR']) ? trim((string) $_SERVER['REMOTE_ADDR']) : '';
    }
}
