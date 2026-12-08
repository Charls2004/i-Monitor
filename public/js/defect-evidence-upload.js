document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-defect-evidence-upload]').forEach(uploader => {
        const input = uploader.querySelector('input[type="file"]');
        const zone = uploader.querySelector('[data-evidence-zone]');
        const card = uploader.querySelector('[data-evidence-card]');
        const thumb = uploader.querySelector('[data-evidence-thumb]');
        const name = uploader.querySelector('[data-evidence-name]');
        const size = uploader.querySelector('[data-evidence-size]');
        const view = uploader.querySelector('[data-evidence-view]');
        const error = uploader.querySelector('[data-evidence-error]');
        let objectUrl = null;
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const maxBytes = 5 * 1024 * 1024;

        function render() {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = null;
            const file = input.files[0];
            zone.hidden = !!file;
            card.hidden = !file;
            if (!file) return;
            objectUrl = URL.createObjectURL(file);
            const image = document.createElement('img');
            image.src = objectUrl;
            image.alt = 'Selected defect photo';
            thumb.replaceChildren(image);
            name.textContent = file.name;
            size.textContent = file.size >= 1048576
                ? `${(file.size / 1048576).toFixed(2)} MB`
                : `${Math.max(1, Math.round(file.size / 1024))} KB`;
            view.href = objectUrl;
        }

        function choose(camera) {
            if (camera) {
                iMonitorTakePhoto(input.id, input.name, 'Vehicle defect');
                return;
            }
            input.accept = allowedTypes.join(',');
            input.removeAttribute('capture');
            input.click();
        }

        function accept(file) {
            if (!file) return;
            if (!allowedTypes.includes(file.type)) {
                error.textContent = 'Choose a JPG, PNG, or WebP image.';
                return;
            }
            if (file.size > maxBytes) {
                error.textContent = 'The image must be 5 MB or smaller.';
                return;
            }
            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
            error.textContent = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        uploader.querySelector('[data-evidence-camera]').addEventListener('click', event => {
            event.stopPropagation();
            choose(true);
        });
        uploader.querySelector('[data-evidence-choose]').addEventListener('click', event => {
            event.stopPropagation();
            choose(false);
        });
        uploader.querySelector('[data-evidence-replace]').addEventListener('click', () => choose(false));
        uploader.querySelector('[data-evidence-remove]').addEventListener('click', () => {
            input.value = '';
            error.textContent = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        zone.addEventListener('click', event => {
            if (!event.target.closest('button')) choose(false);
        });
        zone.addEventListener('keydown', event => {
            if (event.target === zone && (event.key === 'Enter' || event.key === ' ')) {
                event.preventDefault();
                choose(false);
            }
        });
        ['dragenter', 'dragover'].forEach(type => zone.addEventListener(type, event => {
            event.preventDefault();
            zone.classList.add('is-dragging');
        }));
        ['dragleave', 'drop'].forEach(type => zone.addEventListener(type, event => {
            event.preventDefault();
            zone.classList.remove('is-dragging');
        }));
        zone.addEventListener('drop', event => accept(event.dataTransfer.files[0]));
        input.addEventListener('change', () => {
            input.removeAttribute('capture');
            const file = input.files[0];
            if (file && (!allowedTypes.includes(file.type) || file.size > maxBytes)) {
                input.value = '';
                error.textContent = file.size > maxBytes
                    ? 'The image must be 5 MB or smaller.'
                    : 'Choose a JPG, PNG, or WebP image.';
            } else if (file) {
                error.textContent = '';
            }
            render();
        }, { capture: true });
        input.addEventListener('defect-evidence-reset', () => {
            error.textContent = '';
            render();
        });
        render();
    });
});
