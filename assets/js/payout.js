(function () {
    'use strict';
    function init() {
        document.querySelectorAll('.ae-payout-fields').forEach(function (group) {
            var select = group.querySelector('.ae-payout-method');
            function sync() {
                group.querySelectorAll('[data-ae-method]').forEach(function (row) {
                    var visible = row.dataset.aeMethod === select.value;
                    row.hidden = !visible;
                    var input = row.querySelector('input');
                    input.disabled = !visible;
                    input.required = visible && input.dataset.aeRequired === '1';
                });
                group.querySelector('.ae-payout-mobile').required = select.value === 'upi';
            }
            select.addEventListener('change', sync);
            sync();
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
}());
