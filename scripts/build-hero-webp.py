"""Build the shared page banner assets from the checked-in PNG masters."""

from pathlib import Path

from PIL import Image


ASSETS = Path(__file__).resolve().parents[1] / "web" / "public" / "assets" / "images"
MASTERS = (
    "about-platform-hero",
    "automating-port-operations-hero-tech",
    "autonomous-driving-capstone-hero-tech",
    "certification-portfolio-hero",
    "contact-network-hero",
    "face-mask-detection-hero",
    "incremental-capstone-hero",
    "projects-portfolio-hero",
)
WIDTHS = (480, 800, 1536)


for stem in MASTERS:
    with Image.open(ASSETS / f"{stem}.png") as master:
        if master.size != (1536, 1024):
            raise ValueError(f"{stem} must have a 1536x1024 PNG master; got {master.size}")
        rgb = master.convert("RGB")
        for width in WIDTHS:
            variant = rgb.resize((width, round(width * rgb.height / rgb.width)), Image.Resampling.LANCZOS)
            output = ASSETS / f"{stem}-{width}.webp"
            variant.save(output, "WEBP", quality=82, method=6)
            print(f"{output.name}: {output.stat().st_size:,} bytes")
