<?php

namespace Hochschulwatch\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function hochschulart_kurzbezeichnungen() {
	return array(
		'oeffentliche_hochschule' => 'Öffentliche',
		'paedagogische_hochschule' => 'Pädagogische',
	);
}

function hochschulliste_auswahl( $feldschluessel ) {
	if ( ! function_exists( 'acf_get_field' ) ) {
		return array();
	}
	$feld = acf_get_field( $feldschluessel );
	return $feld['choices'] ?? array();
}

function hochschulliste_filterwert( $name ) {
	return isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? wp_unslash( $_GET[ $name ] ) : '';
}

add_filter( 'edit_hochschulen_per_page', static function () {
	return -1;
} );

add_filter( 'disable_months_dropdown', static function ( $deaktiviert, $beitragstyp ) {
	return $deaktiviert || 'hochschulen' === $beitragstyp;
}, 10, 2 );

add_action( 'admin_head-edit.php', static function () {
	$ansicht = get_current_screen();
	if ( 'edit-hochschulen' === $ansicht->id ) {
		$ansicht->remove_option( 'per_page' );
	}
} );

add_filter( 'manage_hochschulen_posts_columns', static function ( $spalten ) {
	$spalten['hsw_hochschulart'] = 'Hochschulart';
	$spalten['hsw_redaktionsstatus'] = 'Redaktionsstatus';
	return $spalten;
} );

add_action( 'manage_hochschulen_posts_custom_column', static function ( $spalte, $beitrag_id ) {
	if ( ! function_exists( 'get_field' ) ) {
		return;
	}

	if ( 'hsw_hochschulart' === $spalte ) {
		$art = get_field( 'field_61576dfa54db6', $beitrag_id, false );
		$arten = hochschulliste_auswahl( 'field_61576dfa54db6' );
		$kurzbezeichnungen = hochschulart_kurzbezeichnungen();
		if ( isset( $arten[ $art ], $kurzbezeichnungen[ $art ] ) ) {
			printf( '<abbr title="%s">%s</abbr>', esc_attr( $arten[ $art ] ), esc_html( $kurzbezeichnungen[ $art ] ) );
		} else {
			echo esc_html( $arten[ $art ] ?? '—' );
		}
	}

	if ( 'hsw_redaktionsstatus' === $spalte ) {
		echo redaktionsstatus_badge( $beitrag_id ) ?: '—';
	}
}, 10, 2 );

function hochschulliste_dropdown( $name, $beschriftung, $optionen ) {
	if ( ! $optionen ) {
		return;
	}
	$auswahl = hochschulliste_filterwert( $name );
	printf( '<label class="screen-reader-text" for="%s">%s</label>', esc_attr( $name ), esc_html( $beschriftung ) );
	printf( '<select name="%1$s" id="%1$s"><option value="">%2$s</option>', esc_attr( $name ), esc_html( $beschriftung ) );
	foreach ( $optionen as $wert => $titel ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $wert ), selected( $auswahl, $wert, false ), esc_html( $titel ) );
	}
	echo '</select>';
}

add_action( 'restrict_manage_posts', static function ( $beitragstyp, $position ) {
	if ( 'hochschulen' !== $beitragstyp || 'top' !== $position ) {
		return;
	}

	$arten = hochschulliste_auswahl( 'field_61576dfa54db6' );
	$kurzbezeichnungen = hochschulart_kurzbezeichnungen();
	foreach ( $arten as $wert => $bezeichnung ) {
		$arten[ $wert ] = $kurzbezeichnungen[ $wert ] ?? $bezeichnung;
	}
	hochschulliste_dropdown( 'hsw_hochschulart', 'Alle Hochschularten', $arten );
	hochschulliste_dropdown( 'hsw_redaktionsstatus', 'Alle Redaktionsstatus', hochschulliste_auswahl( 'field_hsw_redaktionsstatus' ) );

	echo '<label class="screen-reader-text" for="hsw_autor">Autor filtern</label>';
	wp_dropdown_users( array(
		'name' => 'author',
		'id' => 'hsw_autor',
		'show_option_all' => 'Alle Autoren',
		'selected' => absint( hochschulliste_filterwert( 'author' ) ),
		'orderby' => 'display_name',
	) );
}, 10, 2 );

add_action( 'pre_get_posts', static function ( $abfrage ) {
	if ( ! is_admin() || ! $abfrage->is_main_query() || 'edit-hochschulen' !== ( get_current_screen()->id ?? '' ) ) {
		return;
	}

	$art = hochschulliste_filterwert( 'hsw_hochschulart' );
	$status = hochschulliste_filterwert( 'hsw_redaktionsstatus' );
	$filter = array( 'relation' => 'AND' );
	if ( isset( hochschulliste_auswahl( 'field_61576dfa54db6' )[ $art ] ) ) {
		$werte = array_merge( array( $art ), array_keys( alte_hochschularten(), $art, true ) );
		$filter[] = array( 'key' => 'hochschulart', 'value' => $werte, 'compare' => 'IN' );
	}
	if ( isset( hochschulliste_auswahl( 'field_hsw_redaktionsstatus' )[ $status ] ) ) {
		$bedingung = array( 'key' => 'redaktionsstatus', 'value' => $status );
		if ( 'offen' === $status ) {
			$bedingung = array(
				'relation' => 'OR',
				array( 'key' => 'redaktionsstatus', 'compare' => 'NOT EXISTS' ),
				array( 'key' => 'redaktionsstatus', 'value' => array( '', 'offen' ), 'compare' => 'IN' ),
			);
		}
		$filter[] = $bedingung;
	}
	if ( count( $filter ) > 1 ) {
		if ( $abfrage->get( 'meta_query' ) ) {
			$filter[] = $abfrage->get( 'meta_query' );
		}
		$abfrage->set( 'meta_query', $filter );
	}
} );
