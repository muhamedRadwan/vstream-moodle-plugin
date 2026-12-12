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
 * VStream REST API client for Moodle (Quick-Connect exchange, library sync, video browser, token signing).
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_vstream;

defined('MOODLE_INTERNAL') || die();

/**
 * Server-to-server VStream REST API client with injectable HTTP transport for unit testing.
 */
class api_client {
    /** @var settings Plugin settings instance. */
    private settings $settings;

    /** @var callable|null Optional HTTP transport callback fn(string $method, string $url, array $headers, ?string $body): array */
    private $transport;

    /**
     * Constructor.
     *
     * @param settings $settings Plugin settings.
     * @param callable|null $transport Optional HTTP transport override for testing.
     */
    public function __construct(settings $settings, ?callable $transport = null) {
        $this->settings = $settings;
        $this->transport = $transport;
    }

    /**
     * Exchange a single-use `vsmd_*` Quick-Connect code server-to-server for API & signing credentials.
     *
     * @param string $connectcode Single-use vsmd_* code.
     * @param string $siteurl Moodle $CFG->wwwroot URL.
     * @return array{ok: bool, status: int, data: array<string, mixed>|null, error: string}
     */
    public function exchange_connect_code(string $connectcode, string $siteurl): array {
        return $this->request(
            'POST',
            '/api/v1/integrations/moodle/connect-sessions/exchange',
            [
                'connect_code' => trim($connectcode),
                'site_url' => trim($siteurl),
            ],
            false
        );
    }

    /**
     * Fetch VStream libraries accessible by the stored API key.
     *
     * @param int $page Page number.
     * @param int $perpage Results per page.
     * @param string $search Optional search filter.
     * @return array{ok: bool, status: int, data: array<string, mixed>|null, error: string}
     */
    public function list_libraries(int $page = 1, int $perpage = 50, string $search = ''): array {
        $query = http_build_query([
            'page' => max(1, $page),
            'per_page' => max(1, min(100, $perpage)),
            'search' => trim($search),
        ]);
        return $this->request('GET', '/api/v1/libraries?' . $query, null, true);
    }

    /**
     * Synchronize connected libraries when operating in `all` access mode (preserving existing encrypted secrets).
     *
     * @return array{ok: bool, libraries: array<string, array<string, mixed>>, error: string}
     */
    public function sync_libraries(): array {
        $res = $this->list_libraries(1, 100);
        if (!$res['ok']) {
            return [
                'ok' => false,
                'libraries' => $this->settings->get_libraries(),
                'error' => $res['error'],
            ];
        }

        $items = $this->extract_collection($res['data']);
        $existing = $this->settings->get_libraries();
        $isall = $this->settings->is_all_libraries_mode();

        if ($isall) {
            $next = [];
            foreach ($items as $item) {
                $uuid = trim((string) ($item['uuid'] ?? $item['library_uuid'] ?? ''));
                if ($uuid === '') {
                    continue;
                }
                $prev = $existing[$uuid] ?? [];
                $next[$uuid] = [
                    'library_uuid' => $uuid,
                    'name' => trim((string) ($item['name'] ?? $prev['name'] ?? $uuid)),
                    'signing_key_id' => trim((string) ($prev['signing_key_id'] ?? '')),
                    'signing_secret_enc' => (string) ($prev['signing_secret_enc'] ?? ''),
                    'require_signed_urls' => array_key_exists('require_signed_urls', $item)
                        ? (bool) $item['require_signed_urls']
                        : (bool) ($prev['require_signed_urls'] ?? true),
                    'watermark_enabled' => array_key_exists('watermark_enabled', $item)
                        ? (bool) $item['watermark_enabled']
                        : (bool) ($prev['watermark_enabled'] ?? true),
                ];
            }
            $this->settings->save_libraries($next);
            if ($this->settings->get_default_library_uuid() === '' && !empty($next)) {
                $firstkey = array_key_first($next);
                if (is_string($firstkey)) {
                    $this->settings->set('default_library_uuid', $firstkey);
                }
            }
            return [
                'ok' => true,
                'libraries' => $this->settings->get_libraries(),
                'error' => '',
            ];
        }

        // In selected mode, refresh names/flags strictly for already-selected libraries only.
        foreach ($items as $item) {
            $uuid = trim((string) ($item['uuid'] ?? $item['library_uuid'] ?? ''));
            if ($uuid !== '' && isset($existing[$uuid])) {
                $this->settings->upsert_library($item);
            }
        }

        return [
            'ok' => true,
            'libraries' => $this->settings->get_libraries(),
            'error' => '',
        ];
    }

    /**
     * List videos inside a specific VStream library.
     *
     * @param string $libraryuuid Library UUID.
     * @param string $search Optional title search filter.
     * @param int $page Page number.
     * @param int $perpage Items per page.
     * @return array{ok: bool, status: int, data: array<string, mixed>|null, error: string}
     */
    public function list_videos(string $libraryuuid, string $search = '', int $page = 1, int $perpage = 25): array {
        $uuid = trim($libraryuuid);
        if ($uuid === '' || !preg_match('/^[A-Za-z0-9_-]{4,80}$/', $uuid)) {
            return ['ok' => false, 'status' => 422, 'data' => null, 'error' => 'Invalid library UUID.'];
        }

        if (!$this->settings->is_library_allowed($uuid)) {
            return ['ok' => false, 'status' => 403, 'data' => null, 'error' => 'Library is not authorized for this Moodle site.'];
        }

        $query = http_build_query([
            'page' => max(1, $page),
            'per_page' => max(1, min(50, $perpage)),
            'search' => trim($search),
        ]);
        return $this->request('GET', '/api/v1/libraries/' . rawurlencode($uuid) . '/videos?' . $query, null, true);
    }

    /**
     * Lazily fetch and cache signing credentials for a library (used in `all` mode for newly created libraries).
     *
     * @param string $libraryuuid Target library UUID.
     * @return array{library_uuid: string, signing_key_id: string, signing_secret: string, watermark_enabled: bool}
     */
    public function ensure_library_signing_credentials(string $libraryuuid): array {
        $uuid = trim($libraryuuid);
        $current = $this->settings->get_signing_credentials_for_library($uuid);
        if ($current['signing_secret'] !== '' || $uuid === '' || !$this->settings->is_library_allowed($uuid)) {
            return $current;
        }

        $res = $this->request('GET', '/api/v1/libraries/' . rawurlencode($uuid) . '/signing-credentials', null, true);
        if (!$res['ok'] || !is_array($res['data'])) {
            return $current;
        }

        $payload = isset($res['data']['data']) && is_array($res['data']['data']) ? $res['data']['data'] : $res['data'];
        $secret = trim((string) ($payload['signing_secret'] ?? ''));
        if ($secret === '') {
            return $current;
        }

        $this->settings->upsert_library([
            'library_uuid' => $uuid,
            'name' => (string) ($payload['library_name'] ?? $payload['name'] ?? $uuid),
            'signing_key_id' => (string) ($payload['signing_key_id'] ?? 'default'),
            'signing_secret' => $secret,
            'watermark_enabled' => array_key_exists('watermark_enabled', $payload) ? (bool) $payload['watermark_enabled'] : true,
        ]);

        return $this->settings->get_signing_credentials_for_library($uuid);
    }

    /**
     * Request a signed playback token from the VStream Backend API (used when signing_mode = 'api').
     *
     * @param string $libraryuuid Library UUID.
     * @param array<string, mixed> $params Token request parameters.
     * @return array{ok: bool, status: int, data: array<string, mixed>|null, error: string}
     */
    public function generate_playback_token(string $libraryuuid, array $params): array {
        $uuid = trim($libraryuuid);
        if ($uuid === '' || !$this->settings->is_library_allowed($uuid)) {
            return ['ok' => false, 'status' => 403, 'data' => null, 'error' => 'Library is not authorized.'];
        }
        return $this->request(
            'POST',
            '/api/v1/libraries/' . rawurlencode($uuid) . '/playback-tokens',
            $params,
            true
        );
    }

    /**
     * Extract list items from standard Laravel resource or paginated responses.
     *
     * @param array<string, mixed>|null $response Decoded JSON payload.
     * @return array<int, array<string, mixed>>
     */
    public function extract_collection(?array $response): array {
        if (!is_array($response)) {
            return [];
        }
        if (isset($response['data']['data']) && is_array($response['data']['data'])) {
            return array_values(array_filter($response['data']['data'], 'is_array'));
        }
        if (isset($response['data']) && is_array($response['data'])) {
            if (array_is_list($response['data'])) {
                return array_values(array_filter($response['data'], 'is_array'));
            }
        }
        return [];
    }

    /**
     * Execute an HTTP JSON request against the configured VStream API base URL.
     *
     * @param string $method HTTP method ('GET' or 'POST').
     * @param string $path API path beginning with '/'.
     * @param array<string, mixed>|null $body Optional JSON payload.
     * @param bool $authenticated Whether to attach Bearer API key.
     * @return array{ok: bool, status: int, data: array<string, mixed>|null, error: string}
     */
    private function request(string $method, string $path, ?array $body, bool $authenticated): array {
        $base = $this->settings->get_api_base_url();
        $url = rtrim($base, '/') . '/' . ltrim($path, '/');

        $headers = [
            'Accept: application/json',
            'User-Agent: VStream-Moodle-Plugin/1.0.0',
        ];

        if ($authenticated) {
            $apikey = $this->settings->get_api_key();
            if ($apikey === '') {
                return ['ok' => false, 'status' => 401, 'data' => null, 'error' => 'VStream API key is not configured.'];
            }
            $headers[] = 'Authorization: Bearer ' . $apikey;
        }

        $jsonbody = null;
        if ($body !== null) {
            $jsonbody = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $headers[] = 'Content-Type: application/json';
        }

        if ($this->transport !== null) {
            $raw = ($this->transport)($method, $url, $headers, $jsonbody);
        } else {
            $raw = $this->execute_curl($method, $url, $headers, $jsonbody);
        }

        $status = (int) ($raw['status'] ?? 0);
        $rawbody = (string) ($raw['body'] ?? '');
        $transporterror = (string) ($raw['error'] ?? '');

        if ($transporterror !== '') {
            return ['ok' => false, 'status' => $status, 'data' => null, 'error' => $transporterror];
        }

        $decoded = $rawbody !== '' ? json_decode($rawbody, true) : null;
        if ($status >= 200 && $status < 300) {
            return [
                'ok' => true,
                'status' => $status,
                'data' => is_array($decoded) ? $decoded : [],
                'error' => '',
            ];
        }

        $msg = is_array($decoded) && !empty($decoded['message'])
            ? (string) $decoded['message']
            : ('VStream API request failed with HTTP ' . $status);

        return [
            'ok' => false,
            'status' => $status,
            'data' => is_array($decoded) ? $decoded : null,
            'error' => $msg,
        ];
    }

    /**
     * Execute HTTP call via Moodle's curl wrapper (or native cURL fallback).
     *
     * @param string $method HTTP method.
     * @param string $url Target URL.
     * @param array<int, string> $headers Request headers.
     * @param string|null $body Optional JSON payload.
     * @return array{status: int, body: string, error: string}
     */
    private function execute_curl(string $method, string $url, array $headers, ?string $body): array {
        global $CFG;

        if (isset($CFG->libdir) && is_file($CFG->libdir . '/filelib.php') && !class_exists('\curl', false)) {
            require_once($CFG->libdir . '/filelib.php');
        }

        if (class_exists('\curl')) {
            $client = new \curl(['ignoresecurity' => false]);
            $options = [
                'CURLOPT_TIMEOUT' => 15,
                'CURLOPT_CONNECTTIMEOUT' => 8,
                'CURLOPT_HTTPHEADER' => $headers,
                'CURLOPT_RETURNTRANSFER' => true,
            ];
            if (strtoupper($method) === 'POST') {
                $response = $client->post($url, $body ?? '{}', $options);
            } else {
                $response = $client->get($url, [], $options);
            }
            $info = $client->get_info();
            $status = (int) ($info['http_code'] ?? 0);
            $errno = $client->get_errno();
            $err = $errno ? (string) $client->error : '';
            return [
                'status' => $status,
                'body' => is_string($response) ? $response : '',
                'error' => $err,
            ];
        }

        if (!function_exists('curl_init')) {
            return ['status' => 0, 'body' => '', 'error' => 'PHP cURL extension is required.'];
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return ['status' => 0, 'body' => '', 'error' => 'Failed to initialize cURL.'];
        }

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body ?? '{}');
        }

        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        return [
            'status' => $status,
            'body' => is_string($response) ? $response : '',
            'error' => is_string($err) ? $err : '',
        ];
    }
}
