<?php
if (!defined('ABSPATH')) exit;

trait SNBP_Assets {
    function css() {
        $s = $this->get_settings();
        wp_register_style('snbp', false, [], SNBP_VERSION);
        wp_enqueue_style('snbp');
        wp_add_inline_style('snbp', $this->build_css((int) $s['breakpoint'], $s['custom_css']));
    }

    private function build_css($bp, $custom = '') {
        $bp = $bp > 0 ? (int) $bp : 640;
        $file = SNBP_DIR . 'assets/css/public.css';
        $css = is_readable($file) ? file_get_contents($file) : '';
        $css = str_replace('{{breakpoint}}', (string) $bp, $css);

        $custom = trim((string) $custom);
        if ($custom !== '') {
            $css .= "\n/* Custom CSS */\n" . $custom;
        }
        return $css;
    }
}
