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
	global $DB;

	// Render the Genial Agent widget directly on the login page.
	// We must NOT use AJAX/POST here because the user is anonymous
	// and GLPI 11's Symfony kernel CSRF listener would reject the
	// request and corrupt the session's CSRF state, breaking login.
	$table = PluginGenialAddon::getTable();
	$query = [
		'SELECT' => ['key', 'auto_open_enabled', 'auto_open_delay_ms', 'widget_bottom_offset', 'widget_side'],
		'FROM'   => $table,
		'WHERE'  => [
			'is_active' => 1,
			'filename'  => 'genial.js'
		],
		'LIMIT' => 1
	];
	$row = null;
	foreach ($DB->request($query) as $r) {
		$row = $r;
	}
	if (!$row || empty($row['key'])) {
		return;
	}

	$agentId      = htmlspecialchars(preg_replace('/[^a-zA-Z0-9_\-]/', '', $row['key']));
	$autoOpen     = (int)($row['auto_open_enabled'] ?? 0);
	$autoDelay    = (int)($row['auto_open_delay_ms'] ?? 3000);
	$bottomOffset = (int)($row['widget_bottom_offset'] ?? 0);
	$side         = ($row['widget_side'] ?? 'right') === 'left' ? 'left' : 'right';

	echo '<div id="genial-agent"></div>';
	echo '<script agent-id="' . $agentId . '" id="Agent-Bubble-Widget" src="https://cdn.wearegenial.com/integration/chat-bubble-latest.js"></script>';
	echo '<script>
(function(){
  var autoOpen=' . $autoOpen . ',autoDelay=' . $autoDelay . ',offset=' . $bottomOffset . ',side="' . $side . '";
  function applyOffset(){
    if(!offset)return;
    var btn=document.querySelector(".chat-widget-button-genial");
    if(!btn){setTimeout(applyOffset,300);return;}
    var el=btn;
    while(el&&el!==document.body){var p=getComputedStyle(el).position;if(p==="fixed"||p==="absolute"){var c=parseFloat(getComputedStyle(el).bottom);if(!isNaN(c))el.style.setProperty("bottom",(c+offset)+"px","important");}el=el.parentElement;}
  }
  function applySide(){
    if(side!=="left")return;
    var btn=document.querySelector(".chat-widget-button-genial");
    if(!btn){setTimeout(applySide,300);return;}
    [".chat-widget-button-genial",".chat-widget-box"].forEach(function(s){var e=document.querySelector(s);if(e){var r=getComputedStyle(e).right;e.style.setProperty("right","auto","important");e.style.setProperty("left",r||"20px","important");}});
    var el=btn;while(el&&el!==document.body){var p=getComputedStyle(el).position;if((p==="fixed"||p==="absolute")&&!el.dataset.genialSide){el.dataset.genialSide="1";var r=getComputedStyle(el).right;if(r&&r!=="auto"){el.style.setProperty("right","auto","important");el.style.setProperty("left",r,"important");}}el=el.parentElement;}
  }
  function init(){
    applyOffset();
    applySide();
    if(autoOpen)setTimeout(function(){var b=document.querySelector(".chat-widget-button-genial");if(b)b.click();},autoDelay);
  }
  if(document.readyState==="complete"||document.readyState==="interactive")init();
  else document.addEventListener("DOMContentLoaded",init);
})();
</script>';
}