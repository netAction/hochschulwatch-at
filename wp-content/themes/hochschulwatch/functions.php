<?php

/**
 * Hochschulwatch Child Theme
 * 2022 von Thomas Netaction Schmidt
 * The MIT License
 */

namespace Hochschulwatch\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/inc/setup.php';
require_once __DIR__ . '/inc/acf-bestandsdaten.php';
require_once __DIR__ . '/inc/post-types.php';
require_once __DIR__ . '/inc/queries.php';
require_once __DIR__ . '/inc/drittmittel.php';
require_once __DIR__ . '/inc/format.php';
require_once __DIR__ . '/inc/foerderungen.php';
require_once __DIR__ . '/inc/single-content.php';
require_once __DIR__ . '/inc/admin/foerderungen-pruefen.php';
require_once __DIR__ . '/inc/admin/hochschulliste.php';
