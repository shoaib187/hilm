<?php
// Installs the approved "Option 03 — Andalusian Heritage Gold" certificate design
// into Moodle's mod_customcert (both Tafseer Al-Quran activity AND reusable Site Template)
// and generates a live test PDF to verify millimeter-perfect alignment.

define('CLI_SCRIPT', true);

require_once('D:/HilmServer/moodle/config.php');

$admin = $DB->get_record('user', ['username' => 'admin'], '*', MUST_EXIST);
\core\session\manager::set_user($admin);

$syscontext = context_system::instance();
$bgfilepath = 'D:/Hilm Project/Project/theme/hilm/pix/cert_bg_andalusian.png';
if (!file_exists($bgfilepath)) {
    throw new Exception("Background artwork missing: $bgfilepath");
}

// 1. Store cert_bg_andalusian.png in Moodle's mod_customcert system image library.
$fs = get_file_storage();
$filerecord = [
    'contextid' => $syscontext->id,
    'component' => 'mod_customcert',
    'filearea'  => 'image',
    'itemid'    => 0,
    'filepath'  => '/',
    'filename'  => 'cert_bg_andalusian.png',
];
if ($existingfile = $fs->get_file(
    $filerecord['contextid'], $filerecord['component'], $filerecord['filearea'],
    $filerecord['itemid'], $filerecord['filepath'], $filerecord['filename']
)) {
    $existingfile->delete();
}
$storedfile = $fs->create_file_from_pathname($filerecord, $bgfilepath);
echo "[OK] Uploaded cert_bg_andalusian.png to Moodle mod_customcert storage (fileid={$storedfile->get_id()})\n";

$bgdata = json_encode([
    'contextid' => $syscontext->id,
    'filearea'  => 'image',
    'itemid'    => 0,
    'filepath'  => '/',
    'filename'  => 'cert_bg_andalusian.png',
    'width'     => 297,
    'height'    => 210,
]);

// Helper: Populate any customcert templateid with the approved Andalusian Heritage Gold layout.
$applylayout = function(int $templateid) use ($DB, $bgdata) {
    $page = $DB->get_record('customcert_pages', ['templateid' => $templateid]);
    if (!$page) {
        $pageid = $DB->insert_record('customcert_pages', (object)[
            'templateid'   => $templateid,
            'width'        => 297,
            'height'       => 210,
            'leftmargin'   => 0,
            'rightmargin'  => 0,
            'sequence'     => 1,
            'timecreated'  => time(),
            'timemodified' => time(),
        ]);
    } else {
        $page->width = 297;
        $page->height = 210;
        $page->leftmargin = 0;
        $page->rightmargin = 0;
        $page->timemodified = time();
        $DB->update_record('customcert_pages', $page);
        $pageid = $page->id;
    }

    $DB->delete_records('customcert_elements', ['pageid' => $pageid]);

    $elements = [
        // 1. Full-bleed Andalusian Heritage Gold Artwork + Watermark + Corner Stars + Bismillah + Bottom Seal
        ['name' => 'Andalusian Heritage Background', 'element' => 'bgimage', 'data' => $bgdata, 'font' => null, 'fontsize' => null, 'colour' => null, 'posx' => 0, 'posy' => 0, 'width' => null, 'refpoint' => 0],
        // 2. Certificate Title
        ['name' => 'Certificate Title', 'element' => 'text', 'data' => 'Certificate of Completion', 'font' => 'freeserifb', 'fontsize' => 30, 'colour' => '#0D2448', 'posx' => 148.5, 'posy' => 39, 'width' => 250, 'refpoint' => 1],
        // 3. Lead Line
        ['name' => 'Lead Text', 'element' => 'text', 'data' => 'With gratitude to Allah, this certifies that', 'font' => 'freeserifi', 'fontsize' => 13.5, 'colour' => '#5A4B32', 'posx' => 148.5, 'posy' => 74, 'width' => 240, 'refpoint' => 1],
        // 4. Dynamic Student Full Name
        ['name' => 'Student Full Name', 'element' => 'studentname', 'data' => '', 'font' => 'freeserifb', 'fontsize' => 34, 'colour' => '#1C396E', 'posx' => 148.5, 'posy' => 86, 'width' => 250, 'refpoint' => 1],
        // 5. Requirement Text
        ['name' => 'Completion Statement', 'element' => 'text', 'data' => 'has completed all academic, attendance, and examination requirements of', 'font' => 'freeserif', 'fontsize' => 11.5, 'colour' => '#4A5A6E', 'posx' => 148.5, 'posy' => 107, 'width' => 250, 'refpoint' => 1],
        // 6. Dynamic Course Title
        ['name' => 'Course Title', 'element' => 'coursename', 'data' => '', 'font' => 'freeserifb', 'fontsize' => 20, 'colour' => '#0D2448', 'posx' => 148.5, 'posy' => 117, 'width' => 250, 'refpoint' => 1],
        // 7. Dynamic Completion Date + Verification ID Row
        ['name' => 'Date Label', 'element' => 'text', 'data' => 'COMPLETED ON', 'font' => 'freesansb', 'fontsize' => 7.5, 'colour' => '#9B7736', 'posx' => 112, 'posy' => 132, 'width' => 70, 'refpoint' => 1],
        ['name' => 'Date of Completion', 'element' => 'date', 'data' => json_encode(['dateitem' => -1, 'dateformat' => 'strftimedate']), 'font' => 'freeserifb', 'fontsize' => 10.5, 'colour' => '#0D2448', 'posx' => 112, 'posy' => 137, 'width' => 80, 'refpoint' => 1],
        ['name' => 'Verify Label', 'element' => 'text', 'data' => 'VERIFICATION ID', 'font' => 'freesansb', 'fontsize' => 7.5, 'colour' => '#9B7736', 'posx' => 185, 'posy' => 132, 'width' => 70, 'refpoint' => 1],
        ['name' => 'Verification Code', 'element' => 'code', 'data' => '', 'font' => 'freesansb', 'fontsize' => 10, 'colour' => '#0D2448', 'posx' => 185, 'posy' => 137, 'width' => 80, 'refpoint' => 1],
        // 8. Left Signature (Course Instructor)
        ['name' => 'Instructor Name', 'element' => 'text', 'data' => 'Dr. Muhammad Al-Ghazali', 'font' => 'freeserifb', 'fontsize' => 12.5, 'colour' => '#0D2448', 'posx' => 73, 'posy' => 176.5, 'width' => 90, 'refpoint' => 1],
        ['name' => 'Instructor Title', 'element' => 'text', 'data' => 'TEACHER & SCHOLAR', 'font' => 'freesans', 'fontsize' => 7.5, 'colour' => '#526277', 'posx' => 73, 'posy' => 183, 'width' => 90, 'refpoint' => 1],
        // 9. Right Signature (Director of Academics)
        ['name' => 'Director Name', 'element' => 'text', 'data' => 'Director of Academics', 'font' => 'freeserifb', 'fontsize' => 12.5, 'colour' => '#0D2448', 'posx' => 224, 'posy' => 176.5, 'width' => 90, 'refpoint' => 1],
        ['name' => 'Director Title', 'element' => 'text', 'data' => 'HILM INSTITUTE', 'font' => 'freesans', 'fontsize' => 7.5, 'colour' => '#526277', 'posx' => 224, 'posy' => 183, 'width' => 90, 'refpoint' => 1],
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
};

// 2. Apply to the live Tafseer Al-Quran Certificate activity!
$cert = $DB->get_record('customcert', ['name' => 'HILM Course Completion Certificate'], '*', MUST_EXIST);
$applylayout((int)$cert->templateid);
echo "[OK] Applied Andalusian Heritage Gold design to Tafseer Al-Quran certificate (templateid={$cert->templateid})\n";

// 3. Also save as a reusable Site-Wide Moodle Template so Admin can load it into ANY future course in 1 click!
$sitetpl = $DB->get_record('customcert_templates', ['name' => 'HILM Andalusian Heritage Gold', 'contextid' => $syscontext->id]);
if (!$sitetpl) {
    $sitetplid = $DB->insert_record('customcert_templates', (object)[
        'name'         => 'HILM Andalusian Heritage Gold',
        'contextid'    => $syscontext->id,
        'timecreated'  => time(),
        'timemodified' => time(),
    ]);
} else {
    $sitetplid = (int)$sitetpl->id;
}
$applylayout($sitetplid);
echo "[OK] Saved reusable Site-Wide Template: 'HILM Andalusian Heritage Gold' (templateid={$sitetplid})\n";

// 4. Issue a real certificate record for student1 (Maryam Siddiqui) and render the live Moodle PDF!
$student1 = $DB->get_record('user', ['username' => 'student1'], '*', MUST_EXIST);
if (!$DB->record_exists('customcert_issues', ['userid' => $student1->id, 'customcertid' => $cert->id])) {
    \mod_customcert\certificate::issue_certificate($cert->id, $student1->id);
}
$issue = $DB->get_record('customcert_issues', ['userid' => $student1->id, 'customcertid' => $cert->id], '*', MUST_EXIST);
$tplobj = new \mod_customcert\template($DB->get_record('customcert_templates', ['id' => $cert->templateid], '*', MUST_EXIST));
$pdfcontent = $tplobj->generate_pdf(false, $student1->id, true);
$outpdf = 'D:/Hilm Project/Your Working/certificate-samples/live-moodle-andalusian-cert.pdf';
file_put_contents($outpdf, $pdfcontent);
echo "[OK] Issued & generated real Moodle PDF for {$student1->firstname} {$student1->lastname} (Verify Code: {$issue->code}) -> {$outpdf} (" . strlen($pdfcontent) . " bytes)\n";

purge_all_caches();
