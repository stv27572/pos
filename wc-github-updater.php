<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WC_POS_UPDATE_JSON_URL', 'https://raw.githubusercontent.com/stv27572/pos/main/update.json' );
define( 'WC_POS_PLUGIN_SLUG', 'wc-custom-pos' );
define( 'WC_POS_PLUGIN_BASENAME', 'wc-custom-pos/wc-custom-pos.php' ); // Apni mukhya PHP file ka naam zaroor jaanch lein

add_filter( 'pre_set_site_transient_update_plugins', 'wc_pos_check_github_update' );
function wc_pos_check_github_update( $transient ) {
    if ( empty( $transient->checked ) ) {
        return $transient;
    }

    $current_version = isset( $transient->checked[ WC_POS_PLUGIN_BASENAME ] )
        ? $transient->checked[ WC_POS_PLUGIN_BASENAME ]
        : '0.0.0';

    $response = wp_remote_get( WC_POS_UPDATE_JSON_URL, array(
        'timeout' => 15,
        'headers' => array(
            'Accept' => 'application/json',
        ),
    ) );

    if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
        return $transient;
    }

    $data = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( empty( $data ) || empty( $data['version'] ) || empty( $data['download_url'] ) ) {
        return $transient;
    }

    if ( version_compare( $current_version, $data['version'], '<' ) ) {
        $plugin_obj = (object) array(
            'id'           => WC_POS_PLUGIN_BASENAME,
            'slug'         => ! empty( $data['slug'] ) ? $data['slug'] : WC_POS_PLUGIN_SLUG,
            'plugin'       => WC_POS_PLUGIN_BASENAME,
            'new_version'  => $data['version'],
            'url'          => ! empty( $data['details_url'] ) ? $data['details_url'] : 'https://github.com/stv27572/pos',
            'package'      => $data['download_url'],
            'requires_php' => ! empty( $data['requires_php'] ) ? $data['requires_php'] : '7.4',
        );

        $transient->response[ WC_POS_PLUGIN_BASENAME ] = $plugin_obj;
    }

    return $transient;
}

add_filter( 'plugins_api', 'wc_pos_github_plugin_info', 20, 3 );
function wc_pos_github_plugin_info( $res, $action, $args ) {
    if ( 'plugin_information' !== $action || empty( $args->slug ) || WC_POS_PLUGIN_SLUG !== $args->slug ) {
        return $res;
    }

    $response = wp_remote_get( WC_POS_UPDATE_JSON_URL, array(
        'timeout' => 15,
        'headers' => array(
            'Accept' => 'application/json',
        ),
    ) );

    if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
        return $res;
    }

    $data = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( empty( $data ) ) {
        return $res;
    }

    return (object) array(
        'name'          => ! empty( $data['name'] ) ? $data['name'] : 'WooCommerce POS',
        'slug'          => ! empty( $data['slug'] ) ? $data['slug'] : WC_POS_PLUGIN_SLUG,
        'version'       => ! empty( $data['version'] ) ? $data['version'] : '57.63',
        'download_link' => ! empty( $data['download_url'] ) ? $data['download_url'] : '',
        'requires_php'  => ! empty( $data['requires_php'] ) ? $data['requires_php'] : '7.4',
        'sections'      => array(
            'description' => 'GitHub se uplabdh naya update: version ' . ( ! empty( $data['version'] ) ? $data['version'] : '57.63' ),
        ),
    );
}
