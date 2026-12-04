<?php
// This file is part of Moodle - http://moodle.org/
//
// Custom core renderer for theme_hilm.

namespace theme_hilm\output;

defined('MOODLE_INTERNAL') || die();

/**
 * Extends Boost core renderer with HILM Institute branding, fonts, and AI widget injection.
 */
class core_renderer extends \theme_boost\output\core_renderer {

    /**
     * Inject Google Fonts (Cormorant Garamond, Reem Kufi, Jost, Amiri) cleanly into head.
     *
     * @return string
     */
    public function standard_head_html() {
        $output = parent::standard_head_html();
        $fonts = '
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Jost:wght@400;500;600;700&family=Reem+Kufi:wght@600;700&display=swap" rel="stylesheet">
        ';
        return $output . $fonts;
    }

    /**
     * Returns the HILM Institute logo URL (custom uploaded or default pix/logo.png).
     *
     * @param int|null $maxwidth
     * @param int|null $maxheight
     * @return \moodle_url|false
     */
    public function get_logo_url($maxwidth = null, $maxheight = 200) {
        $logo = $this->page->theme->setting_file_url('logo', 'logo');
        if (!empty($logo)) {
            return new \moodle_url($logo);
        }
        return $this->image_url('logo', 'theme_hilm');
    }

    /**
     * Renders the HILM AI Assistant floating widget on eligible pages.
     *
     * @return string
     */
    public function render_hilm_ai_widget() {
        if (file_exists($GLOBALS['CFG']->dirroot . '/local/hilm_ai/templates/widget.mustache')) {
            return $this->render_from_template('local_hilm_ai/widget', [
                'isloggedin' => isloggedin() && !isguestuser(),
                'sesskey' => sesskey(),
            ]);
        }
        return '';
    }

    /**
     * Override Moodle core login form to reuse local_hilm_input and local_hilm_button plugins.
     *
     * @param \core_auth\output\login $form
     * @return string
     */
    public function render_login(\core_auth\output\login $form) {
        global $SITE;

        $context = $form->export_for_template($this);
        $context->errorformatted = $this->error_text($context->error);
        $url = $this->get_logo_url();
        if ($url) {
            $url = $url->out(false);
        }
        $context->logourl = $url;
        $context->sitename = format_string(
            $SITE->fullname,
            true,
            ['context' => \context_course::instance(SITEID), 'escape' => false]
        );

        $context->hilmsignupurl = (new \moodle_url('/sign-up'))->out(false);
        $context->hilmhomeurl = (new \moodle_url('/'))->out(false);
        $context->forgotpasswordurl = (new \moodle_url('/forgot-password'))->out(false);

        if (class_exists('\local_hilm_input\renderer')) {
            $context->hilmemailfield = \local_hilm_input\renderer::context('username', 'Email Address', [
                'id' => 'username',
                'type' => 'text',
                'icon' => 'email',
                'placeholder' => 'Enter your email address',
                'value' => $context->username ?? '',
                'autocomplete' => 'username',
                'required' => true,
                'hidestar' => true,
            ]);
            $context->hilmpasswordfield = \local_hilm_input\renderer::context('password', 'Password', [
                'id' => 'password',
                'type' => 'password',
                'icon' => 'none',
                'showeye' => true,
                'placeholder' => 'Enter your password',
                'autocomplete' => 'current-password',
                'required' => true,
                'hidestar' => true,
            ]);
        }

        if (class_exists('\local_hilm_button\renderer')) {
            $context->hilmsigninbtn = \local_hilm_button\renderer::context('SIGN IN', 'solid', [
                'id' => 'loginbtn',
                'type' => 'submit',
                'surface' => 'light',
                'size' => 'md',
                'icon' => 'arrow-right',
                'extraclass' => 'hilm-auth-submit',
            ]);
        }

        return $this->render_from_template('core/loginform', $context);
    }
}
