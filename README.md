# School Notice Board Pro

A WordPress plugin for a school notice board with PDF notices.

## Features
- `[latest_notice]`, `[all_notices]`, and `[notice_subscribe]` shortcodes
- Media-library PDF picker on the notice editor
- Display modes: polished table, card grid, timeline
- Ready-made color palettes plus custom colors
- Search, sort, and category filtering (dropdown or pills)
- Animated "NEW" badge with auto-expiry
- Double opt-in email alerts on publish, with batched sending
- Responsive mobile layouts (stacked cards, scroll, compact)
- Full settings panel with a live preview

## Requirements
- WordPress 5.0+
- PHP 7.0+

## Install
1. Download/clone into `wp-content/plugins/school-notice-board-pro/`.
2. Activate **School Notice Board Pro** in the WordPress admin.
3. Configure under **Notices → Settings**.

## Shortcodes
| Shortcode | Purpose | Overrides |
|---|---|---|
| `[latest_notice]` | Latest notices + "View All" button | `count`, `all_url`, `category`, `header` |
| `[all_notices]` | Full paginated list | `per_page`, `category`, `header` |
| `[notice_subscribe]` | Email signup form | — |
