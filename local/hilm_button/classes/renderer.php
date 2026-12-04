<?php
// Reusable Button Renderer Helper for HILM Moodle LMS.
// Supports two official UI button variants: 'solid' and 'outline' (on 'dark' or 'light' surfaces).

namespace local_hilm_button;

defined('MOODLE_INTERNAL') || die();

class renderer {

    /**
     * Build template context for local_hilm_button/button Mustache template.
     *
     * @param string $label Button text
     * @param string $variant 'solid' | 'outline'
     * @param array $options ['href' => string, 'surface' => 'dark'|'light', 'size' => 'sm'|'md'|'lg', 'icon' => 'arrow-right'|'', 'type' => 'button'|'submit', 'extraclass' => string, 'target' => string]
     * @return array
     */
    public static function context(string $label, string $variant = 'solid', array $options = []): array {
        $variant = ($variant === 'outline') ? 'outline' : 'solid';
        $surface = ($options['surface'] ?? 'dark') === 'light' ? 'light' : 'dark';
        $size = in_array($options['size'] ?? 'md', ['sm', 'md', 'lg'], true) ? $options['size'] : 'md';
        $href = $options['href'] ?? '';
        $icon = $options['icon'] ?? '';

        return [
            'label'       => $label,
            'variant'     => $variant,
            'issolid'     => ($variant === 'solid'),
            'isoutline'   => ($variant === 'outline'),
            'surface'     => $surface,
            'size'        => $size,
            'href'        => $href,
            'islink'      => ($href !== ''),
            'type'        => $options['type'] ?? 'button',
            'hasarrow'    => ($icon === 'arrow-right'),
            'iconhtml'    => $options['iconhtml'] ?? '',
            'extraclass'  => $options['extraclass'] ?? '',
            'target'      => $options['target'] ?? '',
            'id'          => $options['id'] ?? '',
        ];
    }

    /**
     * Render a Solid HILM button directly from PHP.
     */
    public static function solid(string $label, string $href = '', array $options = []): string {
        global $OUTPUT;
        $options['href'] = $href;
        return $OUTPUT->render_from_template('local_hilm_button/button', self::context($label, 'solid', $options));
    }

    /**
     * Render an Outlined HILM button directly from PHP.
     */
    public static function outline(string $label, string $href = '', array $options = []): string {
        global $OUTPUT;
        $options['href'] = $href;
        return $OUTPUT->render_from_template('local_hilm_button/button', self::context($label, 'outline', $options));
    }
}
