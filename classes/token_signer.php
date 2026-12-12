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
 * Stateless HMAC-SHA256 Playback Token Signer matching VStream PlaybackTokenService & Go gateway.
 *
 * Format: vst.<base64url(payloadJson)>.<base64url(hmacSha256)>
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_vstream;

defined('MOODLE_INTERNAL') || die();

/**
 * Local zero-latency playback token signer and Moodle dynamic student watermark renderer.
 */
class token_signer {
    /**
     * Sign a playback token locally in PHP with zero external API latency.
     *
     * @param array<string, mixed> $params Token inputs:
     *   library_uuid, video_uuid, signing_key_id, signing_secret,
     *   viewer_id, watermark_text, allowed_domain, ttl_seconds, issued_at.
     * @return string Signed vst.* token or empty string if inputs are incomplete.
     */
    public function sign_token(array $params): string {
        $secret = trim((string) ($params['signing_secret'] ?? ''));
        if ($secret === '') {
            return '';
        }

        $libraryuuid = trim((string) ($params['library_uuid'] ?? ''));
        $videouuid = trim((string) ($params['video_uuid'] ?? ''));
        if ($videouuid === '') {
            return '';
        }

        $keyid = trim((string) ($params['signing_key_id'] ?? '')) ?: 'default';
        $viewerid = substr((string) ($params['viewer_id'] ?? 'anonymous'), 0, 120);
        $watermarktext = isset($params['watermark_text'])
            && $params['watermark_text'] !== null
            && trim((string) $params['watermark_text']) !== ''
            ? self::sanitize_watermark_text((string) $params['watermark_text'])
            : null;
        $alloweddomain = isset($params['allowed_domain']) && trim((string) $params['allowed_domain']) !== ''
            ? trim((string) $params['allowed_domain'])
            : null;

        $iat = isset($params['issued_at']) && is_numeric($params['issued_at'])
            ? (int) $params['issued_at']
            : time();
        $ttl = (int) ($params['ttl_seconds'] ?? 7200);
        $ttl = max(60, min($ttl, 86400));
        $exp = $iat + $ttl;

        $payload = [
            'kid' => $keyid,
            'lib' => $libraryuuid,
            'vid' => $videouuid,
            'sub' => $viewerid !== '' ? $viewerid : 'anonymous',
            'wmk' => $watermarktext,
            'dom' => $alloweddomain,
            'iat' => $iat,
            'exp' => $exp,
        ];

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json) || $json === '') {
            return '';
        }

        $encodedpayload = self::base64url_encode($json);
        $signature = self::base64url_encode(hash_hmac('sha256', $encodedpayload, $secret, true));

        return "vst.{$encodedpayload}.{$signature}";
    }

    /**
     * Render dynamic viewer watermark template for the current Moodle user or guest.
     *
     * Supported placeholders:
     * {name}, {first_name}, {last_name}, {email}, {username}, {id}, {idnumber}, {ip}, {site}, {course}.
     *
     * @param string $template Watermark template.
     * @param object|null $user Moodle $USER record or null.
     * @param string $clientip Client IP address.
     * @param string $sitename Moodle site name or host.
     * @param string $coursename Current course shortname/fullname.
     * @param string $guestlabel Fallback label for guest viewers.
     * @return string Sanitized watermark string (<= 190 UTF-8 characters).
     */
    public static function render_watermark_template(
        string $template,
        ?object $user = null,
        string $clientip = '',
        string $sitename = '',
        string $coursename = '',
        string $guestlabel = 'Guest'
    ): string {
        $tpl = trim($template) !== '' ? $template : '{name} • {email} • #{id}';

        $userid = ($user && isset($user->id)) ? (int) $user->id : 0;
        $isguest = ($userid <= 0) || (!empty($user->username) && (string) $user->username === 'guest');
        if (function_exists('isguestuser') && $userid > 0 && isguestuser($user)) {
            $isguest = true;
        }

        if ($isguest) {
            $cleanguest = trim($guestlabel) !== '' ? trim($guestlabel) : 'Guest';
            $cleanip = trim($clientip);
            $guesttext = $cleanip !== '' ? "{$cleanguest} • {$cleanip}" : $cleanguest;
            return self::sanitize_watermark_text($guesttext);
        }

        $firstname = trim((string) ($user->firstname ?? ''));
        $lastname = trim((string) ($user->lastname ?? ''));
        $username = trim((string) ($user->username ?? ''));
        $email = trim((string) ($user->email ?? ''));
        $idnumber = trim((string) ($user->idnumber ?? ''));
        $fullname = trim($firstname . ' ' . $lastname);
        if ($fullname === '' && function_exists('fullname')) {
            $fullname = trim((string) fullname($user));
        }
        if ($fullname === '') {
            $fullname = $username !== '' ? $username : ('User #' . $userid);
        }

        $replacements = [
            '{name}' => $fullname,
            '{first_name}' => $firstname !== '' ? $firstname : $fullname,
            '{last_name}' => $lastname,
            '{email}' => $email,
            '{username}' => $username,
            '{id}' => (string) $userid,
            '{idnumber}' => $idnumber,
            '{ip}' => trim($clientip),
            '{site}' => trim($sitename),
            '{course}' => trim($coursename),
        ];

        $rendered = strtr($tpl, $replacements);
        return self::sanitize_watermark_text($rendered);
    }

    /**
     * Strip HTML/control characters, collapse orphan separators, and enforce UTF-8 190-char cap.
     *
     * @param string $raw Raw text.
     * @return string Sanitized text.
     */
    public static function sanitize_watermark_text(string $raw): string {
        $noscripts = preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', $raw) ?? $raw;
        $notags = preg_replace('/<[^>]*>/', '', $noscripts) ?? $noscripts;
        $clean = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $notags) ?? $notags;
        $clean = preg_replace('/\s+/u', ' ', trim($clean)) ?? trim($clean);
        $clean = preg_replace('/(?:\s*•\s*){2,}/u', ' • ', $clean) ?? $clean;
        $clean = preg_replace('/^[•\s]+|[•\s]+$/u', '', $clean) ?? $clean;
        $clean = trim($clean);

        if ($clean === '') {
            return '';
        }

        if (function_exists('mb_substr')) {
            return mb_substr($clean, 0, 190, 'UTF-8');
        }
        return substr($clean, 0, 190);
    }

    /**
     * RFC 4648 URL-safe base64 encoding without padding.
     *
     * @param string $binary Binary string.
     * @return string Base64url-encoded string.
     */
    public static function base64url_encode(string $binary): string {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }
}
