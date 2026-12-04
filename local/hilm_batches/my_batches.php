<?php
// Student & Teacher My Batches overview + Live Zoom Class Invitations & Attendance quick links.

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php')) ? $_SERVER['DOCUMENT_ROOT'] . '/config.php' : __DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/hilm_batches:viewown', $context);

$PAGE->set_url(new moodle_url('/local/hilm_batches/my_batches.php'));
$PAGE->set_context($context);
$PAGE->set_title('My Batches & Live Zoom Classes');
$PAGE->set_heading('My Assigned Batches');

$mybatches = $DB->get_records_sql("
    SELECT b.*, c.fullname AS coursename, t.firstname AS tfirst, t.lastname AS tlast
      FROM {local_hilm_batches} b
      JOIN {course} c ON c.id = b.courseid
      JOIN {user} t ON t.id = b.teacherid
 LEFT JOIN {groups_members} gm ON gm.groupid = b.groupid AND gm.userid = :uid1
     WHERE gm.id IS NOT NULL OR b.teacherid = :uid2
  ORDER BY b.startdate DESC
", ['uid1' => $USER->id, 'uid2' => $USER->id]);

$caninvite = is_siteadmin() || $DB->record_exists('local_hilm_batches', ['teacherid' => $USER->id]);

// Fetch Zoom invitations sent directly to this student (via Batch or Individual).
$myinvites = [];
if ($DB->get_manager()->table_exists('local_hilm_zoom_invites')) {
    $myinvites = $DB->get_records_sql("
        SELECT zi.*, u.firstname AS tfirst, u.lastname AS tlast
          FROM {local_hilm_zoom_invite_users} ziu
          JOIN {local_hilm_zoom_invites} zi ON zi.id = ziu.inviteid
          JOIN {user} u ON u.id = zi.teacherid
         WHERE ziu.userid = :uid
      ORDER BY zi.starttime DESC
    ", ['uid' => $USER->id]);
}

echo $OUTPUT->header();
?>
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <span class="hilm-eyebrow">HILM Structured Learning</span>
            <h2 class="font-display fw-bold mb-0">My Batches &amp; Live Zoom Classes</h2>
        </div>
        <?php if ($caninvite): ?>
            <a href="<?php echo new moodle_url('/local/hilm_batches/zoom_invite.php'); ?>" class="btn-hilm-gold py-2 px-3">
                <i class="fa fa-video-camera"></i> Send Zoom Invitation (Batch / Individual)
            </a>
        <?php endif; ?>
    </div>

    <?php if (!empty($myinvites)): ?>
    <div class="card p-4 mb-4" style="border-left: 4px solid var(--hilm-gold) !important;">
        <h4 class="font-display fw-bold mb-3"><i class="fa fa-video-camera me-2" style="color: var(--hilm-gold);"></i>My Zoom Live Class Invitations</h4>
        <div class="row g-3">
            <?php foreach ($myinvites as $inv): ?>
                <div class="col-md-6">
                    <div class="p-3 rounded-3 h-100" style="background: var(--hilm-ivory); border: 1px solid rgba(198,161,91,0.3);">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <strong class="fs-6"><?php echo s($inv->topic); ?></strong>
                            <span class="hilm-badge hilm-badge-gold"><?php echo $inv->targettype === 'batch' ? 'Batch Class' : 'Personal Invite'; ?></span>
                        </div>
                        <div class="small text-muted mb-2">
                            <i class="fa fa-calendar me-1"></i> <?php echo userdate($inv->starttime, '%a, %d %b %Y · %H:%M'); ?> (<?php echo (int)$inv->duration; ?> mins)<br>
                            <i class="fa fa-user me-1"></i> Host: <?php echo s($inv->tfirst . ' ' . $inv->tlast); ?>
                            <?php if ($inv->meetingid): ?><br>Meeting ID: <code><?php echo s($inv->meetingid); ?></code><?php endif; ?>
                            <?php if ($inv->passcode): ?> &middot; Passcode: <code><?php echo s($inv->passcode); ?></code><?php endif; ?>
                        </div>
                        <?php if ($inv->notes): ?><p class="small mb-2"><?php echo s($inv->notes); ?></p><?php endif; ?>
                        <a href="<?php echo s($inv->joinurl); ?>" target="_blank" class="btn btn-primary btn-sm">
                            Join Zoom Class →
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="row g-4">
        <?php if (empty($mybatches)): ?>
            <div class="col-12"><div class="card p-5 text-center text-muted">You are not assigned to an active batch yet.</div></div>
        <?php else: foreach ($mybatches as $b):
            // Find Attendance activity cmid in this course if available.
            $attcm = $DB->get_record_sql("
                SELECT cm.id
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module
                 WHERE cm.course = :cid AND m.name = 'attendance' AND cm.deletioninprogress = 0
                 LIMIT 1
            ", ['cid' => $b->courseid]);
        ?>
            <div class="col-md-6">
                <div class="card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="hilm-badge hilm-badge-gold"><?php echo s($b->name); ?></span>
                        <span class="hilm-badge hilm-badge-verified"><?php echo s(ucfirst($b->status)); ?></span>
                    </div>
                    <h4 class="font-display fw-bold mt-2"><?php echo format_string($b->coursename); ?></h4>
                    <p class="small text-muted mb-3">
                        <i class="fa fa-user me-1"></i> Teacher: <?php echo s($b->tfirst . ' ' . $b->tlast); ?><br>
                        <i class="fa fa-clock-o me-1"></i> Schedule: <?php echo s($b->classdays . ' • ' . $b->classtiming); ?>
                    </p>
                    <div class="d-flex flex-wrap gap-2 mt-auto">
                        <a href="<?php echo new moodle_url('/course/view.php', ['id' => $b->courseid]); ?>" class="btn btn-primary btn-sm">
                            Enter Classroom →
                        </a>
                        <?php if ($attcm): ?>
                            <a href="<?php echo new moodle_url('/mod/attendance/view.php', ['id' => $attcm->id]); ?>" class="btn btn-outline-primary btn-sm">
                                <i class="fa fa-check-square-o me-1"></i> <?php echo ((int)$b->teacherid === (int)$USER->id || is_siteadmin()) ? 'Mark Attendance' : 'My Attendance'; ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>
<?php
echo $OUTPUT->footer();
