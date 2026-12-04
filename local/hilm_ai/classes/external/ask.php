<?php
// Permission-Aware Read-Only AI External Service (Section 24).

namespace local_hilm_ai\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

class ask extends \external_api {

    public static function execute_parameters() {
        return new \external_function_parameters([
            'prompt' => new \external_value(PARAM_TEXT, 'User question'),
        ]);
    }

    /**
     * Strictly read-only, permission-scoped response builder.
     * Never performs write actions (no mark changes, payment verification, or batch assignment).
     */
    public static function execute(string $prompt): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), ['prompt' => $prompt]);
        $q = strtolower(trim($params['prompt']));
        $isauth = isloggedin() && !isguestuser();

        // Guardrail: Refuse any attempt to perform write operations via AI (Section 24).
        $blockedwrites = ['change mark', 'verify payment', 'assign batch', 'activate enrollment', 'issue refund', 'modify attendance'];
        foreach ($blockedwrites as $verb) {
            if (strpos($q, $verb) !== false) {
                return [
                    'role' => $isauth ? 'authenticated' : 'visitor',
                    'reply' => 'For security and audit integrity, the HILM AI Assistant is strictly read-only and cannot modify payments, enrollments, batches, marks, or attendance. Please use the standard Admin or Teacher workflow.',
                ];
            }
        }

        if (!$isauth) {
            // Visitor AI: Public catalog & enrollment guide only.
            $coursecount = (int)$DB->count_records_select('course', 'id > 1 AND visible = 1');
            if (strpos($q, 'enroll') !== false || strpos($q, 'payment') !== false) {
                $reply = 'Enrollment at HILM follows a structured 4-step workflow: (1) Select your course, (2) Complete online or manual payment, (3) Admin verifies payment, and (4) Admin assigns you to a teacher-led batch to activate access.';
            } else if (strpos($q, 'donat') !== false || strpos($q, 'zakat') !== false || strpos($q, 'sponsor') !== false) {
                $reply = 'You can donate without creating an account under Sponsor a Student, Zakat, Sadaqah, or General Donation via our Donations portal. All donations are kept separate from course fees.';
            } else {
                $reply = "Welcome to HILM Institute! We currently publish {$coursecount} structured batch-based courses across multiple languages. Ask me about courses, enrollment steps, or donations.";
            }
            return ['role' => 'visitor', 'reply' => $reply];
        }

        // Authenticated user context: scoped strictly to current $USER.
        $batches = $DB->get_records_sql("
            SELECT b.name, b.classdays, b.classtiming, c.fullname
              FROM {groups_members} gm
              JOIN {local_hilm_batches} b ON b.groupid = gm.groupid
              JOIN {course} c ON c.id = b.courseid
             WHERE gm.userid = :uid
        ", ['uid' => $USER->id]);

        if (!empty($batches)) {
            $first = reset($batches);
            $reply = "Assalamu Alaikum " . fullname($USER) . "! You are enrolled in " . format_string($first->fullname)
                . " ({$first->name}), scheduled on {$first->classdays} at {$first->classtiming}. Visit My Batches for live Zoom links and released recordings.";
        } else {
            $reply = "Assalamu Alaikum " . fullname($USER) . "! I can help answer questions about your courses, schedules, assignments, and exams strictly within your authorized HILM account.";
        }

        return ['role' => 'student', 'reply' => $reply];
    }

    public static function execute_returns() {
        return new \external_single_structure([
            'role'  => new \external_value(PARAM_TEXT, 'Detected context role'),
            'reply' => new \external_value(PARAM_TEXT, 'Read-only AI reply'),
        ]);
    }
}
