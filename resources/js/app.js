import './bootstrap';

document.addEventListener('click', async (event) => {
    const copy = event.target.closest('[data-copy-report]');
    if (copy) {
        const field = document.getElementById(copy.dataset.copyReport);
        const status = document.getElementById('copy-status');
        if (!field || !status) return;
        try {
            await navigator.clipboard.writeText(field.value);
            status.textContent = 'Teks berhasil disalin.';
        } catch {
            field.focus();
            field.select();
            status.textContent = 'Pilih dan salin teks secara manual.';
        }
    }
    if (event.target.closest('[data-print-report]')) window.print();
});
