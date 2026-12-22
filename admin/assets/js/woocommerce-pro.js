(() => {
    const init = () => {
        const dialog = document.getElementById('lmat-woo-dialog');
        const template = document.getElementById('lmat-woo-trigger');
        if (!dialog || !template) return;

        document.querySelectorAll('#posts-filter .tablenav').forEach(bar => {
            const actions = bar.querySelector('#post-query-submit')?.parentElement || bar.querySelector('.bulkactions:not(.hidden)') || bar;
            if (actions.querySelector('.lmat-woo-translate')) return;
            const button = template.content.firstElementChild.cloneNode(true);
            button.addEventListener('click', () => dialog.showModal());
            if (actions === bar) bar.prepend(button);
            else actions.append(button);
        });
        dialog.querySelector('.lmat-woo-close').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', event => {
            if (event.target === dialog) dialog.close();
        });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
