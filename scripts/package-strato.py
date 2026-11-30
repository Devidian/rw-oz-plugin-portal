#!/usr/bin/env python3
"""Build a local staging tree. This script never contacts a remote server."""

import argparse
import hashlib
from pathlib import Path
import shutil
import sys

ROOT = Path(__file__).resolve().parents[1]
FRONTEND = ROOT / "frontend" / "dist"
BACKEND = ROOT / "backend"
ASSET_EXTENSIONS = {
    ".avif", ".css", ".gif", ".ico", ".jpeg", ".jpg", ".js", ".mjs",
    ".png", ".svg", ".ttf", ".webp", ".woff", ".woff2",
}


def copy_regular(source, target):
    if source.is_symlink() or not source.is_file():
        raise ValueError(f"Expected a regular file: {source}")
    target.parent.mkdir(parents=True, exist_ok=True)
    shutil.copyfile(source, target)
    target.chmod(0o644)


def package(destination):
    if destination.is_symlink() or not destination.is_dir():
        raise ValueError("Destination must be an existing directory, not a symlink")
    destination = destination.resolve(strict=True)
    if destination == ROOT or ROOT in destination.parents:
        raise ValueError("Destination must be outside the repository")
    if any(destination.iterdir()):
        raise ValueError("Destination must be empty")
    if FRONTEND.is_symlink() or not (FRONTEND / "index.html").is_file():
        raise ValueError("A frontend production build is required in frontend/dist")

    webroot = destination / "webroot"
    private = destination / "private"
    webroot.mkdir()
    private.mkdir(mode=0o700)
    copy_regular(FRONTEND / "index.html", webroot / "index.html")
    for name in ("portal-banner.webp", "portal-logo.webp"):
        copy_regular(FRONTEND / name, webroot / name)
    favicon = FRONTEND / "favicon.svg"
    if favicon.exists():
        copy_regular(favicon, webroot / "favicon.svg")

    assets = FRONTEND / "assets"
    if assets.is_symlink() or not assets.is_dir():
        raise ValueError("The production build must include a regular assets directory")
    for source in sorted(assets.rglob("*")):
        relative = source.relative_to(assets)
        if any(part.startswith(".") for part in relative.parts):
            continue
        if source.is_symlink():
            raise ValueError(f"Symlinks are not allowed in assets: {source}")
        if source.is_file() and source.suffix.lower() in ASSET_EXTENSIONS:
            copy_regular(source, webroot / "assets" / relative)

    copy_regular(ROOT / "deploy" / "strato" / ".htaccess", webroot / ".htaccess")
    copy_regular(BACKEND / "public" / "php" / "rest.php", webroot / "php" / "rest.php")
    sources = BACKEND / "private" / "src"
    if sources.is_symlink() or not sources.is_dir():
        raise ValueError("The private PHP source directory is missing")
    for source in sorted(sources.glob("*.php")):
        if source.name.startswith(".") or source.name == "local.php":
            continue
        copy_regular(source, private / "src" / source.name)
    copy_regular(ROOT / "deploy" / "strato" / "projects.php", private / "config" / "projects.php")
    for name in ("cache.php", "runtime.php", "oz-catalog.php"):
        copy_regular(BACKEND / "private" / "config" / name, private / "config" / name)

    files = sorted(path for path in destination.rglob("*") if path.is_file())
    manifest = []
    for path in files:
        digest = hashlib.sha256(path.read_bytes()).hexdigest()
        manifest.append(f"{digest}  {path.relative_to(destination).as_posix()}\n")
    (destination / "SHA256SUMS").write_text("".join(manifest), encoding="utf-8")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("destination", type=Path, help="existing empty directory outside this checkout")
    args = parser.parse_args()
    try:
        package(args.destination)
    except (OSError, ValueError) as error:
        print(f"Packaging failed: {error}", file=sys.stderr)
        return 1
    print(f"Staged locally in {args.destination}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
