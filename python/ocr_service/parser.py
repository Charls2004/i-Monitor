from __future__ import annotations

import io
import re
from typing import Any

import fitz
import numpy as np
from PIL import Image


def load_image_bytes(file_bytes: bytes, filename: str) -> np.ndarray:
    lower_name = filename.lower()

    if lower_name.endswith(".pdf"):
        doc = fitz.open(stream=file_bytes, filetype="pdf")
        if doc.page_count == 0:
            raise ValueError("PDF has no pages.")
        page = doc.load_page(0)
        pix = page.get_pixmap(matrix=fitz.Matrix(2, 2), alpha=False)
        image = Image.frombytes("RGB", [pix.width, pix.height], pix.samples)
        doc.close()
    else:
        image = Image.open(io.BytesIO(file_bytes)).convert("RGB")

    return np.array(image)


def collect_text_lines(ocr_result: list[Any]) -> list[str]:
    lines: list[str] = []

    for block in ocr_result or []:
        if not isinstance(block, list):
            continue
        for line in block:
            if not line or len(line) < 2:
                continue
            text = str(line[1][0]).strip()
            if text:
                lines.append(text)

    return lines


def collect_structure_lines(structure_result: list[dict[str, Any]]) -> list[str]:
    lines: list[str] = []

    for item in structure_result or []:
        if not isinstance(item, dict):
            continue

        item_type = item.get("type")
        if item_type == "table":
            html = item.get("res", {}).get("html")
            if html:
                text = re.sub(r"<[^>]+>", " ", html)
                text = re.sub(r"\s+", " ", text).strip()
                if text:
                    lines.append(text)
            continue

        if item_type in {"text", "title", "figure", "header", "footer"}:
            for entry in item.get("res", []) or []:
                text = str(entry.get("text", "")).strip()
                if text:
                    lines.append(text)

    return lines


def extract_key_values(lines: list[str]) -> list[dict[str, str]]:
    pairs: list[dict[str, str]] = []
    seen: set[tuple[str, str]] = set()

    # Broadened pattern to capture Philippine LTO document labels:
    # OR NO., CR NO., MV FILE NO., ENGINE NO., CHASSIS NO., DATE ISSUED, etc.
    label_pattern = re.compile(
        r"^(?P<label>"
        r"(?:O\.?R\.?|C\.?R\.?|MV\s*FILE|OFFICIAL\s+RECEIPT)"
        r"|(?:ENGINE|MOTOR)"
        r"|(?:CHASSIS|VIN)"
        r"|(?:SERIAL)"
        r"|(?:CONDUCTION(?:\s+STICKER)?)"
        r"|(?:PLATE)"
        r"|(?:DATE(?:\s+ISSUED)?|ISSUE\s+DATE|REG(?:ISTRATION)?(?:\s+DATE)?)"
        r")"
        r"(?:\s*(?:NO\.?|NUMBER|#))?"
        r"\s*[:\-]?\s*(?P<value>.+)$",
        re.IGNORECASE,
    )

    for line in lines:
        match = label_pattern.match(line.strip())
        if not match:
            continue

        key = re.sub(r"\s+", " ", match.group("label")).strip().upper()
        value = re.sub(r"\s+", " ", match.group("value")).strip(" :-")
        if not value:
            continue

        token = (key, value)
        if token in seen:
            continue
        seen.add(token)
        pairs.append({"key": key, "value": value})

    return pairs
