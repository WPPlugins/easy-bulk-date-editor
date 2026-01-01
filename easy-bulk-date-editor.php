<?php
/**
 * Plugin Name: Easy Bulk Date Editor
 * Description: Bulk edit post publish dates by category from a single admin screen, including an optional "shift by" tool.
 * Version: 1.3.1
 * Author: Andre Moura
 * Author URI: https://www.andremoura.com
 * Plugin URI:  https://wordpress.andremoura.com
 * Requires PHP: 7.2
 * Tested up to: 6.9
 * Text Domain: easy-bulk-date-editor
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Main plugin class.
 */
class Easy_Bulk_Date_Editor {

    /**
     * Maximum number of posts to load in one request.
     *
     * @var int
     */
    protected $per_page = 25;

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
            plugins_url( 'bde.css', __FILE__ ),
            array(),
            '1.1'
        );

        wp_enqueue_script(
            'easybde-admin',
            plugins_url( 'bde.js', __FILE__ ),
            array( 'jquery' ),
            '1.1',
            true
        );

        wp_localize_script(
            'easybde-admin',
            'EasyBDEData',
            array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'easybde_nonce' ),
                'i18n'     => array(
                    'no_posts' => __( 'No posts found for this filter.', 'easy-bulk-date-editor' ),
                    'loading'  => __( 'Loading posts…', 'easy-bulk-date-editor' ),
                ),
            )
        );
        
        // Inline styles for tabs
        wp_add_inline_style( 'easybde-admin', '
            .easybde-tabs {
                margin: 20px 0 0 0;
                border-bottom: 1px solid #ccd0d4;
            }
            .easybde-tabs-nav {
                display: flex;
                gap: 0;
                margin: 0;
                padding: 0;
                list-style: none;
            }
            .easybde-tabs-nav li {
                margin: 0;
            }
            .easybde-tabs-nav button {
                background: #f0f0f1;
                border: 1px solid #ccd0d4;
                border-bottom: none;
                padding: 10px 20px;
                cursor: pointer;
                font-size: 14px;
                font-weight: 600;
                color: #50575e;
                border-radius: 4px 4px 0 0;
                margin-right: 4px;
                transition: all 0.2s;
            }
            .easybde-tabs-nav button:hover {
                background: #fff;
                color: #2271b1;
            }
            .easybde-tabs-nav button.active {
                background: #fff;
                color: #2271b1;
                border-bottom: 1px solid #fff;
                margin-bottom: -1px;
            }
            .easybde-tab-content {
                display: none;
                padding: 20px 0;
            }
            .easybde-tab-content.active {
                display: block;
            }
            .easybde-plugins-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                gap: 20px;
                margin: 20px 0;
            }
            .easybde-plugin-card {
                background: #fff;
                border: 1px solid #ccd0d4;
                border-radius: 4px;
                padding: 20px;
                transition: box-shadow 0.2s;
            }
            .easybde-plugin-card:hover {
                box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            }
            .easybde-plugin-card h3 {
                margin: 0 0 10px 0;
                font-size: 18px;
                color: #1d2327;
            }
            .easybde-plugin-card p {
                margin: 0 0 15px 0;
                color: #50575e;
                line-height: 1.6;
            }
            .easybde-plugin-card a.button {
                text-decoration: none;
            }
            .easybde-kofi-section {
                background: #fff;
                border: 1px solid #ccd0d4;
                border-radius: 4px;
                padding: 30px;
                text-align: center;
                margin: 30px 0;
            }
            .easybde-kofi-section h3 {
                margin: 0 0 10px 0;
                font-size: 20px;
            }
            .easybde-kofi-section p {
                margin: 0 0 20px 0;
                color: #50575e;
            }
            .easybde-kofi-btn {
                display: inline-block;
                background: #29abe0;
                color: #fff !important;
                padding: 12px 30px;
                border-radius: 4px;
                text-decoration: none;
                font-weight: 600;
                transition: background 0.2s;
            }
            .easybde-kofi-btn:hover {
                background: #1e8bb8;
                color: #fff !important;
            }
        ' );
        
        // Inline script for tab switching
        wp_add_inline_script( 'easybde-admin', '
            jQuery(document).ready(function($){
                $(".easybde-tab-btn").on("click", function(e){
                    e.preventDefault();
                    var target = $(this).data("tab");
                    $(".easybde-tab-btn").removeClass("active");
                    $(this).addClass("active");
                    $(".easybde-tab-content").removeClass("active");
                    $("#" + target).addClass("active");
                });
            });
        ' );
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
                <ul class="easybde-tabs-nav">
                    <li>
                        <button class="easybde-tab-btn active" data-tab="easybde-tab-browser">
                            <?php esc_html_e( 'Browser', 'easy-bulk-date-editor' ); ?>
                        </button>
                    </li>
                    <li>
                        <button class="easybde-tab-btn" data-tab="easybde-tab-plugins">
                            <?php esc_html_e( 'More Plugins', 'easy-bulk-date-editor' ); ?>
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Browser Tab -->
            <div id="easybde-tab-browser" class="easybde-tab-content active">
                <p><?php esc_html_e( 'Filter posts and edit their publish dates in bulk. Remember to back up your database before performing bulk changes.', 'easy-bulk-date-editor' ); ?></p>

                <div id="easybde_filter">
                    <label for="easybde_filter_by">
                        <?php esc_html_e( 'Filter by:', 'easy-bulk-date-editor' ); ?>
                    </label>
                    <select id="easybde_filter_by" name="easybde_filter_by" style="min-width:160px;">
                        <option value="category"><?php esc_html_e( 'Category', 'easy-bulk-date-editor' ); ?></option>
                        <option value="author"><?php esc_html_e( 'Author', 'easy-bulk-date-editor' ); ?></option>
                    </select>

                    <span id="easybde_filter_category_wrap" style="margin-left:10px;">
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

                    <span id="easybde_filter_author_wrap" style="margin-left:10px; display:none;">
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

                    <button class="button button-secondary" id="easybde_load" style="margin-left:10px;">
                        <?php esc_html_e( 'Load posts', 'easy-bulk-date-editor' ); ?>
                    </button>
                    <span id="easybde_status" style="margin-left:10px;"></span>
                </div>

                <div id="easybde_controls" style="margin-top:15px; display:none;">
                    <strong><?php esc_html_e( 'Shift selected by:', 'easy-bulk-date-editor' ); ?></strong>
                    <input type="number" id="easybde_shift_days" value="0" step="1" style="width:70px;" />
                    <label for="easybde_shift_days"><?php esc_html_e( 'days', 'easy-bulk-date-editor' ); ?></label>
                    <input type="number" id="easybde_shift_hours" value="0" step="1" style="width:70px; margin-left:10px;" />
                    <label for="easybde_shift_hours"><?php esc_html_e( 'hours', 'easy-bulk-date-editor' ); ?></label>

                    <button class="button" id="easybde_shift" style="margin-left:10px;">
                        <?php esc_html_e( 'Apply shift', 'easy-bulk-date-editor' ); ?>
                    </button>

                    <button class="button" id="easybde_select_invert" style="margin-left:10px;">
                        <?php esc_html_e( 'Invert selection', 'easy-bulk-date-editor' ); ?>
                    </button>

                    <button class="button" id="easybde_select_none" style="margin-left:5px;">
                        <?php esc_html_e( 'Select none', 'easy-bulk-date-editor' ); ?>
                    </button>
                </div>

                <div id="easybde_table_wrap" style="margin-top:15px;"></div>
            </div>

            <!-- More Plugins Tab -->
            <div id="easybde-tab-plugins" class="easybde-tab-content">
                <h2><?php esc_html_e( 'Check Out My Other Plugins', 'easy-bulk-date-editor' ); ?></h2>
                <p><?php esc_html_e( 'Discover more tools to enhance your WordPress experience:', 'easy-bulk-date-editor' ); ?></p>

                <div class="easybde-plugins-grid">
                    <div class="easybde-plugin-card">
                        <h3><?php esc_html_e( 'Easy Bulk Date Editor', 'easy-bulk-date-editor' ); ?></h3>
                        <p><?php esc_html_e( 'Easy Bulk Date Editor is a lightweight WordPress admin plugin that allows editors and administrators to bulk edit post publication dates with precision and control.', 'easy-bulk-date-editor' ); ?></p>
                        <a href="https://wordpress.org/plugins/easy-bulk-date-editor/" class="button button-primary" target="_blank">
                            <?php esc_html_e( 'Learn More', 'easy-bulk-date-editor' ); ?>
                        </a>
                    </div>

                    <div class="easybde-plugin-card">
                        <h3><?php esc_html_e( 'Easy XML Sitemap', 'easy-xml-sitemap' ); ?></h3>
                        <p><?php esc_html_e( 'Easy XML Sitemap is a lightweight and extensible XML sitemap plugin for WordPress.', 'easy-xml-sitemap' ); ?></p>
                        <a href="https://wordpress.org/plugins/easy-xml-sitemap/" class="button button-primary" target="_blank">
                            <?php esc_html_e( 'Learn More', 'easy-xml-sitemap' ); ?>
                        </a>
                    </div>

                    <div class="easybde-plugin-card">
                        <h3><?php esc_html_e( 'List Post Tags Shortcode', 'list-post-tags-shortcode' ); ?></h3>
                        <p><?php esc_html_e( 'Display all post tags on your site using a simple shortcode with customizable format, sorting, and caching options.', 'list-post-tags-shortcode' ); ?></p>
                        <a href="https://wordpress.org/plugins/list-post-tags-shortcode/" class="button button-primary" target="_blank">
                            <?php esc_html_e( 'Learn More', 'list-post-tags-shortcode' ); ?>
                        </a>
                    </div>
                </div>

                <div class="easybde-kofi-section">
                    <h3><?php esc_html_e( 'Support My Work', 'easy-bulk-date-editor' ); ?></h3>
                    <p><?php esc_html_e( 'If you find my plugins helpful, consider buying me a coffee! Your support helps me continue developing free WordPress tools for the community.', 'easy-bulk-date-editor' ); ?></p>
                    <a href="https://ko-fi.com/andremouradev" class="easybde-kofi-btn" target="_blank">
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
        check_ajax_referer( 'easybde_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error(
                array(
                    'message' => __( 'You do not have permission to edit posts.', 'easy-bulk-date-editor' ),
                )
            );
        }

        $filter_by = filter_input( INPUT_POST, 'filter_by', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
        $filter_by = is_string( $filter_by ) ? sanitize_key( $filter_by ) : 'category';
        if ( ! in_array( $filter_by, array( 'category', 'author' ), true ) ) {
            $filter_by = 'category';
        }

        $filter_val = filter_input( INPUT_POST, 'filter_val', FILTER_SANITIZE_NUMBER_INT );
        $filter_val = ( null === $filter_val ) ? 0 : (int) $filter_val;

        $paged = filter_input( INPUT_POST, 'paged', FILTER_SANITIZE_NUMBER_INT );
        $paged = ( null === $paged || (int) $paged <= 0 ) ? 1 : (int) $paged;

        $args = array(
            'post_type'      => 'post',
            'posts_per_page' => $this->per_page,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'paged'          => $paged,
        );

        if ( 'category' === $filter_by && $filter_val > 0 ) {
            $args['cat'] = $filter_val;
        }

        if ( 'author' === $filter_by && $filter_val > 0 ) {
            $args['author'] = $filter_val;
        }

        $query = new WP_Query( $args );
        $rows  = array();

        if ( $query->have_posts() ) {
            foreach ( $query->posts as $post ) {
                $post_id = (int) $post->ID;

                // Datetime-local expects "YYYY-MM-DDTHH:MM".
                $dt = get_post_datetime( $post );
                if ( $dt instanceof DateTimeInterface ) {
                    $value = $dt->format( 'Y-m-d\TH:i' );
                } else {
                    $value = '';
                }

                $rows[] = array(
                    'ID'                => $post_id,
                    'title'             => get_the_title( $post_id ),
                    'permalink'         => get_edit_post_link( $post_id, '' ),
                    'post_date_display' => get_the_time( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post_id ),
                    'post_date'         => $value,
                );
            }
        }

        wp_send_json_success(
            array(
                'count' => count( $rows ),
                'rows'  => $rows,
                'meta'  => array(
                    'paged'         => (int) $paged,
                    'per_page'      => (int) $this->per_page,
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
        check_ajax_referer( 'easybde_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error(
                array(
                    'message' => __( 'You do not have permission to edit posts.', 'easy-bulk-date-editor' ),
                )
            );
        }

        // Get changes from POST as an array, without directly touching $_POST.
        $raw_changes = filter_input(
            INPUT_POST,
            'changes',
            FILTER_DEFAULT,
            array(
                'flags' => FILTER_REQUIRE_ARRAY,
            )
        );

        if ( ! is_array( $raw_changes ) ) {
            $raw_changes = array();
        }

        $updated = 0;
        $failed  = array();

        foreach ( $raw_changes as $post_id_raw => $new_value_raw ) {
            $post_id = (int) $post_id_raw;

            if ( $post_id <= 0 ) {
                continue;
            }

            if ( ! current_user_can( 'edit_post', $post_id ) ) {
                $failed[ $post_id ] = 'no_edit_cap';
                continue;
            }

            $new_value_raw = (string) $new_value_raw;
            $new_value     = sanitize_text_field( $new_value_raw );

            // Empty value: skip without changing date.
            if ( '' === $new_value ) {
                continue;
            }

            try {
                $dt = new DateTime( $new_value, wp_timezone() );
            } catch ( Exception $e ) {
                $failed[ $post_id ] = 'bad_date';
                continue;
            }

            $post_date     = $dt->format( 'Y-m-d H:i:s' );
            $post_date_gmt = get_gmt_from_date( $post_date );

            $postarr = array(
                'ID'            => $post_id,
                'post_date'     => $post_date,
                'post_date_gmt' => $post_date_gmt,
            );

            $result = wp_update_post( $postarr, true );

            if ( is_wp_error( $result ) ) {
                $failed[ $post_id ] = $result->get_error_code();
            } else {
                $updated++;
            }
        }

        wp_send_json_success(
            array(
                'updated' => $updated,
                'failed'  => $failed,
            )
        );
    }
}

new Easy_Bulk_Date_Editor();
