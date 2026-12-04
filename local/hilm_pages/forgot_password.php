<?php
// This file is part of Moodle - http://moodle.org/
//
// Pixel-matched Forgot Password + Check Your Email flow for HILM Institute.
// Uses Moodle's real password reset token generation and reuses local_hilm_input & local_hilm_button.

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php'))
    ? $_SERVER['DOCUMENT_ROOT'] . '/config.php'
    : __DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/login/lib.php');

$PAGE->set_url(new moodle_url('/local/hilm_pages/forgot_password.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('login');
$PAGE->set_title('Forgot Password — HILM Institute');
$PAGE->set_heading('Forgot Password');

$email = trim(optional_param('email', '', PARAM_RAW_TRIMMED));
$sentemail = trim(optional_param('sent', '', PARAM_RAW_TRIMMED));
$resent = optional_param('resent', 0, PARAM_INT);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey()) {
    $isresend = (bool)optional_param('resend', 0, PARAM_INT);
    if ($email === '' || !validate_email($email)) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        // Trigger Moodle's real password reset token creation if an active matching user exists.
        // Never leak whether the email exists in the UI (standard security practice).
        $user = $DB->get_record('user', [
            'email' => core_text::strtolower($email),
            'mnethostid' => $CFG->mnet_localhost_id,
            'deleted' => 0,
            'suspended' => 0,
        ]);

        if ($user && !empty($user->confirmed) && !isguestuser($user)) {
            try {
                // Generate official Moodle reset record (30-min token in mdl_user_password_resets).
                $resetrecord = core_login_generate_password_reset($user);
                @send_password_change_confirmation_email($user, $resetrecord);
            } catch (Throwable $e) {
                // Keep UX smooth on local dev environments without SMTP configured.
            }
        }

        $params = ['sent' => core_text::strtolower($email)];
        if ($isresend) {
            $params['resent'] = 1;
        }
        redirect(new moodle_url('/forgot-password', $params));
    }
}

$loginurl = (new moodle_url('/sign-in'))->out(false);
$contacturl = (new moodle_url('/contact'))->out(false);
$selfurl = (new moodle_url('/forgot-password'))->out(false);

$keysvg = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.65 10A6 6 0 1011 16h1v2h2v2h4v-4l-4.35-4.35A5.95 5.95 0 0012.65 10zM7 11a2 2 0 110-4 2 2 0 010 4z"/></svg>';

echo $OUTPUT->header();
?>
<div class="hilm-auth-inner">
    <?php if ($sentemail !== '' && validate_email($sentemail)): ?>
        <!-- STEP 2: CHECK YOUR EMAIL -->
        <div class="hilm-auth-header" style="margin-bottom: 1.25rem;">
            <div class="hilm-fp-icon" style="margin-top: 0;"><?php echo $keysvg; ?></div>
            <h1 class="hilm-auth-title">Check Your Email</h1>
            <p class="hilm-auth-subtitle">We've sent you a password reset link</p>
        </div>

        <?php if ($resent): ?>
            <div class="hilm-auth-alert hilm-auth-alert--success mb-3" role="status">
                A fresh password reset link has been sent to <strong><?php echo s($sentemail); ?></strong>.
            </div>
        <?php endif; ?>

        <div class="text-center">
            <div class="hilm-fp-check-circle" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="12" r="9.5" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.2l2.3 2.3 4.8-5" />
                </svg>
            </div>

            <h2 style="font-family:'Jost',sans-serif; font-size:1.15rem; font-weight:700; color:#111827; margin:0 0 0.4rem;">
                Check Your Email
            </h2>
            <p style="font-family:'Jost',sans-serif; font-size:0.84rem; color:#4B5563; margin:0 0 0.25rem;">
                We have sent a password reset link to
            </p>
            <p style="font-family:'Jost',sans-serif; font-size:0.88rem; font-weight:700; color:#111827; margin:0;">
                <?php echo s($sentemail); ?>
            </p>
        </div>

        <div class="hilm-fp-important">
            <div class="hilm-fp-important__title">&#128204; Important:</div>
            <ul>
                <li>The reset link will expire in 30 minutes</li>
                <li>Check your spam folder if you do not receive the email</li>
                <li>For security, only use the link from this email</li>
            </ul>
        </div>

        <div class="hilm-auth-cta" style="margin-bottom: 1.1rem;">
            <?php
            echo \local_hilm_button\renderer::solid('BACK TO SIGN IN', $loginurl, [
                'surface' => 'light',
                'size' => 'md',
                'icon' => 'arrow-right',
                'extraclass' => 'hilm-auth-submit',
            ]);
            ?>
        </div>

        <form method="post" action="<?php echo $selfurl; ?>" class="text-center">
            <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>" />
            <input type="hidden" name="email" value="<?php echo s($sentemail); ?>" />
            <input type="hidden" name="resend" value="1" />
            <p class="hilm-auth-switch" style="margin-bottom: 0;">
                Did not receive the email?
                <button type="submit" class="hilm-auth-link hilm-auth-link--strong" style="background:none; border:none; padding:0; cursor:pointer;">Resend Email</button>
            </p>
        </form>

        <div class="hilm-fp-divider"></div>
        <p class="hilm-fp-support">
            Need help? <a href="<?php echo $contacturl; ?>" class="hilm-auth-link">Contact Support</a>
        </p>
    <?php else: ?>
        <!-- STEP 1: FORGOT PASSWORD -->
        <div class="hilm-auth-header" style="margin-bottom: 1.45rem;">
            <div class="hilm-auth-bismillah" lang="ar" dir="rtl" style="color: #253F75;">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
            <div class="hilm-fp-icon"><?php echo $keysvg; ?></div>
            <h1 class="hilm-auth-title">Forgot Password</h1>
            <p class="hilm-auth-subtitle">Reset your password securely</p>
        </div>

        <div class="hilm-fp-notice">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3zm0 2.18l6 2.25v4.66c0 4.03-2.67 7.82-6 8.83V4.18z"/>
            </svg>
            <span>Enter your registered email address and we will send you a secure link to reset your password.</span>
        </div>

        <form method="post" action="<?php echo $selfurl; ?>" novalidate>
            <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>" />

            <?php
            echo \local_hilm_input\renderer::email('email', 'Email Address', [
                'id' => 'fp_email',
                'icon' => 'email',
                'placeholder' => '',
                'value' => $email,
                'required' => true,
                'hidestar' => true,
                'autocomplete' => 'email',
                'error' => $errors['email'] ?? '',
            ]);
            ?>

            <ul class="hilm-fp-hints">
                <li>We will send a password reset link to your email</li>
                <li>The link will expire in 30 minutes</li>
                <li>Check your spam folder if you do not see it</li>
            </ul>

            <div class="hilm-auth-cta" style="margin-bottom: 1.15rem;">
                <?php
                echo \local_hilm_button\renderer::solid('SEND RESET LINK', '', [
                    'id' => 'hilmSendResetBtn',
                    'type' => 'submit',
                    'surface' => 'light',
                    'size' => 'md',
                    'icon' => 'arrow-right',
                    'extraclass' => 'hilm-auth-submit',
                ]);
                ?>
            </div>
        </form>

        <div class="text-center">
            <a href="<?php echo $loginurl; ?>" class="hilm-auth-guest-link">&larr; Back to Sign In</a>
        </div>

        <div class="hilm-fp-divider"></div>
        <p class="hilm-fp-support">
            Need help? <a href="<?php echo $contacturl; ?>" class="hilm-auth-link">Contact Support</a>
        </p>
    <?php endif; ?>
</div>
<?php
echo $OUTPUT->footer();
