<?php
/*
 -------------------------------------------------------------------------
 Genial Addons plugin for GLPI
 Copyright (C) 2018 by the TICgal Team.
 Fork: https://github.com/arctusol/genial
 Original: https://github.com/ticgal/jsaddons
 -------------------------------------------------------------------------

 LICENSE

 This file is part of the Genial Addons plugin.

 Genial Addons plugin is free software; you can redistribute it and/or modify
 it under the terms of the GNU General Public License as published by
 the Free Software Foundation; either version 3 of the License, or
 (at your option) any later version.

 Genial Addons plugin is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 GNU General Public License for more details.

 You should have received a copy of the GNU General Public License
 along with Genial Addons. If not, see <http://www.gnu.org/licenses/>.
 --------------------------------------------------------------------------
 @package   Genial Addons
 @author    the TICgal team
 @copyright Copyright (c) 2018 TICgal team
 @license   AGPL License 3.0 or (at your option) any later version
            http://www.gnu.org/licenses/agpl-3.0-standalone.html
 @link      https://tic.gal
 @since     2020-2022
 ---------------------------------------------------------------------- */

// Persists the widget position chosen by dragging the bubble (see
// setupReposition() in js/genial.js). Per user: each one places their own.

include ("../../../inc/includes.php");
header("Content-Type: application/json; charset=UTF-8");
Html::header_nocache();

global $DB;

Session::checkLoginUser();
// The token arrives in the X-Glpi-Csrf-Token header (the one GLPI publishes in
// the page head). On GLPI 11 the kernel has already validated it before this
// file runs, with preserve_token, so validate the same way: consuming it here
// would break the next drag. Body token kept as fallback for GLPI 10.
// GLPI 12 has no token: its kernel checks the Sec-Fetch-Site/Origin headers.
// defined() keeps the check on if setup.php was not loaded: PHP 7.4 reads an
// undefined constant as true.
if (!(defined('PLUGIN_GENIAL_IS_GLPI12') && PLUGIN_GENIAL_IS_GLPI12)) {
	Session::checkCSRF(
		['_glpi_csrf_token' => $_SERVER['HTTP_X_GLPI_CSRF_TOKEN'] ?? ($_POST['_glpi_csrf_token'] ?? '')],
		true
	);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['error' => 'POST required']);
	exit;
}

// The widget sits MIN_SPACING px from the screen edges by default; the stored
// offsets are the *extra* pixels on top of that, so 0 means "default place".
const MIN_SPACING = 20;
const MAX_OFFSET  = 2000;

$clamp = static function ($value): int {
	return max(0, min(MAX_OFFSET, (int)$value));
};

$side = ($_POST['side'] ?? 'right') === 'left' ? 'left' : 'right';

$DB->updateOrInsert(
	PluginGenialAddon::getPositionsTable(),
	[
		'widget_side'          => $side,
		'widget_bottom_offset' => $clamp($_POST['bottom_offset'] ?? 0),
		'widget_side_offset'   => $clamp($_POST['side_offset'] ?? 0),
	],
	['users_id' => Session::getLoginUserID()]
);

echo json_encode(['success' => true]);
