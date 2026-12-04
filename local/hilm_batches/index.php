<?php
// Admin Batch Management & Payment-to-Batch Enrollment Verification Console.

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php')) ? $_SERVER['DOCUMENT_ROOT'] . '/config.php' : __DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/hilm_batches:manage', $context);

$PAGE->set_url(new moodle_url('/local/hilm_batches/index.php'));
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'local_hilm_batches'));
$PAGE->set_heading(get_string('batchmanagement', 'local_hilm_batches'));

$action = optional_param('action', '', PARAM_ALPHA);
if ($action && confirm_sesskey()) {
    if ($action === 'verify') {
        $eid = required_param('enrollmentid', PARAM_INT);
        \local_hilm_batches\manager::verify_payment($eid, $USER->id);
        redirect($PAGE->url, get_string('paymentverifiedmsg', 'local_hilm_batches'), null, \core\output\notification::NOTIFY_SUCCESS);
    } else if ($action === 'assign') {
        $eid = required_param('enrollmentid', PARAM_INT);
        $bid = required_param('batchid', PARAM_INT);
        \local_hilm_batches\manager::assign_batch_and_activate($eid, $bid, $USER->id);
        redirect($PAGE->url, get_string('batchassignedmsg', 'local_hilm_batches'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$batches = $DB->get_records_sql("
    SELECT b.*, c.fullname AS coursename, u.firstname, u.lastname
      FROM {local_hilm_batches} b
      JOIN {course} c ON c.id = b.courseid
      JOIN {user} u ON u.id = b.teacherid
  ORDER BY b.timecreated DESC
");

$pendingenrollments = $DB->get_records_sql("
    SELECT e.*, c.fullname AS coursename, u.firstname, u.lastname, u.email
      FROM {local_hilm_enrollments} e
      JOIN {course} c ON c.id = e.courseid
      JOIN {user} u ON u.id = e.userid
     WHERE e.enrollmentstatus IN ('pending_payment', 'waiting_batch')
  ORDER BY e.timecreated DESC
");

echo $OUTPUT->header();
?>
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <span class="hilm-eyebrow">HILM Admin Console</span>
            <h2 class="font-display fw-bold mb-0">Batches &amp; Enrollment Verification</h2>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php echo \local_hilm_button\renderer::solid('Zoom Class Invitations', (new moodle_url('/local/hilm_batches/zoom_invite.php'))->out(false), ['size' => 'sm', 'icon' => 'arrow-right']); ?>
            <?php echo \local_hilm_button\renderer::outline('Controlled Lecture Releases', (new moodle_url('/local/hilm_batches/releases.php'))->out(false), ['size' => 'sm', 'surface' => 'light']); ?>
        </div>
    </div>

    <div class="card p-4 mb-4">
        <h4 class="font-display fw-bold mb-3">Payment Verification &amp; Batch Assignment Queue</h4>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($pendingenrollments)): ?>
                    <tr><td colspan="5" class="text-muted text-center py-4">No pending enrollments in queue.</td></tr>
                <?php else: ?>
                    <?php foreach ($pendingenrollments as $enr): ?>
                        <tr>
                            <td>
                                <strong><?php echo s($enr->firstname . ' ' . $enr->lastname); ?></strong><br>
                                <small class="text-muted"><?php echo s($enr->email); ?></small>
                            </td>
                            <td><?php echo format_string($enr->coursename); ?></td>
                            <td>
                                <?php echo s($enr->currency . ' ' . $enr->amount); ?>
                                <small class="d-block text-muted text-uppercase"><?php echo s($enr->paymentmethod); ?></small>
                            </td>
                            <td>
                                <span class="hilm-badge <?php echo $enr->enrollmentstatus === 'waiting_batch' ? 'hilm-badge-waiting' : 'hilm-badge-locked'; ?>">
                                    <?php echo s(str_replace('_', ' ', ucfirst($enr->enrollmentstatus))); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($enr->paymentstatus !== 'verified'): ?>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                                        <input type="hidden" name="action" value="verify">
                                        <input type="hidden" name="enrollmentid" value="<?php echo (int)$enr->id; ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Verify Payment</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" class="d-flex gap-2 align-items-center">
                                        <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                                        <input type="hidden" name="action" value="assign">
                                        <input type="hidden" name="enrollmentid" value="<?php echo (int)$enr->id; ?>">
                                        <select name="batchid" class="form-select form-select-sm" style="max-width: 220px;" required>
                                            <option value="">Select Batch...</option>
                                            <?php foreach ($batches as $b): if ((int)$b->courseid === (int)$enr->courseid): ?>
                                                <option value="<?php echo (int)$b->id; ?>"><?php echo s($b->name); ?></option>
                                            <?php endif; endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary">Assign &amp; Activate</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card p-4">
        <h4 class="font-display fw-bold mb-3">Active &amp; Scheduled Batches</h4>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Batch Name</th>
                        <th>Course</th>
                        <th>Main Teacher</th>
                        <th>Schedule</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($batches)): ?>
                    <tr><td colspan="5" class="text-muted text-center py-4">No batches created yet. Run seed-hilm-demo.php or create a batch.</td></tr>
                <?php else: ?>
                    <?php foreach ($batches as $b): ?>
                        <tr>
                            <td><strong><?php echo s($b->name); ?></strong></td>
                            <td><?php echo format_string($b->coursename); ?></td>
                            <td><?php echo s($b->firstname . ' ' . $b->lastname); ?></td>
                            <td><?php echo s($b->classdays . ' • ' . $b->classtiming); ?></td>
                            <td><span class="hilm-badge hilm-badge-verified"><?php echo s(ucfirst($b->status)); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
echo $OUTPUT->footer();
