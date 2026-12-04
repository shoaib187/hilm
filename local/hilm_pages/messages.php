<?php
// This file is part of Moodle - http://moodle.org/
//
// Admin Contact Us Inquiries Inbox — view, reply, and manage all submitted messages.

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php'))
    ? $_SERVER['DOCUMENT_ROOT'] . '/config.php'
    : __DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

$PAGE->set_url(new moodle_url('/local/hilm_pages/messages.php'));
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Contact Us Inquiries — Admin Inbox');
$PAGE->set_heading('Contact Us Inquiries');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey()) {
    $msgid = required_param('msgid', PARAM_INT);
    $status = required_param('status', PARAM_ALPHA);
    $adminreply = trim(optional_param('adminreply', '', PARAM_TEXT));

    if (!in_array($status, ['new', 'replied', 'resolved'], true)) {
        $status = 'replied';
    }

    $msg = $DB->get_record('local_hilm_contact_messages', ['id' => $msgid], '*', MUST_EXIST);
    $msg->status = $status;
    $msg->adminreply = $adminreply;
    if ($adminreply !== '' || $status !== 'new') {
        $msg->timereplied = time();
    }
    $DB->update_record('local_hilm_contact_messages', $msg);

    redirect(
        new moodle_url('/contact-inquiries'),
        'Inquiry ' . s($msg->ticketref) . ' updated to "' . ucfirst($status) . '".',
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$messages = $DB->get_records('local_hilm_contact_messages', null, 'timecreated DESC');
$counts = ['new' => 0, 'replied' => 0, 'resolved' => 0];
foreach ($messages as $m) {
    if (isset($counts[$m->status])) {
        $counts[$m->status]++;
    }
}

echo $OUTPUT->header();
?>
<div class="container py-3" style="max-width: 1080px;">
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4" style="gap: 1rem;">
        <div>
            <span class="hilm-eyebrow">Admin Support Desk</span>
            <h2 class="font-display fw-bold mb-0">Contact Us Inquiries</h2>
        </div>
        <div class="d-flex align-items-center" style="gap: 0.65rem;">
            <span class="hilm-badge hilm-badge-waiting"><?php echo $counts['new']; ?> New</span>
            <span class="hilm-badge hilm-badge-gold"><?php echo $counts['replied']; ?> Replied</span>
            <span class="hilm-badge hilm-badge-verified"><?php echo $counts['resolved']; ?> Resolved</span>
            <?php echo \local_hilm_button\renderer::outline('View Public Contact Form', (new moodle_url('/contact'))->out(false), ['surface' => 'light', 'size' => 'sm']); ?>
        </div>
    </div>

    <?php if (empty($messages)): ?>
        <div class="card p-5 text-center text-muted">
            No contact inquiries have been submitted yet. Submit one on the public <a href="<?php echo new moodle_url('/contact'); ?>">Contact Us page</a>.
        </div>
    <?php else: ?>
        <?php foreach ($messages as $m): ?>
            <?php
            $badgeclass = ($m->status === 'resolved') ? 'hilm-badge-verified' : (($m->status === 'replied') ? 'hilm-badge-gold' : 'hilm-badge-waiting');
            ?>
            <div class="card p-4 mb-3">
                <div class="d-flex justify-content-between align-items-start flex-wrap mb-2" style="gap: 0.75rem;">
                    <div>
                        <span class="badge bg-light text-dark border me-2"><?php echo s($m->ticketref); ?></span>
                        <strong><?php echo s($m->subject ?: 'General Inquiry'); ?></strong>
                        <div class="small text-muted mt-1">
                            From <strong><?php echo s($m->fullname); ?></strong>
                            &lt;<a href="mailto:<?php echo s($m->email); ?>"><?php echo s($m->email); ?></a>&gt;
                            &middot; <?php echo userdate($m->timecreated, '%d %b %Y, %H:%M'); ?>
                        </div>
                    </div>
                    <span class="hilm-badge <?php echo $badgeclass; ?>"><?php echo ucfirst(s($m->status)); ?></span>
                </div>

                <div class="p-3 rounded-3 bg-light mb-3" style="white-space: pre-wrap; font-size: 0.9rem;"><?php echo s($m->message); ?></div>

                <form method="post" class="row align-items-end">
                    <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>" />
                    <input type="hidden" name="msgid" value="<?php echo (int)$m->id; ?>" />
                    <div class="col-md-6">
                        <?php echo \local_hilm_input\renderer::text('adminreply', 'Admin Reply / Internal Note', [
                            'id' => 'reply_' . $m->id,
                            'placeholder' => 'Record response notes or reply summary...',
                            'value' => $m->adminreply ?? '',
                        ]); ?>
                    </div>
                    <div class="col-md-3">
                        <?php echo \local_hilm_input\renderer::select('status', 'Status', [
                            ['value' => 'new', 'label' => 'New', 'selected' => $m->status === 'new'],
                            ['value' => 'replied', 'label' => 'Replied', 'selected' => $m->status === 'replied'],
                            ['value' => 'resolved', 'label' => 'Resolved', 'selected' => $m->status === 'resolved'],
                        ], ['id' => 'status_' . $m->id]); ?>
                    </div>
                    <div class="col-md-3 mb-3">
                        <?php echo \local_hilm_button\renderer::solid('Save Update', '', ['type' => 'submit', 'surface' => 'light', 'size' => 'sm', 'extraclass' => 'w-100']); ?>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php
echo $OUTPUT->footer();
