<?php
// This file is part of Moodle - http://moodle.org/
//
// How It Works / Our Approach page for HILM Institute — pixel-matched to reference design.
// Reuses theme_hilm public layout and local_hilm_button.

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php'))
    ? $_SERVER['DOCUMENT_ROOT'] . '/config.php'
    : __DIR__ . '/../../config.php');

$PAGE->set_url(new moodle_url('/local/hilm_pages/how_it_works.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('public');
$PAGE->add_body_class('hilm-page-fullbleed');
$PAGE->set_title('How It Works — Our Approach | HILM Institute');
$PAGE->set_heading('Our Approach');

$herourl = $OUTPUT->image_url('approach_hero', 'local_hilm_pages')->out(false);
$coursesurl = (new moodle_url('/course/index.php'))->out(false);
$signupurl = (new moodle_url('/sign-up'))->out(false);

$checksvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.3l2.2 2.2 4.8-5"/></svg>';

$steps = [
    [
        'num' => '01',
        'title' => 'Choose Your Course',
        'tone' => 'slate',
        'flip' => false,
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.5C10.5 5.3 8.2 4.8 6 5v12.5c2.2-.2 4.5.3 6 1.5m0-12.5c1.5-1.2 3.8-1.7 6-1.5v12.5c-2.2-.2-4.5.3-6 1.5m0-12.5V19"/></svg>',
        'desc' => 'Browse our curated collection of Islamic education courses. Filter by language, category, and difficulty level to find the perfect fit for your learning journey.',
        'bullets' => ['Wide range of Islamic courses', 'Filter by language & category', 'Detailed course descriptions', 'Preview syllabus before enrolling'],
    ],
    [
        'num' => '02',
        'title' => 'Enroll & Make Payment',
        'tone' => 'mint',
        'flip' => true,
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.9-3 9.2-7 10.5C8 20.2 5 15.9 5 11V6l7-3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.2l1.8 1.8 3.5-3.8"/></svg>',
        'desc' => 'Complete your enrollment through our secure payment system. Choose between online payment or manual bank transfer - both verified for your security.',
        'bullets' => ['Secure online payment', 'Manual bank transfer option', 'Payment verification by admin', 'Enrollment confirmation'],
    ],
    [
        'num' => '03',
        'title' => 'Batch Assignment',
        'tone' => 'sky',
        'flip' => false,
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" d="M17 20v-1.5a3.5 3.5 0 00-3.5-3.5h-5A3.5 3.5 0 005 18.5V20M11 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7zm8 9v-1a3 3 0 00-2-2.8M16.5 4.3a3 3 0 010 5.4"/></svg>',
        'desc' => 'Get assigned to a batch that suits your schedule. Each batch has a dedicated teacher, structured timetable, and a community of fellow learners.',
        'bullets' => ['Dedicated batch teacher', 'Structured class schedule', 'Small batch sizes', 'Peer learning community'],
    ],
    [
        'num' => '04',
        'title' => 'Start Learning',
        'tone' => 'amber',
        'flip' => true,
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><circle cx="12" cy="12" r="9"/><path stroke-linejoin="round" d="M10 8.5l6 3.5-6 3.5v-7z"/></svg>',
        'desc' => 'Begin your journey with live classes, recorded lectures, assignments, and exams. Track your progress every step of the way.',
        'bullets' => ['Live Zoom classes', 'Recorded lecture access', 'Assignments & feedback', 'MCQ exams with instant results'],
    ],
    [
        'num' => '05',
        'title' => 'Get Certified',
        'tone' => 'purple',
        'flip' => false,
        'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><circle cx="12" cy="9" r="5"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 13.5L8 21l4-2 4 2-1.5-7.5"/></svg>',
        'desc' => 'Complete all requirements and receive your certificate. Share your achievement and continue your journey with advanced courses.',
        'bullets' => ['Course completion certificate', 'Verified achievements', 'Shareable credentials', 'Path to advanced courses'],
    ],
];

$differences = [
    ['title' => 'Live Teaching', 'text' => 'Interactive live classes conducted by expert teachers via Zoom', 'tone' => 'slate', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><circle cx="12" cy="12" r="9"/><path d="M10 8.5l6 3.5-6 3.5v-7z"/></svg>'],
    ['title' => 'Controlled Content', 'text' => 'Recorded lectures released by admin based on batch progress', 'tone' => 'mint', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><rect x="5" y="4" width="14" height="16" rx="2"/><path stroke-linecap="round" d="M9 9h6M9 13h6M9 17h4"/></svg>'],
    ['title' => 'Attendance Tracking', 'text' => 'Complete attendance records visible to students, parents, and admin', 'tone' => 'sky', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>'],
    ['title' => 'Parent Monitoring', 'text' => "Parents can monitor their child's progress and communicate with teachers", 'tone' => 'amber', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" d="M17 20v-1.5a3.5 3.5 0 00-3.5-3.5h-5A3.5 3.5 0 005 18.5V20M11 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7z"/></svg>'],
    ['title' => 'Assignments & Exams', 'text' => 'Regular assignments with feedback and automated MCQ exams', 'tone' => 'purple', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><rect x="6" y="4" width="12" height="16" rx="2"/><path stroke-linecap="round" d="M9 4.5h6M9 11h6M9 15h4"/></svg>'],
    ['title' => 'Progress Tracking', 'text' => 'Track your course progress with detailed analytics and insights', 'tone' => 'rose', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M6 15l4-4 3 3 5-6"/></svg>'],
];

$principles = [
    ['title' => 'Structured Learning', 'text' => 'Not just a marketplace for recorded videos - structured, teacher-led education with clear learning paths.', 'tone' => 'slate', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4m-5-16h10v5a5 5 0 01-10 0V5zM4 6h3v3a3 3 0 01-3-3zm16 0h-3v3a3 3 0 003-3z"/></svg>'],
    ['title' => 'Batch-Based System', 'text' => 'Learn with a community of peers in structured batches with dedicated teachers and schedules.', 'tone' => 'mint', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" d="M17 20v-1.5a3.5 3.5 0 00-3.5-3.5h-5A3.5 3.5 0 005 18.5V20M11 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7z"/></svg>'],
    ['title' => 'Complete Oversight', 'text' => 'Full administrative monitoring ensures quality education and smooth operations.', 'tone' => 'sky', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.9-3 9.2-7 10.5C8 20.2 5 15.9 5 11V6l7-3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.2l1.8 1.8 3.5-3.8"/></svg>'],
    ['title' => 'AI-Assisted', 'text' => 'Intelligent chatbot support for students, parents, and visitors within their permitted context.', 'tone' => 'amber', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><rect x="4" y="8" width="16" height="11" rx="3"/><path stroke-linecap="round" d="M12 4v4M9 13h.01M15 13h.01M9.5 16.5h5"/></svg>'],
];

$audience = [
    ['title' => 'Students', 'text' => 'Access courses, live classes, recorded lectures, assignments, exams, and track progress', 'tone' => 'slate', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3zm-6.5 9.64V16c0 2.21 2.91 4 6.5 4s6.5-1.79 6.5-4v-3.36L12 16.2l-6.5-3.56z"/></svg>'],
    ['title' => 'Parents', 'text' => "Monitor your child's progress, attendance, and communicate with teachers", 'tone' => 'mint', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" d="M17 20v-1.5a3.5 3.5 0 00-3.5-3.5h-5A3.5 3.5 0 005 18.5V20M11 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7z"/></svg>'],
    ['title' => 'Teachers', 'text' => 'Conduct live classes, manage batches, grade assignments, and answer questions', 'tone' => 'sky', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><rect x="3" y="4" width="18" height="12" rx="2"/><path stroke-linecap="round" d="M8 20h8M12 16v4"/></svg>'],
    ['title' => 'Admin', 'text' => 'Manage courses, batches, enrollments, payments, and complete platform oversight', 'tone' => 'amber', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.9-3 9.2-7 10.5C8 20.2 5 15.9 5 11V6l7-3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.2l1.8 1.8 3.5-3.8"/></svg>'],
];

echo $OUTPUT->header();
?>
<!-- 1. Hero Banner -->
<section class="hilm-page-hero hilm-page-hero--photo" style="background-image: url('<?php echo $herourl; ?>');">
    <div class="hilm-page-hero__scrim"></div>
    <div class="hilm-container">
        <div class="hilm-page-hero__inner">
            <div class="hilm-page-hero__bismillah" lang="ar" dir="rtl">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
            <h1 class="hilm-page-hero__title">Our Approach</h1>
            <p class="hilm-page-hero__sub">
                A structured, teacher-led, batch-based education platform combining live teaching, controlled content, and complete academic oversight
            </p>
        </div>
    </div>
</section>

<!-- 2. Main Content Canvas -->
<section class="hilm-section hilm-section--light" style="padding-bottom: 1rem;">
    <div class="hilm-container">
        <!-- Not Just Another Course Marketplace -->
        <div class="hilm-approach-intro">
            <div class="hilm-approach-intro__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor" width="22" height="22">
                    <path d="M12 2.5c-.6.9-1.5 1.7-2.2 2.4C8.4 6.3 7.5 7.5 7.5 9v1.5h9V9c0-1.5-.9-2.7-2.3-4.1-.7-.7-1.6-1.5-2.2-2.4zM4 7c-.8.7-1.5 1.5-1.5 2.5V20h4v-8h-1V9.5c0-.9-.5-1.7-1.5-2.5zm16 0c-1 .8-1.5 1.6-1.5 2.5V12h-1v8h4V9.5c0-1-.7-1.8-1.5-2.5zM7.5 12v8h3v-3.5c0-.83.67-1.5 1.5-1.5s1.5.67 1.5 1.5V20h3v-8h-9z"/>
                </svg>
            </div>
            <div>
                <h2 class="hilm-approach-intro__title">Not Just Another Course Marketplace</h2>
                <p class="hilm-approach-intro__text">
                    HILM LMS is not simply a marketplace for prerecorded courses. It is a structured, teacher-led, batch-based education platform combining live teaching, controlled recorded content, attendance, teacher/student interaction, parent monitoring, assignments, exams, course progress, completion rules, certificates, donations, AI-assisted interaction, and administrative oversight.
                </p>
            </div>
        </div>

        <!-- How It Works (5 Alternating Split Cards) -->
        <div class="hilm-section-head">
            <h2 class="hilm-sec-title" style="color: #111827;">How It Works</h2>
            <p class="hilm-sec-sub">Your learning journey in five simple steps - from course selection to certification</p>
        </div>

        <div class="hilm-steps-stack">
            <?php foreach ($steps as $st): ?>
                <div class="hilm-step-card <?php echo $st['flip'] ? 'hilm-step-card--flip' : ''; ?>">
                    <?php if (!$st['flip']): ?>
                        <div class="hilm-step-side hilm-step-side--<?php echo $st['tone']; ?>">
                            <div class="hilm-step-top">
                                <span class="hilm-step-num"><?php echo $st['num']; ?></span>
                                <span class="hilm-step-icon" aria-hidden="true"><?php echo $st['icon']; ?></span>
                            </div>
                            <h3 class="hilm-step-heading"><?php echo s($st['title']); ?></h3>
                        </div>
                        <div class="hilm-step-content">
                            <p class="hilm-step-desc"><?php echo s($st['desc']); ?></p>
                            <ul class="hilm-step-bullets hilm-bullet--<?php echo $st['tone']; ?>">
                                <?php foreach ($st['bullets'] as $b): ?>
                                    <li><?php echo $checksvg; ?><span><?php echo s($b); ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="hilm-step-content">
                            <p class="hilm-step-desc"><?php echo s($st['desc']); ?></p>
                            <ul class="hilm-step-bullets hilm-bullet--<?php echo $st['tone']; ?>">
                                <?php foreach ($st['bullets'] as $b): ?>
                                    <li><?php echo $checksvg; ?><span><?php echo s($b); ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <div class="hilm-step-side hilm-step-side--<?php echo $st['tone']; ?>">
                            <div class="hilm-step-top">
                                <span class="hilm-step-num"><?php echo $st['num']; ?></span>
                                <span class="hilm-step-icon" aria-hidden="true"><?php echo $st['icon']; ?></span>
                            </div>
                            <h3 class="hilm-step-heading"><?php echo s($st['title']); ?></h3>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- The Academic Flow -->
        <div class="hilm-section-head" style="margin-bottom: 1.5rem;">
            <h2 class="hilm-sec-title" style="color: #111827;">The Academic Flow</h2>
            <p class="hilm-sec-sub">From course discovery to certificate issuance - every step is structured and monitored</p>
        </div>

        <div class="hilm-flow-card">
            <div class="hilm-flow-list">
                <span class="hilm-flow-pill"><i class="fa fa-book" style="color:#253F75"></i> Course</span>
                <span class="hilm-flow-arrow">&rsaquo;</span>
                <span class="hilm-flow-pill"><i class="fa fa-users" style="color:#10B981"></i> Batch</span>
                <span class="hilm-flow-arrow">&rsaquo;</span>
                <span class="hilm-flow-pill"><i class="fa fa-chalkboard-teacher fa-user" style="color:#2563EB"></i> Teacher</span>
                <span class="hilm-flow-arrow">&rsaquo;</span>
                <span class="hilm-flow-pill"><i class="fa fa-graduation-cap" style="color:#D97706"></i> Students</span>
                <span class="hilm-flow-arrow">&rsaquo;</span>
                <span class="hilm-flow-pill"><i class="fa fa-play-circle" style="color:#8B5CF6"></i> Live Classes + Lectures + Assignments + Exams</span>
                <span class="hilm-flow-arrow">&rsaquo;</span>
                <span class="hilm-flow-pill"><i class="fa fa-award fa-check-circle" style="color:#DB2777"></i> Course Completion</span>
                <span class="hilm-flow-arrow">&rsaquo;</span>
                <span class="hilm-flow-pill"><i class="fa fa-certificate" style="color:#253F75"></i> Certificate</span>
            </div>
        </div>

        <!-- What Makes Us Different -->
        <div class="hilm-section-head">
            <h2 class="hilm-sec-title" style="color: #111827;">What Makes Us Different</h2>
            <p class="hilm-sec-sub">Every feature is designed to provide a complete, structured learning experience</p>
        </div>

        <div class="hilm-grid-3">
            <?php foreach ($differences as $d): ?>
                <div class="hilm-feat-card">
                    <div class="hilm-feat-badge hilm-feat-badge--<?php echo $d['tone']; ?>" aria-hidden="true"><?php echo $d['icon']; ?></div>
                    <h3 class="hilm-feat-title"><?php echo s($d['title']); ?></h3>
                    <p class="hilm-feat-text"><?php echo s($d['text']); ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Our Core Principles -->
        <div class="hilm-section-head">
            <h2 class="hilm-sec-title" style="color: #111827;">Our Core Principles</h2>
            <p class="hilm-sec-sub">The foundation of our educational philosophy</p>
        </div>

        <div class="hilm-grid-2">
            <?php foreach ($principles as $p): ?>
                <div class="hilm-feat-card hilm-feat-card--row">
                    <div class="hilm-feat-badge hilm-feat-badge--<?php echo $p['tone']; ?>" aria-hidden="true"><?php echo $p['icon']; ?></div>
                    <div>
                        <h3 class="hilm-feat-title"><?php echo s($p['title']); ?></h3>
                        <p class="hilm-feat-text"><?php echo s($p['text']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Who Is This For? -->
        <div class="hilm-section-head">
            <h2 class="hilm-sec-title" style="color: #111827;">Who Is This For?</h2>
            <p class="hilm-sec-sub">A complete ecosystem with dedicated portals for every stakeholder</p>
        </div>

        <div class="hilm-grid-4">
            <?php foreach ($audience as $a): ?>
                <div class="hilm-feat-card hilm-feat-card--center">
                    <div class="hilm-feat-badge hilm-feat-badge--<?php echo $a['tone']; ?>" aria-hidden="true"><?php echo $a['icon']; ?></div>
                    <h3 class="hilm-feat-title"><?php echo s($a['title']); ?></h3>
                    <p class="hilm-feat-text"><?php echo s($a['text']); ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Ready to Start Your Journey? Dark Navy CTA -->
        <div class="hilm-dark-cta">
            <div class="hilm-dark-cta__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="32" height="32">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/>
                </svg>
            </div>
            <h2 class="hilm-dark-cta__title">Ready to Start Your Journey?</h2>
            <p class="hilm-dark-cta__sub">
                Join thousands of students learning Islamic education through our structured, teacher-led platform.
            </p>
            <div class="hilm-cta-row">
                <?php
                echo \local_hilm_button\renderer::solid('BROWSE COURSES', $coursesurl, [
                    'surface' => 'dark',
                    'size' => 'md',
                    'iconhtml' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="15" height="15" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.5C10.5 5.3 8.2 4.8 6 5v12.5c2.2-.2 4.5.3 6 1.5m0-12.5c1.5-1.2 3.8-1.7 6-1.5v12.5c-2.2-.2-4.5.3-6 1.5m0-12.5V19"/></svg>',
                ]);
                echo \local_hilm_button\renderer::outline('SIGN UP FREE', $signupurl, [
                    'surface' => 'dark',
                    'size' => 'md',
                    'iconhtml' => '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" width="15" height="15" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 10h12m0 0l-4.5-4.5M16 10l-4.5 4.5"/></svg>',
                ]);
                ?>
            </div>
        </div>
    </div>
</section>
<?php
echo $OUTPUT->footer();
