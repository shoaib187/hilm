<?php
// Live Showcase & Developer Reference for the Reusable HILM Button Plugin (local_hilm_button).

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php')) ? $_SERVER['DOCUMENT_ROOT'] . '/config.php' : __DIR__ . '/../../config.php');

$context = context_system::instance();
$PAGE->set_url(new moodle_url('/local/hilm_button/index.php'));
$PAGE->set_context($context);
$PAGE->set_title('HILM Reusable Button Plugin Showcase');
$PAGE->set_heading('HILM Button Component Plugin (local_hilm_button)');

echo $OUTPUT->header();
?>
<div class="container py-4">
    <div class="card p-4 mb-4">
        <span class="hilm-eyebrow mb-2">Reusable UI Component Plugin</span>
        <h2 class="fw-bold mb-2">HILM Solid &amp; Outlined Buttons</h2>
        <p class="text-muted mb-4">Both official HILM button styles are packaged in <code>local_hilm_button</code> and reused across the landing page, header, CTA, and local plugins.</p>

        <h5 class="fw-semibold mb-3">On Light Surface</h5>
        <div class="p-4 rounded-3 border bg-light d-flex flex-wrap align-items-center mb-4" style="gap: 14px;">
            <?php echo \local_hilm_button\renderer::solid('Browse Courses', '/course/index.php', ['icon' => 'arrow-right', 'surface' => 'light']); ?>
            <?php echo \local_hilm_button\renderer::outline('Explore as Guest', '/course/index.php', ['surface' => 'light']); ?>
            <?php echo \local_hilm_button\renderer::solid('Sign In (Small)', '/login/index.php', ['size' => 'sm']); ?>
        </div>

        <h5 class="fw-semibold mb-3">On Dark Royal Navy Surface</h5>
        <div class="p-4 rounded-3 d-flex flex-wrap align-items-center mb-4" style="background: #253F75; gap: 14px;">
            <?php echo \local_hilm_button\renderer::solid('Browse Courses', '/course/index.php', ['icon' => 'arrow-right', 'surface' => 'dark']); ?>
            <?php echo \local_hilm_button\renderer::outline('Learn More', '#about', ['surface' => 'dark']); ?>
            <?php echo \local_hilm_button\renderer::outline('Explore as Guest', '/course/index.php', ['surface' => 'dark']); ?>
        </div>

        <h5 class="fw-semibold mb-2">How to Reuse in Any PHP Plugin or Mustache Template</h5>
        <pre class="p-3 rounded-3 bg-dark text-light small mb-0"><code>// In any Moodle PHP page:
echo \local_hilm_button\renderer::solid('Browse Courses', '/course/index.php', ['icon' =&gt; 'arrow-right']);
echo \local_hilm_button\renderer::outline('Learn More', '#about', ['surface' =&gt; 'dark']);

// In any Mustache template:
{{&gt; local_hilm_button/button }}</code></pre>
    </div>
</div>
<?php
echo $OUTPUT->footer();
