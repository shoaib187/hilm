<?php
// Parent Portal Monitoring Service — Strictly excludes private student notes (Section 5 & 16).
// Pulls real-time Batch, Gradebook, and mod_attendance session statistics.

namespace local_hilm_parent;

defined('MOODLE_INTERNAL') || die();

class monitor {

    /**
     * Get all Admin-approved children linked to a Parent account.
     */
    public static function get_linked_children(int $parentid): array {
        global $DB;
        return $DB->get_records_sql("
            SELECT u.id, u.firstname, u.lastname, u.email, pl.relation
              FROM {local_hilm_parent_links} pl
              JOIN {user} u ON u.id = pl.studentid
             WHERE pl.parentid = :pid AND pl.approved = 1 AND u.deleted = 0
          ORDER BY u.firstname ASC
        ", ['pid' => $parentid]);
    }

    /**
     * Get academic progress, batch info, live attendance counts (mod_attendance), and grades for a child.
     * Private student notes are intentionally NEVER queried or exposed here.
     */
    public static function get_child_summary(int $studentid): array {
        global $DB;

        $batches = $DB->get_records_sql("
            SELECT b.id AS batchid, b.groupid, b.name AS batchname, b.totalsessions, b.classdays, b.classtiming,
                   c.id AS courseid, c.fullname AS coursename,
                   t.id AS teacherid, t.firstname AS tfirst, t.lastname AS tlast
              FROM {groups_members} gm
              JOIN {local_hilm_batches} b ON b.groupid = gm.groupid
              JOIN {course} c ON c.id = b.courseid
              JOIN {user} t ON t.id = b.teacherid
             WHERE gm.userid = :sid
        ", ['sid' => $studentid]);

        $results = [];
        foreach ($batches as $b) {
            // Pull graded assignment & quiz items from Moodle gradebook.
            $grades = $DB->get_records_sql("
                SELECT gi.id, gi.itemname, gi.itemmodule, gi.grademax, gg.finalgrade, gg.feedback
                  FROM {grade_items} gi
             LEFT JOIN {grade_grades} gg ON gg.itemid = gi.id AND gg.userid = :sid
                 WHERE gi.courseid = :cid AND gi.itemmodule IN ('assign', 'quiz')
              ORDER BY gi.sortorder ASC
            ", ['sid' => $studentid, 'cid' => $b->courseid]);

            // Pull live attendance stats from mod_attendance if installed.
            $attendance = [
                'planned'   => (int)$b->totalsessions,
                'conducted' => 0,
                'attended'  => 0,
                'missed'    => 0,
                'percent'   => 0,
            ];
            if ($DB->get_manager()->table_exists('attendance_log')) {
                $logs = $DB->get_records_sql("
                    SELECT al.id, ast.acronym, ast.grade
                      FROM {attendance_log} al
                      JOIN {attendance_sessions} ases ON ases.id = al.sessionid
                      JOIN {attendance} a ON a.id = ases.attendanceid
                      JOIN {attendance_statuses} ast ON ast.id = al.statusid
                     WHERE al.studentid = :sid AND a.course = :cid
                ", ['sid' => $studentid, 'cid' => $b->courseid]);

                $conducted = count($logs);
                $attended = 0;
                foreach ($logs as $lg) {
                    if ((float)$lg->grade > 0 || in_array(strtoupper($lg->acronym), ['P', 'L'])) {
                        $attended++;
                    }
                }
                $attendance['conducted'] = $conducted;
                $attendance['attended']  = $attended;
                $attendance['missed']    = max(0, $conducted - $attended);
                $attendance['percent']   = $conducted > 0 ? round(($attended / $conducted) * 100) : 0;
            }

            $results[] = [
                'batch'      => $b,
                'grades'     => array_values($grades),
                'attendance' => $attendance,
            ];
        }

        return $results;
    }
}
