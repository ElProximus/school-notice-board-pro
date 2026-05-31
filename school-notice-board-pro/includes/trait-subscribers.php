<?php
if (!defined('ABSPATH')) exit;

trait SNBP_Subscribers {
    /* ============================================================
     * Subscribers & email alerts
     * ============================================================ */

    private function subs_table() {
        global $wpdb;
        return $wpdb->prefix . 'snbp_subscribers';
    }

    function activate() {
        $this->create_table();
        $this->cpt();
        flush_rewrite_rules();
        update_option('snbp_db_version', '1');
    }

    function maybe_upgrade() {
        if (get_option('snbp_db_version') === '1') return;
        $this->create_table();
        update_option('snbp_db_version', '1');
    }

    private function create_table() {
        global $wpdb;
        $table   = $this->subs_table();
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            email varchar(190) NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'pending',
            token varchar(64) NOT NULL DEFAULT '',
            created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
            PRIMARY KEY  (id),
            UNIQUE KEY email (email),
            KEY token (token)
        ) {$charset};";
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    /* Front-end signup form posts here (admin-post.php). */
    function handle_subscribe() {
        $redirect = wp_get_referer() ?: home_url('/');
        $ok    = isset($_POST['snbp_sub_nonce']) && wp_verify_nonce($_POST['snbp_sub_nonce'], 'snbp_subscribe');
        $email = isset($_POST['snbp_email']) ? sanitize_email(wp_unslash($_POST['snbp_email'])) : '';

        if (!$ok || !is_email($email)) {
            wp_safe_redirect(add_query_arg('snbp_sub', 'invalid', $redirect));
            exit;
        }

        global $wpdb;
        $t        = $this->subs_table();
        $existing = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t} WHERE email = %s", $email));
        $token    = wp_generate_password(32, false);

        if ($existing && $existing->status === 'confirmed') {
            wp_safe_redirect(add_query_arg('snbp_sub', 'already', $redirect));
            exit;
        }

        if ($existing) {
            $wpdb->update($t, ['status' => 'pending', 'token' => $token], ['id' => $existing->id]);
        } else {
            $wpdb->insert($t, ['email' => $email, 'status' => 'pending', 'token' => $token, 'created' => current_time('mysql')]);
        }

        $this->send_confirm_email($email, $token);
        wp_safe_redirect(add_query_arg('snbp_sub', 'pending', $redirect));
        exit;
    }

    /* Confirm / unsubscribe links land here (on init). */
    function handle_actions() {
        if (empty($_GET['snbp_action']) || empty($_GET['token'])) return;
        $action = sanitize_key($_GET['snbp_action']);
        $token  = sanitize_text_field(wp_unslash($_GET['token']));

        global $wpdb;
        $t   = $this->subs_table();
        $sub = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t} WHERE token = %s", $token));
        if (!$sub) wp_die(esc_html__('This link is invalid or has expired.', 'snbp'), '', ['response' => 200]);

        if ($action === 'confirm') {
            $wpdb->update($t, ['status' => 'confirmed'], ['id' => $sub->id]);
            wp_die(esc_html__('Thanks! Your subscription is confirmed.', 'snbp'), '', ['response' => 200]);
        }
        if ($action === 'unsubscribe') {
            $wpdb->update($t, ['status' => 'unsubscribed'], ['id' => $sub->id]);
            wp_die(esc_html__('You have been unsubscribed.', 'snbp'), '', ['response' => 200]);
        }
    }

    function subscribe_form() {
        $s   = $this->get_settings();
        $colors = $this->colors($s);
        $msg = '';
        if (isset($_GET['snbp_sub'])) {
            $map = [
                'pending' => __('Almost there — check your email to confirm your subscription.', 'snbp'),
                'already' => __("You're already subscribed.", 'snbp'),
                'invalid' => __('Please enter a valid email address.', 'snbp'),
            ];
            $k = sanitize_key($_GET['snbp_sub']);
            if (isset($map[$k])) $msg = '<p class="snbp-sub-msg">' . esc_html($map[$k]) . '</p>';
        }

        ob_start(); ?>
        <div class="snbp-subscribe" style="--snbp-accent:<?php echo esc_attr($colors['accent']); ?>;--snbp-accent-2:<?php echo esc_attr($colors['accent_2']); ?>">
            <?php echo $msg; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="snbp_subscribe">
                <?php wp_nonce_field('snbp_subscribe', 'snbp_sub_nonce'); ?>
                <input type="email" name="snbp_email" required placeholder="<?php esc_attr_e('Your email address', 'snbp'); ?>">
                <button type="submit"><?php esc_html_e('Subscribe', 'snbp'); ?></button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    private function send_confirm_email($email, $token) {
        $confirm = add_query_arg(['snbp_action' => 'confirm', 'token' => $token], home_url('/'));
        $subject = sprintf(__('Confirm your subscription to %s', 'snbp'), get_bloginfo('name'));
        $body  = '<p>' . esc_html__('Please confirm you would like to receive new notice alerts.', 'snbp') . '</p>';
        $body .= '<p><a class="snbp-mail-btn" href="' . esc_url($confirm) . '">' . esc_html__('Confirm subscription', 'snbp') . '</a></p>';
        $body .= '<p style="color:#888;font-size:12px">' . esc_html__('If you did not request this, you can ignore this email.', 'snbp') . '</p>';
        $this->mail($email, $subject, $body);
    }

    /* Queue alerts the first time a notice is published. */
    function on_publish($new_status, $old_status, $post) {
        if (!$post || $post->post_type !== 'notice') return;
        if ($new_status !== 'publish' || $old_status === 'publish') return;

        $s = $this->get_settings();
        if (empty($s['enable_email'])) return;
        if (get_post_meta($post->ID, 'snbp_notified', true)) return;

        update_post_meta($post->ID, 'snbp_notified', 1);
        wp_schedule_single_event(time() + 10, 'snbp_send_batch', [$post->ID, 0]);
    }

    function send_batch($post_id, $offset) {
        $s = $this->get_settings();
        if (empty($s['enable_email'])) return;

        $post = get_post($post_id);
        if (!$post || $post->post_status !== 'publish') return;

        $batch = max(1, (int) $s['email_batch']);
        global $wpdb;
        $t    = $this->subs_table();
        $subs = $wpdb->get_results($wpdb->prepare(
            "SELECT email, token FROM {$t} WHERE status = 'confirmed' ORDER BY id ASC LIMIT %d OFFSET %d",
            $batch, (int) $offset
        ));
        if (empty($subs)) return;

        $title   = get_the_title($post_id);
        $pdf     = get_post_meta($post_id, 'notice_pdf', true);
        $link    = $pdf ?: get_permalink($post_id);
        $subject = str_replace(['{title}', '{site}'], [$title, get_bloginfo('name')], $s['email_subject']);

        foreach ($subs as $sub) {
            $unsub = add_query_arg(['snbp_action' => 'unsubscribe', 'token' => $sub->token], home_url('/'));
            $body  = '<h2 style="margin:0 0 12px;font-size:19px">' . esc_html($title) . '</h2>';
            $body .= '<p><a class="snbp-mail-btn" href="' . esc_url($link) . '">' . esc_html__('View notice', 'snbp') . '</a></p>';
            $body .= '<p style="color:#888;font-size:12px;margin-top:24px">' . esc_html__('You receive these because you subscribed.', 'snbp')
                   . ' <a href="' . esc_url($unsub) . '">' . esc_html__('Unsubscribe', 'snbp') . '</a></p>';
            $this->mail($sub->email, $subject, $body);
        }

        if (count($subs) === $batch) {
            wp_schedule_single_event(time() + 60, 'snbp_send_batch', [$post_id, (int) $offset + $batch]);
        }
    }

    private function mail($to, $subject, $body) {
        $s         = $this->get_settings();
        $from_name = $s['email_from_name'] !== '' ? $s['email_from_name'] : get_bloginfo('name');
        $from      = $s['email_from'] !== '' ? $s['email_from'] : get_option('admin_email');
        $headers   = [
            'Content-Type: text/html; charset=UTF-8',
            sprintf('From: %s <%s>', $from_name, $from),
        ];
        wp_mail($to, $subject, $this->email_wrap($body), $headers);
    }

    private function email_wrap($body) {
        $settings = $this->get_settings();
        $accent = $this->colors($settings)['accent'];
        return '<div style="font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;color:#1f2933;line-height:1.5">'
            . '<style>.snbp-mail-btn{display:inline-block;background:' . esc_attr($accent) . ';color:#fff;padding:11px 20px;border-radius:8px;text-decoration:none;font-weight:600}</style>'
            . $body
            . '</div>';
    }
}
