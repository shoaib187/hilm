<?php
// Live Showcase & Developer Reference for the Reusable HILM Input Field Plugin (local_hilm_input).

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php')) ? $_SERVER['DOCUMENT_ROOT'] . '/config.php' : __DIR__ . '/../../config.php');

$context = context_system::instance();
$PAGE->set_url(new moodle_url('/local/hilm_input/index.php'));
$PAGE->set_context($context);
$PAGE->set_title('HILM Reusable Input Field Plugin Showcase');
$PAGE->set_heading('HILM Input Field Plugin (local_hilm_input)');

echo $OUTPUT->header();
?>
<div class="container py-4" style="max-width: 780px;">
    <div class="card p-4 p-md-5">
        <span class="hilm-eyebrow mb-2">Reusable UI Component Plugin</span>
        <h2 class="fw-bold mb-2">HILM Standardized Input Fields</h2>
        <p class="text-muted mb-4">All text, email, password (with eye toggle), select, and textarea fields are packaged in <code>local_hilm_input</code> and reused across Login, Sign Up, Donations, and Admin forms.</p>

        <div class="row">
            <div class="col-md-6">
                <?php echo \local_hilm_input\renderer::text('demo_name', 'Full Name', ['icon' => 'user', 'placeholder' => 'Enter your full name', 'required' => true]); ?>
            </div>
            <div class="col-md-6">
                <?php echo \local_hilm_input\renderer::email('demo_email', 'Email Address', ['placeholder' => 'Enter your email address', 'required' => true]); ?>
            </div>
            <div class="col-md-6">
                <?php echo \local_hilm_input\renderer::password('demo_pass', 'Password', ['placeholder' => 'Enter your password', 'showeye' => true]); ?>
            </div>
            <div class="col-md-6">
                <?php echo \local_hilm_input\renderer::password('demo_confirm', 'Confirm Password', ['icon' => 'key', 'placeholder' => 'Confirm your password', 'showeye' => false]); ?>
            </div>
            <div class="col-md-6">
                <?php echo \local_hilm_input\renderer::select('demo_cat', 'Dropdown Example', [
                    ['value' => 'student', 'label' => 'Student', 'selected' => true],
                    ['value' => 'parent', 'label' => 'Parent', 'selected' => false],
                    ['value' => 'teacher', 'label' => 'Teacher', 'selected' => false],
                ]); ?>
            </div>
            <div class="col-md-6">
                <?php echo \local_hilm_input\renderer::text('demo_err', 'Validation Error State', ['icon' => 'email', 'value' => 'invalid-email', 'error' => 'Please enter a valid email address.']); ?>
            </div>
        </div>

        <?php echo \local_hilm_input\renderer::textarea('demo_notes', 'Notes / Message', ['placeholder' => 'Write a message...', 'rows' => 2]); ?>

        <h5 class="fw-semibold mt-3 mb-2">How to Reuse in Any PHP Plugin or Mustache Template</h5>
        <pre class="p-3 rounded-3 bg-dark text-light small mb-0" style="overflow-x: auto; white-space: pre-wrap; word-break: break-word;"><code>// In any Moodle PHP page:
echo \local_hilm_input\renderer::text('fullname', 'Full Name', ['icon' =&gt; 'user', 'placeholder' =&gt; 'Enter your full name']);
echo \local_hilm_input\renderer::email('email', 'Email Address', ['placeholder' =&gt; 'Enter your email address']);
echo \local_hilm_input\renderer::password('password', 'Password', ['placeholder' =&gt; 'Enter your password', 'showeye' =&gt; true]);

// In any Mustache template:
{{&gt; local_hilm_input/input }}</code></pre>
    </div>
</div>
<?php
echo $OUTPUT->footer();
