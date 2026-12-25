<?php
// Self-check: the widget script is found wherever GLPI installed the plugin
// (plugins/ or marketplace/), not only under GLPI_ROOT/plugins/genial.
//   php tools/check-marketplace-path.php

define('GLPI_ROOT', sys_get_temp_dir() . '/no-glpi-here');
define('PLUGIN_GENIAL_IS_GLPI12', true);

class CommonDBTM {
	public static function getTable() { return 'glpi_plugin_genial_addons'; }
}
class Session {
	public static function getLoginUserID() { return 0; }
}
$DB = new class {
	public function request($query) { return [['filename' => 'genial.js', 'key' => 'check-key']]; }
};

require __DIR__ . '/../inc/addon.class.php';

$scripts = PluginGenialAddon::getScript();
if (count($scripts) !== 1 || strpos($scripts[0], 'agent-id="check-key"') === false) {
	fwrite(STDERR, "FAIL: widget script not found outside GLPI_ROOT/plugins\n");
	exit(1);
}
echo "OK\n";
