#!/usr/bin/env python3
"""Black-box tests against the PHP built-in server and its public document root."""

import json
import os
from pathlib import Path
import socket
import subprocess
import time
import unittest
from urllib.error import HTTPError, URLError
from urllib.request import Request, urlopen

BACKEND = Path(__file__).resolve().parents[1]


class ApiTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.servers = []
        for examples in (False, True):
            with socket.socket() as listener:
                listener.bind(("127.0.0.1", 0))
                port = listener.getsockname()[1]
            env = os.environ.copy()
            env.pop("OZ_PORTAL_EXAMPLES", None)
            env.pop("OZ_PORTAL_GITHUB_PREVIEW", None)
            env.pop("OZ_PORTAL_PRIVATE_DIR", None)
            if examples:
                env["OZ_PORTAL_EXAMPLES"] = "1"
            process = subprocess.Popen(
                ["php", "-S", f"127.0.0.1:{port}", "-t", str(BACKEND / "public")],
                env=env,
                stdout=subprocess.DEVNULL,
                stderr=subprocess.DEVNULL,
            )
            base = f"http://127.0.0.1:{port}"
            cls.servers.append((process, base))
            for attempt in range(100):
                try:
                    with urlopen(base + "/php/rest.php?resource=projects", timeout=1):
                        break
                except URLError:
                    if process.poll() is not None or attempt == 99:
                        cls.tearDownClass()
                        raise RuntimeError("PHP test server failed to start")
                    time.sleep(0.05)

    @classmethod
    def tearDownClass(cls):
        for process, _ in cls.servers:
            process.terminate()
            process.wait(timeout=5)

    def request(self, query, examples=False, method="GET"):
        base = self.servers[int(examples)][1]
        request = Request(base + "/php/rest.php" + query, method=method)
        try:
            response = urlopen(request, timeout=3)
        except HTTPError as error:
            response = error
        with response:
            body = json.loads(response.read().decode("utf-8"))
            self.assertEqual(response.headers.get_content_type(), "application/json")
            self.assertEqual(response.headers.get("X-Content-Type-Options"), "nosniff")
            return response.status, response.headers, body

    def test_default_catalog_is_empty(self):
        status, _, body = self.request("?resource=projects")
        self.assertEqual(status, 200)
        self.assertEqual(body, {"apiVersion": 1, "data": [], "updatedAt": None, "stale": False})

    def test_example_catalog_and_project_share_contract(self):
        status, _, body = self.request("?resource=projects", examples=True)
        self.assertEqual(status, 200)
        self.assertEqual(len(body["data"]), 1)
        project = body["data"][0]
        self.assertEqual(set(project), {"slug", "displayName", "summary", "example"})
        self.assertEqual(project["slug"], "beispiel-plugin")
        self.assertIs(project["example"], True)
        status, _, detail = self.request("?resource=project&slug=beispiel-plugin", examples=True)
        self.assertEqual(status, 200)
        self.assertEqual({key: detail["data"][key] for key in project}, project)
        self.assertIsNone(detail["data"]["repositoryUrl"])
        self.assertIsNone(detail["data"]["dependencies"])

    def test_invalid_requests(self):
        for query in (
            "",
            "?resource[]=projects",
            "?resource=projects&unknown=value",
            "?resource=project",
            "?resource=document&slug=beispiel-plugin",
            "?resource=document&slug=beispiel-plugin&type=../../etc/passwd",
            "?resource=releases&slug=beispiel-plugin&page=0",
            "?resource=releases&slug=beispiel-plugin&page=10001",
            "?resource=patchnotes&slug=beispiel-plugin&snapshot=bad",
            "?resource=project&slug[]=beispiel-plugin",
            "?resource=project&slug=../private",
            "?resource=project&slug=https%3A%2F%2Fexample.com",
            "?resource=project&slug=" + "a" * 65,
        ):
            with self.subTest(query=query):
                status, _, body = self.request(query, examples=True)
                self.assertEqual((status, body["error"]["code"]), (400, "invalid_request"))

    def test_unknown_resource_and_project(self):
        for query in ("?resource=unknown", "?resource=project&slug=unknown"):
            with self.subTest(query=query):
                status, _, body = self.request(query, examples=True)
                self.assertEqual((status, body["error"]["code"]), (404, "not_found"))

    def test_example_documents_are_missing(self):
        status, _, body = self.request("?resource=document&slug=beispiel-plugin&type=overview", examples=True)
        self.assertEqual(status, 200)
        self.assertEqual(body["data"]["state"], "missing")
        self.assertIsNone(body["data"]["markdown"])
        self.assertIsNone(body["updatedAt"])

    def test_example_release_and_patch_pages_are_empty(self):
        for resource in ("releases", "patchnotes"):
            with self.subTest(resource=resource):
                status, _, body = self.request("?resource=" + resource + "&slug=beispiel-plugin", examples=True)
                self.assertEqual(status, 200)
                self.assertEqual(body["data"]["items"], [])
                self.assertFalse(body["data"]["pagination"]["hasMore"])
                snapshot = body["data"]["pagination"]["snapshot"]
                status, _, body = self.request("?resource=" + resource + "&slug=beispiel-plugin&page=2&snapshot=" + snapshot, examples=True)
                self.assertEqual(status, 200)
                self.assertEqual(body["data"]["items"], [])
                status, _, body = self.request("?resource=" + resource + "&slug=beispiel-plugin&page=2", examples=True)
                self.assertEqual((status, body["error"]["code"]), (409, "snapshot_expired"))

    def test_other_methods_are_rejected(self):
        status, headers, body = self.request("?resource=projects", method="POST")
        self.assertEqual((status, body["error"]["code"]), (405, "method_not_allowed"))
        self.assertEqual(headers["Allow"], "GET")

    def test_private_sources_are_not_in_document_root(self):
        base = self.servers[0][1]
        with self.assertRaises(HTTPError) as caught:
            urlopen(base + "/private/config/projects.php", timeout=3)
        self.assertEqual(caught.exception.code, 404)


if __name__ == "__main__":
    unittest.main()
