#!/usr/bin/env python3
"""
LearnVow R2 Bulk Book Preparation & PDF Cover Extractor.

Reads a local copy of Google Drive's "Collected Books" folder:
  Collected Books/<Category>/<Book Title>/[*.pdf, *Book Details.md]

Produces two clean folders ready for rclone upload to Cloudflare R2:
  1. <out>/private/books/<slug>/   -> upload to private bucket (learnvow-books)
       - book.pdf (or book.epub)
       - book-details.md
       - meta.json
  2. <out>/public/covers/<slug>/   -> upload to public bucket (learnvow-public)
       - thumb.webp (180px wide)
       - card.webp  (360px wide)
       - detail.webp (720px wide)

Usage:
  pip install pymupdf pillow
  python scripts/prepare_r2_books.py --source "D:/Collected Books" --out "D:/learnvow-r2-prepared"
"""

from __future__ import annotations

import argparse
import json
import re
import shutil
import unicodedata
from pathlib import Path

try:
    import fitz  # PyMuPDF
    from PIL import Image
except ImportError:
    fitz = None
    Image = None


# width -> WebP quality. Small covers are displayed far below their pixel size, so a high
# quality setting there only adds transfer weight; the large "detail" cover keeps it.
COVER_SIZES = {
    "thumb": (180, 72),
    "card": (360, 76),
    "detail": (720, 82),
}

SKIP_TOP_LEVEL = {"reading list", "reading-list"}


def slugify(text: str) -> str:
    normalized = unicodedata.normalize("NFKD", text).encode("ascii", "ignore").decode("ascii")
    slug = re.sub(r"[^a-zA-Z0-9]+", "-", normalized).strip("-").lower()
    return slug or "book"


def extract_pdf_covers(pdf_path: Path, out_cover_dir: Path) -> bool:
    if fitz is None or Image is None:
        return False

    try:
        doc = fitz.open(pdf_path)
        if len(doc) == 0:
            doc.close()
            return False

        page = doc[0]
        pix = page.get_pixmap(matrix=fitz.Matrix(2, 2), alpha=False)
        img = Image.frombytes("RGB", [pix.width, pix.height], pix.samples)
        doc.close()

        out_cover_dir.mkdir(parents=True, exist_ok=True)
        for name, (target_width, quality) in COVER_SIZES.items():
            ratio = target_width / float(img.width)
            target_height = max(1, int(img.height * ratio))
            resized = img.resize((target_width, target_height), Image.Resampling.LANCZOS)
            resized.save(out_cover_dir / f"{name}.webp", format="WEBP", quality=quality, method=6)
        return True
    except Exception as exc:
        print(f"  [WARN] Could not extract cover from {pdf_path.name}: {exc}")
        return False


def main() -> None:
    parser = argparse.ArgumentParser(description="Prepare Collected Books for LearnVow Cloudflare R2 upload.")
    parser.add_argument("--source", required=True, help="Path to local 'Collected Books' folder")
    parser.add_argument("--out", required=True, help="Output folder for prepared private/ and public/ trees")
    args = parser.parse_args()

    source_root = Path(args.source)
    out_root = Path(args.out)

    if not source_root.is_dir():
        raise SystemExit(f"Source directory not found: {source_root}")

    if fitz is None or Image is None:
        print("[INFO] PyMuPDF/Pillow not installed — skipping automatic PDF cover extraction.")
        print("       Install with: pip install pymupdf pillow\n")

    private_books_root = out_root / "private" / "books"
    public_covers_root = out_root / "public" / "covers"
    private_books_root.mkdir(parents=True, exist_ok=True)
    public_covers_root.mkdir(parents=True, exist_ok=True)

    processed = 0
    covers_ok = 0

    for category_dir in sorted(p for p in source_root.iterdir() if p.is_dir()):
        if category_dir.name.strip().lower() in SKIP_TOP_LEVEL:
            print(f"[SKIP] {category_dir.name}")
            continue

        category_name = category_dir.name.strip()
        for book_dir in sorted(p for p in category_dir.iterdir() if p.is_dir()):
            book_files = [f for f in book_dir.iterdir() if f.is_file()]
            pdf_or_epub = next((f for f in book_files if f.suffix.lower() in {".epub", ".pdf"}), None)
            md_file = next((f for f in book_files if f.suffix.lower() == ".md"), None)

            if pdf_or_epub is None and md_file is None:
                continue

            slug = slugify(book_dir.name)
            dest_book_dir = private_books_root / slug
            dest_book_dir.mkdir(parents=True, exist_ok=True)

            if pdf_or_epub is not None:
                ext = pdf_or_epub.suffix.lower()
                shutil.copy2(pdf_or_epub, dest_book_dir / f"book{ext}")

            if md_file is not None:
                shutil.copy2(md_file, dest_book_dir / "book-details.md")

            has_cover = False
            if pdf_or_epub is not None and pdf_or_epub.suffix.lower() == ".pdf":
                has_cover = extract_pdf_covers(pdf_or_epub, public_covers_root / slug)
                if has_cover:
                    covers_ok += 1

            meta = {
                "slug": slug,
                "category_name": category_name,
                "has_cover": has_cover,
                "is_free": True,
                "price_bdt": 0,
            }
            (dest_book_dir / "meta.json").write_text(json.dumps(meta, ensure_ascii=False, indent=2), encoding="utf-8")

            processed += 1
            print(f"[OK] {category_name} / {book_dir.name} -> {slug} (cover={'yes' if has_cover else 'no'})")

    print("\n" + "=" * 68)
    print(f"Prepared {processed} books ({covers_ok} WebP covers extracted).")
    print("Next steps:")
    print(f"  1) Upload private books to learnvow-books:")
    print(f"     rclone copy \"{private_books_root}\" r2:learnvow-books/books --transfers 8 --progress")
    print(f"  2) Upload public covers to learnvow-public:")
    print(f"     rclone copy \"{public_covers_root}\" r2:learnvow-public/covers --transfers 8 --progress")
    print("  3) On cPanel Terminal, import into LearnVow:")
    print("     /usr/local/bin/ea-php84 /home/caovbldc/learnvow_app/artisan learnvow:import-r2-books")
    print("=" * 68)


if __name__ == "__main__":
    main()
