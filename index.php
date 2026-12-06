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
 * People who already have facts Hence can receive, one page at a time.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_hence\collector;

$page = optional_param('page', 0, PARAM_INT);
$perpage = 40;

$url = new moodle_url('/local/hence/index.php');
admin_externalpage_setup('local_hence');
$PAGE->set_url($url);

$total = collector::people_total();
$people = collector::people($page, $perpage);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('people', 'local_hence'));

if (!$total) {
    echo $OUTPUT->notification(get_string('nobody', 'local_hence'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->head = [
    get_string('person', 'local_hence'),
    get_string('email', 'local_hence'),
    get_string('facts', 'local_hence'),
];
$table->attributes['class'] = 'generaltable';
foreach ($people as $person) {
    $profile = new moodle_url('/user/profile.php', ['id' => $person['id']]);
    $table->data[] = [
        html_writer::link($profile, $person['fullname']),
        s($person['email']),
        (int) $person['facts'],
    ];
}
echo html_writer::table($table);
echo $OUTPUT->paging_bar($total, $page, $perpage, $url);
echo $OUTPUT->footer();
