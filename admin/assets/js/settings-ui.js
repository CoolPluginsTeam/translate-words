/* Presentation only: preserve the original notice nodes and their action handlers. */
(function () {
    'use strict';
    function arrangeSettings() {
        const page = document.querySelector('.lmat-ui-refresh, :is(.lmat-languages-page, .lmat-strings-page)');
        if (!page) return;
        const heading = page.querySelector('.lmat-heading-host, .lmat-page-heading');
        const notices = document.querySelector('.lmat-admin-notices');
        if (heading && notices && heading.nextElementSibling !== notices) heading.after(notices);
        const reviews = document.querySelectorAll('.lmat-admin-notices .cpfm-rv, .lmat-ui-refresh .cpfm-rv, :is(.lmat-languages-page, .lmat-strings-page) .cpfm-rv');
        if (heading && reviews.length) {
            let reviewSlot = page.querySelector('.lmat-review-notice-slot');
            if (!reviewSlot) {
                reviewSlot = document.createElement('div');
                reviewSlot.className = 'lmat-review-notice-slot';
                heading.before(reviewSlot);
            }
            reviews.forEach(function (notice) {
                if (notice.parentElement !== reviewSlot) reviewSlot.append(notice);
            });
        }
        const screenOptions = document.getElementById('screen-meta-links');
        const header = document.getElementById('lmat-settings-header');
        if (page.matches('.lmat-languages-page') && header && screenOptions) {
            let screenSlot = document.querySelector('.lmat-screen-options-slot');
            if (!screenSlot) {
                screenSlot = document.createElement('div');
                screenSlot.className = 'lmat-screen-options-slot';
                header.after(screenSlot);
            }
            const screenPanel = document.getElementById('screen-meta');
            if (screenPanel && screenPanel.parentElement !== screenSlot) screenSlot.prepend(screenPanel);
            if (screenOptions.parentElement !== screenSlot) screenSlot.append(screenOptions);
        }
        const languageTable = page.querySelector('.lmat-language-table-card');
        if (languageTable) {
            const count = languageTable.querySelector('.tablenav.top .one-page .displaying-num');
            const title = languageTable.querySelector('.lmat-table-title');
            if (count && title) title.append(count);
        }
    }
    function filterLanguages(input) {
        const card = input.closest('.lmat-language-table-card');
        if (!card) return;
        const rows = card.querySelectorAll('table tbody tr:not(.no-items)');
        const query = input.value.trim().toLocaleLowerCase();
        let matches = 0;
        rows.forEach(function (row) {
            const text = Array.from(row.querySelectorAll('.column-name > a, .column-locale, .column-slug'))
                .map(function (cell) { return cell.textContent; }).join(' ').toLocaleLowerCase();
            row.hidden = !text.includes(query);
            if (!row.hidden) matches++;
        });
        const empty = card.querySelector('[data-lmat-language-empty]');
        if (empty) empty.hidden = !query || !rows.length || matches > 0;
    }
    function initStaticStrings() {
        const form = document.getElementById('string-translation');
        if (!form) return;
        const save = form.querySelector('.lmat-page-heading .button-primary');
        const fields = form.querySelectorAll('.translation input:enabled, .translation textarea:enabled, input[name="clean"]');
        function updateSave() {
            save.disabled = !Array.from(fields).some(field => field.type === 'checkbox'
                ? field.checked !== field.defaultChecked
                : field.value !== field.defaultValue);
        }
        if (save) {
            form.addEventListener('input', updateSave);
            form.addEventListener('change', updateSave);
            window.addEventListener('pageshow', updateSave);
            updateSave();
        }

        // WordPress handles row selection. Reflect partial selection and empty results.
        const headers = form.querySelectorAll('thead .check-column input, tfoot .check-column input');
        const rows = form.querySelectorAll('tbody .check-column input[type="checkbox"]:enabled');
        function updateSelection() {
            const count = Array.from(rows).filter(row => row.checked).length;
            headers.forEach(header => {
                header.disabled = !rows.length;
                header.checked = !!rows.length && count === rows.length;
                header.indeterminate = count > 0 && count < rows.length;
            });
        }
        form.addEventListener('change', event => {
            if (event.target.matches('.check-column input[type="checkbox"]')) updateSelection();
        });
        updateSelection();
    }

    function start() {
        initStaticStrings();
        arrangeSettings();
        document.addEventListener('input', function (event) {
            if (!event.target.matches('[data-lmat-language-filter]')) return;
            filterLanguages(event.target);
        });
        document.addEventListener('click', function (event) {
            const clear = event.target.closest('[data-lmat-language-clear]');
            if (!clear) return;
            const input = clear.closest('.lmat-language-table-card').querySelector('[data-lmat-language-filter]');
            if (!input) return;
            input.value = '';
            filterLanguages(input);
            input.focus();
        });
        let queued = false;
        const root = document.getElementById('wpbody-content');
        if (!root) return;
        new MutationObserver(function () {
            if (queued) return;
            queued = true;
            requestAnimationFrame(function () { queued = false; arrangeSettings(); });
        }).observe(root, { childList:true, subtree:true });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
}());
