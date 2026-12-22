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
 * Admin setting for the Nudgis base URL.
 *
 * @package    mod_ubicast
 * @copyright  2026 UbiCast {@link https://www.ubicast.eu}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_ubicast\admin;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * Text setting for the Nudgis base URL.
 *
 * Surrounding whitespace and trailing slashes are stripped when the value is saved,
 * so the URL can be safely concatenated with paths such as "/lti/" or "/permalink/".
 *
 * The value must be empty or an absolute http(s) URL with a valid host and an optional
 * port, without credentials, path, query string nor fragment.
 *
 * @package    mod_ubicast
 * @copyright  2026 UbiCast {@link https://www.ubicast.eu}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_configurl extends \admin_setting_configtext {

    /**
     * Normalize a Nudgis base URL.
     *
     * @param string|null $url The URL to normalize.
     * @return string The URL without surrounding whitespace nor trailing slashes.
     */
    public static function clean_url(?string $url): string {
        return rtrim(trim((string) $url), '/');
    }

    /**
     * Save the setting after stripping whitespace and trailing slashes.
     *
     * @param string $data The submitted value.
     * @return string Empty string on success, error message otherwise.
     */
    public function write_setting($data) {
        return parent::write_setting(self::clean_url($data));
    }

    /**
     * Validate the Nudgis base URL.
     *
     * An empty value is accepted so the plugin can be installed before being configured.
     *
     * @param string $data The value to validate (already cleaned by write_setting()).
     * @return bool|string True if valid, error message otherwise.
     */
    public function validate($data) {
        $url = (string) $data;
        if ($url === '') {
            return true;
        }

        // Whitespace and control characters are not allowed anywhere in the URL.
        if (preg_match('/[\s\x00-\x1F\x7F]/', $url)) {
            return get_string('settings_url_invalid', 'ubicast');
        }

        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return get_string('settings_url_invalid', 'ubicast');
        }

        if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return get_string('settings_url_invalid', 'ubicast');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return get_string('settings_url_credentials', 'ubicast');
        }

        if (isset($parts['query']) || isset($parts['fragment']) || strpbrk($url, '?#') !== false) {
            return get_string('settings_url_queryfragment', 'ubicast');
        }

        // Nudgis is always served at the root of its domain (trailing slashes are already stripped).
        if (isset($parts['path']) && $parts['path'] !== '') {
            return get_string('settings_url_path', 'ubicast');
        }

        if (!self::is_valid_host($parts['host'])) {
            return get_string('settings_url_invalid', 'ubicast');
        }

        return true;
    }

    /**
     * Check if a host (as returned by parse_url()) is a valid hostname or IP address.
     *
     * @param string $host The host, IPv6 addresses being enclosed in square brackets.
     * @return bool True if the host is valid.
     */
    protected static function is_valid_host(string $host): bool {
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            return filter_var(substr($host, 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        }
        return filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }
}
