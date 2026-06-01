<div id="genial-agent"></div>
<script
  agent-id="##KEY##"
  id="Agent-Bubble-Widget"
  src="https://cdn.wearegenial.com/integration/chat-bubble-latest.js"
></script>

<script>
// Inject GLPI user context into Genial iframe once loaded.
(function () {
  // Reuse base URL set by loader.js, with fallback
  var baseUrl = window.GENIAL_BASE_URL || '/plugins/genial';
  var ctxUrl = baseUrl + '/ajax/context.php';
  var autoOpenEnabled = ##AUTO_OPEN_ENABLED##; // 0/1 configured in plugin settings
  var autoOpenDelayMs = ##AUTO_OPEN_DELAY_MS##; // delay in ms
  var contextEnabled  = ##CONTEXT_ENABLED##; // 0/1 configured in plugin settings
  var ctxUserId       = ##CTX_USER_ID##;
  var ctxFirstname    = ##CTX_FIRSTNAME##;
  var ctxLastname     = ##CTX_LASTNAME##;
  var ctxEmail        = ##CTX_EMAIL##;
  var ctxPhone        = ##CTX_PHONE##;
  var ctxMobile       = ##CTX_MOBILE##;
  var ctxProfile      = ##CTX_PROFILE##;
  var ctxEntity       = ##CTX_ENTITY##;
  var ctxLocation     = ##CTX_LOCATION##;
  var ctxBU           = ##CTX_BU##;
  var ctxAssets       = ##CTX_ASSETS##;
  var widgetBottomOffset = ##WIDGET_BOTTOM_OFFSET##; // px to raise the widget
  var widgetSide = ##WIDGET_SIDE##; // "left" or "right"
  var maxAttempts = 30; // allow longer wait for iframe in slow/private contexts

  function findIframe() {
    return document.querySelector('.chat-widget-box iframe') || document.querySelector('iframe[src*="wearegenial"]');
  }

  function filterContext(payload) {
    var filtered = {};
    if (ctxUserId && payload.user_id !== undefined) {
      filtered.user_id = payload.user_id;
    }
    if (ctxFirstname && payload.firstname !== undefined) {
      filtered.firstname = payload.firstname;
    }
    if (ctxLastname && payload.lastname !== undefined) {
      filtered.lastname = payload.lastname;
    }
    if (ctxEmail && payload.email !== undefined) {
      filtered.email = payload.email;
    }
    if (ctxPhone && payload.phone !== undefined) {
      filtered.phone = payload.phone;
    }
    if (ctxMobile && payload.mobile !== undefined) {
      filtered.mobile = payload.mobile;
    }
    if (ctxProfile && payload.profile_name !== undefined) {
      filtered.profile_name = payload.profile_name;
    }
    if (ctxEntity && payload.entity_id !== undefined) {
      filtered.entity_id = payload.entity_id;
      filtered.entity_name = payload.entity_name;
    }
    if (ctxLocation && payload.location_id !== undefined) {
      filtered.location_id = payload.location_id;
      filtered.location_name = payload.location_name;
    }
    if (ctxBU && payload.business_unit !== undefined) {
      filtered.business_unit = payload.business_unit;
    }
    if (ctxAssets && payload.assets !== undefined) {
      filtered.assets = payload.assets;
    }
    // Always include tickets if present
    if (payload.tickets !== undefined) {
      filtered.tickets = payload.tickets;
    }
    return filtered;
  }

  function trySend(payload, attemptsLeft) {
    var iframe = findIframe();
    if (iframe && iframe.contentWindow) {
      var send = function () {
        if (contextEnabled) {
          // Use '*': the first send() fires while the iframe is still about:blank (inheriting the
          // parent GLPI origin), so pinning factory.wearegenial.com makes the browser drop that
          // early message. We post to one specific first-party contentWindow, so '*' is acceptable.
          iframe.contentWindow.postMessage({ type: 'contextData', payload: JSON.stringify(filterContext(payload)) }, '*');
        }
      };
      // Send now and also after iframe load if it fires later
      send();
      if (!iframe.dataset.genialLoadHooked) {
        iframe.dataset.genialLoadHooked = '1';
        iframe.addEventListener('load', function () { send(); }, { once: true });
      }
    } else if (attemptsLeft > 0) {
      setTimeout(function () { trySend(payload, attemptsLeft - 1); }, 200);
    }
  }

  // Raise the widget by the configured pixel offset.
  // Walks up the DOM from the button to adjust all positioned ancestors,
  // so invisible wrapper/container elements move too (no ghost click zone).
  function applyBottomOffset() {
    if (!widgetBottomOffset) return;
    var btn = document.querySelector('.chat-widget-button-genial');
    if (!btn) { setTimeout(applyBottomOffset, 300); return; }

    // Adjust all fixed/absolute ancestors up from the button
    var el = btn;
    while (el && el !== document.body) {
      var pos = getComputedStyle(el).position;
      if (pos === 'fixed' || pos === 'absolute') {
        var cur = parseFloat(getComputedStyle(el).bottom);
        if (!isNaN(cur)) {
          el.style.setProperty('bottom', (cur + widgetBottomOffset) + 'px', 'important');
        }
      }
      el = el.parentElement;
    }

    // Also adjust the chat box and its ancestors
    var box = document.querySelector('.chat-widget-box');
    if (box) {
      el = box;
      while (el && el !== document.body) {
        var pos = getComputedStyle(el).position;
        if (pos === 'fixed' || pos === 'absolute') {
          var cur = parseFloat(getComputedStyle(el).bottom);
          if (!isNaN(cur) && !el.dataset.genialOffset) {
            el.dataset.genialOffset = '1';
            el.style.setProperty('bottom', (cur + widgetBottomOffset) + 'px', 'important');
          }
        }
        el = el.parentElement;
      }
    }
  }

  // Move the widget to the left side of the screen if configured.
  function applySide() {
    if (widgetSide !== 'left') return;
    var btn = document.querySelector('.chat-widget-button-genial');
    if (!btn) { setTimeout(applySide, 300); return; }

    var selectors = ['.chat-widget-button-genial', '.chat-widget-box'];
    selectors.forEach(function (sel) {
      var el = document.querySelector(sel);
      if (el) {
        var right = getComputedStyle(el).right;
        el.style.setProperty('right', 'auto', 'important');
        el.style.setProperty('left', right || '20px', 'important');
      }
    });

    // Also mirror positioned ancestors
    var el = btn;
    while (el && el !== document.body) {
      var pos = getComputedStyle(el).position;
      if ((pos === 'fixed' || pos === 'absolute') && !el.dataset.genialSide) {
        el.dataset.genialSide = '1';
        var right = getComputedStyle(el).right;
        if (right && right !== 'auto') {
          el.style.setProperty('right', 'auto', 'important');
          el.style.setProperty('left', right, 'important');
        }
      }
      el = el.parentElement;
    }
  }

  // Optional auto-open: click the Genial bubble button after configured delay.
  function setupAutoOpen() {
    if (autoOpenEnabled) {
      setTimeout(function () {
        var bubbleButton = document.querySelector('.chat-widget-button-genial');
        if (bubbleButton) {
          bubbleButton.click();
        }
      }, autoOpenDelayMs);
    }
  }

  function init() {
    applyBottomOffset();
    applySide();
    if (!contextEnabled) {
      trySend({}, maxAttempts);
      setupAutoOpen();
      return;
    }
    fetch(ctxUrl, { credentials: 'include' })
      .then(function (res) {
        if (!res.ok) { throw new Error('Context fetch failed: ' + res.status); }
        return res.json();
      })
      .then(function (ctx) {
        window.GENIAL_CONTEXT = ctx;
        trySend(ctx, maxAttempts);
        setupAutoOpen();
      })
      .catch(function (err) {
        if (console && console.warn) { console.warn('[Genial] Context unavailable', err); }
        setupAutoOpen();
      });
  }

  if (document.readyState === 'complete' || document.readyState === 'interactive') {
    init();
  } else {
    document.addEventListener('DOMContentLoaded', init);
  }
})();
</script>
