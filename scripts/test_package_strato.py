#!/usr/bin/env python3

import hashlib
import importlib.util
from pathlib import Path
import sys
import tempfile
import unittest

SCRIPT = Path(__file__).with_name("package-strato.py")
sys.dont_write_bytecode = True
SPEC = importlib.util.spec_from_file_location("package_strato", SCRIPT)
packager = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(packager)


class PackageTest(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory(prefix="oz-package-test-")
        base = Path(self.temporary.name)
        self.root = base / "checkout"
        self.dist = self.root / "frontend" / "dist"
        self.backend = self.root / "backend"
        files = {
            "frontend/dist/index.html": "<html></html>",
            "frontend/dist/favicon.svg": "<svg></svg>",
            "frontend/dist/portal-banner.webp": "example banner",
            "frontend/dist/portal-logo.webp": "example logo",
            "frontend/dist/assets/main.js": "application",
            "frontend/dist/assets/main.js.map": "source map",
            "frontend/dist/assets/.secret.js": "hidden",
            "backend/public/php/rest.php": "<?php",
            "backend/private/src/service.php": "<?php",
            "backend/private/src/local.php": "SECRET",
            "backend/private/config/cache.php": "<?php return array();",
            "backend/private/config/runtime.php": "<?php return array();",
            "backend/private/config/oz-catalog.php": "<?php return array();",
            "backend/private/config/local.php": "SECRET",
            "deploy/strato/.htaccess": "Options -Indexes",
            "deploy/strato/projects.php": "<?php return array();",
        }
        for name, content in files.items():
            path = self.root / name
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text(content, encoding="utf-8")
        self.destination = base / "stage"
        self.destination.mkdir()
        self.previous = (packager.ROOT, packager.FRONTEND, packager.BACKEND)
        packager.ROOT, packager.FRONTEND, packager.BACKEND = self.root, self.dist, self.backend

    def tearDown(self):
        packager.ROOT, packager.FRONTEND, packager.BACKEND = self.previous
        self.temporary.cleanup()

    def test_package_contents_and_manifest(self):
        packager.package(self.destination)
        actual = {
            path.relative_to(self.destination).as_posix()
            for path in self.destination.rglob("*")
            if path.is_file()
        }
        self.assertEqual(actual, {
            "webroot/index.html", "webroot/favicon.svg", "webroot/assets/main.js",
            "webroot/portal-banner.webp", "webroot/portal-logo.webp",
            "webroot/.htaccess", "webroot/php/rest.php", "private/src/service.php",
            "private/config/projects.php", "private/config/cache.php", "private/config/runtime.php",
            "private/config/oz-catalog.php", "SHA256SUMS",
        })
        entries = (self.destination / "SHA256SUMS").read_text(encoding="utf-8").splitlines()
        self.assertEqual(len(entries), len(actual) - 1)
        for entry in entries:
            digest, name = entry.split("  ", 1)
            self.assertEqual(digest, hashlib.sha256((self.destination / name).read_bytes()).hexdigest())

    def test_nonempty_and_inside_checkout_are_rejected(self):
        (self.destination / "existing").write_text("untouched")
        with self.assertRaises(ValueError):
            packager.package(self.destination)
        self.assertEqual((self.destination / "existing").read_text(), "untouched")
        inside = self.root / "stage"
        inside.mkdir()
        with self.assertRaises(ValueError):
            packager.package(inside)

    def test_asset_symlink_is_rejected(self):
        (self.dist / "assets" / "link.js").symlink_to(self.dist / "assets" / "main.js")
        with self.assertRaises(ValueError):
            packager.package(self.destination)


if __name__ == "__main__":
    unittest.main()
