#!/usr/bin/env python3
"""Exercise the normal PHP entrypoint with a temporary copy and fixture upstream."""

import hashlib
import hmac
import json
import os
from pathlib import Path
import secrets
import shutil
import socket
import subprocess
import tempfile
import time
import unittest
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode
from urllib.request import Request, urlopen

BACKEND = Path(__file__).resolve().parents[1]
FIXTURE = Path(__file__).with_name("fixtures") / "github-cache.php"


class CacheHttpTest(unittest.TestCase):
    def setUp(self):
        directory = tempfile.TemporaryDirectory(prefix="oz-portal-cache-http-")
        self.addCleanup(directory.cleanup)
        self.root = Path(directory.name) / "backend"
        public = self.root / "plugins"
        private = self.root / "plugins-private"
        shutil.copytree(BACKEND / "public", public)
        shutil.copytree(BACKEND / "private", private, ignore=shutil.ignore_patterns("local.php"))
        source = private / "src"
        shutil.copyfile(FIXTURE, source / FIXTURE.name)
        transport = source / "github-client.php"
        signature = "public function get($path, $timeout = 15, $conditionalEtag = null)\n    {"
        original = transport.read_text()
        self.assertEqual(original.count(signature), 1)
        transport.write_text(original.replace(
            signature, signature + "\n        require_once __DIR__ . '/github-cache.php';"
            "\n        return cacheFixture($path, $conditionalEtag);", 1,
        ))
        self.secret = secrets.token_hex(32)
        configuration = private / "config/local.php"
        configuration.write_text("""<?php
return array(
    'projects' => array(
        array('slug'=>'fixture','displayName'=>'Fixture','summary'=>null,'example'=>true,'repository'=>'Fixture/Portal'),
        array('slug'=>'other','displayName'=>'Other','summary'=>null,'example'=>true,'repository'=>'Fixture/Other'),
    ),
    'refreshSecret' => '%s',
);
""" % self.secret)
        configuration.chmod(0o600)
        self.set_upstream(1)
        environment = os.environ.copy()
        environment.pop("OZ_PORTAL_CACHE_DIR", None)
        environment.pop("OZ_PORTAL_PRIVATE_DIR", None)
        environment.pop("OZ_PORTAL_REFRESH_SECRET", None)
        environment.pop("OZ_PORTAL_GITHUB_TOKEN", None)
        with socket.socket() as listener:
            listener.bind(("127.0.0.1", 0))
            port = listener.getsockname()[1]
        self.url = f"http://127.0.0.1:{port}/php/rest.php"
        process = subprocess.Popen(
            ["php", "-S", f"127.0.0.1:{port}", "-t", str(public)],
            env=environment, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
        )
        self.addCleanup(process.wait, timeout=5)
        self.addCleanup(process.terminate)
        for _ in range(100):
            try:
                if self.request("projects")[0] == 200:
                    break
            except URLError:
                if process.poll() is not None:
                    self.fail("PHP cache test server stopped")
                time.sleep(0.05)
        else:
            self.fail("PHP cache test server did not start")

    def set_upstream(self, version, portal_down=False):
        state = {
            "Portal": {"version": version, "down": portal_down},
            "Other": {"version": version, "down": False},
        }
        (self.root / "fixture-state.json").write_text(json.dumps(state))

    def request(self, resource, parameters=None, body=None, headers=None):
        query = urlencode({"resource": resource, **(parameters or {})})
        request = Request(self.url + "?" + query, data=body, headers=headers or {})
        try:
            response = urlopen(request, timeout=8)
        except HTTPError as error:
            response = error
        with response:
            self.assertEqual(response.headers.get_content_type(), "application/json")
            self.assertEqual(response.headers.get("Cache-Control"), "no-store")
            return response.status, response.headers, json.load(response)

    def refresh(self, event_id, repository="Fixture/Portal", timestamp=None, valid=True):
        timestamp = int(time.time()) if timestamp is None else timestamp
        tag = "fixture-v2"
        body = json.dumps(dict(timestamp=timestamp, repository=repository, tag=tag, eventId=event_id))
        canonical = "\n".join(["v1", str(timestamp), repository, tag, event_id])
        digest = hmac.new(self.secret.encode(), canonical.encode(), hashlib.sha256).hexdigest()
        return self.request("refresh", body=body.encode(), headers={
            "Content-Type": "application/json",
            "X-OZ-Portal-Signature": "sha256=" + (digest if valid else "0" * 64),
        })

    def document(self, slug="fixture", document_type="readme"):
        status, _, body = self.request("document", {"slug": slug, "type": document_type})
        self.assertEqual(status, 200, body)
        return body

    def upstream_requests(self):
        return [json.loads(line) for line in (self.root / "fixture-requests.log").read_text().splitlines()]

    def test_persistent_freshness_refresh_and_stale_fallback(self):
        original = self.document()
        other = self.document("other")
        self.assertTrue((self.root / "plugins-data").is_dir())
        self.assertFalse((self.root / "plugins/var").exists())
        first_count = len(self.upstream_requests())
        self.set_upstream(2)
        self.assertEqual(self.document(), original)
        self.assertEqual(self.document("other"), other)
        self.assertEqual(len(self.upstream_requests()), first_count)
        self.assertEqual(self.refresh("delivery:1")[0], 202)
        self.assertEqual(self.refresh("delivery:1")[0], 401)

        refreshed = self.document()
        self.assertEqual(refreshed["data"]["markdown"], "# Fixture Portal 2")
        self.assertFalse(refreshed["stale"])
        self.assertEqual(self.document("other"), other)
        new_requests = self.upstream_requests()[first_count:]
        self.assertTrue(new_requests and all(call["repository"] == "Portal" for call in new_requests))
        self.assertTrue(any(call["conditional"] for call in new_requests))

        self.set_upstream(3, portal_down=True)
        self.assertEqual(self.refresh("delivery:2")[0], 202)
        stale = self.document()
        self.assertEqual(stale["data"], refreshed["data"])
        self.assertEqual(stale["updatedAt"], refreshed["updatedAt"])
        self.assertTrue(stale["stale"])
        after_failure = len(self.upstream_requests())
        self.assertEqual(self.document(), stale)
        self.assertEqual(len(self.upstream_requests()), after_failure)
        status, _, body = self.request("document", {"slug": "fixture", "type": "installation"})
        self.assertEqual((status, body["error"]["code"]), (503, "upstream_unavailable"))

    def test_refresh_http_contract(self):
        status, headers, _ = self.request("refresh")
        self.assertEqual((status, headers.get("Allow")), (405, "POST"))
        self.assertEqual(self.request("refresh", body=b"{}")[0], 415)
        self.assertEqual(self.request("refresh", body=b"x" * 2049, headers={"Content-Type": "application/json"})[0], 413)
        self.assertEqual(self.refresh("invalid", valid=False)[0], 401)
        self.assertEqual(self.refresh("expired", timestamp=int(time.time()) - 301)[0], 401)
        self.assertEqual(self.refresh("unknown", repository="Fixture/Unknown")[0], 401)
        self.assertEqual(self.refresh("shared:1")[0], 202)
        status, _, result = self.refresh("shared:1", repository="Fixture/Other")
        self.assertEqual(status, 202)
        self.assertEqual(result["data"], {"accepted": True, "slug": "other"})
        self.assertFalse((self.root / "plugins/var").exists())

    def test_refresh_changes_pagination_generation(self):
        def releases(**parameters):
            return self.request("releases", {"slug": "fixture", **parameters})

        status, _, first = releases()
        self.assertEqual(status, 200, first)
        old_snapshot = first["data"]["pagination"]["snapshot"]
        status, _, second = releases(page=2, snapshot=old_snapshot)
        self.assertEqual(status, 200, second)
        self.assertEqual(second["data"]["items"][0]["bodyMarkdown"], "Fixture notes 1")
        calls = len(self.upstream_requests())
        self.assertEqual(releases(page=2, snapshot=old_snapshot)[2], second)
        self.assertEqual(len(self.upstream_requests()), calls)

        self.set_upstream(2)
        self.assertEqual(self.refresh("release-snapshot")[0], 202)
        status, _, conflict = releases(page=2, snapshot=old_snapshot)
        self.assertEqual((status, conflict["error"]["code"]), (409, "snapshot_expired"))
        status, _, first = releases()
        self.assertEqual(status, 200, first)
        new_snapshot = first["data"]["pagination"]["snapshot"]
        self.assertNotEqual(old_snapshot, new_snapshot)
        status, _, second = releases(page=2, snapshot=new_snapshot)
        self.assertEqual(status, 200, second)
        self.assertEqual(second["data"]["items"][0]["bodyMarkdown"], "Fixture notes 2")

    def test_patch_pages_share_normalized_history_and_stale_fallback(self):
        def patches(**parameters):
            return self.request("patchnotes", {"slug": "fixture", **parameters})

        status, _, first = patches()
        self.assertEqual(status, 200, first)
        self.assertTrue(first["data"]["pagination"]["hasMore"])
        snapshot = first["data"]["pagination"]["snapshot"]
        cold_count = len(self.upstream_requests())
        self.assertEqual(cold_count, 11)
        self.assertFalse(any(call["resource"].startswith("git/ref/") for call in self.upstream_requests()))
        status, _, second = patches(page=2, snapshot=snapshot)
        self.assertEqual(status, 200, second)
        self.assertTrue(second["data"]["items"][0]["continuedFromPrevious"])
        self.assertEqual(len(self.upstream_requests()), cold_count)
        self.assertEqual(patches(page=2, snapshot=snapshot)[2], second)
        self.assertEqual(len(self.upstream_requests()), cold_count)

        self.set_upstream(2)
        self.assertEqual(self.refresh("patch-updated")[0], 202)
        status, _, conflict = patches(page=2, snapshot=snapshot)
        self.assertEqual((status, conflict["error"]["code"]), (409, "snapshot_expired"))
        updated = patches()[2]
        snapshot = updated["data"]["pagination"]["snapshot"]
        second = patches(page=2, snapshot=snapshot)[2]

        self.set_upstream(3, portal_down=True)
        self.assertEqual(self.refresh("patch-stale")[0], 202)
        status, _, stale = patches(page=2, snapshot=snapshot)
        self.assertEqual(status, 200, stale)
        self.assertTrue(stale["stale"])
        self.assertEqual(stale["data"], second["data"])
        failed_count = len(self.upstream_requests())
        self.assertEqual(patches(page=2, snapshot=snapshot)[2], stale)
        self.assertEqual(len(self.upstream_requests()), failed_count)

    def test_project_uses_github_latest_endpoint_without_listing_releases(self):
        status, _, project = self.request("project", {"slug": "fixture"})
        self.assertEqual(status, 200, project)
        self.assertEqual(project["data"]["latestStableRelease"]["tag"], "fixture-v12")
        requests = self.upstream_requests()
        self.assertEqual(len(requests), 5)
        resources = [call["resource"] for call in requests]
        self.assertIn("releases/latest", resources)
        self.assertNotIn("releases", resources)
        self.assertEqual(self.request("project", {"slug": "fixture"})[0], 200)
        self.assertEqual(len(self.upstream_requests()), len(requests))


if __name__ == "__main__":
    unittest.main()
