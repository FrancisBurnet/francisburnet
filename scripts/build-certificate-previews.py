"""Build in-page WebP previews from the verified public certificate images."""

from hashlib import sha256
import json
from pathlib import Path

from PIL import Image, ImageOps


ROOT = Path(__file__).resolve().parents[1]
OUTPUT = ROOT / "web/public/assets/images/certificate-previews"
SOURCE_PATH = "web/public/assets/certificates"
PREVIEWS = {
    "ai-engineer": "Microsoft_Certified_AI_Engineer.jpg",
    "ai-900": "Microsoft Azure AI Fundamentals AI 900.jpg",
    "copilot-agents": "MS_AI_Foundations_Build_AI_Agents_and_Extend_Microsoft_365_Copilot.jpg",
    "applied-data-science": "Applied_Data_Science_with_Python.jpg",
    "machine-learning-python": "Machine_Learning_Using_Python.jpg",
    "python-for-ai": "MS AI Python for AI Certificate FVB.jpg",
    "basics-programming": "Basics Of Programming Certificate FVB.jpg",
    "webinar": "Webinar Certificate_Template (49)-79.jpg",
}
FEATURED = {"ai-engineer", "ai-900", "copilot-agents", "applied-data-science", "machine-learning-python"}


def main():
    catalog = json.loads(Path(__file__).with_name("portfolio-preview-assets.json").read_text(encoding="utf-8"))
    digests = {entry["path"]: entry["sha256"] for entry in catalog}
    sources = {}
    for name, filename in PREVIEWS.items():
        relative = f"{SOURCE_PATH}/{filename}"
        original = ROOT / relative
        if sha256(original.read_bytes()).hexdigest() != digests[relative]:
            raise ValueError(f"Source differs from the reviewed original: {relative}")
        sources[name] = original

    OUTPUT.mkdir(exist_ok=True)
    for name, original in sources.items():
        with Image.open(original) as source:
            image = ImageOps.exif_transpose(source).convert("RGB")
            for width in ((480, 960) if name in FEATURED else (480,)):
                preview = image.resize((width, round(image.height * width / image.width)), Image.Resampling.LANCZOS)
                output = OUTPUT / f"{name}-{width}.webp"
                preview.save(output, "WEBP", quality=82, method=6)
                print(f"{output.name}: {output.stat().st_size:,} bytes")


if __name__ == "__main__":
    main()
