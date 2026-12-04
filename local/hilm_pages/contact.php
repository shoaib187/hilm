<?php
// This file is part of Moodle - http://moodle.org/
//
// Fully Functional Contact Us Page for HILM Institute.
// Saves real inquiries into mdl_local_hilm_contact_messages, notifies Admin,
// reuses local_hilm_input & local_hilm_button, and links Admins to the Inbox.

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php'))
    ? $_SERVER['DOCUMENT_ROOT'] . '/config.php'
    : __DIR__ . '/../../config.php');

$PAGE->set_url(new moodle_url('/local/hilm_pages/contact.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('public');
$PAGE->add_body_class('hilm-page-fullbleed');
$PAGE->set_title('Contact Us — HILM Institute');
$PAGE->set_heading('Contact Us');

$sentref = trim(optional_param('sent', '', PARAM_ALPHANUMEXT));
$fullname = trim(optional_param('fullname', (isloggedin() && !isguestuser()) ? fullname($USER) : '', PARAM_TEXT));
$email = trim(optional_param('email', (isloggedin() && !isguestuser()) ? $USER->email : '', PARAM_RAW_TRIMMED));
$subject = trim(optional_param('subject', '', PARAM_TEXT));
$message = trim(optional_param('message', '', PARAM_TEXT));

$errors = [];
$globalerror = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey()) {
    if ($fullname === '' || core_text::strlen($fullname) < 2) {
        $errors['fullname'] = 'Please enter your full name.';
    }

    if ($email === '' || !validate_email($email)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    $msglen = core_text::strlen($message);
    if ($msglen < 5) {
        $errors['message'] = 'Please write a message (at least 5 characters).';
    } else if ($msglen > 1000) {
        $errors['message'] = 'Message must be 1000 characters or fewer.';
    }

    if (empty($errors)) {
        $ticketref = 'HILM-MSG-' . strtoupper(substr(md5(uniqid('', true)), 0, 8));
        $record = (object)[
            'ticketref'   => $ticketref,
            'fullname'    => $fullname,
            'email'       => core_text::strtolower($email),
            'subject'     => $subject !== '' ? $subject : 'General Inquiry',
            'message'     => $message,
            'userid'      => (isloggedin() && !isguestuser()) ? (int)$USER->id : 0,
            'status'      => 'new',
            'adminreply'  => '',
            'timecreated' => time(),
            'timereplied' => 0,
        ];

        $msgid = $DB->insert_record('local_hilm_contact_messages', $record);

        // Audit log entry if table exists.
        if ($DB->get_manager()->table_exists('local_hilm_audit_log')) {
            try {
                $DB->insert_record('local_hilm_audit_log', (object)[
                    'actorid'     => $record->userid,
                    'action'      => 'contact_message_submitted',
                    'entitytype'  => 'contact_message',
                    'entityid'    => $msgid,
                    'oldvalue'    => null,
                    'newvalue'    => json_encode(['ticketref' => $ticketref, 'email' => $record->email, 'subject' => $record->subject]),
                    'timecreated' => time(),
                ]);
            } catch (Throwable $e) {
                // Never block user inquiry submission if audit log write fails.
            }
        }

        // Notify primary site admin via Moodle email (safe try/catch for local dev without SMTP).
        try {
            $admin = get_admin();
            if ($admin) {
                $noreply = core_user::get_noreply_user();
                $mailsubj = '[HILM Contact ' . $ticketref . '] ' . $record->subject;
                $mailbody = "New Contact Us inquiry received:\n\n"
                    . "Ticket: {$ticketref}\n"
                    . "From: {$record->fullname} <{$record->email}>\n"
                    . "Subject: {$record->subject}\n\n"
                    . "Message:\n{$record->message}\n\n"
                    . "Manage in Admin Inbox: " . (new moodle_url('/contact-inquiries'))->out(false);
                @email_to_user($admin, $noreply, $mailsubj, $mailbody);
            }
        } catch (Throwable $e) {
            // Do not fail submission if local mail transport is not configured.
        }

        redirect(new moodle_url('/contact', ['sent' => $ticketref]));
    }
}

$coursesurl = (new moodle_url('/course/index.php'))->out(false);
$abouturl = (new moodle_url('/about'))->out(false);
$donateurl = (new moodle_url('/donate'))->out(false);
$howurl = (new moodle_url('/support'))->out(false) . '#faq';
$inboxurl = (new moodle_url('/contact-inquiries'))->out(false);
$isadmin = is_siteadmin();
$newcount = $isadmin ? $DB->count_records('local_hilm_contact_messages', ['status' => 'new']) : 0;

$planesvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="16" height="16" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 3L10 14M21 3l-6.5 18-4.5-7-7-4.5L21 3z"/></svg>';

echo $OUTPUT->header();
?>
<!-- 1. Royal Navy Hero -->
<section class="hilm-page-hero">
    <div class="hilm-container">
        <div class="hilm-page-hero__inner">
            <div class="hilm-page-hero__bismillah" lang="ar" dir="rtl">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
            <h1 class="hilm-page-hero__title">Contact Us</h1>
            <p class="hilm-page-hero__sub">
                Have questions about our courses or want to learn more about HILM Institute? We'd love to hear from you. Reach out to us through any of the channels below.
            </p>
        </div>
    </div>
</section>

<!-- 2. Main Contact Area -->
<section class="hilm-section hilm-section--light" style="padding-top: 2.75rem; padding-bottom: 1rem;">
    <div class="hilm-container">
        <div class="hilm-contact-grid">
            <!-- Left: Send Us a Message Card -->
            <div class="hilm-contact-card">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; margin-bottom:1.35rem;">
                    <h2 class="hilm-contact-card__title" style="margin:0;">Send Us a Message</h2>
                    <?php if ($isadmin): ?>
                        <a href="<?php echo $inboxurl; ?>" class="hilm-badge hilm-badge-gold text-decoration-none">
                            <i class="fa fa-inbox"></i> Admin Inbox (<?php echo (int)$newcount; ?> new)
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ($sentref !== ''): ?>
                    <div class="hilm-auth-alert hilm-auth-alert--success mb-3" role="status">
                        <strong>JazakAllah Khair!</strong> Your message has been received (Reference: <strong><?php echo s($sentref); ?></strong>). Our team will respond shortly.
                    </div>
                <?php endif; ?>

                <?php if ($globalerror !== ''): ?>
                    <div class="hilm-auth-alert hilm-auth-alert--error mb-3" role="alert"><?php echo s($globalerror); ?></div>
                <?php endif; ?>

                <form method="post" action="<?php echo (new moodle_url('/contact'))->out(false); ?>" novalidate>
                    <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>" />

                    <div class="hilm-contact-two-col">
                        <div>
                            <?php
                            echo \local_hilm_input\renderer::text('fullname', 'Full Name', [
                                'id' => 'contact_fullname',
                                'placeholder' => 'Your full name',
                                'value' => $fullname,
                                'required' => true,
                                'autocomplete' => 'name',
                                'error' => $errors['fullname'] ?? '',
                            ]);
                            ?>
                        </div>
                        <div>
                            <?php
                            echo \local_hilm_input\renderer::email('email', 'Email Address', [
                                'id' => 'contact_email',
                                'icon' => 'none',
                                'placeholder' => 'your@email.com',
                                'value' => $email,
                                'required' => true,
                                'autocomplete' => 'email',
                                'error' => $errors['email'] ?? '',
                            ]);
                            ?>
                        </div>
                    </div>

                    <?php
                    echo \local_hilm_input\renderer::text('subject', 'Subject', [
                        'id' => 'contact_subject',
                        'placeholder' => 'What is this regarding?',
                        'value' => $subject,
                    ]);

                    echo \local_hilm_input\renderer::textarea('message', 'Message', [
                        'id' => 'contact_message',
                        'placeholder' => 'Write your message here...',
                        'value' => $message,
                        'rows' => 5,
                        'required' => true,
                        'error' => $errors['message'] ?? '',
                    ]);
                    ?>
                    <div class="hilm-char-count"><span id="hilmMsgCount"><?php echo (int)core_text::strlen($message); ?></span>/1000</div>

                    <?php
                    echo \local_hilm_button\renderer::solid('SEND MESSAGE', '', [
                        'id' => 'hilmSendMsgBtn',
                        'type' => 'submit',
                        'surface' => 'light',
                        'size' => 'md',
                        'iconhtml' => $planesvg,
                        'extraclass' => 'hilm-auth-submit',
                    ]);
                    ?>
                </form>
            </div>

            <!-- Right: Royal Navy Get in Touch Sidebar -->
            <aside class="hilm-contact-sidebar">
                <h3>Get in Touch</h3>

                <div class="hilm-sidebar-block">
                    <div class="hilm-sidebar-label">
                        <i class="fa fa-clock-o" aria-hidden="true"></i>
                        <span>Office Hours</span>
                    </div>
                    <div class="hilm-hours-row"><span>Monday - Friday</span><span>9:00 AM - 6:00 PM</span></div>
                    <div class="hilm-hours-row"><span>Saturday</span><span>10:00 AM - 4:00 PM</span></div>
                    <div class="hilm-hours-row" style="margin-bottom:0;"><span>Sunday</span><span>Closed</span></div>
                </div>

                <div class="hilm-sidebar-block">
                    <div class="hilm-sidebar-label">Connect With Us</div>
                    <div class="hilm-social-circles">
                        <a href="#" class="hilm-social-circle" aria-label="Facebook"><i class="fa fa-facebook"></i></a>
                        <a href="#" class="hilm-social-circle" aria-label="Twitter"><i class="fa fa-twitter"></i></a>
                        <a href="#" class="hilm-social-circle" aria-label="Instagram"><i class="fa fa-instagram"></i></a>
                        <a href="#" class="hilm-social-circle" aria-label="YouTube"><i class="fa fa-youtube-play"></i></a>
                        <a href="#" class="hilm-social-circle" aria-label="LinkedIn"><i class="fa fa-linkedin"></i></a>
                    </div>
                </div>

                <div class="hilm-sidebar-block">
                    <div class="hilm-sidebar-label">Quick Links</div>
                    <ul class="hilm-quick-links">
                        <li><a href="<?php echo $coursesurl; ?>"><span>&rsaquo;</span> Browse Courses</a></li>
                        <li><a href="<?php echo $abouturl; ?>"><span>&rsaquo;</span> About HILM</a></li>
                        <li><a href="<?php echo $donateurl; ?>"><span>&rsaquo;</span> Donate</a></li>
                        <li><a href="<?php echo $howurl; ?>"><span>&rsaquo;</span> FAQ</a></li>
                    </ul>
                </div>
            </aside>
        </div>

        <!-- 3. 4-Column Contact Info Strip -->
        <div class="hilm-info-strip">
            <a href="mailto:info@hilminstitute.com" class="hilm-info-card">
                <span class="hilm-info-card__icon" aria-hidden="true"><i class="fa fa-envelope-o"></i></span>
                <div class="hilm-info-card__label">Email</div>
                <div class="hilm-info-card__val">info@hilminstitute.com</div>
            </a>
            <a href="tel:+921234567890" class="hilm-info-card">
                <span class="hilm-info-card__icon" aria-hidden="true"><i class="fa fa-phone"></i></span>
                <div class="hilm-info-card__label">Phone</div>
                <div class="hilm-info-card__val">+92-123-4567890</div>
            </a>
            <a href="https://wa.me/921234567890" target="_blank" rel="noopener noreferrer" class="hilm-info-card">
                <span class="hilm-info-card__icon" aria-hidden="true"><i class="fa fa-whatsapp"></i></span>
                <div class="hilm-info-card__label">WhatsApp</div>
                <div class="hilm-info-card__val">+92-123-4567890</div>
            </a>
            <div class="hilm-info-card">
                <span class="hilm-info-card__icon" aria-hidden="true"><i class="fa fa-map-marker"></i></span>
                <div class="hilm-info-card__label">Address</div>
                <div class="hilm-info-card__val">Islamabad, Pakistan</div>
            </div>
        </div>

        <!-- 4. Interactive Map Container -->
        <div class="hilm-map-box" id="hilmMapBox">
            <div class="hilm-map-placeholder" id="hilmMapPlaceholder">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.7 7-11a7 7 0 10-14 0c0 5.3 7 11 7 11z" />
                    <circle cx="12" cy="10" r="2.5" />
                </svg>
                <div class="hilm-map-title">Find us in Islamabad, Pakistan</div>
                <div class="hilm-map-sub">Interactive map will be loaded here</div>
                <?php
                echo \local_hilm_button\renderer::outline('Load Interactive Map', '', [
                    'id' => 'hilmLoadMapBtn',
                    'type' => 'button',
                    'surface' => 'light',
                    'size' => 'sm',
                ]);
                ?>
            </div>
        </div>
    </div>
</section>

<script>
(function() {
    var msgField = document.getElementById('contact_message');
    var countEl = document.getElementById('hilmMsgCount');
    if (msgField && countEl) {
        msgField.setAttribute('maxlength', '1000');
        var updateCount = function() {
            if (msgField.value.length > 1000) {
                msgField.value = msgField.value.slice(0, 1000);
            }
            countEl.textContent = String(msgField.value.length);
        };
        msgField.addEventListener('input', updateCount);
        updateCount();
    }

    var mapBtn = document.getElementById('hilmLoadMapBtn');
    var mapBox = document.getElementById('hilmMapBox');
    if (mapBtn && mapBox) {
        mapBtn.addEventListener('click', function() {
            mapBox.innerHTML = '<iframe class="hilm-map-iframe" title="HILM Institute Islamabad Map" loading="lazy" src="https://www.openstreetmap.org/export/embed.html?bbox=72.98%2C33.63%2C73.14%2C33.74&layer=mapnik&marker=33.6844%2C73.0479"></iframe>';
        });
    }
})();
</script>
<?php
echo $OUTPUT->footer();
