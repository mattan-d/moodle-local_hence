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
 * Privacy provider for local_hence.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_hence\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_hence\collector;

/**
 * Records which fact ids were accepted by Hence. The fact id can still point at a Moodle record.
 * The facts themselves are sent to Hence.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider {

    /**
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_hence_person', [
            'userid' => 'privacy:metadata:person:userid',
            'publicid' => 'privacy:metadata:person:publicid',
        ], 'privacy:metadata:person');
        $collection->add_database_table('local_hence_sent', [
            'factid' => 'privacy:metadata:sent:factid',
            'occurred' => 'privacy:metadata:sent:occurred',
        ], 'privacy:metadata:sent');
        $collection->add_external_location_link('hence', [
            'person' => 'privacy:metadata:hence:person',
            'course' => 'privacy:metadata:hence:course',
            'signal' => 'privacy:metadata:hence:signal',
            'grade' => 'privacy:metadata:hence:grade',
            'max' => 'privacy:metadata:hence:max',
            'occurred_at' => 'privacy:metadata:hence:occurred',
            'type' => 'privacy:metadata:hence:type',
        ], 'privacy:metadata:hence');
        return $collection;
    }

    /**
     * The Hence id is stored against the site, because it is not tied to one course.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;

        $contextlist = new contextlist();
        if ($DB->record_exists('local_hence_person', ['userid' => $userid])
                || self::user_has_sent_facts($userid)) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Users who have a Hence id or a sent fact on this site.
     *
     * @param userlist $userlist
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_hence_person}', []);
        foreach (collector::userids_with_sent_facts() as $userid) {
            $userlist->add_user($userid);
        }
    }

    /**
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        if (!$contextlist->get_contextids()) {
            return;
        }
        $record = $DB->get_record('local_hence_person', ['userid' => $contextlist->get_user()->id]);
        if (!$record) {
            return;
        }
        writer::with_context(\context_system::instance())->export_data(
            [get_string('pluginname', 'local_hence')],
            (object) ['publicid' => $record->publicid]
        );
    }

    /**
     * @param \context $context
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->delete_records('local_hence_person');
            $DB->delete_records('local_hence_sent');
        }
    }

    /**
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        if (!$contextlist->get_contextids()) {
            return;
        }
        self::delete_users([(int) $contextlist->get_user()->id]);
    }

    /**
     * @param approved_userlist $userlist
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        self::delete_users($userlist->get_userids());
    }

    /**
     * @param array<int,int> $userids
     * @return void
     */
    private static function delete_users(array $userids): void {
        global $DB;

        $userids = array_values(array_unique(array_filter(array_map('intval', $userids))));
        if (!$userids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $DB->delete_records_select('local_hence_person', "userid $insql", $params);
        $factids = [];
        foreach ($userids as $userid) {
            foreach (collector::factids_for_user($userid) as $factid) {
                $factids[] = $factid;
            }
        }
        if ($factids) {
            $DB->delete_records_list('local_hence_sent', 'factid', $factids);
        }
    }

    /**
     * @param int $userid
     * @return bool
     */
    private static function user_has_sent_facts(int $userid): bool {
        global $DB;

        $factids = collector::factids_for_user($userid);
        if (!$factids) {
            return false;
        }
        [$insql, $params] = $DB->get_in_or_equal($factids, SQL_PARAMS_NAMED);
        return $DB->record_exists_select('local_hence_sent', "factid $insql", $params);
    }
}
