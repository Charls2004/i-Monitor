<style>
    .maint-file-zone--pick {
        flex-direction: column;
        align-items: stretch;
    }

    .maint-file-zone__input {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    .maint-file-pick {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        width: 100%;
    }

    .maint-file-pick__btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.375rem;
        flex: 1 1 8rem;
        min-height: 2.25rem;
        padding: 0.5rem 0.75rem;
        border: 1px solid #bfdbfe;
        border-radius: 0.375rem;
        background: #fff;
        color: #1d4ed8;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s, border-color 0.15s;
    }

    .maint-file-pick__btn:hover {
        background: #eff6ff;
        border-color: #93c5fd;
    }

    .maint-file-zone__name--selected {
        color: #047857;
        font-weight: 600;
    }

    .maint-file-zone__name.hidden {
        display: none;
    }

    .maint-file-preview {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        width: 100%;
        padding: 0.625rem;
        border: 1px solid #bbf7d0;
        border-radius: 0.5rem;
        background: #f0fdf4;
    }

    .maint-file-preview.hidden {
        display: none;
    }

    .maint-file-preview__media {
        flex: 1 1 auto;
        min-width: 0;
    }

    .maint-file-preview__img {
        display: block;
        max-width: 100%;
        max-height: 8rem;
        border-radius: 0.375rem;
        object-fit: contain;
        background: #fff;
        border: 1px solid #e2e8f0;
    }

    .maint-file-preview__img.hidden,
    .maint-file-preview__file.hidden {
        display: none;
    }

    .maint-file-preview__file {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #334155;
        font-size: 0.75rem;
        font-weight: 600;
        word-break: break-all;
    }

    .maint-file-preview__remove {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        flex-shrink: 0;
        padding: 0.375rem 0.625rem;
        border: 1px solid #fecaca;
        border-radius: 0.375rem;
        background: #fff;
        color: #b91c1c;
        font-size: 0.6875rem;
        font-weight: 600;
        cursor: pointer;
    }

    .maint-file-preview__remove:hover {
        background: #fef2f2;
    }

    .maint-file-zone__replace-hint {
        flex: 1 1 100%;
        margin: 0;
        font-size: 0.6875rem;
        color: #64748b;
    }

    .maint-file-zone__replace-hint.hidden {
        display: none;
    }
</style>
