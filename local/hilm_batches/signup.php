<?php
// This file is part of Moodle - http://moodle.org/
//
// Pixel-matched HILM Institute Sign Up ("Join HILM Institute") page.
// Reuses local_hilm_input for all form inputs and local_hilm_button for the primary CTA.

require_once((!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/config.php'))
    ? $_SERVER['DOCUMENT_ROOT'] . '/config.php'
    : __DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/user/lib.php');

$PAGE->set_url(new moodle_url('/local/hilm_batches/signup.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('login');
$PAGE->set_title('Join HILM Institute — Sign Up');
$PAGE->set_heading('Join HILM Institute');

$fullname = trim(optional_param('fullname', '', PARAM_TEXT));
$email = trim(optional_param('email', '', PARAM_RAW_TRIMMED));
$password = optional_param('password', '', PARAM_RAW);
$confirmpassword = optional_param('confirmpassword', '', PARAM_RAW);
$role = optional_param('role', 'student', PARAM_ALPHA);
if (!in_array($role, ['student', 'parent', 'teacher'], true)) {
    $role = 'student';
}
$terms = optional_param('terms', 0, PARAM_INT);

$errors = [];
$globalerror = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey()) {
    if ($fullname === '' || core_text::strlen($fullname) < 2) {
        $errors['fullname'] = 'Please enter your full name.';
    }

    if ($email === '' || !validate_email($email)) {
        $errors['email'] = 'Please enter a valid email address.';
    } else if ($DB->record_exists('user', [
        'email' => core_text::strtolower($email),
        'mnethostid' => $CFG->mnet_localhost_id,
        'deleted' => 0,
    ])) {
        $errors['email'] = 'An account with this email address already exists. Please Sign In instead.';
    }

    if ($password === '') {
        $errors['password'] = 'Please enter a password.';
    } else {
        $pwerrmsg = '';
        if (!check_password_policy($password, $pwerrmsg)) {
            $errors['password'] = strip_tags($pwerrmsg);
        }
    }

    if ($confirmpassword === '') {
        $errors['confirmpassword'] = 'Please confirm your password.';
    } else if ($password !== '' && $password !== $confirmpassword) {
        $errors['confirmpassword'] = 'Passwords do not match.';
    }

    if (empty($terms)) {
        $globalerror = 'Please agree to the Terms & Conditions and Privacy Policy to continue.';
    }

    if (empty($errors) && $globalerror === '') {
        // Split Full Name into Moodle firstname & lastname.
        $parts = preg_split('/\s+/', $fullname, 2);
        $firstname = $parts[0];
        $lastname = isset($parts[1]) && trim($parts[1]) !== '' ? trim($parts[1]) : 'HILM';

        // Generate clean unique username from email prefix.
        $baseuser = preg_replace('/[^a-z0-9._-]/', '', core_text::strtolower(strstr($email, '@', true) ?: 'hilmuser'));
        if ($baseuser === '' || core_text::strlen($baseuser) < 3) {
            $baseuser = 'hilmuser';
        }
        $username = $baseuser;
        $suffix = 1;
        while ($DB->record_exists('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id])) {
            $username = $baseuser . $suffix;
            $suffix++;
        }

        $newuser = new stdClass();
        $newuser->auth = 'manual';
        $newuser->confirmed = 1;
        $newuser->mnethostid = $CFG->mnet_localhost_id;
        $newuser->username = $username;
        $newuser->password = $password;
        $newuser->firstname = $firstname;
        $newuser->lastname = $lastname;
        $newuser->email = core_text::strtolower($email);
        $newuser->lang = current_language();
        $newuser->calendartype = $CFG->calendartype;
        $newuser->maildisplay = 0;

        try {
            $userid = user_create_user($newuser, true, false);
            set_user_preference('hilm_requested_role', $role, $userid);

            // Log registration in HILM audit log if installed.
            if ($DB->get_manager()->table_exists('local_hilm_audit_log')) {
                try {
                    $DB->insert_record('local_hilm_audit_log', (object)[
                        'actorid'     => $userid,
                        'action'      => 'user_registered',
                        'entitytype'  => 'user',
                        'entityid'    => $userid,
                        'oldvalue'    => null,
                        'newvalue'    => json_encode(['role' => $role, 'email' => $newuser->email]),
                        'timecreated' => time(),
                    ]);
                } catch (Throwable $e) {
                    // Never fail user signup if audit log fails.
                }
            }

            // Sign user in directly and route to their portal.
            $createduser = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
            complete_user_login($createduser);

            $dest = ($role === 'parent')
                ? new moodle_url('/parent-portal')
                : new moodle_url('/my/');

            $welcome = ($role === 'teacher')
                ? 'Welcome to HILM Institute! Your Teacher account is ready — an administrator will assign your teaching batches shortly.'
                : (($role === 'parent')
                    ? 'Welcome to HILM Institute! Your Parent account is active. You can now request a link to your child\'s batch.'
                    : 'Welcome to HILM Institute! Your Student account is active. Browse courses to enroll in an upcoming batch.');

            redirect($dest, $welcome, null, \core\output\notification::NOTIFY_SUCCESS);
        } catch (Exception $e) {
            $globalerror = 'Could not create account: ' . s($e->getMessage());
        }
    }
}

$loginurl = (new moodle_url('/sign-in'))->out(false);
$homeurl = (new moodle_url('/'))->out(false);

echo $OUTPUT->header();
?>
<div class="hilm-auth-inner">
    <div class="hilm-auth-header">
        <div class="hilm-auth-bismillah" lang="ar" dir="rtl">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
        <h1 class="hilm-auth-title">Join HILM Institute</h1>
        <p class="hilm-auth-subtitle">Create an account to start learning</p>
    </div>

    <?php if ($globalerror !== ''): ?>
        <div class="hilm-auth-alert hilm-auth-alert--error" role="alert"><?php echo s($globalerror); ?></div>
    <?php endif; ?>

    <form class="hilm-auth-form" method="post" action="<?php echo (new moodle_url('/sign-up'))->out(false); ?>" novalidate>
        <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>" />

        <?php
        echo \local_hilm_input\renderer::text('fullname', 'Full Name', [
            'id' => 'signup_fullname',
            'icon' => 'user',
            'placeholder' => 'Enter your full name',
            'value' => $fullname,
            'required' => true,
            'hidestar' => true,
            'autocomplete' => 'name',
            'error' => $errors['fullname'] ?? '',
        ]);

        echo \local_hilm_input\renderer::email('email', 'Email Address', [
            'id' => 'signup_email',
            'icon' => 'email',
            'placeholder' => 'Enter your email address',
            'value' => $email,
            'required' => true,
            'hidestar' => true,
            'autocomplete' => 'email',
            'error' => $errors['email'] ?? '',
        ]);

        echo \local_hilm_input\renderer::password('password', 'Password', [
            'id' => 'signup_password',
            'icon' => 'none',
            'showeye' => true,
            'placeholder' => 'Enter your password',
            'required' => true,
            'hidestar' => true,
            'autocomplete' => 'new-password',
            'error' => $errors['password'] ?? '',
        ]);

        echo \local_hilm_input\renderer::password('confirmpassword', 'Confirm Password', [
            'id' => 'signup_confirmpassword',
            'icon' => 'key',
            'showeye' => false,
            'placeholder' => 'Confirm your password',
            'required' => true,
            'hidestar' => true,
            'autocomplete' => 'new-password',
            'error' => $errors['confirmpassword'] ?? '',
        ]);
        ?>

        <div class="hilm-role-group">
            <label class="hilm-role-label">I am a <span class="hilm-field__req">*</span></label>
            <input type="hidden" name="role" id="hilm_role_input" value="<?php echo s($role); ?>" />
            <div class="hilm-role-picker" role="radiogroup" aria-label="Select your role">
                <button type="button" class="hilm-role-tile <?php echo $role === 'student' ? 'is-active' : ''; ?>" data-role="student" aria-pressed="<?php echo $role === 'student' ? 'true' : 'false'; ?>">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3zm-6.5 9.64V16c0 2.21 2.91 4 6.5 4s6.5-1.79 6.5-4v-3.36L12 16.2l-6.5-3.56z"/>
                    </svg>
                    <span>Student</span>
                </button>
                <button type="button" class="hilm-role-tile <?php echo $role === 'parent' ? 'is-active' : ''; ?>" data-role="parent" aria-pressed="<?php echo $role === 'parent' ? 'true' : 'false'; ?>">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M9 11a3 3 0 100-6 3 3 0 000 6zm6.5 1a2.5 2.5 0 100-5 2.5 2.5 0 000 5zM9 13c-2.67 0-8 1.34-8 4v2h11v-2c0-1.46.78-2.65 2-3.42C12.74 13.2 10.95 13 9 13zm6.5 1c-.62 0-1.28.08-1.92.22 1.15.83 1.92 1.94 1.92 3.28v1.5H23v-1.5c0-2.06-4.5-3.5-7.5-3.5z"/>
                    </svg>
                    <span>Parent</span>
                </button>
                <button type="button" class="hilm-role-tile <?php echo $role === 'teacher' ? 'is-active' : ''; ?>" data-role="teacher" aria-pressed="<?php echo $role === 'teacher' ? 'true' : 'false'; ?>">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 2.5c-.6.9-1.5 1.7-2.2 2.4C8.4 6.3 7.5 7.5 7.5 9v1.5h9V9c0-1.5-.9-2.7-2.3-4.1-.7-.7-1.6-1.5-2.2-2.4zM4 7c-.8.7-1.5 1.5-1.5 2.5V20h4v-8h-1V9.5c0-.9-.5-1.7-1.5-2.5zm16 0c-1 .8-1.5 1.6-1.5 2.5V12h-1v8h4V9.5c0-1-.7-1.8-1.5-2.5zM7.5 12v8h3v-3.5c0-.83.67-1.5 1.5-1.5s1.5.67 1.5 1.5V20h3v-8h-9z"/>
                    </svg>
                    <span>Teacher</span>
                </button>
            </div>
        </div>

        <label class="hilm-auth-check hilm-auth-terms" for="signup_terms">
            <input type="checkbox" name="terms" id="signup_terms" value="1" <?php echo !empty($terms) ? 'checked' : ''; ?> required />
            <span class="hilm-auth-check__box" aria-hidden="true"></span>
            <span>I agree to the <a href="#terms" class="hilm-auth-link" onclick="alert('HILM Institute Terms & Conditions: Learners agree to respectful academic conduct and batch participation.'); return false;">Terms &amp; Conditions</a> and <a href="#privacy" class="hilm-auth-link" onclick="alert('HILM Institute Privacy Policy: Student records are strictly private and never shared outside approved parent-teacher portals.'); return false;">Privacy Policy</a></span>
        </label>

        <div class="hilm-auth-cta">
            <?php
            echo \local_hilm_button\renderer::solid('CREATE ACCOUNT', '', [
                'type' => 'submit',
                'surface' => 'light',
                'size' => 'md',
                'icon' => 'arrow-right',
                'extraclass' => 'hilm-auth-submit',
            ]);
            ?>
        </div>
    </form>

    <div class="hilm-auth-footer">
        <p class="hilm-auth-switch">
            Already have an account? <a href="<?php echo $loginurl; ?>" class="hilm-auth-link hilm-auth-link--strong">Sign In</a>
        </p>
        <p class="hilm-auth-guest">
            <a href="<?php echo $homeurl; ?>" class="hilm-auth-guest-link">Continue as Guest <span aria-hidden="true">&rarr;</span></a>
        </p>
    </div>
</div>

<script>
(function() {
    var tiles = document.querySelectorAll('.hilm-role-tile');
    var hidden = document.getElementById('hilm_role_input');
    tiles.forEach(function(tile) {
        tile.addEventListener('click', function() {
            tiles.forEach(function(t) {
                t.classList.remove('is-active');
                t.setAttribute('aria-pressed', 'false');
            });
            tile.classList.add('is-active');
            tile.setAttribute('aria-pressed', 'true');
            if (hidden) {
                hidden.value = tile.getAttribute('data-role') || 'student';
            }
        });
    });
})();
</script>
<?php
echo $OUTPUT->footer();
