(function () {
    'use strict';
    function selectLink(input) {
        input.focus();
        input.select();
        input.setSelectionRange(0, input.value.length);
    }
    async function copyLink(input) {
        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(input.value);
                return true;
            } catch (error) { /* Try the legacy clipboard path. */ }
        }
        selectLink(input);
        try { return document.execCommand('copy'); } catch (error) { return false; }
    }
    document.addEventListener('click', async function (event) {
        var target = event.target;
        if (!(target instanceof Element)) return;
        var controls = target.closest('.ae-link-controls');
        if (!controls) return;
        var input = controls.querySelector('.ae-ref-link');
        if (target.closest('.ae-ref-link')) { selectLink(input); return; }
        var copy = target.closest('.ae-link-copy');
        var share = target.closest('.ae-link-share');
        var status = controls.querySelector('.ae-link-status');
        if (copy) {
            var success = await copyLink(input);
            status.textContent = success ? controls.dataset.aeCopied : controls.dataset.aeCopyFailed;
            if (!success) selectLink(input);
        } else if (share) {
            var options = controls.querySelector('.ae-share-options');
            var data = { title: controls.dataset.aeTitle, url: input.value };
            if (typeof navigator.share === 'function') {
                try {
                    if (!navigator.canShare || navigator.canShare(data)) {
                        await navigator.share(data);
                        return;
                    }
                } catch (error) {
                    if (error.name === 'AbortError') return;
                }
            }
            options.hidden = !options.hidden;
            share.setAttribute('aria-expanded', String(!options.hidden));
        }
    });
}());
