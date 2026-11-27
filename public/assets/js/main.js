/*!
 * Babuka - Restaurant & Fast Food HTML Template
 * Main JavaScript (vanilla ES5+ / no build step required)
 * Author : ThemeDevo
 * Version: 1.0.0
 * -----------------------------------------------------------------------------
 * CONTENTS
 *   01. Helpers
 *   02. Preloader
 *   03. Sticky header
 *   04. Desktop navigation (dropdown + mega menu)
 *   05. Mobile off-canvas menu
 *   06. Search overlay
 *   06b. Film player
 *   07. Back to top
 *   08. Accordion
 *   09. Tabs
 *   10. Filter grids (gallery / shop)
 *   11. Lightbox
 *   12. Quantity steppers
 *   13. Store state - cart, wishlist, toasts
 *   14. Cart page totals & coupon
 *   15. Product detail gallery
 *   16. Form validation & demo submit
 *   17. Countdown timer
 *   18. Sliders (Swiper presets)
 *   19. GSAP animations
 *   20. Boot
 * -----------------------------------------------------------------------------
 * Every module is defensive: if the markup it needs is not on the page it exits
 * quietly, so this single file can be shared by all template pages.
 */
(function () {
  'use strict';

  /* ===========================================================================
     01. HELPERS
     ======================================================================== */
  var $ = function (selector, scope) {
    return (scope || document).querySelector(selector);
  };
  var $$ = function (selector, scope) {
    return Array.prototype.slice.call((scope || document).querySelectorAll(selector));
  };
  var on = function (el, type, handler, options) {
    if (el) { el.addEventListener(type, handler, options || false); }
  };

  var prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Currency formatting used by the cart, wishlist and checkout screens. */
  var CURRENCY = '$';
  var money = function (value) {
    return CURRENCY + value.toFixed(2);
  };

  /* Counter formatting - thousands separators for whole numbers. */
  var countValue = function (value, decimals) {
    if (decimals > 0) { return value.toFixed(decimals); }
    return Math.round(value).toLocaleString('en-US');
  };

  /* Small focus trap used by the mobile menu, the search layer and the
     lightbox so keyboard users cannot tab into the page behind an overlay. */
  var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

  function trapFocus(container, event) {
    var nodes = $$(FOCUSABLE, container).filter(function (node) {
      return node.offsetParent !== null;
    });
    if (!nodes.length) { return; }
    var first = nodes[0];
    var last = nodes[nodes.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  }

  function lockScroll(locked) {
    document.body.classList.toggle('bb-no-scroll', locked);
  }

  /* ===========================================================================
     02. PRELOADER
     ======================================================================== */
  function initPreloader() {
    var loader = $('[data-bb-preloader]');
    if (!loader) { return; }
    var hide = function () {
      loader.classList.add('is-done');
      window.setTimeout(function () {
        if (loader.parentNode) { loader.parentNode.removeChild(loader); }
      }, 600);
    };
    if (document.readyState === 'complete') {
      window.setTimeout(hide, 150);
    } else {
      on(window, 'load', function () { window.setTimeout(hide, 150); });
      /* Safety net - never leave a visitor stuck behind the loader. */
      window.setTimeout(hide, 4000);
    }
  }

  /* ===========================================================================
     03. STICKY HEADER
     ======================================================================== */
  function initStickyHeader() {
    var header = $('[data-bb-header]');
    if (!header) { return; }
    var threshold = parseInt(header.getAttribute('data-bb-header-offset') || '80', 10);
    var ticking = false;

    var update = function () {
      header.classList.toggle('is-stuck', window.scrollY > threshold);
      ticking = false;
    };
    on(window, 'scroll', function () {
      if (!ticking) {
        window.requestAnimationFrame(update);
        ticking = true;
      }
    }, { passive: true });
    update();
  }

  /* ===========================================================================
     04. DESKTOP NAVIGATION
     ---------------------------------------------------------------------------
     Dropdowns open on hover for pointer users and on click / Enter for keyboard
     users. Escape closes the open branch and returns focus to its trigger.
     ======================================================================== */
  function initDesktopNav() {
    var nav = $('[data-bb-nav]');
    if (!nav) { return; }
    var items = $$('.bb-nav__item', nav);
    if (!items.length) { return; }

    var closeAll = function (except) {
      items.forEach(function (item) {
        if (item === except) { return; }
        item.classList.remove('is-open');
        var trigger = $('.bb-nav__link', item);
        if (trigger && trigger.hasAttribute('aria-expanded')) {
          trigger.setAttribute('aria-expanded', 'false');
        }
      });
    };

    items.forEach(function (item) {
      var trigger = $('.bb-nav__link', item);
      var panel = $('.bb-dropdown, .bb-mega', item);
      if (!trigger || !panel) { return; }

      trigger.setAttribute('aria-expanded', 'false');

      var open = function (state) {
        item.classList.toggle('is-open', state);
        trigger.setAttribute('aria-expanded', state ? 'true' : 'false');
      };

      on(item, 'mouseenter', function () {
        if (window.matchMedia('(min-width: 992px)').matches) {
          closeAll(item);
          open(true);
        }
      });
      on(item, 'mouseleave', function () {
        if (window.matchMedia('(min-width: 992px)').matches) { open(false); }
      });

      on(trigger, 'click', function (event) {
        /* The trigger is a real link to the first child page - only hijack the
           click when the dropdown is still closed so a second click follows
           the link on touch devices. */
        if (!item.classList.contains('is-open')) {
          event.preventDefault();
          closeAll(item);
          open(true);
        }
      });

      on(item, 'keydown', function (event) {
        if (event.key === 'Escape' && item.classList.contains('is-open')) {
          open(false);
          trigger.focus();
        }
      });

      on(item, 'focusout', function (event) {
        if (!item.contains(event.relatedTarget)) { open(false); }
      });
    });

    on(document, 'click', function (event) {
      if (!nav.contains(event.target)) { closeAll(null); }
    });
  }

  /* ===========================================================================
     05. MOBILE OFF-CANVAS MENU
     ======================================================================== */
  function initMobileMenu() {
    var menu = $('[data-bb-mobile-menu]');
    var backdrop = $('[data-bb-backdrop]');
    var openers = $$('[data-bb-menu-open]');
    var closers = $$('[data-bb-menu-close]');
    if (!menu) { return; }

    var lastFocused = null;

    var setOpen = function (state) {
      menu.classList.toggle('is-open', state);
      menu.setAttribute('aria-hidden', state ? 'false' : 'true');
      if (backdrop) { backdrop.classList.toggle('is-open', state); }
      openers.forEach(function (btn) { btn.setAttribute('aria-expanded', state ? 'true' : 'false'); });
      lockScroll(state);
      if (state) {
        lastFocused = document.activeElement;
        var first = $(FOCUSABLE, menu);
        if (first) { first.focus(); }
      } else if (lastFocused) {
        lastFocused.focus();
      }
    };

    openers.forEach(function (btn) {
      btn.setAttribute('aria-expanded', 'false');
      on(btn, 'click', function () { setOpen(true); });
    });
    closers.forEach(function (btn) { on(btn, 'click', function () { setOpen(false); }); });
    if (backdrop) { on(backdrop, 'click', function () { setOpen(false); }); }

    on(document, 'keydown', function (event) {
      if (!menu.classList.contains('is-open')) { return; }
      if (event.key === 'Escape') { setOpen(false); }
      if (event.key === 'Tab') { trapFocus(menu, event); }
    });

    /* Collapsible sub menus inside the drawer. */
    $$('[data-bb-submenu-toggle]', menu).forEach(function (btn) {
      var panel = document.getElementById(btn.getAttribute('aria-controls'));
      if (!panel) { return; }
      on(btn, 'click', function () {
        var expanded = btn.getAttribute('aria-expanded') === 'true';
        btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
        panel.classList.toggle('is-open', !expanded);
      });
    });

    /* Close automatically when the viewport grows back to desktop width. */
    var desktop = window.matchMedia('(min-width: 992px)');
    var handleChange = function (event) {
      if (event.matches && menu.classList.contains('is-open')) { setOpen(false); }
    };
    if (desktop.addEventListener) { desktop.addEventListener('change', handleChange); }
    else if (desktop.addListener) { desktop.addListener(handleChange); }
  }

  /* ===========================================================================
     06. SEARCH OVERLAY
     ======================================================================== */
  function initSearch() {
    var layer = $('[data-bb-search]');
    if (!layer) { return; }
    var openers = $$('[data-bb-search-open]');
    var closers = $$('[data-bb-search-close]');
    var field = $('input', layer);
    var lastFocused = null;

    var setOpen = function (state) {
      layer.classList.toggle('is-open', state);
      layer.setAttribute('aria-hidden', state ? 'false' : 'true');
      lockScroll(state);
      if (state) {
        lastFocused = document.activeElement;
        if (field) { window.setTimeout(function () { field.focus(); }, 120); }
      } else if (lastFocused) {
        lastFocused.focus();
      }
    };

    openers.forEach(function (btn) { on(btn, 'click', function () { setOpen(true); }); });
    closers.forEach(function (btn) { on(btn, 'click', function () { setOpen(false); }); });
    on(layer, 'click', function (event) { if (event.target === layer) { setOpen(false); } });
    on(document, 'keydown', function (event) {
      if (!layer.classList.contains('is-open')) { return; }
      if (event.key === 'Escape') { setOpen(false); }
      if (event.key === 'Tab') { trapFocus(layer, event); }
    });
  }

  /* ===========================================================================
     06b. FILM PLAYER
     ---------------------------------------------------------------------------
     Any [data-bb-video-open] trigger opens the overlay. The clip is paused and
     rewound on close so reopening starts from the top and nothing keeps playing
     behind a closed overlay.
     ======================================================================== */
  function initVideoPlayer() {
    var layer = $('[data-bb-video]');
    if (!layer) { return; }
    var openers = $$('[data-bb-video-open]');
    if (!openers.length) { return; }
    var closers = $$('[data-bb-video-close]', layer);
    var player = $('[data-bb-video-player]', layer);
    var lastFocused = null;

    var setOpen = function (state) {
      layer.classList.toggle('is-open', state);
      layer.setAttribute('aria-hidden', state ? 'false' : 'true');
      lockScroll(state);
      if (state) {
        lastFocused = document.activeElement;
        if (player) {
          /* play() rejects when a browser blocks unmuted autoplay; the visitor
             can still start it from the native controls, so swallow it. */
          var started = player.play();
          if (started && typeof started.catch === 'function') { started.catch(function () {}); }
        }
        window.setTimeout(function () {
          var close = $('[data-bb-video-close]', layer);
          if (close) { close.focus(); }
        }, 120);
      } else {
        if (player) {
          player.pause();
          player.currentTime = 0;
        }
        if (lastFocused) { lastFocused.focus(); }
      }
    };

    openers.forEach(function (btn) { on(btn, 'click', function () { setOpen(true); }); });
    closers.forEach(function (btn) { on(btn, 'click', function () { setOpen(false); }); });
    on(layer, 'click', function (event) { if (event.target === layer) { setOpen(false); } });
    on(document, 'keydown', function (event) {
      if (!layer.classList.contains('is-open')) { return; }
      if (event.key === 'Escape') { setOpen(false); }
      if (event.key === 'Tab') { trapFocus(layer, event); }
    });
  }

  /* ===========================================================================
     07. BACK TO TOP
     ======================================================================== */
  function initBackToTop() {
    var button = $('[data-bb-to-top]');
    if (!button) { return; }
    var ticking = false;
    var update = function () {
      button.classList.toggle('is-visible', window.scrollY > 600);
      ticking = false;
    };
    on(window, 'scroll', function () {
      if (!ticking) { window.requestAnimationFrame(update); ticking = true; }
    }, { passive: true });
    on(button, 'click', function () {
      window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
    });
    update();
  }

  /* ===========================================================================
     08. ACCORDION
     ---------------------------------------------------------------------------
     Height is animated from 0 to the measured content height and then released
     to auto, which keeps the transition smooth without locking the panel.
     ======================================================================== */
  function initAccordions() {
    $$('[data-bb-accordion]').forEach(function (accordion) {
      var single = accordion.getAttribute('data-bb-accordion') !== 'multiple';
      var items = $$('.bb-accordion__item', accordion);

      items.forEach(function (item) {
        var trigger = $('.bb-accordion__trigger', item);
        var panel = $('.bb-accordion__panel', item);
        if (!trigger || !panel) { return; }

        var isOpen = item.classList.contains('is-open');
        trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        panel.style.height = isOpen ? 'auto' : '0px';

        var setState = function (open) {
          item.classList.toggle('is-open', open);
          trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
          if (open) {
            panel.style.height = panel.scrollHeight + 'px';
            window.setTimeout(function () {
              if (item.classList.contains('is-open')) { panel.style.height = 'auto'; }
            }, 360);
          } else {
            panel.style.height = panel.scrollHeight + 'px';
            /* Force a reflow so the browser animates from the measured height. */
            void panel.offsetHeight;
            panel.style.height = '0px';
          }
        };

        on(trigger, 'click', function () {
          var open = !item.classList.contains('is-open');
          if (single && open) {
            items.forEach(function (other) {
              if (other === item || !other.classList.contains('is-open')) { return; }
              var otherTrigger = $('.bb-accordion__trigger', other);
              var otherPanel = $('.bb-accordion__panel', other);
              other.classList.remove('is-open');
              if (otherTrigger) { otherTrigger.setAttribute('aria-expanded', 'false'); }
              if (otherPanel) {
                otherPanel.style.height = otherPanel.scrollHeight + 'px';
                void otherPanel.offsetHeight;
                otherPanel.style.height = '0px';
              }
            });
          }
          setState(open);
        });
      });
    });
  }

  /* ===========================================================================
     09. TABS
     ======================================================================== */
  function initTabs() {
    $$('[data-bb-tabs]').forEach(function (group) {
      var triggers = $$('[role="tab"]', group);
      var panels = $$('[role="tabpanel"]', group);
      if (!triggers.length) { return; }

      var activate = function (index, focus) {
        triggers.forEach(function (trigger, i) {
          var selected = i === index;
          trigger.classList.toggle('is-active', selected);
          trigger.setAttribute('aria-selected', selected ? 'true' : 'false');
          trigger.setAttribute('tabindex', selected ? '0' : '-1');
        });
        panels.forEach(function (panel, i) {
          panel.classList.toggle('is-active', i === index);
          panel.hidden = i !== index;
        });
        if (focus) { triggers[index].focus(); }
      };

      triggers.forEach(function (trigger, index) {
        on(trigger, 'click', function () { activate(index, false); });
        on(trigger, 'keydown', function (event) {
          var next = null;
          if (event.key === 'ArrowRight') { next = (index + 1) % triggers.length; }
          if (event.key === 'ArrowLeft') { next = (index - 1 + triggers.length) % triggers.length; }
          if (event.key === 'Home') { next = 0; }
          if (event.key === 'End') { next = triggers.length - 1; }
          if (next !== null) { event.preventDefault(); activate(next, true); }
        });
      });
    });
  }

  /* ===========================================================================
     10. FILTER GRIDS
     ======================================================================== */
  function initFilters() {
    $$('[data-bb-filter-group]').forEach(function (group) {
      var targetSelector = group.getAttribute('data-bb-filter-target');
      var grid = targetSelector ? $(targetSelector) : null;
      if (!grid) { return; }
      var buttons = $$('.bb-filter', group);
      var items = $$('[data-bb-category]', grid);
      var live = $('[data-bb-filter-status]');

      buttons.forEach(function (button) {
        on(button, 'click', function () {
          var filter = button.getAttribute('data-bb-filter');
          buttons.forEach(function (other) {
            other.classList.toggle('is-active', other === button);
            other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
          });

          var shown = 0;
          items.forEach(function (item) {
            var categories = (item.getAttribute('data-bb-category') || '').split(/\s+/);
            var match = filter === 'all' || categories.indexOf(filter) !== -1;
            item.classList.toggle('is-hidden', !match);
            if (match) { shown++; }
          });

          if (live) {
            live.textContent = shown + (shown === 1 ? ' item shown' : ' items shown');
          }
          if (window.ScrollTrigger) { window.ScrollTrigger.refresh(); }
        });
      });
    });
  }

  /* ===========================================================================
     11. LIGHTBOX
     ======================================================================== */
  function initLightbox() {
    var box = $('[data-bb-lightbox]');
    if (!box) { return; }
    var image = $('[data-bb-lightbox-image]', box);
    var caption = $('[data-bb-lightbox-caption]', box);
    var counter = $('[data-bb-lightbox-counter]', box);
    var triggers = $$('[data-bb-lightbox-src]');
    if (!triggers.length || !image) { return; }

    var current = 0;
    var lastFocused = null;

    var render = function () {
      var trigger = triggers[current];
      image.setAttribute('src', trigger.getAttribute('data-bb-lightbox-src'));
      image.setAttribute('alt', trigger.getAttribute('data-bb-lightbox-alt') || '');
      if (caption) { caption.textContent = trigger.getAttribute('data-bb-lightbox-caption') || ''; }
      if (counter) { counter.textContent = (current + 1) + ' / ' + triggers.length; }
    };

    var setOpen = function (state) {
      box.classList.toggle('is-open', state);
      box.setAttribute('aria-hidden', state ? 'false' : 'true');
      lockScroll(state);
      if (state) {
        lastFocused = document.activeElement;
        var close = $('[data-bb-lightbox-close]', box);
        if (close) { close.focus(); }
      } else if (lastFocused) {
        lastFocused.focus();
      }
    };

    var step = function (delta) {
      current = (current + delta + triggers.length) % triggers.length;
      render();
    };

    triggers.forEach(function (trigger, index) {
      on(trigger, 'click', function (event) {
        event.preventDefault();
        current = index;
        render();
        setOpen(true);
      });
    });

    $$('[data-bb-lightbox-close]', box).forEach(function (btn) {
      on(btn, 'click', function () { setOpen(false); });
    });
    on($('[data-bb-lightbox-prev]', box), 'click', function () { step(-1); });
    on($('[data-bb-lightbox-next]', box), 'click', function () { step(1); });
    on(box, 'click', function (event) { if (event.target === box) { setOpen(false); } });

    on(document, 'keydown', function (event) {
      if (!box.classList.contains('is-open')) { return; }
      if (event.key === 'Escape') { setOpen(false); }
      if (event.key === 'ArrowLeft') { step(-1); }
      if (event.key === 'ArrowRight') { step(1); }
      if (event.key === 'Tab') { trapFocus(box, event); }
    });
  }

  /* ===========================================================================
     12. QUANTITY STEPPERS
     ======================================================================== */
  function initQuantity() {
    $$('[data-bb-qty]').forEach(function (widget) {
      var input = $('input', widget);
      if (!input) { return; }
      var min = parseInt(input.getAttribute('min') || '1', 10);
      var max = parseInt(input.getAttribute('max') || '99', 10);

      var change = function (delta) {
        var value = parseInt(input.value, 10);
        if (isNaN(value)) { value = min; }
        value = Math.min(max, Math.max(min, value + delta));
        input.value = value;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      };

      on($('[data-bb-qty-down]', widget), 'click', function () { change(-1); });
      on($('[data-bb-qty-up]', widget), 'click', function () { change(1); });
      on(input, 'change', function () {
        var value = parseInt(input.value, 10);
        if (isNaN(value) || value < min) { value = min; }
        if (value > max) { value = max; }
        input.value = value;
      });
    });
  }

  /* ===========================================================================
     13. STORE STATE - CART, WISHLIST, TOASTS
     ---------------------------------------------------------------------------
     A tiny localStorage backed demo store so the badge counters, the wishlist
     hearts and the toast feedback behave like a real shop. Replace this module
     with your own cart back end when integrating the template.
     ======================================================================== */
  var Store = {
    keys: { cart: 'babuka.cart', wishlist: 'babuka.wishlist' },

    read: function (key) {
      try {
        return JSON.parse(window.localStorage.getItem(this.keys[key]) || '[]');
      } catch (error) {
        return [];
      }
    },
    write: function (key, value) {
      try {
        window.localStorage.setItem(this.keys[key], JSON.stringify(value));
      } catch (error) { /* private mode - counters simply do not persist */ }
    },
    add: function (key, id) {
      var list = this.read(key);
      if (list.indexOf(id) === -1) { list.push(id); }
      this.write(key, list);
      return list;
    },
    toggle: function (key, id) {
      var list = this.read(key);
      var index = list.indexOf(id);
      if (index === -1) { list.push(id); } else { list.splice(index, 1); }
      this.write(key, list);
      return index === -1;
    },
    has: function (key, id) {
      return this.read(key).indexOf(id) !== -1;
    }
  };

  function toast(message, icon) {
    var host = $('[data-bb-toasts]');
    if (!host) { return; }
    var node = document.createElement('div');
    node.className = 'bb-toast';
    node.setAttribute('role', 'status');
    node.innerHTML = '<i class="bi ' + (icon || 'bi-check-circle-fill') + '" aria-hidden="true"></i><span></span>';
    $('span', node).textContent = message;
    host.appendChild(node);
    window.setTimeout(function () {
      node.classList.add('is-leaving');
      window.setTimeout(function () {
        if (node.parentNode) { node.parentNode.removeChild(node); }
      }, 400);
    }, 2600);
  }

  function updateBadges() {
    var cartCount = Store.read('cart').length;
    var wishCount = Store.read('wishlist').length;
    $$('[data-bb-cart-count]').forEach(function (node) { node.textContent = cartCount; });
    $$('[data-bb-wishlist-count]').forEach(function (node) { node.textContent = wishCount; });
  }

  function initStoreButtons() {
    /* Add to cart */
    $$('[data-bb-add-cart]').forEach(function (button) {
      on(button, 'click', function (event) {
        event.preventDefault();
        var id = button.getAttribute('data-bb-add-cart');
        var name = button.getAttribute('data-bb-name') || 'Item';
        Store.add('cart', id);
        updateBadges();
        toast(name + ' added to your order', 'bi-bag-check-fill');
      });
    });

    /* Wishlist toggle */
    $$('[data-bb-wishlist]').forEach(function (button) {
      var id = button.getAttribute('data-bb-wishlist');
      var name = button.getAttribute('data-bb-name') || 'Item';
      var icon = $('i', button);

      var paint = function () {
        var active = Store.has('wishlist', id);
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
        if (icon) {
          icon.classList.toggle('bi-heart-fill', active);
          icon.classList.toggle('bi-heart', !active);
        }
      };
      paint();

      on(button, 'click', function (event) {
        event.preventDefault();
        var added = Store.toggle('wishlist', id);
        paint();
        updateBadges();
        toast(added ? name + ' saved to wishlist' : name + ' removed from wishlist',
          added ? 'bi-heart-fill' : 'bi-heart');
      });
    });

    updateBadges();
  }

  /* ===========================================================================
     14. CART PAGE TOTALS & COUPON
     ======================================================================== */
  function initCartTotals() {
    var table = $('[data-bb-cart-table]');
    if (!table) { return; }

    var discount = 0;

    var recalc = function () {
      var subtotal = 0;
      $$('tr[data-bb-price]', table).forEach(function (row) {
        var price = parseFloat(row.getAttribute('data-bb-price')) || 0;
        var input = $('input[type="number"]', row);
        var qty = input ? (parseInt(input.value, 10) || 1) : 1;
        var line = price * qty;
        subtotal += line;
        var lineNode = $('[data-bb-line-total]', row);
        if (lineNode) { lineNode.textContent = money(line); }
      });

      var shippingInput = $('[data-bb-shipping]:checked');
      var shipping = shippingInput ? parseFloat(shippingInput.value) || 0 : 0;
      if (subtotal === 0) { shipping = 0; }
      var saved = subtotal * discount;
      var total = subtotal - saved + shipping;

      $$('[data-bb-cart-subtotal]').forEach(function (n) { n.textContent = money(subtotal); });
      $$('[data-bb-cart-shipping]').forEach(function (n) {
        n.textContent = shipping === 0 ? 'Free' : money(shipping);
      });
      $$('[data-bb-cart-total]').forEach(function (n) { n.textContent = money(total); });

      var discountRow = $('[data-bb-discount-row]');
      if (discountRow) {
        discountRow.hidden = saved <= 0;
        var value = $('[data-bb-cart-discount]', discountRow);
        if (value) { value.textContent = '-' + money(saved); }
      }

      var empty = $('[data-bb-cart-empty]');
      var filled = $('[data-bb-cart-filled]');
      var rows = $$('tr[data-bb-price]', table).length;
      if (empty && filled) {
        empty.hidden = rows > 0;
        filled.hidden = rows === 0;
      }
    };

    $$('input[type="number"]', table).forEach(function (input) {
      on(input, 'change', recalc);
      on(input, 'input', recalc);
    });
    $$('[data-bb-shipping]').forEach(function (input) { on(input, 'change', recalc); });

    /* Remove a line item */
    $$('[data-bb-remove-row]', table).forEach(function (button) {
      on(button, 'click', function () {
        var row = button.closest('tr');
        if (!row) { return; }
        var name = row.getAttribute('data-bb-name') || 'Item';
        row.parentNode.removeChild(row);
        recalc();
        toast(name + ' removed from your order', 'bi-trash3');
      });
    });

    /* Demo coupon - BABUKA10 takes 10% off the food subtotal. */
    var couponForm = $('[data-bb-coupon]');
    if (couponForm) {
      on(couponForm, 'submit', function (event) {
        event.preventDefault();
        var input = $('input', couponForm);
        var feedback = $('[data-bb-coupon-message]');
        var code = (input.value || '').trim().toUpperCase();
        if (code === 'BABUKA10') {
          discount = 0.1;
          if (feedback) {
            feedback.textContent = 'Coupon BABUKA10 applied - 10% off your food subtotal.';
            feedback.classList.add('is-visible');
          }
          toast('Coupon applied. Enjoy 10% off.', 'bi-ticket-perforated-fill');
        } else {
          discount = 0;
          if (feedback) {
            feedback.textContent = 'That coupon code is not valid. Try BABUKA10 for the demo.';
            feedback.classList.add('is-visible');
          }
        }
        recalc();
      });
    }

    recalc();
  }

  /* ===========================================================================
     15. PRODUCT DETAIL GALLERY
     ======================================================================== */
  function initProductGallery() {
    var gallery = $('[data-bb-product-gallery]');
    if (!gallery) { return; }
    var main = $('[data-bb-product-main]', gallery);
    var thumbs = $$('[data-bb-product-thumb]', gallery);
    if (!main || !thumbs.length) { return; }

    thumbs.forEach(function (thumb) {
      on(thumb, 'click', function () {
        thumbs.forEach(function (other) {
          other.classList.toggle('is-active', other === thumb);
          other.setAttribute('aria-selected', other === thumb ? 'true' : 'false');
        });
        var source = thumb.getAttribute('data-bb-product-thumb');
        var alt = thumb.getAttribute('data-bb-product-alt') || main.getAttribute('alt');
        main.setAttribute('src', source);
        main.setAttribute('alt', alt);
      });
    });
  }

  /* ===========================================================================
     16. FORM VALIDATION & DEMO SUBMIT
     ---------------------------------------------------------------------------
     The template ships without a back end. Forms are validated in the browser
     and then show a success message so the interaction feels complete.
     ======================================================================== */
  function initForms() {
    $$('[data-bb-form]').forEach(function (form) {
      var alertBox = $('[data-bb-form-alert]', form);

      var validateField = function (field) {
        var valid = field.checkValidity();
        field.classList.toggle('is-invalid', !valid);
        field.classList.toggle('is-valid', valid && field.value.trim() !== '');
        return valid;
      };

      $$('input, select, textarea', form).forEach(function (field) {
        on(field, 'blur', function () { validateField(field); });
        on(field, 'input', function () {
          if (field.classList.contains('is-invalid')) { validateField(field); }
        });
      });

      on(form, 'submit', function (event) {
        event.preventDefault();
        var fields = $$('input, select, textarea', form);
        var firstInvalid = null;

        fields.forEach(function (field) {
          if (!validateField(field) && !firstInvalid) { firstInvalid = field; }
        });

        if (firstInvalid) {
          firstInvalid.focus();
          return;
        }

        var button = $('button[type="submit"]', form);
        if (button) { button.classList.add('is-loading'); }

        /* Simulated network round trip. */
        window.setTimeout(function () {
          if (button) { button.classList.remove('is-loading'); }
          if (alertBox) {
            alertBox.classList.add('is-visible');
            alertBox.setAttribute('role', 'status');
          }
          toast(form.getAttribute('data-bb-form-message') || 'Thank you, we will be in touch shortly.',
            'bi-check-circle-fill');
          form.reset();
          fields.forEach(function (field) { field.classList.remove('is-valid', 'is-invalid'); });
        }, 900);
      });
    });
  }

  /* ===========================================================================
     17. COUNTDOWN TIMER
     ======================================================================== */
  function initCountdown() {
    $$('[data-bb-countdown]').forEach(function (widget) {
      /* Hours from now - keeps the demo offer permanently live. */
      var hours = parseFloat(widget.getAttribute('data-bb-countdown')) || 24;
      var deadline = Date.now() + hours * 60 * 60 * 1000;

      var nodes = {
        hours: $('[data-bb-unit="hours"]', widget),
        minutes: $('[data-bb-unit="minutes"]', widget),
        seconds: $('[data-bb-unit="seconds"]', widget)
      };

      var pad = function (value) { return (value < 10 ? '0' : '') + value; };

      var tick = function () {
        var diff = Math.max(0, deadline - Date.now());
        var totalSeconds = Math.floor(diff / 1000);
        if (nodes.hours) { nodes.hours.textContent = pad(Math.floor(totalSeconds / 3600)); }
        if (nodes.minutes) { nodes.minutes.textContent = pad(Math.floor((totalSeconds % 3600) / 60)); }
        if (nodes.seconds) { nodes.seconds.textContent = pad(totalSeconds % 60); }
      };

      tick();
      window.setInterval(tick, 1000);
    });
  }

  /* ===========================================================================
     18. SLIDERS - SWIPER PRESETS
     ---------------------------------------------------------------------------
     Add data-bb-slider="preset" to a .swiper element. Optional per instance
     overrides go in data-bb-slider-options as JSON.
     ======================================================================== */
  var SLIDER_PRESETS = {
    dishes: {
      slidesPerView: 1,
      spaceBetween: 24,
      breakpoints: {
        576: { slidesPerView: 2 },
        992: { slidesPerView: 3 },
        1200: { slidesPerView: 4 }
      }
    },
    products: {
      slidesPerView: 1,
      spaceBetween: 24,
      breakpoints: {
        576: { slidesPerView: 2 },
        992: { slidesPerView: 3 },
        1400: { slidesPerView: 4 }
      }
    },
    chefs: {
      slidesPerView: 1,
      spaceBetween: 28,
      breakpoints: {
        576: { slidesPerView: 2 },
        992: { slidesPerView: 3 },
        1200: { slidesPerView: 4 }
      }
    },
    testimonials: {
      slidesPerView: 1,
      spaceBetween: 24,
      breakpoints: {
        768: { slidesPerView: 2 },
        1200: { slidesPerView: 3 }
      }
    },
    gallery: {
      slidesPerView: 1.15,
      spaceBetween: 16,
      breakpoints: {
        576: { slidesPerView: 2.2 },
        992: { slidesPerView: 3.2 },
        1400: { slidesPerView: 4.2 }
      }
    },
    categories: {
      slidesPerView: 2,
      spaceBetween: 16,
      breakpoints: {
        576: { slidesPerView: 3 },
        768: { slidesPerView: 4 },
        1200: { slidesPerView: 6 }
      }
    },
    quotes: {
      slidesPerView: 1,
      spaceBetween: 32,
      effect: 'fade',
      fadeEffect: { crossFade: true }
    }
  };

  function initSliders() {
    if (typeof window.Swiper === 'undefined') { return; }

    $$('[data-bb-slider]').forEach(function (element) {
      var presetName = element.getAttribute('data-bb-slider');
      var preset = SLIDER_PRESETS[presetName] || {};
      var options = JSON.parse(JSON.stringify(preset));

      /* Shared defaults for every Babuka slider. */
      options.speed = options.speed || 650;
      options.grabCursor = true;
      options.a11y = { enabled: true };
      options.keyboard = { enabled: true, onlyInViewport: true };
      options.watchSlidesProgress = true;

      var wrapper = element.closest('[data-bb-slider-scope]') || element.parentNode;
      var next = wrapper ? $('[data-bb-slider-next]', wrapper) : null;
      var prev = wrapper ? $('[data-bb-slider-prev]', wrapper) : null;
      var pagination = wrapper ? $('[data-bb-slider-pagination]', wrapper) : null;

      if (next && prev) { options.navigation = { nextEl: next, prevEl: prev }; }
      if (pagination) { options.pagination = { el: pagination, clickable: true }; }

      if (element.hasAttribute('data-bb-slider-autoplay') && !prefersReducedMotion) {
        options.autoplay = {
          delay: parseInt(element.getAttribute('data-bb-slider-autoplay'), 10) || 4500,
          disableOnInteraction: false,
          pauseOnMouseEnter: true
        };
        options.loop = true;
      }

      var raw = element.getAttribute('data-bb-slider-options');
      if (raw) {
        try {
          var overrides = JSON.parse(raw);
          Object.keys(overrides).forEach(function (key) { options[key] = overrides[key]; });
        } catch (error) {
          window.console && console.warn('Babuka: invalid slider options JSON', error);
        }
      }

      new window.Swiper(element, options);
    });
  }

  /* ===========================================================================
     19. GSAP ANIMATIONS
     ---------------------------------------------------------------------------
     Animation language
     - Reveals move 34px and fade in over 0.9s with a power3 ease.
     - Groups stagger their children by 0.09s.
     - Only transform and opacity are animated, so nothing reflows.
     - Everything is skipped when the visitor prefers reduced motion.
     ======================================================================== */
  function initAnimations() {
    var hasGsap = typeof window.gsap !== 'undefined';

    /* Without GSAP or with reduced motion the pre-hidden elements must be made
       visible again - content is never allowed to stay invisible - and every
       counter jumps straight to its final value instead of counting up. */
    if (!hasGsap || prefersReducedMotion) {
      document.documentElement.classList.remove('bb-anim-ready');
      $$('[data-bb-counter]').forEach(function (element) {
        var target = parseFloat(element.getAttribute('data-bb-counter')) || 0;
        var decimals = parseInt(element.getAttribute('data-bb-decimals') || '0', 10);
        element.textContent = countValue(target, decimals);
      });
      return;
    }

    var gsap = window.gsap;
    if (window.ScrollTrigger) { gsap.registerPlugin(window.ScrollTrigger); }

    var FROM = {
      up: { y: 34, opacity: 0 },
      down: { y: -30, opacity: 0 },
      left: { x: -40, opacity: 0 },
      right: { x: 40, opacity: 0 },
      fade: { opacity: 0 },
      scale: { scale: 0.94, opacity: 0 },
      clip: { clipPath: 'inset(0 0 100% 0)', opacity: 1 }
    };

    var toFor = function (name) {
      if (name === 'clip') { return { clipPath: 'inset(0 0 0% 0)', opacity: 1 }; }
      return { x: 0, y: 0, scale: 1, opacity: 1 };
    };

    /* -- 19.1 Hero entrance ------------------------------------------------ */
    var hero = $('[data-bb-hero-anim]');
    if (hero) {
      var timeline = gsap.timeline({ defaults: { ease: 'power3.out' } });
      var pieces = $$('[data-bb-hero-item]', hero);

      timeline.from(pieces, {
        y: 40,
        opacity: 0,
        duration: 0.95,
        stagger: 0.12
      });

      var heroMedia = $('[data-bb-hero-media]', hero);
      if (heroMedia) {
        timeline.from(heroMedia, {
          scale: 1.08,
          opacity: 0,
          duration: 1.2,
          ease: 'power2.out'
        }, 0.15);
      }

      var heroFloats = $$('[data-bb-hero-float]', hero);
      if (heroFloats.length) {
        timeline.from(heroFloats, {
          y: 26,
          opacity: 0,
          duration: 0.7,
          stagger: 0.14
        }, '-=0.5');
      }
    }

    /* -- 19.2 Scroll reveals ---------------------------------------------- */
    if (window.ScrollTrigger) {
      $$('[data-bb-anim]').forEach(function (element) {
        /* Elements inside a group are handled by the group tween below. */
        if (element.closest('[data-bb-anim-group]') &&
            element.parentNode.closest('[data-bb-anim-group]')) { return; }

        var name = element.getAttribute('data-bb-anim') || 'up';
        var delay = parseFloat(element.getAttribute('data-bb-delay')) || 0;

        gsap.fromTo(element, FROM[name] || FROM.up, {
          x: 0, y: 0, scale: 1, opacity: 1,
          clipPath: name === 'clip' ? 'inset(0 0 0% 0)' : undefined,
          duration: name === 'clip' ? 1.1 : 0.9,
          delay: delay,
          ease: 'power3.out',
          scrollTrigger: {
            trigger: element,
            start: 'top 88%',
            toggleActions: 'play none none none'
          }
        });
      });

      /* -- 19.3 Staggered groups ------------------------------------------ */
      $$('[data-bb-anim-group]').forEach(function (group) {
        var children = $$('[data-bb-anim]', group).filter(function (child) {
          return child.parentNode.closest('[data-bb-anim-group]') === group;
        });
        if (!children.length) { return; }

        var name = group.getAttribute('data-bb-anim-group') || 'up';
        gsap.fromTo(children, FROM[name] || FROM.up, Object.assign(toFor(name), {
          duration: 0.85,
          ease: 'power3.out',
          stagger: 0.09,
          scrollTrigger: {
            trigger: group,
            start: 'top 85%',
            toggleActions: 'play none none none'
          }
        }));
      });

      /* -- 19.4 Parallax --------------------------------------------------- */
      $$('[data-bb-parallax]').forEach(function (element) {
        var strength = parseFloat(element.getAttribute('data-bb-parallax')) || 0.12;
        gsap.to(element, {
          yPercent: strength * 100,
          ease: 'none',
          scrollTrigger: {
            trigger: element.parentNode,
            start: 'top bottom',
            end: 'bottom top',
            scrub: true
          }
        });
      });

      /* -- 19.5 Counters --------------------------------------------------- */
      $$('[data-bb-counter]').forEach(function (element) {
        var target = parseFloat(element.getAttribute('data-bb-counter')) || 0;
        var decimals = parseInt(element.getAttribute('data-bb-decimals') || '0', 10);
        var counter = { value: 0 };

        gsap.to(counter, {
          value: target,
          duration: 2,
          ease: 'power2.out',
          scrollTrigger: { trigger: element, start: 'top 90%', once: true },
          onUpdate: function () {
            element.textContent = countValue(counter.value, decimals);
          }
        });
      });

      /* -- 19.6 Section headings word reveal ------------------------------ */
      $$('[data-bb-split]').forEach(function (heading) {
        var words = heading.textContent.trim().split(/\s+/);
        heading.innerHTML = words.map(function (word) {
          return '<span class="bb-word"><span>' + word + '</span></span>';
        }).join(' ');
        gsap.set($$('.bb-word', heading), { display: 'inline-block', overflow: 'hidden', verticalAlign: 'bottom' });

        gsap.from($$('.bb-word > span', heading), {
          yPercent: 110,
          display: 'inline-block',
          duration: 0.9,
          ease: 'power3.out',
          stagger: 0.045,
          scrollTrigger: { trigger: heading, start: 'top 88%', once: true }
        });
      });
    }
  }

  /* ===========================================================================
     20. BOOT
     ======================================================================== */
  function boot() {
    initPreloader();
    initStickyHeader();
    initDesktopNav();
    initMobileMenu();
    initSearch();
    initVideoPlayer();
    initBackToTop();
    initAccordions();
    initTabs();
    initFilters();
    initLightbox();
    initQuantity();
    initStoreButtons();
    initCartTotals();
    initProductGallery();
    initForms();
    initCountdown();
    initSliders();
    initAnimations();

    /* Update the copyright year wherever it is printed. */
    $$('[data-bb-year]').forEach(function (node) {
      node.textContent = new Date().getFullYear();
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
