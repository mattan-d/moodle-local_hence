# Hence

Hence is the trust layer for human capability. This local plugin reads the facts Moodle already holds — submissions, grades, completions, and finished quizzes — and sends new facts to Hence after an administrator turns sending on.

The scheduled task **Send new facts to Hence** runs once every 4 hours by default, at minute 0 of 00:00, 04:00, 08:00, 12:00, 16:00 and 20:00. A manager can change that under Site administration > Server > Scheduled tasks. Moodle cron still has to run often enough to pick the task up.

## Requirements

- Moodle 4.5 or later
- GNU GPL v3 or later
- A Hence endpoint. The site is registered, and a shared secret is saved, only after sending is turned on

## Installation

1. Place this folder at `local/hence` (the repository root is the plugin root).
2. Visit Site administration > Notifications and install **Hence**.
3. Open Site administration > Plugins > Local plugins > Hence settings.
4. **Send facts to Hence** is off. Turn it on only when this site should send facts.
5. The **Hence address** is already `https://hence.today/api/evidence`. Change it only if this site should send facts somewhere else. Leave it empty to send nothing.
6. Saving the setting with sending on asks Hence for a sending secret for this site's domain and saves it. Do not commit that secret.

Until sending is on, the address is set, and Hence has issued the secret, the task does nothing and does not mark any fact as sent.

## What is sent

Each run sends at most 1,500 facts Hence has not accepted yet, 100 per request. Anything beyond that waits for the next run. Course and activity names are cut at 80 characters. A fact is sent again when its time in Moodle changes. The database returns only new or changed facts.

A fact is one of:

- `AssignmentSubmitted` — the latest submitted attempt on an assignment
- `GradeRecorded` — a mark on an activity, a manual item, a category, or the course total. A raw mark counts when Moodle has not written the final mark yet
- `ActivityCompleted` — an activity marked complete
- `CourseCompleted` — a course marked complete
- `QuizFinished` — a finished quiz attempt that is not a preview

One run keeps room for every kind, so a long queue of submissions does not block the others.

Hence does not receive the person's name, email, or Moodle user id. Each user gets one Hence id when the account is created, and that id never changes. It looks like `HNC-7K3M-9Q2P-4X8N-6B2D`. The link between the Moodle user and the Hence id stays in Moodle. A manager can turn on a user-menu link to that id under Hence settings. It is off by default.

The JSON body has `site`, `sent_at`, and `evidence`. Each evidence item has `id`, `person` (the Hence id), `source` (`Moodle`), `type`, `occurred_at`, and `metadata` (`course`, `signal`, and for a grade also `grade` and `max`).

Hence answers `{"ok": true, "accepted": N}`. Only then does the plugin remember that fact. A refused batch stays pending and is tried on the next run.

## Marketplace listing

Hence sends assignment submissions, grades and the maximum grade, activity completions, course completions, and finished quiz results to Hence (`hence.today`, or another address a manager sets). Each fact carries the course, the activity, the time, and the person's permanent Hence id. The person's name is not sent. New facts are sent every 4 hours after an administrator turns **Send facts to Hence** on. Sending is off until then, and it stops when that setting is turned off or the address is emptied.

## Privacy

The plugin stores the permanent Hence id for each Moodle user in `local_hence_person`. It also stores the id and time of each fact Hence has accepted, in `local_hence_sent`, so it is not sent again. That second table does not store a user id. When a user is deleted, those sent rows are removed with the Hence id. The facts sent to Hence carry the Hence id, the course, the activity, the time, and when there is one, the grade. They do not carry the person's name.

## Support

Issues: https://github.com/mattan-d/moodle-local_hence/issues

## License

GNU GPL v3 or later. See http://www.gnu.org/copyleft/gpl.html.
