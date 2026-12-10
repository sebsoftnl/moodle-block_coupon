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

namespace block_coupon\output;

use core\output\inplace_editable;

/**
 * Inline editor for a coupon's handout recipient.
 *
 * @package block_coupon
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class handout_editor {
    /** Build the same editor for the table and the AJAX response. */
    public static function create(\stdClass $coupon): inplace_editable {
        $value = (string)$coupon->handedoutto;
        $label = get_string('th:handedoutto', 'block_coupon');
        $hint = $coupon->handedouttolastmodified === null
            ? get_string('edita', 'core', $label)
            : get_string('edithandoutlastchanged', 'block_coupon', userdate($coupon->handedouttolastmodified));
        return new inplace_editable('block_coupon', 'handedoutto', $coupon->id, true, s($value), $value, $hint, $label);
    }
}
