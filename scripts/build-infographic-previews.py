"""Build lightweight inline WebP previews without modifying the course artifacts."""

from pathlib import Path

from PIL import Image


ROOT = Path(__file__).resolve().parents[1]
SOURCES = ROOT / "Incremental Capstones"
OUTPUT = ROOT / "web/public/assets/images/capstone-infographics"


def main():
    masters = sorted(SOURCES.glob("*/*/infographic_capstone_*.png"))
    expected = {f"infographic_capstone_{number}.png" for number in range(1, 13)}
    if len(masters) != len(expected) or {path.name for path in masters} != expected:
        raise ValueError("Expected exactly one source infographic for each of the 12 capstones")

    OUTPUT.mkdir(exist_ok=True)
    for master in masters:
        with Image.open(master) as original:
            if original.size != (2752, 1536):
                raise ValueError(f"Unexpected infographic dimensions: {master.name} {original.size}")
            preview = original.convert("RGB").resize((960, 536), Image.Resampling.LANCZOS)
            path = OUTPUT / f"{master.stem}-960.webp"
            preview.save(path, "WEBP", quality=88, method=6)
            print(f"{path.name}: {path.stat().st_size:,} bytes (original {master.stat().st_size:,})")


if __name__ == "__main__":
    main()
