"""Build gallery-only WebP thumbnails from the reviewed demo fixtures."""

import argparse
import hashlib
import json
from pathlib import Path
import re

from PIL import Image, ImageOps


ROOT = Path(__file__).resolve().parents[1]
MANIFEST = Path(__file__).with_name("portfolio-preview-assets.json")
OUTPUT = ROOT / "web/public/assets/images/demo-samples"


def thumbnail_name(entry):
    source = Path(entry["path"])
    if entry.get("vessel_sample"):
        sample_id = entry["vessel_sample"]
        if not re.fullmatch(r"v0[1-9]", sample_id):
            raise ValueError(f"Invalid vessel sample ID: {sample_id}")
        return f"vessel-{sample_id}.webp"
    if "demo_samples" in source.parts:
        match = re.fullmatch(r"sample_([a-z_]+)_\d+", source.stem)
        if not match:
            raise ValueError(f"Invalid driving sample name: {source.name}")
        return f"driving-{match[1]}.webp"
    if "generated_split" in source.parts:
        if not re.fullmatch(r"[a-z0-9_]+", source.stem):
            raise ValueError(f"Invalid mask sample name: {source.name}")
        return f"mask-{source.stem}.webp"
    return None


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--compact-only", action="store_true", help="leave the existing desktop thumbnails unchanged")
    args = parser.parse_args()
    samples = {}
    for entry in json.loads(MANIFEST.read_text(encoding="utf-8")):
        name = thumbnail_name(entry)
        if name is None:
            continue
        original = (ROOT / entry["path"]).resolve()
        if not original.is_relative_to(ROOT) or name in samples:
            raise ValueError(f"Invalid fixture for {name}")
        if hashlib.sha256(original.read_bytes()).hexdigest() != entry["sha256"]:
            raise ValueError(f"Fixture differs from the reviewed copy: {entry['path']}")
        samples[name] = original

    if len(samples) != 24:
        raise ValueError(f"Expected 24 demo samples, found {len(samples)}")
    OUTPUT.mkdir(exist_ok=True)
    for name, original in samples.items():
        with Image.open(original) as source:
            preview = ImageOps.exif_transpose(source).convert("RGB")
            compact_path = OUTPUT / name.replace(".webp", "-compact.webp")
            # The compact rows show a centered square crop at up to 64 CSS pixels.
            compact = ImageOps.fit(preview, (192, 192), Image.Resampling.LANCZOS)
            compact.save(compact_path, "WEBP", quality=76, method=6)
            print(f"{compact_path.name}: {compact_path.stat().st_size:,} bytes")
            if not args.compact_only:
                preview.thumbnail((320, 320), Image.Resampling.LANCZOS)
                preview.save(OUTPUT / name, "WEBP", quality=78, method=6)
                print(f"{name}: {(OUTPUT / name).stat().st_size:,} bytes")


if __name__ == "__main__":
    main()
