<?php
if (!defined('ABSPATH')) exit;

trait SNBP_Settings {
    /* ============================================================
     * Settings model
     * ============================================================ */

    private function defaults() {
        return [
            // General
            'latest_count'   => 5,
            'per_page'       => 10,
            'all_url'        => '/all-notices',
            'order_by'       => 'date_meta',   // date_meta | post_date | title | menu_order
            'single_action'  => 'redirect',    // redirect | page | 404
            'open_new_tab'   => 1,
            'force_download' => 0,
            'date_display'   => 'site',         // site | custom | relative
            'date_custom'    => 'F j, Y',
            'display_mode'   => 'table',        // table | cards | timeline
            'density'        => 'comfortable',  // compact | comfortable | spacious
            'feature_first'  => 1,
            'show_count'     => 1,

            // Appearance
            'palette'        => 'royal',        // royal | sunrise | emerald | candy | custom
            'style_preset'   => 'card',         // card | minimal | striped | bordered
            'accent'         => '#1d4ed8',
            'accent_2'       => '#06b6d4',
            'btn_color'      => '#16a34a',
            'radius'         => 14,
            'btn_style'      => 'solid',        // solid | outline | pill
            'button_effect'  => 'shine',        // none | lift | glow | shine
            'surface_style'  => 'soft',         // clean | soft | glass | shine
            'font_family'    => 'inherit',      // inherit | system | serif
            'dark_mode'      => 'off',          // off | on | auto
            'uppercase_head' => 1,
            'zebra'          => 0,
            'hover'          => 1,
            'show_icon'      => 1,
            'show_sl'        => 1,
            'show_date'      => 1,

            // Badge
            'badge_text'     => 'NEW',
            'badge_color'    => '#e11d48',
            'badge_anim'     => 'pulse',        // pulse | blink | none
            'badge_style'    => 'gradient',     // solid | outline | glow | gradient
            'auto_new'       => 0,
            'auto_new_days'  => 7,

            // Header
            'show_header'    => 1,
            'board_title'    => 'School Notices',
            'board_subtitle' => 'Latest circulars, announcements, and documents in one bright place.',
            'header_style'   => 'vibrant',      // vibrant | minimal | glass
            'header_icon'    => 'megaphone',    // megaphone | document | calendar | sparkle

            // Labels
            'col_sl'         => 'SL',
            'col_subject'    => 'Subject',
            'col_date'       => 'Date Published',
            'col_link'       => 'Link',
            'btn_label'      => 'View PDF',
            'all_label'      => 'View All Notices',
            'empty_text'     => 'No notices have been posted yet.',

            // Mobile
            'mobile_layout'  => 'cards',        // cards | scroll | compact
            'breakpoint'     => 640,

            // Advanced
            'custom_css'     => '',

            // Categories / filter
            'show_filter'      => 0,
            'filter_style'     => 'dropdown',   // dropdown | pills
            'filter_label'     => 'Filter:',
            'filter_all_label' => 'All categories',
            'show_search'      => 1,
            'search_label'     => 'Search notices',
            'search_placeholder' => 'Search by subject...',
            'show_sort'        => 1,
            'sort_label'       => 'Sort:',
            'clear_label'      => 'Clear',

            // Email alerts
            'enable_email'     => 0,
            'email_from_name'  => '',
            'email_from'       => '',
            'email_subject'    => 'New notice: {title}',
            'email_batch'      => 50,
        ];
    }

    private function get_settings() {
        if ($this->cache === null) {
            $this->cache = wp_parse_args(get_option('snbp_settings', []), $this->defaults());
        }
        return $this->cache;
    }

    private function palettes() {
        return [
            'royal' => [
                'label' => __('Royal blue + aqua', 'snbp'),
                'accent' => '#2563eb',
                'accent_2' => '#06b6d4',
                'btn_color' => '#16a34a',
                'badge_color' => '#f43f5e',
            ],
            'sunrise' => [
                'label' => __('Sunrise coral + gold', 'snbp'),
                'accent' => '#f97316',
                'accent_2' => '#facc15',
                'btn_color' => '#ea580c',
                'badge_color' => '#be123c',
            ],
            'emerald' => [
                'label' => __('Emerald + sky', 'snbp'),
                'accent' => '#059669',
                'accent_2' => '#38bdf8',
                'btn_color' => '#0f766e',
                'badge_color' => '#7c3aed',
            ],
            'candy' => [
                'label' => __('Candy pink + violet', 'snbp'),
                'accent' => '#db2777',
                'accent_2' => '#8b5cf6',
                'btn_color' => '#7c3aed',
                'badge_color' => '#f59e0b',
            ],
        ];
    }

    private function palette_options() {
        $opts = ['custom' => __('Custom colors below', 'snbp')];
        foreach ($this->palettes() as $key => $palette) {
            $opts[$key] = $palette['label'];
        }
        return $opts;
    }

    private function colors($s) {
        $palettes = $this->palettes();
        if (!empty($s['palette']) && isset($palettes[$s['palette']])) {
            return $palettes[$s['palette']];
        }

        return [
            'accent' => $s['accent'],
            'accent_2' => $s['accent_2'],
            'btn_color' => $s['btn_color'],
            'badge_color' => $s['badge_color'],
        ];
    }


    function sanitize($input) {
        $d   = $this->defaults();
        $in  = is_array($input) ? $input : [];
        $out = $d;

        $ints = [
            'latest_count' => [1, 50], 'per_page' => [1, 100], 'radius' => [0, 40],
            'auto_new_days' => [1, 365], 'breakpoint' => [320, 1024], 'email_batch' => [1, 200],
        ];
        foreach ($ints as $k => $mm) {
            $v = isset($in[$k]) ? (int) $in[$k] : $d[$k];
            $out[$k] = min($mm[1], max($mm[0], $v));
        }

        foreach (['accent', 'accent_2', 'btn_color', 'badge_color'] as $k) {
            $c = isset($in[$k]) ? sanitize_hex_color($in[$k]) : '';
            $out[$k] = $c ? $c : $d[$k];
        }

        foreach (['col_sl', 'col_subject', 'col_date', 'col_link', 'btn_label', 'all_label', 'empty_text', 'badge_text', 'date_custom', 'filter_label', 'filter_all_label', 'search_label', 'search_placeholder', 'sort_label', 'clear_label', 'board_title', 'board_subtitle', 'email_from_name', 'email_subject'] as $k) {
            $out[$k] = isset($in[$k]) ? sanitize_text_field($in[$k]) : $d[$k];
        }

        $out['all_url']    = isset($in['all_url']) ? esc_url_raw(trim($in['all_url'])) : $d['all_url'];
        $out['email_from'] = isset($in['email_from']) ? sanitize_email($in['email_from']) : $d['email_from'];

        $selects = [
            'order_by'      => ['date_meta', 'date_asc', 'post_date', 'post_date_asc', 'title', 'menu_order'],
            'single_action' => ['redirect', 'page', '404'],
            'date_display'  => ['site', 'custom', 'relative'],
            'display_mode'  => ['table', 'cards', 'timeline'],
            'density'       => ['compact', 'comfortable', 'spacious'],
            'palette'       => array_keys($this->palette_options()),
            'style_preset'  => ['card', 'minimal', 'striped', 'bordered'],
            'btn_style'     => ['solid', 'outline', 'pill'],
            'button_effect' => ['none', 'lift', 'glow', 'shine'],
            'surface_style' => ['clean', 'soft', 'glass', 'shine'],
            'font_family'   => ['inherit', 'system', 'serif'],
            'dark_mode'     => ['off', 'on', 'auto'],
            'badge_anim'    => ['pulse', 'blink', 'none'],
            'badge_style'   => ['solid', 'outline', 'glow', 'gradient'],
            'header_style'  => ['vibrant', 'minimal', 'glass'],
            'header_icon'   => ['megaphone', 'document', 'calendar', 'sparkle'],
            'filter_style'  => ['dropdown', 'pills'],
            'mobile_layout' => ['cards', 'scroll', 'compact'],
        ];
        foreach ($selects as $k => $allowed) {
            $out[$k] = (isset($in[$k]) && in_array($in[$k], $allowed, true)) ? $in[$k] : $d[$k];
        }

        foreach (['open_new_tab', 'force_download', 'feature_first', 'show_count', 'uppercase_head', 'zebra', 'hover', 'show_icon', 'show_sl', 'show_date', 'auto_new', 'show_header', 'show_filter', 'show_search', 'show_sort', 'enable_email'] as $k) {
            $out[$k] = !empty($in[$k]) ? 1 : 0;
        }

        $css = isset($in['custom_css']) ? (string) $in['custom_css'] : '';
        $css = preg_replace('#</?(script|style)[^>]*>#i', '', $css);
        $css = str_replace(['<!--', '-->'], '', $css);
        $out['custom_css'] = trim($css);

        return $out;
    }
}
