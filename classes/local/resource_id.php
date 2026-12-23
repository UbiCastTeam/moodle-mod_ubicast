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
 * Helper for the Nudgis resource ID fields.
 *
 * @package    mod_ubicast
 * @copyright  2026 UbiCast {@link https://www.ubicast.eu}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_ubicast\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Cleaning of the values entered in the Nudgis resource ID fields.
 *
 * This is the server side counterpart of MediaSelector.extractResourceId() in
 * statics/media_selector.js: both must stay consistent. The field is shared by all
 * the UbiCast plugins (mod_ubicast, block_ubicast, tiny_ubicast...).
 *
 * @package    mod_ubicast
 * @copyright  2026 UbiCast {@link https://www.ubicast.eu}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class resource_id {

    /**
     * Pattern matching a Nudgis object ID inside a URL path.
     *
     * The first character encodes the type (c: channel, v: video, l: live, p: photos) and is
     * followed by 19 lowercase alphanumerics. The ID must be a full path segment, e.g. in
     * "https://nudgis.example.com/permalink/v124cbdfb0e5c9e28a30/".
     */
    const URL_PATTERN = '~(?:^|/)([cvlp][a-z0-9]{19})(?:[/?#]|$)~';

    /**
     * Clean a value entered in a resource ID field.
     *
     * If the value contains a Nudgis object ID as a path segment (e.g. a permalink), only the ID
     * is kept. Other values (a bare ID or a keyword such as "sync") are kept as is, trimmed.
     * A value containing other characters than alphanumerics, "-" and "_" (e.g. a Nudgis page URL
     * based on a slug, which does not contain the ID) is invalid: an empty string is returned.
     *
     * @param string|null $value The value entered by the user.
     * @return string The resource ID, or an empty string if the value is empty or invalid.
     */
    public static function clean(?string $value): string {
        $value = trim((string) $value);
        if (preg_match(self::URL_PATTERN, $value, $matches)) {
            return $matches[1];
        }
        return clean_param($value, PARAM_ALPHANUMEXT) === $value ? $value : '';
    }

    /**
     * Check whether a value entered in a resource ID field is invalid.
     *
     * An empty value is not considered as invalid (whether it is allowed depends on the field).
     *
     * @param string|null $value The value entered by the user.
     * @return bool True if the value is not empty and cannot be cleaned to a resource ID.
     */
    public static function is_invalid(?string $value): bool {
        return trim((string) $value) !== '' && self::clean($value) === '';
    }
}
