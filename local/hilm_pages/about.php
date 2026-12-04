<?php
// This file is part of Moodle - http://moodle.org/
//
// About Us page for HILM Institute — pixel-matched to reference design.
// Reuses theme_hilm public layout and local_hilm_button.

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php'))
    ? $_SERVER['DOCUMENT_ROOT'] . '/config.php'
    : __DIR__ . '/../../config.php');

$PAGE->set_url(new moodle_url('/local/hilm_pages/about.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('public');
$PAGE->add_body_class('hilm-page-fullbleed');
$PAGE->set_title('About Us — HILM Institute');
$PAGE->set_heading('About Us');

$coursesurl = (new moodle_url('/course/index.php'))->out(false);
$contacturl = (new moodle_url('/contact'))->out(false);

$management = [
    [
        'name' => 'Maulana Attique Tariq',
        'role' => 'CEO Hilm Institute',
        'bio' => 'Leading Hilm Institute with vision and dedication to Islamic education.',
        'initials' => 'AT',
        'tone' => 'navy',
    ],
    [
        'name' => 'Nasir Abbas',
        'role' => 'Board Director',
        'bio' => "Strategic leader guiding the institute's growth and development.",
        'initials' => 'NA',
        'tone' => 'slate',
    ],
    [
        'name' => 'Jawad Waheed',
        'role' => 'Board Director',
        'bio' => 'Visionary leader committed to Islamic education and community development.',
        'initials' => 'JW',
        'tone' => 'emerald',
    ],
    [
        'name' => 'Zarrar Khan',
        'role' => 'Board Director | Speaker',
        'bio' => 'Dynamic speaker and educator inspiring students worldwide.',
        'initials' => 'ZK',
        'tone' => 'dark',
    ],
];

$faculty = [
    ['name' => 'Mufti Sajid Shafi', 'role' => 'Senior Faculty', 'initials' => 'SS', 'tone' => 'navy'],
    ['name' => 'Molana Yousaf', 'role' => 'Faculty Member', 'initials' => 'MY', 'tone' => 'slate'],
    ['name' => 'Mufti Sufyan', 'role' => 'Faculty Member', 'initials' => 'MS', 'tone' => 'emerald'],
    ['name' => 'Molana Hamza', 'role' => 'Faculty Member', 'initials' => 'MH', 'tone' => 'dark'],
];

echo $OUTPUT->header();
?>
<!-- 1. Royal Navy Hero -->
<section class="hilm-page-hero">
    <div class="hilm-container">
        <div class="hilm-page-hero__inner">
            <div class="hilm-page-hero__bismillah" lang="ar" dir="rtl">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
            <h1 class="hilm-page-hero__title">About Us</h1>
            <p class="hilm-page-hero__sub">Learn about our mission, vision, and the dedicated team behind HILM Institute.</p>
        </div>
    </div>
</section>

<!-- 2. Who We Are Card -->
<section class="hilm-section hilm-section--light">
    <div class="hilm-container">
        <div class="hilm-who-card">
            <div class="hilm-section-head" style="margin-bottom: 1.75rem;">
                <div class="hilm-ornament">ABOUT US</div>
                <h2 class="hilm-sec-title">Who We Are</h2>
            </div>

            <div class="hilm-who-body">
                <p>
                    <span class="hilm-dropcap">H</span><strong>ILM Institute</strong> stands as a distinguished Islamic educational establishment, established by the revered <strong>Hazrat Dr. Shahid Avais Sahab (ra)</strong>.
                </p>
                <p>
                    We provide a diverse range of courses in Islamic studies tailored for students and busy professionals alike. Our institution is dedicated to nurturing individuals who harbor profound love for Allah (SWT), their hearts enriched with the wisdom of Prophet Muhammad (PBUH) and their souls resonating with the teachings of the Quran, Sunnah, and Tazkia-e-Nafs.
                </p>
                <p>
                    Our vision is to shape these individuals into visionary leaders, poised to spearhead the renaissance of Islam.
                </p>

                <blockquote class="hilm-who-quote">
                    &ldquo;HILM Institute, established by the esteemed Hazrat Dr. Shahid Avais Sahab (RA), is a leading Islamic educational institution offering a diverse range of courses tailored for students, professionals and business leaders.&rdquo;
                </blockquote>

                <div class="text-center">
                    <?php
                    echo \local_hilm_button\renderer::solid('JOIN OUR CLASS!', $coursesurl, [
                        'surface' => 'light',
                        'size' => 'md',
                        'icon' => 'arrow-right',
                    ]);
                    ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3. Our Mission & Our Vision Band -->
<section class="hilm-mv-band">
    <div class="hilm-container">
        <div class="hilm-mv-grid">
            <div class="hilm-mv-card">
                <div class="hilm-mv-head">
                    <span class="hilm-mv-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l2.7 5.5 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.8 1-6.1-4.4-4.3 6.1-.9L12 3z" />
                        </svg>
                    </span>
                    <h2 class="hilm-mv-title">Our Mission</h2>
                </div>
                <p>
                    Our mission is to nurture individuals whose hearts are deeply connected to Allah (SWT), inspired by the noble character and teachings of Prophet Muhammad, and guided by the wisdom of the Quran, Sunnah, and Tazkiyah al-Nafs.
                </p>
                <p>
                    We strive to develop spiritually aware, morally grounded, and visionary leaders who contribute positively to society and play a meaningful role in the revival of Islamic values in the modern world.
                </p>
            </div>

            <div class="hilm-mv-card">
                <div class="hilm-mv-head">
                    <span class="hilm-mv-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M3.6 9h16.8M3.6 15h16.8M12 3a14.5 14.5 0 010 18M12 3a14.5 14.5 0 000 18" />
                        </svg>
                    </span>
                    <h2 class="hilm-mv-title">Our Vision</h2>
                </div>
                <p>
                    Our vision is to inspire and empower a generation firmly rooted in faith, enriched with authentic Islamic knowledge, and guided by the noble teachings and wisdom of Prophet Muhammad.
                </p>
                <p>
                    We aspire to cultivate individuals who embody Islamic values and contribute to spreading the message of Islam with wisdom, compassion, and purpose across the world.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- 4. Hadith Quote -->
<section class="hilm-section hilm-section--cream">
    <div class="hilm-container">
        <div class="hilm-hadith-box">
            <div class="hilm-hadith-mark" aria-hidden="true">&ldquo;</div>
            <p class="hilm-hadith-text">
                &ldquo;The best charity is that a Muslim learns knowledge and then teaches it to his Muslim brother.&rdquo;
            </p>
            <div class="hilm-hadith-ref">[Sunan Ibn Majah, Hadith 243]</div>
        </div>
    </div>
</section>

<!-- 5. Management -->
<section class="hilm-section hilm-section--cream" style="padding-top: 1.5rem;">
    <div class="hilm-container">
        <div class="hilm-section-head">
            <div class="hilm-ornament">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" d="M17 20v-1.5a3.5 3.5 0 00-3.5-3.5h-5A3.5 3.5 0 005 18.5V20M11 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7zm8 9v-1a3 3 0 00-2-2.8M16.5 4.3a3 3 0 010 5.4" />
                </svg>
            </div>
            <h2 class="hilm-sec-title">Management</h2>
            <p class="hilm-sec-sub">Our dedicated leadership team guiding HILM Institute towards excellence</p>
        </div>

        <div class="hilm-team-grid">
            <?php foreach ($management as $member): ?>
                <div class="hilm-team-card">
                    <div class="hilm-team-avatar hilm-team-avatar--<?php echo s($member['tone']); ?>" aria-hidden="true">
                        <span class="hilm-team-initials"><?php echo s($member['initials']); ?></span>
                    </div>
                    <h3 class="hilm-team-name"><?php echo s($member['name']); ?></h3>
                    <div class="hilm-team-role"><?php echo s($member['role']); ?></div>
                    <p class="hilm-team-bio"><?php echo s($member['bio']); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 6. Faculty -->
<section class="hilm-section hilm-section--light">
    <div class="hilm-container">
        <div class="hilm-section-head">
            <div class="hilm-ornament">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4L2 9l10 5 10-5-10-5zm-6 7.5V16c0 1.8 2.7 3.2 6 3.2s6-1.4 6-3.2v-4.5" />
                </svg>
            </div>
            <h2 class="hilm-sec-title">Faculty</h2>
            <p class="hilm-sec-sub">Our esteemed faculty members dedicated to providing authentic Islamic education</p>
        </div>

        <div class="hilm-team-grid">
            <?php foreach ($faculty as $member): ?>
                <div class="hilm-team-card">
                    <div class="hilm-team-avatar hilm-team-avatar--<?php echo s($member['tone']); ?>" aria-hidden="true">
                        <span class="hilm-team-initials"><?php echo s($member['initials']); ?></span>
                    </div>
                    <h3 class="hilm-team-name"><?php echo s($member['name']); ?></h3>
                    <div class="hilm-team-role" style="margin-bottom: 0;"><?php echo s($member['role']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 7. Bottom Enroll CTA -->
<section class="hilm-enroll-cta">
    <div class="hilm-container">
        <div class="hilm-enroll-kicker">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="15" height="15" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.5C10.5 5.3 8.2 4.8 6 5v12.5c2.2-.2 4.5.3 6 1.5m0-12.5c1.5-1.2 3.8-1.7 6-1.5v12.5c-2.2-.2-4.5.3-6 1.5m0-12.5V19" />
            </svg>
            <span>ENROLL NOW</span>
        </div>
        <h2 class="hilm-enroll-title">Join Our Class!</h2>
        <p class="hilm-enroll-sub">
            Embark on a journey of Islamic knowledge and spiritual growth with HILM Institute. Transform your life through authentic learning.
        </p>
        <div class="hilm-cta-row">
            <?php
            echo \local_hilm_button\renderer::solid('BROWSE COURSES', $coursesurl, [
                'surface' => 'light',
                'size' => 'md',
                'icon' => 'arrow-right',
            ]);
            echo \local_hilm_button\renderer::outline('CONTACT US', $contacturl, [
                'surface' => 'light',
                'size' => 'md',
                'iconhtml' => '',
            ]);
            ?>
        </div>
    </div>
</section>
<?php
echo $OUTPUT->footer();
