"""Restore reviewed, public portfolio fixtures missing from a Git checkout."""

import argparse
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import re
from urllib.error import URLError
from urllib.parse import quote, urlencode
from urllib.request import HTTPRedirectHandler, build_opener


ROOT = Path(__file__).resolve().parents[1]
MANIFEST = Path(__file__).with_name("portfolio-preview-assets.json")
ORIGIN = "https://francisburnet.com"
CERTIFICATE_PREFIX = "web/public/assets/certificates/"
ALLOWED_PREFIXES = (
    "Incremental Capstones/Deep Learning Specialization/Capstone Session 10/outputs/generated_split/test/",
    "Projects/Deep Learning Specialization/Automating Port Operations/data/boat_type_classification_dataset/",
    "Projects/Deep Learning Specialization/Autonomous Driving Capstone/",
    CERTIFICATE_PREFIX,
)
VESSEL_PREFIX = ALLOWED_PREFIXES[1]
SUFFIXES = {".csv", ".ipynb", ".jpg", ".md", ".pdf", ".png", ".txt"}
MAX_BYTES = 15_000_000


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def read_manifest():
    entries = json.loads(MANIFEST.read_text(encoding="utf-8"))
    seen = set()
    for entry in entries:
        path = entry["path"]
        parts = PurePosixPath(path).parts
        size = entry["size"]
        digest = entry["sha256"]
        vessel = entry.get("vessel_sample")
        certificate = path.startswith(CERTIFICATE_PREFIX)
        if (not path.startswith(ALLOWED_PREFIXES)
                or not re.fullmatch(r"[A-Za-z0-9_ ()./-]+", path)
                or any(part in (".", "..") or part.endswith((" ", ".")) for part in path.split("/"))
                or len(parts) != len(path.split("/"))
                or PurePosixPath(path).suffix not in SUFFIXES
                or path.casefold() in seen
                or type(size) is not int or not 0 < size <= MAX_BYTES
                or not re.fullmatch(r"[0-9a-f]{64}", digest)
                or bool(vessel) != path.startswith(VESSEL_PREFIX)
                or (certificate and ("/" in path[len(CERTIFICATE_PREFIX):] or PurePosixPath(path).suffix not in {".jpg", ".pdf"}))
                or (vessel and not re.fullmatch(r"v0[1-9]", vessel))):
            raise ValueError(f"Invalid preview manifest entry: {path}")
        seen.add(path.casefold())
        if certificate:
            endpoint = "/" + quote(path.removeprefix("web/public/"))
        elif vessel:
            endpoint = f"/vessel-sample.php?{urlencode({'id': vessel})}"
        else:
            endpoint = f"/artifact.php?{urlencode({'path': path})}"
        yield ROOT.joinpath(*parts), size, digest, ORIGIN + endpoint


def ensure_project_path(path):
    if not path.resolve().is_relative_to(ROOT):
        raise ValueError(f"Preview path escapes this checkout: {path}")
    for component in (path, *path.parents):
        if component == ROOT:
            break
        if component.is_symlink() or component.is_junction():
            raise ValueError(f"Preview path traverses a link: {component}")


def restore(check_only):
    entries = list(read_manifest())
    to_download = []
    mismatches = []
    for path, size, digest, url in entries:
        ensure_project_path(path)
        if not path.exists():
            to_download.append((path, size, digest, url))
        elif (not path.is_file() or path.stat().st_size != size
                or hashlib.sha256(path.read_bytes()).hexdigest() != digest):
            mismatches.append(path)

    if mismatches:
        for path in mismatches:
            print(f"Preserved existing file with different contents: {path.relative_to(ROOT)}")
        print("No files restored. Resolve these differences or use a separate reviewed checkout.")
        return 1

    if check_only and to_download:
        for path, *_ in to_download:
            print(f"Missing: {path.relative_to(ROOT)}")
        return 1

    opener = build_opener(NoRedirect())
    for path, size, digest, url in to_download:
        with opener.open(url, timeout=20) as response:
            data = response.read(size + 1)
        if len(data) != size or hashlib.sha256(data).hexdigest() != digest:
            raise ValueError(f"Public fixture differs from the reviewed manifest: {path.relative_to(ROOT)}")
        path.parent.mkdir(parents=True, exist_ok=True)
        ensure_project_path(path)
        with path.open("xb") as target:
            try:
                target.write(data)
            except OSError:
                target.close()
                os.unlink(path)
                raise
        print(f"Restored {path.relative_to(ROOT)}")

    print(f"Verified {len(entries)} public preview fixtures; restored {len(to_download)}.")
    return 0


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--check", action="store_true", help="verify local files without network access or writes")
    args = parser.parse_args()
    try:
        return restore(args.check)
    except (OSError, URLError, ValueError) as error:
        parser.exit(1, f"Preview fixture check failed: {error}\n")


if __name__ == "__main__":
    raise SystemExit(main())
