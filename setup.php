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

define('PLUGIN_GENIAL_VERSION','3.5.0');

define('PLUGIN_GENIAL_MIN_GLPI','10.0');
define('PLUGIN_GENIAL_MAX_GLPI','12.0.99');

// The only version switch: everything specific to GLPI 12 depends on it.
define('PLUGIN_GENIAL_IS_GLPI12',version_compare(GLPI_VERSION,'12.0','>='));


function plugin_version_genial(){
	return [
		'name'=>'Genial Addons',
		'version'=>PLUGIN_GENIAL_VERSION,
		'author'=>'<a href="https://wearegenial.com">Arctusol</a>',
		'license' => 'AGPLv3+',
		'homepage' => 'https://wearegenial.com',
		'requirements' => [
			'glpi' => [
				'min' => PLUGIN_GENIAL_MIN_GLPI,
				'max' => PLUGIN_GENIAL_MAX_GLPI,
			]
		]
	];
}

function plugin_init_genial(){
	global $PLUGIN_HOOKS,$CFG_GLPI;
	$PLUGIN_HOOKS['csrf_compliant']['genial']=true;
	$plugin=new Plugin();
	if ($plugin->isActivated('genial')) {
		$PLUGIN_HOOKS['menu_toadd']['genial'] = [
			'config' => 'PluginGenialAddon',
		];
		$PLUGIN_HOOKS['add_javascript']['genial'][]="js/loader.js";
		$PLUGIN_HOOKS['display_login']['genial']="plugin_genial_login";

		// GLPI 11+: register AJAX and front scripts with the firewall
		if (method_exists('Glpi\Http\Firewall', 'addPluginStrategyForLegacyScripts')) {
			\Glpi\Http\Firewall::addPluginStrategyForLegacyScripts(
				'genial',
				'#^/ajax/.*\.php$#',
				\Glpi\Http\Firewall::STRATEGY_AUTHENTICATED
			);
			\Glpi\Http\Firewall::addPluginStrategyForLegacyScripts(
				'genial',
				'#^/front/.*\.php$#',
				\Glpi\Http\Firewall::STRATEGY_AUTHENTICATED
			);
		}
	}
}