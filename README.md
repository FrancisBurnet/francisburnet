# FrancisBurnet

Source and local tools for the [Francis Burnet AI engineering portfolio](https://francisburnet.com/).

## Purpose

- Host the PHP website that presents the capstone portfolio
- Keep copied capstone source materials inside the same deployable root
- Provide one place for site code, docs, scripts, and datasets used for publishing

## Local Structure

- `web/public` - public PHP entry points and public assets
- `web/includes` - shared PHP includes and configuration
- `Incremental Capstones` - copied source notebooks, datasets, and artifacts grouped by program
- `scripts` - local helper scripts
- `docs` - setup and deployment notes
- `requirements.txt` - Python dependencies for local notebook and artifact workflows

## Local URL

Preferred Herd URL:

```text
https://francisburnet.test
```

Fallback local server:

```powershell
.\scripts\serve-with-herd.ps1
```

See [Herd setup](docs/HERD_SETUP.md) for linking the relocated checkout and restoring the public preview fixtures. Use [the reviewed release procedure](docs/LIVE_DEPLOY.md) for Plesk changes.

## Capstone Coverage

- Applied Data Science with Python: Capstones 1 to 4 plus combined submission assets
- Machine Learning Using Python: Capstone Sessions 5 to 8
- Deep Learning Specialization: Capstone Sessions 9 to 12

## Notes

- The PHP site serves the capstone portfolio, notebooks, and browser demos from `web/public`.
- Analysis and training run in Python notebooks. The public demos use ONNX Runtime Web or TensorFlow.js in the browser and do not require a Python service on Plesk.
- The canonical repository is `https://github.com/FrancisBurnet/francisburnet`. A Git push does not publish to Plesk.
- Capstone 1 Colab launch defaults are wired in source control and point at the public GitHub notebook path on the `main` branch.
- Public-facing notebook and site copy are written as Francis Burnet presenting the work directly.
- Shared metadata, security headers, accessibility helpers, `robots.txt`, and `sitemap.php` now live in source so SEO and hardening changes survive redeploys.
