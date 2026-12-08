<style>
    #addVehicleForm .maint-file-preview__media { cursor: zoom-in; border-radius: 0.375rem; }
    #addVehicleForm .maint-file-preview__media:focus-visible { outline: 2px solid #2563eb; outline-offset: 3px; }
    .vehicle-upload-preview__hint { display: block; margin-top: 0.35rem; color: #1d4ed8; font-size: 0.7rem; }
    #addVehicleForm .vehicle-required-error { padding: 0.5rem 0.65rem; border: 1px solid #fecaca; border-radius: 0.375rem; background: #fef2f2; }
    #vehicleUploadPreview { width: min(64rem, calc(100vw - 2rem)); max-height: 90dvh; padding: 0; border: 0; border-radius: 0.75rem; margin: auto; background: #fff; box-shadow: 0 24px 70px rgba(0,0,0,0.35); }
    #vehicleUploadPreview::backdrop { background: rgba(15,23,42,0.7); }
    .vehicle-upload-preview__header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.25rem; background: #1e3a5f; color: #fff; }
    #vehicleUploadPreviewTitle { margin: 0; font-size: 1rem; overflow-wrap: anywhere; }
    .vehicle-upload-preview__content { padding: 1rem; overflow: auto; max-height: 75dvh; background: #f1f5f9; }
    #vehicleUploadPreviewImage { display: block; max-width: 100%; max-height: 68dvh; object-fit: contain; margin: auto; }
    #vehicleUploadPreviewPdf { width: 100%; height: 68dvh; border: 0; background: #fff; }
    #vehicleUploadPreview .hidden { display: none; }
</style>
<dialog id="vehicleUploadPreview" aria-labelledby="vehicleUploadPreviewTitle">
    <div class="vehicle-upload-preview__header">
        <h3 id="vehicleUploadPreviewTitle">Document preview</h3>
        <button type="button" id="vehicleUploadPreviewClose" class="maint-modal__close" aria-label="Close document preview">&times;</button>
    </div>
    <div class="vehicle-upload-preview__content">
        <img id="vehicleUploadPreviewImage" class="hidden" alt="Uploaded document">
        <iframe id="vehicleUploadPreviewPdf" class="hidden" title="Uploaded PDF preview"></iframe>
        <p class="mt-3 text-sm"><a id="vehicleUploadPreviewOpen" target="_blank" rel="noopener" class="text-blue-700 underline">Open document in a new tab</a></p>
    </div>
</dialog>
