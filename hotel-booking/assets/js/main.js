/* =====================================================================
   StayEase Hotels - client side behaviour
   Progressive enhancement only: every rule enforced here is also
   validated again on the server in PHP.
   ===================================================================== */

(function () {
    'use strict';

    /**
     * Returns a yyyy-mm-dd string for the given date.
     */
    function toISO(date) {
        return date.toISOString().split('T')[0];
    }

    /**
     * Keeps a check-in / check-out pair sensible:
     *  - check-in cannot be before today
     *  - check-out is always at least one day after check-in
     */
    function wireDatePair(checkIn, checkOut) {
        if (!checkIn || !checkOut) {
            return;
        }

        var today = toISO(new Date());
        checkIn.min = today;

        function syncCheckOut() {
            if (!checkIn.value) {
                return;
            }

            var next = new Date(checkIn.value);
            next.setDate(next.getDate() + 1);
            var nextISO = toISO(next);

            checkOut.min = nextISO;

            if (!checkOut.value || checkOut.value <= checkIn.value) {
                checkOut.value = nextISO;
            }
        }

        checkIn.addEventListener('change', syncCheckOut);
        syncCheckOut();
    }

    /**
     * Live total for the booking form: nights x price per night.
     */
    function wireBookingTotal() {
        var form = document.querySelector('[data-booking-form]');

        if (!form) {
            return;
        }

        var price = parseFloat(form.dataset.price || '0');
        var symbol = form.dataset.currency || '';
        var checkIn = form.querySelector('[name="check_in"]');
        var checkOut = form.querySelector('[name="check_out"]');
        var nightsOut = form.querySelector('[data-nights]');
        var totalOut = form.querySelector('[data-total]');

        function recalc() {
            if (!checkIn.value || !checkOut.value) {
                return;
            }

            var start = new Date(checkIn.value);
            var end = new Date(checkOut.value);
            var nights = Math.round((end - start) / 86400000);

            if (nights < 1) {
                nights = 0;
            }

            if (nightsOut) {
                nightsOut.textContent = String(nights);
            }

            if (totalOut) {
                totalOut.textContent = symbol + (nights * price).toFixed(2);
            }
        }

        checkIn.addEventListener('change', recalc);
        checkOut.addEventListener('change', recalc);
        recalc();
    }

    /**
     * Bootstrap-style validation feedback for forms marked "needs-validation".
     */
    function wireFormValidation() {
        Array.prototype.forEach.call(
            document.querySelectorAll('.needs-validation'),
            function (form) {
                form.addEventListener(
                    'submit',
                    function (event) {
                        if (!form.checkValidity()) {
                            event.preventDefault();
                            event.stopPropagation();
                        }

                        form.classList.add('was-validated');
                    },
                    false
                );
            }
        );
    }

    /**
     * Confirmation prompt for destructive actions (cancel / delete).
     */
    function wireConfirmations() {
        document.addEventListener('click', function (event) {
            var trigger = event.target.closest('[data-confirm]');

            if (!trigger) {
                return;
            }

            if (!window.confirm(trigger.dataset.confirm)) {
                event.preventDefault();
            }
        });
    }

    /**
     * Formats the dummy card number as 4 groups of 4 digits and keeps
     * the expiry / CVV fields numeric.
     */
    function wirePaymentInputs() {
        var card = document.querySelector('[data-card-number]');

        if (card) {
            card.addEventListener('input', function () {
                var digits = card.value.replace(/\D/g, '').slice(0, 16);
                card.value = digits.replace(/(.{4})/g, '$1 ').trim();
            });
        }

        var expiry = document.querySelector('[data-card-expiry]');

        if (expiry) {
            expiry.addEventListener('input', function () {
                var digits = expiry.value.replace(/\D/g, '').slice(0, 4);

                expiry.value = digits.length > 2
                    ? digits.slice(0, 2) + '/' + digits.slice(2)
                    : digits;
            });
        }
    }

    /**
     * Shows the card fields only when the "card" payment method is chosen.
     */
    function wirePaymentMethod() {
        var radios = document.querySelectorAll('[name="method"]');
        var cardBox = document.querySelector('[data-card-fields]');

        if (!radios.length || !cardBox) {
            return;
        }

        function toggle() {
            var selected = document.querySelector('[name="method"]:checked');
            var isCard = selected && selected.value === 'card';

            cardBox.classList.toggle('d-none', !isCard);

            cardBox.querySelectorAll('input').forEach(function (input) {
                input.required = Boolean(isCard);
            });
        }

        radios.forEach(function (radio) {
            radio.addEventListener('change', toggle);
        });

        toggle();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-date-pair]').forEach(function (scope) {
            wireDatePair(
                scope.querySelector('[name="check_in"]'),
                scope.querySelector('[name="check_out"]')
            );
        });

        wireBookingTotal();
        wireFormValidation();
        wireConfirmations();
        wirePaymentInputs();
        wirePaymentMethod();
    });
})();
