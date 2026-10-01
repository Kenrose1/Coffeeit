// Coffeeit nav: hamburger toggle + user dropdown, no scroll listeners.
(function () {
  var nav = document.querySelector('.site-nav');
  if (!nav) return;

  // Hamburger toggle
  var toggle = nav.querySelector('.nav-toggle');
  var menu = nav.querySelector('#primary-menu');
  if (!toggle || !menu) return;

  function setOpen(open) {
    nav.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Menu');
  }

  toggle.addEventListener('click', function () {
    setOpen(!nav.classList.contains('open'));
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') setOpen(false);
  });

  menu.addEventListener('click', function (event) {
    if (event.target.closest('a')) setOpen(false);
  });

  // User dropdown
  var dd = nav.querySelector('[data-dropdown]');
  if (dd) {
    var btn = dd.querySelector('button');
    function setDropdown(open) {
      dd.classList.toggle('open', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      setDropdown(!dd.classList.contains('open'));
    });
    document.addEventListener('click', function () {
      setDropdown(false);
    });
    dd.querySelector('.dropdown-menu').addEventListener('click', function (e) {
      e.stopPropagation();
    });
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
