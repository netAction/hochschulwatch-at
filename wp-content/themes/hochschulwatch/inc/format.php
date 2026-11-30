<?php

namespace Hochschulwatch\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function eurobetrag( $betrag ) {
	return number_format( (int) $betrag, 0, ',', '&#8239;' ) . '&#8239;€';
}

function redaktionsstatus_badge( $beitrag_id ) {
	if ( ! function_exists( 'get_field_object' ) ) {
		return '';
	}

	$feld = get_field_object( 'field_hsw_redaktionsstatus', $beitrag_id, false );
	$status = ( $feld['value'] ?? '' ) ?: 'offen';
	$farben = array(
		'offen' => 'background:#e9eaeb;color:#303438',
		'in_arbeit' => 'background:#e0effc;color:#104d78',
		'zur_pruefung' => 'background:#fff0cc;color:#694500',
		'abgeschlossen' => 'background:#dff2e4;color:#205725',
	);
	if ( ! isset( $farben[ $status ], $feld['choices'][ $status ] ) ) {
		return '';
	}

	return sprintf(
		'<span class="hsw-redaktionsstatus" style="display:inline-block;padding:2px 8px;border-radius:4px;%s">%s</span>',
		esc_attr( $farben[ $status ] ),
		esc_html( $feld['choices'][ $status ] )
	);
}
