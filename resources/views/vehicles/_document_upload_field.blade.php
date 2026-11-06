@php
    $inputId      = $id ?? $name;
    $imageAccept  = !empty($accept) ? $accept : 'image/jpeg,image/png,image/gif,image/webp,.jpg,.jpeg,.png,.gif,.webp';
    $uploadAccept = ($allowPdf ?? false)
        ? $imageAccept . ',.pdf,application/pdf'
        : $imageAccept;
@endphp
<div class="maint-field{{ !empty($wrapperClass) ? ' ' . $wrapperClass : '' }}"
    @if(!empty($completenessKey)) data-completeness-key="{{ $completenessKey }}" @endif
    @if(!empty($wrapperId)) id="{{ $wrapperId }}" @endif
    @if(!empty($ocrEnabled)) data-ocr-upload="{{ $name }}" @endif>
    <span class="maint-field__label text-xs">
        {{ $label }}
        @if(!empty($required)) <span class="text-red-500">*</span> @endif
    </span>

    <div class="maint-file-zone maint-file-zone--pick">

        {{-- Hidden file input for "Upload File" --}}
        <input type="file"
            id="{{ $inputId }}"
            name="{{ $name }}"
            class="maint-file-zone__input"
            data-default-accept="{{ $uploadAccept }}"
            accept="{{ $uploadAccept }}"
            style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;"
            onchange="iMonitorFileChanged(this, '{{ $name }}')">

        <div class="maint-file-preview {{ empty($iframePreviewUrl) ? 'hidden' : '' }}" data-file-preview-for="{{ $name }}">
            <div class="maint-file-preview__media">
                @if(!empty($iframePreviewUrl))
                    <div id="{{ $name }}_iframe_wrapper" style="position: relative; width: 100%; height: 8rem; overflow: hidden; border-radius: 0.375rem; border: 1px solid #e2e8f0; background: #fff; display: flex; align-items: center; justify-content: center;">
                        <div style="position: absolute; top:0; left:0; right:0; bottom:0; z-index: 10;" title="System Generated Document"></div>
                        <iframe src="{{ $iframePreviewUrl }}" style="width: 1000px; height: 710px; transform: scale(0.18); transform-origin: center center; border: none; pointer-events: none; flex-shrink: 0;"></iframe>
                    </div>
                @endif
                <img class="maint-file-preview__img hidden" data-file-preview-img="{{ $name }}" alt="Selected document preview">
                <div class="maint-file-preview__file hidden" data-file-preview-file="{{ $name }}">
                    <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span class="maint-file-preview__filename" data-file-preview-filename="{{ $name }}"></span>
                </div>
            </div>
            <button type="button"
                class="maint-file-preview__remove"
                onclick="(function(){
                    var name='{{ $name }}';
                    var input=document.getElementById('{{ $inputId }}');
                    if(input)input.value='';
                    var hint=document.querySelector('[data-file-hint-for=\"'+name+'\"]');
                    var preview=document.querySelector('[data-file-preview-for=\"'+name+'\"]');
                    var previewImg=document.querySelector('[data-file-preview-img=\"'+name+'\"]');
                    var iframeWrap=document.getElementById(name+'_iframe_wrapper');
                    if(iframeWrap)iframeWrap.style.display='none';
                    if(hint){hint.textContent='No file chosen';hint.classList.remove('hidden');}
                    if(preview)preview.classList.add('hidden');
                    if(previewImg){previewImg.src='';previewImg.classList.add('hidden');}
                })()"
                aria-label="Remove {{ $label }}">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                Remove
            </button>
        </div>

        <div class="maint-file-pick">
            {{-- Take Photo: uses camera modal (getUserMedia) with native capture as fallback --}}
            <button type="button"
                class="maint-file-pick__btn"
                onclick="iMonitorTakePhoto('{{ $inputId }}', '{{ $name }}', '{{ addslashes($label) }}')">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Take Photo
            </button>

            {{-- Upload File: native label — zero JavaScript needed --}}
            <label for="{{ $inputId }}" class="maint-file-pick__btn" role="button" tabindex="0">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                {{ $uploadBtnLabel ?? (($allowPdf ?? false) ? 'Upload File' : 'Upload Photo') }}
            </label>
        </div>

        @if(!empty($ocrEnabled))
            <p class="maint-file-zone__ocr-status hidden" data-ocr-status-for="{{ $name }}"></p>
        @endif
        <span class="maint-file-zone__name" data-file-hint-for="{{ $name }}">No file chosen</span>
        <p class="maint-file-zone__replace-hint hidden" data-file-replace-hint-for="{{ $name }}">Use Take Photo or Upload to replace this file.</p>
    </div>
</div>
