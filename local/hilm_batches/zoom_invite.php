<?php
// Zoom Live Class Scheduler & Batch / Individual Active Student Invitation Console.

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php')) ? $_SERVER['DOCUMENT_ROOT'] . '/config.php' : __DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();

$isadmin = is_siteadmin();
$isteacherofbatch = $DB->record_exists('local_hilm_batches', ['teacherid' => $USER->id]);
if (!$isadmin && !$isteacherofbatch && !has_capability('local/hilm_batches:invitezoom', $context)) {
    throw new required_capability_exception($context, 'local/hilm_batches:invitezoom', 'nopermissions', '');
}

$PAGE->set_url(new moodle_url('/local/hilm_batches/zoom_invite.php'));
$PAGE->set_context($context);
$PAGE->set_title('Zoom Live Classes & Student Invitations');
$PAGE->set_heading('Zoom Live Classes & Invitations');

// Fetch batches this teacher/admin manages, including count of ACTIVE students per batch.
$batchsql = "
    SELECT b.*, c.fullname AS coursename,
           (SELECT COUNT(DISTINCT e.userid)
              FROM {local_hilm_enrollments} e
              JOIN {user} u ON u.id = e.userid
             WHERE e.batchid = b.id
               AND e.enrollmentstatus = 'active'
               AND u.deleted = 0
               AND u.suspended = 0) AS activecount
      FROM {local_hilm_batches} b
      JOIN {course} c ON c.id = b.courseid
     " . ($isadmin ? "" : "WHERE b.teacherid = :tid") . "
  ORDER BY b.status ASC, b.timecreated DESC
";
$batches = $DB->get_records_sql($batchsql, $isadmin ? [] : ['tid' => $USER->id]);

// Fetch ONLY ACTIVE enrolled students (enrollmentstatus = 'active', not deleted, not suspended).
$studentsql = "
    SELECT DISTINCT u.id, u.firstname, u.lastname, u.email,
           b.id AS batchid, b.name AS batchname, c.fullname AS coursename
      FROM {local_hilm_enrollments} e
      JOIN {local_hilm_batches} b ON b.id = e.batchid
      JOIN {course} c ON c.id = b.courseid
      JOIN {user} u ON u.id = e.userid
     WHERE e.enrollmentstatus = 'active'
       AND u.deleted = 0
       AND u.suspended = 0
       AND u.id <> b.teacherid
       " . ($isadmin ? "" : "AND b.teacherid = :tid") . "
  ORDER BY b.name ASC, u.firstname ASC, u.lastname ASC
";
$activestudents = $DB->get_records_sql($studentsql, $isadmin ? [] : ['tid' => $USER->id]);

// Handle Zoom Invitation Submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey()) {
    $targettype = required_param('targettype', PARAM_ALPHA); // 'batch' or 'individual'
    $batchid    = optional_param('batchid', 0, PARAM_INT);
    $studentids = optional_param_array('studentids', [], PARAM_INT);
    $topic      = trim(required_param('topic', PARAM_TEXT));
    $startstr   = required_param('starttime', PARAM_TEXT);
    $duration   = max(15, optional_param('duration', 60, PARAM_INT));
    $joinurl    = trim(required_param('joinurl', PARAM_URL));
    $meetingid  = trim(optional_param('meetingid', '', PARAM_TEXT));
    $passcode   = trim(optional_param('passcode', '', PARAM_TEXT));
    $notes      = trim(optional_param('notes', '', PARAM_TEXT));

    $starttime = strtotime($startstr) ?: (time() + 3600);
    $recipientids = [];
    $courseid = 1;

    if ($targettype === 'batch') {
        if (!$batchid || !isset($batches[$batchid])) {
            redirect($PAGE->url, 'Please select a specific batch from the dropdown.', null, \core\output\notification::NOTIFY_WARNING);
        }
        $b = $batches[$batchid];
        $courseid = (int)$b->courseid;
        // Invite ONLY ACTIVE students in the selected batch.
        $members = $DB->get_fieldset_sql("
            SELECT DISTINCT e.userid
              FROM {local_hilm_enrollments} e
              JOIN {user} u ON u.id = e.userid
             WHERE e.batchid = :bid
               AND e.enrollmentstatus = 'active'
               AND u.deleted = 0
               AND u.suspended = 0
               AND u.id <> :tid
        ", ['bid' => $b->id, 'tid' => $b->teacherid]);
        $recipientids = array_map('intval', $members);
    } else {
        $targettype = 'individual';
        // Restrict strictly to valid active student IDs loaded for this teacher/admin.
        $allowedids = array_keys($activestudents);
        $recipientids = array_values(array_intersect(array_map('intval', $studentids), $allowedids));
        if (!empty($recipientids)) {
            $firstst = $activestudents[$recipientids[0]];
            $batchid = (int)$firstst->batchid;
            if (isset($batches[$batchid])) {
                $courseid = (int)$batches[$batchid]->courseid;
            }
        }
    }

    if (empty($recipientids)) {
        redirect($PAGE->url, 'No active students found for the selected batch or selection. Please ensure students have an Active batch enrollment.', null, \core\output\notification::NOTIFY_WARNING);
    }

    $now = time();
    $inviteid = $DB->insert_record('local_hilm_zoom_invites', (object)[
        'teacherid'   => $USER->id,
        'courseid'    => $courseid,
        'batchid'     => ($targettype === 'batch') ? $batchid : null,
        'targettype'  => $targettype,
        'topic'       => $topic,
        'starttime'   => $starttime,
        'duration'    => $duration,
        'joinurl'     => $joinurl,
        'meetingid'   => $meetingid,
        'passcode'    => $passcode,
        'notes'       => $notes,
        'timecreated' => $now,
    ]);

    $sentcount = 0;
    $formattedtime = userdate($starttime, '%A, %d %B %Y at %H:%M');
    foreach ($recipientids as $uid) {
        $recipient = $DB->get_record('user', ['id' => $uid, 'deleted' => 0, 'suspended' => 0]);
        if (!$recipient) {
            continue;
        }
        $DB->insert_record('local_hilm_zoom_invite_users', (object)[
            'inviteid'    => $inviteid,
            'userid'      => $uid,
            'notified'    => 1,
            'timecreated' => $now,
        ]);

        $eventdata = new \core\message\message();
        $eventdata->component         = 'local_hilm_batches';
        $eventdata->name              = 'zoom_invitation';
        $eventdata->userfrom          = $USER;
        $eventdata->userto            = $recipient;
        $eventdata->subject           = 'Zoom Live Class Invitation: ' . $topic;
        $eventdata->fullmessage       = "Assalamu Alaikum {$recipient->firstname},\n\n"
            . "You are invited by " . fullname($USER) . " to join a Zoom Live Class:\n"
            . "Topic: {$topic}\n"
            . "When: {$formattedtime} ({$duration} mins)\n"
            . "Join URL: {$joinurl}\n"
            . ($meetingid ? "Meeting ID: {$meetingid}\n" : "")
            . ($passcode ? "Passcode: {$passcode}\n" : "")
            . ($notes ? "Notes: {$notes}\n" : "");
        $eventdata->fullmessageformat = FORMAT_PLAIN;
        $eventdata->fullmessagehtml   = "<p>Assalamu Alaikum <strong>" . s($recipient->firstname) . "</strong>,</p>"
            . "<p>You are invited by <strong>" . s(fullname($USER)) . "</strong> to join a Zoom Live Class:</p>"
            . "<ul><li><strong>Topic:</strong> " . s($topic) . "</li>"
            . "<li><strong>When:</strong> {$formattedtime} ({$duration} mins)</li>"
            . ($meetingid ? "<li><strong>Meeting ID:</strong> " . s($meetingid) . "</li>" : "")
            . ($passcode ? "<li><strong>Passcode:</strong> " . s($passcode) . "</li>" : "")
            . "</ul>"
            . "<p><a href=\"" . s($joinurl) . "\" target=\"_blank\" style=\"background:#1C396E;color:#fff;padding:8px 16px;border-radius:6px;text-decoration:none;\">Join Zoom Class</a></p>";
        $eventdata->smallmessage      = "Zoom Class: {$topic} on {$formattedtime}";
        $eventdata->notification      = 1;
        $eventdata->contexturl        = (new moodle_url('/local/hilm_batches/my_batches.php'))->out(false);
        $eventdata->contexturlname    = 'View My Zoom Invitations';
        try {
            message_send($eventdata);
        } catch (Exception $e) {
            // Keep invitation persisted even if local SMTP mail is unconfigured.
        }
        $sentcount++;
    }

    \local_hilm_batches\manager::audit($USER->id, 'zoom_invitation_sent', 'zoom_invite', $inviteid, null, json_encode([
        'targettype' => $targettype,
        'batchid'    => $batchid,
        'recipients' => $sentcount,
        'topic'      => $topic,
    ]));

    redirect($PAGE->url, "Zoom class invitation sent to {$sentcount} active student(s)!", null, \core\output\notification::NOTIFY_SUCCESS);
}

$sentinvites = $DB->get_records_sql("
    SELECT zi.*, c.fullname AS coursename, b.name AS batchname,
           (SELECT COUNT(1) FROM {local_hilm_zoom_invite_users} ziu WHERE ziu.inviteid = zi.id) AS recipientcount
      FROM {local_hilm_zoom_invites} zi
 LEFT JOIN {course} c ON c.id = zi.courseid
 LEFT JOIN {local_hilm_batches} b ON b.id = zi.batchid
     " . ($isadmin ? "" : "WHERE zi.teacherid = :tid") . "
  ORDER BY zi.starttime DESC
", $isadmin ? [] : ['tid' => $USER->id]);

echo $OUTPUT->header();
?>
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <span class="hilm-eyebrow">HILM Live Online Classes &middot; Zoom</span>
            <h2 class="font-display fw-bold mb-0">Send Zoom Class Invitations</h2>
        </div>
        <div class="d-flex gap-2">
            <a href="<?php echo new moodle_url('/local/hilm_batches/my_batches.php'); ?>" class="btn btn-outline-secondary">My Batches</a>
            <?php if ($isadmin): ?>
                <a href="<?php echo new moodle_url('/admin/settings.php', ['section' => 'modsettingzoom']); ?>" class="btn btn-outline-primary">
                    <i class="fa fa-cog me-1"></i> Zoom API Settings
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card p-4">
                <h4 class="font-display fw-bold mb-3">Schedule &amp; Invite Active Students</h4>
                <form method="post">
                    <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="targetTypeSelect">Invite Audience</label>
                        <select name="targettype" id="targetTypeSelect" class="form-select" onchange="toggleZoomTarget()">
                            <option value="batch" selected>Specific Student Batch (All Active Students in Selected Batch)</option>
                            <option value="individual">Individual Active Student(s)</option>
                        </select>
                    </div>

                    <div class="mb-3" id="batchSelectWrap">
                        <label class="form-label fw-semibold" for="batchDropdown">Select Specific Batch</label>
                        <select name="batchid" id="batchDropdown" class="form-select">
                            <option value="">-- Choose a Batch --</option>
                            <?php foreach ($batches as $b):
                                $cleanname = html_entity_decode(format_string($b->coursename), ENT_QUOTES, 'UTF-8');
                                $ac = (int)$b->activecount;
                                $label = $b->name . ' — ' . $cleanname . ' (' . $ac . ' Active ' . ($ac === 1 ? 'Student' : 'Students') . ')';
                            ?>
                                <option value="<?php echo (int)$b->id; ?>" <?php echo ($ac > 0) ? 'selected' : ''; ?>>
                                    <?php echo s($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Only students with an <strong>Active</strong> enrollment in the chosen batch receive this invitation.</div>
                    </div>

                    <div class="mb-3 d-none" id="studentSelectWrap">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold mb-0">Select Individual Active Student(s)</label>
                            <span class="hilm-badge hilm-badge-verified"><?php echo count($activestudents); ?> Active Available</span>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <select id="studentBatchFilter" class="form-select form-select-sm" onchange="filterActiveStudents()">
                                    <option value="all">Filter by Batch: All Batches</option>
                                    <?php foreach ($batches as $b): ?>
                                        <option value="<?php echo (int)$b->id; ?>"><?php echo s($b->name); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <input type="text" id="studentSearchBox" class="form-control form-control-sm" placeholder="Search active student..." oninput="filterActiveStudents()">
                            </div>
                        </div>
                        <div class="border rounded-3 p-3" id="activeStudentsList" style="max-height: 200px; overflow-y: auto; background: var(--hilm-ivory);">
                            <?php if (empty($activestudents)): ?>
                                <div class="small text-muted">No active enrolled students found. Activate enrollments in Batches Console first.</div>
                            <?php else: foreach ($activestudents as $st): ?>
                                <div class="form-check mb-1 student-row" data-batchid="<?php echo (int)$st->batchid; ?>" data-search="<?php echo s(strtolower($st->firstname . ' ' . $st->lastname . ' ' . $st->email . ' ' . $st->batchname)); ?>">
                                    <input class="form-check-input" type="checkbox" name="studentids[]" value="<?php echo (int)$st->id; ?>" id="st_<?php echo (int)$st->id; ?>">
                                    <label class="form-check-label small" for="st_<?php echo (int)$st->id; ?>">
                                        <strong><?php echo s($st->firstname . ' ' . $st->lastname); ?></strong>
                                        <span class="hilm-badge hilm-badge-gold ms-1" style="font-size:0.68rem; padding: 1px 7px;"><?php echo s($st->batchname); ?></span>
                                        <span class="text-muted d-block" style="font-size:0.78rem;"><?php echo s($st->email); ?></span>
                                    </label>
                                </div>
                            <?php endforeach; endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Class Topic / Title</label>
                        <input type="text" name="topic" class="form-control" placeholder="e.g. Live Tafseer Class — Surah Al-Ikhlas Q&A" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label fw-semibold">Date &amp; Start Time</label>
                            <input type="datetime-local" name="starttime" class="form-control" value="<?php echo date('Y-m-d\TH:i', time() + 3600); ?>" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Duration (mins)</label>
                            <input type="number" name="duration" class="form-control" value="60" min="15" max="240" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Zoom Meeting Join URL</label>
                        <input type="url" name="joinurl" class="form-control" placeholder="https://zoom.us/j/12345678901" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Meeting ID (Optional)</label>
                            <input type="text" name="meetingid" class="form-control" placeholder="123 4567 8901">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Passcode (Optional)</label>
                            <input type="text" name="passcode" class="form-control" placeholder="HILM2026">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Message / Preparation Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Please bring your Mushaf and review Lecture 02 before joining..."></textarea>
                    </div>

                    <?php echo \local_hilm_button\renderer::solid('Send Zoom Class Invitation', '', ['type' => 'submit', 'size' => 'md', 'icon' => 'arrow-right', 'extraclass' => 'w-100']); ?>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card p-4 h-100">
                <h4 class="font-display fw-bold mb-3">Sent Zoom Class Invitations</h4>
                <?php if (empty($sentinvites)): ?>
                    <p class="text-muted small">No Zoom invitations sent yet. Choose a specific batch or individual active students on the left to send your first class invitation.</p>
                <?php else: ?>
                    <div class="d-grid gap-3">
                        <?php foreach ($sentinvites as $inv): ?>
                            <div class="p-3 rounded-3" style="background: var(--hilm-ivory); border: 1px solid rgba(13,36,72,0.09);">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <strong><?php echo s($inv->topic); ?></strong>
                                    <span class="hilm-badge <?php echo $inv->targettype === 'batch' ? 'hilm-badge-gold' : 'hilm-badge-verified'; ?>">
                                        <?php echo $inv->targettype === 'batch' ? s($inv->batchname ?: 'Batch') : 'Individual (' . (int)$inv->recipientcount . ')'; ?>
                                    </span>
                                </div>
                                <div class="small text-muted mb-2">
                                    <i class="fa fa-calendar me-1"></i> <?php echo userdate($inv->starttime, '%d %b %Y, %H:%M'); ?> (<?php echo (int)$inv->duration; ?> mins)
                                    &middot; <?php echo (int)$inv->recipientcount; ?> active student(s) invited
                                </div>
                                <a href="<?php echo s($inv->joinurl); ?>" target="_blank" class="btn btn-sm btn-primary">
                                    <i class="fa fa-external-link me-1"></i> Open Zoom Link
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script>
function toggleZoomTarget() {
    var mode = document.getElementById('targetTypeSelect').value;
    var isBatch = (mode === 'batch');
    document.getElementById('batchSelectWrap').classList.toggle('d-none', !isBatch);
    document.getElementById('studentSelectWrap').classList.toggle('d-none', isBatch);
}
function filterActiveStudents() {
    var bid = document.getElementById('studentBatchFilter').value;
    var q = document.getElementById('studentSearchBox').value.trim().toLowerCase();
    document.querySelectorAll('#activeStudentsList .student-row').forEach(function(row) {
        var matchBatch = (bid === 'all' || row.dataset.batchid === bid);
        var matchText = (!q || row.dataset.search.indexOf(q) !== -1);
        row.style.display = (matchBatch && matchText) ? '' : 'none';
    });
}
</script>
<?php
echo $OUTPUT->footer();
