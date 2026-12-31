"""Package existing portfolio imagery as JPEGs for social link previews."""

import argparse
import hashlib
import json
from pathlib import Path

from PIL import Image, ImageOps


ROOT = Path(__file__).resolve().parents[1]
PUBLIC = ROOT / "web/public/assets"
IMAGES = PUBLIC / "images"
OUTPUT = IMAGES / "share"
LANDSCAPE = (1200, 627)
DRIVING_SAMPLES = ROOT / "Projects/Deep Learning Specialization/Autonomous Driving Capstone/demo_samples"
MANIFEST = Path(__file__).with_name("portfolio-preview-assets.json")


def fit(path: Path, size: tuple[int, int]) -> Image.Image:
    with Image.open(path) as source:
        return ImageOps.fit(source.convert("RGB"), size, Image.Resampling.LANCZOS)


def contain(path: Path, bounds: tuple[int, int], color: str) -> Image.Image:
    card = Image.new("RGB", LANDSCAPE, color)
    with Image.open(path) as source:
        picture = ImageOps.contain(source.convert("RGBA"), bounds, Image.Resampling.LANCZOS)
    pos = ((card.width - picture.width) // 2, (card.height - picture.height) // 2)
    card.paste(picture, pos, picture)
    return card


def save(stem: str, image: Image.Image) -> None:
    path = OUTPUT / f"{stem}.jpg"
    image.save(path, quality=86, optimize=True, progressive=True)
    print(f"{path.name}: {image.width}x{image.height}, {path.stat().st_size:,} bytes")


def verified_demo_samples():
    entries = json.loads(MANIFEST.read_text(encoding="utf-8"))
    keys = {"v02", "v04", "v09", "with_mask_1132.jpg", "without_mask_1060.jpg", "1138.png"}
    samples = {}
    for entry in entries:
        key = entry.get("vessel_sample") or Path(entry["path"]).name
        if key not in keys:
            continue
        path = (ROOT / entry["path"]).resolve()
        if key in samples or not path.is_relative_to(ROOT):
            raise ValueError(f"Invalid share fixture: {key}")
        if hashlib.sha256(path.read_bytes()).hexdigest() != entry["sha256"]:
            raise ValueError(f"Unreviewed share fixture: {key}")
        samples[key] = path
    if samples.keys() != keys:
        raise ValueError(f"Missing share fixtures: {keys - samples.keys()}")
    return samples


def build_demo_cards():
    samples = verified_demo_samples()
    for name, keys in (
        ("vessel-demo-samples", ("v02", "v04", "v09")),
        ("face-mask-demo-samples", ("with_mask_1132.jpg", "without_mask_1060.jpg", "1138.png")),
    ):
        card = Image.new("RGB", LANDSCAPE, "#040815")
        with Image.open(IMAGES / "fb-wordmark.webp") as logo:
            wordmark = ImageOps.contain(logo.convert("RGB"), (480, 120), Image.Resampling.LANCZOS)
        card.paste(wordmark, ((1200 - wordmark.width) // 2, 26))
        for x, key in zip((24, 414, 804), keys, strict=True):
            with Image.open(samples[key]) as source:
                # Keep the complete reference frame; some examples are landscape and others are square.
                panel = ImageOps.contain(ImageOps.exif_transpose(source).convert("RGB"), (372, 396), Image.Resampling.LANCZOS)
            card.paste(panel, (x + (372 - panel.width) // 2, 175 + (396 - panel.height) // 2))
        save(name, card)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--demo-only", action="store_true", help="leave existing share images unchanged")
    args = parser.parse_args()
    OUTPUT.mkdir(exist_ok=True)
    build_demo_cards()
    if args.demo_only:
        return
    driving = IMAGES / "portfolio-driving.webp"
    vessel = IMAGES / "portfolio-vessel.webp"
    mask = IMAGES / "portfolio-mask.webp"
    overview = Image.new("RGB", LANDSCAPE, "#040815")
    overview.paste(fit(IMAGES / "fb-wordmark.webp", (660, 163)), (270, 46))
    for x, path in zip((36, 416, 796), (driving, vessel, mask), strict=True):
        overview.paste(fit(path, (368, 280)), (x, 266))
    save("portfolio", overview)
    for name, path in (
        ("road-scene", driving),
        ("vessel", vessel),
        ("face-mask", mask),
        ("capstones", IMAGES / "incremental-capstone-hero.png"),
    ):
        save(name, fit(path, LANDSCAPE))
    classifier = Image.new("RGB", LANDSCAPE, "#0b1726")
    for x, filename in ((0, "sample_car_00000000.jpg"), (602, "sample_bus_00000001.jpg")):
        classifier.paste(fit(DRIVING_SAMPLES / filename, (598, 627)), (x, 0))
    save("vehicle-classifier", classifier)
    save("certificates", contain(PUBLIC / "certificates/Microsoft_Certified_AI_Engineer.jpg", (1100, 579), "#eef4f8"))
    save("landsc8pe", contain(IMAGES / "landsc8pe-logo.webp", (1050, 627), "#edf6eb"))
    save("francis-burnet", fit(IMAGES / "francis-burnet-headshot.png", (600, 600)))


if __name__ == "__main__":
    main()
