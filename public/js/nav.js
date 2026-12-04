// Coffeeit nav: hamburger toggle + dropdowns, no scroll listeners.
(function () {
  var nav = document.querySelector('.site-nav');
  var root = nav || document;

  // Storefront hamburger. Admin pages have no site nav, only a bell
  // dropdown, so this block is skipped there rather than exiting early.
  var toggle = nav ? nav.querySelector('.nav-toggle') : null;
  var menu = nav ? nav.querySelector('#primary-menu') : null;

  function setOpen(open) {
    if (!nav || !toggle) return;
    nav.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Menu');
  }

  if (toggle && menu) {
    toggle.addEventListener('click', function () {
      setOpen(!nav.classList.contains('open'));
    });
  }

  // Dropdowns: the storefront account menu, the storefront notification
  // bell, and the admin notification bell share one handler. Opening one
  // closes the others so two panels never stack over the page.
  var dropdowns = Array.prototype.slice.call(root.querySelectorAll('[data-dropdown]'));

  function closeAllDropdowns() {
    var hadOpen = dropdowns.some(function (dd) {
      return dd.classList.contains('open');
    });

    dropdowns.forEach(function (dd) {
      dd.classList.remove('open');
      var ddButton = dd.querySelector('button');
      if (ddButton) ddButton.setAttribute('aria-expanded', 'false');
    });

    // The bell poll defers list rewrites while its dropdown is open. This
    // event tells it the menu has closed and a pending update can land.
    if (hadOpen) {
      document.dispatchEvent(new CustomEvent('coffeeit:dropdowns-closed'));
    }
  }

  dropdowns.forEach(function (dd) {
    var ddButton = dd.querySelector('button');
    if (!ddButton) return;

    ddButton.addEventListener('click', function (e) {
      e.stopPropagation();
      var shouldOpen = !dd.classList.contains('open');
      closeAllDropdowns();
      dd.classList.toggle('open', shouldOpen);
      ddButton.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
    });

    var panel = dd.querySelector('.dropdown-menu, .notification-menu');
    if (panel) {
      panel.addEventListener('click', function (e) {
        e.stopPropagation();
      });
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      setOpen(false);
      closeAllDropdowns();
    }
  });

  if (menu) {
    menu.addEventListener('click', function (event) {
      if (event.target.closest('a')) setOpen(false);
    });
  }

  document.addEventListener('click', closeAllDropdowns);
})();

// Notification polling: the bell checks for new alerts every 20 seconds and
// updates itself without a page reload. Requests pause while the tab is
// hidden, and the list is only rewritten when the server state changed.
(function () {
  var POLL_MS = 20000;
  var wrappers = document.querySelectorAll('.notification-dropdown[data-notification-scope]');

  Array.prototype.forEach.call(wrappers, setupBell);

  function setupBell(wrapper) {
    var scope = wrapper.getAttribute('data-notification-scope') || 'storefront';
    var button = wrapper.querySelector('.notification-bell');
    var menu = wrapper.querySelector('.notification-menu');

    if (!button || !menu) return;

    var active = true;
    var busy = false;
    var pending = null;
    var timer = setInterval(poll, POLL_MS);

    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'visible') poll();
    });

    document.addEventListener('coffeeit:dropdowns-closed', function () {
      if (pending && !wrapper.classList.contains('open')) applyData(pending);
    });

    window.addEventListener('pagehide', function () {
      active = false;
      clearInterval(timer);
    });

    // One immediate check catches changes made in another tab since this
    // page was rendered. Later checks run every 20 seconds.
    poll();

    function poll() {
      if (!active || busy || document.visibilityState === 'hidden') return;

      busy = true;

      fetch('/notifications/poll?scope=' + encodeURIComponent(scope), {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
        .then(function (response) {
          if (response.status === 401 || response.status === 403) {
            // The session no longer supports this scope. Stop quietly; the
            // next full page load will render the correct state.
            active = false;
            clearInterval(timer);
            return null;
          }

          if (!response.ok) return null;

          return response.json();
        })
        .then(function (data) {
          busy = false;
          if (data) accept(data);
        })
        .catch(function () {
          // Network blips are not worth a visible error. The interval will
          // try again, and the last server-rendered state remains valid.
          busy = false;
        });
    }

    function accept(data) {
      if (
        data.scope !== scope
        || typeof data.unread !== 'number'
        || typeof data.signature !== 'string'
        || typeof data.csrfName !== 'string'
        || typeof data.csrfHash !== 'string'
        || !Array.isArray(data.items)
      ) {
        return;
      }

      if (typeof data.csrfName === 'string' && typeof data.csrfHash === 'string') {
        updateTokens(data.csrfName, data.csrfHash);
      }

      updateBadge(data.unread);

      if (data.signature === wrapper.getAttribute('data-notification-signature')) {
        return;
      }

      // Never rebuild the list underneath an open menu. The badge still
      // updates, and the list lands as soon as the dropdown closes.
      if (wrapper.classList.contains('open')) {
        pending = data;
        return;
      }

      applyData(data);
    }

    function applyData(data) {
      rebuildMenu(data);
      wrapper.setAttribute('data-notification-signature', data.signature);
      pending = null;
    }

    function updateTokens(name, hash) {
      wrapper.setAttribute('data-csrf-name', name);
      wrapper.setAttribute('data-csrf-token', hash);

      var fields = wrapper.querySelectorAll('input[type="hidden"]');
      Array.prototype.forEach.call(fields, function (field) {
        if (field.name === name) field.value = hash;
      });
    }

    function updateBadge(unread) {
      var count = button.querySelector('.notification-count');

      if (unread > 0) {
        if (!count) {
          count = document.createElement('span');
          count.className = 'notification-count';
          count.setAttribute('aria-hidden', 'true');
          button.appendChild(count);
        }
        count.textContent = String(Math.min(unread, 99));
      } else if (count) {
        count.remove();
      }

      button.setAttribute(
        'aria-label',
        'Notifications' + (unread > 0 ? ', ' + unread + ' unread' : '')
      );
    }

    function rebuildMenu(data) {
      var head = menu.querySelector('.notification-menu-head');
      var unread = data.unread;
      var markAll = head ? head.querySelector('form') : null;

      if (head) {
        if (unread > 0) {
          if (!markAll) {
            markAll = document.createElement('form');
            markAll.method = 'post';
            markAll.action = '/notifications/read-all';
            head.appendChild(markAll);
          }

          setHidden(markAll, 'scope', scope);
          setHidden(markAll, data.csrfName, data.csrfHash);

          var markAllButton = markAll.querySelector('button');
          if (!markAllButton) {
            markAllButton = document.createElement('button');
            markAllButton.type = 'submit';
            markAllButton.className = 'notification-read-all';
            markAll.appendChild(markAllButton);
          }
          markAllButton.textContent = 'Mark all read';
        } else if (markAll) {
          markAll.remove();
        }
      }

      var list = menu.querySelector('.notification-list');
      if (list) list.remove();

      var empty = menu.querySelector('.notification-empty');
      if (empty) empty.remove();

      if (data.items.length === 0) {
        empty = document.createElement('p');
        empty.className = 'notification-empty';
        empty.textContent = "You're all caught up.";
        menu.appendChild(empty);
        return;
      }

      list = document.createElement('ul');
      list.className = 'notification-list';

      data.items.forEach(function (item) {
        var row = document.createElement('li');
        row.className = 'notification-item ' + (item.read ? 'is-read' : 'is-unread');

        var form = document.createElement('form');
        form.method = 'post';
        form.action = '/notifications/open';
        setHidden(form, 'id', String(item.id));
        setHidden(form, 'scope', scope);
        setHidden(form, data.csrfName, data.csrfHash);

        var link = document.createElement('button');
        link.type = 'submit';
        link.className = 'notification-link';

        appendSpan(link, 'notification-title', item.title);
        appendSpan(link, 'notification-body', item.body);
        appendSpan(link, 'notification-time', item.time);

        form.appendChild(link);
        row.appendChild(form);
        list.appendChild(row);
      });

      menu.appendChild(list);
    }

    function setHidden(form, name, value) {
      var field = form.querySelector('input[name="' + name + '"]');
      if (!field) {
        field = document.createElement('input');
        field.type = 'hidden';
        field.name = name;
        form.appendChild(field);
      }
      field.value = value;
    }

    function appendSpan(parent, className, text) {
      var span = document.createElement('span');
      span.className = className;
      span.textContent = text;
      parent.appendChild(span);
    }
  }
})();

// Flash success toast: entrance, show 3s, then fade and remove
(function () {
  var flash = document.querySelector('.flash-success');
  if (!flash) return;
  requestAnimationFrame(function () {
    requestAnimationFrame(function () {
      flash.classList.add('flash-show');
    });
  });
  setTimeout(function () {
    flash.classList.remove('flash-show');
    flash.classList.add('flash-hide');
    setTimeout(function () {
      flash.remove();
    }, 400);
  }, 3000);
})();

// Password visibility toggle (login + signup, single static eye icon)
(function () {
  document.querySelectorAll('.password-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.closest('.password-wrap').querySelector('input');
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    });
  });
})();

// Confirm destructive admin actions (retire, permanent delete)
(function () {
  document.addEventListener('click', function (event) {
    var trigger = event.target.closest('[data-confirm]');
    if (trigger && !window.confirm(trigger.dataset.confirm)) {
      event.preventDefault();
    }
  });
})();
