"""Pack the published float32 ResNet50 export without training or changing its graph."""

import argparse
from hashlib import sha256
import json
from math import prod
from pathlib import Path
from tempfile import TemporaryDirectory

import numpy as np


SHARD_BYTES = 4 * 1024 * 1024
FP16_LIMIT = np.finfo(np.float16).max


def group_weights(folder, group):
    data = b"".join((folder / name).read_bytes() for name in group["paths"])
    offset = 0
    for spec in group["weights"]:
        packing = spec.get("quantization")
        if spec["dtype"] != "float32" or (packing and packing != {"dtype": "float16", "original_dtype": "float32"}):
            raise ValueError(f"Unexpected weight format for {spec['name']}")
        dtype = "<f2" if packing else "<f4"
        count = prod(spec["shape"])
        array = np.frombuffer(data, dtype=dtype, count=count, offset=offset).reshape(spec["shape"])
        offset += count * array.dtype.itemsize
        yield spec, array
    if offset != len(data):
        raise ValueError("Weight manifest does not describe all shard bytes")


def revision(folder):
    checksums = [f"{sha256(file.read_bytes()).hexdigest()}  {file.name}\n" for file in sorted(folder.iterdir())]
    return sha256("".join(checksums).encode()).hexdigest()[:12]


def pack(source, destination):
    if destination.exists() or not destination.parent.is_dir():
        raise ValueError("Choose a new output folder under an existing parent directory")
    model = json.loads((source / "model.json").read_text(encoding="utf-8"))
    metadata = (source / "metadata.json").read_bytes()
    if (model["format"] != "layers-model" or json.loads(metadata).get("modelType") != "capstone-resnet50"):
        raise ValueError("Expected the published ResNet50 layers export")

    with TemporaryDirectory(dir=destination.parent, prefix=".resnet50-fp16-") as temporary:
        staging = Path(temporary) / destination.name
        staging.mkdir()
        for index, group in enumerate(model["weightsManifest"], 1):
            buffer = bytearray()
            for spec, weight in group_weights(source, group):
                if spec.get("quantization"):
                    raise ValueError("Expected original float32 weights")
                if not np.isfinite(weight).all():
                    raise ValueError(f"Non-finite weight in {spec['name']}")
                if weight.min(initial=0) < -FP16_LIMIT or weight.max(initial=0) > FP16_LIMIT:
                    # Keep out-of-range tensors lossless rather than saturating their values.
                    buffer.extend(weight.tobytes())
                else:
                    buffer.extend(weight.astype("<f2").tobytes())
                    spec["quantization"] = {"dtype": "float16", "original_dtype": "float32"}
            count = (len(buffer) + SHARD_BYTES - 1) // SHARD_BYTES
            group["paths"] = [f"group{index}-shard{i}of{count}.bin" for i in range(1, count + 1)]
            for i, name in enumerate(group["paths"]):
                (staging / name).write_bytes(buffer[i * SHARD_BYTES:(i + 1) * SHARD_BYTES])
        (staging / "model.json").write_text(json.dumps(model, separators=(",", ":")) + "\n", encoding="utf-8", newline="\n")
        (staging / "metadata.json").write_bytes(metadata)
        staging.rename(destination)
    print(f"{destination.name}: {sum(p.stat().st_size for p in destination.iterdir()):,} bytes; revision {revision(destination)}")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("source", type=Path)
    parser.add_argument("destination", type=Path)
    args = parser.parse_args()
    pack(args.source.resolve(), args.destination.resolve())


if __name__ == "__main__":
    main()
