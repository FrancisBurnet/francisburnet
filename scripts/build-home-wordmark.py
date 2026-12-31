"""Build lossless high-density homepage wordmarks from the original logo."""

from pathlib import Path

from PIL import Image


ASSETS = Path(__file__).resolve().parents[1] / "web/public/assets/images"
STEM = "fb-logo-long-dark"


def main():
    with Image.open(ASSETS / f"{STEM}.png") as original:
        if original.mode != "RGB" or original.size != (1437, 356):
            raise ValueError(f"Unexpected original wordmark format: {original.mode} {original.size}")
        for width in (960, original.width):
            variant = (
                original if width == original.width else
                original.resize((width, round(width * original.height / original.width)), Image.Resampling.LANCZOS)
            )
            output = ASSETS / f"{STEM}-{width}.webp"
            variant.save(output, "WEBP", lossless=True, method=6, icc_profile=original.info.get("icc_profile"))
            print(f"{output.name}: {output.stat().st_size:,} bytes")


if __name__ == "__main__":
    main()
