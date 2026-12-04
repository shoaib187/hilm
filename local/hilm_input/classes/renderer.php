<?php
// Reusable Input Field Renderer Helper for HILM Moodle LMS.
// Provides standardized inputs with circular icon badges, password eye-toggle, error states, and focus rings.

namespace local_hilm_input;

defined('MOODLE_INTERNAL') || die();

class renderer {

    /**
     * Build template context for local_hilm_input/input Mustache template.
     *
     * @param string $name Field HTML name
     * @param string $label Field label
     * @param array $options [
     *   'type' => 'text'|'email'|'password'|'number'|'url'|'datetime-local'|'textarea'|'select',
     *   'id' => string,
     *   'placeholder' => string,
     *   'value' => string,
     *   'icon' => 'user'|'email'|'key'|'lock'|'search'|'calendar'|'link'|'dollar'|'none',
     *   'required' => bool,
     *   'autocomplete' => string,
     *   'error' => string,
     *   'hint' => string,
     *   'showeye' => bool, // defaults true for password fields without left icon
     *   'rows' => int,
     *   'min' => mixed,
     *   'max' => mixed,
     *   'step' => mixed,
     *   'selectoptions' => array of ['value' => ..., 'label' => ..., 'selected' => bool],
     *   'extraclass' => string,
     * ]
     * @return array
     */
    public static function context(string $name, string $label = '', array $options = []): array {
        $type = $options['type'] ?? 'text';
        $id = $options['id'] ?? ('hilm_inp_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $name));
        $icon = $options['icon'] ?? 'none';
        $ispassword = ($type === 'password');
        $showeye = array_key_exists('showeye', $options) ? (bool)$options['showeye'] : ($ispassword && $icon === 'none');

        $iconsvg = self::get_icon_svg($icon);

        return [
            'name'          => $name,
            'id'            => $id,
            'label'         => $label,
            'haslabel'      => ($label !== ''),
            'type'          => $type,
            'istextarea'    => ($type === 'textarea'),
            'isselect'      => ($type === 'select'),
            'isstandard'    => (!in_array($type, ['textarea', 'select'], true)),
            'ispassword'    => $ispassword,
            'showeye'       => $showeye,
            'haslefticon'   => ($iconsvg !== ''),
            'lefticonsvg'   => $iconsvg,
            'placeholder'   => $options['placeholder'] ?? '',
            'value'         => (string)($options['value'] ?? ''),
            'required'      => !empty($options['required']),
            'showreqstar'   => !empty($options['required']) && empty($options['hidestar']),
            'autocomplete'  => $options['autocomplete'] ?? '',
            'error'         => $options['error'] ?? '',
            'haserror'      => !empty($options['error']),
            'hint'          => $options['hint'] ?? '',
            'hashint'       => !empty($options['hint']),
            'rows'          => (int)($options['rows'] ?? 3),
            'min'           => isset($options['min']) ? (string)$options['min'] : '',
            'max'           => isset($options['max']) ? (string)$options['max'] : '',
            'step'          => isset($options['step']) ? (string)$options['step'] : '',
            'selectoptions' => $options['selectoptions'] ?? [],
            'extraclass'    => $options['extraclass'] ?? '',
        ];
    }

    /**
     * Render any input field directly from PHP.
     */
    public static function render(string $name, string $label = '', array $options = []): string {
        global $OUTPUT;
        return $OUTPUT->render_from_template('local_hilm_input/input', self::context($name, $label, $options));
    }

    public static function text(string $name, string $label = '', array $options = []): string {
        $options['type'] = $options['type'] ?? 'text';
        return self::render($name, $label, $options);
    }

    public static function email(string $name, string $label = 'Email Address', array $options = []): string {
        $options['type'] = 'email';
        $options['icon'] = $options['icon'] ?? 'email';
        return self::render($name, $label, $options);
    }

    public static function password(string $name, string $label = 'Password', array $options = []): string {
        $options['type'] = 'password';
        return self::render($name, $label, $options);
    }

    public static function textarea(string $name, string $label = '', array $options = []): string {
        $options['type'] = 'textarea';
        return self::render($name, $label, $options);
    }

    public static function select(string $name, string $label, array $selectoptions, array $options = []): string {
        $options['type'] = 'select';
        $options['selectoptions'] = $selectoptions;
        return self::render($name, $label, $options);
    }

    /**
     * Crisp minimal SVG icons matching HILM auth & dashboard design.
     */
    protected static function get_icon_svg(string $icon): string {
        switch ($icon) {
            case 'user':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8.5" r="3.5"/><path stroke-linecap="round" d="M5.5 19.5c0-3.3 2.9-5.5 6.5-5.5s6.5 2.2 6.5 5.5"/></svg>';
            case 'email':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5.5" width="18" height="13" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 7l8 6 8-6"/></svg>';
            case 'key':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="8.5" cy="12" r="3.2"/><path stroke-linecap="round" stroke-linejoin="round" d="M11.7 12H20m-2.5 0v2.5m-2.8-2.5v2"/></svg>';
            case 'lock':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="11" width="14" height="9" rx="2"/><path stroke-linecap="round" d="M8 11V7.5a4 4 0 018 0V11"/></svg>';
            case 'dollar':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" d="M12 3v18m4-14.5c0-1.4-1.8-2.5-4-2.5s-4 1.1-4 2.5 1.8 2.5 4 2.5 4 1.1 4 2.5-1.8 2.5-4 2.5-4-1.1-4-2.5"/></svg>';
            case 'link':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" d="M10 13a5 5 0 007.5.5l2-2a5 5 0 00-7-7l-1.5 1.5M14 11a5 5 0 00-7.5-.5l-2 2a5 5 0 007 7l1.5-1.5"/></svg>';
            case 'calendar':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M8 3v4m8-4v4M3 10h18"/></svg>';
            case 'search':
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="11" cy="11" r="6.5"/><path stroke-linecap="round" d="M16 16l4.5 4.5"/></svg>';
            default:
                return '';
        }
    }
}
