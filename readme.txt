=== Easy Bulk Date Editor ===
Contributors: andremoura
Donate link: https://ko-fi.com/andremouradev
Tags: bulk edit, post dates, scheduling, admin, posts
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bulk edit WordPress post publish dates by category or author, with paginated loading and a days/hours shift tool.

== Description ==

Easy Bulk Date Editor is a lightweight admin tool that lets you edit the publication dates of many posts from a single screen, with precision and control.

It avoids the usual performance pitfalls of bulk actions by loading posts page by page and saving only the dates you actually changed.

= Key features =

* Bulk edit post publication dates
* Shift selected posts forward or backward by days and/or hours
* Filter posts before editing, by category or by author
* Paginated loading (25 posts per page by default) for better performance on large sites
* Uses your site's native date and time formats and timezone
* Saves only the rows whose date really changed
* Secure AJAX operations with nonce and per-post capability checks
* No front-end impact: it is an admin-only tool, found under Tools → Easy Bulk Date Editor

= How it works =

1. Choose how to filter posts (by category or by author)
2. Load posts in manageable pages
3. Select the posts you want to edit
4. Adjust individual dates, or apply a bulk shift to the selected rows
5. Save your changes

Always back up your database before running bulk changes.

== Installation ==

1. Upload the plugin folder to the `/wp-content/plugins/` directory, or install it through the Plugins screen in WordPress.
2. Activate the plugin through the Plugins screen.
3. Go to Tools → Easy Bulk Date Editor.
4. Filter, load and edit your post dates.

== Frequently Asked Questions ==

= Does this plugin edit posts across multiple pages at once? =

No. Changes apply only to the posts loaded on the current page. This is intentional, to prevent accidental bulk changes and keep your data safe.

= Can I filter by both category and author at the same time? =

Not at this time. You can choose one filter type (category or author) before loading posts.

= Why is pagination limited to 25 posts? =

To avoid large, expensive database queries. Developers can change it with the `easybde_posts_per_page` filter (values are limited to between 1 and 100).

= Who can use it? =

Any user who can edit posts can open the screen, but every change is checked against that user's permission to edit that specific post. Users who cannot edit other people's posts only see their own posts.

= What happens to a published post if I move its date into the future? =

This is standard WordPress behavior: a published post given a future date becomes a scheduled post, and a scheduled post given a past date is published.

= Does this plugin modify post content or metadata? =

No. It only updates the post publication date fields (and, as WordPress does on any update, the "last modified" date).

= Which post types are supported? =

Regular posts only.

== Changelog ==

= 1.4.0 =
* Fix: only rows whose date was actually changed are saved. Unchanged posts are no longer touched, which previously reset their seconds and created needless revisions.
* Improvement: the days/hours shift is now plain wall-clock arithmetic, independent of the browser's timezone and its daylight saving gaps.
* Security: date values are strictly validated; free-form strings, impossible dates and implausible years are rejected.
* Security: all request data is read with sanitized `$_POST` access, and all values rendered by the script are escaped.
* Security: users who cannot edit other people's posts only see and edit their own posts; only regular posts can be changed.
* Improvement: all user-facing strings in the script are now translatable.
* Improvement: stable pagination when many posts share the same date.
* Improvement: new `easybde_posts_per_page` filter.
* Improvement: assets are versioned with the plugin version and moved to the `assets` folder; inline CSS/JS removed.
* Improvement: accessibility updates for the tabs, pagination, checkboxes and date fields.
* Fix: text domain mismatches and plugin header inconsistencies.
* Tested with WordPress 7.2.

= 1.2 =
* New: filter posts by author as well as by category.
* New: paginated loading (25 posts per page) with previous, next and page number controls.
* Improvement: reworked post loading for better performance on large databases.

= 1.1 =
* New: bulk shift by days and hours.
* New: select all, invert selection and select none controls.

= 1.0 =
* Initial release: bulk edit post publication dates, filter by category, inline date editing.

== Upgrade Notice ==

= 1.4.0 =
Saves only the dates you changed, hardens date validation and permissions, and is tested with WordPress 7.2.
