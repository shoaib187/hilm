<?php
// Parent Monitoring Portal & Separate Parent-Teacher Q&A (Section 5 & 18).

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php')) ? $_SERVER['DOCUMENT_ROOT'] . '/config.php' : __DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/hilm_parent:view', $context);

$PAGE->set_url(new moodle_url('/local/hilm_parent/index.php'));
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'local_hilm_parent'));
$PAGE->set_heading('Parent Monitoring Portal');

$children = \local_hilm_parent\monitor::get_linked_children($USER->id);
$selectedchildid = optional_param('childid', 0, PARAM_INT);
if (!$selectedchildid && !empty($children)) {
    $first = reset($children);
    $selectedchildid = (int)$first->id;
}

// Handle Parent-Teacher question submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey() && $selectedchildid && isset($children[$selectedchildid])) {
    $question = trim(required_param('question', PARAM_TEXT));
    $batchid = required_param('batchid', PARAM_INT);
    $batch = $DB->get_record('local_hilm_batches', ['id' => $batchid], '*', MUST_EXIST);

    if ($question !== '') {
        $DB->insert_record('local_hilm_parent_qa', (object)[
            'parentid'  => $USER->id,
            'studentid' => $selectedchildid,
            'batchid'   => $batch->id,
            'teacherid' => $batch->teacherid,
            'question'  => $question,
            'status'    => 'open',
            'timeasked' => time(),
        ]);
        redirect(new moodle_url('/local/hilm_parent/index.php', ['childid' => $selectedchildid]),
            'Your question has been sent privately to your child’s batch teacher.',
            null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

echo $OUTPUT->header();
?>
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <span class="hilm-eyebrow">Parent Monitoring &middot; Transparent Oversight</span>
            <h2 class="font-display fw-bold mb-0">Parent Portal</h2>
        </div>

        <?php if (!empty($children)): ?>
        <form method="get" class="d-flex align-items-center gap-2">
            <label class="small fw-semibold text-muted mb-0">Child:</label>
            <select name="childid" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($children as $c): ?>
                    <option value="<?php echo (int)$c->id; ?>" <?php echo ((int)$c->id === $selectedchildid) ? 'selected' : ''; ?>>
                        <?php echo s($c->firstname . ' ' . $c->lastname); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php endif; ?>
    </div>

    <?php if (empty($children)): ?>
        <div class="card p-5 text-center">
            <h4 class="font-display fw-bold">No Linked Student Accounts Yet</h4>
            <p class="text-muted mb-0">Parent-student relationships are verified and approved by HILM Administration for student privacy.</p>
        </div>
    <?php else:
        $summary = \local_hilm_parent\monitor::get_child_summary($selectedchildid);
        foreach ($summary as $item):
            $b = $item['batch'];
            $att = $item['attendance'];
    ?>
        <div class="card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <span class="hilm-badge hilm-badge-gold mb-2"><?php echo s($b->batchname); ?></span>
                    <h3 class="font-display fw-bold mb-1"><?php echo format_string($b->coursename); ?></h3>
                    <div class="small text-muted">
                        Teacher: <strong><?php echo s($b->tfirst . ' ' . $b->tlast); ?></strong> &middot;
                        Schedule: <?php echo s($b->classdays . ' ' . $b->classtiming); ?>
                    </div>
                </div>
                <span class="hilm-badge hilm-badge-verified">Attendance: <?php echo (int)$att['percent']; ?>%</span>
            </div>

            <div class="row g-2 mb-4 text-center">
                <div class="col-6 col-md-3">
                    <div class="p-2 rounded-3" style="background: var(--hilm-ivory); border: 1px solid rgba(13,36,72,0.08);">
                        <div class="small text-muted">Planned Sessions</div>
                        <div class="fs-4 fw-bold font-display"><?php echo (int)$att['planned']; ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-2 rounded-3" style="background: var(--hilm-ivory); border: 1px solid rgba(13,36,72,0.08);">
                        <div class="small text-muted">Conducted</div>
                        <div class="fs-4 fw-bold font-display"><?php echo (int)$att['conducted']; ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-2 rounded-3" style="background: #E6F4EE; border: 1px solid rgba(20,83,60,0.15);">
                        <div class="small text-success">Attended</div>
                        <div class="fs-4 fw-bold font-display text-success"><?php echo (int)$att['attended']; ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-2 rounded-3" style="background: #FEF3DC; border: 1px solid rgba(138,90,11,0.15);">
                        <div class="small text-warning">Missed</div>
                        <div class="fs-4 fw-bold font-display text-dark"><?php echo (int)$att['missed']; ?></div>
                    </div>
                </div>
            </div>

            <h6 class="text-uppercase small text-muted fw-bold mt-3 mb-2">Assignments &amp; MCQ Exam Marks</h6>
            <div class="table-responsive mb-4">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Assessment</th><th>Type</th><th>Score</th><th>Teacher Feedback</th></tr></thead>
                    <tbody>
                    <?php if (empty($item['grades'])): ?>
                        <tr><td colspan="4" class="text-muted">No graded assessments yet.</td></tr>
                    <?php else: foreach ($item['grades'] as $g): ?>
                        <tr>
                            <td><strong><?php echo format_string($g->itemname); ?></strong></td>
                            <td><span class="badge bg-light text-dark text-uppercase"><?php echo s($g->itemmodule); ?></span></td>
                            <td><?php echo $g->finalgrade !== null ? round($g->finalgrade, 1) . ' / ' . round($g->grademax, 1) : 'Pending'; ?></td>
                            <td class="small text-muted"><?php echo $g->feedback ? format_text($g->feedback) : '—'; ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <form method="post" class="p-3 rounded-3" style="background: var(--hilm-ivory); border: 1px solid rgba(13,36,72,0.08);">
                <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                <input type="hidden" name="batchid" value="<?php echo (int)$b->batchid; ?>">
                <label class="form-label small fw-bold">Ask <?php echo s($b->tfirst . ' ' . $b->tlast); ?> about your child’s progress (Private Parent Thread)</label>
                <div class="input-group">
                    <input type="text" name="question" class="form-control" placeholder="e.g. How is my child performing in recent live sessions?" required>
                    <button type="submit" class="btn btn-primary">Send Question</button>
                </div>
            </form>
        </div>
    <?php endforeach; endif; ?>
</div>
<?php
echo $OUTPUT->footer();
