(function () {
    'use strict';

    const form = document.getElementById('addVehicleForm');
    const dialog = document.getElementById('vehicleUploadPreview');
    if (!form || !dialog) return;

    const title = document.getElementById('vehicleUploadPreviewTitle');
    const image = document.getElementById('vehicleUploadPreviewImage');
    const pdf = document.getElementById('vehicleUploadPreviewPdf');
    const openLink = document.getElementById('vehicleUploadPreviewOpen');
    let objectUrl = null;

    function openPreview(media) {
        const name = media.closest('[data-file-preview-for]')?.dataset.filePreviewFor;
        const file = Array.from(form.elements).find(input => input.type === 'file' && input.name === name)?.files?.[0];
        if (!file || dialog.open) return;

        objectUrl = URL.createObjectURL(file);
        const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
        title.textContent = file.name;
        image.classList.toggle('hidden', isPdf);
        pdf.classList.toggle('hidden', !isPdf);
        if (isPdf) {
            pdf.src = objectUrl;
        } else {
            image.src = objectUrl;
            image.alt = file.name;
        }
        openLink.href = objectUrl;
        dialog.showModal();
    }

    form.querySelectorAll('.maint-file-preview__media').forEach(media => {
        media.setAttribute('role', 'button');
        media.setAttribute('tabindex', '0');
        media.setAttribute('aria-haspopup', 'dialog');
        media.setAttribute('aria-label', 'Preview uploaded document');
        const hint = document.createElement('span');
        hint.className = 'vehicle-upload-preview__hint';
        hint.textContent = 'Click to preview';
        media.appendChild(hint);
        media.addEventListener('click', () => openPreview(media));
        media.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openPreview(media);
            }
        });
    });

    document.getElementById('vehicleUploadPreviewClose').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => {
        image.removeAttribute('src');
        pdf.src = 'about:blank';
        openLink.removeAttribute('href');
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
    });
})();
