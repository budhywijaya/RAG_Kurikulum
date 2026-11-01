(() => {
    'use strict';
    const preview = document.getElementById('pratinjau-sumber');
    document.querySelectorAll('.tautan-sumber').forEach(link => {
        link.addEventListener('click', event => {
            // Keep the normal new-tab link when native PDF support is absent or unknown.
            if (!preview || navigator.pdfViewerEnabled !== true || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            preview.data = link.href;
            const fallback = document.getElementById('buka-sumber');
            if (fallback) fallback.href = link.href;
            document.getElementById('halaman-sumber').textContent = 'Halaman ' + link.dataset.halaman;
            preview.closest('aside').scrollIntoView({ block:'nearest', behavior:'smooth' });
        });
    });
    const confirmation = document.getElementById('form-konfirmasi-terapkan');
    confirmation?.addEventListener('submit', event => {
        const overwrite = [...confirmation.querySelectorAll('[data-timpa]')].map(input => input.dataset.timpa).filter(Boolean);
        if (overwrite.length && !confirm('Hasil ' + overwrite.join(' dan ') + ' yang sekarang akan ditimpa (salinannya disimpan di output/riwayat/). Lanjutkan?')) {
            event.preventDefault();
        }
    });
})();
