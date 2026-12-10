<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace block_coupon;

use block_coupon\app\coupon\handout;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for editing coupon handout recipients.
 *
 * @package block_coupon
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(handout::class)]
final class handout_test extends \advanced_testcase {
    /** Exercise saves and stale/unauthorised edits against real coupon rows. */
    public function test_handout_updates(): void {
        global $CFG, $DB, $PAGE;
        require_once($CFG->dirroot . '/blocks/coupon/lib.php');
        $this->resetAfterTest();
        $owner = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        set_config('enablemycouponsforru', 1, 'block_coupon');
        foreach ([$owner, $other] as $user) {
            $DB->insert_record('block_coupon_rusers', [
                'userid' => $user->id, 'configuration' => '{}', 'timecreated' => time(), 'timemodified' => time(),
            ]);
        }
        $id = $DB->insert_record('block_coupon', [
            'ownerid' => $owner->id, 'submission_code' => 'TEST', 'timecreated' => time(),
        ]);
        $this->setUser($owner);
        $modified = fn() => $DB->get_field('block_coupon', 'handedouttolastmodified', ['id' => $id]);
        $renderer = $PAGE->get_renderer('core');
        $initial = \block_coupon\output\handout_editor::create(handout::save($id, ''))->export_for_template($renderer);
        $this->assertSame('Edit Handed out to', $initial['edithint']);
        $this->assertNull($modified());
        $editor = block_coupon_inplace_editable('handedoutto', $id, ' A & B ');
        $data = $editor->export_for_template($PAGE->get_renderer('core'));
        $this->assertSame('A & B', $data['value']);
        $this->assertSame('A &amp; B', $data['displayvalue']);
        $this->assertSame('Handed out to', $data['editlabel']);
        $this->assertSame('Edit Handed out to — Last changed: ' . userdate($modified()), $data['edithint']);
        $this->assertSame('A & B', $DB->get_field('block_coupon', 'handedoutto', ['id' => $id]));
        $this->assertGreaterThan(0, (int)$modified());
        // Use an earlier timestamp so the assertions do not depend on clock resolution.
        $DB->set_field('block_coupon', 'handedouttolastmodified', 1, ['id' => $id]);
        handout::save($id, ' A & B ');
        $this->assertEquals(1, $modified());
        handout::save($id, 'a & b');
        $this->assertGreaterThan(1, (int)$modified());
        $DB->set_field('block_coupon', 'handedouttolastmodified', 1, ['id' => $id]);
        $this->assertNull(handout::save($id, '')->handedoutto);
        $this->assertGreaterThan(1, (int)$modified());
        $this->assertNull($DB->get_field('block_coupon', 'handedoutto', ['id' => $id]));
        handout::save($id, 'Recipient');
        $DB->set_field('block_coupon', 'handedouttolastmodified', 1, ['id' => $id]);

        $this->setUser($other);
        try {
            handout::save($id, 'Other recipient');
            $this->fail('A different request user could edit this coupon.');
        } catch (\dml_missing_record_exception $e) {
            $this->assertEquals(1, $modified());
            $this->assertSame('Recipient', $DB->get_field('block_coupon', 'handedoutto', ['id' => $id]));
        }

        $this->setUser($owner);
        $DB->set_field('block_coupon', 'claimed', 1, ['id' => $id]);
        try {
            handout::save($id, '');
            $this->fail('A claimed coupon could still be edited.');
        } catch (\dml_missing_record_exception $e) {
            $this->assertEquals(1, $modified());
            $this->assertSame('Recipient', $DB->get_field('block_coupon', 'handedoutto', ['id' => $id]));
        }
    }
}
