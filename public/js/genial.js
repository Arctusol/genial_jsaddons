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
  var widgetSideOffset = ##WIDGET_SIDE_OFFSET##; // px to push the widget away from its side
  var widgetSide = ##WIDGET_SIDE##; // "left" or "right"
  // Every logged-in user gets a token and can drag their own bubble; the
  // position is stored per user server-side.
  var repositionToken = ##REPOSITION_TOKEN##;
  var maxAttempts = 30; // allow longer wait for iframe in slow/private contexts

  // Class names owned by chat-bubble-latest.js. They have been renamed before,
  // so keep every lookup going through these two constants.
  var BUTTON_SELECTOR = '.bubble-widget-button-genial';
  var BOX_SELECTOR = '.bubble-widget-box';

  // The widget places itself this far from the screen edges; stored offsets are
  // the extra pixels on top of it. Must match MIN_SPACING in ajax/position.php.
  var MIN_SPACING = 20;

  function findIframe() {
    return document.querySelector(BOX_SELECTOR + ' iframe') || document.querySelector('iframe[src*="wearegenial"]');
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
        // The chat app starts listening after 'load', so that message can be lost: it says when it is ready.
        window.addEventListener('message', function (e) {
          if (e.source === iframe.contentWindow && e.data && e.data.type === 'chatbotReady') { send(); }
        });
      }
    } else if (attemptsLeft > 0) {
      setTimeout(function () { trySend(payload, attemptsLeft - 1); }, 200);
    }
  }

  // The placement lives on the widget's fixed container, not on the button, so
  // dragging and re-applying both work on the very same element.
  function findContainer(btn) {
    for (var el = btn; el && el !== document.body; el = el.parentElement) {
      var pos = getComputedStyle(el).position;
      if (pos === 'fixed' || pos === 'absolute') { return el; }
    }
    return btn;
  }

  // Absolute placement, never a delta: a delta re-applied on top of the computed
  // style drifts a little further every run, which is how the widget walked off
  // screen. Clamped too, so a stale offset can never hide it.
  function applyStoredPosition(force) {
    // At load, an all-default config means: leave the widget's native CSS alone.
    // After a drag (force), always apply — inline styles may need overwriting.
    if (!force && !widgetBottomOffset && !widgetSideOffset && widgetSide !== 'left') return;
    var btn = document.querySelector(BUTTON_SELECTOR);
    if (!btn) { setTimeout(applyStoredPosition, 300); return; }

    var container = findContainer(btn);
    var rect = container.getBoundingClientRect();
    var bottom = Math.max(0, Math.min(window.innerHeight - rect.height, MIN_SPACING + widgetBottomOffset));
    var side = Math.max(0, Math.min(window.innerWidth - rect.width, MIN_SPACING + widgetSideOffset));

    container.style.setProperty('bottom', bottom + 'px', 'important');
    if (widgetSide === 'left') {
      container.style.setProperty('right', 'auto', 'important');
      container.style.setProperty('left', side + 'px', 'important');
    } else {
      container.style.setProperty('left', 'auto', 'important');
      container.style.setProperty('right', side + 'px', 'important');
    }

    // The chat box is a sibling with its own natural offsets. Its native values
    // are captured once, then every application is absolute (base + offset), so
    // re-applying after a drag never accumulates deltas.
    var box = document.querySelector(BOX_SELECTOR);
    if (box) {
      if (!box.dataset.genialBase) {
        var b = parseFloat(getComputedStyle(box).bottom);
        var r2 = parseFloat(getComputedStyle(box).right);
        box.dataset.genialBase = JSON.stringify({
          bottom: isNaN(b) ? 80 : b,
          side: isNaN(r2) ? 30 : r2
        });
      }
      var base = JSON.parse(box.dataset.genialBase);
      box.style.setProperty('bottom', (base.bottom + widgetBottomOffset) + 'px', 'important');
      if (widgetSide === 'left') {
        box.style.setProperty('right', 'auto', 'important');
        box.style.setProperty('left', (base.side + widgetSideOffset) + 'px', 'important');
      } else {
        box.style.setProperty('left', 'auto', 'important');
        box.style.setProperty('right', (base.side + widgetSideOffset) + 'px', 'important');
      }
    }
  }

  // Where a dropped bubble translates to in stored settings. The widget already
  // sits MIN_SPACING from the edges, so what we store is only the extra pixels.
  // Pure on purpose: exercised by tools/check-widget-position.js.
  function positionFromRect(r, viewportWidth, viewportHeight) {
    var side = (r.left + r.width / 2) < viewportWidth / 2 ? 'left' : 'right';
    var fromSide = side === 'left' ? r.left : viewportWidth - r.right;
    return {
      side: side,
      side_offset: Math.max(0, Math.round(fromSide - MIN_SPACING)),
      bottom_offset: Math.max(0, Math.round(viewportHeight - r.bottom - MIN_SPACING))
    };
  }

  // The widget can be moved at any time, from any page, by any logged-in
  // user — each gets their own stored position: press the bubble and drag. A press that
  // does not move is left alone, so a normal click still opens the chat.
  // Gated server-side: repositionToken is empty for everyone else.
  function setupReposition() {
    if (!repositionToken) return;
    var btn = document.querySelector(BUTTON_SELECTOR);
    if (!btn) { setTimeout(setupReposition, 300); return; }
    if (btn.dataset.genialDraggable) return;
    btn.dataset.genialDraggable = '1';
    btn.title = 'Glissez pour déplacer l\'assistant';

    // The real widget never moves during the drag: a visual clone follows the
    // cursor instead, so none of the CDN bundle's own CSS (anchoring, widths,
    // future renames) can interfere. On drop the clone's rect is saved and the
    // page reloads with the stored position applied.
    var container = findContainer(btn);

    var DRAG_THRESHOLD = 5; // px travelled before a press counts as a drag
    var origin = null;
    var ghost = null;

    btn.addEventListener('pointerdown', function (e) {
      origin = { x: e.clientX, y: e.clientY, rect: container.getBoundingClientRect() };
      btn.setPointerCapture(e.pointerId);
    });

    btn.addEventListener('pointermove', function (e) {
      if (!origin) return;
      var dx = e.clientX - origin.x;
      var dy = e.clientY - origin.y;
      if (!ghost) {
        if ((Math.abs(dx) + Math.abs(dy)) < DRAG_THRESHOLD) return;
        ghost = container.cloneNode(true);
        // Fresh element, fully ours: fixed box of the container's exact size,
        // every anchor pinned so no inherited style can re-place it.
        ghost.style.cssText = [
          'position:fixed', 'z-index:2147483647', 'margin:0', 'transform:none',
          'transition:none', 'pointer-events:none', 'opacity:0.8',
          'width:' + origin.rect.width + 'px', 'height:' + origin.rect.height + 'px',
          'left:' + origin.rect.left + 'px', 'top:' + origin.rect.top + 'px',
          'right:auto', 'bottom:auto'
        ].map(function (d) { return d + ' !important'; }).join(';');
        document.body.appendChild(ghost);
        container.style.setProperty('visibility', 'hidden', 'important');
        btn.style.setProperty('cursor', 'grabbing', 'important');
      }
      // Keep it fully on screen, otherwise it can be dropped out of reach.
      var r = origin.rect;
      dx = Math.max(-r.left, Math.min(window.innerWidth - r.right, dx));
      dy = Math.max(-r.top, Math.min(window.innerHeight - r.bottom, dy));
      ghost.style.setProperty('left', (r.left + dx) + 'px', 'important');
      ghost.style.setProperty('top', (r.top + dy) + 'px', 'important');
    });

    btn.addEventListener('pointerup', function (e) {
      if (!origin) return;
      var wasDrag = !!ghost;
      origin = null;
      btn.style.removeProperty('cursor');
      if (!wasDrag) return; // plain click, let the widget open the chat

      // Swallow the click this pointerup is about to produce, so ending a drag
      // on the bubble does not also open the chat.
      window.addEventListener('click', function (ev) {
        ev.preventDefault();
        ev.stopPropagation();
      }, { capture: true, once: true });

      var rect = ghost.getBoundingClientRect();
      ghost.remove();
      ghost = null;
      // Bring the real widget back right away: if the save fails, nothing may
      // stay hidden. It sits at the old spot until the post-save reload.
      container.style.removeProperty('visibility');
      // The ghost mirrors the container, and applyStoredPosition() places the
      // container too, so the save/apply round-trip uses one same box.
      savePosition(positionFromRect(rect, window.innerWidth, window.innerHeight));
    });
  }

  // Persist a dropped position, then apply it in place (no reload).
  function savePosition(pos) {
    var toast = document.createElement('div');
    toast.textContent = 'Enregistrement de la position…';
    toast.style.cssText = [
      'position:fixed', 'z-index:2147483647', 'left:50%', 'top:16px',
      'transform:translateX(-50%)', 'padding:8px 16px', 'border-radius:6px',
      'font:14px sans-serif', 'background:#2563eb', 'color:#fff'
    ].join(';');
    document.body.appendChild(toast);

    var body = new URLSearchParams();
    body.set('side', pos.side);
    body.set('side_offset', String(pos.side_offset));
    body.set('bottom_offset', String(pos.bottom_offset));

    // GLPI 11 validates CSRF at the kernel, before position.php runs. For AJAX
    // requests it reads the X-Glpi-Csrf-Token header and keeps the token valid
    // (preserve_token), so use the token GLPI itself publishes in the page head.
    // The plugin-issued token is only the fallback (e.g. GLPI 10, no meta tag).
    var meta = document.querySelector('meta[property="glpi:csrf_token"]');
    var csrfToken = (meta && meta.getAttribute('content')) || repositionToken;

    fetch(baseUrl + '/ajax/position.php', {
      method: 'POST',
      credentials: 'include',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'XMLHttpRequest',
        'X-Glpi-Csrf-Token': csrfToken
      },
      body: body.toString()
    })
      .then(function (res) {
        if (!res.ok) { throw new Error('HTTP ' + res.status); }
        return res.json();
      })
      .then(function () {
        // Apply in place — no reload. The stored values are refreshed so the
        // widget lands exactly where the next page load will put it.
        widgetSide = pos.side;
        widgetSideOffset = pos.side_offset;
        widgetBottomOffset = pos.bottom_offset;
        applyStoredPosition(true);
        toast.textContent = 'Position enregistrée';
        setTimeout(function () { toast.remove(); }, 1500);
      })
      .catch(function (err) {
        toast.style.background = '#b91c1c';
        toast.textContent = 'Position non enregistrée : ' + err.message;
        setTimeout(function () { toast.remove(); }, 5000);
      });
  }

  // Optional auto-open: click the Genial bubble button after configured delay.
  function setupAutoOpen() {
    if (autoOpenEnabled) {
      setTimeout(function () {
        var bubbleButton = document.querySelector(BUTTON_SELECTOR);
        // The widget reopens by itself a chat left open: a click would then close it.
        if (bubbleButton && !bubbleButton.classList.contains('is-open')) {
          bubbleButton.click();
        }
      }, autoOpenDelayMs);
    }
  }

  function init() {
    applyStoredPosition();
    setupReposition();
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
