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

include ('../../../inc/includes.php');

$plugin=new Plugin();
if (!$plugin->isInstalled('genial') || !$plugin->isActivated('genial')) {
	Html::displayNotFoundError();
}
$addon= new PluginGenialAddon();
if (isset($_POST['update'])) {

   //Check UPDATE
   $addon->check($_POST['id'], UPDATE);
   //Do object update
   $addon->update($_POST);
   //Redirect to object form
   Html::back();

} else {

   $addon->checkGlobal(READ);

   Html::header(
		PluginGenialAddon::getTypeName(2),
		'',
		'config',
		'plugingenialaddon'
	);
   $addon->display($_GET);
   Html::footer();
}
