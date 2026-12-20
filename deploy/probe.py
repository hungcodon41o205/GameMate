"""Run from a hosted runner to check the public GameMate installation."""
import http.cookiejar
import re
import sys
import urllib.parse
import urllib.request

host = sys.argv[1].lower()
if not re.fullmatch(r"[a-z0-9][a-z0-9-]*\.alwaysdata\.net", host):
    raise SystemExit("Expected an alwaysdata.net site hostname")
base = "https://" + host

class SiteRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        url = urllib.parse.urlsplit(newurl)
        if url.scheme != "https" or url.netloc != host:
            raise RuntimeError("Off-site or insecure redirect")
        return super().redirect_request(req, fp, code, msg, headers, newurl)

client = urllib.request.build_opener(SiteRedirect(), urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
for path in ("/login", "/gamemate/find", "/register", "/mod/gamemate/graphics/valorant-icon.png"):
    with client.open(base + path, timeout=30) as response:
        data = response.read(2_000_000)
        target = urllib.parse.urlsplit(response.url)
        if response.status != 200:
            raise RuntimeError("HTTP error")
        if path.endswith(".png"):
            if not data.startswith(b"\x89PNG\r\n\x1a\n"):
                raise RuntimeError("Missing plugin icon")
        else:
            if re.search(rb'https?://(?:localhost|127\.0\.0\.1|10\.0\.2\.2)(?:[:/])', data, re.I):
                raise RuntimeError("Found dependency on local computer")
            if b"gamemate" not in data.lower() or b"__elgg_token" not in data:
                raise RuntimeError("Elgg form or GameMate plugin missing")
            if path == "/register":
                if b"gm-register" not in data:
                    raise RuntimeError("Registration not available")
            elif target.path.rstrip("/") != "/login" or b"password" not in data:
                raise RuntimeError("Expected GameMate login")
        print(path, "OK", target.path)
