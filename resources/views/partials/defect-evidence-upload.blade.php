<div class="defect-form-group defect-form-group--full">
    <label for="{{ $inputId }}" class="defect-label">Photo of vehicle defect <span id="{{ $requiredId }}" class="defect-required hidden">*</span></label>
    <div class="defect-evidence-upload" data-defect-evidence-upload>
        <input type="file" id="{{ $inputId }}" name="evidence_image" accept="image/jpeg,image/png,image/webp" hidden>
        <div class="defect-evidence-upload__zone" data-evidence-zone tabindex="0" role="button" aria-label="Choose or drop a photo of the vehicle defect">
            <svg class="defect-evidence-upload__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v4a2 2 0 002 2h10a2 2 0 002-2v-4"/></svg>
            <strong>Attach a photo of the vehicle defect</strong>
            <div class="defect-evidence-upload__actions">
                <button type="button" data-evidence-camera>Take Photo</button>
                <button type="button" data-evidence-choose class="defect-evidence-upload__primary">Upload File</button>
            </div>
            <p>JPG, PNG, or WebP. Maximum 5 MB.</p>
        </div>
        <div class="defect-evidence-upload__card" data-evidence-card hidden>
            <div class="defect-evidence-upload__thumb" data-evidence-thumb></div>
            <div class="defect-evidence-upload__info">
                <strong data-evidence-name></strong>
                <span data-evidence-size></span>
                <div class="defect-evidence-upload__links">
                    <a data-evidence-view target="_blank" rel="noopener">View</a>
                    <button type="button" data-evidence-replace>Replace</button>
                </div>
            </div>
            <button type="button" class="defect-evidence-upload__remove" data-evidence-remove aria-label="Remove photo" title="Remove photo">&times;</button>
        </div>
        <p class="defect-evidence-upload__error" data-evidence-error role="alert"></p>
    </div>
    <p class="defect-hint">Required for Critical; optional for Low and Medium.</p>
    @if(!empty($existingId))
        <a id="{{ $existingId }}" class="hidden text-sm text-blue-700 underline" target="_blank" rel="noopener">View current photo</a>
    @endif
    <p class="defect-error-msg hidden" id="{{ $errorId }}">Attach a photo for a critical defect.</p>
</div>

@once
    @push('scripts')
        <script src="{{ asset('js/defect-evidence-upload.js') }}?v={{ filemtime(public_path('js/defect-evidence-upload.js')) }}" defer></script>
    @endpush
@endonce
