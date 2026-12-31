"""Generate the browser icon from the existing full-size portfolio monogram."""

from pathlib import Path

from PIL import Image


def main():
    images = Path(__file__).resolve().parents[1] / "web/public/assets/images"
    with Image.open(images / "fb-monogram.png") as source:
        icon = source.convert("RGBA").resize((96, 96), Image.Resampling.LANCZOS)
    icon.quantize(colors=128, method=Image.Quantize.FASTOCTREE).save(images / "fb-favicon-96.png", optimize=True)


if __name__ == "__main__":
    main()
