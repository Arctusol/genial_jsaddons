$(function(){
	// Determine plugin base URL from the current script's src attribute
	var scripts = document.querySelectorAll('script[src*="jsaddons"]');
	var baseUrl = '';
	for (var i = 0; i < scripts.length; i++) {
		var src = scripts[i].src;
		var match = src.match(/^(.*\/plugins\/jsaddons)/);
		if (match) {
			baseUrl = match[1];
			break;
		}
	}
	if (!baseUrl) {
		var cfg = window.CFG_GLPI || (typeof CFG_GLPI !== 'undefined' ? CFG_GLPI : {});
		var rootDoc = cfg.root_doc !== undefined ? cfg.root_doc : '';
		var pluginPaths = window.GLPI_PLUGINS_PATH || (typeof GLPI_PLUGINS_PATH !== 'undefined' ? GLPI_PLUGINS_PATH : {});
		var pluginBase = pluginPaths.jsaddons || '/plugins/jsaddons';
		baseUrl = rootDoc + pluginBase;
	}
	// Expose for other plugin scripts (genial.js)
	window.JSADDONS_BASE_URL = baseUrl;
	$.ajax({
		url: baseUrl + "/ajax/jsaddons.php",
		method: "POST",
		dataType: "json",
		data: {list: true},
		success: function(result){
			result.forEach(function(script){
				$("head").append(script);
			});
		},
	});
});
