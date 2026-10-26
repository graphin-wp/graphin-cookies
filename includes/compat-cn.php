<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Remplacements des fonctions de Cookie Compliance, pour ne rien casser dans les thèmes.

if ( ! function_exists( 'cn_cookies_accepted' ) ) {
	function cn_cookies_accepted() {
		$s = GCook_Migration::server_state();
		return (bool) ( $s && ! empty( $s['c']['marketing'] ) );
	}
}

if ( ! function_exists( 'cn_cookies_refused' ) ) {
	function cn_cookies_refused() {
		$s = GCook_Migration::server_state();
		return (bool) ( $s && empty( $s['c']['marketing'] ) );
	}
}

if ( ! function_exists( 'cn_cookies_set' ) ) {
	function cn_cookies_set() {
		return null !== GCook_Migration::server_state();
	}
}
