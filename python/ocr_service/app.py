from __future__ import annotations

import logging
from functools import lru_cache
from typing import Any

import numpy as np
from fastapi import FastAPI, File, Form, HTTPException, UploadFile
from paddleocr import PaddleOCR

from parser import (
    collect_text_lines,
    extract_key_values,
    load_image_bytes,
)

logging.basicConfig(level=logging.INFO)
logger = logging.getLogger("ocr_service")

app = FastAPI(title="i-Monitor OCR Service", version="1.0.0")


@lru_cache(maxsize=1)
def get_ocr_engine() -> PaddleOCR:
    return PaddleOCR(use_angle_cls=True, lang="en", show_log=False)


@app.get("/health")
def health() -> dict[str, str]:
    return {"status": "ok"}


@app.post("/extract")
async def extract(
    document_type: str = Form(...),
    file: UploadFile = File(...),
) -> dict[str, Any]:
    if document_type not in {"or_document", "cr_document"}:
        raise HTTPException(status_code=422, detail="Unsupported document type.")

    file_bytes = await file.read()
    if not file_bytes:
        raise HTTPException(status_code=422, detail="Uploaded file is empty.")

    filename = file.filename or "upload.jpg"

    try:
        image = load_image_bytes(file_bytes, filename)
    except Exception as exc:  # noqa: BLE001
        logger.exception("Failed to load image")
        raise HTTPException(status_code=422, detail=f"Unable to read file: {exc}") from exc

    try:
        ocr_engine = get_ocr_engine()
        ocr_result = ocr_engine.ocr(image, cls=True)
    except Exception as exc:  # noqa: BLE001
        logger.exception("OCR processing failed")
        raise HTTPException(status_code=500, detail=f"OCR processing failed: {exc}") from exc

    lines = collect_text_lines(ocr_result)

    deduped_lines: list[str] = []
    seen_lines: set[str] = set()
    for line in lines:
        normalized = " ".join(line.split())
        token = normalized.upper()
        if token and token not in seen_lines:
            seen_lines.add(token)
            deduped_lines.append(normalized)

    key_values = extract_key_values(deduped_lines)
    text = "\n".join(deduped_lines)

    return {
        "success": True,
        "document_type": document_type,
        "text": text,
        "lines": deduped_lines,
        "key_values": key_values,
    }
