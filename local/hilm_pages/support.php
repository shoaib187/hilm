<?php
// This file is part of Moodle - http://moodle.org/
//
// Support Center page for HILM Institute — pixel-matched to reference design.
// Features interactive Contact Support channels, Help Resources, and tabbed FAQ accordions.

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php'))
    ? $_SERVER['DOCUMENT_ROOT'] . '/config.php'
    : __DIR__ . '/../../config.php');

$PAGE->set_url(new moodle_url('/local/hilm_pages/support.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('public');
$PAGE->add_body_class('hilm-page-fullbleed');
$PAGE->set_title('Support Center — HILM Institute');
$PAGE->set_heading('Support Center');

$contacturl = (new moodle_url('/contact'))->out(false);
$howurl = (new moodle_url('/how-it-works'))->out(false);
$parenturl = (new moodle_url('/parent-portal'))->out(false);
$verifyurl = (new moodle_url('/verify-certificate'))->out(false);

$faqs = [
    'general' => [
        [
            'q' => 'What is HILM Institute?',
            'a' => 'HILM Institute is a structured Islamic educational establishment founded by Hazrat Dr. Shahid Avais Sahab (ra). Our Moodle-powered Learning Management System combines live teacher-led Zoom classes, controlled recorded lectures, assignments, exams, parent monitoring, and verified course completion certificates.',
        ],
        [
            'q' => 'How is HILM different from other online learning platforms?',
            'a' => 'Unlike self-paced video marketplaces, every HILM course runs in dedicated teacher-led batches. Students learn together on a structured schedule with live classes, attendance tracking, controlled lecture releases by admin, and direct academic guidance.',
        ],
        [
            'q' => 'What languages are supported on the platform?',
            'a' => 'HILM LMS supports English (EN), Urdu (UR — full RTL), Arabic (AR — full RTL), and French (FR). You can switch the interface language at any time from the globe menu in the top navigation bar.',
        ],
        [
            'q' => "Can parents monitor their child's progress?",
            'a' => "Yes. Approved parents have access to the dedicated Parent Monitoring Portal where they can view their linked child's live attendance records, grades, and batch progress, and message teachers directly while respecting private student notes.",
        ],
    ],
    'payments' => [
        [
            'q' => 'How do I enroll in a course and pay fees?',
            'a' => 'Browse our Courses catalog, choose your desired course, and submit your enrollment request. You can complete tuition payment via online card payment or manual bank transfer, after which our admin team verifies your payment and assigns you to the next batch.',
        ],
        [
            'q' => 'How does manual bank transfer verification work?',
            'a' => 'Upload your transfer reference during enrollment. Your status enters the Waiting for Verification queue until an administrator confirms receipt and places you in an active teacher-led batch.',
        ],
        [
            'q' => 'Are donations separate from student tuition fees?',
            'a' => 'Yes. Charitable contributions (Zakat, Sadaqah, Sponsor a Student, and General Donations) are recorded in a financially isolated charitable ledger and never mixed with course fee records.',
        ],
        [
            'q' => 'Do I receive a digital receipt after donating?',
            'a' => 'Every donation immediately generates a printable digital receipt with a unique HILM-DON-* transaction reference code.',
        ],
    ],
    'courses' => [
        [
            'q' => 'How are batches structured at HILM Institute?',
            'a' => 'A course is the academic curriculum, while a batch is a live cohort of students taking that course together with an assigned teacher and fixed timetable (for example, Batch Sep 2026).',
        ],
        [
            'q' => 'When are recorded lectures released?',
            'a' => 'To keep every batch synchronized, recorded lectures are released by administration according to each batch\'s live class progress rather than dumped all at once.',
        ],
        [
            'q' => 'How do I join live Zoom classes?',
            'a' => 'Teachers schedule and send Zoom class invitations directly to your batch or individual account. You will see upcoming class join links, passcodes, and preparation notes inside your My Batches dashboard.',
        ],
        [
            'q' => 'How is attendance tracked?',
            'a' => 'Teachers mark live session attendance in every batch session. Attendance summaries are visible to the student, approved parents, and administrators.',
        ],
    ],
    'technical' => [
        [
            'q' => 'What are the technical requirements for live classes?',
            'a' => 'You need a modern web browser (Chrome, Edge, Safari, or Firefox), a stable broadband internet connection, and the Zoom desktop or mobile app for interactive live sessions.',
        ],
        [
            'q' => 'I forgot my password — how do I reset it?',
            'a' => 'Click "Forgot password?" on the Sign In page, enter your registered email address, and we will send a secure password reset link valid for 30 minutes.',
        ],
        [
            'q' => 'Can I access HILM LMS on mobile and tablet devices?',
            'a' => 'Yes. All HILM pages — including courses, live Zoom invites, parent portal, donations, and certificates — are fully responsive across desktop, tablet, and mobile browsers.',
        ],
    ],
    'certificates' => [
        [
            'q' => 'How do I earn my Course Completion Certificate?',
            'a' => 'Once you satisfy all academic, attendance, and examination requirements for your course batch, your personalized Andalusian Heritage Gold PDF certificate becomes available to download directly from your course page.',
        ],
        [
            'q' => 'How can an employer or institution verify my certificate?',
            'a' => 'Every HILM certificate carries a unique verification code printed on the document. Anyone can validate its authenticity instantaneously on our public Certificate Verification portal.',
        ],
        [
            'q' => 'What details appear on the official HILM certificate?',
            'a' => 'Your certificate displays your full name, completed course title, official completion date, unique verification ID, and HILM Institute academic sign-off.',
        ],
    ],
];

echo $OUTPUT->header();
?>
<!-- 1. Royal Navy Hero -->
<section class="hilm-page-hero">
    <div class="hilm-container">
        <div class="hilm-page-hero__inner">
            <div class="hilm-page-hero__bismillah" lang="ar" dir="rtl">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
            <h1 class="hilm-page-hero__title">Support Center</h1>
            <p class="hilm-page-hero__sub">
                We are here to help you with any questions or issues you might have about the HILM platform.
            </p>
        </div>
    </div>
</section>

<!-- 2. Main Support Content -->
<section class="hilm-section hilm-section--light" style="padding-top: 3rem; padding-bottom: 1rem;">
    <div class="hilm-container">
        <!-- Contact Support -->
        <div class="hilm-section-head" style="margin-bottom: 2rem;">
            <h2 class="hilm-sec-title" style="color: #111827;">Contact Support</h2>
            <p class="hilm-sec-sub">Choose the best way to reach us</p>
        </div>

        <div class="hilm-support-channels">
            <div class="hilm-channel-card">
                <div class="hilm-feat-badge hilm-feat-badge--slate" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="19" height="19">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a8 8 0 01-8 8H6l-3 2 1.2-4.2A8 8 0 1121 12z" />
                        <circle cx="9.5" cy="12" r="0.8" fill="currentColor" />
                        <circle cx="13" cy="12" r="0.8" fill="currentColor" />
                        <circle cx="16.5" cy="12" r="0.8" fill="currentColor" />
                    </svg>
                </div>
                <h3 class="hilm-channel-title">Live Chat</h3>
                <p class="hilm-channel-desc">Chat with our support team in real-time</p>
                <div class="hilm-channel-meta">Available 24/7</div>
                <button type="button" class="hilm-channel-link hilm-channel-link--slate hilm-open-ai-trigger">Start Chat &rarr;</button>
            </div>

            <div class="hilm-channel-card">
                <div class="hilm-feat-badge hilm-feat-badge--mint" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="19" height="19">
                        <rect x="3" y="5.5" width="18" height="13" rx="2" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7l8 6 8-6" />
                    </svg>
                </div>
                <h3 class="hilm-channel-title">Email Support</h3>
                <p class="hilm-channel-desc">Send us an email and we'll respond within 24 hours</p>
                <div class="hilm-channel-meta">Response within 24 hours</div>
                <a href="<?php echo $contacturl; ?>" class="hilm-channel-link hilm-channel-link--mint">Send Email &rarr;</a>
            </div>

            <div class="hilm-channel-card">
                <div class="hilm-feat-badge hilm-feat-badge--sky" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="19" height="19">
                        <rect x="7" y="3" width="10" height="18" rx="2" />
                        <path stroke-linecap="round" d="M11 17.5h2" />
                    </svg>
                </div>
                <h3 class="hilm-channel-title">Phone Support</h3>
                <p class="hilm-channel-desc">Call us during business hours for immediate assistance</p>
                <div class="hilm-channel-meta">Mon-Fri: 9AM - 6PM</div>
                <a href="tel:+921234567890" class="hilm-channel-link hilm-channel-link--sky">Call Now &rarr;</a>
            </div>

            <div class="hilm-channel-card">
                <div class="hilm-feat-badge hilm-feat-badge--amber" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="19" height="19">
                        <rect x="4" y="8" width="16" height="11" rx="3" />
                        <path stroke-linecap="round" d="M12 4v4M9 13h.01M15 13h.01M9.5 16.5h5" />
                    </svg>
                </div>
                <h3 class="hilm-channel-title">AI Assistant</h3>
                <p class="hilm-channel-desc">Get instant answers to common questions</p>
                <div class="hilm-channel-meta">Available 24/7</div>
                <button type="button" class="hilm-channel-link hilm-channel-link--amber hilm-open-ai-trigger">Ask AI &rarr;</button>
            </div>
        </div>

        <!-- Help Resources -->
        <div class="hilm-section-head" style="margin-bottom: 1.85rem;">
            <h2 class="hilm-sec-title" style="color: #111827;">Help Resources</h2>
            <p class="hilm-sec-sub">Guides and documentation to help you get started</p>
        </div>

        <div class="hilm-grid-3">
            <a href="<?php echo $howurl; ?>" class="hilm-resource-card">
                <div class="hilm-feat-badge hilm-feat-badge--slate" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><circle cx="12" cy="12" r="9"/><path d="M10 8.5l6 3.5-6 3.5v-7z"/></svg>
                </div>
                <div>
                    <h3 class="hilm-feat-title">Getting Started Guide</h3>
                    <p class="hilm-feat-text">Learn the basics of using the HILM platform</p>
                </div>
            </a>

            <a href="#faq" class="hilm-resource-card hilm-jump-faq" data-faq-tab="courses">
                <div class="hilm-feat-badge hilm-feat-badge--mint" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.5C10.5 5.3 8.2 4.8 6 5v12.5c2.2-.2 4.5.3 6 1.5m0-12.5c1.5-1.2 3.8-1.7 6-1.5v12.5c-2.2-.2-4.5.3-6 1.5m0-12.5V19"/></svg>
                </div>
                <div>
                    <h3 class="hilm-feat-title">Student Handbook</h3>
                    <p class="hilm-feat-text">Complete guide for students on the platform</p>
                </div>
            </a>

            <a href="<?php echo $parenturl; ?>" class="hilm-resource-card">
                <div class="hilm-feat-badge hilm-feat-badge--sky" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" d="M17 20v-1.5a3.5 3.5 0 00-3.5-3.5h-5A3.5 3.5 0 005 18.5V20M11 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7z"/></svg>
                </div>
                <div>
                    <h3 class="hilm-feat-title">Parent Guide</h3>
                    <p class="hilm-feat-text">How to monitor your child's progress</p>
                </div>
            </a>

            <a href="#faq" class="hilm-resource-card hilm-jump-faq" data-faq-tab="payments">
                <div class="hilm-feat-badge hilm-feat-badge--amber" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18"/></svg>
                </div>
                <div>
                    <h3 class="hilm-feat-title">Payment Guide</h3>
                    <p class="hilm-feat-text">Understanding enrollment and payment process</p>
                </div>
            </a>

            <a href="#faq" class="hilm-resource-card hilm-jump-faq" data-faq-tab="technical">
                <div class="hilm-feat-badge hilm-feat-badge--purple" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.9-3 9.2-7 10.5C8 20.2 5 15.9 5 11V6l7-3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.2l1.8 1.8 3.5-3.8"/></svg>
                </div>
                <div>
                    <h3 class="hilm-feat-title">Technical Requirements</h3>
                    <p class="hilm-feat-text">System requirements for live classes</p>
                </div>
            </a>

            <a href="<?php echo $verifyurl; ?>" class="hilm-resource-card">
                <div class="hilm-feat-badge hilm-feat-badge--rose" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><circle cx="12" cy="9" r="5"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 13.5L8 21l4-2 4 2-1.5-7.5"/></svg>
                </div>
                <div>
                    <h3 class="hilm-feat-title">Certificate Verification</h3>
                    <p class="hilm-feat-text">How to verify your certificate</p>
                </div>
            </a>
        </div>

        <!-- Frequently Asked Questions -->
        <div id="faq" class="hilm-section-head" style="margin-bottom: 1.5rem;">
            <h2 class="hilm-sec-title" style="color: #111827;">Frequently Asked Questions</h2>
            <p class="hilm-sec-sub">Find quick answers to common questions</p>
        </div>

        <div class="hilm-faq-tabs" role="tablist" aria-label="FAQ categories">
            <button type="button" class="hilm-faq-tab is-active" data-tab="general" role="tab" aria-selected="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M9.5 9.5a2.5 2.5 0 014.5 1.5c0 1.5-2 2-2 3m0 3h.01"/></svg>
                <span>General</span>
            </button>
            <button type="button" class="hilm-faq-tab" data-tab="payments" role="tab" aria-selected="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18"/></svg>
                <span>Enrollment &amp; Payments</span>
            </button>
            <button type="button" class="hilm-faq-tab" data-tab="courses" role="tab" aria-selected="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.5C10.5 5.3 8.2 4.8 6 5v12.5c2.2-.2 4.5.3 6 1.5m0-12.5c1.5-1.2 3.8-1.7 6-1.5v12.5c-2.2-.2-4.5.3-6 1.5m0-12.5V19"/></svg>
                <span>Courses &amp; Batches</span>
            </button>
            <button type="button" class="hilm-faq-tab" data-tab="technical" role="tab" aria-selected="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.9-3 9.2-7 10.5C8 20.2 5 15.9 5 11V6l7-3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.2l1.8 1.8 3.5-3.8"/></svg>
                <span>Technical Support</span>
            </button>
            <button type="button" class="hilm-faq-tab" data-tab="certificates" role="tab" aria-selected="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="9" r="5"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 13.5L8 21l4-2 4 2-1.5-7.5"/></svg>
                <span>Certificates</span>
            </button>
        </div>

        <div class="hilm-faq-list">
            <?php foreach ($faqs as $cat => $items): ?>
                <div class="hilm-faq-panel <?php echo $cat === 'general' ? 'is-active' : ''; ?>" data-panel="<?php echo s($cat); ?>">
                    <?php foreach ($items as $item): ?>
                        <div class="hilm-faq-item">
                            <button type="button" class="hilm-faq-q" aria-expanded="false">
                                <span class="hilm-faq-q__left">
                                    <span class="hilm-faq-q__icon" aria-hidden="true">?</span>
                                    <span><?php echo s($item['q']); ?></span>
                                </span>
                                <svg class="hilm-faq-q__chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                                </svg>
                            </button>
                            <div class="hilm-faq-a"><?php echo s($item['a']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
(function() {
    var tabs = document.querySelectorAll('.hilm-faq-tab');
    var panels = document.querySelectorAll('.hilm-faq-panel');

    function activateTab(tabName) {
        tabs.forEach(function(t) {
            var active = t.getAttribute('data-tab') === tabName;
            t.classList.toggle('is-active', active);
            t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach(function(p) {
            p.classList.toggle('is-active', p.getAttribute('data-panel') === tabName);
        });
    }

    tabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            activateTab(tab.getAttribute('data-tab'));
        });
    });

    document.querySelectorAll('.hilm-jump-faq').forEach(function(card) {
        card.addEventListener('click', function() {
            var targetTab = card.getAttribute('data-faq-tab');
            if (targetTab) {
                activateTab(targetTab);
            }
        });
    });

    document.querySelectorAll('.hilm-faq-q').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var item = btn.closest('.hilm-faq-item');
            if (!item) return;
            var opening = !item.classList.contains('is-open');
            item.classList.toggle('is-open', opening);
            btn.setAttribute('aria-expanded', opening ? 'true' : 'false');
        });
    });

    // Open live HILM AI Assistant widget (or fallback to Contact Us if disabled).
    document.querySelectorAll('.hilm-open-ai-trigger').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var aiBtn = document.getElementById('hilmAiToggle') || document.querySelector('.hilm-ai-fab button, .hilm-ai-toggle');
            if (aiBtn) {
                aiBtn.click();
            } else {
                window.location.href = <?php echo json_encode($contacturl); ?>;
            }
        });
    });
})();
</script>
<?php
echo $OUTPUT->footer();
