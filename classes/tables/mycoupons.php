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
 * this file contains the table to display coupons
 *
 * File         coupons.php
 * Encoding     UTF-8
 *
 * @package     block_coupon
 *
 * @copyright   Sebsoft.nl
 * @author      RvD <helpdesk@sebsoft.nl>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_coupon\tables;

/**
 * block_coupon\tables\coupons
 *
 * @package     block_coupon
 *
 * @copyright   Sebsoft.nl
 * @author      RvD <helpdesk@sebsoft.nl>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mycoupons extends coupons {
    /**
     * Define headers and columns.
     */
    protected function define_headers_and_columns() {
        $columns = [
            'enrolperiod',
            'submission_code',
            'roleid',
            'batchid',
        ];
        $headers = [
            get_string('th:enrolperiod', 'block_coupon'),
            get_string('th:submission_code', 'block_coupon'),
            get_string('th:roleid', 'block_coupon'),
            get_string('th:batchid', 'block_coupon'),
        ];
        if ($this->is_downloading() == '' && !$this->noactions) {
            $columns[] = 'action';
            $headers[] = get_string('th:action', 'block_coupon');
        }
        switch ($this->filter) {
            case self::UNUSED:
                $columns[] = 'handedoutto';
                $headers[] = get_string('th:handedoutto', 'block_coupon');
                if ($this->is_downloading()) {
                    $columns[] = 'handedouttolastmodified';
                    $headers[] = get_string('th:handedouttolastmodified', 'block_coupon');
                }
                break;
            case self::USED:
            case self::PERSONAL:
                array_splice($columns, 0, 0, ['usedby', 'timeclaimed']);
                array_splice(
                    $headers,
                    0,
                    0,
                    [   get_string('th:usedby', 'block_coupon'),
                        get_string('th:claimedon', 'block_coupon'),
                    ]
                );
                break;
            default:
                // Has no extra columns.
                break;
        }
        $this->define_columns($columns);
        $this->define_headers($headers);
    }

    /** Display the last recipient change in the viewer's timezone. */
    public function col_handedouttolastmodified($row): string {
        return $row->handedouttolastmodified === null ? '' : userdate($row->handedouttolastmodified);
    }

    /** Render the handout recipient, exporting just its text for downloads. */
    public function col_handedoutto($row): string {
        global $OUTPUT;
        $value = (string)$row->handedoutto;
        if ($this->is_downloading()) {
            return $value;
        }
        if (!get_config('block_coupon', 'enablemycouponsforru')) {
            return s($value);
        }
        return $OUTPUT->render(\block_coupon\output\handout_editor::create($row));
    }
}
