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
 * Tests for the Hence fact collector.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_hence;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/tests/generator.php');

/**
 * Collector tests.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_hence\collector
 */
final class collector_test extends \advanced_testcase {

    /**
     * Two people without a phonetic name both stay in the list, with their own ids.
     *
     * @return void
     */
    public function test_people_keeps_users_without_a_phonetic_name(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $first = $this->getDataGenerator()->create_and_enrol($course, 'student', [
            'firstname' => 'Ada',
            'lastname' => 'Lovelace',
            'firstnamephonetic' => '',
            'lastnamephonetic' => '',
        ]);
        $second = $this->getDataGenerator()->create_and_enrol($course, 'student', [
            'firstname' => 'Alan',
            'lastname' => 'Turing',
            'firstnamephonetic' => '',
            'lastnamephonetic' => '',
        ]);
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $now = time();
        foreach ([$first, $second] as $user) {
            $DB->insert_record('assign_submission', (object) [
                'assignment' => $assign->id,
                'userid' => $user->id,
                'timecreated' => $now,
                'timemodified' => $now,
                'status' => 'submitted',
                'groupid' => 0,
                'attemptnumber' => 0,
                'latest' => 1,
            ]);
        }

        $people = collector::people(0, 40);
        $ids = array_column($people, 'id');
        $this->assertContains((int) $first->id, $ids);
        $this->assertContains((int) $second->id, $ids);
        $this->assertCount(2, array_intersect($ids, [(int) $first->id, (int) $second->id]));
        foreach ($people as $person) {
            $this->assertNotSame(0, $person['id']);
        }
    }

    /**
     * A deleted user is left out of the facts that would be sent.
     *
     * @return void
     */
    public function test_deleted_user_facts_are_not_collected(): void {
        global $DB;

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $now = time();
        $DB->insert_record('assign_submission', (object) [
            'assignment' => $assign->id,
            'userid' => $user->id,
            'timecreated' => $now,
            'timemodified' => $now,
            'status' => 'submitted',
            'groupid' => 0,
            'attemptnumber' => 0,
            'latest' => 1,
        ]);
        delete_user($user);

        $ids = [];
        foreach (collector::each_kind('submission') as $fact) {
            $ids[] = (int) $fact['userid'];
        }
        $this->assertNotContains((int) $user->id, $ids);
        $this->assertSame([], collector::pending_kind('submission', 10));
    }
}
