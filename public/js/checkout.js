(function () {
    var dialog = document.getElementById('checkout-dialog');
    var openBtn = document.getElementById('checkout-open');
    var closeBtn = document.getElementById('checkout-close');
    var changeBtn = document.getElementById('checkout-change');
    var summary = document.getElementById('delivery-summary');
    var detail = document.getElementById('delivery-detail');
    if (!dialog || !openBtn) return;

    // Hidden fields cannot take focus, and a required field inside a hidden
    // block makes the browser refuse to submit at all ("not focusable"), so
    // required is only ever set on the contact field while it is on screen.
    function firstVisibleField() {
        var fields = dialog.querySelectorAll('input, textarea');
        for (var i = 0; i < fields.length; i++) {
            if (fields[i].offsetParent !== null) return fields[i];
        }
        return null;
    }

    function open() {
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
        var first = firstVisibleField();
        if (first) first.focus();
    }

    function close() {
        if (typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    }

    openBtn.addEventListener('click', open);
    if (closeBtn) closeBtn.addEventListener('click', close);
    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) close();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && dialog.open) close();
    });

    // Swap the saved-address summary for the editable fields.
    if (changeBtn && detail) {
        changeBtn.addEventListener('click', function () {
            detail.removeAttribute('hidden');
            if (summary) summary.setAttribute('hidden', '');
            changeBtn.setAttribute('aria-expanded', 'true');
            var contact = document.getElementById('co_contact');
            if (contact) contact.required = true;
            var first = firstVisibleField();
            if (first) first.focus();
        });
    }
})();

// Reopen the dialog if server-side validation errors came back, so the customer
// sees why the order was refused instead of a silently unchanged cart.
(function () {
    var dialog = document.getElementById('checkout-dialog');
    if (!dialog) return;
    if (document.querySelector('.checkout-dialog .flash-error')) {
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', '');
    }
})();
