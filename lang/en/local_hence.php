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
 * English strings.
 *
 * @package    local_hence
 * @copyright  2026 CentricApp
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Hence';
$string['hence:view'] = 'View the Hence test record';
$string['privacy:metadata'] = 'Hence reads assignment submissions and grades that Moodle already stores. It does not keep its own copy.';

$string['testbanner'] = 'New facts are sent to Hence every 4 hours, under a permanent id. Hence does not receive the person\'s name. This page is still the whole record.';
$string['rule'] = 'A claim is believed only when there are at least two facts, they span {$a} days, and the belief is at least 0.75. One fact stays a signal. The finding is then “not yet”.';
$string['summary'] = 'What Moodle can send';
$string['peoplecount'] = 'People with facts';
$string['evidencecount'] = 'Facts';
$string['coursecount'] = 'Courses';
$string['submissioncount'] = 'Submissions';
$string['gradecount'] = 'Grades';

$string['people'] = 'People';
$string['person'] = 'Person';
$string['email'] = 'Email';
$string['facts'] = 'Facts';
$string['open'] = 'Open';
$string['nobody'] = 'No submissions or grades yet. When a learner submits work or receives a grade, they appear here.';

$string['evidence'] = 'Evidence';
$string['claims'] = 'Claims';
$string['explain'] = 'Explanation';
$string['payload'] = 'What would be exchanged with Hence';
$string['postevidence'] = 'POST /evidence';
$string['getclaims'] = 'GET /claims';
$string['getexplain'] = 'GET /explain';

$string['when'] = 'When';
$string['type'] = 'Type';
$string['source'] = 'Course';
$string['signal'] = 'Fact';
$string['belief'] = 'Belief';
$string['finding'] = 'Finding';
$string['window'] = 'Evidence window';
$string['because'] = 'Because';

$string['type_submission'] = 'Assignment submitted';
$string['type_grade'] = 'Grade recorded';
$string['signal_submission'] = 'Submitted “{$a}”';
$string['signal_grade'] = '{$a->item} · {$a->grade} / {$a->max}';

$string['claimsubmits'] = 'Submits coursework, not only a draft';
$string['claimgraded'] = 'Has graded work on record in their courses';
$string['finding_believe'] = 'Reasonable to believe the claim';
$string['finding_withhold'] = 'Not yet. There is a signal, not enough evidence';
$string['spandays'] = '{$a} days';
$string['spanoneday'] = '1 day';
$string['spannone'] = 'A single moment';
$string['inputs'] = '{$a->count} facts · {$a->courses} courses · {$a->span}';

$string['settings'] = 'Hence settings';
$string['scheduleheading'] = 'Sending';
$string['schedule_desc'] = 'The scheduled task sends new facts once every 4 hours. That is the default. Change it under Site administration > Server > Scheduled tasks. Nothing is sent until sending is turned on.';
$string['enabled'] = 'Send facts to Hence';
$string['enabled_desc'] = 'Off by default. When this is on, the scheduled task sends assignment submissions, grades and the maximum grade, activity completions, course completions, and finished quiz results to the Hence address. Each fact carries the course name, the activity name, the time, and the person\'s permanent Hence id. The person\'s name, email, and Moodle user id are not sent. Turn this off to stop sending.';
$string['endpoint'] = 'Hence address';
$string['endpoint_desc'] = 'Where new facts are posted. The suggested address is https://hence.today/api/evidence. Leave this empty to send nothing.';
$string['secret'] = 'Sending secret';
$string['secret_desc'] = 'Created automatically for this site\'s domain. It is stored here and on Hence.';
$string['showinmenu'] = 'Show My Hence id in the user menu';
$string['showinmenu_desc'] = 'Off by default. Turn it on to add a link to each person\'s Hence id in the user menu.';
$string['domain'] = 'Domain';
$string['domainid_desc'] = '{$a} is this institution\'s id on Hence. The sending secret is created for it when sending is turned on.';
$string['domain_saved'] = 'This site is registered as {$a}. The sending secret was saved automatically.';
$string['domain_waiting'] = 'Hence has not issued a sending secret for {$a} yet. The next send will try again.';
$string['domain_taken'] = 'Hence already has a sending secret for {$a}, and this site does not have that copy.';
$string['tasksend'] = 'Send new facts to Hence';
$string['sendheading'] = 'Sending to Hence';
$string['sendlast'] = 'Last accepted send: {$a}';
$string['sendnever'] = 'Nothing has been accepted yet.';
$string['sendcount'] = '{$a} facts in the last accepted send';
$string['sendpending'] = '{$a} facts waiting';
$string['sendnext'] = 'Next scheduled send: {$a}';
$string['sendnow'] = 'Send now';
$string['sendfailed'] = 'Hence did not accept the batch.';
$string['senderror_notconfigured'] = 'Hence has not issued a sending secret for this domain yet.';
$string['senderror_network'] = 'Hence could not be reached.';
$string['senderror_encode'] = 'The batch could not be encoded.';
$string['senderror_http'] = 'Hence did not accept the last batch ({$a}).';

$string['privacy:metadata:sent'] = 'The id of a fact Hence has already accepted, so it is not sent again.';
$string['privacy:metadata:sent:factid'] = 'The fact id.';
$string['privacy:metadata:sent:occurred'] = 'When the fact happened in Moodle.';
$string['privacy:metadata:hence'] = 'Facts are sent to Hence.';
$string['privacy:metadata:hence:person'] = 'The person\'s permanent Hence id. Their name is not sent.';

$string['myid'] = 'My Hence id';
$string['myid_desc'] = 'This id is yours for life. You use it later to open your Hence account. Your name is not stored in Hence.';
$string['personid'] = 'Hence id';
$string['personid_desc'] = 'Hence receives this permanent id, not the person\'s name.';
$string['privacy:metadata:person'] = 'The permanent Hence id for this user.';
$string['privacy:metadata:person:userid'] = 'The Moodle user this id belongs to. This link stays in Moodle.';
$string['privacy:metadata:person:publicid'] = 'The permanent id Hence stores instead of a name.';
$string['privacy:metadata:hence:course'] = 'The course the fact came from.';
$string['privacy:metadata:hence:signal'] = 'What happened: an assignment submission, a grade, an activity completion, a course completion, or a finished quiz.';
$string['privacy:metadata:hence:grade'] = 'The grade, when the fact has one.';
$string['privacy:metadata:hence:max'] = 'The maximum grade, when the fact has one.';
$string['privacy:metadata:hence:occurred'] = 'When the fact happened.';
$string['privacy:metadata:hence:type'] = 'The kind of fact.';
