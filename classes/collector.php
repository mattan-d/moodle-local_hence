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
 * Reads the Moodle facts Hence would receive.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_hence;

/**
 * Facts this site can send: submissions, grades, completions, and finished quizzes.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class collector {

    /**
     * How many fact sources this site can read. The sender uses it to share one run.
     *
     * @return int
     */
    public static function kind_count(): int {
        global $DB;

        return 4 + ($DB->get_manager()->table_exists('quiz_attempts') ? 1 : 0);
    }

    /**
     * Counts for the test record header.
     *
     * @return array{people:int,evidence:int,courses:int,submissions:int,grades:int}
     */
    public static function summary(): array {
        global $DB;

        $submissions = $DB->count_records('assign_submission', ['status' => 'submitted', 'latest' => 1]);
        $grades = $DB->count_records_sql(
            "SELECT COUNT(1)
               FROM {grade_grades} gg
               JOIN {grade_items} gi ON gi.id = gg.itemid
              WHERE " . self::grade_where()
        );

        $people = $DB->count_records_sql(
            "SELECT COUNT(1)
               FROM {user} u
              WHERE u.deleted = 0
                AND " . self::person_has_facts_sql('u.id')
        );

        $courses = $DB->count_records_sql(
            "SELECT COUNT(DISTINCT courseid) FROM (
                SELECT a.course AS courseid
                  FROM {assign_submission} s
                  JOIN {assign} a ON a.id = s.assignment
                 WHERE s.status = 'submitted' AND s.latest = 1
                 UNION
                SELECT gi.courseid AS courseid
                  FROM {grade_grades} gg
                  JOIN {grade_items} gi ON gi.id = gg.itemid
                 WHERE " . self::grade_where() . "
                   AND gi.courseid > 0
                 UNION
                SELECT cm.course AS courseid
                  FROM {course_modules_completion} cmc
                  JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
                 WHERE cmc.completionstate > 0
                 UNION
                SELECT cc.course AS courseid
                  FROM {course_completions} cc
                 WHERE cc.timecompleted > 0
            ) sources"
        );

        $completions = $DB->count_records_select('course_modules_completion', 'completionstate > 0');
        $finishedcourses = $DB->count_records_select('course_completions', 'timecompleted > 0');
        $quizzes = 0;
        if ($DB->get_manager()->table_exists('quiz_attempts')) {
            $quizzes = $DB->count_records_select('quiz_attempts', "state = 'finished' AND preview = 0 AND timefinish > 0");
        }

        return [
            'people' => (int) $people,
            'evidence' => (int) $submissions + (int) $grades + (int) $completions + (int) $finishedcourses + (int) $quizzes,
            'courses' => (int) $courses,
            'submissions' => (int) $submissions,
            'grades' => (int) $grades,
        ];
    }

    /**
     * How many people already have at least one fact.
     *
     * @return int
     */
    public static function people_total(): int {
        global $DB;

        return (int) $DB->count_records_sql(
            "SELECT COUNT(1)
               FROM {user} u
              WHERE u.deleted = 0
                AND " . self::person_has_facts_sql('u.id')
        );
    }

    /**
     * One page of people who already have at least one fact, busiest first.
     *
     * The fact count is calculated in SQL. Name fields come from
     * \core_user\fields::for_name() so fullname() does not debug on a partial user.
     *
     * @param int $page Zero-based page.
     * @param int $perpage
     * @return array<int,array<string,mixed>>
     */
    public static function people(int $page = 0, int $perpage = 40): array {
        global $DB;

        if ($page < 0) {
            $page = 0;
        }
        if ($perpage < 1) {
            $perpage = 40;
        }
        $userfields = \core_user\fields::for_name()->including('email', 'idnumber')->get_sql('u');
        $selects = ltrim($userfields->selects, " \t\n\r,");
        $count = self::fact_count_sql('u.id');
        $sql = "SELECT {$selects},
                       ({$count}) AS facts
                  FROM {user} u
                       {$userfields->joins}
                 WHERE u.deleted = 0
                   AND " . self::person_has_facts_sql('u.id') . "
              ORDER BY {$count} DESC, u.lastname ASC, u.firstname ASC, u.id ASC";
        $records = $DB->get_records_sql($sql, $userfields->params, $page * $perpage, $perpage);

        $people = [];
        foreach ($records as $user) {
            $people[] = [
                'id' => (int) $user->id,
                'fullname' => fullname($user),
                'email' => (string) ($user->email ?? ''),
                'idnumber' => (string) ($user->idnumber ?? ''),
                'facts' => (int) $user->facts,
            ];
        }
        return $people;
    }

    /**
     * Facts for one person, newest first.
     *
     * @param int $userid
     * @return array<int,array<string,mixed>>
     */
    public static function facts_for(int $userid): array {
        $facts = [];
        $params = ['userid' => $userid];
        foreach (self::submission_rows('s.userid = :userid', $params) as $row) {
            $facts[] = self::submission_fact($row);
        }
        foreach (self::grade_rows('gg.userid = :userid', $params) as $row) {
            $facts[] = self::grade_fact($row);
        }
        foreach (self::completion_rows('cmc.userid = :userid', $params) as $row) {
            $facts[] = self::completion_fact($row);
        }
        foreach (self::course_rows('cc.userid = :userid', $params) as $row) {
            $facts[] = self::course_fact($row);
        }
        foreach (self::quiz_rows('qa.userid = :userid', $params) as $row) {
            $facts[] = self::quiz_fact($row);
        }

        usort($facts, static function (array $a, array $b): int {
            return $b['occurred'] <=> $a['occurred'];
        });
        return $facts;
    }

    /**
     * Every fact on the site, with the Moodle user id.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function all_facts(): array {
        return iterator_to_array(self::each_fact(), false);
    }

    /**
     * Facts one at a time, so a send can stop without loading the whole site.
     *
     * @return \Generator<int,array<string,mixed>>
     */
    public static function each_fact(): \Generator {
        foreach (['submission', 'grade', 'completion', 'coursecompletion', 'quiz'] as $kind) {
            yield from self::each_kind($kind);
        }
    }

    /**
     * One kind of fact, so a send can stop that kind without reading the rest of it.
     *
     * @param string $kind
     * @return \Generator<int,array<string,mixed>>
     */
    public static function each_kind(string $kind): \Generator {
        if ($kind === 'submission') {
            yield from self::yield_rows(self::submission_set(''), [self::class, 'submission_fact']);
            return;
        }
        if ($kind === 'grade') {
            yield from self::yield_rows(self::grade_set(''), [self::class, 'grade_fact']);
            return;
        }
        if ($kind === 'completion') {
            yield from self::yield_rows(self::completion_set(''), [self::class, 'completion_fact']);
            return;
        }
        if ($kind === 'coursecompletion') {
            yield from self::yield_rows(self::course_set(''), [self::class, 'course_fact']);
            return;
        }
        if ($kind === 'quiz') {
            yield from self::yield_rows(self::quiz_set(''), [self::class, 'quiz_fact']);
        }
    }

    /**
     * SQL expression: how many facts this plugin would send for one user.
     *
     * @param string $useridcolumn
     * @return string
     */
    private static function fact_count_sql(string $useridcolumn): string {
        global $DB;

        $parts = [
            "(SELECT COUNT(1)
                FROM {assign_submission} s
               WHERE s.userid = {$useridcolumn}
                 AND s.status = 'submitted'
                 AND s.latest = 1)",
            "(SELECT COUNT(1)
                FROM {grade_grades} gg
                JOIN {grade_items} gi ON gi.id = gg.itemid
               WHERE gg.userid = {$useridcolumn}
                 AND " . self::grade_where() . ")",
            "(SELECT COUNT(1)
                FROM {course_modules_completion} cmc
               WHERE cmc.userid = {$useridcolumn}
                 AND cmc.completionstate > 0)",
            "(SELECT COUNT(1)
                FROM {course_completions} cc
               WHERE cc.userid = {$useridcolumn}
                 AND cc.timecompleted > 0)",
        ];
        if ($DB->get_manager()->table_exists('quiz_attempts')) {
            $parts[] = "(SELECT COUNT(1)
                FROM {quiz_attempts} qa
               WHERE qa.userid = {$useridcolumn}
                 AND qa.state = 'finished'
                 AND qa.preview = 0
                 AND qa.timefinish > 0)";
        }
        return implode(' + ', $parts);
    }

    /**
     * SQL fragment: the user has any fact this plugin sends.
     *
     * @param string $useridcolumn
     * @return string
     */
    private static function person_has_facts_sql(string $useridcolumn): string {
        global $DB;

        $parts = [
            "EXISTS (
                SELECT 1
                  FROM {assign_submission} s
                 WHERE s.userid = {$useridcolumn}
                   AND s.status = 'submitted'
                   AND s.latest = 1
            )",
            "EXISTS (
                SELECT 1
                  FROM {grade_grades} gg
                  JOIN {grade_items} gi ON gi.id = gg.itemid
                 WHERE gg.userid = {$useridcolumn}
                   AND " . self::grade_where() . "
            )",
            "EXISTS (
                SELECT 1
                  FROM {course_modules_completion} cmc
                 WHERE cmc.userid = {$useridcolumn}
                   AND cmc.completionstate > 0
            )",
            "EXISTS (
                SELECT 1
                  FROM {course_completions} cc
                 WHERE cc.userid = {$useridcolumn}
                   AND cc.timecompleted > 0
            )",
        ];
        if ($DB->get_manager()->table_exists('quiz_attempts')) {
            $parts[] = "EXISTS (
                SELECT 1
                  FROM {quiz_attempts} qa
                 WHERE qa.userid = {$useridcolumn}
                   AND qa.state = 'finished'
                   AND qa.preview = 0
                   AND qa.timefinish > 0
            )";
        }
        return '(' . implode(' OR ', $parts) . ')';
    }

    /**
     * A grade counts when Moodle stored either the final mark or the raw mark.
     *
     * @return string
     */
    private static function grade_where(): string {
        return "COALESCE(gg.finalgrade, gg.rawgrade) IS NOT NULL
                  AND gi.itemtype IN ('mod', 'manual', 'course', 'category')";
    }

    /**
     * @param string $where
     * @param array<string,mixed> $params
     * @return array<int,\stdClass>
     */
    private static function submission_rows(string $where, array $params): array {
        global $DB;

        $records = $DB->get_records_sql(self::submission_sql($where) . ' ORDER BY s.timemodified DESC', $params);
        return $records ? array_values($records) : [];
    }

    /**
     * @param string $where
     * @param array<string,mixed> $params
     * @return array<int,\stdClass>
     */
    private static function grade_rows(string $where, array $params): array {
        global $DB;

        $records = $DB->get_records_sql(self::grade_sql($where) . ' ORDER BY gg.timemodified DESC', $params);
        return $records ? array_values($records) : [];
    }

    /**
     * @param string $where
     * @param array<string,mixed> $params
     * @return array<int,\stdClass>
     */
    private static function completion_rows(string $where, array $params): array {
        global $DB;

        $records = $DB->get_records_sql(self::completion_sql($where) . ' ORDER BY cmc.timemodified DESC', $params);
        return $records ? array_values($records) : [];
    }

    /**
     * @param string $where
     * @param array<string,mixed> $params
     * @return array<int,\stdClass>
     */
    private static function course_rows(string $where, array $params): array {
        global $DB;

        $records = $DB->get_records_sql(self::course_sql($where) . ' ORDER BY cc.timecompleted DESC', $params);
        return $records ? array_values($records) : [];
    }

    /**
     * @param string $where
     * @param array<string,mixed> $params
     * @return array<int,\stdClass>
     */
    private static function quiz_rows(string $where, array $params): array {
        global $DB;

        if (!$DB->get_manager()->table_exists('quiz_attempts')) {
            return [];
        }
        $records = $DB->get_records_sql(self::quiz_sql($where) . ' ORDER BY qa.timefinish DESC', $params);
        return $records ? array_values($records) : [];
    }

    /**
     * @param string $where
     * @return \moodle_recordset
     */
    private static function submission_set(string $where): \moodle_recordset {
        global $DB;

        return $DB->get_recordset_sql(self::submission_sql($where));
    }

    /**
     * @param string $where
     * @return \moodle_recordset
     */
    private static function grade_set(string $where): \moodle_recordset {
        global $DB;

        return $DB->get_recordset_sql(self::grade_sql($where));
    }

    /**
     * @param string $where
     * @return \moodle_recordset
     */
    private static function completion_set(string $where): \moodle_recordset {
        global $DB;

        return $DB->get_recordset_sql(self::completion_sql($where));
    }

    /**
     * @param string $where
     * @return \moodle_recordset
     */
    private static function course_set(string $where): \moodle_recordset {
        global $DB;

        return $DB->get_recordset_sql(self::course_sql($where));
    }

    /**
     * @param string $where
     * @return \moodle_recordset|null
     */
    private static function quiz_set(string $where): ?\moodle_recordset {
        global $DB;

        if (!$DB->get_manager()->table_exists('quiz_attempts')) {
            return null;
        }
        return $DB->get_recordset_sql(self::quiz_sql($where));
    }

    /**
     * @param \moodle_recordset|null $rows
     * @param callable $map
     * @return \Generator<int,array<string,mixed>>
     */
    private static function yield_rows(?\moodle_recordset $rows, callable $map): \Generator {
        if ($rows === null) {
            return;
        }
        try {
            foreach ($rows as $row) {
                yield $map($row);
            }
        } finally {
            $rows->close();
        }
    }

    /**
     * @param string $where
     * @return string
     */
    private static function submission_sql(string $where): string {
        $filter = "s.status = 'submitted' AND s.latest = 1";
        if ($where !== '') {
            $filter = $where . ' AND ' . $filter;
        }
        return "SELECT s.id, s.userid, s.timemodified, a.name AS assignment, c.id AS courseid, c.fullname AS course
                  FROM {assign_submission} s
                  JOIN {assign} a ON a.id = s.assignment
                  JOIN {course} c ON c.id = a.course
                 WHERE {$filter}";
    }

    /**
     * @param string $where
     * @return string
     */
    private static function grade_sql(string $where): string {
        $filter = self::grade_where();
        if ($where !== '') {
            $filter = $where . ' AND ' . $filter;
        }
        return "SELECT gg.id, gg.userid, COALESCE(gg.finalgrade, gg.rawgrade) AS gradevalue, gg.timemodified,
                       gi.itemname, gi.grademax, gi.itemmodule, gi.itemtype,
                       c.id AS courseid, c.fullname AS course
                  FROM {grade_grades} gg
                  JOIN {grade_items} gi ON gi.id = gg.itemid
             LEFT JOIN {course} c ON c.id = gi.courseid
                 WHERE {$filter}";
    }

    /**
     * @param string $where
     * @return string
     */
    private static function completion_sql(string $where): string {
        [$joins, $signal] = self::activity_name_sql();
        $filter = 'cmc.completionstate > 0';
        if ($where !== '') {
            $filter = $where . ' AND ' . $filter;
        }
        return "SELECT cmc.id, cmc.userid, cmc.timemodified, {$signal} AS activity,
                       c.id AS courseid, c.fullname AS course
                  FROM {course_modules_completion} cmc
                  JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
                  JOIN {modules} m ON m.id = cm.module
                  JOIN {course} c ON c.id = cm.course
                  {$joins}
                 WHERE {$filter}";
    }

    /**
     * @param string $where
     * @return string
     */
    private static function course_sql(string $where): string {
        $filter = 'cc.timecompleted > 0';
        if ($where !== '') {
            $filter = $where . ' AND ' . $filter;
        }
        return "SELECT cc.id, cc.userid, cc.timecompleted, c.id AS courseid, c.fullname AS course
                  FROM {course_completions} cc
                  JOIN {course} c ON c.id = cc.course
                 WHERE {$filter}";
    }

    /**
     * @param string $where
     * @return string
     */
    private static function quiz_sql(string $where): string {
        $filter = "qa.state = 'finished' AND qa.preview = 0 AND qa.timefinish > 0";
        if ($where !== '') {
            $filter = $where . ' AND ' . $filter;
        }
        return "SELECT qa.id, qa.userid, qa.timefinish, qa.sumgrades, q.name AS quiz, q.sumgrades AS quizmax,
                       c.id AS courseid, c.fullname AS course
                  FROM {quiz_attempts} qa
                  JOIN {quiz} q ON q.id = qa.quiz
                  JOIN {course} c ON c.id = q.course
                 WHERE {$filter}";
    }

    /**
     * Joins that resolve an activity name. Missing modules are skipped.
     *
     * @return array{0:string,1:string}
     */
    private static function activity_name_sql(): array {
        global $DB;

        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $mods = [
            'assign', 'quiz', 'forum', 'lesson', 'resource', 'page', 'url', 'folder', 'book',
            'choice', 'feedback', 'workshop', 'data', 'glossary', 'wiki', 'scorm', 'survey',
            'chat', 'lti', 'imscp', 'h5pactivity', 'bigbluebuttonbn', 'label',
        ];
        $joins = '';
        $names = [];
        $manager = $DB->get_manager();
        foreach ($mods as $mod) {
            if (!$manager->table_exists($mod) || !$manager->field_exists($mod, 'name')) {
                continue;
            }
            $alias = 'act_' . $mod;
            $joins .= " LEFT JOIN {{$mod}} {$alias} ON m.name = '{$mod}' AND {$alias}.id = cm.instance";
            $names[] = $alias . '.name';
        }
        $signal = $names ? 'COALESCE(' . implode(', ', $names) . ', m.name)' : 'm.name';
        $cache = [$joins, $signal];
        return $cache;
    }

    /**
     * @param \stdClass $row
     * @return array<string,mixed>
     */
    private static function submission_fact(\stdClass $row): array {
        return [
            'id' => 'submission-' . $row->id,
            'userid' => (int) $row->userid,
            'kind' => 'submission',
            'type' => 'AssignmentSubmitted',
            'source' => (string) $row->course,
            'courseid' => (int) $row->courseid,
            'signal' => (string) $row->assignment,
            'occurred' => (int) $row->timemodified,
        ];
    }

    /**
     * @param \stdClass $row
     * @return array<string,mixed>
     */
    private static function grade_fact(\stdClass $row): array {
        $item = trim((string) $row->itemname);
        if ($item === '') {
            if ((string) $row->itemtype === 'course') {
                $item = 'Course total';
            } else if ((string) $row->itemtype === 'category') {
                $item = 'Category';
            } else {
                $item = (string) $row->itemmodule;
            }
        }
        $course = trim((string) $row->course);
        if ($course === '') {
            $course = $item;
        }
        return [
            'id' => 'grade-' . $row->id,
            'userid' => (int) $row->userid,
            'kind' => 'grade',
            'type' => 'GradeRecorded',
            'source' => $course,
            'courseid' => (int) $row->courseid,
            'signal' => $item,
            'grade' => (float) $row->gradevalue,
            'max' => (float) $row->grademax,
            'occurred' => (int) $row->timemodified,
        ];
    }

    /**
     * @param \stdClass $row
     * @return array<string,mixed>
     */
    private static function completion_fact(\stdClass $row): array {
        $activity = trim((string) $row->activity);
        return [
            'id' => 'completion-' . $row->id,
            'userid' => (int) $row->userid,
            'kind' => 'completion',
            'type' => 'ActivityCompleted',
            'source' => (string) $row->course,
            'courseid' => (int) $row->courseid,
            'signal' => $activity,
            'occurred' => (int) $row->timemodified,
        ];
    }

    /**
     * @param \stdClass $row
     * @return array<string,mixed>
     */
    private static function course_fact(\stdClass $row): array {
        return [
            'id' => 'coursecomplete-' . $row->id,
            'userid' => (int) $row->userid,
            'kind' => 'coursecompletion',
            'type' => 'CourseCompleted',
            'source' => (string) $row->course,
            'courseid' => (int) $row->courseid,
            'signal' => '',
            'occurred' => (int) $row->timecompleted,
        ];
    }

    /**
     * @param \stdClass $row
     * @return array<string,mixed>
     */
    private static function quiz_fact(\stdClass $row): array {
        $fact = [
            'id' => 'quizattempt-' . $row->id,
            'userid' => (int) $row->userid,
            'kind' => 'quiz',
            'type' => 'QuizFinished',
            'source' => (string) $row->course,
            'courseid' => (int) $row->courseid,
            'signal' => (string) $row->quiz,
            'occurred' => (int) $row->timefinish,
        ];
        if ($row->sumgrades !== null && $row->quizmax !== null) {
            $fact['grade'] = (float) $row->sumgrades;
            $fact['max'] = (float) $row->quizmax;
        }
        return $fact;
    }
}
