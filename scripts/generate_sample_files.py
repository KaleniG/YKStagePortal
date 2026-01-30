#!/usr/bin/env python3
"""
generate_sample_filetypes.py

Create a sample file archive for many common file types (1–5 MB and 15–50 MB ranges).
Usage:
    python generate_sample_filetypes.py --out ./sample_filetypes --zip

Requirements: Python 3.7+ (no extra pip packages required).
Optional: Pillow (PIL) to create real PNG/JPEG images; if not available the script will fallback
to writing random bytes for image files.

Notes:
- Files are not "real" Office/PST/RAW complex formats but will have correct extensions and
  realistic sizes/content for storage and upload testing.
- The script writes directly to disk; ensure you have enough free space for the generated archive.
"""

import argparse
import csv
import os
import random
import shutil
import sys
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

# ---------------------------
# Configuration
# ---------------------------

# Map extension -> category and whether to treat as large file by default
EXTENSIONS = {
    # documents (text-like)
    "unknown": ("other", False),
    "doc":    ("documents", True),
    "docx":   ("documents", True),
    "dot":    ("documents", True),
    "docm":   ("documents", True),
    "rtf":    ("documents", False),
    "odt":    ("documents", True),
    "txt":    ("documents", False),
    "md":     ("documents", False),
    "pdf":    ("documents", True),
    "xml":    ("documents", False),
    "html":   ("documents", False),
    "xhtml":  ("documents", False),
    "mhtml":  ("documents", True),
    "chm":    ("documents", True),
    "eml":    ("emails", False),
    "msg":    ("emails", True),
    "emlx":   ("emails", False),
    "pst":    ("emails", True),
    "ost":    ("emails", True),
    "epub":   ("documents", True),

    # images (binary)
    "jpg":    ("images", True),
    "jpeg":   ("images", True),
    "png":    ("images", True),
    "gif":    ("images", False),
    "tiff":   ("images", True),
    "bmp":    ("images", True),
    "pnm":    ("images", True),
    "psd":    ("images", True),
    "raw":    ("images", True),
    "tif":    ("images", True),
    "webp":   ("images", True),

    # spreadsheets
    "xls":    ("spreadsheets", True),
    "xlsx":   ("spreadsheets", True),
    "csv":    ("spreadsheets", False),
    "xlsm":   ("spreadsheets", True),
    "xlsb":   ("spreadsheets", True),
    "ods":    ("spreadsheets", True),
    "tsv":    ("spreadsheets", False),

    # presentations
    "ppt":    ("presentations", True),
    "pptx":   ("presentations", True),
    "pptm":   ("presentations", True),
    "pps":    ("presentations", True),
    "ppsx":   ("presentations", True),
    "ppsm":   ("presentations", True),
    "odp":    ("presentations", True),

    # other / misc
    "xls":    ("spreadsheets", True),
    "psd":    ("images", True),
    "xml":    ("documents", False),
    "html":   ("documents", False),
    "xhtml":  ("documents", False),
    "mhtml":  ("documents", True),
    "unknown":("other", False),
}

# Override duplicates (ensure all listed ones included)
# The user's list includes many; ensure we include them all
LIST_EXTENSIONS = [
 'unknown','doc','docx','dot','docm','rtf','odt','txt','md',
 'jpg','jpeg','png','gif','tiff','bmp','pnm','psd','raw','tif','webp',
 'pdf','xls','xlsx','csv','xlsm','xlsb','ods','tsv','ppt','pptx','pptm','pps','ppsx','ppsm','odp',
 'msg','eml','emlx','pst','ost','epub','chm','xml','html','xhtml','mhtml'
]

# size ranges (bytes)
SMALL_MIN = 1 * 1024 * 1024      # 1 MB
SMALL_MAX = 5 * 1024 * 1024      # 5 MB
LARGE_MIN = 15 * 1024 * 1024     # 15 MB
LARGE_MAX = 50 * 1024 * 1024     # 50 MB

# Text filler
LOREM = (
    "Lorem ipsum dolor sit amet, consectetur adipiscing elit. "
    "Integer nec odio. Praesent libero. Sed cursus ante dapibus diam. "
    "Sed nisi. Nulla quis sem at nibh elementum imperdiet. Duis sagittis ipsum. "
)

# If Pillow is available, use it to create simple PNG/JPG images
try:
    from PIL import Image, ImageDraw, ImageFont  # type: ignore
    PIL_AVAILABLE = True
except Exception:
    PIL_AVAILABLE = False

# ---------------------------
# Helpers
# ---------------------------

def rand_size(is_large: bool) -> int:
    """Return random size in bytes according to category."""
    if is_large:
        return random.randint(LARGE_MIN, LARGE_MAX)
    return random.randint(SMALL_MIN, SMALL_MAX)

def safe_mkdir(p: Path):
    p.mkdir(parents=True, exist_ok=True)

def write_text_file(path: Path, target_size: int):
    """Write repeated lorem text until target_size bytes."""
    with open(path, "w", encoding="utf-8") as f:
        written = 0
        while written < target_size:
            chunk = LOREM
            f.write(chunk)
            written += len(chunk.encode('utf-8'))

def write_binary_file(path: Path, target_size: int, chunk_size: int = 1_048_576):
    """Write random bytes in chunks to reach target_size."""
    with open(path, "wb") as f:
        remaining = target_size
        while remaining > 0:
            this = min(remaining, chunk_size)
            f.write(os.urandom(this))
            remaining -= this

def create_image(path: Path, target_size: int):
    """Create a simple image file with Pillow if available, otherwise random bytes."""
    if PIL_AVAILABLE:
        # create an image and save repeatedly adjusting quality until size reached or close
        width = 1024
        height = 768
        img = Image.new("RGB", (width, height), color=(random.randint(0,255), random.randint(0,255), random.randint(0,255)))
        draw = ImageDraw.Draw(img)
        draw.text((10, 10), f"{path.name}", fill=(255,255,255))
        # try saving at different quality to increase size; fallback to filling with bytes
        quality = 90
        temp_path = path.with_suffix(".tmpimg")
        img.save(temp_path, format="JPEG", quality=quality)
        # if too small, append random bytes to reach target (still a valid file but with junk appended)
        cur = temp_path.stat().st_size
        if cur < target_size:
            with open(temp_path, "ab") as f:
                f.write(os.urandom(target_size - cur))
        temp_path.rename(path)
    else:
        write_binary_file(path, target_size)

# ---------------------------
# Main generator
# ---------------------------

def generate(out_dir: Path, make_zip: bool):
    out_dir = out_dir.resolve()
    if out_dir.exists() and any(out_dir.iterdir()):
        print(f"Output directory {out_dir} exists and is not empty. Files may be overwritten.")
    safe_mkdir(out_dir)

    # create category dirs
    categories = {"documents","spreadsheets","presentations","images","emails","other"}
    for c in categories:
        safe_mkdir(out_dir / c)

    manifest = []
    print("Generating files...")

    for ext in LIST_EXTENSIONS:
        # category & default largeness
        category, default_large = EXTENSIONS.get(ext, ("other", True))
        is_large = default_large

        # choose size
        sz = rand_size(is_large)

        fname = f"sample.{ext}"
        fpath = out_dir / category / fname

        # choose writer by extension family
        if ext in ("txt","md","xml","html","xhtml","csv","tsv"):
            # text types
            write_text_file(fpath, sz)
        elif ext in ("jpg","jpeg","png","gif","tiff","bmp","pnm","webp","psd","raw","tif"):
            create_image(fpath, sz)
        elif ext in ("pdf","doc","docx","dot","docm","odt","xls","xlsx","xlsm","xlsb","ods","ppt","pptx","pptm","pps","ppsx","ppsm","odp","epub","chm","mhtml","pst","ost","msg","eml","emlx"):
            # these are often binary/zip-based formats; create binary blobs with a small readable header
            header = f"Sample {ext.upper()} file generated for testing.\n".encode("utf-8")
            with open(fpath, "wb") as f:
                f.write(header)
                remaining = sz - len(header)
                if remaining > 0:
                    # write random bytes in chunks
                    chunk = 1024 * 1024
                    while remaining > 0:
                        this = min(remaining, chunk)
                        f.write(os.urandom(this))
                        remaining -= this
        else:
            # fallback binary
            write_binary_file(fpath, sz)

        actual_size = fpath.stat().st_size
        manifest.append((str(fpath.relative_to(out_dir)), actual_size))
        print(f"  - {fpath.relative_to(out_dir)} ({actual_size/1024/1024:.2f} MB)")

    # write manifest
    manifest_path = out_dir / "manifest.csv"
    with open(manifest_path, "w", newline="", encoding="utf-8") as csvf:
        w = csv.writer(csvf)
        w.writerow(["path","size_bytes"])
        for row in manifest:
            w.writerow(row)

    # optionally zip
    if make_zip:
        zip_name = out_dir.with_suffix(".zip")
        print(f"Creating zip archive {zip_name} ...")
        with ZipFile(zip_name, "w", ZIP_DEFLATED) as zf:
            for relpath, _ in manifest:
                full = out_dir / relpath
                zf.write(full, arcname=relpath)
            # also include manifest
            zf.write(manifest_path, arcname="manifest.csv")
        print("Zip created:", zip_name)
        return zip_name
    else:
        print("Files created at:", out_dir)
        return out_dir

# ---------------------------
# CLI
# ---------------------------

def main():
    parser = argparse.ArgumentParser(description="Generate sample files for many filetypes (1-5 MB and 15-50 MB).")
    parser.add_argument("--out", "-o", default="./sample_filetypes", help="Output folder")
    parser.add_argument("--zip", action="store_true", help="Also create a zip archive of the generated files")
    parser.add_argument("--seed", type=int, default=None, help="Random seed (for reproducible sizes)")
    args = parser.parse_args()

    if args.seed is not None:
        random.seed(args.seed)

    out = Path(args.out)
    try:
        result = generate(out, args.zip)
    except Exception as e:
        print("Error during generation:", e)
        sys.exit(2)

if __name__ == "__main__":
    main()
