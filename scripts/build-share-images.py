"""Package existing portfolio imagery as JPEGs for social link previews."""

from pathlib import Path

from PIL import Image, ImageOps


ROOT = Path(__file__).resolve().parents[1]
PUBLIC = ROOT / "web/public/assets"
IMAGES = PUBLIC / "images"
OUTPUT = IMAGES / "share"
LANDSCAPE = (1200, 627)
DRIVING_SAMPLES = ROOT / "Projects/Deep Learning Specialization/Autonomous Driving Capstone/demo_samples"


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


def main():
    OUTPUT.mkdir(exist_ok=True)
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
