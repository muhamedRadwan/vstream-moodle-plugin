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
 * Authenticated symmetric encryption for VStream credentials stored in Moodle config_plugins.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_vstream;

defined('MOODLE_INTERNAL') || die();

/**
 * AES-256-GCM (with AES-256-CBC + HMAC-SHA256 fallback) secret encryptor for mod_vstream.
 */
class crypto {
    /** @var string Prefix for AES-256-GCM ciphertexts. */
    private const GCM_PREFIX = 'vsgcm1:';

    /** @var string Prefix for AES-256-CBC + HMAC-SHA256 ciphertexts. */
    private const CBC_PREFIX = 'vscbc1:';

    /** @var string GCM cipher name. */
    private const GCM_CIPHER = 'aes-256-gcm';

    /** @var string CBC cipher name. */
    private const CBC_CIPHER = 'aes-256-cbc';

    /**
     * Derive a 32-byte key from Moodle site secrets/configuration.
     *
     * @param string $purpose Domain separation purpose ('enc' or 'mac').
     * @return string Raw 32-byte binary key.
     */
    private static function derive_key(string $purpose = 'enc'): string {
        global $CFG;

        $parts = [];
        if (isset($CFG) && is_object($CFG)) {
            if (!empty($CFG->passwordsaltmain) && is_string($CFG->passwordsaltmain)) {
                $parts[] = $CFG->passwordsaltmain;
            }
            if (!empty($CFG->siteidentifier) && is_string($CFG->siteidentifier)) {
                $parts[] = $CFG->siteidentifier;
            }
            if (!empty($CFG->wwwroot) && is_string($CFG->wwwroot)) {
                $parts[] = $CFG->wwwroot;
            }
            if (!empty($CFG->dataroot) && is_string($CFG->dataroot)) {
                $parts[] = $CFG->dataroot;
            }
        }

        if (function_exists('get_config')) {
            $siteid = get_config('core', 'siteidentifier');
            if (is_string($siteid) && $siteid !== '') {
                $parts[] = $siteid;
            }
        }

        $material = implode('|', array_unique($parts));
        if ($material === '') {
            $material = __FILE__;
        }

        return hash('sha256', $material . '|vstream_moodle_v1|' . $purpose, true);
    }

    /**
     * Encrypt a plaintext secret for at-rest storage in Moodle config_plugins.
     *
     * @param string $plaintext Secret to encrypt.
     * @return string Encrypted token string or empty string on failure.
     */
    public static function encrypt(string $plaintext): string {
        if ($plaintext === '' || !function_exists('openssl_encrypt')) {
            return '';
        }

        $enckey = self::derive_key('enc');
        $methods = openssl_get_cipher_methods();

        if (in_array(self::GCM_CIPHER, $methods, true)) {
            try {
                $iv = random_bytes(12);
            } catch (\Throwable $e) {
                return '';
            }
            $tag = '';
            $ciphertext = openssl_encrypt(
                $plaintext,
                self::GCM_CIPHER,
                $enckey,
                OPENSSL_RAW_DATA,
                $iv,
                $tag,
                'vstream_moodle_v1',
                16
            );

            if ($ciphertext !== false && strlen($tag) === 16) {
                return self::GCM_PREFIX . base64_encode($iv . $tag . $ciphertext);
            }
        }

        if (in_array(self::CBC_CIPHER, $methods, true)) {
            try {
                $iv = random_bytes(16);
            } catch (\Throwable $e) {
                return '';
            }
            $ciphertext = openssl_encrypt(
                $plaintext,
                self::CBC_CIPHER,
                $enckey,
                OPENSSL_RAW_DATA,
                $iv
            );
            if ($ciphertext === false) {
                return '';
            }
            $mackey = self::derive_key('mac');
            $mac = hash_hmac('sha256', $iv . $ciphertext, $mackey, true);
            return self::CBC_PREFIX . base64_encode($iv . $mac . $ciphertext);
        }

        return '';
    }

    /**
     * Decrypt a stored secret. Sets $failed = true when ciphertext is tampered or key changed.
     *
     * @param string $stored Stored ciphertext string.
     * @param bool|null $failed Optional output flag set to true on authentication/decryption failure.
     * @return string Decrypted plaintext or empty string.
     */
    public static function decrypt(string $stored, ?bool &$failed = null): string {
        $failed = false;
        $trimmed = trim($stored);
        if ($trimmed === '') {
            return '';
        }

        if (!function_exists('openssl_decrypt')) {
            $failed = true;
            return '';
        }

        $enckey = self::derive_key('enc');

        if (strpos($trimmed, self::GCM_PREFIX) === 0) {
            $raw = base64_decode(substr($trimmed, strlen(self::GCM_PREFIX)), true);
            if ($raw === false || strlen($raw) < 29) {
                $failed = true;
                return '';
            }
            $iv = substr($raw, 0, 12);
            $tag = substr($raw, 12, 16);
            $ciphertext = substr($raw, 28);

            $plain = openssl_decrypt(
                $ciphertext,
                self::GCM_CIPHER,
                $enckey,
                OPENSSL_RAW_DATA,
                $iv,
                $tag,
                'vstream_moodle_v1'
            );
            if ($plain === false) {
                $failed = true;
                return '';
            }
            return $plain;
        }

        if (strpos($trimmed, self::CBC_PREFIX) === 0) {
            $raw = base64_decode(substr($trimmed, strlen(self::CBC_PREFIX)), true);
            if ($raw === false || strlen($raw) < 49) {
                $failed = true;
                return '';
            }
            $iv = substr($raw, 0, 16);
            $mac = substr($raw, 16, 32);
            $ciphertext = substr($raw, 48);

            $mackey = self::derive_key('mac');
            $expected = hash_hmac('sha256', $iv . $ciphertext, $mackey, true);
            if (!hash_equals($expected, $mac)) {
                $failed = true;
                return '';
            }

            $plain = openssl_decrypt(
                $ciphertext,
                self::CBC_CIPHER,
                $enckey,
                OPENSSL_RAW_DATA,
                $iv
            );
            if ($plain === false) {
                $failed = true;
                return '';
            }
            return $plain;
        }

        // Reject unrecognized unencrypted payloads by failing closed.
        $failed = true;
        return '';
    }

    /**
     * Mask a secret for safe display in admin forms.
     *
     * @param string $secret Raw secret.
     * @return string Masked preview string.
     */
    public static function mask_secret(string $secret): string {
        $len = strlen($secret);
        if ($len === 0) {
            return '';
        }
        if ($len <= 10) {
            return str_repeat('*', $len);
        }
        return substr($secret, 0, 8) . str_repeat('*', 8) . substr($secret, -4);
    }
}
