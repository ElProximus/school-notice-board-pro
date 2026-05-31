<?php
if (!defined('ABSPATH')) exit;

trait SNBP_Post_Type {
    /* ============================================================
     * Custom post type
     * ============================================================ */

    function cpt() {
        $labels = [
            'name'               => __('Notices', 'snbp'),
            'singular_name'      => __('Notice', 'snbp'),
            'add_new'            => __('Add New', 'snbp'),
            'add_new_item'       => __('Add New Notice', 'snbp'),
            'edit_item'          => __('Edit Notice', 'snbp'),
            'new_item'           => __('New Notice', 'snbp'),
            'view_item'          => __('View Notice', 'snbp'),
            'search_items'       => __('Search Notices', 'snbp'),
            'all_items'          => __('All Notices', 'snbp'),
            'not_found'          => __('No notices found', 'snbp'),
            'not_found_in_trash' => __('No notices found in Trash', 'snbp'),
            'menu_name'          => __('Notices', 'snbp'),
        ];

        register_post_type('notice', [
            'labels'       => $labels,
            'public'       => true,
            'show_in_menu' => true,
            'show_in_rest' => true,
            'menu_icon'    => 'dashicons-media-document',
            'supports'     => ['title', 'page-attributes'],
            'has_archive'  => false,
            'rewrite'      => ['slug' => 'notice'],
        ]);

        register_taxonomy('notice_cat', 'notice', [
            'labels' => [
                'name'          => __('Notice Categories', 'snbp'),
                'singular_name' => __('Notice Category', 'snbp'),
                'menu_name'     => __('Categories', 'snbp'),
                'add_new_item'  => __('Add New Category', 'snbp'),
                'edit_item'     => __('Edit Category', 'snbp'),
                'search_items'  => __('Search Categories', 'snbp'),
                'all_items'     => __('All Categories', 'snbp'),
            ],
            'public'            => true,
            'hierarchical'      => true,
            'show_in_rest'      => true,
            'show_admin_column' => true,
            'rewrite'           => ['slug' => 'notice-category'],
        ]);
    }

    function redirect_single() {
        if (!is_singular('notice')) return;
        $s = $this->get_settings();

        if ($s['single_action'] === 'page') return;

        if ($s['single_action'] === '404') {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            nocache_headers();
            return;
        }

        $pdf = get_post_meta(get_queried_object_id(), 'notice_pdf', true);
        if ($pdf) {
            wp_redirect(esc_url_raw($pdf));
            exit;
        }
    }

    /* ============================================================
     * Notice editor meta box
     * ============================================================ */

    function meta() {
        add_meta_box('snbp_notice', __('Notice Details', 'snbp'), [$this, 'box'], 'notice', 'normal', 'high');
    }

    function box($post) {
        wp_nonce_field('snbp_save', 'snbp_nonce');
        $pdf  = get_post_meta($post->ID, 'notice_pdf', true);
        $date = get_post_meta($post->ID, 'notice_date', true);
        $new  = get_post_meta($post->ID, 'notice_new', true);
        ?>
        <p><label for="snbp_pdf"><strong><?php esc_html_e('PDF file', 'snbp'); ?></strong></label></p>
        <div style="display:flex;gap:8px;align-items:center;">
            <input type="url" id="snbp_pdf" name="notice_pdf" value="<?php echo esc_attr($pdf); ?>" placeholder="https://…" style="flex:1;">
            <button type="button" class="button" id="snbp_pdf_select"><?php esc_html_e('Select / Upload', 'snbp'); ?></button>
        </div>
        <p class="description"><?php esc_html_e('Link to the notice PDF, or pick a file from the Media Library.', 'snbp'); ?></p>

        <p><label for="snbp_date"><strong><?php esc_html_e('Publish date', 'snbp'); ?></strong></label></p>
        <input type="date" id="snbp_date" name="notice_date" value="<?php echo esc_attr($date); ?>">
        <p class="description"><?php esc_html_e('Used for ordering and the date column. Defaults to today if left blank.', 'snbp'); ?></p>

        <p style="margin-top:12px;">
            <label><input type="checkbox" name="notice_new" value="1" <?php checked($new, 1); ?>> <?php esc_html_e('Show "NEW" badge', 'snbp'); ?></label>
        </p>

        <script>
        jQuery(function ($) {
            $('#snbp_pdf_select').on('click', function (e) {
                e.preventDefault();
                var frame = wp.media({
                    title: <?php echo wp_json_encode(__('Select or upload a PDF', 'snbp')); ?>,
                    button: { text: <?php echo wp_json_encode(__('Use this file', 'snbp')); ?> },
                    library: { type: 'application/pdf' },
                    multiple: false
                });
                frame.on('select', function () {
                    var att = frame.state().get('selection').first().toJSON();
                    $('#snbp_pdf').val(att.url);
                });
                frame.open();
            });
        });
        </script>
        <?php
    }

    function save($id) {
        if (!isset($_POST['snbp_nonce']) || !wp_verify_nonce($_POST['snbp_nonce'], 'snbp_save')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $id)) return;

        update_post_meta($id, 'notice_pdf', esc_url_raw($_POST['notice_pdf'] ?? ''));

        $date = sanitize_text_field($_POST['notice_date'] ?? '');
        if ($date === '') $date = current_time('Y-m-d');
        update_post_meta($id, 'notice_date', $date);

        update_post_meta($id, 'notice_new', isset($_POST['notice_new']) ? 1 : 0);
    }
}
