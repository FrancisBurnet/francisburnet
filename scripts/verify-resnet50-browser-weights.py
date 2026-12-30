"""Compare original and packed TF.js weights on the local Session 10 test split."""

import argparse
import json
from pathlib import Path
from runpy import run_path

import numpy as np
from PIL import Image
import tensorflow as tf


group_weights = run_path(str(Path(__file__).with_name("pack-resnet50-browser-weights.py")))["group_weights"]


def keras_model(topology):
    config = topology["model_config"]["config"]
    # TF.js describes inputs with legacy Keras shape and endpoint fields.
    layers = config["layers"]
    functional = next(layer["config"] for layer in layers if layer["class_name"] == "Functional")
    for layer in [*layers, *functional["layers"]]:
        if layer["class_name"] == "InputLayer":
            layer["config"]["batch_shape"] = layer["config"].pop("batch_input_shape")
    for key in ("input_layers", "output_layers"):
        functional[key], = functional[key]
    return tf.keras.Sequential.from_config(config)


def assign_weights(model, folder, manifest):
    tensors = {spec["name"]: weight for group in manifest for spec, weight in group_weights(folder, group)}
    variables = {"/".join(variable.path.split("/")[-2:]): variable for variable in model.weights}
    if len(variables) != len(model.weights) or tensors.keys() != variables.keys():
        raise ValueError("Keras variable names do not match the browser weight manifest")
    for name, variable in variables.items():
        variable.assign(tensors[name].astype(np.float32, copy=False))


def predict(model, paths, size):
    outputs = []
    for start in range(0, len(paths), 24):
        batch = []
        for path in paths[start:start + 24]:
            with Image.open(path) as image:
                # Match TF.js resizeBilinear with alignCorners and halfPixelCenters off.
                rgb = np.asarray(image.convert("RGB"))
                pixels = tf.raw_ops.ResizeBilinear(images=rgb[None], size=size)[0].numpy()
                batch.append(pixels[..., ::-1] - np.array([103.939, 116.779, 123.68], dtype=np.float32))
        outputs.append(model(np.stack(batch), training=False).numpy())
    return np.concatenate(outputs)


def compare(source, packed, split):
    original, candidate = (json.loads((folder / "model.json").read_bytes()) for folder in (source, packed))
    if original["modelTopology"] != candidate["modelTopology"]:
        raise ValueError("Packed topology differs from the original")
    if (source / "metadata.json").read_bytes() != (packed / "metadata.json").read_bytes():
        raise ValueError("Packed metadata differs from the original")
    metadata = json.loads((source / "metadata.json").read_bytes())
    if metadata["preprocessing"] != "resnet50_caffe":
        raise ValueError("Unexpected browser preprocessing")
    classes = metadata["outputOrder"]
    if set(classes) != set(metadata["labels"]) or len(classes) != 3:
        raise ValueError("Unexpected browser labels")
    paths = [p for label in classes for p in sorted((split / label).iterdir()) if p.suffix.lower() in {".jpg", ".jpeg", ".png"}]
    targets = np.array([classes.index(path.parent.name) for path in paths])
    if set(targets) != set(range(len(classes))):
        raise ValueError("Need test images for all three classes")

    model = keras_model(original["modelTopology"])
    assign_weights(model, source, original["weightsManifest"])
    baseline = predict(model, paths, metadata["imageSize"])
    assign_weights(model, packed, candidate["weightsManifest"])
    result = predict(model, paths, metadata["imageSize"])
    if not np.isfinite(baseline).all() or not np.isfinite(result).all():
        raise ValueError("Model produced non-finite scores")
    before, after = baseline.argmax(axis=1), result.argmax(axis=1)
    agreement = float(np.mean(before == after))
    report = {
        "images": len(paths),
        "class_counts": {label: int(np.sum(targets == index)) for index, label in enumerate(classes)},
        "original_accuracy": float(np.mean(before == targets)),
        "packed_accuracy": float(np.mean(after == targets)),
        "top_class_agreement": agreement,
        "maximum_score_delta": float(np.max(np.abs(baseline - result))),
    }
    print(json.dumps(report, indent=2))
    if (agreement < 0.999 or report["packed_accuracy"] < report["original_accuracy"] - 0.001
            or report["maximum_score_delta"] > 0.015):
        raise ValueError("Packed export does not meet the accuracy and score parity gates")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    for argument in ("source", "packed", "test_split"):
        parser.add_argument(argument, type=Path)
    options = parser.parse_args()
    tf.config.threading.set_intra_op_parallelism_threads(3)
    tf.config.threading.set_inter_op_parallelism_threads(1)
    compare(options.source, options.packed, options.test_split)
