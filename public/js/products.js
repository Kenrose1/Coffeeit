// Coffeeit catalog: roast filter and search both narrow the same card set.
(function () {
  var grid = document.getElementById('catalog_grid');
  if (!grid) return;

  var input = document.getElementById('search_input');
  var button = document.getElementById('search_btn');
  var filters = document.getElementById('roast_filters');
  var count = document.getElementById('catalog_count');
  var empty = document.getElementById('catalog_empty');
  var reset = document.getElementById('catalog_reset');

  var cards = Array.prototype.slice.call(grid.querySelectorAll('.product-card'));
  var total = cards.length;
  var chips = filters
    ? Array.prototype.slice.call(filters.querySelectorAll('.roast-chip'))
    : [];
  var roast = 'all';

  function apply() {
    var term = input ? input.value.trim().toLowerCase() : '';
    var shown = 0;

    cards.forEach(function (card) {
      var roastOk = roast === 'all' || card.getAttribute('data-roast') === roast;
      var haystack = card.getAttribute('data-search') || '';
      var textOk = term === '' || haystack.indexOf(term) !== -1;
      var visible = roastOk && textOk;

      card.hidden = !visible;
      if (visible) shown++;
    });

    // The chip row already states the total, so this line only earns its space
    // once a filter or search has actually narrowed the grid. It is
    // aria-hidden because a screen reader already gets this from the chip
    // counts and the active chip's aria-pressed state.
    if (count) {
      if (roast !== 'all' || term !== '') {
        count.textContent = 'Showing ' + shown + ' of ' + total + ' products';
        count.hidden = false;
      } else {
        count.textContent = '';
        count.hidden = true;
      }
    }
    if (empty) {
      empty.hidden = shown !== 0;
    }
  }

  // Single place that sets the active roast and syncs the chips, so the chip
  // clicks and the empty-state reset button cannot drift apart.
  function setRoast(value) {
    roast = value;

    chips.forEach(function (chip) {
      var active = chip.getAttribute('data-roast') === value;
      chip.classList.toggle('is-active', active);
      chip.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    apply();
  }

  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      setRoast(chip.getAttribute('data-roast'));
    });
  });

  if (input) {
    // Filtering as you type is the useful behaviour for a catalog this size;
    // the button and Enter are kept so the control still works by keyboard.
    input.addEventListener('input', apply);
    input.addEventListener('keydown', function (event) {
      if (event.key === 'Enter') {
        event.preventDefault();
        apply();
      }
    });
  }

  if (button) {
    button.addEventListener('click', apply);
  }

  if (reset) {
    // Clearing input.value programmatically does not fire an `input` event,
    // so apply() runs once via setRoast rather than twice.
    reset.addEventListener('click', function () {
      if (input) input.value = '';
      setRoast('all');
    });
  }

  // Set the idle state from script rather than trusting the markup's `hidden`
  // attribute, so the two cannot drift apart.
  apply();
})();
