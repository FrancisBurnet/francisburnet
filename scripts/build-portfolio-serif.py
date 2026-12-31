"""Build weight-limited WOFF2 files from the checked-in Source Serif 4 subsets."""

from pathlib import Path

from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont


FONTS = Path(__file__).resolve().parents[1] / "web/public/assets/css"
SUBSETS = ("cyrillic-ext", "cyrillic", "greek", "vietnamese", "latin-ext", "latin")
WEIGHTS = (400, 600)


def main():
    for subset in SUBSETS:
        source = FONTS / f"serif-4-v15-{subset}.woff2"
        target = FONTS / f"serif-4-v15-w400-600-{subset}.woff2"
        with TTFont(source, recalcTimestamp=False) as font:
            optimized = instantiateVariableFont(font, {"wght": WEIGHTS})
            expected_axes = {
                axis.axisTag: (axis.minValue, axis.defaultValue, axis.maxValue)
                for axis in font["fvar"].axes
            }
            expected_axes["wght"] = (400, 400, 600)
            actual_axes = {
                axis.axisTag: (axis.minValue, axis.defaultValue, axis.maxValue)
                for axis in optimized["fvar"].axes
            }
            if actual_axes != expected_axes or optimized.getBestCmap() != font.getBestCmap():
                raise ValueError(f"Unexpected axes or character mapping: {source.name}")
            optimized.save(target)
        print(f"{target.name}: {source.stat().st_size:,} -> {target.stat().st_size:,} bytes")


if __name__ == "__main__":
    main()
