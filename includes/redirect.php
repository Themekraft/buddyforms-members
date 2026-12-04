<?php
/**
 * @package        WordPress
 * @subpackage    BuddyPress, BuddyForms
 * @author        Sven Lehnert
 * @copyright    2013, Sven Lehnert
 * @license        http://www.opensource.org/licenses/gpl-2.0.php GPL License
 */

// No direct access is allowed
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the redirect link
 *
 * @package BuddyForms
 * @since 0.3 beta
 */
function buddyforms_members_get_redirect_link( $id = false ) {
	global $bp, $buddyforms;

	if ( ! $id ) {
		return false;
	}

	if ( ! isset( $bp->unfiltered_uri[2] ) ) {
		return false;
	}

	$form_slug = $bp->unfiltered_uri[2];

	if ( ! isset( $buddyforms[ $form_slug ] ) ) {
		return false;
	}

	$parent_tab = buddyforms_members_parent_tab( $buddyforms[ $form_slug ] );

	$link = '';
	if ( isset( $buddyforms ) && is_array( $buddyforms ) && isset( $bp->unfiltered_uri[2] ) ) {

		if ( isset( $buddyforms[ $form_slug ]['attached_page'] ) ) {
			$attached_page_id = $buddyforms[ $form_slug ]['attached_page'];
		}

		if ( isset( $buddyforms[ $form_slug ]['profiles_integration'] ) && isset( $attached_page_id ) && $attached_page_id == $id ) {

			$domain = is_user_logged_in() ? bp_loggedin_user_domain() : bp_displayed_user_domain();

			$link = $domain . $buddyforms[ $form_slug ]['slug'] . '/';

			if ( isset( $bp->unfiltered_uri[1] ) ) {
				if ( $bp->unfiltered_uri[1] == 'create' ) {
					if ( current_user_can( 'buddyforms_' . $form_slug . '_create' ) ) {
						$link = $domain . $parent_tab . '/' . $form_slug . '-create/';
					} else {
						$link = '';
					}
				}
				if ( $bp->unfiltered_uri[1] == 'edit' ) {
					if ( current_user_can( 'buddyforms_' . $form_slug . '_edit' ) ) {
						$link = $domain . $parent_tab . '/' . $form_slug . '-edit/' . $bp->unfiltered_uri[3];
					} else {
						$link = '';
					}
				}
				if ( $bp->unfiltered_uri[1] == 'revision' ) {
					if ( current_user_can( 'buddyforms_' . $form_slug . '_edit' ) ) {
						$link = $domain . $parent_tab . '/' . $form_slug . '-revision/' . $bp->unfiltered_uri[3] . '/' . $bp->unfiltered_uri[4];
					} else {
						$link = '';
					}
				}
				if ( $bp->unfiltered_uri[1] == 'view' ) {
					$link = $domain . '/' . $parent_tab . '/' . $form_slug . '-posts';
				}
				if ( $bp->unfiltered_uri[1] == 'page' ) {
					$link = $domain . '/' . $parent_tab . '/' . $form_slug . '-posts/' . $bp->unfiltered_uri[2] . '/' . $bp->unfiltered_uri[3];
				}
			}
		}
	}

	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- deprecated hook name, kept permanently: BP WC Vendors (Legacy, never updated) hooks it, so never remove this alias.
	$link = apply_filters_deprecated( 'bf_members_get_redirect_link', array( $link ), '1.5.13', 'buddyforms_members_get_redirect_link' );

	return apply_filters( 'buddyforms_members_get_redirect_link', $link );
}

/**
 * Get the redirect link.
 *
 * @deprecated 1.5.13 Use buddyforms_members_get_redirect_link() instead.
 *
 * @param int|false $id Page ID.
 * @return string|false
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- deprecated alias of the prefixed function, kept for backward compatibility until a future major release.
function bf_members_get_redirect_link( $id = false ) {
	_deprecated_function( __FUNCTION__, '1.5.13', 'buddyforms_members_get_redirect_link()' );

	return buddyforms_members_get_redirect_link( $id );
}

/**
 * Redirect the user to their respective profile page
 *
 * @package BuddyForms
 * @since 0.3 beta
 */
function buddyforms_members_redirect_to_profile() {
	global $post;

	if ( ! isset( $post->ID ) || ! is_user_logged_in() ) {
		return false;
	}

	$link = buddyforms_members_get_redirect_link( $post->ID );

	if ( ! empty( $link ) ) :
		wp_safe_redirect( $link );
		exit;
	endif;
}

add_action( 'template_redirect', 'buddyforms_members_redirect_to_profile' );

/**
 * Link router function
 *
 * @package BuddyForms
 * @since 0.3 beta
 * @uses    bp_get_option()
 * @uses    is_page()
 * @uses    bp_loggedin_user_domain()
 */
function buddyforms_members_page_link_router( $link, $id ) {
	if ( ! is_user_logged_in() || is_admin() ) {
		return $link;
	}

	global $buddyforms;

	$form_slug = get_post_meta( $id, '_bf_form_slug', true );

	if ( isset( $buddyforms[ $form_slug ]['profiles_integration'] ) ) {
		$new_link = buddyforms_members_get_redirect_link( $id );
	}

	if ( ! empty( $new_link ) ) {
		$link = $new_link;
	}

	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- deprecated hook name, kept for backward compatibility until a future major release.
	$link = apply_filters_deprecated( 'bf_members_router_link', array( $link ), '1.5.13', 'buddyforms_members_router_link' );

	return apply_filters( 'buddyforms_members_router_link', $link );
}

add_filter( 'page_link', 'buddyforms_members_page_link_router', 10, 2 );

function buddyforms_members_page_link_router_edit( $link, $id ) {
	global $buddyforms;

	$form_slug = get_post_meta( $id, '_bf_form_slug', true );

	$buddyforms_posttypes_default = get_option( 'buddyforms_posttypes_default' );
	$post_type                    = get_post_type( $id );

	if ( isset( $buddyforms_posttypes_default[ $post_type ] ) && $buddyforms_posttypes_default[ $post_type ] != 'none' ) {
		$form_slug = $buddyforms_posttypes_default[ $post_type ];
	}

	if ( ! $form_slug ) {
		return $link;
	}

	if ( ! isset( $buddyforms[ $form_slug ]['profiles_integration'] ) ) {
		return $link;
	}

	$parent_tab = buddyforms_members_parent_tab( $buddyforms[ $form_slug ] );

	$domain = is_user_logged_in() ? bp_loggedin_user_domain() : bp_displayed_user_domain();

	return '<a title="' . __( 'Edit', 'buddyforms-members' ) . '" id="' . $id . '" class="bf_edit_post" href="' . $domain . $parent_tab . '/' . $form_slug . '-edit/' . $id . '"><span aria-label="' . __( 'Edit', 'buddyforms-members' ) . '" class="dashicons dashicons-edit"></span></a>';
}

add_filter( 'buddyforms_loop_edit_post_link', 'buddyforms_members_page_link_router_edit', 30, 2 );

function buddyforms_members_page_link_router_pagination( $result ) {
	global $bp, $buddyforms_member_tabs;

	if ( is_admin() ) {
		return $result;
	}

	if ( isset( $bp->current_component ) && isset( $buddyforms_member_tabs[ $bp->current_component ] ) ) {

		$result       = rtrim( $result, '/' );
		$result_array = explode( '/', $result );
		$this_page    = end( $result_array );

		$domain = is_user_logged_in() ? bp_loggedin_user_domain() : bp_displayed_user_domain();

		$result = $domain . $bp->current_component . '/' . $bp->current_action . '/page/' . $this_page;
	}

	return $result;

}

add_filter( 'get_pagenum_link', 'buddyforms_members_page_link_router_pagination', 10, 2 );


add_filter( 'buddyforms_after_save_post_redirect', 'buddyforms_members_after_save_post_redirect', 10, 1 );
function buddyforms_members_after_save_post_redirect( $post_list_link ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- read-only: only picks the redirect URL after buddyforms_process_submission() handled the nonce-checked submission.
	global $buddyforms, $bp;

	if ( ! isset( $_POST['form_slug'] ) ) {
		return $post_list_link;
	}

	$form_slug = sanitize_text_field( wp_unslash( $_POST['form_slug'] ) );

	if ( ! isset( $buddyforms[ $form_slug ] ) ) {
		return $post_list_link;
	}
	if ( ! isset( $buddyforms[ $form_slug ]['profiles_integration'] ) ) {
		return $post_list_link;
	}

	$parent_tab = buddyforms_members_parent_tab( $buddyforms[ $form_slug ] );

	$link_array = wp_parse_url( $post_list_link );
	$path       = trim( $link_array['path'], '/' );
	$action     = explode( '/', $path );

	$domain = is_user_logged_in() ? bp_loggedin_user_domain() : bp_displayed_user_domain();

	if ( in_array( 'create', $action ) ) {
		return $domain . $parent_tab . '/' . $form_slug . '-create/';
	}
	if ( in_array( 'edit', $action ) ) {
		return $domain . $parent_tab . '/' . $form_slug . '-edit/' . $bp->unfiltered_uri[3];
	}
	if ( in_array( 'revision', $action ) ) {
		return $domain . $parent_tab . '/' . $form_slug . '-revision/' . $bp->unfiltered_uri[3] . '/' . $bp->unfiltered_uri[4];
	}
	if ( in_array( 'view', $action ) ) {
		return $domain . '/' . $parent_tab . '/' . $form_slug . '-posts';
	}
	if ( in_array( 'page', $action ) ) {
		return $domain . '/' . $parent_tab . '/' . $form_slug . '-posts/' . $bp->unfiltered_uri[2] . '/' . $bp->unfiltered_uri[3];
	}
	if ( in_array( $form_slug, $action ) ) {
		return $domain . $parent_tab . '/' . $form_slug . '-posts';
	}

	return $post_list_link;
	// phpcs:enable WordPress.Security.NonceVerification.Missing
}

add_filter( 'buddyforms_login_form_redirect_url', 'buddyforms_members_login_form_redirect_url', 10, 1 );
function buddyforms_members_login_form_redirect_url( $redirect_url ) {
	$redirect = explode( '//', $redirect_url );

	if ( isset( $redirect[1] ) && $redirect[1] == 'profile' ) {

		global $user;
		$redirect_url = buddyforms_members_get_user_url( $user->ID );
	}
	return $redirect_url;
}

add_filter( 'buddyforms_reset_password_redirect', 'buddyforms_members_reset_password_redirect' );

function buddyforms_members_reset_password_redirect( $redirect_url ) {

	if ( is_user_logged_in() && $redirect_url == 'profile' ) {
		$redirect_url = $redirect_url = buddyforms_members_get_user_url( get_current_user_id() );
	}
	if ( is_user_logged_in() && $redirect_url == 'profile_edit' ) {
		$redirect_url = $redirect_url = buddyforms_members_get_user_url( get_current_user_id() ) . 'profile/edit/';
	}
	return $redirect_url;
}

/**
 * Get a member's profile URL.
 *
 * Uses bp_members_get_user_url() on BuddyPress 12+, where bp_core_get_user_domain() is deprecated,
 * and falls back to bp_core_get_user_domain() on older BuddyPress versions and BuddyBoss.
 *
 * @param int $user_id User ID.
 *
 * @return string The profile URL, with a trailing slash.
 */
function buddyforms_members_get_user_url( $user_id ) {
	if ( function_exists( 'bp_members_get_user_url' ) ) {
		return bp_members_get_user_url( $user_id );
	}

	return bp_core_get_user_domain( $user_id );
}
