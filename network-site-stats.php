<?php
/**
 * Plugin Name: Network Site Stats
 * Description: Adds a Network Admin dashboard page that shows post, storage, and recent activity statistics for every site in a WordPress multisite network.
 * Version: 1.0.0
 * Author: Pham Dinh Luan
 * License: GPL-2.0-or-later
 * Text Domain: network-site-stats
 * Network: true
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Network_Site_Stats_Plugin {
	const MENU_SLUG = 'network-site-stats';
	const TEXT_DOMAIN = 'network-site-stats';

	public static function init() {
		add_action( 'network_admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'maybe_render_notice' ) );
	}

	public static function register_menu() {
		add_menu_page(
			__( 'Network Site Stats', self::TEXT_DOMAIN ),
			__( 'Site Stats', self::TEXT_DOMAIN ),
			'manage_network',
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-chart-bar',
			30
		);
	}

	public static function enqueue_assets( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, self::MENU_SLUG ) ) {
			return;
		}

		wp_enqueue_style(
			'network-site-stats-admin',
			plugin_dir_url( __FILE__ ) . 'assets/admin.css',
			array(),
			'1.0.0'
		);
	}

	public static function maybe_render_notice() {
		if ( is_network_admin() || ! current_user_can( 'manage_network' ) ) {
			return;
		}

		if ( is_multisite() ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'Network Site Stats only works in a WordPress Multisite network.', self::TEXT_DOMAIN )
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_network' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', self::TEXT_DOMAIN ) );
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Network Site Stats', self::TEXT_DOMAIN ) . '</h1>';
		echo '<p>' . esc_html__( 'Quickly review activity across every site in the multisite network, including the main site.', self::TEXT_DOMAIN ) . '</p>';

		if ( ! is_multisite() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Multisite is not active yet. Enable the network first, then network-activate this plugin to view site statistics.', self::TEXT_DOMAIN ) . '</p></div>';
			echo '</div>';
			return;
		}

		$data = self::get_network_data();

		self::render_summary_cards( $data['summary'] );
		self::render_table( $data['sites'] );

		echo '</div>';
	}

	private static function render_summary_cards( $summary ) {
		$cards = array(
			array(
				'label' => __( 'Total Sites', self::TEXT_DOMAIN ),
				'value' => number_format_i18n( $summary['site_count'] ),
			),
			array(
				'label' => __( 'Published Posts', self::TEXT_DOMAIN ),
				'value' => number_format_i18n( $summary['post_count'] ),
			),
			array(
				'label' => __( 'Storage Used', self::TEXT_DOMAIN ),
				'value' => self::format_storage( $summary['storage_mb'] ),
			),
			array(
				'label' => __( 'Latest Network Activity', self::TEXT_DOMAIN ),
				'value' => $summary['latest_post_label'],
			),
		);

		echo '<div class="nss-summary-grid">';

		foreach ( $cards as $card ) {
			echo '<div class="nss-summary-card">';
			echo '<span class="nss-summary-label">' . esc_html( $card['label'] ) . '</span>';
			echo '<strong class="nss-summary-value">' . esc_html( $card['value'] ) . '</strong>';
			echo '</div>';
		}

		echo '</div>';
	}

	private static function render_table( $sites ) {
		echo '<table class="wp-list-table widefat fixed striped table-view-list nss-table">';
		echo '<thead><tr>';
		echo '<th scope="col">' . esc_html__( 'Site ID', self::TEXT_DOMAIN ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Site Name', self::TEXT_DOMAIN ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'URL', self::TEXT_DOMAIN ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Post Count', self::TEXT_DOMAIN ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Storage Used', self::TEXT_DOMAIN ) . '</th>';
		echo '<th scope="col">' . esc_html__( 'Latest Post', self::TEXT_DOMAIN ) . '</th>';
		echo '</tr></thead>';
		echo '<tbody>';

		if ( empty( $sites ) ) {
			echo '<tr><td colspan="6">' . esc_html__( 'No sites were found in this network.', self::TEXT_DOMAIN ) . '</td></tr>';
		}

		foreach ( $sites as $site ) {
			echo '<tr>';
			echo '<td>' . esc_html( $site['id'] ) . '</td>';
			echo '<td><strong>' . esc_html( $site['name'] ) . '</strong></td>';
			echo '<td><a href="' . esc_url( $site['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $site['url'] ) . '</a></td>';
			echo '<td>' . esc_html( number_format_i18n( $site['post_count'] ) ) . '</td>';
			echo '<td>' . esc_html( $site['storage_used'] ) . '</td>';
			echo '<td>' . esc_html( $site['latest_post'] ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody>';
		echo '</table>';
	}

	private static function get_network_data() {
		$sites = get_sites(
			array(
				'number'  => 0,
				'orderby' => 'id',
				'order'   => 'ASC',
			)
		);

		$rows = array();

		$summary = array(
			'site_count'        => 0,
			'post_count'        => 0,
			'storage_mb'        => 0.0,
			'latest_post_stamp' => 0,
			'latest_post_label' => __( 'No published posts', self::TEXT_DOMAIN ),
		);

		foreach ( $sites as $site ) {
			switch_to_blog( (int) $site->blog_id );

			$post_counts = wp_count_posts( 'post' );
			$post_count  = isset( $post_counts->publish ) ? (int) $post_counts->publish : 0;
			$space_used  = function_exists( 'get_space_used' ) ? (float) get_space_used() : 0.0;
			$latest_post = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'orderby'        => 'date',
					'order'          => 'DESC',
				)
			);

			$latest_post_label = __( 'No published posts', self::TEXT_DOMAIN );
			$latest_post_stamp = 0;

			if ( ! empty( $latest_post ) ) {
				$latest_post_label = mysql2date(
					get_option( 'date_format' ) . ' ' . get_option( 'time_format' ),
					$latest_post[0]->post_date
				);
				$latest_post_stamp = strtotime(
					( ! empty( $latest_post[0]->post_date_gmt ) && '0000-00-00 00:00:00' !== $latest_post[0]->post_date_gmt )
						? $latest_post[0]->post_date_gmt . ' GMT'
						: $latest_post[0]->post_date
				);
			}

			$rows[] = array(
				'id'           => (int) $site->blog_id,
				'name'         => (string) get_option( 'blogname', __( 'Untitled Site', self::TEXT_DOMAIN ) ),
				'url'          => home_url( '/' ),
				'post_count'   => $post_count,
				'storage_used' => self::format_storage( $space_used ),
				'latest_post'  => $latest_post_label,
			);

			$summary['site_count'] += 1;
			$summary['post_count'] += $post_count;
			$summary['storage_mb'] += $space_used;

			if ( $latest_post_stamp > $summary['latest_post_stamp'] ) {
				$summary['latest_post_stamp'] = $latest_post_stamp;
				$summary['latest_post_label'] = $latest_post_label;
			}

			restore_current_blog();
		}

		return array(
			'sites'   => $rows,
			'summary' => $summary,
		);
	}

	private static function format_storage( $space_used_mb ) {
		if ( $space_used_mb <= 0 ) {
			return __( '0 bytes', self::TEXT_DOMAIN );
		}

		return size_format( $space_used_mb * MB_IN_BYTES, 2 );
	}
}

Network_Site_Stats_Plugin::init();
