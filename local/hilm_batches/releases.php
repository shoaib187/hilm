<?php
// Section 15: Admin-Only Controlled Recorded Lecture Release per Batch.

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php')) ? $_SERVER['DOCUMENT_ROOT'] . '/config.php' : __DIR__ . '/../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/hilm_batches:releaselectures', $context);

$batchid = optional_param('batchid', 0, PARAM_INT);
$togglecm = optional_param('togglecm', 0, PARAM_INT);
$release = optional_param('release', 0, PARAM_INT);

if ($batchid && $togglecm && confirm_sesskey()) {
    \local_hilm_batches\manager::set_lecture_release($batchid, $togglecm, (bool)$release, $USER->id);
    redirect(new moodle_url('/local/hilm_batches/releases.php', ['batchid' => $batchid]),
        $release ? 'Lecture released for this batch.' : 'Lecture locked for this batch.',
        null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->set_url(new moodle_url('/local/hilm_batches/releases.php', ['batchid' => $batchid]));
$PAGE->set_context($context);
$PAGE->set_title('Controlled Lecture Releases');
$PAGE->set_heading('Batch-Level Recorded Lecture Control');

$batches = $DB->get_records('local_hilm_batches', null, 'name ASC');
if (!$batchid && !empty($batches)) {
    $first = reset($batches);
    $batchid = (int)$first->id;
}

echo $OUTPUT->header();
?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <span class="hilm-eyebrow">Admin Only &middot; Section 15</span>
            <h2 class="font-display fw-bold mb-0">Recorded Lecture Release Control</h2>
        </div>
        <a href="<?php echo new moodle_url('/local/hilm_batches/index.php'); ?>" class="btn btn-outline-secondary">← Back to Batches</a>
    </div>

    <div class="card p-4 mb-4">
        <form method="get" class="d-flex align-items-center gap-3">
            <label class="fw-semibold mb-0">Select Batch:</label>
            <select name="batchid" class="form-select" style="max-width: 360px;" onchange="this.form.submit()">
                <?php foreach ($batches as $b): ?>
                    <option value="<?php echo (int)$b->id; ?>" <?php echo ((int)$b->id === $batchid) ? 'selected' : ''; ?>>
                        <?php echo s($b->name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if ($batchid && isset($batches[$batchid])):
        $selectedbatch = $batches[$batchid];
        $modinfo = get_fast_modinfo($selectedbatch->courseid);
        $releases = $DB->get_records_menu('local_hilm_lecture_releases', ['batchid' => $batchid], '', 'cmid, released');
    ?>
    <div class="card p-4">
        <h4 class="font-display fw-bold mb-3">Lectures for <?php echo s($selectedbatch->name); ?></h4>
        <table class="table align-middle mb-0">
            <thead><tr><th>#</th><th>Module / Lecture</th><th>Status</th><th>Admin Control</th></tr></thead>
            <tbody>
            <?php $idx = 1; foreach ($modinfo->get_cms() as $cm): if (!$cm->uservisible && !$cm->visible) continue;
                $isreleased = !empty($releases[$cm->id]); ?>
                <tr>
                    <td><?php echo sprintf('%02d', $idx++); ?></td>
                    <td><strong><?php echo format_string($cm->name); ?></strong> <small class="text-muted">(<?php echo s($cm->modname); ?>)</small></td>
                    <td>
                        <span class="hilm-badge <?php echo $isreleased ? 'hilm-badge-verified' : 'hilm-badge-locked'; ?>">
                            <?php echo $isreleased ? 'Released' : 'Locked'; ?>
                        </span>
                    </td>
                    <td>
                        <a href="<?php echo new moodle_url('/local/hilm_batches/releases.php', [
                            'batchid' => $batchid,
                            'togglecm' => $cm->id,
                            'release' => $isreleased ? 0 : 1,
                            'sesskey' => sesskey(),
                        ]); ?>" class="btn btn-sm <?php echo $isreleased ? 'btn-outline-secondary' : 'btn-primary'; ?>">
                            <?php echo $isreleased ? 'Lock Lecture' : 'Release to Batch'; ?>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php
echo $OUTPUT->footer();
