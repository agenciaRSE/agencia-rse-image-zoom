<?php
/**
 * Groups the settings screens of every OpenVault plugin under one "OpenVault" menu.
 *
 * Each plugin still registers its screen in Settings or Tools. Only the menu LINK is
 * moved, on admin_head: after WordPress has checked access to the page and before the
 * menu is printed. URLs, page hooks (settings_page_...) and capabilities do not change.
 *
 * Every OpenVault plugin ships this same file and the first one loaded does the work
 * for all of them. With OpenVault Connector active, its existing menu is used.
 *
 * Source: shared/openvault-menu.php (copied by tools/sync_menu.py). Do not edit copies.
 *
 * @package OpenVault
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'openvault_group_menu' ) ) {

	/**
	 * Is this Settings or Tools page slug one of ours?
	 *
	 * @param string $page Page slug.
	 * @return bool
	 */
	function openvault_group_menu_is_own( $page ) {
		return 0 === strpos( $page, 'openvault-' )
			|| in_array( $page, array( 'ov-recaptcha-e4', 'ov-turnstile-e4', 'ovat-settings', 'ovat-bulk', 'agencia-rse-image-zoom' ), true );
	}

	/** Moves the links. Runs on admin_head. */
	function openvault_group_menu() {
		global $menu, $submenu, $pagenow;

		$moved = array();
		foreach ( array( 'options-general.php', 'tools.php' ) as $file ) {
			foreach ( isset( $submenu[ $file ] ) ? $submenu[ $file ] : array() as $i => $item ) {
				if ( ! openvault_group_menu_is_own( $item[2] ) ) {
					continue;
				}
				unset( $submenu[ $file ][ $i ] );
				// The brand is already the name of the menu.
				$item[0] = preg_replace( '/^OpenVault\s+/', '', $item[0] );
				$item[2] = $file . '?page=' . $item[2];
				$moved[] = $item;
			}
		}
		if ( ! $moved ) {
			return;
		}

		usort(
			$moved,
			static function ( $a, $b ) {
				return strcasecmp( $a[0], $b[0] );
			}
		);

		// The menu of OpenVault Connector, or our own one right after Plugins.
		$slugs  = array_column( (array) $menu, 2 );
		$parent = current( array_intersect( array( 'openvault-install', 'openvault-connector' ), $slugs ) );
		if ( ! $parent ) {
			$parent = 'openvault';
			$icon   = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjYTdhYWFkIiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lam9pbj0icm91bmQiPjxwYXRoIGQ9Ik0xMiAyIDIgN2wxMCA1IDEwLTUtMTAtNVpNMiAxN2wxMCA1IDEwLTVNMiAxMmwxMCA1IDEwLTUiLz48L3N2Zz4=';
			$after  = array_search( 'plugins.php', $slugs, true );
			array_splice(
				$menu,
				false === $after ? count( $menu ) : $after + 1,
				0,
				array( array( 'OpenVault', $moved[0][1], $parent, 'OpenVault', 'menu-top toplevel_page_openvault', 'toplevel_page_openvault', $icon ) )
			);
		} elseif ( empty( $submenu[ $parent ] ) ) {
			// A menu without submenu would lose its own screen: keep it as the first item.
			$own                = $menu[ array_keys( $menu )[ array_search( $parent, $slugs, true ) ] ];
			$submenu[ $parent ] = array( array( $own[3], $own[1], $parent, $own[3] ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
		$submenu[ $parent ] = array_merge( isset( $submenu[ $parent ] ) ? $submenu[ $parent ] : array(), $moved ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		// On one of the moved screens, highlight OpenVault instead of Settings or Tools.
		$page    = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = $pagenow . '?page=' . $page;
		if ( ! in_array( $current, array_column( $moved, 2 ), true ) ) {
			return;
		}

		// With the real file, WordPress would highlight Settings too ($self) and
		// get_admin_page_parent(), which runs after this filter, would restore it ($pagenow).
		$swap = array(
			'parent_file' => $parent,
			'self'        => 'admin.php',
			'pagenow'     => 'admin.php',
		);
		add_filter(
			'submenu_file',
			static function () use ( $current, &$swap ) {
				foreach ( $swap as $name => $value ) {
					$swap[ $name ]    = $GLOBALS[ $name ];
					$GLOBALS[ $name ] = $value;
				}
				return $current;
			},
			PHP_INT_MAX
		);

		// Put everything back once the menu is printed: admin-header.php reads
		// $parent_file to show the "Settings saved" notice.
		add_action(
			'adminmenu',
			static function () use ( &$swap ) {
				foreach ( $swap as $name => $value ) {
					$GLOBALS[ $name ] = $value;
				}
			},
			PHP_INT_MAX
		);
	}

	add_action( 'admin_head', 'openvault_group_menu', PHP_INT_MAX );
}
