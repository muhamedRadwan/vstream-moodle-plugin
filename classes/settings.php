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
 * Typed configuration store over Moodle config_plugins for mod_vstream.
 *
 * Enforces AES-256-GCM at-rest secret encryption and strict per-library signing secret isolation.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_vstream;

defined('MOODLE_INTERNAL') || die();

/**
 * Plugin settings manager for mod_vstream.
 */
class settings {
    /** @var string Plugin component identifier. */
    public const COMPONENT = 'mod_vstream';

    /** @var string Default API base URL. */
    public const DEFAULT_API_BASE_URL = 'https://app.v-stream.net';

    /** @var string Default Player base URL. */
    public const DEFAULT_PLAYER_BASE_URL = 'https://app.v-stream.net';

    /**
     * Retrieve a raw config value with fallback default.
     *
     * @param string $key Setting key.
     * @param mixed $default Fallback value when unset.
     * @return mixed
     */
    public function get(string $key, $default = null) {
        $val = get_config(self::COMPONENT, $key);
        if ($val === false || $val === null) {
            return $default;
        }
        return $val;
    }

    /**
     * Persist a setting value.
     *
     * @param string $key Setting key.
     * @param mixed $value Value to store.
     * @return void
     */
    public function set(string $key, $value): void {
        set_config($key, $value, self::COMPONENT);
    }

    /**
     * Return normalized VStream API base URL (without trailing slash or /api suffix).
     *
     * @return string
     */
    public function get_api_base_url(): string {
        $raw = trim((string) $this->get('api_base_url', self::DEFAULT_API_BASE_URL));
        $normalized = self::normalize_http_base_url($raw, self::DEFAULT_API_BASE_URL);
        return preg_replace('#/api(?:/v1)?$#i', '', $normalized) ?: self::DEFAULT_API_BASE_URL;
    }

    /**
     * Return normalized VStream Player base URL (without trailing slash).
     *
     * @return string
     */
    public function get_player_base_url(): string {
        $raw = trim((string) $this->get('player_base_url', self::DEFAULT_PLAYER_BASE_URL));
        return self::normalize_http_base_url($raw, self::DEFAULT_PLAYER_BASE_URL);
    }

    /**
     * Extract scheme://host[:port] origin from a URL.
     *
     * @param string $url Input URL.
     * @return string Origin string or empty string.
     */
    public static function extract_origin(string $url): string {
        $parts = parse_url(trim($url));
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }
        $scheme = strtolower((string) $parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return '';
        }
        $origin = $scheme . '://' . strtolower((string) $parts['host']);
        if (!empty($parts['port'])) {
            $origin .= ':' . (int) $parts['port'];
        }
        return $origin;
    }

    /**
     * Validate and normalize an HTTP(S) base URL.
     *
     * @param string $raw Raw URL.
     * @param string $fallback Fallback URL.
     * @return string
     */
    public static function normalize_http_base_url(string $raw, string $fallback): string {
        $trimmed = rtrim(trim($raw), '/');
        if ($trimmed === '') {
            return rtrim($fallback, '/');
        }
        $parts = parse_url($trimmed);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return rtrim($fallback, '/');
        }
        $scheme = strtolower((string) $parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return rtrim($fallback, '/');
        }
        return $trimmed;
    }

    /**
     * Encrypt and store the global/account API key (`vsk_live_*`).
     *
     * @param string $apikey Plaintext API key.
     * @return void
     */
    public function set_api_key(string $apikey): void {
        $trimmed = trim($apikey);
        if ($trimmed === '') {
            $this->set('api_key_enc', '');
            $this->set('api_key_prefix', '');
            return;
        }
        $enc = crypto::encrypt($trimmed);
        $this->set('api_key_enc', $enc);
        $this->set('api_key_prefix', substr($trimmed, 0, 17));
        // Clear any legacy plaintext field if entered via admin settings form.
        $this->set('manual_api_key', '');
    }

    /**
     * Return decrypted global API key (also migrating manual admin input into encrypted storage if present).
     *
     * @return string
     */
    public function get_api_key(): string {
        $manual = trim((string) $this->get('manual_api_key', ''));
        if ($manual !== '') {
            $this->set_api_key($manual);
            return $manual;
        }

        $enc = (string) $this->get('api_key_enc', '');
        if ($enc === '') {
            return '';
        }
        $failed = false;
        $plain = crypto::decrypt($enc, $failed);
        return $failed ? '' : $plain;
    }

    /**
     * Whether Moodle is configured with a usable VStream API key.
     *
     * @return bool
     */
    public function is_connected(): bool {
        return $this->get_api_key() !== '';
    }

    /**
     * Return library access mode ('all' or 'selected').
     *
     * @return string
     */
    public function get_library_access_mode(): string {
        $mode = (string) $this->get('library_access_mode', 'all');
        return $mode === 'selected' ? 'selected' : 'all';
    }

    /**
     * True when plugin is connected in account-wide all-libraries mode.
     *
     * @return bool
     */
    public function is_all_libraries_mode(): bool {
        return $this->get_library_access_mode() === 'all';
    }

    /**
     * Return default connected library UUID.
     *
     * @return string
     */
    public function get_default_library_uuid(): string {
        return trim((string) $this->get('default_library_uuid', ''));
    }

    /**
     * Return stored libraries map keyed by library_uuid.
     *
     * @return array<string, array<string, mixed>>
     */
    public function get_libraries(): array {
        $raw = (string) $this->get('libraries_json', '');
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $normalized = [];
        foreach ($decoded as $uuid => $entry) {
            if (!is_string($uuid) || trim($uuid) === '' || !is_array($entry)) {
                continue;
            }
            $normalized[$uuid] = $entry;
        }
        uasort($normalized, static function (array $a, array $b): int {
            return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });
        return $normalized;
    }

    /**
     * Persist connected libraries map keyed by library_uuid.
     *
     * @param array<string, array<string, mixed>> $libraries Map of library configs.
     * @return void
     */
    public function save_libraries(array $libraries): void {
        $this->set('libraries_json', json_encode($libraries, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Get config entry for a single library UUID (or null if not registered).
     *
     * @param string $libraryuuid Library UUID.
     * @return array<string, mixed>|null
     */
    public function get_library_config(string $libraryuuid): ?array {
        $uuid = trim($libraryuuid);
        if ($uuid === '') {
            return null;
        }
        $libraries = $this->get_libraries();
        return $libraries[$uuid] ?? null;
    }

    /**
     * Upsert metadata and encrypted signing credentials for a specific library.
     *
     * @param array<string, mixed> $entry Library payload from VStream API or Quick-Connect.
     * @return void
     */
    public function upsert_library(array $entry): void {
        $uuid = trim((string) ($entry['library_uuid'] ?? $entry['uuid'] ?? ''));
        if ($uuid === '') {
            return;
        }

        $libraries = $this->get_libraries();
        $existing = $libraries[$uuid] ?? [];

        $record = [
            'library_uuid' => $uuid,
            'name' => trim((string) ($entry['name'] ?? $existing['name'] ?? $uuid)),
            'signing_key_id' => trim((string) ($entry['signing_key_id'] ?? $existing['signing_key_id'] ?? '')),
            'signing_secret_enc' => (string) ($existing['signing_secret_enc'] ?? ''),
            'require_signed_urls' => array_key_exists('require_signed_urls', $entry)
                ? (bool) $entry['require_signed_urls']
                : (bool) ($existing['require_signed_urls'] ?? true),
            'watermark_enabled' => array_key_exists('watermark_enabled', $entry)
                ? (bool) $entry['watermark_enabled']
                : (bool) ($existing['watermark_enabled'] ?? true),
        ];

        $plainsecret = trim((string) ($entry['signing_secret'] ?? ''));
        if ($plainsecret !== '') {
            $record['signing_secret_enc'] = crypto::encrypt($plainsecret);
        }

        $libraries[$uuid] = $record;
        $this->save_libraries($libraries);
    }

    /**
     * Resolve signing credentials STRICTLY for the requested library UUID.
     * Never borrows another library's signing secret (prevents cross-library signature forgery).
     *
     * @param string $libraryuuid Target library UUID.
     * @return array{library_uuid: string, signing_key_id: string, signing_secret: string, watermark_enabled: bool}
     */
    public function get_signing_credentials_for_library(string $libraryuuid): array {
        $uuid = trim($libraryuuid);
        $empty = [
            'library_uuid' => $uuid,
            'signing_key_id' => '',
            'signing_secret' => '',
            'watermark_enabled' => true,
        ];

        if ($uuid === '') {
            return $empty;
        }

        $config = $this->get_library_config($uuid);
        if ($config === null) {
            // Fall back to manual single-library signing secret ONLY when it matches default_library_uuid.
            $manualsecret = trim((string) $this->get('manual_signing_secret', ''));
            $defaultuuid = $this->get_default_library_uuid();
            if ($manualsecret !== '' && $defaultuuid !== '' && $uuid === $defaultuuid) {
                $this->upsert_library([
                    'library_uuid' => $defaultuuid,
                    'name' => $defaultuuid,
                    'signing_key_id' => trim((string) $this->get('manual_signing_key_id', 'default')),
                    'signing_secret' => $manualsecret,
                ]);
                $this->set('manual_signing_secret', '');
                $config = $this->get_library_config($uuid);
            }
        }

        if ($config === null) {
            return $empty;
        }

        $failed = false;
        $secret = '';
        if (!empty($config['signing_secret_enc'])) {
            $secret = crypto::decrypt((string) $config['signing_secret_enc'], $failed);
            if ($failed) {
                $secret = '';
            }
        }

        return [
            'library_uuid' => $uuid,
            'signing_key_id' => (string) ($config['signing_key_id'] ?? ''),
            'signing_secret' => $secret,
            'watermark_enabled' => (bool) ($config['watermark_enabled'] ?? true),
        ];
    }

    /**
     * Store full Quick-Connect exchange payload returned by VStream Backend.
     *
     * @param array<string, mixed> $payload Decoded `data` payload from /integrations/moodle/connect-sessions/exchange.
     * @return void
     */
    public function apply_connect_payload(array $payload): void {
        if (!empty($payload['api_key'])) {
            $this->set_api_key((string) $payload['api_key']);
        }

        $mode = ((string) ($payload['library_access_mode'] ?? 'all')) === 'selected' ? 'selected' : 'all';
        $this->set('library_access_mode', $mode);

        $defaultuuid = trim((string) ($payload['default_library_uuid'] ?? ''));
        $libraries = [];
        foreach ((array) ($payload['libraries'] ?? []) as $lib) {
            if (!is_array($lib)) {
                continue;
            }
            $uuid = trim((string) ($lib['library_uuid'] ?? $lib['uuid'] ?? ''));
            if ($uuid === '') {
                continue;
            }
            $secret = trim((string) ($lib['signing_secret'] ?? ''));
            $libraries[$uuid] = [
                'library_uuid' => $uuid,
                'name' => trim((string) ($lib['name'] ?? $uuid)),
                'signing_key_id' => trim((string) ($lib['signing_key_id'] ?? '')),
                'signing_secret_enc' => $secret !== '' ? crypto::encrypt($secret) : '',
                'require_signed_urls' => (bool) ($lib['require_signed_urls'] ?? true),
                'watermark_enabled' => (bool) ($lib['watermark_enabled'] ?? true),
            ];
            if ($defaultuuid === '') {
                $defaultuuid = $uuid;
            }
        }

        $this->save_libraries($libraries);
        $this->set('default_library_uuid', $defaultuuid);
        $this->set('connected_at', time());
        $this->set('connected_site_host', (string) ($payload['site_host'] ?? ''));
    }

    /**
     * Clear stored API credentials and library secrets on admin Disconnect.
     *
     * @return void
     */
    public function disconnect(): void {
        $this->set('api_key_enc', '');
        $this->set('api_key_prefix', '');
        $this->set('manual_api_key', '');
        $this->set('manual_signing_secret', '');
        $this->set('libraries_json', '');
        $this->set('default_library_uuid', '');
        $this->set('connected_at', 0);
        $this->set('connected_site_host', '');
    }

    /**
     * Return whether a given library UUID is allowed under current library_access_mode.
     *
     * @param string $libraryuuid Target library UUID.
     * @return bool
     */
    public function is_library_allowed(string $libraryuuid): bool {
        $uuid = trim($libraryuuid);
        if ($uuid === '') {
            return false;
        }
        if ($this->is_all_libraries_mode()) {
            return true;
        }
        return $this->get_library_config($uuid) !== null;
    }

    /**
     * Return signing mode ('local' or 'api').
     *
     * @return string
     */
    public function get_signing_mode(): string {
        $mode = (string) $this->get('signing_mode', 'local');
        return $mode === 'api' ? 'api' : 'local';
    }

    /**
     * Return playback token TTL in seconds (clamped 60..86400).
     *
     * @return int
     */
    public function get_token_ttl_seconds(): int {
        $ttl = (int) $this->get('token_ttl_seconds', 7200);
        return max(60, min($ttl, 86400));
    }

    /**
     * Whether signed tokens are domain-locked to the Moodle host.
     *
     * @return bool
     */
    public function is_lock_to_site_domain(): bool {
        return (bool) $this->get('lock_to_site_domain', 1);
    }

    /**
     * Whether dynamic student watermarking is enabled.
     *
     * @return bool
     */
    public function is_watermark_enabled(): bool {
        return (bool) $this->get('watermark_enabled', 1);
    }

    /**
     * Return dynamic watermark template.
     *
     * @return string
     */
    public function get_watermark_template(): string {
        $tpl = trim((string) $this->get('watermark_template', '{name} • {email} • #{id}'));
        return $tpl !== '' ? $tpl : '{name} • {email} • #{id}';
    }

    /**
     * Return guest fallback watermark label.
     *
     * @return string
     */
    public function get_watermark_guest_label(): string {
        $label = trim((string) $this->get('watermark_guest_label', 'Guest'));
        return $label !== '' ? $label : 'Guest';
    }

    /**
     * Whether automatic resume playback is enabled.
     *
     * @return bool
     */
    public function is_resume_playback_enabled(): bool {
        return (bool) $this->get('resume_playback', 1);
    }

    /**
     * Return default watch completion percentage threshold (0..100).
     *
     * @return int
     */
    public function get_default_completion_percent(): int {
        $pct = (int) $this->get('default_completion_percent', 90);
        return max(0, min($pct, 100));
    }
}
