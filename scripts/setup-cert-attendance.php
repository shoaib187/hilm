<?php
// Configures mod_customcert (HILM Branded Completion Certificate) and mod_attendance
// (Teacher-markable Batch Attendance) inside Tafseer Al-Quran (TAFSEER-101).

define('CLI_SCRIPT', true);

require_once('D:/HilmServer/moodle/config.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/lib/completionlib.php');

$admin = $DB->get_record('user', ['username' => 'admin'], '*', MUST_EXIST);
\core\session\manager::set_user($admin);

$course = $DB->get_record('course', ['shortname' => 'TAFSEER-101'], '*', MUST_EXIST);
$batch  = $DB->get_record('local_hilm_batches', ['courseid' => $course->id, 'name' => 'Batch Sep 2026'], '*', MUST_EXIST);

echo "=== Configuring HILM Certificate & Attendance Modules ===\n";

// 1. Enable public verification of certificates site-wide.
set_config('verifyallcertificates', 1, 'customcert');

// 2. Ensure non-editing teacher role can take & manage attendance and send Zoom invitations.
$teacherrole = $DB->get_record('role', ['shortname' => 'teacher']);
$syscontext  = context_system::instance();
if ($teacherrole) {
    $teachercaps = [
        'mod/attendance:takeattendances',
        'mod/attendance:changeattendances',
        'mod/attendance:manageattendances',
        'mod/attendance:viewreports',
        'mod/attendance:addinstance',
        'mod/zoom:addinstance',
        'mod/customcert:viewreport',
    ];
    foreach ($teachercaps as $cap) {
        if ($DB->record_exists('capabilities', ['name' => $cap])) {
            assign_capability($cap, CAP_ALLOW, $teacherrole->id, $syscontext->id, true);
        }
    }
    echo "[OK] Granted Teacher role Attendance & Zoom hosting capabilities.\n";
}

// 3. Add Attendance activity (mod_attendance) to Tafseer Al-Quran if not yet present.
$attmod = $DB->get_record('modules', ['name' => 'attendance'], '*', MUST_EXIST);
$existingatt = $DB->get_record('attendance', ['course' => $course->id]);

if (!$existingatt) {
    $m = new stdClass();
    $m->modulename = 'attendance';
    $m->module = $attmod->id;
    $m->course = $course->id;
    $m->section = 0;
    $m->visible = 1;
    $m->visibleoncoursepage = 1;
    $m->groupmode = SEPARATEGROUPS;
    $m->name = 'Live Class Attendance (Batch Tracker)';
    $m->intro = '<p>Teachers mark Present, Late, Excused, or Absent for every live Zoom session. Parents &amp; Students view real-time percentages.</p>';
    $m->introformat = FORMAT_HTML;
    $m->grade = 100;
    $m->cmidnumber = '';
    $createdatt = add_moduleinfo($m, $course);
    $existingatt = $DB->get_record('attendance', ['id' => $createdatt->instance], '*', MUST_EXIST);
    echo "[OK] Added Attendance activity (cmid={$createdatt->coursemodule}) to {$course->fullname}\n";

    // Seed 3 initial live class sessions for Batch Sep 2026 so Teacher can mark attendance immediately!
    $now = time();
    $sessions = [
        [$now - (4 * 86400), 5400, 'Session 01: Introduction to Classical Tafseer'],
        [$now - (2 * 86400), 5400, 'Session 02: Tafseer of Surah Al-Fatihah (Part 1)'],
        [$now + (1 * 86400), 5400, 'Session 03: Tafseer of Surah Al-Fatihah (Part 2)'],
    ];
    foreach ($sessions as $s) {
        $DB->insert_record('attendance_sessions', (object)[
            'attendanceid'    => $existingatt->id,
            'groupid'         => $batch->groupid,
            'sessdate'        => $s[0],
            'duration'        => $s[1],
            'lasttaken'       => 0,
            'lasttakenby'     => 0,
            'timemodified'    => $now,
            'description'     => '<p>' . $s[2] . '</p>',
            'descriptionformat' => FORMAT_HTML,
            'studentscanmark' => 0,
            'allowupdatestatus' => 0,
            'autoassignstatus' => 0,
            'studentpassword' => '',
            'subnet'          => '',
            'automark'        => 0,
            'automarkcompleted' => 0,
            'statusset'       => 0,
            'absenteereport'  => 1,
            'preventsharedip' => 0,
            'preventsharediptime' => 0,
            'caleventid'      => 0,
            'calendarevent'   => 1,
            'includeqrcode'   => 0,
            'rotateqrcode'    => 0,
            'rotateqrcodesecret' => '',
            'automarkcmid'    => 0,
        ]);
    }
    echo "[OK] Created 3 live class sessions in Attendance for Batch Sep 2026.\n";
} else {
    echo "[OK] Attendance activity already exists in {$course->fullname}.\n";
}

// 4. Add HILM Branded Course Completion Certificate (mod_customcert) to Tafseer Al-Quran!
$certmod = $DB->get_record('modules', ['name' => 'customcert'], '*', MUST_EXIST);
$existingcert = $DB->get_record('customcert', ['course' => $course->id]);

if (!$existingcert) {
    $mc = new stdClass();
    $mc->modulename = 'customcert';
    $mc->module = $certmod->id;
    $mc->course = $course->id;
    $mc->section = 1;
    $mc->visible = 1;
    $mc->visibleoncoursepage = 1;
    $mc->name = 'HILM Course Completion Certificate';
    $mc->intro = '<p>Official verifiable HILM Institute completion certificate containing your full name, course title, completion date, and verification code.</p>';
    $mc->introformat = FORMAT_HTML;
    $mc->emailstudents = 1;
    $mc->emailteachers = 0;
    $mc->emailothers = '';
    $mc->verifyany = 1;
    $mc->requiredtime = 0;
    $mc->protection = '';
    $mc->deliveryoption = 'I';
    $mc->cmidnumber = '';
    $createdcert = add_moduleinfo($mc, $course);
    $existingcert = $DB->get_record('customcert', ['id' => $createdcert->instance], '*', MUST_EXIST);
    echo "[OK] Added Custom Certificate activity (cmid={$createdcert->coursemodule}) to {$course->fullname}\n";

    // Build gorgeous Landscape A4 (297mm x 210mm) HILM Gold & Navy Certificate Design!
    $templateid = $existingcert->templateid;
    $page = $DB->get_record('customcert_pages', ['templateid' => $templateid]);
    if (!$page) {
        $pageid = $DB->insert_record('customcert_pages', (object)[
            'templateid'   => $templateid,
            'width'        => 297,
            'height'       => 210,
            'leftmargin'   => 10,
            'rightmargin'  => 10,
            'sequence'     => 1,
            'timecreated'  => time(),
            'timemodified' => time(),
        ]);
    } else {
        $page->width = 297;
        $page->height = 210;
        $page->leftmargin = 10;
        $page->rightmargin = 10;
        $DB->update_record('customcert_pages', $page);
        $pageid = $page->id;
    }

    // Clear default empty elements and populate the branded HILM layout.
    $DB->delete_records('customcert_elements', ['pageid' => $pageid]);

    $elements = [
        // Gold Outer Border (width=4mm)
        ['name' => 'Gold Outer Frame',    'element' => 'border',      'data' => '4',   'font' => null, 'fontsize' => null, 'colour' => '#C6A15B', 'posx' => 0,   'posy' => 0,   'width' => null, 'refpoint' => 0],
        // Institute Title
        ['name' => 'Institute Header',    'element' => 'text',        'data' => 'HILM INSTITUTE — STRUCTURED LEARNING MANAGEMENT SYSTEM', 'font' => 'freeserifb', 'fontsize' => 13, 'colour' => '#C6A15B', 'posx' => 148, 'posy' => 24,  'width' => 260,  'refpoint' => 1],
        // Certificate Title
        ['name' => 'Certificate Heading', 'element' => 'text',        'data' => 'Certificate of Course Completion', 'font' => 'freeserifb', 'fontsize' => 30, 'colour' => '#0D2448', 'posx' => 148, 'posy' => 42,  'width' => 260,  'refpoint' => 1],
        // Subtitle
        ['name' => 'Certify Lead',        'element' => 'text',        'data' => 'This is to proudly certify that', 'font' => 'freeserifi', 'fontsize' => 14, 'colour' => '#526277', 'posx' => 148, 'posy' => 68,  'width' => 240,  'refpoint' => 1],
        // Dynamic Student Name
        ['name' => 'Student Full Name',   'element' => 'studentname', 'data' => '',    'font' => 'freeserifb', 'fontsize' => 28, 'colour' => '#1C396E', 'posx' => 148, 'posy' => 84,  'width' => 250,  'refpoint' => 1],
        // Course Lead
        ['name' => 'Completion Text',     'element' => 'text',        'data' => 'has successfully completed all batch requirements for the course', 'font' => 'freeserif',  'fontsize' => 13, 'colour' => '#526277', 'posx' => 148, 'posy' => 108, 'width' => 250,  'refpoint' => 1],
        // Dynamic Course Title
        ['name' => 'Course Title',        'element' => 'coursename',  'data' => '',    'font' => 'freeserifb', 'fontsize' => 20, 'colour' => '#0D2448', 'posx' => 148, 'posy' => 122, 'width' => 260,  'refpoint' => 1],
        // Dynamic Issue / Completion Date
        ['name' => 'Date Issued',         'element' => 'date',        'data' => json_encode(['dateitem' => -1, 'dateformat' => '%d %B %Y']), 'font' => 'freeserif', 'fontsize' => 12, 'colour' => '#102136', 'posx' => 65,  'posy' => 162, 'width' => 90,   'refpoint' => 1],
        // Date Label
        ['name' => 'Date Label',          'element' => 'text',        'data' => 'Date of Completion', 'font' => 'freeserif', 'fontsize' => 10, 'colour' => '#526277', 'posx' => 65,  'posy' => 172, 'width' => 90,   'refpoint' => 1],
        // Dynamic Verification Code
        ['name' => 'Verification Code',   'element' => 'code',        'data' => '',    'font' => 'freesans',   'fontsize' => 11, 'colour' => '#1C396E', 'posx' => 148, 'posy' => 162, 'width' => 90,   'refpoint' => 1],
        // Verification Label
        ['name' => 'Verify Label',        'element' => 'text',        'data' => 'Certificate Verification ID', 'font' => 'freeserif', 'fontsize' => 10, 'colour' => '#526277', 'posx' => 148, 'posy' => 172, 'width' => 100,  'refpoint' => 1],
        // Signature Line
        ['name' => 'Signature Name',      'element' => 'text',        'data' => 'Dr. Muhammad Al-Ghazali', 'font' => 'freeserifb', 'fontsize' => 12, 'colour' => '#0D2448', 'posx' => 232, 'posy' => 162, 'width' => 100,  'refpoint' => 1],
        ['name' => 'Signature Title',     'element' => 'text',        'data' => 'Academic Dean · Hilm Institute', 'font' => 'freeserif', 'fontsize' => 10, 'colour' => '#526277', 'posx' => 232, 'posy' => 172, 'width' => 100,  'refpoint' => 1],
    ];

    $seq = 1;
    foreach ($elements as $el) {
        $DB->insert_record('customcert_elements', (object)[
            'pageid'       => $pageid,
            'name'         => $el['name'],
            'element'      => $el['element'],
            'data'         => $el['data'],
            'font'         => $el['font'],
            'fontsize'     => $el['fontsize'],
            'colour'       => $el['colour'],
            'posx'         => $el['posx'],
            'posy'         => $el['posy'],
            'width'        => $el['width'],
            'refpoint'     => $el['refpoint'],
            'alignment'    => 'C',
            'sequence'     => $seq++,
            'timecreated'  => time(),
            'timemodified' => time(),
        ]);
    }
    echo "[OK] Built branded HILM Landscape A4 Certificate template (Gold Frame, Student Name, Course Title, Date, Verification Code, Signature).\n";
} else {
    echo "[OK] Custom Certificate activity already exists in {$course->fullname}.\n";
}

purge_all_caches();
echo "[DONE] Certificate & Attendance setup complete!\n";
