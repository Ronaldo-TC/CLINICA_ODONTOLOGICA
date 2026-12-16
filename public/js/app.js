import './file-dropzone.js';

document.documentElement.classList.add('js');

const onReady = (callback) => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', callback, { once: true });
        return;
    }

    callback();
};

onReady(() => {
    document.body.classList.add('app-ready');

    const topbar = document.querySelector('.topbar');
    const syncTopbar = () => topbar?.classList.toggle('is-scrolled', window.scrollY > 8);

    syncTopbar();
    window.addEventListener('scroll', syncTopbar, { passive: true });

    const tableWraps = Array.from(document.querySelectorAll('.table-wrap'));
    const syncTableOverflow = (wrapper) => {
        const hasOverflow = wrapper.scrollWidth > wrapper.clientWidth + 2;
        wrapper.classList.toggle('has-horizontal-overflow', hasOverflow);
        wrapper.classList.toggle('is-scrolled-x', hasOverflow && wrapper.scrollLeft > 4);
    };

    tableWraps.forEach((wrapper) => {
        syncTableOverflow(wrapper);
        wrapper.addEventListener('scroll', () => syncTableOverflow(wrapper), { passive: true });
    });

    if ('ResizeObserver' in window) {
        const tableObserver = new ResizeObserver((entries) => {
            entries.forEach(({ target }) => syncTableOverflow(target));
        });

        tableWraps.forEach((wrapper) => tableObserver.observe(wrapper));
    }

    document.addEventListener('invalid', (event) => {
        if (event.target instanceof HTMLElement && event.target.matches('.form-control')) {
            event.target.classList.add('is-invalid');
        }
    }, true);

    document.addEventListener('input', (event) => {
        const field = event.target;

        if ((field instanceof HTMLInputElement
            || field instanceof HTMLSelectElement
            || field instanceof HTMLTextAreaElement)
            && field.matches('.form-control')
            && field.checkValidity()) {
            field.classList.remove('is-invalid');
        }
    });

    document.querySelectorAll('.alert[role="alert"]').forEach((alert) => {
        alert.setAttribute('aria-live', alert.classList.contains('alert-danger') ? 'assertive' : 'polite');
    });
});
