<div {{ $attributes->merge(['class' => 'maint-file-zone']) }}>
    <div class="icon">@if(isset($icon)) {!! $icon !!} @else <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 3v10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg> @endif</div>
    <p class="small-muted">Drag &amp; drop files here, or <label class="kv-nowrap" style="color:var(--adm-primary);cursor:pointer"><input type="file" style="display:none"> browse</label></p>
    <p class="small-muted">Supports images, PDFs and documents. Max 10MB</p>
</div>
