<?php
// HILM Institute Moodle CLI Seeder
// Seeds theme_hilm settings, sample courses, Teacher/Student/Parent test accounts,
// active & pending batch enrollments, parent-student links, and sample donations.

define('CLI_SCRIPT', true);

$moodleconfig = file_exists('D:/HilmServer/moodle/config.php')
    ? 'D:/HilmServer/moodle/config.php'
    : (file_exists('/var/www/html/config.php') ? '/var/www/html/config.php' : __DIR__ . '/../config.php');

require_once($moodleconfig);
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/group/lib.php');

echo "=== HILM Institute Moodle Demo Seeder ===\n";

set_config('theme', 'hilm');
set_config('enablecompletion', 1);
set_config('enableavailability', 1);
set_config('enabled', 1, 'local_hilm_ai');

$adminuser = $DB->get_record('user', ['username' => 'admin'], '*', MUST_EXIST);
\core\session\manager::set_user($adminuser);

// 1. Seed sample HILM Courses.
$samplecourses = [
    [
        'fullname'  => 'Tafseer Al-Quran — Comprehensive Study',
        'shortname' => 'TAFSEER-101',
        'summary'   => 'A structured, teacher-led classical Tafseer cohort exploring Surah Al-Fatihah through Juz Amma with live weekly Q&A and batch-paced recordings.',
    ],
    [
        'fullname'  => 'Classical Arabic & Quranic Grammar (Nahw & Sarf)',
        'shortname' => 'ARABIC-201',
        'summary'   => 'Master Quranic Arabic morphology and syntax in small live teacher-led batches with graded weekly exercises and auto-marked MCQ milestones.',
    ],
    [
        'fullname'  => 'Hadith Sciences & Mustalah Al-Hadith',
        'shortname' => 'HADITH-102',
        'summary'   => 'Structured introduction to the methodology of Hadith authentication, chains of narration, and forty foundational prophetic traditions.',
    ],
    [
        'fullname'  => 'Islamic Ethics, Adab & Prophetic Hilm',
        'shortname' => 'ADAB-105',
        'summary'   => 'Cultivating character, patience, and spiritual excellence through weekly live mentorship circles and reflection assignments.',
    ],
];

$categoryid = $DB->get_field('course_categories', 'id', ['parent' => 0], IGNORE_MULTIPLE) ?: 1;
$courses = [];

foreach ($samplecourses as $c) {
    $existing = $DB->get_record('course', ['shortname' => $c['shortname']]);
    if (!$existing) {
        $course = (object)[
            'fullname'  => $c['fullname'],
            'shortname' => $c['shortname'],
            'category'  => $categoryid,
            'summary'   => $c['summary'],
            'summaryformat' => FORMAT_HTML,
            'format'    => 'topics',
            'groupmode' => SEPARATEGROUPS,
            'groupmodeforce' => 1,
            'enablecompletion' => 1,
            'visible'   => 1,
            'startdate' => time(),
        ];
        $existing = create_course($course);
        echo "[OK] Created course: {$c['fullname']}\n";
    }
    $courses[$c['shortname']] = $existing;
}

// 2. Helper to create/fetch demo users cleanly.
$createuser = function(string $username, string $password, string $firstname, string $lastname, string $email) use ($DB, $CFG) {
    $u = $DB->get_record('user', ['username' => $username, 'deleted' => 0]);
    if ($u) {
        return $u;
    }
    $new = (object)[
        'auth'        => 'manual',
        'confirmed'   => 1,
        'mnethostid'  => $CFG->mnet_localhost_id,
        'username'    => $username,
        'password'    => $password,
        'firstname'   => $firstname,
        'lastname'    => $lastname,
        'email'       => $email,
        'city'        => 'Lahore',
        'country'     => 'PK',
        'lang'        => 'en',
    ];
    $id = user_create_user($new, true, false);
    echo "[OK] Created user: {$username} ({$firstname} {$lastname})\n";
    return $DB->get_record('user', ['id' => $id], '*', MUST_EXIST);
};

$teacher1 = $createuser('teacher1', 'HilmTeacher@2026!', 'Dr. Muhammad', 'Al-Ghazali', 'teacher1@hilminstitute.org');
$student1 = $createuser('student1', 'HilmStudent@2026!', 'Maryam', 'Siddiqui', 'student1@hilminstitute.org');
$student2 = $createuser('student2', 'HilmStudent@2026!', 'Ahmed', 'Hassan', 'student2@hilminstitute.org');
$parent1  = $createuser('parent1',  'HilmParent@2026!',  'Aisha', 'Rahman', 'parent1@hilminstitute.org');

// 3. Create Batch Sep 2026 under Tafseer Al-Quran if not present.
$tafseer = $courses['TAFSEER-101'];
$arabic  = $courses['ARABIC-201'];

$batch1 = $DB->get_record('local_hilm_batches', ['courseid' => $tafseer->id, 'name' => 'Batch Sep 2026']);
if (!$batch1) {
    $batchid = \local_hilm_batches\manager::create_batch((object)[
        'courseid'      => $tafseer->id,
        'name'          => 'Batch Sep 2026',
        'teacherid'     => $teacher1->id,
        'startdate'     => time(),
        'enddate'       => time() + (120 * 86400),
        'classdays'     => 'Mon, Wed, Fri',
        'classtiming'   => '19:00 - 20:30 UTC',
        'maxstudents'   => 30,
        'totalsessions' => 50,
        'status'        => 'active',
    ]);
    $batch1 = $DB->get_record('local_hilm_batches', ['id' => $batchid], '*', MUST_EXIST);
    echo "[OK] Created Batch Sep 2026 for Tafseer Al-Quran (Teacher: Dr. Muhammad Al-Ghazali)\n";
}

$batch2 = $DB->get_record('local_hilm_batches', ['courseid' => $arabic->id, 'name' => 'Batch Oct 2026']);
if (!$batch2) {
    $batchid2 = \local_hilm_batches\manager::create_batch((object)[
        'courseid'      => $arabic->id,
        'name'          => 'Batch Oct 2026',
        'teacherid'     => $teacher1->id,
        'startdate'     => time() + (14 * 86400),
        'enddate'       => time() + (135 * 86400),
        'classdays'     => 'Tue, Thu',
        'classtiming'   => '18:00 - 19:30 UTC',
        'maxstudents'   => 25,
        'totalsessions' => 40,
        'status'        => 'upcoming',
    ]);
    $batch2 = $DB->get_record('local_hilm_batches', ['id' => $batchid2], '*', MUST_EXIST);
    echo "[OK] Created Batch Oct 2026 for Classical Arabic\n";
}

// 4. Enroll student1 into Batch Sep 2026 via the official HILM Payment -> Verify -> Batch Activation flow.
if (!$DB->record_exists('local_hilm_enrollments', ['userid' => $student1->id, 'courseid' => $tafseer->id])) {
    $eid1 = $DB->insert_record('local_hilm_enrollments', (object)[
        'userid'           => $student1->id,
        'courseid'         => $tafseer->id,
        'paymentmethod'    => 'online',
        'amount'           => 180.00,
        'currency'         => 'USD',
        'paymentref'       => 'PAY-2026-001',
        'paymentstatus'    => 'pending',
        'enrollmentstatus' => 'pending_payment',
        'timecreated'      => time() - 86400,
        'timemodified'     => time() - 86400,
    ]);
    \local_hilm_batches\manager::verify_payment($eid1, $adminuser->id);
    \local_hilm_batches\manager::assign_batch_and_activate($eid1, $batch1->id, $adminuser->id);
    echo "[OK] Activated student1 (Maryam Siddiqui) in Batch Sep 2026\n";
}

// 5. Seed two pending queue enrollments for student2 so Admin can test Verify & Assign live!
if (!$DB->record_exists('local_hilm_enrollments', ['userid' => $student2->id, 'courseid' => $tafseer->id])) {
    $DB->insert_record('local_hilm_enrollments', (object)[
        'userid'           => $student2->id,
        'courseid'         => $tafseer->id,
        'paymentmethod'    => 'online',
        'amount'           => 180.00,
        'currency'         => 'USD',
        'paymentref'       => 'PAY-2026-002',
        'paymentstatus'    => 'verified',
        'enrollmentstatus' => 'waiting_batch',
        'verifiedby'       => $adminuser->id,
        'timecreated'      => time() - 3600,
        'timemodified'     => time() - 3600,
    ]);
    echo "[OK] Queued student2 (Waiting for Batch Assignment) in Tafseer Al-Quran\n";
}

if (!$DB->record_exists('local_hilm_enrollments', ['userid' => $student2->id, 'courseid' => $arabic->id])) {
    $DB->insert_record('local_hilm_enrollments', (object)[
        'userid'           => $student2->id,
        'courseid'         => $arabic->id,
        'paymentmethod'    => 'bank_transfer',
        'amount'           => 140.00,
        'currency'         => 'USD',
        'paymentref'       => 'BANK-REF-8841',
        'paymentstatus'    => 'pending',
        'enrollmentstatus' => 'pending_payment',
        'timecreated'      => time() - 1800,
        'timemodified'     => time() - 1800,
    ]);
    echo "[OK] Queued student2 (Pending Manual Payment Verification) in Classical Arabic\n";
}

// 6. Seed Admin-approved Parent <-> Student relationship (parent1 -> student1).
if (!$DB->record_exists('local_hilm_parent_links', ['parentid' => $parent1->id, 'studentid' => $student1->id])) {
    $DB->insert_record('local_hilm_parent_links', (object)[
        'parentid'    => $parent1->id,
        'studentid'   => $student1->id,
        'relation'    => 'Mother',
        'approved'    => 1,
        'approvedby'  => $adminuser->id,
        'timecreated' => time(),
    ]);
    echo "[OK] Linked parent1 (Aisha Rahman) -> student1 (Maryam Siddiqui)\n";
}

// 7. Seed a sample donation in local_hilm_donations.
if (!$DB->record_exists('local_hilm_donations', ['txnid' => 'HILM-DON-DEMO0001'])) {
    $DB->insert_record('local_hilm_donations', (object)[
        'txnid'       => 'HILM-DON-DEMO0001',
        'category'    => 'sponsor_student',
        'donorname'   => 'Omar Al-Farooq',
        'donoremail'  => 'omar@example.com',
        'amount'      => 180.00,
        'currency'    => 'USD',
        'studentnote' => 'General scholarship fund for Tafseer batch',
        'status'      => 'completed',
        'timecreated' => time() - 7200,
    ]);
    echo "[OK] Seeded sample donation receipt\n";
}

// 8. Seed sample Recorded Lectures inside Tafseer Al-Quran (2 Released, 2 Locked) for Batch Sep 2026.
require_once($CFG->dirroot . '/course/modlib.php');
$modinfo = get_fast_modinfo($tafseer);
if (count($modinfo->get_cms()) < 3) {
    $pagemod = $DB->get_record('modules', ['name' => 'page'], '*', MUST_EXIST);
    $lectures = [
        ['Lecture 01: Introduction to Classical Tafseer Methodology', true],
        ['Lecture 02: Tafseer of Surah Al-Fatihah (Part 1)', true],
        ['Lecture 03: Tafseer of Surah Al-Fatihah (Part 2)', false],
        ['Lecture 04: Makki & Madani Revelation Contexts', false],
    ];
    foreach ($lectures as $lec) {
        $m = new stdClass();
        $m->modulename = 'page';
        $m->module = $pagemod->id;
        $m->course = $tafseer->id;
        $m->section = 1;
        $m->visible = 1;
        $m->visibleoncoursepage = 1;
        $m->name = $lec[0];
        $m->intro = '<p>Recorded lecture session for Tafseer Al-Quran cohort.</p>';
        $m->introformat = FORMAT_HTML;
        $m->content = '<p>Embedded lecture recording and scholarly summary notes.</p>';
        $m->contentformat = FORMAT_HTML;
        $m->display = 5;
        $m->printintro = 1;
        $m->printlastmodified = 0;
        $m->cmidnumber = '';
        $created = add_moduleinfo($m, $tafseer);
        \local_hilm_batches\manager::set_lecture_release($batch1->id, $created->coursemodule, $lec[1], $adminuser->id);
        echo "[OK] Seeded lecture: {$lec[0]} (" . ($lec[1] ? 'Released' : 'Locked') . ")\n";
    }
}

purge_all_caches();
echo "[DONE] All HILM demo accounts, batches, enrollments, and parent links are ready!\n";
