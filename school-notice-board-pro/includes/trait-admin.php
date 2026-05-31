<?php
if (!defined('ABSPATH')) exit;

trait SNBP_Admin {
    /* ============================================================
     * Settings page
     * ============================================================ */

    function settings_menu() {
        $this->settings_hook = add_submenu_page(
            'edit.php?post_type=notice',
            __('Notice Board Settings', 'snbp'),
            __('Settings', 'snbp'),
            'manage_options',
            'snbp-settings',
            [$this, 'settings_page']
        );
    }

    function settings_init() {
        register_setting('snbp_group', 'snbp_settings', [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize'],
        ]);
    }

    function admin_assets($hook) {
        if ($hook === 'post.php' || $hook === 'post-new.php') {
            $screen = get_current_screen();
            if ($screen && $screen->post_type === 'notice') {
                wp_enqueue_media();
            }
        }

        if ($hook === $this->settings_hook) {
            wp_enqueue_style('wp-color-picker');
            wp_enqueue_script('wp-color-picker');

            wp_register_style('snbp-preview', false, [], SNBP_VERSION);
            wp_enqueue_style('snbp-preview');
            wp_add_inline_style('snbp-preview', $this->build_css(640));

            wp_enqueue_style('snbp-admin', SNBP_URL . 'assets/css/admin.css', ['wp-color-picker', 'snbp-preview'], SNBP_VERSION);
            wp_enqueue_script('snbp-admin', SNBP_URL . 'assets/js/admin.js', ['jquery', 'wp-color-picker'], SNBP_VERSION, true);
        }
    }

    /* ---- field render helpers ---- */

    private function f_open($label, $desc = '') {
        echo '<div class="snbp-row"><div class="snbp-row-label">' . esc_html($label);
        if ($desc) echo '<span class="snbp-desc">' . esc_html($desc) . '</span>';
        echo '</div><div class="snbp-row-control">';
    }
    private function f_close() { echo '</div></div>'; }

    private function f_text($k, $label, $desc = '', $type = 'text') {
        $s = $this->get_settings(); $this->f_open($label, $desc);
        printf('<input type="%s" name="snbp_settings[%s]" value="%s" class="regular-text">',
            esc_attr($type), esc_attr($k), esc_attr($s[$k]));
        $this->f_close();
    }
    private function f_number($k, $label, $desc = '', $min = 0, $max = 100, $step = 1) {
        $s = $this->get_settings(); $this->f_open($label, $desc);
        printf('<input type="number" name="snbp_settings[%s]" value="%s" min="%d" max="%d" step="%d" class="small-text">',
            esc_attr($k), esc_attr($s[$k]), $min, $max, $step);
        $this->f_close();
    }
    private function f_color($k, $label, $desc = '') {
        $s = $this->get_settings(); $this->f_open($label, $desc);
        printf('<input type="text" name="snbp_settings[%s]" value="%s" class="snbp-color" data-default-color="%s">',
            esc_attr($k), esc_attr($s[$k]), esc_attr($this->defaults()[$k]));
        $this->f_close();
    }
    private function f_select($k, $label, $opts, $desc = '') {
        $s = $this->get_settings(); $this->f_open($label, $desc);
        echo '<select name="snbp_settings[' . esc_attr($k) . ']">';
        foreach ($opts as $val => $lbl) {
            printf('<option value="%s"%s>%s</option>', esc_attr($val), selected($s[$k], $val, false), esc_html($lbl));
        }
        echo '</select>'; $this->f_close();
    }
    private function f_toggle($k, $label, $desc = '') {
        $s = $this->get_settings(); $this->f_open($label, $desc);
        printf('<label class="snbp-switch"><input type="checkbox" name="snbp_settings[%s]" value="1"%s><span class="snbp-slider"></span></label>',
            esc_attr($k), checked($s[$k], 1, false));
        $this->f_close();
    }
    private function f_textarea($k, $label, $desc = '') {
        $s = $this->get_settings(); $this->f_open($label, $desc);
        printf('<textarea name="snbp_settings[%s]" rows="8" class="large-text code">%s</textarea>', esc_attr($k), esc_textarea($s[$k]));
        $this->f_close();
    }

    function settings_page() {
        $s = $this->get_settings();
        ?>
        <div class="wrap snbp-admin">
            <?php if (isset($_GET['settings-updated'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Settings saved.', 'snbp'); ?></p></div>
            <?php endif; ?>

            <div class="snbp-head">
                <span class="dashicons dashicons-media-document" style="font-size:26px;width:26px;height:26px;color:#1d4ed8;"></span>
                <h1>School Notice Board Pro</h1>
                <span class="snbp-ver">v3.2</span>
            </div>
            <p class="snbp-sub"><?php esc_html_e('Configure how notices look and behave. Changes preview live on the right.', 'snbp'); ?></p>

            <form method="post" action="options.php" id="snbp-form">
                <?php settings_fields('snbp_group'); ?>

                <h2 class="nav-tab-wrapper snbp-tabs">
                    <a href="#" class="nav-tab nav-tab-active snbp-tab" data-tab="general"><?php esc_html_e('General', 'snbp'); ?></a>
                    <a href="#" class="nav-tab snbp-tab" data-tab="appearance"><?php esc_html_e('Appearance', 'snbp'); ?></a>
                    <a href="#" class="nav-tab snbp-tab" data-tab="header"><?php esc_html_e('Header', 'snbp'); ?></a>
                    <a href="#" class="nav-tab snbp-tab" data-tab="controls"><?php esc_html_e('Controls', 'snbp'); ?></a>
                    <a href="#" class="nav-tab snbp-tab" data-tab="badge"><?php esc_html_e('Badge', 'snbp'); ?></a>
                    <a href="#" class="nav-tab snbp-tab" data-tab="labels"><?php esc_html_e('Labels', 'snbp'); ?></a>
                    <a href="#" class="nav-tab snbp-tab" data-tab="email"><?php esc_html_e('Email', 'snbp'); ?></a>
                    <a href="#" class="nav-tab snbp-tab" data-tab="mobile"><?php esc_html_e('Mobile', 'snbp'); ?></a>
                    <a href="#" class="nav-tab snbp-tab" data-tab="advanced"><?php esc_html_e('Advanced', 'snbp'); ?></a>
                </h2>

                <div class="snbp-cols">
                    <div class="snbp-fields">

                        <!-- GENERAL -->
                        <div class="snbp-panel" id="snbp-panel-general">
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Listing', 'snbp'); ?></h2>
                                <?php
                                $this->f_number('latest_count', __('Latest notices count', 'snbp'), __('How many [latest_notice] shows.', 'snbp'), 1, 50);
                                $this->f_number('per_page', __('Per page', 'snbp'), __('Notices per page in [all_notices].', 'snbp'), 1, 100);
                                $this->f_text('all_url', __('"View All" URL', 'snbp'), __('Where the View All button links. Leave blank to hide it.', 'snbp'), 'text');
                                $this->f_select('order_by', __('Order notices by', 'snbp'), [
                                    'date_meta'  => __('Publish date field (newest first)', 'snbp'),
                                    'date_asc'   => __('Publish date field (oldest first)', 'snbp'),
                                    'post_date'  => __('Date created (newest first)', 'snbp'),
                                    'post_date_asc' => __('Date created (oldest first)', 'snbp'),
                                    'title'      => __('Title (A–Z)', 'snbp'),
                                    'menu_order' => __('Manual order (page attributes)', 'snbp'),
                                ]);
                                $this->f_select('display_mode', __('Desktop layout', 'snbp'), [
                                    'table'    => __('Polished table', 'snbp'),
                                    'cards'    => __('Card grid', 'snbp'),
                                    'timeline' => __('Timeline', 'snbp'),
                                ]);
                                $this->f_select('density', __('Spacing density', 'snbp'), [
                                    'compact'     => __('Compact', 'snbp'),
                                    'comfortable' => __('Comfortable', 'snbp'),
                                    'spacious'    => __('Spacious', 'snbp'),
                                ]);
                                $this->f_toggle('feature_first', __('Feature the newest notice', 'snbp'), __('Gives the first notice a richer highlight treatment.', 'snbp'));
                                $this->f_toggle('show_count', __('Show result count', 'snbp'), __('Adds a compact summary above the list.', 'snbp'));
                                ?>
                            </div>
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Links & dates', 'snbp'); ?></h2>
                                <?php
                                $this->f_toggle('open_new_tab', __('Open PDFs in a new tab', 'snbp'));
                                $this->f_toggle('force_download', __('Force download', 'snbp'), __('Adds the download attribute (works for same-domain files).', 'snbp'));
                                $this->f_select('single_action', __('Visiting a notice URL', 'snbp'), [
                                    'redirect' => __('Redirect to the PDF', 'snbp'),
                                    'page'     => __('Show the notice page', 'snbp'),
                                    '404'      => __('Return 404 (hide single pages)', 'snbp'),
                                ]);
                                $this->f_select('date_display', __('Date format', 'snbp'), [
                                    'site'     => __('Site default', 'snbp'),
                                    'custom'   => __('Custom (set below)', 'snbp'),
                                    'relative' => __('Relative ("3 days ago")', 'snbp'),
                                ]);
                                $this->f_text('date_custom', __('Custom date format', 'snbp'), __('PHP date format, e.g. F j, Y', 'snbp'));
                                ?>
                            </div>
                        </div>

                        <!-- APPEARANCE -->
                        <div class="snbp-panel" id="snbp-panel-appearance" style="display:none">
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Style', 'snbp'); ?></h2>
                                <?php
                                $this->f_select('style_preset', __('Table style', 'snbp'), [
                                    'card'     => __('Card (soft border + shadow)', 'snbp'),
                                    'minimal'  => __('Minimal (rows only)', 'snbp'),
                                    'striped'  => __('Striped rows', 'snbp'),
                                    'bordered' => __('Bordered grid', 'snbp'),
                                ]);
                                $this->f_select('palette', __('Color palette', 'snbp'), $this->palette_options(), __('Choose a ready-made palette or switch to custom colors below.', 'snbp'));
                                $this->f_color('accent', __('Accent color', 'snbp'), __('Used when the palette is set to custom.', 'snbp'));
                                $this->f_color('accent_2', __('Second accent color', 'snbp'), __('Creates gradients, highlights, and shine effects.', 'snbp'));
                                $this->f_color('btn_color', __('PDF button color', 'snbp'));
                                $this->f_number('radius', __('Corner radius', 'snbp'), __('Roundness in pixels.', 'snbp'), 0, 40);
                                $this->f_select('btn_style', __('Button style', 'snbp'), [
                                    'solid'   => __('Solid', 'snbp'),
                                    'outline' => __('Outline', 'snbp'),
                                    'pill'    => __('Pill', 'snbp'),
                                ]);
                                $this->f_select('button_effect', __('Button effect', 'snbp'), [
                                    'none'  => __('None', 'snbp'),
                                    'lift'  => __('Lift on hover', 'snbp'),
                                    'glow'  => __('Soft glow', 'snbp'),
                                    'shine' => __('Animated shine', 'snbp'),
                                ]);
                                $this->f_select('surface_style', __('Surface finish', 'snbp'), [
                                    'clean' => __('Clean', 'snbp'),
                                    'soft'  => __('Soft tint', 'snbp'),
                                    'glass' => __('Glass', 'snbp'),
                                    'shine' => __('Shine sweep', 'snbp'),
                                ]);
                                $this->f_select('font_family', __('Font', 'snbp'), [
                                    'inherit' => __('Inherit from theme', 'snbp'),
                                    'system'  => __('System sans-serif', 'snbp'),
                                    'serif'   => __('Serif', 'snbp'),
                                ]);
                                $this->f_select('dark_mode', __('Dark mode', 'snbp'), [
                                    'off'  => __('Off', 'snbp'),
                                    'on'   => __('On', 'snbp'),
                                    'auto' => __('Auto (follow device)', 'snbp'),
                                ]);
                                ?>
                            </div>
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Display options', 'snbp'); ?></h2>
                                <?php
                                $this->f_toggle('uppercase_head', __('Uppercase column headers', 'snbp'));
                                $this->f_toggle('zebra', __('Striped rows', 'snbp'));
                                $this->f_toggle('hover', __('Highlight row on hover', 'snbp'));
                                $this->f_toggle('show_icon', __('Show icon on PDF button', 'snbp'));
                                $this->f_toggle('show_sl', __('Show serial number column', 'snbp'));
                                $this->f_toggle('show_date', __('Show date column', 'snbp'));
                                ?>
                            </div>
                        </div>

                        <!-- HEADER -->
                        <div class="snbp-panel" id="snbp-panel-header" style="display:none">
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Board header', 'snbp'); ?></h2>
                                <?php
                                $this->f_toggle('show_header', __('Show header banner', 'snbp'), __('Adds a colorful title area above the notice list.', 'snbp'));
                                $this->f_text('board_title', __('Header title', 'snbp'));
                                $this->f_text('board_subtitle', __('Header subtitle', 'snbp'));
                                $this->f_select('header_style', __('Header style', 'snbp'), [
                                    'vibrant' => __('Vibrant gradient', 'snbp'),
                                    'minimal' => __('Minimal line', 'snbp'),
                                    'glass'   => __('Glass panel', 'snbp'),
                                ]);
                                $this->f_select('header_icon', __('Header icon', 'snbp'), [
                                    'megaphone' => __('Megaphone', 'snbp'),
                                    'document'  => __('Document', 'snbp'),
                                    'calendar'  => __('Calendar', 'snbp'),
                                    'sparkle'   => __('Sparkle', 'snbp'),
                                ]);
                                ?>
                            </div>
                        </div>

                        <!-- CONTROLS -->
                        <div class="snbp-panel" id="snbp-panel-controls" style="display:none">
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Search, filter & sort', 'snbp'); ?></h2>
                                <?php
                                $this->f_toggle('show_search', __('Search box', 'snbp'), __('Let visitors search [all_notices] by title.', 'snbp'));
                                $this->f_toggle('show_sort', __('Sort dropdown', 'snbp'), __('Let visitors switch the order on [all_notices].', 'snbp'));
                                $this->f_toggle('show_filter', __('Category filter', 'snbp'), __('Show category controls above [all_notices].', 'snbp'));
                                $this->f_select('filter_style', __('Category style', 'snbp'), [
                                    'dropdown' => __('Dropdown', 'snbp'),
                                    'pills'    => __('Color pills', 'snbp'),
                                ]);
                                ?>
                            </div>
                        </div>

                        <!-- BADGE -->
                        <div class="snbp-panel" id="snbp-panel-badge" style="display:none">
                            <div class="snbp-card">
                                <h2><?php esc_html_e('NEW badge', 'snbp'); ?></h2>
                                <?php
                                $this->f_text('badge_text', __('Badge text', 'snbp'));
                                $this->f_color('badge_color', __('Badge color', 'snbp'));
                                $this->f_select('badge_style', __('Badge style', 'snbp'), [
                                    'solid'    => __('Solid', 'snbp'),
                                    'outline'  => __('Outline', 'snbp'),
                                    'glow'     => __('Glow', 'snbp'),
                                    'gradient' => __('Gradient', 'snbp'),
                                ]);
                                $this->f_select('badge_anim', __('Animation', 'snbp'), [
                                    'pulse' => __('Gentle pulse', 'snbp'),
                                    'blink' => __('Blink', 'snbp'),
                                    'none'  => __('None', 'snbp'),
                                ]);
                                $this->f_toggle('auto_new', __('Auto-badge recent notices', 'snbp'), __('Show the badge automatically, then drop it after N days.', 'snbp'));
                                $this->f_number('auto_new_days', __('Auto-badge for (days)', 'snbp'), '', 1, 365);
                                ?>
                            </div>
                        </div>

                        <!-- LABELS -->
                        <div class="snbp-panel" id="snbp-panel-labels" style="display:none">
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Column headers', 'snbp'); ?></h2>
                                <?php
                                $this->f_text('col_sl', __('Serial column', 'snbp'));
                                $this->f_text('col_subject', __('Subject column', 'snbp'));
                                $this->f_text('col_date', __('Date column', 'snbp'));
                                $this->f_text('col_link', __('Link column', 'snbp'));
                                ?>
                            </div>
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Buttons & messages', 'snbp'); ?></h2>
                                <?php
                                $this->f_text('btn_label', __('PDF button label', 'snbp'));
                                $this->f_text('all_label', __('"View All" label', 'snbp'));
                                $this->f_text('empty_text', __('Empty message', 'snbp'), __('Shown when there are no notices.', 'snbp'));
                                $this->f_text('filter_label', __('Filter label', 'snbp'));
                                $this->f_text('filter_all_label', __('Filter "all" option', 'snbp'));
                                $this->f_text('search_label', __('Search label', 'snbp'));
                                $this->f_text('search_placeholder', __('Search placeholder', 'snbp'));
                                $this->f_text('sort_label', __('Sort label', 'snbp'));
                                $this->f_text('clear_label', __('Clear filters label', 'snbp'));
                                ?>
                            </div>
                        </div>

                        <!-- EMAIL -->
                        <div class="snbp-panel" id="snbp-panel-email" style="display:none">
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Email alerts', 'snbp'); ?></h2>
                                <?php
                                $this->f_toggle('enable_email', __('Email subscribers on publish', 'snbp'), __('Send an alert to confirmed subscribers when a new notice is published.', 'snbp'));
                                $this->f_text('email_from_name', __('From name', 'snbp'), __('Blank uses the site name.', 'snbp'));
                                $this->f_text('email_from', __('From email', 'snbp'), __('Blank uses the admin email.', 'snbp'), 'email');
                                $this->f_text('email_subject', __('Subject', 'snbp'), __('Tokens: {title}, {site}', 'snbp'));
                                $this->f_number('email_batch', __('Batch size', 'snbp'), __('Emails sent per cron run (avoids timeouts).', 'snbp'), 1, 200);
                                ?>
                            </div>
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Subscribers', 'snbp'); ?></h2>
                                <?php
                                global $wpdb; $t = $this->subs_table();
                                $confirmed = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t} WHERE status = 'confirmed'");
                                $pending   = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$t} WHERE status = 'pending'");
                                ?>
                                <div class="snbp-row"><div class="snbp-row-control" style="flex:1">
                                    <p style="font-size:15px;margin:8px 0"><strong style="font-size:22px;color:#1d4ed8"><?php echo esc_html($confirmed); ?></strong> <?php esc_html_e('confirmed', 'snbp'); ?>
                                    &nbsp;·&nbsp; <strong><?php echo esc_html($pending); ?></strong> <?php esc_html_e('pending confirmation', 'snbp'); ?></p>
                                    <p class="snbp-desc"><?php esc_html_e('Add the signup form anywhere with', 'snbp'); ?> <code>[notice_subscribe]</code>. <?php esc_html_e('Subscribers confirm by email (double opt-in) and every alert includes an unsubscribe link.', 'snbp'); ?></p>
                                </div></div>
                            </div>
                        </div>

                        <!-- MOBILE -->
                        <div class="snbp-panel" id="snbp-panel-mobile" style="display:none">
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Mobile behaviour', 'snbp'); ?></h2>
                                <?php
                                $this->f_select('mobile_layout', __('Layout on small screens', 'snbp'), [
                                    'cards'   => __('Stacked cards', 'snbp'),
                                    'scroll'  => __('Horizontal scroll', 'snbp'),
                                    'compact' => __('Compact table', 'snbp'),
                                ]);
                                $this->f_number('breakpoint', __('Breakpoint (px)', 'snbp'), __('Screen width below which the mobile layout kicks in.', 'snbp'), 320, 1024);
                                ?>
                            </div>
                        </div>

                        <!-- ADVANCED -->
                        <div class="snbp-panel" id="snbp-panel-advanced" style="display:none">
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Custom CSS', 'snbp'); ?></h2>
                                <?php $this->f_textarea('custom_css', __('Extra CSS', 'snbp'), __('Scope rules to .snbp-wrap. Added after the plugin styles.', 'snbp')); ?>
                            </div>
                            <div class="snbp-card">
                                <h2><?php esc_html_e('Shortcodes', 'snbp'); ?></h2>
                                <div class="snbp-row"><div class="snbp-row-control" style="flex:1">
                                    <p><code>[latest_notice]</code> &mdash; <?php esc_html_e('latest notices + View All button.', 'snbp'); ?><br>
                                    <span class="snbp-desc"><?php esc_html_e('Overrides:', 'snbp'); ?> <code>count</code>, <code>all_url</code>, <code>category</code>, <code>header</code></span></p>
                                    <p style="margin-top:14px"><code>[all_notices]</code> &mdash; <?php esc_html_e('full paginated list.', 'snbp'); ?><br>
                                    <span class="snbp-desc"><?php esc_html_e('Overrides:', 'snbp'); ?> <code>per_page</code>, <code>category</code>, <code>header</code></span></p>
                                    <p style="margin-top:14px"><code>[notice_subscribe]</code> &mdash; <?php esc_html_e('email signup form.', 'snbp'); ?></p>
                                </div></div>
                            </div>
                        </div>

                        <?php submit_button(__('Save Settings', 'snbp')); ?>
                    </div>

                    <!-- LIVE PREVIEW -->
                    <aside class="snbp-preview-col">
                        <div class="snbp-preview-card">
                            <p class="snbp-plabel"><span class="snbp-dot"></span><?php esc_html_e('Live preview', 'snbp'); ?></p>
                            <div id="snbp-preview"><?php $this->preview_markup($s); ?></div>
                        </div>
                    </aside>
                </div>
            </form>
        </div>

        <?php
    }


    private function preview_markup($s) {
        $cls   = esc_attr(implode(' ', $this->wrap_classes($s)));
        $sty   = esc_attr($this->wrap_style($s));
        $icon  = $this->pdf_icon();
        $badge = esc_html($s['badge_text']);
        $btn   = esc_html($s['btn_label']);
        $rows  = [
            ['Annual Sports Day — Schedule', true],
            ['Mid-Term Exam Routine (Grades 6–10)', false],
            ['Winter Break Holiday Notice', false],
        ];
        echo '<div class="' . $cls . '" style="' . $sty . '">';
        echo $this->board_header($s);
        echo '<div class="snbp-control-wrap snbp-preview-controls">';
        echo '<div class="snbp-controls">';
        echo '<label class="snbp-search"><span>' . esc_html($s['search_label']) . '</span><input type="search" value="" placeholder="' . esc_attr($s['search_placeholder']) . '" disabled></label>';
        echo '<label class="snbp-select-control"><span>' . esc_html($s['filter_label']) . '</span><select disabled><option>' . esc_html($s['filter_all_label']) . '</option></select></label>';
        echo '<label class="snbp-select-control"><span>' . esc_html($s['sort_label']) . '</span><select disabled><option>' . esc_html__('Notice date: newest first', 'snbp') . '</option></select></label>';
        echo '<button type="button" class="snbp-control-submit" disabled>' . esc_html__('Apply', 'snbp') . '</button>';
        echo '</div></div>';
        echo '<div class="snbp-summary"><span>' . esc_html__('3 notices found', 'snbp') . '</span></div>';
        echo '<table class="snbp-table"><thead><tr>';
        echo '<th class="snbp-th-sl">' . esc_html($s['col_sl']) . '</th>';
        echo '<th class="snbp-th-subject">' . esc_html($s['col_subject']) . '</th>';
        echo '<th class="snbp-th-date">' . esc_html($s['col_date']) . '</th>';
        echo '<th class="snbp-th-link">' . esc_html($s['col_link']) . '</th>';
        echo '</tr></thead><tbody>';
        $i = 1;
        foreach ($rows as $r) {
            echo '<tr' . ($i === 1 && !empty($s['feature_first']) ? ' class="snbp-featured"' : '') . '>';
            echo '<td class="snbp-sl" data-label="' . esc_attr($s['col_sl']) . '">' . $i++ . '</td>';
            echo '<td class="snbp-subject" data-label="' . esc_attr($s['col_subject']) . '">' . esc_html($r[0]);
            if ($r[1]) echo ' <span class="snbp-new">' . $badge . '</span>';
            echo '</td>';
            echo '<td class="snbp-date" data-label="' . esc_attr($s['col_date']) . '">May 30, 2026</td>';
            echo '<td class="snbp-link" data-label="' . esc_attr($s['col_link']) . '"><a class="snbp-btn" href="#" onclick="return false">' . $icon . $btn . '</a></td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
        echo '<div class="snbp-footer"><a class="snbp-all" href="#" onclick="return false">' . esc_html($s['all_label']) . '</a></div>';
        echo '</div>';
    }
}
