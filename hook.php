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

function plugin_genial_install(){
	$migration=new Migration(PLUGIN_GENIAL_VERSION);

	foreach (glob(__DIR__ .'/inc/*') as $filepath) {
		if (preg_match("/inc.(.+)\.class.php/", $filepath, $matches)) {
			$classname = 'PluginGenial' . ucfirst($matches[1]);
			include_once($filepath);
			if (method_exists($classname, 'install')) {
				$classname::install($migration);
			}
		}
	}

	$migration->executeMigration();

	return true;
}

function plugin_genial_uninstall(){
	$migration=new Migration(PLUGIN_GENIAL_VERSION);

	foreach (glob(__DIR__ .'/inc/*') as $filepath) {
		if (preg_match("/inc.(.+)\.class.php/", $filepath, $matches)) {
			$classname = 'PluginGenial' . ucfirst($matches[1]);
			include_once($filepath);
			if (method_exists($classname, 'uninstall')) {
				$classname::uninstall($migration);
			}
		}
	}

	$migration->executeMigration();

	return true;
}

function plugin_genial_login(){
	global $CFG_GLPI;
	$version = Plugin::getInfo('genial', 'version');
	echo Html::script($CFG_GLPI['root_doc'] . '/plugins/genial/js/loader.js', ['version' => $version]);
}