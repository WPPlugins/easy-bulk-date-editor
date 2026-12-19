<?php
/**
 * Plugin Name:       Easy Bulk Date Editor
 * Plugin URI:        https://wordpress.andremoura.com
 * Description:       Bulk edit post publish dates by category or author from a single admin screen, including an optional "shift by" tool.
 * Version:           1.4.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Andre Moura
 * Author URI:        https://www.andremoura.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       easy-bulk-date-editor
 *
 * @package Easy_Bulk_Date_Editor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EASYBDE_VERSION', '1.4.0' );

/**
 * Main plugin class.
 */
class Easy_Bulk_Date_Editor {

	/**
	 * Nonce action used by the AJAX requests.
	 */
	const NONCE_ACTION = 'easybde_nonce';

	/**
	 * Hard ceiling for posts handled in one request (load or save).
	 */
	const MAX_PER_REQUEST = 100;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'easybde_register_tools_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'easybde_enqueue_assets' ) );
		add_action( 'wp_ajax_easybde_load_posts', array( $this, 'easybde_ajax_load_posts' ) );
		add_action( 'wp_ajax_easybde_save_dates', array( $this, 'easybde_ajax_save_dates' ) );
	}

	/**
	 * Number of posts loaded per page. Filterable by developers.
	 *
	 * @return int
	 */
	protected function get_per_page() {
		/**
		 * Filters how many posts are loaded per page.
		 *
		 * @param int $per_page Default 25. Clamped between 1 and 100.
		 */
		$per_page = (int) apply_filters( 'easybde_posts_per_page', 25 );

		return max( 1, min( self::MAX_PER_REQUEST, $per_page ) );
	}

	/**
	 * Register the Tools → Easy Bulk Date Editor page.
	 */
	public function easybde_register_tools_page() {
		add_management_page(
			__( 'Easy Bulk Date Editor', 'easy-bulk-date-editor' ),
			__( 'Easy Bulk Date Editor', 'easy-bulk-date-editor' ),
			'edit_posts',
			'easy-bulk-date-editor',
			array( $this, 'easybde_render_page' )
		);
	}

	/**
	 * Enqueue scripts and styles for the tools page.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function easybde_enqueue_assets( $hook_suffix ) {
		// Load only on our tools page.
		if ( 'tools_page_easy-bulk-date-editor' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'easybde-admin',
			plugins_url( 'assets/css/admin.css', __FILE__ ),
			array(),
			EASYBDE_VERSION
		);

		wp_enqueue_script(
			'easybde-admin',
			plugins_url( 'assets/js/admin.js', __FILE__ ),
			array( 'jquery' ),
			EASYBDE_VERSION,
			true
		);

		wp_localize_script(
			'easybde-admin',
			'EasyBDEData',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( self::NONCE_ACTION ),
				'i18n'     => array(
					'no_posts'      => __( 'No posts found for this filter.', 'easy-bulk-date-editor' ),
					'loading'       => __( 'Loading posts…', 'easy-bulk-date-editor' ),
					/* translators: 1: number of posts loaded, 2: current page, 3: total pages, 4: total posts found. */
					'loaded'        => __( 'Loaded %1$s posts (page %2$s of %3$s, total %4$s)', 'easy-bulk-date-editor' ),
					'error_loading' => __( 'Error loading posts.', 'easy-bulk-date-editor' ),
					'error_saving'  => __( 'Error saving.', 'easy-bulk-date-editor' ),
					'saving'        => __( 'Saving…', 'easy-bulk-date-editor' ),
					'save_changes'  => __( 'Save changes', 'easy-bulk-date-editor' ),
					'col_id'        => __( 'ID', 'easy-bulk-date-editor' ),
					'col_title'     => __( 'Title', 'easy-bulk-date-editor' ),
					'col_current'   => __( 'Current', 'easy-bulk-date-editor' ),
					'col_new_date'  => __( 'New date', 'easy-bulk-date-editor' ),
					'select_all'    => __( 'Select all', 'easy-bulk-date-editor' ),
					'select_row'    => __( 'Select this post', 'easy-bulk-date-editor' ),
					'prev'          => __( '« Prev', 'easy-bulk-date-editor' ),
					'next'          => __( 'Next »', 'easy-bulk-date-editor' ),
					/* translators: 1: current page, 2: total pages. */
					'page_of'       => __( 'Page %1$s of %2$s', 'easy-bulk-date-editor' ),
					'shift_needed'  => __( 'Enter days or hours to shift.', 'easy-bulk-date-editor' ),
					'none_selected' => __( 'Select at least one post first.', 'easy-bulk-date-editor' ),
					'shift_applied' => __( 'Shift applied to selected rows. Remember to save.', 'easy-bulk-date-editor' ),
					'no_changes'    => __( 'There are no date changes to save.', 'easy-bulk-date-editor' ),
					/* translators: 1: number of posts updated, 2: number of posts left unchanged, 3: number of posts that failed. */
					'saved'         => __( 'Updated: %1$s | Unchanged: %2$s | Failed: %3$s', 'easy-bulk-date-editor' ),
				),
			)
		);
	}

	/**
	 * Render the tools page.
	 */
	public function easybde_render_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'easy-bulk-date-editor' ) );
		}

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Easy Bulk Date Editor', 'easy-bulk-date-editor' ); ?></h1>

			<div class="easybde-tabs">
				<ul class="easybde-tabs-nav" role="tablist">
					<li role="presentation">
						<button type="button" role="tab" id="easybde-tab-btn-browser" class="easybde-tab-btn active" data-tab="easybde-tab-browser" aria-selected="true" aria-controls="easybde-tab-browser">
							<?php esc_html_e( 'Browser', 'easy-bulk-date-editor' ); ?>
						</button>
					</li>
					<li role="presentation">
						<button type="button" role="tab" id="easybde-tab-btn-plugins" class="easybde-tab-btn" data-tab="easybde-tab-plugins" aria-selected="false" aria-controls="easybde-tab-plugins">
							<?php esc_html_e( 'More Plugins', 'easy-bulk-date-editor' ); ?>
						</button>
					</li>
				</ul>
			</div>

			<!-- Browser Tab -->
			<div id="easybde-tab-browser" class="easybde-tab-content active" role="tabpanel" aria-labelledby="easybde-tab-btn-browser">
				<p><?php esc_html_e( 'Filter posts and edit their publish dates in bulk. Remember to back up your database before performing bulk changes.', 'easy-bulk-date-editor' ); ?></p>

				<div id="easybde_filter">
					<label for="easybde_filter_by">
						<?php esc_html_e( 'Filter by:', 'easy-bulk-date-editor' ); ?>
					</label>
					<select id="easybde_filter_by" name="easybde_filter_by" class="easybde-filter-by">
						<option value="category"><?php esc_html_e( 'Category', 'easy-bulk-date-editor' ); ?></option>
						<option value="author"><?php esc_html_e( 'Author', 'easy-bulk-date-editor' ); ?></option>
					</select>

					<span id="easybde_filter_category_wrap" class="easybde-filter-wrap">
						<label for="easybde_category" class="screen-reader-text">
							<?php esc_html_e( 'Category', 'easy-bulk-date-editor' ); ?>
						</label>
						<?php
						wp_dropdown_categories(
							array(
								'show_option_all' => __( 'All categories', 'easy-bulk-date-editor' ),
								'hide_empty'      => 0,
								'name'            => 'easybde_category',
								'id'              => 'easybde_category',
							)
						);
						?>
					</span>

					<span id="easybde_filter_author_wrap" class="easybde-filter-wrap" style="display:none;">
						<label for="easybde_author" class="screen-reader-text">
							<?php esc_html_e( 'Author', 'easy-bulk-date-editor' ); ?>
						</label>
						<?php
						wp_dropdown_users(
							array(
								'name'             => 'easybde_author',
								'id'               => 'easybde_author',
								'show_option_all'  => __( 'All authors', 'easy-bulk-date-editor' ),
								'role__in'         => array( 'administrator', 'editor', 'author', 'contributor' ),
								'orderby'          => 'display_name',
								'order'            => 'ASC',
								'include_selected' => true,
							)
						);
						?>
					</span>

					<button type="button" class="button button-secondary easybde-gap" id="easybde_load">
						<?php esc_html_e( 'Load posts', 'easy-bulk-date-editor' ); ?>
					</button>
					<span id="easybde_status" class="easybde-gap" role="status" aria-live="polite"></span>
				</div>

				<div id="easybde_controls" style="display:none;">
					<strong><?php esc_html_e( 'Shift selected by:', 'easy-bulk-date-editor' ); ?></strong>
					<input type="number" id="easybde_shift_days" value="0" step="1" class="small-text" />
					<label for="easybde_shift_days"><?php esc_html_e( 'days', 'easy-bulk-date-editor' ); ?></label>
					<input type="number" id="easybde_shift_hours" value="0" step="1" class="small-text easybde-gap" />
					<label for="easybde_shift_hours"><?php esc_html_e( 'hours', 'easy-bulk-date-editor' ); ?></label>

					<button type="button" class="button easybde-gap" id="easybde_shift">
						<?php esc_html_e( 'Apply shift', 'easy-bulk-date-editor' ); ?>
					</button>

					<button type="button" class="button easybde-gap" id="easybde_select_invert">
						<?php esc_html_e( 'Invert selection', 'easy-bulk-date-editor' ); ?>
					</button>

					<button type="button" class="button" id="easybde_select_none">
						<?php esc_html_e( 'Select none', 'easy-bulk-date-editor' ); ?>
					</button>
				</div>

				<div id="easybde_table_wrap"></div>
			</div>

			<!-- More Plugins Tab -->
			<div id="easybde-tab-plugins" class="easybde-tab-content" role="tabpanel" aria-labelledby="easybde-tab-btn-plugins">
				<h2><?php esc_html_e( 'Check Out My Other Plugins', 'easy-bulk-date-editor' ); ?></h2>
				<p><?php esc_html_e( 'Discover more tools to enhance your WordPress experience:', 'easy-bulk-date-editor' ); ?></p>

				<div class="easybde-plugins-grid">
					<div class="easybde-plugin-card">
						<h3><?php esc_html_e( 'Easy XML Sitemap', 'easy-bulk-date-editor' ); ?></h3>
						<p><?php esc_html_e( 'Easy XML Sitemap is a lightweight and extensible XML sitemap plugin for WordPress.', 'easy-bulk-date-editor' ); ?></p>
						<a href="https://wordpress.org/plugins/easy-xml-sitemap/" class="button button-primary" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Learn More', 'easy-bulk-date-editor' ); ?>
						</a>
					</div>

					<div class="easybde-plugin-card">
						<h3><?php esc_html_e( 'List Post Tags Shortcode', 'easy-bulk-date-editor' ); ?></h3>
						<p><?php esc_html_e( 'Display all post tags on your site using a simple shortcode with customizable format, sorting, and caching options.', 'easy-bulk-date-editor' ); ?></p>
						<a href="https://wordpress.org/plugins/list-post-tags-shortcode/" class="button button-primary" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Learn More', 'easy-bulk-date-editor' ); ?>
						</a>
					</div>
				</div>

				<div class="easybde-kofi-section">
					<h3><?php esc_html_e( 'Support My Work', 'easy-bulk-date-editor' ); ?></h3>
					<p><?php esc_html_e( 'If you find my plugins helpful, consider buying me a coffee! Your support helps me continue developing free WordPress tools for the community.', 'easy-bulk-date-editor' ); ?></p>
					<a href="https://ko-fi.com/andremouradev" class="easybde-kofi-btn" target="_blank" rel="noopener noreferrer">
						☕ <?php esc_html_e( 'Buy Me a Coffee', 'easy-bulk-date-editor' ); ?>
					</a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX handler to load posts.
	 */
	public function easybde_ajax_load_posts() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to edit posts.', 'easy-bulk-date-editor' ),
				),
				403
			);
		}

		$filter_by = isset( $_POST['filter_by'] ) ? sanitize_key( wp_unslash( $_POST['filter_by'] ) ) : 'category';
		if ( ! in_array( $filter_by, array( 'category', 'author' ), true ) ) {
			$filter_by = 'category';
		}

		$filter_val = isset( $_POST['filter_val'] ) ? absint( wp_unslash( $_POST['filter_val'] ) ) : 0;
		$paged      = isset( $_POST['paged'] ) ? max( 1, absint( wp_unslash( $_POST['paged'] ) ) ) : 1;
		$per_page   = $this->get_per_page();

		$args = array(
			'post_type'              => 'post',
			'posts_per_page'         => $per_page,
			// Secondary sort by ID keeps pagination stable when many posts share a date.
			'orderby'                => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'paged'                  => $paged,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		if ( 'category' === $filter_by && $filter_val > 0 ) {
			$args['cat'] = $filter_val;
		}

		if ( ! current_user_can( 'edit_others_posts' ) ) {
			// Users who can only edit their own posts only ever see their own posts.
			$args['author'] = get_current_user_id();
		} elseif ( 'author' === $filter_by && $filter_val > 0 ) {
			$args['author'] = $filter_val;
		}

		$query = new WP_Query( $args );
		$rows  = array();

		foreach ( $query->posts as $post ) {
			$post_id = (int) $post->ID;

			// The datetime-local input expects "YYYY-MM-DDTHH:MM".
			$dt    = get_post_datetime( $post );
			$value = ( $dt instanceof DateTimeInterface ) ? $dt->format( 'Y-m-d\TH:i' ) : '';

			$rows[] = array(
				'ID'                => $post_id,
				'title'             => get_the_title( $post_id ),
				'permalink'         => get_edit_post_link( $post_id, 'raw' ),
				'post_date_display' => get_the_time( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post_id ),
				'post_date'         => $value,
				'can_edit'          => current_user_can( 'edit_post', $post_id ),
			);
		}

		wp_send_json_success(
			array(
				'count' => count( $rows ),
				'rows'  => $rows,
				'meta'  => array(
					'paged'         => (int) $paged,
					'per_page'      => (int) $per_page,
					'found_posts'   => (int) $query->found_posts,
					'max_num_pages' => (int) $query->max_num_pages,
					'filter_by'     => $filter_by,
					'filter_val'    => (int) $filter_val,
				),
			)
		);
	}

	/**
	 * AJAX handler to save new dates.
	 */
	public function easybde_ajax_save_dates() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to edit posts.', 'easy-bulk-date-editor' ),
				),
				403
			);
		}

		$changes = array();
		if ( isset( $_POST['changes'] ) && is_array( $_POST['changes'] ) ) {
			// Each key and value is sanitized and strictly validated inside the loop below.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$changes = array_slice( wp_unslash( $_POST['changes'] ), 0, self::MAX_PER_REQUEST, true );
		}

		$updated   = 0;
		$unchanged = 0;
		$failed    = array();

		foreach ( $changes as $post_id_raw => $new_value_raw ) {
			$post_id = absint( $post_id_raw );

			if ( ! $post_id ) {
				continue;
			}

			$post = get_post( $post_id );

			// This tool only handles regular posts.
			if ( ! $post || 'post' !== $post->post_type ) {
				$failed[ $post_id ] = 'invalid_post';
				continue;
			}

			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				$failed[ $post_id ] = 'no_edit_cap';
				continue;
			}

			$new_value = is_scalar( $new_value_raw ) ? sanitize_text_field( (string) $new_value_raw ) : '';

			// Empty value: skip without changing the date.
			if ( '' === $new_value ) {
				continue;
			}

			$dt = $this->parse_local_datetime( $new_value );

			if ( null === $dt ) {
				$failed[ $post_id ] = 'bad_date';
				continue;
			}

			// The UI works with minute precision. Skip posts whose date did not really change,
			// so seconds, modified dates and revisions are not touched needlessly.
			$current = get_post_datetime( $post );
			if ( $current instanceof DateTimeInterface && $current->format( 'Y-m-d H:i' ) === $dt->format( 'Y-m-d H:i' ) ) {
				++$unchanged;
				continue;
			}

			$post_date = $dt->format( 'Y-m-d H:i:s' );

			$result = wp_update_post(
				array(
					'ID'            => $post_id,
					'post_date'     => $post_date,
					'post_date_gmt' => get_gmt_from_date( $post_date ),
					'edit_date'     => true,
				),
				true
			);

			if ( is_wp_error( $result ) ) {
				$failed[ $post_id ] = $result->get_error_code();
			} elseif ( ! $result ) {
				$failed[ $post_id ] = 'update_failed';
			} else {
				++$updated;
			}
		}

		wp_send_json_success(
			array(
				'updated'   => $updated,
				'unchanged' => $unchanged,
				'failed'    => $failed,
			)
		);
	}

	/**
	 * Strictly parse a "YYYY-MM-DDTHH:MM" (or with seconds) value in the site timezone.
	 *
	 * Rejects free-form strings such as "tomorrow", impossible dates such as 2026-02-31,
	 * and implausible years (for example 0026, typed by accident in the browser picker).
	 *
	 * @param string $value Raw value from the datetime-local input.
	 * @return DateTimeImmutable|null Parsed date, or null when invalid.
	 */
	protected function parse_local_datetime( $value ) {
		foreach ( array( 'Y-m-d\TH:i', 'Y-m-d\TH:i:s' ) as $format ) {
			$dt = DateTimeImmutable::createFromFormat( '!' . $format, $value, wp_timezone() );

			if ( $dt instanceof DateTimeImmutable && $dt->format( $format ) === $value && (int) $dt->format( 'Y' ) >= 1970 ) {
				return $dt;
			}
		}

		return null;
	}
}

new Easy_Bulk_Date_Editor();
