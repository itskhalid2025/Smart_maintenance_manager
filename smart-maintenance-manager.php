<?php
/**
 * Plugin Name: Smart Maintenance Manager
 * Description: Lightweight one-file maintenance mode plugin with admin-bar toggle and 503 status.
 * Version:     1.0
 * Author:      Mohammed Khalid
 * License:     GPL2
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class Smart_Maintenance_Manager {

    const OPTION_KEY = 'smm_enabled';

    public function __construct() {
        // Add admin-bar toggle
        add_action( 'admin_bar_menu', [ $this, 'add_admin_bar_item' ], 100 );
        add_action( 'admin_post_smm_toggle', [ $this, 'toggle_mode' ] );

        // Show maintenance screen to visitors
        add_action( 'template_redirect', [ $this, 'maybe_show_screen' ] );

        // Enqueue default styles
        add_action( 'wp_head', [ $this, 'inline_styles' ] );
    }

    /** Add toggle link in admin bar */
    public function add_admin_bar_item( $wp_admin_bar ) {
        if ( ! current_user_can( 'manage_options' ) ) return;

        $enabled = get_option( self::OPTION_KEY, false );
        $label   = $enabled ? 'Disable Maintenance' : 'Enable Maintenance';

        $url = wp_nonce_url(
            admin_url( 'admin-post.php?action=smm_toggle' ),
            'smm_toggle'
        );

        $wp_admin_bar->add_node( [
            'id'    => 'smm-toggle',
            'title' => '🔧 ' . esc_html( $label ),
            'href'  => $url
        ] );
    }

    /** Handle toggle click */
    public function toggle_mode() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        check_admin_referer( 'smm_toggle' );

        $enabled = get_option( self::OPTION_KEY, false );
        update_option( self::OPTION_KEY, ! $enabled );

        wp_safe_redirect( wp_get_referer() );
        exit;
    }

    /** Show maintenance page to visitors if enabled */
    public function maybe_show_screen() {
        if ( ! get_option( self::OPTION_KEY, false ) ) return;
        if ( current_user_can( 'manage_options' ) || is_user_logged_in() ) return;

        status_header( 503 );
        nocache_headers();

        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Site Under Maintenance</title>';
        echo '<meta name="robots" content="noindex"></head><body class="smm-body">';
        echo '<div class="smm-wrapper">';
        echo '<h1>🚧 We&rsquo;re doing some work!</h1>';
        echo '<p>Please check back in a little while.</p>';
        echo '</div></body></html>';
        exit;
    }

    /** Simple inline CSS so it looks nice without extra files */
    public function inline_styles() {
        if ( ! get_option( self::OPTION_KEY, false ) ) return;
        if ( current_user_can( 'manage_options' ) ) return;
        ?>
        <style>
        :root { --smm-bg:#f4f4f4; --smm-color:#333; }
        .smm-body { margin:0; display:flex; height:100vh; background:var(--smm-bg);
            color:var(--smm-color); justify-content:center; align-items:center;
            font-family:sans-serif; }
        .smm-wrapper { text-align:center; max-width:500px; }
        .smm-wrapper h1 { font-size:2rem; margin-bottom:1rem; }
        </style>
        <?php
    }
}

new Smart_Maintenance_Manager();