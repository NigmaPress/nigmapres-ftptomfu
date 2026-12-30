const dialog = document.getElementById('delete-dialog');

if (dialog) {
    const fileName = document.getElementById('delete-file-name');
    const confirmButton = document.getElementById('confirm-delete');
    const cancelButton = dialog.querySelector('[data-close-dialog]');
    let pendingForm = null;

    const closeDialog = () => {
        dialog.hidden = true;
        document.body.classList.remove('modal-open');
        pendingForm = null;
    };

    document.querySelectorAll('form[data-confirm-file]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            pendingForm = form;
            fileName.textContent = form.dataset.confirmFile || '';
            dialog.hidden = false;
            document.body.classList.add('modal-open');
            cancelButton.focus();
        });
    });

    cancelButton.addEventListener('click', closeDialog);

    confirmButton.addEventListener('click', () => {
        if (!pendingForm) {
            return;
        }

        const form = pendingForm;
        closeDialog();
        form.submit();
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            closeDialog();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !dialog.hidden) {
            closeDialog();
        }
    });
}
