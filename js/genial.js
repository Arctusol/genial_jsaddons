<div id="genial-agent"></div>
<script
  agent-id="##KEY##"
  id="Agent-Bubble-Widget"
  src="https://cdn.wearegenial.com/integration/chat-bubble-latest.js"
></script>

<script>
// Inject GLPI user context into Genial iframe once loaded.
(function () {
  var ctxUrl = (window.CFG_GLPI ? window.CFG_GLPI.root_doc : '') + '/' + GLPI_PLUGINS_PATH.jsaddons + '/ajax/context.php';
  var maxAttempts = 12;

  function findIframe() {
    return document.querySelector('.chat-widget-box iframe') || document.querySelector('iframe[src*="wearegenial"]');
  }

  function trySend(payload, attemptsLeft) {
    var iframe = findIframe();
    if (iframe && iframe.contentWindow) {
      iframe.contentWindow.postMessage({ type: 'contextData', payload: JSON.stringify(payload) }, '*');
      return;
    }
    if (attemptsLeft > 0) {
      setTimeout(function () { trySend(payload, attemptsLeft - 1); }, 1000);
    } else if (console && console.warn) {
      console.warn('[Genial] iframe not found, context not sent');
    }
  }

  function init() {
    fetch(ctxUrl, { credentials: 'include' })
      .then(function (res) {
        if (!res.ok) { throw new Error('Context fetch failed: ' + res.status); }
        return res.json();
      })
      .then(function (ctx) {
        window.GENIAL_CONTEXT = ctx;
        trySend(ctx, maxAttempts);
      })
      .catch(function (err) {
        if (console && console.warn) { console.warn('[Genial] Context unavailable', err); }
      });
  }

  if (document.readyState === 'complete' || document.readyState === 'interactive') {
    init();
  } else {
    document.addEventListener('DOMContentLoaded', init);
  }
})();
</script>
