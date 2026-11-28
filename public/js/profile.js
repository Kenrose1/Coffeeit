// Coffeeit profile: quiet scroll-entry reveals + inline avatar auto-submit.
(function () {
  window.__profileRevealReady = true;

  var reduce = window.matchMedia
    ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
    : false;

  var reveals = Array.prototype.slice.call(document.querySelectorAll('[data-reveal]'));

  // Content must never depend on JS to be visible: the .js class gating the
  // hidden state is added by an inline head script, and reduced-motion or
  // missing-observer fallbacks resolve everything to visible immediately.
  if (reduce || !('IntersectionObserver' in window)) {
    reveals.forEach(function (el) {
      el.classList.add('is-visible');
    });
  } else {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });

    reveals.forEach(function (el) {
      observer.observe(el);
    });
  }

  // Selecting a photo submits its form right away; the Upload button remains
  // as the no-JS fallback path.
  var input = document.getElementById('edit_avatar');
  if (input) {
    input.addEventListener('change', function () {
      if (input.files && input.files.length > 0 && input.form) {
        input.form.submit();
      }
    });
  }
})();
