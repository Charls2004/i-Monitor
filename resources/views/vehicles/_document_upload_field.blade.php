@php
    $inputId = $id ?? $name;
    $imageAccept = 'image/jpeg,image/png,image/gif,image/webp,.jpg,.jpeg,.png,.gif,.webp';
    $uploadAccept = $allowPdf ?? false
        ? $imageAccept . ',.pdf,application/pdf'
        : $imageAccept;
@endphp
<div class="maint-field{{ !empty($wrapperClass) ? ' ' . $wrapperClass : '' }}"
    @if(!empty($completenessKey)) data-completeness-key="{{ $completenessKey }}" @endif
    @if(!empty($wrapperId)) id="{{ $wrapperId }}" @endif
    @if(!empty($ocrEnabled)) data-ocr-upload="{{ $name }}" @endif>
    <label class="maint-field__label text-xs" for="{{ $inputId }}">
        {{ $label }}
        @if(!empty($required)) <span class="text-red-500">*</span> @endif
    </label>
    <div class="maint-file-zone maint-file-zone--pick">
        <input type="file"
            id="{{ $inputId }}"
            name="{{ $name }}"
            class="maint-file-zone__input"
            data-default-accept="{{ $uploadAccept }}"
            accept="{{ $uploadAccept }}"
            @if(!empty($required)) required @endif>

        <div class="maint-file-preview hidden" data-file-preview-for="{{ $name }}">
            <div class="maint-file-preview__media">
                <img class="maint-file-preview__img hidden" data-file-preview-img="{{ $name }}" alt="Selected document preview">
                <div class="maint-file-preview__file hidden" data-file-preview-file="{{ $name }}">
                    <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span class="maint-file-preview__filename" data-file-preview-filename="{{ $name }}"></span>
                </div>
            </div>
            <button type="button"
                class="maint-file-preview__remove"
                data-file-action="remove"
                data-file-target="{{ $name }}"
                aria-label="Remove {{ $label }}">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                Remove
            </button>
        </div>

        <div class="maint-file-pick">
            <button type="button"
                class="maint-file-pick__btn"
                data-file-action="camera"
                data-file-target="{{ $name }}"
                data-file-label="{{ $label }}">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Take Photo
            </button>
            <button type="button"
                class="maint-file-pick__btn"
                data-file-action="upload"
                data-file-target="{{ $name }}"
                data-file-accept="{{ $uploadAccept }}">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                {{ ($allowPdf ?? false) ? 'Upload File' : 'Upload Photo' }}
            </button>
        </div>
        @if(!empty($ocrEnabled))
            <p class="maint-file-zone__ocr-status hidden" data-ocr-status-for="{{ $name }}"></p>
        @endif
        <span class="maint-file-zone__name" data-file-hint-for="{{ $name }}">No file chosen</span>
        <p class="maint-file-zone__replace-hint hidden" data-file-replace-hint-for="{{ $name }}">Use Take Photo or Upload to replace this file.</p>
    </div>
</div>
