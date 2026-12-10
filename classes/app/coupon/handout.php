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

namespace block_coupon\app\coupon;

/**
 * Persists the recipient recorded by a request user.
 *
 * @package block_coupon
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class handout {
    /** Save only while the current request user owns the unused coupon. */
    public static function save(int $couponid, string $value): \stdClass {
        global $DB, $USER;

        if (!get_config('block_coupon', 'enablemycouponsforru') ||
                !$DB->record_exists('block_coupon_rusers', ['userid' => $USER->id])) {
            throw new \block_coupon\exception('err:not-a-requestuser');
        }
        $value = trim(clean_param($value, PARAM_TEXT));
        if (\core_text::strlen($value) > 255) {
            throw new \moodle_exception('maximumchars', 'core', '', 255);
        }

        $conditions = ['id' => $couponid, 'ownerid' => $USER->id, 'claimed' => 0];
        $params = $conditions + ['recipient' => $value === '' ? null : $value, 'modified' => time()];
        $changed = 'handedoutto IS NOT NULL';
        if ($value !== '') {
            $changed = 'handedoutto IS NULL OR ' . $DB->sql_equal('handedoutto', ':comparison', true, true, true);
            $params['comparison'] = $value;
        }
        $DB->execute("UPDATE {block_coupon}
                         SET handedoutto = :recipient, handedouttolastmodified = :modified
                       WHERE id = :id AND ownerid = :ownerid AND claimed = :claimed AND ($changed)", $params);
        // A stale or foreign row did not match the write; never report it as saved.
        return $DB->get_record('block_coupon', $conditions, 'id, handedoutto, handedouttolastmodified', MUST_EXIST);
    }
}
