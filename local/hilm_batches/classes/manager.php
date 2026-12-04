<?php
// Core business logic for HILM Batches, Payment-to-Batch Enrolment, and Lecture Release.

namespace local_hilm_batches;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/group/lib.php');

class manager {

    /**
     * Create a new Batch under a Moodle Course and auto-provision its isolated Moodle Group.
     *
     * @param \stdClass $data
     * @return int Batch ID
     */
    public static function create_batch(\stdClass $data): int {
        global $DB, $USER;

        $group = new \stdClass();
        $group->courseid = $data->courseid;
        $group->name = $data->name;
        $group->description = 'HILM Managed Batch (' . ($data->classdays ?? '') . ' ' . ($data->classtiming ?? '') . ')';
        $groupid = groups_create_group($group);

        $now = time();
        $record = (object)[
            'courseid'      => $data->courseid,
            'groupid'       => $groupid,
            'name'          => $data->name,
            'teacherid'     => $data->teacherid,
            'startdate'     => $data->startdate,
            'enddate'       => $data->enddate,
            'classdays'     => $data->classdays ?? '',
            'classtiming'   => $data->classtiming ?? '',
            'maxstudents'   => $data->maxstudents ?? 30,
            'totalsessions' => $data->totalsessions ?? 50,
            'status'        => $data->status ?? 'active',
            'timecreated'   => $now,
            'timemodified'  => $now,
        ];

        $batchid = $DB->insert_record('local_hilm_batches', $record);

        // Enrol main teacher into course as non-editing teacher (cannot alter official curriculum) & add to group.
        self::enrol_user_in_course($data->courseid, $data->teacherid, 'teacher');
        groups_add_member($groupid, $data->teacherid);

        self::audit($USER->id, 'batch_created', 'batch', $batchid, null, json_encode($record));
        return $batchid;
    }

    /**
     * Step 1-2 of Enrollment Workflow: Verify payment (Online auto or Manual Admin) -> Waiting for Batch Assignment.
     * Notice: Per Section 10, payment verification NEVER auto-activates course access!
     *
     * @param int $enrollmentid
     * @param int $verifierid
     */
    public static function verify_payment(int $enrollmentid, int $verifierid): void {
        global $DB;

        $enrollment = $DB->get_record('local_hilm_enrollments', ['id' => $enrollmentid], '*', MUST_EXIST);
        $old = json_encode(['paymentstatus' => $enrollment->paymentstatus, 'enrollmentstatus' => $enrollment->enrollmentstatus]);

        $enrollment->paymentstatus = 'verified';
        $enrollment->enrollmentstatus = 'waiting_batch';
        $enrollment->verifiedby = $verifierid;
        $enrollment->timemodified = time();
        $DB->update_record('local_hilm_enrollments', $enrollment);

        $new = json_encode(['paymentstatus' => 'verified', 'enrollmentstatus' => 'waiting_batch']);
        self::audit($verifierid, 'payment_verified', 'enrollment', $enrollmentid, $old, $new);
    }

    /**
     * Step 3 of Enrollment Workflow: Admin assigns verified student to a Batch -> Activates Moodle course access.
     *
     * @param int $enrollmentid
     * @param int $batchid
     * @param int $adminid
     */
    public static function assign_batch_and_activate(int $enrollmentid, int $batchid, int $adminid): void {
        global $DB;

        $enrollment = $DB->get_record('local_hilm_enrollments', ['id' => $enrollmentid], '*', MUST_EXIST);
        $batch = $DB->get_record('local_hilm_batches', ['id' => $batchid], '*', MUST_EXIST);

        if ($enrollment->paymentstatus !== 'verified') {
            throw new \moodle_exception('paymentnotverified', 'local_hilm_batches');
        }

        $old = json_encode(['batchid' => $enrollment->batchid, 'enrollmentstatus' => $enrollment->enrollmentstatus]);

        $enrollment->batchid = $batchid;
        $enrollment->enrollmentstatus = 'active';
        $enrollment->timemodified = time();
        $DB->update_record('local_hilm_enrollments', $enrollment);

        // Activate Moodle manual enrolment and assign student into the Batch's Moodle Group.
        self::enrol_user_in_course($batch->courseid, $enrollment->userid, 'student');
        groups_add_member($batch->groupid, $enrollment->userid);

        $new = json_encode(['batchid' => $batchid, 'enrollmentstatus' => 'active']);
        self::audit($adminid, 'batch_assigned_and_activated', 'enrollment', $enrollmentid, $old, $new);
    }

    /**
     * Section 15: Toggle recorded lecture release explicitly at Batch level.
     *
     * @param int $batchid
     * @param int $cmid
     * @param bool $release
     * @param int $adminid
     */
    public static function set_lecture_release(int $batchid, int $cmid, bool $release, int $adminid): void {
        global $DB;

        $existing = $DB->get_record('local_hilm_lecture_releases', ['batchid' => $batchid, 'cmid' => $cmid]);
        $now = time();

        if ($existing) {
            $old = $existing->released ? 'released' : 'locked';
            $existing->released = $release ? 1 : 0;
            $existing->releasedby = $adminid;
            $existing->timereleased = $release ? $now : null;
            $DB->update_record('local_hilm_lecture_releases', $existing);
            $id = $existing->id;
        } else {
            $old = 'locked';
            $id = $DB->insert_record('local_hilm_lecture_releases', (object)[
                'batchid' => $batchid,
                'cmid' => $cmid,
                'lecturenumber' => 1,
                'released' => $release ? 1 : 0,
                'releasedby' => $adminid,
                'timereleased' => $release ? $now : null,
            ]);
        }

        self::sync_moodle_group_availability($cmid);
        self::audit($adminid, $release ? 'lecture_released' : 'lecture_locked', 'lecture_release', $id, $old, $release ? 'released' : 'locked');
    }

    /**
     * Synchronizes Moodle availability JSON on a recorded lecture module so ONLY released batches can view it.
     *
     * @param int $cmid
     */
    protected static function sync_moodle_group_availability(int $cmid): void {
        global $DB;

        $sql = "SELECT b.groupid
                  FROM {local_hilm_lecture_releases} lr
                  JOIN {local_hilm_batches} b ON b.id = lr.batchid
                 WHERE lr.cmid = :cmid AND lr.released = 1";
        $groupids = $DB->get_fieldset_sql($sql, ['cmid' => $cmid]);

        if (empty($groupids)) {
            // Lock lecture for all students until Admin releases it to at least one batch.
            $availability = json_encode(['op' => '&', 'c' => [['type' => 'group', 'id' => 0]], 'showc' => [false]]);
        } else {
            $conditions = array_map(fn($gid) => ['type' => 'group', 'id' => (int)$gid], $groupids);
            $availability = json_encode(['op' => '|', 'c' => $conditions, 'show' => false]);
        }

        $DB->set_field('course_modules', 'availability', $availability, ['id' => $cmid]);
        rebuild_course_cache($DB->get_field('course_modules', 'course', ['id' => $cmid]), true);
    }

    /**
     * Enrols a user into a Moodle course via enrol_manual with the specified role shortname.
     */
    protected static function enrol_user_in_course(int $courseid, int $userid, string $roleshortname): void {
        global $DB;

        $enrol = enrol_get_plugin('manual');
        $instance = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'manual']);
        if (!$enrol || !$instance) {
            return;
        }
        $role = $DB->get_record('role', ['shortname' => $roleshortname]);
        if ($role) {
            $enrol->enrol_user($instance, $userid, $role->id);
        }
    }

    /**
     * Writes an immutable institutional audit log entry (Section 25).
     */
    public static function audit(int $actorid, string $action, string $entitytype, int $entityid, ?string $old, ?string $new): void {
        global $DB;
        $DB->insert_record('local_hilm_audit_log', (object)[
            'actorid'     => $actorid,
            'action'      => $action,
            'entitytype'  => $entitytype,
            'entityid'    => $entityid,
            'oldvalue'    => $old,
            'newvalue'    => $new,
            'timecreated' => time(),
        ]);
    }
}
