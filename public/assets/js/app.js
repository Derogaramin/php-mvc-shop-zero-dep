// Bazarche — minimal storefront JS (no framework, no external deps)
(function () {
    'use strict';

    // Quantity selectors in cart
    document.querySelectorAll('.qty-input').forEach(function (input) {
        input.addEventListener('change', function () {
            var id = this.getAttribute('data-product-id');
            var qty = parseInt(this.value, 10) || 0;
            // Submit the form via the hidden button
            var form = this.closest('form');
            if (form) {
                form.submit();
            }
        });
    });

    // Search box auto-submit on enter
    var searchBar = document.querySelector('.search-bar input');
    if (searchBar) {
        searchBar.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                window.location.href = '/search?q=' + encodeURIComponent(this.value);
            }
        });
    }

    // Confirm before delete actions
    document.querySelectorAll('[data-confirm]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!confirm(this.getAttribute('data-confirm'))) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    });

    // Auto-dismiss flash messages after 6s
    setTimeout(function () {
        document.querySelectorAll('.flash').forEach(function (el) {
            el.style.transition = 'opacity 0.4s';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 500);
        });
    }, 6000);
})();
