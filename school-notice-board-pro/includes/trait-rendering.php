<?php
if (!defined('ABSPATH')) exit;

trait SNBP_Rendering {
    /* ============================================================
     * Queries
     * ============================================================ */

    private function base_query_args($sort = '') {
        $s = $this->get_settings();
        $args = ['post_type' => 'notice', 'post_status' => 'publish'];
        $sort = $sort !== '' ? $sort : $s['order_by'];
        if (!isset($this->sort_options()[$sort])) $sort = $s['order_by'];

        switch ($sort) {
            case 'date_asc':
                $args['meta_query'] = [
                    'relation'  => 'OR',
                    'with_date' => ['key' => 'notice_date', 'compare' => 'EXISTS', 'type' => 'DATE'],
                    'no_date'   => ['key' => 'notice_date', 'compare' => 'NOT EXISTS'],
                ];
                $args['orderby'] = ['with_date' => 'ASC'];
                break;
            case 'post_date':
                $args['orderby'] = 'date'; $args['order'] = 'DESC';
                break;
            case 'post_date_asc':
                $args['orderby'] = 'date'; $args['order'] = 'ASC';
                break;
            case 'title':
                $args['orderby'] = 'title'; $args['order'] = 'ASC';
                break;
            case 'menu_order':
                $args['orderby'] = ['menu_order' => 'ASC', 'title' => 'ASC'];
                break;
            case 'date_meta':
            default:
                $args['meta_query'] = [
                    'relation'  => 'OR',
                    'with_date' => ['key' => 'notice_date', 'compare' => 'EXISTS', 'type' => 'DATE'],
                    'no_date'   => ['key' => 'notice_date', 'compare' => 'NOT EXISTS'],
                ];
                $args['orderby'] = ['with_date' => 'DESC'];
        }
        return $args;
    }

    /* ============================================================
     * Shortcodes
     * ============================================================ */

    function latest($atts) {
        $s = $this->get_settings();
        $a = shortcode_atts([
            'count'    => $s['latest_count'],
            'all_url'  => $s['all_url'],
            'category' => '',
            'header'   => '1',
        ], $atts, 'latest_notice');

        $args = array_merge($this->base_query_args(), [
            'posts_per_page' => max(1, (int) $a['count']),
        ]);
        if ($a['category'] !== '') {
            $args['tax_query'] = [['taxonomy' => 'notice_cat', 'field' => 'slug', 'terms' => sanitize_title($a['category'])]];
        }

        return $this->render_table(new WP_Query($args), ['footer_url' => $a['all_url'], 'header' => $a['header'] !== '0', 'count' => false]);
    }

    function all_notices($atts) {
        $s = $this->get_settings();
        $a = shortcode_atts(['per_page' => $s['per_page'], 'category' => '', 'header' => '1'], $atts, 'all_notices');
        $paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));

        // Locked category (shortcode att) takes priority over the dropdown filter.
        $locked = $a['category'] !== '';
        $current = $locked ? sanitize_title($a['category']) : (isset($_GET['snbp_cat']) ? sanitize_title(wp_unslash($_GET['snbp_cat'])) : '');
        $search = !empty($s['show_search']) && isset($_GET['snbp_search']) ? sanitize_text_field(wp_unslash($_GET['snbp_search'])) : '';
        $sort_options = $this->sort_options();
        $sort = !empty($s['show_sort']) && isset($_GET['snbp_sort']) ? sanitize_key(wp_unslash($_GET['snbp_sort'])) : '';
        if ($sort !== '' && !isset($sort_options[$sort])) $sort = '';

        $args = array_merge($this->base_query_args($sort), [
            'posts_per_page' => max(1, (int) $a['per_page']),
            'paged'          => $paged,
        ]);
        if ($current !== '') {
            $args['tax_query'] = [['taxonomy' => 'notice_cat', 'field' => 'slug', 'terms' => $current]];
        }
        if ($search !== '') {
            $args['s'] = $search;
        }

        return $this->render_table(new WP_Query($args), [
            'header'         => $a['header'] !== '0',
            'count'          => true,
            'paginate'       => true,
            'filter'         => !$locked && !empty($s['show_filter']),
            'filter_current' => $current,
            'search_enabled' => !empty($s['show_search']),
            'search'         => $search,
            'sort_enabled'   => !empty($s['show_sort']),
            'sort'           => $sort,
        ]);
    }

    /* ============================================================
     * Rendering
     * ============================================================ */

    private function wrap_classes($s) {
        $c = [
            'snbp-wrap',
            'snbp-style-' . $s['style_preset'],
            'snbp-display-' . $s['display_mode'],
            'snbp-density-' . $s['density'],
            'snbp-surface-' . $s['surface_style'],
            'snbp-btn-' . $s['btn_style'],
            'snbp-effect-' . $s['button_effect'],
            'snbp-font-' . $s['font_family'],
            'snbp-anim-' . $s['badge_anim'],
            'snbp-badge-' . $s['badge_style'],
            'snbp-mobile-' . $s['mobile_layout'],
        ];
        if (!empty($s['zebra']))          $c[] = 'snbp-zebra';
        if (!empty($s['hover']))          $c[] = 'snbp-hover';
        if (!empty($s['uppercase_head'])) $c[] = 'snbp-upper';
        if ($s['dark_mode'] === 'on')     $c[] = 'snbp-dark';
        if ($s['dark_mode'] === 'auto')   $c[] = 'snbp-auto';
        if (empty($s['show_sl']))         $c[] = 'snbp-hide-sl';
        if (empty($s['show_date']))       $c[] = 'snbp-hide-date';
        if (empty($s['show_icon']))       $c[] = 'snbp-no-icon';
        return $c;
    }

    private function wrap_style($s) {
        $colors = $this->colors($s);
        return sprintf('--snbp-accent:%s;--snbp-accent-2:%s;--snbp-view:%s;--snbp-new:%s;--snbp-radius:%dpx;',
            $colors['accent'], $colors['accent_2'], $colors['btn_color'], $colors['badge_color'], (int) $s['radius']);
    }

    private function pdf_icon() {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>';
    }

    private function notice_icon($name) {
        $icons = [
            'document'  => '<path d="M14 2H7a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7z"/><path d="M14 2v5h5"/><path d="M9 13h6"/><path d="M9 17h6"/>',
            'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4"/><path d="M8 3v4"/><path d="M3 11h18"/><path d="M8 15h.01"/><path d="M12 15h.01"/><path d="M16 15h.01"/>',
            'sparkle'   => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/><path d="M5 4l.7 1.6L7 6.3l-1.3.7L5 8.5 4.3 7 3 6.3l1.3-.7z"/>',
            'megaphone' => '<path d="M3 11v2a2 2 0 0 0 2 2h2l4 5v-5l8 3V6l-8 3H5a2 2 0 0 0-2 2z"/><path d="M19 9a4 4 0 0 1 0 6"/>',
        ];
        $paths = isset($icons[$name]) ? $icons[$name] : $icons['megaphone'];
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
    }

    private function board_header($s) {
        if (empty($s['show_header'])) return '';

        $title = trim((string) $s['board_title']);
        $subtitle = trim((string) $s['board_subtitle']);
        if ($title === '' && $subtitle === '') return '';

        $cls = 'snbp-board-head snbp-head-' . sanitize_html_class($s['header_style']);
        $html  = '<div class="' . esc_attr($cls) . '">';
        $html .= '<span class="snbp-head-icon">' . $this->notice_icon($s['header_icon']) . '</span>';
        $html .= '<div class="snbp-head-copy">';
        if ($title !== '') $html .= '<h2>' . esc_html($title) . '</h2>';
        if ($subtitle !== '') $html .= '<p>' . esc_html($subtitle) . '</p>';
        $html .= '</div></div>';
        return $html;
    }

    private function sort_options() {
        return [
            'date_meta'     => __('Notice date: newest first', 'snbp'),
            'date_asc'      => __('Notice date: oldest first', 'snbp'),
            'post_date'     => __('Created date: newest first', 'snbp'),
            'post_date_asc' => __('Created date: oldest first', 'snbp'),
            'title'         => __('Title A-Z', 'snbp'),
            'menu_order'    => __('Manual order', 'snbp'),
        ];
    }

    private function controls_bar($s, $opts) {
        $has_filter = !empty($opts['filter']);
        $has_search = !empty($opts['search_enabled']);
        $has_sort   = !empty($opts['sort_enabled']);
        if (!$has_filter && !$has_search && !$has_sort) return '';

        $current_cat = isset($opts['filter_current']) ? (string) $opts['filter_current'] : '';
        $search      = isset($opts['search']) ? (string) $opts['search'] : '';
        $sort        = isset($opts['sort']) ? (string) $opts['sort'] : '';
        $sort_opts   = $this->sort_options();
        if ($sort === '' || !isset($sort_opts[$sort])) $sort = $s['order_by'];

        $terms = [];
        if ($has_filter) {
            $terms = get_terms(['taxonomy' => 'notice_cat', 'hide_empty' => true]);
            if (empty($terms) || is_wp_error($terms)) $has_filter = false;
        }
        if (!$has_filter && !$has_search && !$has_sort) return '';
        $show_form = $has_search || $has_sort || ($has_filter && $s['filter_style'] !== 'pills') || $current_cat !== '';

        ob_start(); ?>
        <div class="snbp-control-wrap">
            <?php if ($has_filter && $s['filter_style'] === 'pills') : ?>
                <div class="snbp-cat-pills" aria-label="<?php echo esc_attr($s['filter_label']); ?>">
                    <?php
                    $base_args = [];
                    if ($search !== '') $base_args['snbp_search'] = $search;
                    if ($sort !== '') $base_args['snbp_sort'] = $sort;
                    $all_url = remove_query_arg(['snbp_cat', 'paged']);
                    if (!empty($base_args)) $all_url = add_query_arg($base_args, $all_url);
                    ?>
                    <a class="snbp-pill<?php echo $current_cat === '' ? ' is-active' : ''; ?>" href="<?php echo esc_url($all_url); ?>"><?php echo esc_html($s['filter_all_label']); ?></a>
                    <?php foreach ($terms as $term) :
                        $url = add_query_arg(array_merge($base_args, ['snbp_cat' => $term->slug]), remove_query_arg(['snbp_cat', 'paged']));
                    ?>
                        <a class="snbp-pill<?php echo $current_cat === $term->slug ? ' is-active' : ''; ?>" href="<?php echo esc_url($url); ?>"><?php echo esc_html($term->name); ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($show_form) : ?>
            <form class="snbp-controls" method="get">
                <?php if ($has_search) : ?>
                    <label class="snbp-search">
                        <span><?php echo esc_html($s['search_label']); ?></span>
                        <input type="search" name="snbp_search" value="<?php echo esc_attr($search); ?>" placeholder="<?php echo esc_attr($s['search_placeholder']); ?>">
                    </label>
                <?php endif; ?>

                <?php if ($has_filter && $s['filter_style'] !== 'pills') : ?>
                    <label class="snbp-select-control">
                        <span><?php echo esc_html($s['filter_label']); ?></span>
                        <select name="snbp_cat">
                            <option value=""><?php echo esc_html($s['filter_all_label']); ?></option>
                            <?php foreach ($terms as $term) : ?>
                                <option value="<?php echo esc_attr($term->slug); ?>"<?php selected($current_cat, $term->slug); ?>><?php echo esc_html($term->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php elseif ($current_cat !== '') : ?>
                    <input type="hidden" name="snbp_cat" value="<?php echo esc_attr($current_cat); ?>">
                <?php endif; ?>

                <?php if ($has_sort) : ?>
                    <label class="snbp-select-control">
                        <span><?php echo esc_html($s['sort_label']); ?></span>
                        <select name="snbp_sort">
                            <?php foreach ($sort_opts as $key => $label) : ?>
                                <option value="<?php echo esc_attr($key); ?>"<?php selected($sort, $key); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>

                <?php if ($has_search || ($has_filter && $s['filter_style'] !== 'pills') || $has_sort) : ?>
                    <button type="submit" class="snbp-control-submit"><?php esc_html_e('Apply', 'snbp'); ?></button>
                <?php endif; ?>
                <?php if ($search !== '' || $current_cat !== '') : ?>
                    <a class="snbp-clear" href="<?php echo esc_url(remove_query_arg(['snbp_search', 'snbp_cat', 'paged'])); ?>"><?php echo esc_html($s['clear_label']); ?></a>
                <?php endif; ?>
            </form>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function result_summary($q, $s) {
        if (empty($s['show_count']) || !$q instanceof WP_Query) return '';
        $count = (int) $q->found_posts;
        $label = sprintf(_n('%s notice found', '%s notices found', $count, 'snbp'), number_format_i18n($count));
        return '<div class="snbp-summary"><span>' . esc_html($label) . '</span></div>';
    }

    private function format_date($ts, $s) {
        if (!$ts) return '';
        switch ($s['date_display']) {
            case 'relative':
                return sprintf(__('%s ago', 'snbp'), human_time_diff($ts, time()));
            case 'custom':
                return wp_date($s['date_custom'] ?: 'F j, Y', $ts);
            default:
                return wp_date(get_option('date_format'), $ts);
        }
    }

    private function filter_bar($s, $opts) {
        if (empty($opts['filter'])) return '';
        $terms = get_terms(['taxonomy' => 'notice_cat', 'hide_empty' => true]);
        if (empty($terms) || is_wp_error($terms)) return '';
        $current = $opts['filter_current'];
        ob_start(); ?>
        <form class="snbp-filter" method="get">
            <label class="snbp-filter-label" for="snbp-cat"><?php echo esc_html($s['filter_label']); ?></label>
            <select id="snbp-cat" name="snbp_cat" onchange="this.form.submit()">
                <option value=""><?php echo esc_html($s['filter_all_label']); ?></option>
                <?php foreach ($terms as $term) : ?>
                    <option value="<?php echo esc_attr($term->slug); ?>"<?php selected($current, $term->slug); ?>><?php echo esc_html($term->name); ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php
        return ob_get_clean();
    }

    private function render_table($q, $opts = []) {
        $s    = $this->get_settings();
        $opts = array_merge([
            'footer_url' => '',
            'paginate' => false,
            'filter' => false,
            'filter_current' => '',
            'search_enabled' => false,
            'search' => '',
            'sort_enabled' => false,
            'sort' => '',
            'header' => true,
            'count' => false,
        ], $opts);
        $cls  = esc_attr(implode(' ', $this->wrap_classes($s)));
        $sty  = esc_attr($this->wrap_style($s));
        $intro = (!empty($opts['header']) ? $this->board_header($s) : '') . $this->controls_bar($s, $opts);

        if (!$q->have_posts()) {
            wp_reset_postdata();
            return '<div class="' . $cls . '" style="' . $sty . '">' . $intro . (!empty($opts['count']) ? $this->result_summary($q, $s) : '') . '<p class="snbp-empty">' . esc_html($s['empty_text']) . '</p></div>';
        }

        $i = 1;
        if (!empty($opts['paginate'])) {
            $i = (max(1, (int) $q->query_vars['paged']) - 1) * (int) $q->query_vars['posts_per_page'] + 1;
        }

        $link_attr = $s['open_new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '';
        if ($s['force_download']) $link_attr .= ' download';

        ob_start(); ?>
        <div class="<?php echo $cls; ?>" style="<?php echo $sty; ?>">
            <?php echo $intro; ?>
            <?php if (!empty($opts['count'])) echo $this->result_summary($q, $s); ?>
            <table class="snbp-table">
                <thead>
                    <tr>
                        <th class="snbp-th-sl"><?php echo esc_html($s['col_sl']); ?></th>
                        <th class="snbp-th-subject"><?php echo esc_html($s['col_subject']); ?></th>
                        <th class="snbp-th-date"><?php echo esc_html($s['col_date']); ?></th>
                        <th class="snbp-th-link"><?php echo esc_html($s['col_link']); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php $row_index = 0; while ($q->have_posts()) : $q->the_post();
                    $id   = get_the_ID();
                    $pdf  = get_post_meta($id, 'notice_pdf', true);
                    $raw  = get_post_meta($id, 'notice_date', true);
                    $new  = get_post_meta($id, 'notice_new', true);
                    $ts   = $raw ? strtotime($raw) : 0;
                    $featured = !empty($s['feature_first']) && $row_index === 0 && (empty($opts['paginate']) || (int) $q->query_vars['paged'] <= 1);

                    $show_badge = (bool) $new;
                    if (!empty($s['auto_new']) && $ts) {
                        $age = (time() - $ts) / DAY_IN_SECONDS;
                        if ($age >= 0 && $age <= (int) $s['auto_new_days']) $show_badge = true;
                    }
                ?>
                    <tr<?php echo $featured ? ' class="snbp-featured"' : ''; ?>>
                        <td class="snbp-sl" data-label="<?php echo esc_attr($s['col_sl']); ?>"><?php echo (int) $i++; ?></td>
                        <td class="snbp-subject" data-label="<?php echo esc_attr($s['col_subject']); ?>">
                            <?php echo esc_html(get_the_title()); ?>
                            <?php if ($show_badge) : ?><span class="snbp-new"><?php echo esc_html($s['badge_text']); ?></span><?php endif; ?>
                        </td>
                        <td class="snbp-date" data-label="<?php echo esc_attr($s['col_date']); ?>">
                            <?php $d = $this->format_date($ts, $s); echo $d ? esc_html($d) : '<span class="snbp-muted">&mdash;</span>'; ?>
                        </td>
                        <td class="snbp-link" data-label="<?php echo esc_attr($s['col_link']); ?>">
                            <?php if ($pdf) : ?>
                                <a class="snbp-btn" href="<?php echo esc_url($pdf); ?>"<?php echo $link_attr; ?>><?php echo $this->pdf_icon() . esc_html($s['btn_label']); ?></a>
                            <?php else : ?>
                                <span class="snbp-muted">&mdash;</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php $row_index++; endwhile; ?>
                </tbody>
            </table>

            <?php
            if (!empty($opts['paginate']) && $q->max_num_pages > 1) :
                $big   = 999999999;
                $links = paginate_links([
                    'base'      => str_replace($big, '%#%', esc_url(get_pagenum_link($big))),
                    'format'    => '?paged=%#%',
                    'current'   => max(1, (int) $q->query_vars['paged']),
                    'total'     => (int) $q->max_num_pages,
                    'add_args'  => $opts['filter_current'] !== '' ? ['snbp_cat' => $opts['filter_current']] : [],
                    'prev_text' => '&lsaquo; ' . esc_html__('Prev', 'snbp'),
                    'next_text' => esc_html__('Next', 'snbp') . ' &rsaquo;',
                    'type'      => 'plain',
                ]);
                if ($links) : ?>
                    <nav class="snbp-pagination" aria-label="<?php esc_attr_e('Notices pagination', 'snbp'); ?>"><?php echo $links; ?></nav>
                <?php endif;
            endif; ?>

            <?php if (!empty($opts['footer_url'])) : ?>
                <div class="snbp-footer">
                    <a class="snbp-all" href="<?php echo esc_url($opts['footer_url']); ?>"><?php echo esc_html($s['all_label']); ?></a>
                </div>
            <?php endif; ?>
        </div>
        <?php
        wp_reset_postdata();
        return ob_get_clean();
    }
}
