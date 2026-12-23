<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * PHPUnit tests for the upgrade steps.
 *
 * @package    block_teacher_checklist
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_teacher_checklist;

use advanced_testcase;

/**
 * Tests for xmldb_block_teacher_checklist_upgrade().
 *
 * @package    block_teacher_checklist
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class upgrade_test extends advanced_testcase {
    /**
     * A site installed without the userid index receives it.
     */
    public function test_upgrade_adds_the_userid_index(): void {
        global $CFG, $DB;

        $this->resetAfterTest();
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/blocks/teacher_checklist/db/upgrade.php');

        $dbman = $DB->get_manager();
        $table = new \xmldb_table('block_teacher_checklist');
        $index = new \xmldb_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        $dbman->drop_index($table, $index);
        $this->assertFalse($dbman->index_exists($table, $index));
        set_config('version', 2026121400, 'block_teacher_checklist');

        xmldb_block_teacher_checklist_upgrade(2026121400);

        $this->assertTrue($dbman->index_exists($table, $index));
    }
}
