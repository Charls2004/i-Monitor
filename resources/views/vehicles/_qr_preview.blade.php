<style>
    .vehicle-qr-open { display: inline-flex; align-items: center; justify-content: center; border: 0; padding: 0; background: transparent; cursor: zoom-in; }
    .vehicle-qr-open:focus-visible { outline: 3px solid #3b82f6; outline-offset: 3px; border-radius: 6px; }
    .vehicle-qr-dialog { width: min(92vw, 430px); max-width: none; margin: auto; padding: 0; border: 1px solid #dbe3ee; border-radius: 14px; background: #fff; box-shadow: 0 24px 65px rgba(15,31,61,.3); color: #0f1f3d; }
    .vehicle-qr-dialog::backdrop { background: rgba(15,31,61,.65); }
    .vehicle-qr-dialog__content { padding: 22px; text-align: center; }
    .vehicle-qr-dialog__top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; text-align: left; }
    .vehicle-qr-dialog__title { margin: 0; font-size: 18px; font-weight: 700; }
    .vehicle-qr-dialog__name { margin: 4px 0 0; color: #52647e; font-size: 13px; }
    .vehicle-qr-dialog__close { width: 30px; height: 30px; border: 0; border-radius: 7px; background: #eaf1f9; color: #1e3a5f; font-size: 22px; line-height: 1; cursor: pointer; }
    .vehicle-qr-dialog__image { display: block; width: min(100%, 310px); height: auto; margin: 20px auto; border: 1px solid #e5eaf0; border-radius: 9px; }
    .vehicle-qr-dialog__downloads { display: flex; justify-content: center; flex-wrap: wrap; gap: 8px; }
    .vehicle-qr-dialog__downloads a { padding: 9px 13px; border-radius: 8px; background: #1e3a5f; color: #fff; font-size: 13px; font-weight: 600; text-decoration: none; }
    .vehicle-qr-dialog__downloads a:hover { background: #294c75; color: #fff; }
    .vehicle-qr-dialog__hint { margin: 12px 0 0; color: #64748b; font-size: 12px; }
</style>

<dialog id="vehicleQrDialog" class="vehicle-qr-dialog" aria-labelledby="vehicleQrDialogTitle">
    <div class="vehicle-qr-dialog__content">
        <div class="vehicle-qr-dialog__top">
            <div>
                <h2 id="vehicleQrDialogTitle" class="vehicle-qr-dialog__title">Vehicle QR code</h2>
                <p id="vehicleQrDialogName" class="vehicle-qr-dialog__name"></p>
            </div>
            <button type="button" class="vehicle-qr-dialog__close" data-vehicle-qr-close aria-label="Close QR preview">&times;</button>
        </div>
        <img id="vehicleQrDialogImage" class="vehicle-qr-dialog__image" alt="Vehicle QR code">
        <div class="vehicle-qr-dialog__downloads">
            <a data-vehicle-qr-format="jpeg" href="#">Download JPEG (default)</a>
            <a data-vehicle-qr-format="png" href="#">Download PNG</a>
            <a data-vehicle-qr-format="pdf" href="#">Download PDF</a>
        </div>
        <p class="vehicle-qr-dialog__hint">JPEG is the default download format.</p>
    </div>
</dialog>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dialog = document.getElementById('vehicleQrDialog');
    if (!dialog) return;

    document.addEventListener('click', function (event) {
        const opener = event.target.closest('[data-vehicle-qr-open]');
        if (!opener) return;

        document.getElementById('vehicleQrDialogImage').src = opener.dataset.qrImage;
        document.getElementById('vehicleQrDialogImage').alt = 'QR code for ' + opener.dataset.qrName;
        document.getElementById('vehicleQrDialogName').textContent = opener.dataset.qrName;
        dialog.querySelectorAll('[data-vehicle-qr-format]').forEach(function (link) {
            const url = new URL(opener.dataset.qrDownloadUrl, window.location.href);
            url.searchParams.set('format', link.dataset.vehicleQrFormat);
            link.href = url.toString();
        });
        dialog.showModal();
    });

    dialog.querySelector('[data-vehicle-qr-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) dialog.close();
    });
});
</script>
@endpush
