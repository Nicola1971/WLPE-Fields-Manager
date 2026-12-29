/* WLPE Fields Manager - author: Nicola Lambathakis http://www.tattoocms.it/ - GPL */
(function () {
    'use strict';
    // details of a field
    document.querySelectorAll('.wfm-more').forEach(function (button) {
        button.addEventListener('click', function () {
            var row = document.getElementById(button.getAttribute('aria-controls'));
            row.hidden = !row.hidden;
            button.setAttribute('aria-expanded', row.hidden ? 'false' : 'true');
        });
    });
    // selection
    var checks = [].slice.call(document.querySelectorAll('.wfm-check'));
    var all = document.getElementById('wfmAll');
    var unused = document.getElementById('wfmUnused');
    var remove = document.getElementById('wfmDelete');
    function update() {
        var n = 0;
        checks.forEach(function (check) {
            n += check.checked ? 1 : 0;
            check.closest('tr').classList.toggle('wfm-sel', check.checked);
        });
        if (all) {
            all.checked = n > 0 && n === checks.length;
            all.indeterminate = n > 0 && n < checks.length;
        }
        if (remove) {
            remove.disabled = n === 0;
            remove.querySelector('span').textContent = n ? ' (' + n + ')' : '';
        }
    }
    checks.forEach(function (check) {
        check.addEventListener('change', update);
    });
    if (all) {
        all.addEventListener('change', function () {
            checks.forEach(function (check) { check.checked = all.checked; });
            update();
        });
    }
    if (unused) {
        unused.addEventListener('click', function () {
            checks.forEach(function (check) { check.checked = check.hasAttribute('data-unused'); });
            update();
        });
    }
    if (checks.length) {
        update(); // the browser can restore the ticks when going back
    }
    window.addEventListener('pageshow', function () { if (checks.length) { update(); } });
    document.querySelectorAll('form[data-ask]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-ask'))) {
                e.preventDefault();
            }
        });
    });
}());
