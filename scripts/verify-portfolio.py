"""Run read-only browser smoke checks against the live site or local PHP preview."""

import argparse
from base64 import b64decode
from csv import DictReader
from datetime import date, datetime, timezone
import json
from math import isclose
from pathlib import Path
import re
import socket
import ssl
from statistics import median
from urllib.parse import parse_qs, urlencode, urljoin, urlsplit
from urllib.robotparser import RobotFileParser
from xml.etree import ElementTree

from playwright.sync_api import Error as PlaywrightError, expect, sync_playwright


DEMO_PATHS = (
    "/autonomous-driving-demo.php",
    "/face-mask-demo.php",
    "/vessel-demo.php",
)
RESULT = re.compile("Top result|Low-confidence result")
SITEMAP_NS = "{http://www.sitemaps.org/schemas/sitemap/0.9}"
LIVE_ORIGIN = "https://francisburnet.com"


def verify_live_transport(request):
    context = ssl.create_default_context()
    canonical = LIVE_ORIGIN + "/projects.php?source=transport%2Bcheck"
    for hostname in ("francisburnet.com", "www.francisburnet.com"):
        with socket.create_connection((hostname, 443), timeout=10) as connection:
            with context.wrap_socket(connection, server_hostname=hostname) as tls:
                certificate = tls.getpeercert()
                expires = datetime.fromtimestamp(ssl.cert_time_to_seconds(certificate["notAfter"]), timezone.utc)
                assert tls.version() in ("TLSv1.2", "TLSv1.3"), (hostname, tls.version())
                print(f"PASS trusted TLS on {hostname} ({tls.version()}, certificate expires {expires.isoformat()})")
        url = f"http://{hostname}/projects.php?source=transport%2Bcheck"
        for _ in range(3):
            if url == canonical:
                break
            response = request.head(url, max_redirects=0, timeout=10_000)
            assert response.status in (301, 308) and "location" in response.headers, (url, response.status)
            url = urljoin(url, response.headers["location"])
            current = urlsplit(url)
            assert current.scheme == "https" and current.netloc in ("francisburnet.com", "www.francisburnet.com"), url
            assert current.path == "/projects.php" and current.query == "source=transport%2Bcheck" and not current.fragment, url
        assert url == canonical, (hostname, url)
    response = request.head(canonical, max_redirects=0, timeout=10_000)
    assert response.status == 200, response.status
    transport = response.headers.get("strict-transport-security", "")
    max_age = re.search(r"(?:^|;)\s*max-age\s*=\s*(\d+)\s*(?:;|$)", transport, flags=re.IGNORECASE)
    assert max_age and int(max_age[1]) > 0, transport
    print("PASS both HTTP hosts redirect permanently to the canonical HTTPS host with the query intact, and HSTS is active")


def measure_mobile_performance(browser, origin):
    routes = ("/", DEMO_PATHS[0], DEMO_PATHS[2], DEMO_PATHS[1])
    runs = {route: [] for route in routes}
    print(f"Chrome {browser.version}; 390x844 at 2x, 120 ms latency, 1.6 Mbps down, 4x CPU", flush=True)
    for route in routes * 3:
        with browser.new_page(viewport={"width": 390, "height": 844}, device_scale_factor=2,
                              is_mobile=True, has_touch=True) as page:
            cdp = page.context.new_cdp_session(page)
            cdp.send("Network.enable")
            cdp.send("Network.setCacheDisabled", {"cacheDisabled": True})
            cdp.send("Network.emulateNetworkConditions", {
                "offline": False, "latency": 120, "downloadThroughput": 200_000, "uploadThroughput": 96_000,
            })
            cdp.send("Emulation.setCPUThrottlingRate", {"rate": 4})
            page.add_init_script("""(() => {
                new PerformanceObserver(list => {
                    window.portfolioLabLcp = list.getEntries().at(-1).startTime;
                }).observe({type: 'largest-contentful-paint', buffered: true});
            })()""")
            premature = []
            page.on("request", lambda request: premature.append(request.url) if (
                "/demo-runtime.php?" in request.url or "/assets/models/" in request.url
            ) else None)
            assert page.goto(origin + route, wait_until="load", timeout=45_000).ok, route
            page.wait_for_function("window.portfolioLabLcp > 0", timeout=10_000)
            # Observe late font paints and lazy resources over the same post-load window.
            page.wait_for_timeout(2000)
            lcp = page.evaluate("window.portfolioLabLcp")
            transfer = """() => performance.getEntriesByType('resource').reduce((total, entry) => total + entry.transferSize, 0)"""
            top = page.evaluate(transfer)
            child = sum(frame.evaluate(transfer) for frame in page.main_frame.child_frames)
            assert not premature, (route, premature)
            runs[route].append((lcp, top, child))
            print(f"{route}: {lcp:.0f} ms LCP, {top:,} B top resources, {child:,} B frame resources", flush=True)
    for route, samples in runs.items():
        lcp, top, child = (round(median(values)) for values in zip(*samples))
        print(f"{route} median: {lcp:,} ms LCP, {top:,} B top resources, {child:,} B frame resources")
    print("PASS no inference model or runtime requests before input in all 12 cold loads")


def verify_pages(page, origin):
    sitemap = page.request.get(origin + "/sitemap.php")
    assert sitemap.ok, sitemap.status
    entries = ElementTree.fromstring(sitemap.body()).findall(SITEMAP_NS + "url")
    urls = [entry.findtext(SITEMAP_NS + "loc") for entry in entries]
    assert urls and len(urls) == len(set(urls))
    dated_routes = {
        entry.findtext(SITEMAP_NS + "loc").removeprefix(origin): entry.findall(SITEMAP_NS + "lastmod")
        for entry in entries if entry.find(SITEMAP_NS + "lastmod") is not None
    }
    assert set(dated_routes) >= {"/", "/projects.php", "/capstone-session-9.php", "/capstone-session-10.php", *DEMO_PATHS}
    today = datetime.now(timezone.utc).date()
    for path, dates in dated_routes.items():
        assert len(dates) == 1 and re.fullmatch(r"\d{4}-\d{2}-\d{2}", dates[0].text or ""), path
        assert date.fromisoformat(dates[0].text) <= today, path
    assert origin + "/who-is-francis-burnet.php" in urls
    public_origin = LIVE_ORIGIN
    is_preview = origin != public_origin
    assert ("noindex" in sitemap.headers.get("x-robots-tag", "")) == is_preview
    alias = page.request.get(origin + "/index.php?preview=1", max_redirects=0)
    assert alias.status == 301 and alias.headers["location"] == origin + "/?preview=1"
    retired = origin + "/capstone-template.php?source=legacy"
    hub = origin + "/incremental-capstone.php?source=legacy"
    for method in ("GET", "HEAD", "POST"):
        alias = page.request.fetch(retired, method=method, max_redirects=0)
        assert alias.status == 301 and alias.headers["location"] == hub, (method, alias.status, alias.headers)
    hub_reply = page.request.get(retired)
    assert hub_reply.status == 200 and hub_reply.url == hub and "Run Capstone" not in hub_reply.text()
    robots_response = page.request.get(origin + "/robots.txt")
    assert robots_response.ok
    robots = RobotFileParser()
    robots.parse(robots_response.text().splitlines())
    expected_sitemap = public_origin + "/sitemap.php"
    assert expected_sitemap in (robots.site_maps() or []), expected_sitemap
    seen_titles = set()
    seen_descriptions = set()
    for url in urls:
        assert url.startswith(origin + "/") and robots.can_fetch("Googlebot", url), url
        reply = page.request.get(url, max_redirects=0)
        assert reply.status == 200, (url, reply.status)
        title, canonical, description, headings, skip_targets = page.evaluate(
            """html => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                return [doc.title, doc.querySelector('link[rel=canonical]')?.href,
                    doc.querySelector('meta[name=description]')?.content, doc.querySelectorAll('main h1').length,
                    doc.querySelector('a.skip-link[href="#main-content"]') &&
                        doc.querySelectorAll('main#main-content[tabindex="-1"]').length];
            }""",
            reply.text(),
        )
        assert title and title not in seen_titles and canonical == url and description and headings == 1, url
        assert skip_targets == 1, (url, "Missing or duplicate focusable skip-link target")
        assert description not in seen_descriptions, url
        assert ("noindex" in reply.headers.get("x-robots-tag", "")) == is_preview, url
        assert "hello@francisburnet.com" not in reply.text(), url
        seen_titles.add(title)
        seen_descriptions.add(description)
    print(f"PASS {len(urls)} canonical sitemap pages, {len(dated_routes)} valid lastmod dates, and focusable skip targets")
    return robots


def verify_index_boundaries(page, origin, robots):
    artifact = "/artifact.php?" + urlencode(
        {"path": "Incremental Capstones/Machine Learning Using Python/Capstone Session 8/ratings.csv"}
    )
    for path, status, content_type in (
        (artifact, 200, "text/csv"),
        (artifact + "&download=1", 200, "text/csv"),
        (artifact + "&mode=view", 200, "text/html"),
        (artifact + "&mode=view&embed=1", 200, "text/html"),
        ("/session-10-sample.php?id=s01", 200, "image/"),
        ("/vessel-sample.php?id=v01", 200, "image/"),
        ("/demo-runtime.php?asset=ort-1-31-1-wasm", 200, "application/wasm"),
        ("/artifact.php", 400, None),
        ("/session-10-sample.php?id=invalid", 404, None),
        ("/vessel-sample.php?id=invalid", 404, None),
        ("/session-10-mask-test.php", 200, "text/html"),
    ):
        url = origin + path
        assert robots.can_fetch("Googlebot", url), path
        reply = page.request.head(url)
        assert reply.status == status and "noindex" in reply.headers.get("x-robots-tag", ""), (path, reply.status)
        if content_type:
            assert reply.headers.get("content-type", "").startswith(content_type), (path, reply.headers)
        if "&download=1" in path:
            assert reply.headers.get("content-disposition", "").startswith("attachment"), path

    for path in (
        "/assets/demos/autonomous-driving-classifier.html",
        "/assets/demos/automating-port-operations-detector.html",
        "/assets/demos/session-10-maskdetector.html",
    ):
        url = origin + path
        assert robots.can_fetch("Googlebot", url)
        reply = page.request.get(url)
        assert reply.ok
        rule = page.evaluate(
            """html => new DOMParser().parseFromString(html, 'text/html')
                .querySelector('meta[name=robots]')?.content""",
            reply.text(),
        )
        assert rule and "noindex" in rule, path
    print("PASS discoverable noindex directives on artifact, sample, and embed routes")


def verify_canonical_aliases(page, origin):
    for alias, target in (
        ("/index.php/old", "/"),
        ("/projects.php/", "/projects.php"),
        ("/projects.php/old", "/projects.php"),
        ("/capstone-session-10.php/old", "/capstone-session-10.php"),
        ("/face-mask-demo.php/old", "/face-mask-demo.php"),
        ("/landsc8pe/index.php/old", "/landsc8pe.php"),
        ("/sitemap.php/old", "/sitemap.php"),
    ):
        query = "?source=test%2Balias&view=brief"
        for method in ("GET", "HEAD"):
            reply = page.request.fetch(origin + alias + query, method=method, max_redirects=0)
            assert reply.status == 301 and reply.headers.get("location") == origin + target + query, (alias, method, reply.status, reply.headers)
        reply = page.request.get(origin + target + query, max_redirects=0)
        assert reply.ok, (target, reply.status)

    if origin == "https://francisburnet.com":
        for alias, target in (("/projects.php/old", "/projects.php"), ("/sitemap.php", "/sitemap.php")):
            reply = page.request.head("https://www.francisburnet.com" + alias + "?source=www", max_redirects=0)
            assert reply.status == 301 and reply.headers.get("location") == origin + target + "?source=www", alias
    print("PASS permanent PHP alias redirects, query preservation, and unchanged canonical routes")


def verify_skip_link_keyboard(browser, origin):
    for width, height, javascript in ((1440, 900, True), (320, 568, False)):
        with browser.new_page(viewport={"width": width, "height": height}, java_script_enabled=javascript) as page:
            for path in ("/", "/projects.php", "/face-mask-demo.php", "/contact.php"):
                assert page.goto(origin + path, wait_until="load").ok
                page.keyboard.press("Tab")
                skip_link = page.get_by_role("link", name="Skip to main content")
                expect(skip_link).to_be_focused()
                expect(skip_link).to_be_in_viewport(ratio=1)
                page.keyboard.press("Enter")
                expect(page).to_have_url(origin + path + "#main-content")
                main = page.get_by_role("main")
                expect(main).to_be_focused()
                expect(main.get_by_role("heading", level=1)).to_be_in_viewport()
    print("PASS first Tab reaches the visible skip link and Enter focuses main, including without JavaScript")


def verify_error_recovery(page, origin):
    browser_width = 320
    page.set_viewport_size({"width": browser_width, "height": 844})
    parent = "/autonomous-driving-capstone.php#crash-record-charts"
    missing = origin + "/artifact.php?" + urlencode({
        "path": "Projects/portfolio-smoke-missing-artifact.csv", "mode": "view", "return": parent,
    })
    response = page.goto(missing)
    assert response.status == 404 and "noindex" in response.headers["x-robots-tag"]
    assert response.headers["cache-control"] == "no-store"
    heading = page.get_by_role("heading", name="Artifact unavailable", exact=True)
    expect(heading).to_be_visible()
    skip_link = page.get_by_role("link", name="Skip to main content")
    page.keyboard.press("Tab")
    expect(skip_link).to_be_focused()
    page.keyboard.press("Enter")
    expect(page.get_by_role("main")).to_be_focused()
    assert page.evaluate("document.documentElement.scrollWidth") == browser_width
    page.get_by_role("link", name=re.compile("Back to Autonomous Driving")).press("Enter")
    expect(page).to_have_url(origin + parent)

    embedded = page.goto(missing + "&embed=1")
    assert embedded.status == 404
    expect(heading).to_be_visible()
    assert page.locator("header").count() == 0
    expect(page.get_by_role("link", name="Browse projects")).to_have_attribute("target", "_top")

    invalid = page.request.get(origin + "/artifact.php?mode=view&path%5B%5D=bad")
    assert invalid.status == 400 and "Artifact unavailable" in invalid.text()
    raw = page.request.get(missing + "&download=1")
    assert raw.status == 404 and raw.headers["content-type"].startswith("text/plain")
    assert "content-disposition" not in raw.headers

    for missing_path in ("/portfolio-smoke/unavailable-page", "/assets/demos/portfolio-smoke-missing.html"):
        broken = origin + missing_path
        head = page.request.head(broken, max_redirects=0)
        assert head.status == 404 and not head.body(), (broken, head.status)
        response = page.goto(broken, wait_until="load")
        assert response.status == 404 and page.url == broken
        expect(page.locator('meta[name="robots"]')).to_have_attribute("content", "noindex, follow")
        expect(page.get_by_role("heading", name="Page not found", exact=True)).to_be_visible()
        expect(page.locator('link[rel="icon"]')).to_have_attribute("href", "/assets/images/fb-favicon-96.png")
        mark = page.locator("header img")
        expect(mark).to_have_attribute("src", "/assets/images/fb-favicon-96.png")
        assert mark.evaluate("async img => { await img.decode(); return img.naturalWidth === 96; }")
        assert page.evaluate("document.documentElement.scrollWidth") == browser_width
        home_link = page.get_by_role("link", name="Francis Burnet", exact=True)
        home_link.focus()
        expect(home_link).to_be_focused()
        page.get_by_role("link", name="Browse projects").press("Enter")
        expect(page).to_have_url(origin + "/projects.php")
    print("PASS 404 status on missing pages and assets, responsive recovery links, and keyboard navigation")
    print("PASS unavailable artifact preview, embedded and raw error responses, and keyboard return")


def verify_pdf_preview(browser, origin):
    pdf = "Projects/Deep Learning Specialization/Autonomous Driving Capstone/writeup/Autonomous_Driving_Writeup.pdf"
    view = origin + "/artifact.php?" + urlencode({"path": pdf, "mode": "view"})
    page = browser.new_page(viewport={"width": 320, "height": 844}, device_scale_factor=2)
    try:
        page.route("https://cdnjs.cloudflare.com/**", lambda route: route.abort())
        requests = []
        page.on("request", lambda r: requests.append(r.url) if "pdfjs-" in r.url else None)
        status = page.get_by_role("status")
        assert page.goto(view).ok
        expect(status).to_have_text("Page 1 of 4", timeout=30_000)
        canvas = page.get_by_role("img", name=re.compile("Visual preview of PDF page"))
        previous = page.get_by_role("button", name="Previous page")
        next_page = page.get_by_role("button", name="Next page")
        expect(previous).to_have_attribute("aria-disabled", "true")
        assert all(u.startswith(origin + "/demo-runtime.php?") for u in requests) and len(set(requests)) == 2
        assert page.evaluate("document.documentElement.scrollWidth === 320")
        for number in range(1, 5):
            expect(status).to_have_text(f"Page {number} of 4")
            expect(canvas).to_have_count(1)
            expect(canvas).to_have_attribute("aria-label", f"Visual preview of PDF page {number}")
            assert canvas.evaluate("""el => {
                const pixels = el.getContext('2d').getImageData(0, 0, el.width, el.height).data;
                return el.width > el.clientWidth && pixels.some((value, i) => i % 4 !== 3 && value < 128);
            }"""), number
            summary = page.get_by_text(f"Page {number} text", exact=True)
            assert summary.evaluate("""node => Boolean(node.compareDocumentPosition(
                document.getElementById('pdf-viewer')) & Node.DOCUMENT_POSITION_FOLLOWING)""")
            summary.press("Enter")
            expect(summary).to_be_focused()
            expect(page.locator("#pdf-page-text")).to_be_visible()
            assert len(page.locator("#pdf-page-text").inner_text().strip()) > 80
            summary.press("Enter")
            if number < 4:
                next_page.press("Enter")
                expect(next_page).to_be_focused()
        expect(next_page).to_have_attribute("aria-disabled", "true")
        previous.press("Enter")
        expect(status).to_have_text("Page 3 of 4")
        expect(previous).to_be_focused()

        original = page.get_by_role("link", name="Open original PDF (new tab)")
        original_path = urljoin(view, original.get_attribute("href"))
        download = urljoin(view, page.get_by_role("link", name="Download Original File").get_attribute("href"))
        assert page.goto(view + "&embed=1", wait_until="load").ok
        page.set_viewport_size({"width": 320, "height": 568})
        expect(status).to_have_text("Page 1 of 4")
        summary = page.locator("#pdf-page-text-label")
        expect(summary).to_be_in_viewport(ratio=1)
        next_page.focus()
        page.keyboard.press("Tab")
        expect(summary).to_be_focused()
        page.keyboard.press("Enter")
        first_text = page.locator("#pdf-page-text").inner_text()
        assert first_text.strip()
        page.keyboard.press("Shift+Tab")
        expect(next_page).to_be_focused()
        page.keyboard.press("Enter")
        expect(status).to_have_text("Page 2 of 4")
        expect(next_page).to_be_focused()
        expect(summary).to_have_text("Page 2 text")
        expect(page.locator("#pdf-page-text")).to_be_visible()
        assert page.locator("#pdf-page-text").inner_text() != first_text
        assert page.evaluate("document.documentElement.scrollWidth === 320")

        for url in (original_path, download):
            response = page.request.head(url)
            assert response.ok and response.headers["content-type"] == "application/pdf"
            assert ("content-disposition" in response.headers) == (url == download)

        runtime = re.compile(r"/demo-runtime\.php\?asset=pdfjs-4-4-168$")
        page.route(runtime, lambda route: route.abort())
        assert page.goto(view + "&embed=1").ok
        expect(status).to_contain_text("The PDF preview could not load")
        expect(original).to_be_visible()
        expect(canvas).to_have_count(0)
        with page.expect_response(re.compile(r"/demo-runtime\.php\?asset=pdfjs-4-4-168&retry=1$")) as response:
            page.get_by_role("button", name="Retry PDF preview").press("Enter")
        assert response.value.ok
        expect(status).to_have_text("Page 1 of 4")
        expect(status).to_be_focused()

        page.unroute(runtime)
        worker = re.compile(r"/demo-runtime\.php\?asset=pdfjs-4-4-168-worker$")
        page.route(worker, lambda route: route.abort())
        assert page.goto(view + "&embed=1").ok
        expect(status).to_contain_text("The PDF preview could not load", timeout=25_000)
        with page.expect_response(re.compile(r"/demo-runtime\.php\?asset=pdfjs-4-4-168-worker&retry=1$")) as response:
            page.get_by_role("button", name="Retry PDF preview").press("Enter")
        assert response.value.ok
        expect(status).to_have_text("Page 1 of 4")
        expect(status).to_be_focused()
    finally:
        page.close()
    print("PASS first-party PDF rendering, keyboard pagination and text, original file and outage fallback")


def verify_pdf_preview_stall(browser, origin):
    pdf_path = "Projects/Deep Learning Specialization/Autonomous Driving Capstone/writeup/Autonomous_Driving_Writeup.pdf"
    raw = origin + "/artifact.php?" + urlencode({"path": pdf_path})
    for suffix in ("", "&embed=1"):
        page = browser.new_page(viewport={"width": 320, "height": 844})
        held = []
        try:
            page.route(raw, lambda route: held.append(route) if not held else route.continue_())
            page.add_init_script("""(() => {
                const schedule = window.setTimeout;
                window.setTimeout = (fn, delay, ...args) =>
                    schedule(fn, delay === 20000 ? 2500 : delay, ...args);
            })()""")
            with page.expect_event("requestfailed", lambda request: request.url == raw, timeout=12_000) as aborted:
                assert page.goto(raw + "&mode=view" + suffix).ok
                expect(page.get_by_role("status")).to_have_text("Loading PDF preview...")
            assert aborted.value.url == raw and len(held) == 1
            status = page.get_by_role("status")
            expect(status).to_contain_text("The PDF preview took too long to load")
            expect(page.get_by_role("link", name="Open original PDF (new tab)")).to_be_visible()
            retry = page.get_by_role("button", name="Retry PDF preview")
            with page.expect_response(raw) as response:
                retry.press("Enter")
            assert response.value.ok
            expect(status).to_have_text("Page 1 of 4")
            expect(status).to_be_focused()
            expect(retry).to_be_hidden()
            page.get_by_role("button", name="Next page").press("Enter")
            expect(status).to_have_text("Page 2 of 4")
            assert page.evaluate("document.documentElement.scrollWidth === 320")
        finally:
            for route in held:
                try:
                    route.abort()
                except PlaywrightError:
                    pass  # The browser may have already discarded this interception.
            page.close()
    print("PASS standalone and embedded PDF timeouts cancel the stalled request and recover by keyboard")


def verify_pdf_preview_resize(browser, origin):
    for inline in (False, True):
        page = browser.new_page(viewport={"width": 320, "height": 844}, device_scale_factor=2)
        try:
            pdf_requests = []
            page.on("request", lambda request: pdf_requests.append(request.url) if (
                urlsplit(request.url).path == "/artifact.php" and "mode=view" not in request.url
            ) else None)
            assert page.goto(origin + "/capstone-1.php").ok
            if inline:
                disclosure = page.locator("[data-pdf-disclosure]")
                disclosure.locator("summary").press("Enter")
                frame = disclosure.locator("iframe")
                document = frame.content_frame
            else:
                page.get_by_role("link", name="Open PDF Viewer").press("Enter")
                document = page

            status = document.locator("#pdf-status")
            expect(status).to_have_text(re.compile(r"^Page 1 of \d+$"), timeout=30_000)
            next_page = document.get_by_role("button", name="Next page")
            next_page.press("Enter")
            expect(status).to_have_text(re.compile(r"^Page 2 of \d+$"))
            canvas = document.get_by_role("img", name="Visual preview of PDF page 2")
            portrait_width = int(canvas.get_attribute("width"))
            expect(canvas).to_have_count(1)
            summary = document.get_by_text("Page 2 text", exact=True)
            summary.press("Enter")
            extracted = document.locator("#pdf-page-text")
            expect(extracted).to_be_visible()
            before = extracted.inner_text()
            status.evaluate("""status => {
                window.resizeAnnouncements = [];
                new MutationObserver(() => resizeAnnouncements.push(status.textContent))
                    .observe(status, { subtree: true, childList: true, characterData: true });
            }""")
            requests = len(pdf_requests)
            page.set_viewport_size({"width": 844, "height": 390})
            if inline:
                frame.scroll_into_view_if_needed()
            expect(canvas).not_to_have_attribute("width", str(portrait_width))
            assert canvas.evaluate("canvas => canvas.width >= canvas.clientWidth * 1.8"), inline
            assert int(canvas.get_attribute("width")) > portrait_width * 2, inline
            page.set_viewport_size({"width": 320, "height": 844})
            if inline:
                frame.scroll_into_view_if_needed()
            expect(canvas).to_have_attribute("width", str(portrait_width))
            expect(summary).to_be_focused()
            expect(extracted).to_be_visible()
            expect(extracted).to_have_text(before, use_inner_text=True)
            expect(status).to_have_text(re.compile(r"^Page 2 of \d+$"))
            assert status.evaluate("() => resizeAnnouncements.length") == 0
            assert len(pdf_requests) == requests, pdf_requests[requests:]
            assert page.evaluate("document.documentElement.scrollWidth === innerWidth")
        finally:
            page.close()
    print("PASS inline and standalone PDF rotation retains sharp canvas, current page, text, focus, and original request")


def verify_notebook_reader(browser, origin):
    page = browser.new_page(viewport={"width": 320, "height": 800}, java_script_enabled=False)
    try:
        project = "/capstone-3.php#data-artifact-links"
        path = "Incremental Capstones/Applied Data Science with Python/Capstone 3/capstone_3.ipynb"
        view = origin + "/artifact.php?" + urlencode({"path": path, "mode": "view", "return": project})
        assert page.goto(view).ok
        outline = page.get_by_role("navigation", name="Notebook sections")
        outline.locator("summary").press("Enter")
        section = outline.get_by_role("link").nth(1)
        target = section.get_attribute("href")
        section.press("Enter")
        expect(page.locator(target)).to_be_focused()
        expect(page.locator(target)).to_be_in_viewport()
        tables = page.locator(".notebook-output table")
        assert tables.count() >= 8
        expect(tables.first.locator("caption")).to_have_text(re.compile(r"Cell \d+, output \d+"))
        assert tables.first.locator("th[scope=col]").count() > 0
        assert tables.first.locator("tbody th[scope=row]").count() > 0
        assert page.evaluate("document.documentElement.scrollWidth === 320")
        expect(page.get_by_role("link", name="Download Original File")).to_be_visible()
        page.get_by_role("link", name="Back to Capstone 3").press("Enter")
        expect(page).to_have_url(origin + project)
        expect(page.locator("#data-artifact-links")).to_be_focused()

        assert page.goto(view + "&embed=1").ok
        expect(page.locator(".notebook-output table").first).to_be_visible()
        assert page.evaluate("document.documentElement.scrollWidth === 320")
    finally:
        page.close()
    page = browser.new_page(viewport={"width": 320, "height": 800})
    try:
        assert page.goto(view).ok
        region = page.locator(".notebook-table").first
        assert region.evaluate("(el) => el.scrollWidth > el.clientWidth")
        region.press("ArrowRight")
        assert region.evaluate("(el) => el.scrollLeft > 0")
        region.press("ArrowLeft")
        assert region.evaluate("(el) => el.scrollLeft === 0")
        expect(region).to_be_focused()
    finally:
        page.close()
    print("PASS notebook outline and return without JavaScript, saved tables, embedded view, and keyboard table scrolling")


def verify_capstone_artifact_link_names(browser, origin):
    page = browser.new_page(viewport={"width": 320, "height": 844}, java_script_enabled=False)
    try:
        for number, screenshot in enumerate(("01 Data Load", "01 Memory Profile", "Dtype Audit Code Screenshot",
                                             "Library Choice Code Screenshot"), start=1):
            url = origin + f"/capstone-{number}.php"
            assert page.goto(url).ok
            main = page.get_by_role("main")
            expect(main.get_by_role("link", name=re.compile(r"^(View|Download)$"))).to_have_count(0)
            files = main.get_by_role("region", name="Data And Artifact Links")
            expect(files.get_by_role("link", name=re.compile(r"^Download\s*: Notebook Evidence$"))).to_be_visible()
            evidence = main.get_by_role("region", name="Screenshot Evidence")
            view = evidence.get_by_role("link", name=re.compile(r"^View\s*: " + re.escape(screenshot) + "$"))
            download = evidence.get_by_role("link", name=re.compile(r"^Download\s*: " + re.escape(screenshot) + "$"))
            view_query = parse_qs(urlsplit(view.get_attribute("href")).query)
            download_query = parse_qs(urlsplit(download.get_attribute("href")).query)
            assert view_query["path"] == download_query["path"] and download_query["download"] == ["1"]
            download_response = page.request.head(urljoin(url, download.get_attribute("href")))
            assert download_response.ok and download_response.headers["content-disposition"].startswith("attachment;")
            view.press("Enter")
            page.get_by_role("link", name=f"Back to Capstone {number}", exact=True).press("Enter")
            expect(page).to_have_url(url + "#screenshot-evidence")
            expect(evidence).to_be_focused()
            assert page.evaluate("document.documentElement.scrollWidth === 320"), number

            if number == 1:
                expect(main.get_by_role("link", name="Open full-size chart: Health category counts and income distribution (new tab)", exact=True)).to_be_visible()
            if number == 4:
                expect(main.get_by_role("link", name="Open full-size Count by region chart (new tab)", exact=True)).to_be_visible()
                walkthrough = main.get_by_role("region", name="Requirement Walkthrough")
                walkthrough.get_by_role("link", name=re.compile(r"^View\s*: Count by Region$")).press("Enter")
                page.get_by_role("link", name="Back to Capstone 4", exact=True).press("Enter")
                expect(page).to_have_url(url + "#requirements-walkthrough")
                expect(walkthrough).to_be_focused()
    finally:
        page.close()
    print("PASS applied capstone evidence links name their files and return keyboard focus to their sections")


def verify_capstone_evidence_images(browser, origin):
    for number in range(1, 5):
        page = browser.new_page(viewport={"width": 390, "height": 844}, is_mobile=True, has_touch=True)
        try:
            requests = set()
            page.on("request", lambda r: requests.add(r.url) if r.resource_type == "image" else None)
            assert page.goto(origin + f"/capstone-{number}.php", wait_until="load").ok
            hero = page.locator(".hero-image-slot .hero-image").first
            expect(hero).to_have_attribute("fetchpriority", "high")
            assert hero.evaluate("image => image.complete && image.naturalWidth > 0")

            images = page.locator('main img[src^="artifact.php?"]')
            details = images.evaluate_all("""images => images.map(image => ({
                url: image.src, loading: image.loading, width: Number(image.getAttribute('width')),
                height: Number(image.getAttribute('height')), top: image.getBoundingClientRect().top,
            }))""")
            assert details and all(i["loading"] == "lazy" and i["width"] > 0 and i["height"] > 0 for i in details), (number, details)
            assert all(i["top"] > 2500 and i["url"] not in requests for i in details), (number, requests)

            for image in (images.first, images.last):
                before = image.bounding_box()
                assert before and before["width"] > 0 and before["height"] > 0, number
                image.scroll_into_view_if_needed()
                dimensions_match = image.evaluate("""async image => {
                    await image.decode();
                    return image.naturalWidth === Number(image.getAttribute('width')) &&
                        image.naturalHeight === Number(image.getAttribute('height'));
                }""")
                assert dimensions_match, (number, image.get_attribute("src"))
                after = image.bounding_box()
                assert isclose(before["width"], after["width"], abs_tol=1) and isclose(before["height"], after["height"], abs_tol=1), (number, before, after)
            assert page.evaluate("document.documentElement.scrollWidth === 390"), number
        finally:
            page.close()
    print("PASS Capstones 1-4 defer below-fold evidence and retain their dimensions when it loads")


def verify_capstone_notebook_loading(browser, origin):
    page = browser.new_page(viewport={"width": 320, "height": 844})
    try:
        notebook_requests = []
        page.on("request", lambda request: notebook_requests.append(request.url) if ".ipynb" in request.url else None)
        for session in range(1, 13):
            prefix = "capstone" if session < 5 else "capstone-session"
            url = f"{origin}/{prefix}-{session}.php"
            previous = len(notebook_requests)
            response = page.goto(url, wait_until="load")
            assert response.ok and "notebook-cell" not in response.text(), url
            notebook = page.locator("#notebook-evidence")
            reader = notebook.get_by_role("link", name="Open notebook reader")
            disclosure = notebook.locator("[data-notebook-disclosure]")
            summary = disclosure.locator("summary")
            iframe = disclosure.locator("iframe")
            assert not iframe.get_attribute("src") and len(notebook_requests) == previous, url
            reader_href = reader.get_attribute("href")
            query = parse_qs(urlsplit(reader_href).query)
            filename = "capstone_1_colab_verification.ipynb" if session == 1 else (
                f"capstone_{session}.ipynb" if session < 5 else f"capstone_session_{session}.ipynb"
            )
            assert query["path"][0].endswith("/" + filename), query
            assert query["return"] == [urlsplit(url).path.lstrip("/") + "#notebook-evidence"]
            summary.press("Enter")
            panel = iframe.content_frame
            expect(panel.locator(".notebook-cell").first).to_be_visible()
            assert notebook_requests[previous:] == [urljoin(url, reader_href) + "&embed=1"], url
            assert iframe.evaluate("el => el.contentDocument.documentElement.scrollWidth <= el.clientWidth + 1"), url
            summary.press("Enter")
            expect(disclosure.locator("iframe[src]")).to_have_count(0)
            if session in (1, 11):
                reader.press("Enter")
                expect(page.get_by_role("link", name="Download Original File")).to_be_visible()
                page.get_by_role("link", name=re.compile(r"^Back to Capstone")).press("Enter")
                expect(page).to_have_url(url + "#notebook-evidence")
                expect(notebook).to_be_focused()
    finally:
        page.close()

    for disabled in (True, False):
        page = browser.new_page(viewport={"width": 320, "height": 844}, java_script_enabled=not disabled)
        try:
            if not disabled:
                page.route(re.compile(r"/assets/js/main\.js(?:\?|$)"), lambda route: route.abort())
            url = origin + "/capstone-3.php"
            assert page.goto(url).ok
            notebook = page.locator("#notebook-evidence")
            expect(notebook.locator("[data-notebook-disclosure]")).not_to_be_visible()
            notebook.get_by_role("link", name="Open notebook reader").press("Enter")
            expect(page.locator(".notebook-output table").first).to_be_visible()
            page.get_by_role("link", name="Back to Capstone 3").press("Enter")
            expect(page).to_have_url(url + "#notebook-evidence")
            expect(notebook).to_be_focused()
        finally:
            page.close()
    print("PASS 12 on-demand notebook previews, keyboard reader round trips, and reader without the site script")


def verify_artifact_preview_recovery(browser, origin):
    url = origin + "/capstone-1.php"
    for kind, outage in (("notebook", "abort"), ("pdf", "503"), ("notebook", "timeout")):
        page = browser.new_page(viewport={"width": 320, "height": 844})
        attempts = []
        held = []
        try:
            page.add_init_script("""(() => {
                const schedule = window.setTimeout;
                window.setTimeout = (callback, delay, ...args) =>
                    schedule(callback, delay === 20000 ? 1800 : delay, ...args);
            })()""")

            def fail_once(route):
                attempts.append(route.request.url)
                if len(attempts) > 1:
                    route.continue_()
                elif outage == "abort":
                    route.abort()
                elif outage == "503":
                    route.fulfill(status=503, content_type="text/html", body="<h1>Unavailable</h1>")
                else:
                    held.append(route)

            page.route(re.compile(r"/artifact\.php\?.*&embed=1$"), fail_once)
            assert page.goto(url).ok
            section = page.locator("#notebook-evidence" if kind == "notebook" else "#project-directions")
            disclosure = section.locator(f"[data-{kind}-disclosure]")
            summary = disclosure.locator("summary")
            frame = disclosure.locator("iframe")
            status = disclosure.get_by_role("status")
            assert not attempts
            summary.press("Enter")
            failure = "took too long" if outage == "timeout" else re.compile(r"could not load|took too long")
            expect(status).to_contain_text(failure, timeout=7000)
            expect(frame).to_be_hidden()
            expect(disclosure.locator("iframe[src]")).to_have_count(0)
            for route in held:
                route.abort()
            full_page = section.get_by_role("link", name="Open notebook reader" if kind == "notebook" else "Open PDF Viewer")
            expect(full_page).to_be_visible()
            retry = disclosure.get_by_role("button", name="Retry inline preview")
            expect(summary).to_be_focused()
            page.keyboard.press("Tab")
            expect(retry).to_be_focused()
            page.keyboard.press("Enter")
            expect(status).to_have_text("Inline preview ready.", timeout=9000)
            expect(status).to_be_focused()
            expect(retry).to_be_hidden()
            if kind == "notebook":
                expect(frame.content_frame.locator(".notebook-cell").first).to_be_visible()
            else:
                expect(frame.content_frame.get_by_role("status")).to_have_text(re.compile(r"^Page 1 of \d+$"), timeout=30_000)
                assert frame.content_frame.locator("canvas.pdf-canvas").evaluate("canvas => canvas.width >= 180")
            assert attempts == [attempts[0], attempts[0]]
            summary.press("Enter")
            expect(disclosure.locator("iframe[src]")).to_have_count(0)
            expect(disclosure.get_by_role("status", include_hidden=True)).to_be_empty()
            summary.press("Enter")
            expect(frame).to_be_visible()
            expect(status).to_be_empty()
            assert len(attempts) == 3
            full_page.press("Enter")
            expect(page.get_by_role("link", name="Download Original File")).to_be_visible()
            page.get_by_role("link", name="Back to Capstone 1").press("Enter")
            expect(page).to_have_url(url + "#" + section.get_attribute("id"))
            expect(section).to_be_focused()
        finally:
            page.close()

    page = browser.new_page(java_script_enabled=False)
    try:
        assert page.goto(url).ok
        expect(page.locator("[data-pdf-disclosure]")).to_be_hidden()
        expect(page.get_by_role("link", name="Open PDF Viewer")).to_be_visible()
        expect(page.get_by_role("link", name="Download PDF").first).to_be_visible()
    finally:
        page.close()
    print("PASS notebook/PDF inline outage, retry, fresh reopen, full viewer, and no-script links")


def verify_capstone_outline(browser, origin):
    page = browser.new_page(viewport={"width": 320, "height": 844})
    try:
        downloads = []
        page.on("request", lambda r: downloads.append(r.url) if ".pdf" in r.url.lower() or "pdfjs-" in r.url else None)
        sections = {
            "Directions": "assignment-directions", "Project PDF": "project-directions", "Walkthrough": "requirements-walkthrough",
            "Data and files": "data-artifact-links", "Notebook": "notebook-evidence", "Results": "outputs-and-results",
        }
        for route in ("/capstone-1.php", "/capstone-2.php", "/capstone-3.php", "/capstone-4.php",
                      *(f"/capstone-session-{n}.php" for n in range(5, 13))):
            url = origin + route
            start_count = len(downloads)
            assert page.goto(url, wait_until="load").ok
            nav = page.get_by_role("navigation", name="On this page")
            expect(nav.get_by_role("link")).to_have_count(len(sections))
            for label, fragment in sections.items():
                expect(nav.get_by_role("link", name=label, exact=True)).to_have_attribute("href", f"#{fragment}")
                target = page.locator(f"section[id='{fragment}'][tabindex='-1']")
                expect(target).to_have_count(1)
                assert target.get_attribute("aria-labelledby") == f"{fragment}-heading"
            expect(page.locator("[data-pdf-disclosure] iframe[src]")).to_have_count(0)
            assert len(downloads) == start_count, downloads[start_count:]

            if route not in ("/capstone-1.php", "/capstone-session-10.php"):
                continue
            for label in ("Notebook", "Results", "Data and files", "Project PDF"):
                nav.get_by_role("link", name=label, exact=True).press("Enter")
                expect(page).to_have_url(f"{url}#{sections[label]}")
                expect(page.locator(f"#{sections[label]}")).to_be_focused()
            assert len(downloads) == start_count, downloads[start_count:]
            disclosure = page.locator("[data-pdf-disclosure]")
            summary = disclosure.locator("summary")
            summary.press("Enter")
            frame = disclosure.locator("iframe")
            expect(frame).to_have_attribute("src", re.compile(r"(?:&|\?)embed=1$"))
            expect(frame.content_frame.get_by_role("status")).to_have_text(re.compile(r"^Page 1 of \d+$"), timeout=30_000)
            assert len(downloads) > start_count
            summary.press("Enter")
            expect(disclosure.locator("iframe[src]")).to_have_count(0)
            page.get_by_role("link", name="Open PDF Viewer", exact=True).press("Enter")
            expect(page.get_by_role("status")).to_have_text(re.compile(r"^Page 1 of \d+$"), timeout=30_000)
            page.get_by_role("link", name=re.compile(r"^Back to Capstone")).press("Enter")
            expect(page).to_have_url(url + "#project-directions")
            expect(page.get_by_role("region", name="Original Project PDF")).to_be_focused()
            nav.get_by_role("link", name="Data and files").press("Enter")
            source = page.locator("#data-artifact-links").get_by_role("link", name=re.compile(r"^View\s*:\s*.*PDF$"))
            expect(source).to_have_count(1)
            source.press("Enter")
            expect(page.get_by_role("link", name=re.compile(r"^Back to Capstone"))).to_be_visible()
            page.get_by_role("link", name=re.compile(r"^Back to Capstone")).press("Enter")
            expect(page).to_have_url(url + "#data-artifact-links")
            expect(page.locator("#data-artifact-links")).to_be_focused()
            assert page.evaluate("document.documentElement.scrollWidth === 320")
    finally:
        page.close()
    print("PASS all 12 capstone outlines, on-demand PDFs, and keyboard artifact round trips")


def verify_assignment_directions(browser, origin):
    page = browser.new_page(viewport={"width": 320, "height": 844}, java_script_enabled=False)
    try:
        requests = []
        page.on("request", lambda request: requests.append(request.url))
        for number, field_count, step_count, terms in (
            (1, 8, 5, ("NSMES1988.csv", "NSMES1988.json", "NSMES1988new.csv", "memory usage")),
            (2, 8, 5, ("NSMES1988new.csv", "10,000", "NSMES1988updated.csv", "describe()")),
            (3, 8, 5, ("NSMES1988updated.csv", "pivot tables by health and region", "income distribution tables")),
            (4, 8, 4, ("NSMES1988updated.csv", "Python plotting library", "correlations between numeric variables")),
            (5, 10, 7, ("FloridaBikeRentals.csv", "80:20", "random_state set to 1", "Lasso")),
            (6, 7, 6, ("adultcensusincome.csv", "random_state set to 42", "training split only", "F1")),
            (7, 9, 5, ("CC GENERAL.csv", "get_covariance()", "85%", "2 through 11")),
            (8, 2, 6, ("movieId 32", "sum of the correlations", "Jurassic Park (1993)", "five-fold")),
            (9, 6, 5, ("Churn_Modeling.csv", "random_state set to 0", "confusion matrix", "France, credit score 600")),
            (10, 2, 5, ("mask_worn_incorrect", "EfficientNetB0", "ResNet50", "true and predicted labels")),
            (11, 7, 5, ("reviews.rating", "20,000 words", "150 tokens", "64-unit LSTM")),
            (12, 3, 5, ("Dental-Panaromic-Autoencoder.npz", "noise scaled by 0.2", "mean squared error", "grayscale")),
        ):
            prefix = "capstone" if number <= 4 else "capstone-session"
            url = origin + f"/{prefix}-{number}.php"
            requests.clear()
            assert page.goto(url).ok
            nav = page.get_by_role("navigation", name="On this page")
            nav.get_by_role("link", name="Directions", exact=True).press("Enter")
            expect(page).to_have_url(url + "#assignment-directions")
            directions = page.get_by_role("region", name="Assignment Directions")
            expect(directions).to_be_focused()
            for heading in ("Dataset fields", "Tasks"):
                expect(directions.get_by_role("heading", name=heading, level=3)).to_be_visible()
            expect(directions.locator("dl dt")).to_have_count(field_count)
            expect(directions.locator("dl dd")).to_have_count(field_count)
            expect(directions.get_by_role("listitem")).to_have_count(step_count)
            for term in terms:
                expect(directions).to_contain_text(term)
            assert page.evaluate("document.documentElement.scrollWidth === 320")
            directions.get_by_role("link", name="Original assignment PDF").press("Enter")
            expect(page).to_have_url(url + "#project-directions")
            pdf = page.get_by_role("region", name="Original Project PDF")
            expect(pdf).to_be_focused()
            expect(pdf.get_by_role("link", name="Download PDF")).to_have_attribute(
                "href", re.compile(rf"Capstone_Session_{number}\.pdf.*download=1"),
            )
            assert not [url for url in requests if ".pdf" in url.lower() or "pdfjs-" in url]
    finally:
        page.close()
    print("PASS all 12 HTML assignment directions, dataset fields, keyboard navigation, and original PDFs without JavaScript")


def verify_capstone_titles(browser, origin):
    page = browser.new_page(viewport={"width": 320, "height": 844}, java_script_enabled=False)
    try:
        hub = origin + "/incremental-capstone.php"
        assert page.goto(hub).ok
        hub_title = page.title().split(" | ")[0]
        expect(page.get_by_role("heading", name=hub_title, level=1)).to_be_visible()
        tracks = (
            ("applied-data-science", "Applied Data Science"),
            ("machine-learning", "Machine Learning"),
            ("deep-learning", "Deep Learning"),
        )
        for number in range(1, 13):
            if number != 1:
                assert page.goto(hub).ok
            track, track_name = tracks[(number - 1) // 4]
            prefix = "capstone" if number <= 4 else "capstone-session"
            route = f"/{prefix}-{number}.php"
            card = page.locator(f"#{track} article").filter(has=page.get_by_text(f"Capstone {number}", exact=True))
            link = card.get_by_role("link")
            title = link.inner_text()
            assert len(title.split()) >= 3 and not title.startswith("Capstone "), title
            expect(link).to_have_attribute("href", route.removeprefix("/"))
            link.press("Enter")
            expect(page).to_have_url(origin + route)
            expect(page.get_by_role("heading", level=1)).to_have_text(title)
            expect(page.locator("main .hero-overlay-eyebrow")).to_have_text(f"Capstone {number}")
            assert page.title().split(" | ")[0] == title
            assert page.locator('meta[property="og:title"]').get_attribute("content") == page.title()
            trail = page.get_by_role("navigation", name="Breadcrumb", exact=True)
            expect(trail.locator('[aria-current="page"]')).to_have_text(title)
            expect(trail.get_by_role("link", name="Capstones")).to_have_attribute("href", "/incremental-capstone.php")
            track_link = trail.get_by_role("link", name=track_name)
            expect(track_link).to_have_attribute("href", f"/incremental-capstone.php#{track}")
            data = [json.loads(text) for text in page.locator('script[type="application/ld+json"]').all_text_contents()]
            breadcrumbs = [item for item in data if item.get("@type") == "BreadcrumbList"]
            assert len(breadcrumbs) == 1
            assert breadcrumbs[0]["itemListElement"] == [
                {"@type": "ListItem", "position": 1, "name": "Capstones", "item": hub},
                {"@type": "ListItem", "position": 2, "name": track_name, "item": f"{hub}#{track}"},
                {"@type": "ListItem", "position": 3, "name": title, "item": origin + route},
            ]
            for width in (320, 768, 992, 1440):
                page.set_viewport_size({"width": width, "height": 844})
                assert page.locator("main .hero-visual").evaluate("""async (banner) => {
                    await document.fonts.ready;
                    const outer = banner.getBoundingClientRect();
                    const title = banner.querySelector('.hero-overlay').getBoundingClientRect();
                    return title.top >= outer.top && title.bottom <= outer.bottom + 1
                        && document.documentElement.scrollWidth === document.documentElement.clientWidth;
                }"""), (route, width)
            if number in (1, 5, 10):
                track_link.press("Enter")
                expect(page).to_have_url(f"{hub}#{track}")
                expect(page.get_by_role("region", name=track_name, exact=True)).to_be_focused()
            page.set_viewport_size({"width": 320, "height": 844})
    finally:
        page.close()
    print("PASS all 12 capstone headings, hub links, matching breadcrumbs, and responsive layout")


def verify_enlarged_navigation_and_banners(browser, origin):
    page = browser.new_page(viewport={"width": 992, "height": 780})
    try:
        for route in ("/about.php", "/certificates.php", "/incremental-capstone.php",
                      "/autonomous-driving-capstone.php", "/automating-port-operations.php",
                      "/capstone-session-6.php", "/capstone-session-10.php"):
            assert page.goto(origin + route, wait_until="domcontentloaded").ok
            for mode, css in (
                ("custom spacing", "*{line-height:1.5!important;letter-spacing:.12em!important;word-spacing:.16em!important} p{margin-bottom:2em!important}"),
                ("200% root text", "html{font-size:200%!important}"),
            ):
                override = page.add_style_tag(content=css)
                nav = page.get_by_role("navigation", name="Primary")
                projects = nav.get_by_role("button", name="Projects", exact=True)
                projects.press("Enter")
                panel = page.locator("#" + projects.get_attribute("aria-controls"))
                expect(panel.get_by_role("link", name="All Projects", exact=True)).to_be_visible()
                assert panel.evaluate("""async menu => {
                    await document.fonts.ready;
                    const nav = menu.closest('nav');
                    const right = document.documentElement.clientWidth;
                    const within = item => {
                        const bounds = item.getBoundingClientRect();
                        return bounds.left >= -1 && bounds.right <= right + 1;
                    };
                    return document.body.scrollWidth <= right && within(menu)
                        && [...nav.querySelectorAll('#mainNav .nav-link, .dropdown-menu.show a')].every(within);
                }"""), (route, mode)
                projects.press("Escape")
                expect(projects).to_be_focused()
                expect(panel).to_be_hidden()
                assert page.locator("main .hero-visual").first.evaluate("""element => {
                    const box = element.getBoundingClientRect();
                    return [...element.querySelectorAll('.hero-overlay, .hero-overlay > *')].every(node => {
                        const bounds = node.getBoundingClientRect();
                        return bounds.top >= box.top && bounds.bottom <= box.bottom + 1
                            && bounds.left >= box.left && bounds.right <= box.right + 1;
                    });
                }"""), (route, mode)
                override.evaluate("element => element.remove()")
    finally:
        page.close()
    print("PASS enlarged desktop navigation and banner text with spacing overrides and 200% root text")


def verify_share_metadata(page, origin, robots):
    routes = {
        "/": "portfolio", "/about.php": "portfolio", "/projects.php": "portfolio",
        "/who-is-francis-burnet.php": "francis-burnet", "/certificates.php": "certificates",
        "/incremental-capstone.php": "capstones", "/autonomous-driving-capstone.php": "road-scene",
        "/autonomous-driving-demo.php": "vehicle-classifier", "/automating-port-operations.php": "vessel",
        "/vessel-demo.php": "vessel-demo-samples", "/capstone-session-10.php": "face-mask",
        "/face-mask-demo.php": "face-mask-demo-samples", "/landsc8pe.php": "landsc8pe", "/privacy.php": None,
    }
    images = set()
    schemas = {}
    previews = {}
    favicon_path = "/assets/images/fb-favicon-96.png"
    favicon = page.request.get(origin + favicon_path)
    assert favicon.ok and favicon.headers["content-type"] == "image/png"
    assert len(favicon.body()) < 4096
    assert page.evaluate("""async url => {
        const image = new Image();
        image.src = url;
        await image.decode();
        return image.naturalWidth === 96 && image.naturalHeight === 96;
    }""", origin + favicon_path)
    for path, expected in routes.items():
        url = origin + path
        response = page.request.get(url, max_redirects=0)
        assert response.ok, url
        og, twitter, schema, icon, page_fields = page.evaluate("""html => {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const tags = (attribute, prefix) => Object.fromEntries([...doc.querySelectorAll(`meta[${attribute}^="${prefix}:"]`)]
                .map(tag => [tag.getAttribute(attribute).slice(prefix.length + 1), tag.content]));
            return [tags('property', 'og'), tags('name', 'twitter'),
                [...doc.querySelectorAll('script[type="application/ld+json"]')].map(el => JSON.parse(el.textContent)),
                [...doc.querySelectorAll('link[rel="icon"]')].map(el => [el.getAttribute('href'), el.getAttribute('sizes')]),
                [doc.title, doc.querySelector('meta[name="description"]').content, doc.querySelector('link[rel="canonical"]').href]];
        }""", response.text())
        assert icon == [[favicon_path, "96x96"]], (url, icon)
        image = origin + (f"/assets/images/share/{expected}.jpg" if expected else "/assets/images/fb-monogram.png")
        size = (600, 600) if expected == "francis-burnet" else (1200, 627) if expected else (1000, 1000)
        card = "summary" if size[0] == size[1] else "summary_large_image"
        assert og["url"] == url and og["site_name"] == "Francis Burnet", url
        assert og["image"] == twitter["image"] == image and og["image:alt"] == twitter["image:alt"], url
        assert og["image:alt"] and (int(og["image:width"]), int(og["image:height"])) == size and twitter["card"] == card, url
        assert all(og[key] == twitter[key] for key in ("title", "description")), url
        assert [og[key] for key in ("title", "description", "url")] == page_fields, url
        previews[path] = og
        assert robots.can_fetch("Googlebot", image) and robots.can_fetch("Twitterbot", image), image
        schemas[path] = schema
        if image not in images:
            head = page.request.head(image, max_redirects=0)
            assert head.ok and head.headers["content-type"] == og["image:type"], image
            assert 0 < int(head.headers["content-length"]) < 300_000, image
            assert page.evaluate("""async url => {
                const image = new Image();
                image.src = url;
                await image.decode();
                return [image.naturalWidth, image.naturalHeight];
            }""", image) == list(size), image
            images.add(image)
    website, = schemas["/"]
    profile, = schemas["/who-is-francis-burnet.php"]
    assert website["@type"] == "WebSite" and website["@id"] == origin + "/#website"
    assert website["url"] == origin + "/" and website["name"] == "Francis Burnet"
    assert profile["@type"] == "ProfilePage" and profile["isPartOf"]["@id"] == website["@id"]
    assert website["publisher"]["@id"] == profile["mainEntity"]["@id"]
    for case_study, demo, sample_names in (
        ("/automating-port-operations.php", "/vessel-demo.php", ("cruise ship", "freight boat", "sailboat")),
        ("/capstone-session-10.php", "/face-mask-demo.php", ("worn correctly", "no mask", "worn incorrectly")),
    ):
        assert previews[case_study]["image"] != previews[demo]["image"], demo
        assert all(name in previews[demo]["image:alt"] for name in sample_names), demo
    variant = page.request.get(origin + "/face-mask-demo.php?engine=capstone", max_redirects=0)
    assert variant.ok
    variant_preview = page.evaluate("""html => {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        return ['url', 'image'].map(key => doc.querySelector(`meta[property="og:${key}"]`).content);
    }""", variant.text())
    assert variant_preview == [previews["/face-mask-demo.php"][key] for key in ("url", "image")]
    print(f"PASS {len(routes)} share previews, {len(images)} public images, and linked site/profile metadata")


def verify_capstone_evidence(page, origin):
    manifest = "/assets/models/session-10-tm/model.json"
    page.goto(origin + "/capstone-session-10.php", wait_until="domcontentloaded")
    expect(page.get_by_role("link", name="View Model Manifest (JSON)")).to_have_attribute("href", manifest)
    response = page.request.get(origin + manifest)
    assert response.ok and response.headers["content-type"].split(";")[0] == "application/json"
    assert response.json()["weightsManifest"], manifest

    source_base = "https://github.com/FrancisBurnet/francisburnet/blob/main/Incremental%20Capstones/Deep%20Learning%20Specialization"
    for session, label, filename in (
        (11, "Open Source Workbook on GitHub", "GrammarandProductReviews.xlsx"),
        (12, "Open Source NPZ on GitHub", "Dental-Panaromic-Autoencoder.npz"),
    ):
        page.goto(f"{origin}/capstone-session-{session}.php", wait_until="domcontentloaded")
        expect(page.get_by_role("link", name=label)).to_have_attribute(
            "href", f"{source_base}/Capstone%20Session%20{session}/{filename}"
        )
    print("PASS capstone 10 model manifest and capstones 11-12 source file links")


def verify_playground_handoff(page, origin):
    expected = {"circle": ("tanh", "4,2"), "spiral": ("tanh", "8,6,4"), "xor": ("relu", "6,3"), "gauss": ("tanh", "6,3")}
    for session in range(9, 13):
        url = f"{origin}/capstone-session-{session}.php"
        assert page.goto(url, wait_until="domcontentloaded").ok
        presets = page.locator('main a[href^="https://playground.tensorflow.org/#"]')
        expect(presets).to_have_count(len(expected))
        actual = {}
        for href in presets.evaluate_all("links => links.map(link => link.href)"):
            state = {key: values[0] for key, values in parse_qs(urlsplit(href).fragment).items()}
            dataset = state["dataset"]
            actual[dataset] = (state["activation"], state["networkShape"])
            if dataset == "gauss":
                assert (state["regularization"], state["regularizationRate"], state["noise"], state["showTestData"]) == ("L2", "0.001", "15", "true"), href
        assert actual == expected, (session, actual)
        page.get_by_role("link", name="project notebook", exact=True).press("Enter")
        expect(page).to_have_url(url + "#notebook-evidence")
        expect(page.get_by_role("region", name="Colab Notebook")).to_be_focused()
    print("PASS four Playground presets and first-party keyboard notebook handoffs on capstones 9-12")


def verify_capstone_overviews(browser, origin):
    page = browser.new_page(viewport={"width": 320, "height": 720}, java_script_enabled=False)
    findings = (
        ("Prepare healthcare data for analysis", "NSMES1988new.csv"),
        ("Restore meaningful units to the healthcare data", "median of 4"),
        ("Compare healthcare use and income across groups", "6.01 visits"),
        ("Visualize healthcare use without confusing correlation and causation", "correlation of 0.476"),
        ("Estimate hourly demand for rental bikes", "ranks Lasso first"),
        ("Compare six classifiers on Adult Census income", "Random forest led"),
        ("Segment credit card customers using PCA and K-means", "five clusters"),
        ("Recommend movies from rating patterns", "SVD beat NMF"),
        ("Predict bank customer churn", "157 of 407 customers"),
        ("Compare transfer-learning models for three mask classes", "ResNet50 led"),
        ("Classify product reviews with a CNN-LSTM", "92% of the full dataset"),
        ("Reconstruct dental images after adding synthetic noise", "does not establish clinical usefulness"),
    )
    try:
        for session, (title, finding) in enumerate(findings, start=1):
            prefix = "capstone" if session < 5 else "capstone-session"
            url = f"{origin}/{prefix}-{session}.php"
            response = page.goto(url, wait_until="domcontentloaded")
            assert response.ok, url
            overview = page.get_by_role("region", name=title, exact=True)
            expect(overview.get_by_role("heading", level=2, name=title)).to_be_visible()
            expect(overview).to_contain_text(finding)
            box = overview.bounding_box()
            assert box and 0 <= box["x"] and box["x"] + box["width"] <= 321, url
            assert not re.search(r"infographic_capstone_\d+", response.text(), re.IGNORECASE), url
    finally:
        page.close()
    print("PASS 12 evidence-based capstone overviews at 320px without JavaScript or superseded artwork")


def verify_text_spacing(page, origin):
    spacing = """
        * { line-height: 1.5 !important; letter-spacing: 0.12em !important; word-spacing: 0.16em !important; }
        p { margin-bottom: 2em !important; }
    """
    page.set_viewport_size({"width": 320, "height": 844})
    assert page.goto(origin + "/capstone-session-11.php", wait_until="domcontentloaded").ok
    page.add_style_tag(content=spacing)
    page.evaluate("() => document.fonts.ready")
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth && document.body.scrollWidth <= innerWidth")
    page.get_by_role("link", name="Open notebook reader").press("Enter")
    page.add_style_tag(content=spacing)
    notebook = page.locator(".notebook-view")
    expect(notebook).to_be_visible()
    assert notebook.evaluate("el => el.scrollWidth <= el.clientWidth + 1")
    assert notebook.locator(".notebook-cell").evaluate_all(
        "cells => cells.length > 0 && cells.every(el => el.scrollWidth <= el.clientWidth + 1)"
    )

    assert page.goto(origin + "/assets/demos/session-10-maskdetector.html", wait_until="domcontentloaded").ok
    cards = page.locator(".sample-card")
    expect(cards).to_have_count(9)
    for theme in (None, spacing):
        if theme:
            page.add_style_tag(content=theme)
        assert cards.evaluate_all("""cards => cards.every(card => {
            const frame = card.getBoundingClientRect();
            const note = card.querySelector('.sample-card-note').getBoundingClientRect();
            return card.scrollHeight <= card.clientHeight + 1 && note.bottom + 8 <= frame.bottom;
        })""")
    print("PASS narrow reflow with custom text spacing and unclipped mask sample cards")


def verify_enlarged_mobile_content(browser, origin):
    cases = {
        "/certificates.php": ".carousel-item.active .credential-copy h3, .carousel-item.active .credential-actions a, .credential-thumb-card h3",
        "/landsc8pe.php": ".landsc8pe-hero h1, .quote-top span, .price-pill, .insta-handle",
        "/capstone-1.php": ".console-panel a.btn, .console-panel summary, .console-panel .artifact-label",
        "/capstone-session-10.php": ".console-panel a.btn, .console-panel summary, .console-panel .artifact-label, .capstone-score-table th, .capstone-score-table td",
        "/who-is-francis-burnet.php": ".bio-stat-card h3, .bio-stat-card p",
        "/projects.php": ".portfolio-project h3, .portfolio-project p",
        "/assets/demos/autonomous-driving-classifier.html": "#demoTitle, .result-title, .result-copy, .result-badge, .lane-status",
        "/assets/demos/automating-port-operations-detector.html": "#demoTitle, .result-title, .result-copy, .result-badge, .lane-status",
        "/assets/demos/session-10-maskdetector.html?engine=tm": ".sample-card-title, .sample-card-note",
    }
    page = browser.new_page(viewport={"width": 320, "height": 844})
    try:
        for path, selector in cases.items():
            assert page.goto(origin + path, wait_until="domcontentloaded").ok
            page.add_style_tag(content="html{font-size:200%!important}")
            nodes = page.locator(selector)
            clipped = nodes.evaluate_all("""async nodes => {
                await document.fonts.ready;
                return nodes.filter(node => {
                    if (!node.getClientRects().length) return false;
                    const range = document.createRange();
                    range.selectNodeContents(node);
                    return [...range.getClientRects()].some(line => {
                        if (line.left < -1 || line.right > innerWidth + 1) return true;
                        for (let parent = node; parent && parent !== document.body; parent = parent.parentElement) {
                            if (!['hidden', 'clip'].includes(getComputedStyle(parent).overflowX)) continue;
                            const bounds = parent.getBoundingClientRect();
                            if (line.left < bounds.left - 1 || line.right > bounds.right + 1) return true;
                        }
                        return false;
                    });
                }).map(node => node.textContent.trim());
            }""")
            assert nodes.count() > 0 and not clipped, (path, clipped)
            assert page.evaluate("document.documentElement.scrollWidth === innerWidth"), path
            if path == "/certificates.php":
                record = page.locator(".carousel-item.active").get_by_role("link", name=re.compile("Read Certificate Record"))
                record.press("Enter")
                expect(page.locator(":target")).to_be_focused()
            elif path.startswith("/capstone"):
                page.get_by_role("link", name="Open notebook reader").press("Enter")
                expect(page.locator(".notebook-view")).to_be_visible()
    finally:
        page.close()
    print("PASS narrow portfolio, certificates, prototype, capstone readers, and demos at 200% root text")


def verify_runtime_delivery(page, origin):
    wasm = origin + "/demo-runtime.php?asset=ort-1-31-1-wasm"
    compressed = page.request.head(wasm, headers={"Accept-Encoding": "gzip"})
    assert compressed.ok and compressed.headers.get("content-encoding") == "gzip"
    assert compressed.headers.get("vary", "").lower() == "accept-encoding"
    assert "immutable" in compressed.headers.get("cache-control", "")
    script = origin + "/demo-runtime.php?asset=ort-1-31-1-bundle"
    identity = page.request.get(script, headers={"Accept-Encoding": "gzip;q=0, identity"})
    assert identity.ok and "content-encoding" not in identity.headers
    assert "InferenceSession" in identity.text()
    assert page.request.head(script, headers={"Accept-Encoding": "gzip;q=0, identity;q=0"}).status == 406
    for asset in ("tfjs-wasm-4-22-0", "tfjs-wasm-4-22-0-basic", "tfjs-wasm-4-22-0-simd", "tfjs-wasm-4-22-0-threaded-simd"):
        response = page.request.head(origin + "/demo-runtime.php?asset=" + asset, headers={"Accept-Encoding": "gzip"})
        assert response.ok and response.headers["content-encoding"] == "gzip", asset
        assert response.headers["content-type"] == ("application/javascript" if asset.endswith("22-0") else "application/wasm"), asset
    assert page.request.get(origin + "/demo-runtime.php?asset=unknown").status == 404
    print("PASS first-party runtime MIME, gzip and identity responses, caching, and route errors")


def check_upload_results_navigation(page, demo, upload):
    results = demo.locator("#demo-predictions")
    jump = demo.get_by_role("button", name="View upload results", exact=True)
    back = results.get_by_role("button", name="Back to upload control", exact=True)
    expect(jump).to_have_attribute("aria-controls", "demo-predictions")
    jump.focus()
    page.keyboard.press("Enter")
    expect(results).to_be_focused()
    expect(results.get_by_role("heading", level=2)).to_be_in_viewport()
    back.focus()
    page.keyboard.press("Enter")
    expect(upload).to_be_focused()
    expect(upload).to_be_in_viewport()


def verify_camera_startup_recovery(browser, origin):
    camera = """(simulateTracks) => {
        const test = window.cameraStartupCheck = { tracks: [], playback: 'hold', calls: [] };
        const schedule = window.setTimeout;
        window.setTimeout = (callback, delay, ...args) =>
            schedule(callback, delay === 12000 ? 1500 : delay, ...args);
        navigator.mediaDevices ||= {};
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 64;
        canvas.getContext('2d').fillRect(0, 0, 64, 64);
        const useRealTracks = !simulateTracks && Boolean(canvas.captureStream);
        if (!useRealTracks) {
            // Some engines lack capture or do not dispatch synthetic events on native tracks.
            Object.defineProperty(HTMLMediaElement.prototype, 'srcObject', {
                configurable: true,
                get() { return this.cameraStartupSource || null; },
                set(value) { this.cameraStartupSource = value; }
            });
        }
        navigator.mediaDevices.getUserMedia = async constraints => {
            test.calls.push(constraints);
            const source = test.playback === 'no-frame' ? document.createElement('canvas') : canvas;
            const stream = useRealTracks ? source.captureStream(5) : (() => {
                const track = new EventTarget();
                track.readyState = 'live';
                track.stop = () => { track.readyState = 'ended'; };
                return { getTracks: () => [track], getVideoTracks: () => [track] };
            })();
            const videoTrack = stream.getVideoTracks()[0];
            if (test.playback === 'muted-frame') {
                Object.defineProperty(videoTrack, 'muted', { value: true, configurable: true });
            }
            test.tracks.push(videoTrack);
            if (test.permissionHeld) await new Promise(resolve => { test.release = resolve; });
            return stream;
        };
        const play = HTMLMediaElement.prototype.play;
        HTMLMediaElement.prototype.play = function() {
            if (!this.srcObject) return play.call(this);
            test.startedPlayback = true;
            if (test.playback === 'throw') throw new Error('Playback failed synchronously');
            if (test.playback === 'no-frame') return Promise.resolve();
            if (test.playback === 'muted-frame') {
                // The player reports a decoded frame, but the device cannot provide usable video.
                Object.defineProperties(this, {
                    readyState: { value: HTMLMediaElement.HAVE_CURRENT_DATA },
                    videoWidth: { value: 64 },
                    videoHeight: { value: 64 }
                });
                this.dispatchEvent(new Event('loadeddata'));
                return Promise.resolve();
            }
            return new Promise(() => {});
        };
    }"""
    paths = (
        ("autonomous-driving-classifier.html", "disconnect"),
        ("automating-port-operations-detector.html", "timeout"),
        ("session-10-maskdetector.html?engine=tm", "throw"),
    )
    for path, failure in paths:
        page = browser.new_page(viewport={"width": 390, "height": 844},
                                is_mobile=browser.browser_type.name != "firefox", has_touch=True)
        try:
            page.add_init_script(f"({camera})({str(browser.browser_type.name == 'firefox').lower()})")
            models = []
            page.on("request", lambda request: models.append(request.url) if (
                "/demo-runtime.php?" in request.url or "/assets/models/" in request.url
            ) else None)
            assert page.goto(origin + "/assets/demos/" + path).ok
            status = page.get_by_role("status")
            start = page.locator("#startBtn")
            stop = page.locator("#stopBtn")
            messages = {
                "disconnect": "Camera disconnected before the preview started",
                "timeout": "The camera preview took too long to start",
                "throw": "Could not start the camera",
                "no-frame": "The camera preview took too long to start",
                "muted-frame": "The camera preview took too long to start",
            }
            for attempt in (failure, "no-frame", "muted-frame"):
                page.evaluate("""attempt => {
                    cameraStartupCheck.playback = ['throw', 'no-frame', 'muted-frame'].includes(attempt) ? attempt : 'hold';
                    cameraStartupCheck.startedPlayback = false;
                }""", attempt)
                start.press("Enter")
                page.wait_for_function("Boolean(cameraStartupCheck.startedPlayback)")
                if attempt == "disconnect":
                    page.evaluate("cameraStartupCheck.tracks.at(-1).dispatchEvent(new Event('ended'))")
                expect(status).to_contain_text(messages[attempt], timeout=7000)
                expect(status).to_contain_text("Try a built-in sample or upload instead.")
                expect(start).to_be_enabled()
                expect(stop).to_be_disabled()
                expect(page.locator("#viewer video")).to_have_count(0)
                assert page.evaluate("cameraStartupCheck.tracks.every(track => track.readyState === 'ended')")
                assert not models, (path, attempt, models)

            page.evaluate("cameraStartupCheck.permissionHeld = true")
            start.press("Enter")
            page.wait_for_function("Boolean(cameraStartupCheck.release)")
            sample = page.locator(".sample-card").first
            sample.press("Enter")
            expect(status).to_have_text(RESULT, timeout=60_000)
            result = status.inner_text()
            page.evaluate("cameraStartupCheck.release()")
            page.wait_for_function("cameraStartupCheck.tracks.every(track => track.readyState === 'ended')")
            expect(status).to_have_text(result)
            expect(page.locator("#viewer video")).to_have_count(0)
            expect(page.locator("#viewer img")).to_be_visible()
            assert page.evaluate("cameraStartupCheck.calls.every(call => call.audio === false)")
        finally:
            page.close()
    print("PASS camera disconnect, playback failures and no-frame timeout release the stream without model loading; late permission does not replace a sample")


def verify_demo_recovery(browser, origin):
    camera = """() => {
        const test = window.cameraCheck = { calls: [], tracks: [], mode: 'deny' };
        test.visibility = hidden => {
            Object.defineProperty(document, 'hidden', { value: hidden, configurable: true });
            document.dispatchEvent(new Event('visibilitychange'));
        };
        test.setMuted = muted => {
            const track = test.tracks.at(-1);
            Object.defineProperty(track, 'muted', { value: muted, configurable: true });
            track.dispatchEvent(new Event(muted ? 'mute' : 'unmute'));
        };
        navigator.mediaDevices.getUserMedia = async constraints => {
            test.calls.push(constraints);
            if (test.mode === 'deny') throw new DOMException('Denied by test', 'NotAllowedError');
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = 160;
            const context = canvas.getContext('2d');
            context.fillStyle = '#417b98';
            context.fillRect(0, 0, 160, 160);
            const stream = canvas.captureStream(12);
            const track = stream.getVideoTracks()[0];
            test.tracks.push(track);
            const timer = setInterval(() => {
                if (track.readyState === 'ended') return clearInterval(timer);
                context.fillRect(0, 0, 160, 160);
            }, 80);
            if (test.mode === 'hold') await new Promise(resolve => { test.release = resolve; });
            return stream;
        };
    }"""
    paths = (
        "autonomous-driving-classifier.html",
        "automating-port-operations-detector.html",
        "session-10-maskdetector.html?engine=capstone",
        "session-10-maskdetector.html?engine=tm",
    )
    for path in paths:
        ctx = browser.new_context(viewport={"width": 390, "height": 844}, is_mobile=True, has_touch=True)
        ctx.add_init_script(f"({camera})()")
        try:
            page = ctx.new_page()
            page.route("https://cdn.jsdelivr.net/**", lambda route: route.abort())
            manifest = re.compile(r"/assets/models/[^/]+/(?:model|metadata)\.json(?:\?|$)")
            requests = []

            def fail_model(route):
                requests.append(route.request.url)
                route.fulfill(status=503, body="Model unavailable during this test")

            def watch(request):
                if "/assets/models/" in request.url or "/demo-runtime.php?" in request.url:
                    requests.append(request.url)

            page.on("request", watch)
            assert page.goto(origin + "/assets/demos/" + path, wait_until="domcontentloaded").ok
            status = page.get_by_role("status")
            start = page.locator("#startBtn")
            stop = page.locator("#stopBtn")
            sample = page.locator(".sample-card").first
            readout = page.get_by_role("button", name="Read current camera prediction")
            expect(status).to_contain_text("Choose a sample")
            expect(readout).not_to_be_visible()
            assert not requests, path

            before_deny = len(requests)
            start.press("Enter")
            expect(status).to_contain_text("Camera permission was denied")
            expect(readout).not_to_be_visible()
            expect(start).to_be_enabled()
            expect(stop).to_be_disabled()
            assert page.evaluate("cameraCheck.calls.length") == 1 and len(requests) == before_deny

            runtime_assets = (
                ("ort-1-31-1-wasm", "ort-1-31-1-bundle") if path.startswith("autonomous-driving")
                else ("teachable-machine-0-8-5",) if path.endswith("engine=tm")
                else ("tfjs-4-22-0",)
            )
            for asset in runtime_assets:
                runtime_url = re.compile(r"/demo-runtime\.php\?asset=" + asset + r"(?:&|$)")
                page.route(runtime_url, lambda route: route.fulfill(status=503, body="Runtime unavailable during this test"))
                with page.expect_response(runtime_url) as failed_runtime:
                    sample.press("Enter")
                assert failed_runtime.value.status == 503
                expect(status).to_contain_text("The browser inference library did not load.")
                expect(status).to_contain_text("Choose the input again to retry")
                expect(page.locator("#sampleFeedback .sample-feedback-message")).to_have_text(status.inner_text())
                page.unroute(runtime_url)

            page.route(manifest, fail_model)
            page.evaluate("cameraCheck.mode = 'allow'")
            start.press("Enter")
            expect(status).to_contain_text("The camera connected, but the model could not load", timeout=25_000)
            expect(stop).to_be_disabled()
            assert len(requests) > before_deny
            assert page.evaluate("cameraCheck.tracks.map(track => track.readyState)") == ["ended"]
            expect(page.locator("#viewer video")).to_have_count(0)

            page.unroute(manifest, fail_model)
            sample.press("Enter")
            expect(status).to_have_text(RESULT, timeout=60_000)
            preview = page.request.get(urljoin(page.url, sample.get_attribute("data-src")))
            assert preview.ok and preview.headers["content-type"].startswith("image/"), preview.url
            upload = page.locator("#uploadBtn")
            with page.expect_file_chooser() as pending:
                upload.press("Enter")
            pending.value.set_files({"name": "broken.png", "mimeType": "image/png", "buffer": b"not a PNG"})
            expect(status).to_contain_text("The image could not be decoded")
            expect(page.locator("#label-container, #predictionList")).not_to_contain_text("% confidence")
            expect(upload).to_be_focused()
            check_upload_results_navigation(page, page, upload)
            with page.expect_file_chooser() as pending:
                upload.press("Enter")
            pending.value.set_files({"name": "sample", "mimeType": preview.headers["content-type"], "buffer": preview.body()})
            expect(status).to_have_text(re.compile(r"Prediction complete for .*uploaded.*(?:Top|Low-confidence) result"))
            expect(readout).not_to_be_visible()
            expect(upload).to_be_focused()
            check_upload_results_navigation(page, page, upload)
            with page.expect_file_chooser() as pending:
                upload.press("Enter")
            pending.value.set_files([])
            expect(status).to_contain_text("Prediction complete")
            expect(upload).to_be_focused()

            page.evaluate("cameraCheck.mode = 'hold'")
            start.press("Enter")
            page.wait_for_function("Boolean(cameraCheck.release)")
            expect(page.get_by_role("button", name="View upload results")).not_to_be_visible()
            stop.press("Enter")
            expect(start).to_be_focused()
            page.evaluate("cameraCheck.release()")
            page.wait_for_function("cameraCheck.tracks.at(-1).readyState === 'ended'")
            expect(status).to_contain_text("stopped")

            page.evaluate("cameraCheck.mode = 'allow'")
            start.press("Enter")
            expect(status).to_contain_text("inference running")
            expect(page.locator("#label-container, #predictionList")).to_contain_text("%", timeout=20_000)
            expect(readout).to_be_visible()
            expect(status).to_contain_text("inference running")
            readout.press("Enter")
            announced = re.compile(r"^Camera prediction: (?:Top|Low-confidence) result: .+ \(\d+\.\d% confidence\)\.")
            expect(status).to_have_text(announced)
            expect(readout).to_be_focused()
            status_text = status.inner_text()
            assert page.evaluate("""() => new Promise(resolve => {
                const results = document.querySelector('#label-container, #predictionList');
                const status = document.querySelector('#status');
                let updated = false;
                const liveStatus = new MutationObserver(() => { updated = true; });
                liveStatus.observe(status, {childList: true, subtree: true, characterData: true});
                const frames = new MutationObserver(() => finish(!updated && !liveStatus.takeRecords().length));
                frames.observe(results, {childList: true, subtree: true});
                const timeout = setTimeout(() => finish(false), 10_000);
                function finish(quiet) {
                    clearTimeout(timeout);
                    frames.disconnect();
                    liveStatus.disconnect();
                    resolve(quiet);
                }
            })"""), path
            expect(status).to_have_text(status_text)
            readout.press("Enter")
            expect(status).to_have_text(status_text.replace("Camera prediction: ", "Camera prediction unchanged. ", 1))
            assert page.evaluate("cameraCheck.tracks.at(-1).readyState") == "live"
            stop.press("Enter")
            expect(start).to_be_focused()
            expect(readout).not_to_be_visible()
            expect(page.locator("#label-container, #predictionList")).not_to_contain_text("% confidence")

            page.evaluate("cameraCheck.mode = 'hold'; delete cameraCheck.release")
            start.press("Enter")
            page.wait_for_function("Boolean(cameraCheck.release)")
            stop.focus()
            page.evaluate("cameraCheck.visibility(true)")
            expect(status).to_contain_text("Camera stopped when you left the demo")
            expect(start).to_be_focused()
            page.evaluate("cameraCheck.release(); cameraCheck.visibility(false)")
            page.wait_for_function("cameraCheck.tracks.at(-1).readyState === 'ended'")
            expect(page.locator("#viewer video")).to_have_count(0)

            for event, message in (
                ("cameraCheck.setMuted(true)", "The camera feed was interrupted"),
                ("cameraCheck.visibility(true)", "Camera stopped when you left the demo"),
                ("window.dispatchEvent(new PageTransitionEvent('pagehide', {persisted: true}))", "Camera stopped when you left the demo"),
                ("cameraCheck.tracks.at(-1).dispatchEvent(new Event('ended'))", "Camera disconnected"),
            ):
                page.evaluate("cameraCheck.mode = 'allow'")
                start.press("Enter")
                expect(status).to_contain_text("inference running")
                expect(page.locator("#label-container, #predictionList")).to_contain_text("%", timeout=20_000)
                readout.tap()
                expect(status).to_have_text(announced)
                readout.focus()
                page.evaluate(event)
                expect(status).to_contain_text(message)
                expect(start).to_be_focused()
                expect(stop).to_be_disabled()
                expect(readout).not_to_be_visible()
                expect(page.locator("#viewer video")).to_have_count(0)
                expect(page.locator("#label-container, #predictionList")).not_to_contain_text("%")
                calls = page.evaluate("cameraCheck.calls.length")
                page.evaluate("cameraCheck.visibility(false); cameraCheck.setMuted(false)")
                expect(status).to_contain_text(message)
                assert page.evaluate("cameraCheck.calls.length") == calls

            sample.press("Enter")
            expect(status).to_have_text(RESULT)
            expect(readout).not_to_be_visible()
            expect(page.get_by_role("button", name="View upload results")).not_to_be_visible()
            expect(page.get_by_role("button", name="Back to selected sample")).to_be_visible()
            page.evaluate("cameraCheck.visibility(true); cameraCheck.visibility(false)")
            expect(status).to_have_text(RESULT)
            assert page.evaluate("cameraCheck.calls.every(call => call.audio === false) && cameraCheck.tracks.every(track => track.readyState === 'ended')")
            print(f"PASS {path}: retry, image upload, camera permission, readout, mute, backgrounding, and disconnect")
        finally:
            ctx.close()


def verify_corrupt_model_recovery(browser, origin, require_cache_across_navigation=True):
    for path, name in (
        ("autonomous-driving-classifier.html", "model.onnx"),
        ("automating-port-operations-detector.html", "group1-shard1of1.bin"),
        ("session-10-maskdetector.html?engine=optimized", "group1-shard1of1.bin"),
    ):
        page = browser.new_page(viewport={"width": 390, "height": 844})
        try:
            requests = []
            asset = re.compile(r"/assets/models/[^/?]+/" + re.escape(name) + r"\?v=")
            assert page.goto(origin + "/assets/demos/" + path).ok
            assert page.evaluate("Boolean(window.caches)"), "This test requires browser Cache Storage"
            page.evaluate("""async () => {
                const cache = await caches.open('portfolio-test-unrelated');
                await cache.put('/unrelated-cache-fixture', new Response('unrelated'));
                const originalFetch = window.fetch;
                window.modelFetchOptions = [];
                window.fetch = (input, options) => {
                    window.modelFetchOptions.push([String(input), options?.cache]);
                    return originalFetch.call(window, input, options);
                };
            }""")

            def corrupt_first(route):
                requests.append(route.request.url)
                if len(requests) == 1:
                    route.fulfill(status=200, content_type="application/octet-stream", body=b"short invalid model")
                else:
                    route.continue_()

            page.route(asset, corrupt_first)
            status = page.get_by_role("status")
            sample = page.locator(".sample-card").first
            sample.press("Enter")
            expect(status).to_contain_text("Choose the input again to retry", timeout=60_000)
            damaged_url = requests[0]
            assert not page.evaluate("async url => Boolean(await caches.match(url))", damaged_url), path
            sample.press("Enter")
            expect(status).to_have_text(RESULT, timeout=60_000)
            assert requests.count(damaged_url) == 2, (path, requests)
            assert page.evaluate("url => modelFetchOptions.some(([name, cache]) => new URL(name, location.href).href === url && cache === 'reload')", damaged_url), path
            page.wait_for_function("async url => Boolean(await caches.match(url))", arg=damaged_url)
            assert page.evaluate("async () => (await (await caches.match('/unrelated-cache-fixture')).text()) === 'unrelated'")
            if not require_cache_across_navigation:
                continue
            previous_requests = len(requests)
            assert page.reload().ok
            sample.press("Enter")
            expect(status).to_have_text(RESULT, timeout=60_000)
            assert len(requests) == previous_requests, (path, requests)

            await_bad_cache = """async url => {
                const cache = (await Promise.all((await caches.keys()).map(name => caches.open(name))))
                for (const storage of cache) {
                    if (!await storage.match(url)) continue;
                    await storage.put(url, new Response('short invalid model'));
                    return true;
                }
                return false;
            }"""
            assert page.evaluate(await_bad_cache, damaged_url), path
            assert page.reload().ok
            sample.press("Enter")
            expect(status).to_contain_text("Choose the input again to retry", timeout=60_000)
            assert requests.count(damaged_url) == 2
            assert not page.evaluate("async url => Boolean(await caches.match(url))", damaged_url), path
            sample.press("Enter")
            expect(status).to_have_text(RESULT, timeout=60_000)
            assert requests.count(damaged_url) == 3, (path, requests)
        finally:
            page.close()
    print("PASS malformed model responses recover on retry and unrelated cache entries survive" +
          (", including healthy and damaged caches across navigation" if require_cache_across_navigation else ""))


def verify_model_load_cancellation(browser, origin):
    paths = (
        ("autonomous-driving-classifier.html", r"/assets/models/[^/]+/model\.onnx\?"),
        ("automating-port-operations-detector.html", r"/assets/models/[^/]+/group1-shard1of1\.bin\?"),
        ("session-10-maskdetector.html?engine=tm", r"/assets/models/session-10-tm/[^/]+\.bin"),
        ("session-10-maskdetector.html?engine=capstone", r"/assets/models/session-10-capstone-resnet50-fp16/metadata\.json"),
    )
    for path, asset in paths:
        page = browser.new_page(viewport={"width": 390, "height": 844})
        try:
            stalled = re.compile(asset)
            page.add_init_script(f"""(() => {{
                const fetch = window.fetch;
                const target = new RegExp({json.dumps(asset)});
                const check = window.modelLoadCheck = {{ waiting: false, aborted: false }};
                window.fetch = (resource, options) => {{
                    if (!check.waiting && target.test(String(resource))) {{
                        check.waiting = true;
                        return new Promise((resolve, reject) => {{
                            options?.signal?.addEventListener('abort', () => {{
                                check.aborted = true;
                                reject(options.signal.reason);
                            }}, {{ once: true }});
                        }});
                    }}
                    return fetch(resource, options);
                }};
            }})()""")
            assert page.goto(origin + "/assets/demos/" + path).ok
            sample = page.locator(".sample-card").first
            cancel = page.locator("#sampleFeedback").get_by_role("button", name="Cancel model load")
            sample.press("Enter")
            page.wait_for_function("modelLoadCheck.waiting")
            expect(cancel).to_be_visible()
            cancel.focus()
            expect(cancel).to_be_focused()
            page.keyboard.press("Enter")
            expect(page.get_by_role("status")).to_contain_text("Model loading was canceled.")
            expect(page.locator("#sampleFeedback .sample-feedback-message")).to_contain_text("Choose the input again to retry")
            expect(sample).to_be_focused()
            expect(cancel).to_be_hidden()
            assert page.evaluate("modelLoadCheck.aborted"), path
            # Serve a genuine response on retry; the held request must not satisfy it.
            with page.expect_response(stalled) as retry:
                sample.press("Enter")
            assert retry.value.ok
            expect(page.get_by_role("status")).to_have_text(RESULT, timeout=60_000)
            print(f"PASS {path}: cancel stalled model load, restore focus, and retry")
        finally:
            page.close()

    for path, deadline in (
        ("automating-port-operations-detector.html", 120_000),
        ("session-10-maskdetector.html?engine=tm", 120_000),
        ("session-10-maskdetector.html?engine=capstone", 300_000),
    ):
        page = browser.new_page()
        try:
            # Shorten only the model deadline while leaving the production code path intact.
            page.add_init_script("""(() => {
                const schedule = window.setTimeout;
                window.setTimeout = (fn, delay, ...args) => {
                    if (delay === 120000 || delay === 300000) {
                        window.observedModelDeadline = delay;
                        delay = 1000;
                    }
                    return schedule(fn, delay, ...args);
                };
                const insert = Node.prototype.appendChild;
                Node.prototype.appendChild = function (node) {
                    if (node instanceof HTMLScriptElement && node.src.includes('asset=tfjs-4-22-0')) {
                        node.type = 'application/octet-stream';
                    }
                    return insert.call(this, node);
                };
            })()""")
            assert page.goto(origin + "/assets/demos/" + path).ok
            page.locator(".sample-card").first.press("Enter")
            expect(page.get_by_role("status")).to_contain_text("Model loading timed out. Check your connection.")
            assert page.evaluate("window.observedModelDeadline") == deadline, path
            expect(page.locator("[data-cancel-model]:not([hidden])")).to_have_count(0)
            expect(page.locator("#sampleFeedback .sample-feedback-message")).to_contain_text("Choose the input again to retry")
            assert page.locator('script[src*="asset=tfjs-4-22-0"]').count() == 0
        finally:
            page.close()
    print("PASS stuck runtimes hit the configured model deadlines and clear their loading state")


def verify_model_offline_recovery(browser, origin):
    for path in ("autonomous-driving-classifier.html", "automating-port-operations-detector.html",
                 "session-10-maskdetector.html?engine=tm", "session-10-maskdetector.html?engine=capstone"):
        with browser.new_context(viewport={"width": 390, "height": 844}) as ctx:
            page = ctx.new_page()
            page.add_init_script("""(() => {
                const fetch = window.fetch.bind(window);
                const check = window.offlineCheck = {waiting: false, aborted: false};
                window.fetch = (resource, options) => {
                    const url = String(resource);
                    if (!check.waiting && url.includes('/assets/models/') && url.endsWith('/metadata.json')) {
                        check.waiting = true;
                        return new Promise((resolve, reject) => options.signal.addEventListener('abort', () => {
                            check.aborted = true;
                            reject(options.signal.reason);
                        }, {once: true}));
                    }
                    return fetch(resource, options);
                };
            })()""")
            url = origin + "/assets/demos/" + path
            assert page.goto(url).ok
            sample = page.locator(".sample-card").first
            upload = page.locator("#imageInput")
            sample_url = urljoin(url, sample.get_attribute("data-src"))
            asset = page.request.get(sample_url)
            assert asset.ok and asset.headers["content-type"].startswith("image/")
            fixture = {"name": "sample.jpg", "mimeType": asset.headers["content-type"], "buffer": asset.body()}
            status = page.get_by_role("status")
            cancel = page.locator("#sampleFeedback").get_by_role("button", name="Cancel model load")
            sample.press("Enter")
            page.wait_for_function("offlineCheck.waiting")
            cancel.focus()
            ctx.set_offline(True)
            expect(status).to_contain_text("The browser went offline during model loading.")
            expect(status).to_contain_text("Choose the input again to retry")
            expect(cancel).to_be_hidden()
            expect(sample).to_be_focused()
            assert page.evaluate("offlineCheck.aborted && !navigator.onLine"), path

            ctx.set_offline(False)
            expect(status).to_contain_text("Reconnect to the network")
            with page.expect_response(lambda r: "/assets/models/" in r.url and r.url.endswith("/metadata.json")) as retry:
                sample.press("Enter")
            assert retry.value.ok
            expect(status).to_have_text(RESULT, timeout=60_000)
            assert page.url == url

            unexpected = []
            page.on("request", lambda r: unexpected.append(r.url)
                    if "/assets/models/" in r.url or "/demo-runtime.php" in r.url else None)
            ctx.set_offline(True)
            expect(status).to_have_text(RESULT)
            upload.set_input_files(fixture)
            expect(status).to_contain_text("uploaded", timeout=30_000)
            expect(status).to_have_text(RESULT)
            assert not unexpected, unexpected
            print(f"PASS {path}: offline cancellation, keyboard retry, and warmed model inference offline")


def verify_model_download_progress(browser, origin):
    for path, asset in (
        ("autonomous-driving-classifier.html", r"/model\.onnx\?"),
        ("automating-port-operations-detector.html", r"/automating-port-operations-transfer/[^/]+\.bin\?"),
        ("session-10-maskdetector.html?engine=tm", r"/session-10-tm/[^/]+\.bin"),
        ("session-10-maskdetector.html?engine=capstone", r"/session-10-capstone-resnet50-fp16/[^/]+\.bin\?"),
    ):
        page = browser.new_page(viewport={"width": 320, "height": 700})
        try:
            page.add_init_script(f"""(() => {{
                const originalFetch = window.fetch;
                const target = new RegExp({json.dumps(asset)});
                const probe = window.modelDownloadCheck = {{ held: false, aborted: false }};
                window.fetch = (url, options) => {{
                    if (!probe.held && target.test(String(url))) {{
                        probe.held = true;
                        return Promise.resolve(new Response(new ReadableStream({{
                            start(controller) {{
                                controller.enqueue(new Uint8Array(600_000));
                                options.signal.addEventListener('abort', () => {{
                                    probe.aborted = true;
                                    controller.error(options.signal.reason);
                                }}, {{ once: true }});
                            }}
                        }})));
                    }}
                    return originalFetch(url, options);
                }};
            }})()""")
            assert page.goto(origin + "/assets/demos/" + path).ok
            status = page.get_by_role("status")
            progress = page.locator('[data-model-download][aria-live="polite"]')
            inline = page.locator('#sampleFeedback [data-model-download][aria-hidden="true"]')
            sample = page.locator(".sample-card").first
            expect(progress).to_be_empty()
            sample.press("Enter")
            expect(progress).to_have_text(re.compile(r"^Model download: \d+\.\d MB received\.$"), timeout=20_000)
            expect(inline).to_be_visible()
            expect(inline).to_have_text(progress.inner_text())
            expect(status).not_to_contain_text("MB received")
            cancel = page.locator("#sampleFeedback").get_by_role("button", name="Cancel model load")
            cancel.press("Enter")
            expect(status).to_contain_text("Model loading was canceled.")
            expect(progress).to_be_empty()
            expect(inline).to_be_empty()
            expect(sample).to_be_focused()
            assert page.evaluate("modelDownloadCheck.aborted"), path
            sample.press("Enter")
            expect(status).to_have_text(RESULT, timeout=60_000)
            expect(progress).to_be_empty()
            expect(inline).to_be_empty()
        finally:
            page.close()
    print("PASS download progress from streamed model bytes, quiet inline copy, cancellation, and successful retry")


def verify_camera_stop_cancels_model(browser, origin):
    page = browser.new_page()
    try:
        page.add_init_script("""(() => {
            const check = window.cameraStopCheck = { pending: false, aborted: false };
            navigator.mediaDevices.getUserMedia = async () => {
                const canvas = document.createElement('canvas');
                canvas.width = canvas.height = 96;
                canvas.getContext('2d').fillRect(0, 0, 96, 96);
                const stream = canvas.captureStream();
                check.track = stream.getVideoTracks()[0];
                return stream;
            };
            const fetch = window.fetch;
            window.fetch = (resource, options) => {
                if (check.block && !check.pending && String(resource).endsWith('/session-10-tm/metadata.json')) {
                    check.pending = true;
                    return new Promise((resolve, reject) => {
                        options?.signal?.addEventListener('abort', () => {
                            check.aborted = true;
                            reject(options.signal.reason);
                        }, { once: true });
                    });
                }
                return fetch(resource, options);
            };
        })()""")
        url = origin + "/assets/demos/session-10-maskdetector.html?engine=tm"
        for action in ("Stop", "hide", "disconnect", "mute"):
            assert page.goto(url).ok
            page.evaluate("cameraStopCheck.block = true")
            page.locator("#startBtn").press("Enter")
            page.wait_for_function("cameraStopCheck.pending")
            stop = page.locator("#stopBtn")
            if action == "Stop":
                stop.press("Enter")
                status = "Webcam stopped."
            elif action == "hide":
                stop.focus()
                page.evaluate("Object.defineProperty(document, 'hidden', {value: true}); document.dispatchEvent(new Event('visibilitychange'))")
                status = "Camera stopped when you left the demo"
            elif action == "disconnect":
                stop.focus()
                page.evaluate("cameraStopCheck.track.dispatchEvent(new Event('ended'))")
                status = "Camera disconnected"
            else:
                stop.focus()
                page.evaluate("cameraStopCheck.track.dispatchEvent(new Event('mute'))")
                status = "The camera feed was interrupted"
            expect(page.get_by_role("status")).to_contain_text(status)
            expect(page.locator("#startBtn")).to_be_focused()
            expect(page.locator("[data-cancel-model]:not([hidden])")).to_have_count(0)
            assert page.evaluate("cameraStopCheck.aborted && cameraStopCheck.track.readyState === 'ended'")
            page.evaluate("cameraStopCheck.block = false")
            page.locator(".sample-card").first.press("Enter")
            expect(page.get_by_role("status")).to_have_text(RESULT, timeout=60_000)
    finally:
        page.close()
    print("PASS camera stop, backgrounding, disconnect and mute release the stream, abort model loading, and allow sample retry")


DISABLE_DEMO_WEBGL = """(() => {
    for (const prototype of [HTMLCanvasElement.prototype, globalThis.OffscreenCanvas?.prototype]) {
        if (!prototype) continue;
        const getContext = prototype.getContext;
        prototype.getContext = function (kind, ...args) {
            if (['webgl', 'webgl2', 'experimental-webgl'].includes(kind)) return null;
            return getContext.call(this, kind, ...args);
        };
    }
})()"""


def verify_vessel_backend_fallback(browser, origin):
    url = origin + "/assets/demos/automating-port-operations-detector.html"
    rankings = {}
    for mode in ("webgl", "cpu", "wasm"):
        page = browser.new_page(viewport={"width": 390, "height": 844}, has_touch=True)
        try:
            if mode != "webgl":
                page.add_init_script(DISABLE_DEMO_WEBGL)
            if mode == "cpu":
                page.add_init_script("Object.defineProperty(window, 'WebAssembly', {value: undefined, configurable: true})")
            requested = []
            page.on("request", lambda request: requested.append(request.url))
            assert page.goto(url).ok
            assert not any("/demo-runtime.php?" in request or "/assets/models/" in request for request in requested)
            if mode == "wasm":
                fallback_script = "**/demo-runtime.php?asset=tfjs-wasm-4-22-0"
                page.route(fallback_script, lambda route: route.fulfill(status=503, body="Runtime unavailable"))
                page.locator(".sample-card").first.press("Enter")
                expect(page.get_by_role("status")).to_contain_text("did not load")
                page.unroute(fallback_script)
            for sample in page.locator(".sample-card").all():
                sample.press("Enter")
                expect(page.get_by_role("status")).to_have_text(RESULT, timeout=60_000)
                rows = page.locator("#predictionList .prediction").evaluate_all("""rows => rows.map(
                    row => [row.querySelector('.prediction-label, strong').textContent.trim(),
                        parseFloat((row.querySelector('.prediction-score') ?? row.querySelector('span')).textContent)])""")
                assert len(rows) == 5 and all(0 <= score <= 100 for _, score in rows), rows
                rankings.setdefault(mode, []).append(dict(rows))
            assert page.evaluate("tf.getBackend()") == mode
            requests = [request for request in requested if "asset=tfjs-wasm-4-22-0-" in request]
            assert len(requests) == (1 if mode == "wasm" else 0), requests
        finally:
            page.close()
    for webgl, cpu, wasm in zip(rankings["webgl"], rankings["cpu"], rankings["wasm"], strict=True):
        assert next(iter(webgl)) == next(iter(cpu)) == next(iter(wasm)), (webgl, cpu, wasm)
        assert cpu == wasm, (cpu, wasm)
    print("PASS all vessel samples retain the top label on WebGL and exact displayed CPU scores on WASM; fallback is lazy and can retry")


def verify_mask_backend_fallback(browser, origin):
    binary = re.compile(r"asset=tfjs-wasm-4-22-0-(?:basic|simd|threaded-simd)$")
    for engine in ("tm", "optimized", "capstone"):
        results = {}
        for mode in ("cpu", "wasm"):
            with browser.new_page(viewport={"width": 390, "height": 844}, has_touch=True) as page:
                page.add_init_script(DISABLE_DEMO_WEBGL)
                if mode == "cpu":
                    page.add_init_script("Object.defineProperty(window, 'WebAssembly', {value: undefined})")
                requests = []
                binaries = []
                page.on("request", lambda request: requests.append(request.url))
                page.on("response", lambda response: binaries.append(response) if binary.search(response.url) else None)
                assert page.goto(origin + "/assets/demos/session-10-maskdetector.html?engine=" + engine).ok
                assert not any("/demo-runtime.php?" in url or "/assets/models/" in url for url in requests)
                status = page.get_by_role("status")
                samples = page.locator(".sample-card")
                expect(samples).to_have_count(9)
                if engine == "tm" and mode == "wasm":
                    page.route(binary, lambda route: route.fulfill(status=503, body="WASM unavailable"))
                    samples.first.press("Enter")
                    expect(status).to_contain_text("could not start the inference runtime")
                    assert not any("/assets/models/" in url for url in requests)
                    page.unroute(binary)
                for sample in samples.all():
                    sample.press("Enter")
                    expect(status).to_have_text(RESULT, timeout=120_000)
                    scores = page.locator("#label-container .prediction").all_text_contents()
                    assert len(scores) == 3 and all("% confidence" in score for score in scores), (engine, mode, scores)
                    results.setdefault(mode, []).append(scores)
                assert page.evaluate("tf.getBackend()") == mode
                assert sum(response.ok for response in binaries) == (mode == "wasm"), [response.status for response in binaries]
                assert any(response.status == 503 for response in binaries) == (engine == "tm" and mode == "wasm")
        assert results["cpu"] == results["wasm"], engine
        print(f"PASS mask {engine}: nine samples match displayed CPU scores on WebAssembly")


def verify_video_inference_pacing(browser, origin):
    camera = """({ interval, fallback }) => {
        const test = window.framePacingCheck = { draws: [], produced: 0 };
        if (fallback) HTMLVideoElement.prototype.requestVideoFrameCallback = undefined;
        const drawImage = CanvasRenderingContext2D.prototype.drawImage;
        CanvasRenderingContext2D.prototype.drawImage = function (input, ...args) {
            if (input instanceof HTMLVideoElement) test.draws.push(performance.now());
            return drawImage.call(this, input, ...args);
        };
        navigator.mediaDevices.getUserMedia = async () => {
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = 128;
            const ctx = canvas.getContext('2d');
            const stream = canvas.captureStream(0);
            const track = stream.getVideoTracks()[0];
            function draw() {
                ctx.fillStyle = test.produced++ % 2 ? '#2b5872' : '#efac51';
                ctx.fillRect(0, 0, 128, 128);
                track.requestFrame();
            }
            draw();
            const timer = setInterval(() => track.readyState === 'live' ? draw() : clearInterval(timer), interval);
            return stream;
        };
    }"""
    driving = "autonomous-driving-classifier.html"
    vessel = "automating-port-operations-detector.html"
    mask = "session-10-maskdetector.html?engine=tm"
    for route, interval, fallback, disable_webgl in (
        (driving, 250, False, False), (vessel, 250, False, False), (vessel, 250, False, True),
        (mask, 250, False, False), (mask, 250, False, True), (mask, 16, False, False), (mask, 16, True, False),
    ):
        page = browser.new_page(viewport={"width": 390, "height": 844}, is_mobile=True, has_touch=True)
        try:
            page.add_init_script(f"({camera})({{interval: {interval}, fallback: {str(fallback).lower()}}})")
            if disable_webgl:
                page.add_init_script(DISABLE_DEMO_WEBGL)
            assert page.goto(origin + "/assets/demos/" + route).ok
            assert page.evaluate("typeof HTMLVideoElement.prototype.requestVideoFrameCallback === 'function'") != fallback
            page.locator("#startBtn").press("Enter")
            expect(page.get_by_role("status")).to_contain_text("inference running", timeout=60_000)
            if disable_webgl:
                assert page.evaluate("tf.getBackend()") == "wasm"
            page.wait_for_function("framePacingCheck.draws.length >= 2")
            stats = page.evaluate("""async () => {
                const test = framePacingCheck, start = performance.now(), produced = test.produced;
                test.draws.length = 0;
                await new Promise(resolve => setTimeout(resolve, 2000));
                return { draws: test.draws.slice(), produced: test.produced - produced, elapsed: performance.now() - start };
            }""")
            draws = stats["draws"]
            assert len(draws) >= 3 and len(draws) <= stats["elapsed"] / 100 + 2, (route, stats)
            if interval == 250:
                assert len(draws) <= stats["produced"] + 1, (route, stats)
            assert all(b - a >= 85 for a, b in zip(draws, draws[1:])), (route, stats)
            page.locator("#stopBtn").press("Enter")
            expect(page.locator("#startBtn")).to_be_focused()
            assert page.evaluate("""async () => {
                const n = framePacingCheck.draws.length;
                await new Promise(resolve => setTimeout(resolve, 300));
                return framePacingCheck.draws.length === n;
            }"""), route
            print(f"PASS {route}: {len(draws)} inference draws for {stats['produced']} supplied frames in {stats['elapsed']:.0f} ms (fallback={fallback}, WebGL disabled={disable_webgl})")
        finally:
            page.close()


def verify_mask_portrait_camera(browser, origin):
    for engine in ("tm", "capstone"):
        with browser.new_page(viewport={"width": 320, "height": 720}, is_mobile=True, has_touch=True) as page:
            query = "?engine=capstone" if engine == "capstone" else ""
            assert page.goto(origin + "/face-mask-demo.php" + query).ok
            iframe = page.locator("iframe.live-demo-frame")
            iframe.scroll_into_view_if_needed()
            frame = iframe.element_handle().content_frame()
            expect(frame.locator(".sample-card")).to_have_count(9)
            frame.evaluate("""async () => {
                const buttons = document.querySelectorAll('.sample-card');
                const images = await Promise.all([0, 3, 6].map(async index => {
                    const image = new Image();
                    image.src = buttons[index].dataset.src;
                    await image.decode();
                    return image;
                }));
                const test = window.maskCameraCheck = { index: 0, close: true };
                navigator.mediaDevices.getUserMedia = async () => {
                    const canvas = document.createElement('canvas');
                    canvas.width = 480;
                    canvas.height = 854;
                    const ctx = canvas.getContext('2d');
                    const stream = canvas.captureStream(12);
                    test.track = stream.getVideoTracks()[0];
                    const draw = () => {
                        const size = test.close ? 480 : 230;
                        ctx.fillStyle = '#657474';
                        ctx.fillRect(0, 0, canvas.width, canvas.height);
                        ctx.drawImage(images[test.index], (canvas.width - size) / 2,
                                      test.close ? (canvas.height - size) / 2 : 420, size, size);
                    };
                    draw();
                    const timer = setInterval(() => test.track.readyState === 'live' ? draw() : clearInterval(timer), 80);
                    return stream;
                };
            }""")
            readout = frame.get_by_role("button", name="Read current camera prediction")
            start = frame.locator("#startBtn")
            start.tap()
            expect(readout).to_be_visible(timeout=90_000)

            preview = frame.locator("#viewer video").evaluate("""video => {
                const {width, height} = video.getBoundingClientRect();
                return {width, height, cameraWidth: video.videoWidth, cameraHeight: video.videoHeight};
            }""")
            assert preview["cameraHeight"] > preview["cameraWidth"] and preview["width"] > 0, preview
            assert isclose(preview["width"], preview["height"], abs_tol=1), preview

            incorrect = frame.locator(".prediction").filter(has_text="Mask Worn Incorrect")
            if engine == "tm":
                expect(incorrect).to_contain_text("Less than 0.1% confidence")
            for index, label in (
                (0, "With Mask"), (2, "Mask Worn Incorrect"), (1, "Without Mask"), (2, "Mask Worn Incorrect"),
            ):
                frame.evaluate("(index) => { maskCameraCheck.index = index; }", index)
                row = frame.locator(".prediction").filter(has_text=label)
                expect(row).to_have_text(re.compile(r"(?:[7-9]\d|100)\.\d% confidence$"))
                readout.press("Enter")
                expect(frame.get_by_role("status")).to_contain_text("Top result: " + label)
            if engine == "tm":
                frame.evaluate("maskCameraCheck.close = false")
                expect(incorrect).to_contain_text("Less than 0.1% confidence")
                frame.evaluate("maskCameraCheck.close = true")
                expect(incorrect).to_have_text(re.compile(r"(?:[7-9]\d|100)\.\d% confidence$"))
            frame.locator("#stopBtn").press("Enter")
            assert frame.evaluate("maskCameraCheck.track.readyState") == "ended"
            expect(start).to_be_focused()
        print(f"PASS mask {engine}: square portrait preview, camera scores update in all three classes, camera releases on Stop")


def verify_still_image_recovery(browser, origin):
    for path in DEMO_PATHS:
        page = browser.new_page(viewport={"width": 320, "height": 844}, has_touch=True)
        held = []
        try:
            page.add_init_script("""(() => {
                const schedule = window.setTimeout;
                window.setTimeout = (fn, delay, ...args) => schedule(fn, delay === 15000 ? 1800 : delay, ...args);
            })()""")
            requests = []
            page.on("request", lambda r: requests.append((r.method, r.url)))
            assert page.goto(origin + path).ok
            frame = page.locator("iframe.live-demo-frame")
            frame.scroll_into_view_if_needed()
            demo = frame.content_frame
            upload = demo.locator("#uploadBtn")
            status = demo.get_by_role("status")
            predictions = demo.locator("#predictionList, #label-container")
            upload.scroll_into_view_if_needed()
            upload.focus()
            expect(upload).to_be_focused()
            with page.expect_file_chooser(timeout=10_000) as pending:
                page.keyboard.press("Enter")
            pending.value.set_files({"name": "synthetic.heic", "mimeType": "image/heic",
                                     "buffer": b"\x00\x00\x00\x18ftypheic\x00\x00\x00\x00mif1heic"})
            expect(status).to_contain_text("Export it as JPEG or PNG and try again.")
            expect(upload).to_be_focused()
            expect(predictions).not_to_contain_text("% confidence")
            check_upload_results_navigation(page, demo, upload)

            sample = demo.locator(".sample-card").first
            source = urljoin(origin + "/", sample.get_attribute("data-src"))
            def hold_once(route):
                if held:
                    route.continue_()
                else:
                    held.append(route)
            page.route(source, hold_once)
            with page.expect_request(source):
                sample.press("Enter")
                expect(status).to_contain_text("Preparing")
            expect(status).to_contain_text("The sample image took too long to load.", timeout=10_000)
            expect(demo.locator("#sampleFeedback .sample-feedback-message")).to_contain_text("Try the sample again")
            expect(sample).to_be_focused()
            expect(demo.locator("#viewer img")).to_have_count(0)
            assert not any("/demo-runtime.php" in url or "/assets/models/" in url for _, url in requests), requests
            try:
                held[0].abort()
            except PlaywrightError:
                pass  # The browser may have already discarded this interception.

            with page.expect_response(source) as recovered:
                sample.press("Enter")
            assert recovered.value.ok
            expect(status).to_have_text(RESULT, timeout=60_000)
            expect(demo.locator("#viewer img")).to_be_visible()
            sample_bytes = page.request.get(source)
            assert sample_bytes.ok
            upload.scroll_into_view_if_needed()
            upload.focus()
            expect(upload).to_be_focused()
            with page.expect_file_chooser(timeout=10_000) as pending:
                page.keyboard.press("Enter")
            pending.value.set_files({"name": "retry.jpg", "mimeType": sample_bytes.headers["content-type"],
                                     "buffer": sample_bytes.body()})
            expect(status).to_contain_text("uploaded")
            expect(status).to_have_text(RESULT)
            expect(upload).to_be_focused()
            assert all(method in {"GET", "HEAD"} for method, _ in requests), requests
            print(f"PASS {path}: unsupported photo guidance, stalled sample cancellation, keyboard retry, and local upload")
        finally:
            for route in held:
                try:
                    route.abort()
                except PlaywrightError:
                    pass
            page.close()


def verify_superseded_demo_images(browser, origin):
    for path in DEMO_PATHS:
        page = browser.new_page(viewport={"width": 390, "height": 844})
        held = []
        try:
            assert page.goto(origin + path).ok
            frame = page.locator("iframe.live-demo-frame")
            frame.scroll_into_view_if_needed()
            demo = frame.content_frame
            first, second = demo.locator(".sample-card").first, demo.locator(".sample-card").nth(1)
            first_src = urljoin(origin + "/", first.get_attribute("data-src"))
            second_src = second.get_attribute("data-src")
            frame.evaluate("""iframe => {
                const win = iframe.contentWindow;
                const load = win.loadDemoImage;
                const revoke = win.URL.revokeObjectURL;
                win.demoImageChecks = [];
                win.demoRevokedUrls = [];
                win.URL.revokeObjectURL = url => {
                    win.demoRevokedUrls.push(url);
                    return revoke.call(win.URL, url);
                };
                win.loadDemoImage = (image, src, file, signal) => {
                    const attempt = {image, src, signal, state: 'pending'};
                    win.demoImageChecks.push(attempt);
                    return load(image, src, file, signal).then(
                        () => { attempt.state = 'loaded'; },
                        error => { attempt.state = 'rejected'; throw error; }
                    );
                };
            }""")
            page.route(first_src, lambda route: held.append(route))
            with page.expect_request(first_src):
                first.press("Enter")
            expect(demo.get_by_role("status")).to_contain_text("Preparing")
            second.press("Enter")
            page.wait_for_function("""() => {
                const [first] = document.querySelector('iframe.live-demo-frame').contentWindow.demoImageChecks;
                return first.signal?.aborted && first.state === 'rejected' && !first.image.hasAttribute('src');
            }""", timeout=5_000)
            expect(first).to_have_attribute("aria-pressed", "false")
            expect(second).to_have_attribute("aria-pressed", "true")
            expect(second).to_be_focused()
            expect(demo.get_by_role("status")).to_have_text(RESULT, timeout=60_000)
            expect(demo.locator("#viewer img")).to_have_attribute("src", second_src)

            # Stall the local decode without changing the real sample request or inference path.
            frame.evaluate("""iframe => {
                const win = iframe.contentWindow;
                const descriptor = Object.getOwnPropertyDescriptor(win.HTMLImageElement.prototype, 'src');
                Object.defineProperty(win.HTMLImageElement.prototype, 'src', {
                    ...descriptor,
                    set(src) {
                        if (typeof src === 'string' && src.startsWith('blob:')) {
                            Object.defineProperty(win.HTMLImageElement.prototype, 'src', descriptor);
                            this.dataset.heldBlob = src;
                            return;
                        }
                        return descriptor.set.call(this, src);
                    }
                });
            }""")
            demo.locator("#imageInput").set_input_files({"name": "pending.png", "mimeType": "image/png", "buffer": b"pending"})
            expect(demo.get_by_role("status")).to_contain_text("Preparing")
            second.press("Enter")
            page.wait_for_function("""() => {
                const win = document.querySelector('iframe.live-demo-frame').contentWindow;
                const upload = win.demoImageChecks.find(attempt => attempt.src.startsWith('blob:'));
                return upload?.signal.aborted && upload.state === 'rejected' && win.demoRevokedUrls.includes(upload.src);
            }""", timeout=5_000)
            expect(demo.get_by_role("status")).to_have_text(RESULT)
            expect(second).to_be_focused()
            print(f"PASS {path}: superseded sample and upload released; newest keyboard selection predicted")
        finally:
            for route in held:
                try:
                    route.abort()
                except PlaywrightError:
                    pass  # The browser may have already discarded this interception.
            page.close()


def verify_large_image_uploads(browser, origin):
    make_image = """([width, height]) => {
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const context = canvas.getContext('2d');
        context.fillStyle = '#345976';
        context.fillRect(0, 0, width, height);
        context.fillStyle = '#ade4c0';
        context.fillRect(0, 0, Math.floor(width / 2), height);
        return canvas.toDataURL('image/jpeg').split(',')[1];
    }"""
    fixtures = browser.new_page()
    try:
        photos = [
            (name, size, inference_size, b64decode(fixtures.evaluate(make_image, size)))
            for name, size, inference_size in (
                ("portrait.jpg", [3024, 4032], [768, 1024]),
                ("landscape.jpg", [4032, 2268], [1024, 576]),
                ("small.jpg", [320, 240], [320, 240]),
            )
        ]
    finally:
        fixtures.close()

    for path, large_photo in (
        ("automating-port-operations-detector.html", photos[0]),
        ("session-10-maskdetector.html?engine=capstone", photos[0]),
        ("session-10-maskdetector.html?engine=optimized", photos[1]),
    ):
        page = browser.new_page(viewport={"width": 390, "height": 844},
                                is_mobile=browser.browser_type.name != "firefox", has_touch=True)
        try:
            assert page.goto(origin + "/assets/demos/" + path, wait_until="domcontentloaded").ok
            status = page.get_by_role("status")
            page.locator(".sample-card").first.press("Enter")
            expect(status).to_have_text(RESULT, timeout=150_000)
            page.evaluate("""() => {
                window.uploadInferenceSizes = [];
                const fromPixels = tf.browser.fromPixels;
                tf.browser.fromPixels = function(source, ...args) {
                    uploadInferenceSizes.push([source.naturalWidth || source.width, source.naturalHeight || source.height]);
                    return fromPixels.call(this, source, ...args);
                };
            }""")
            requests = []
            page.on("request", lambda request: requests.append(request))
            upload = page.locator("#uploadBtn")
            preview = page.locator("#viewer img")
            for name, dimensions, inference_dimensions, payload in (large_photo, photos[-1]):
                page.evaluate("uploadInferenceSizes.length = 0")
                with page.expect_file_chooser() as pending:
                    upload.press("Enter")
                pending.value.set_files({"name": name, "mimeType": "application/octet-stream", "buffer": payload})
                expect(status).to_have_text(re.compile(r"Prediction complete for .*uploaded.*(?:Top|Low-confidence) result"), timeout=45_000)
                sizes = page.evaluate("uploadInferenceSizes")
                assert sizes and all(size == inference_dimensions for size in sizes), (path, name, sizes)
                assert preview.evaluate("image => [image.naturalWidth, image.naturalHeight]") == dimensions
                assert page.evaluate("document.documentElement.scrollWidth === innerWidth"), path
                expect(upload).to_be_focused()
                check_upload_results_navigation(page, page, upload)
            assert not any(r.post_data or r.method not in ("GET", "HEAD") for r in requests), path
            print(f"PASS {path}: size-limited large-photo inference, original preview, and unchanged small uploads")
        finally:
            page.close()


def verify_video_uploads(browser, origin):
    make_clip = """async (mimeType) => {
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 128;
        const ctx = canvas.getContext('2d');
        const stream = canvas.captureStream(0);
        const track = stream.getVideoTracks()[0];
        const recorder = new MediaRecorder(stream, {mimeType});
        const bytes = new Promise((resolve, reject) => {
            recorder.onerror = reject;
            recorder.ondataavailable = ({data}) => {
                const reader = new FileReader();
                reader.onerror = reject;
                reader.onload = () => resolve(reader.result.split(',')[1]);
                reader.readAsDataURL(data);
            };
        });
        const draw = (frame) => {
            ctx.fillStyle = frame < 10 ? '#ffffff' : '#345987';
            ctx.fillRect(0, 0, 128, 128);
            ctx.fillStyle = '#e88a40';
            ctx.fillRect(10 + frame * 2, 36, 50, 50);
            track.requestFrame();
        };
        recorder.start();
        try {
            for (let frame = 0; frame < 20; frame++) {
                draw(frame);
                await new Promise(resolve => setTimeout(resolve, 85));
            }
            recorder.stop();
            return await bytes;
        } finally {
            stream.getTracks().forEach(track => track.stop());
        }
    }"""
    fixture_page = browser.new_page()
    try:
        assert fixture_page.goto(origin + "/").ok
        fixtures = []
        for extension, media_type in (("webm", "video/webm;codecs=vp8"), ("mp4", "video/mp4;codecs=avc1.42001f")):
            payload = b64decode(fixture_page.evaluate(make_clip, media_type))
            assert len(payload) > 1000, (extension, "Recording contained no video frames")
            fixtures.append({"name": "fixture." + extension, "mimeType": media_type.split(";")[0], "buffer": payload})
    finally:
        fixture_page.close()

    for path in ("/autonomous-driving-demo.php", "/vessel-demo.php"):
        page = browser.new_page(viewport={"width": 320, "height": 844}, is_mobile=True, has_touch=True)
        try:
            sent, downloads = [], []
            page.on("request", lambda r: sent.append(r.url) if r.method not in ("GET", "HEAD") or r.post_data else None)
            page.on("websocket", lambda ws: sent.append(ws.url))
            page.on("request", lambda r: downloads.append(r.url) if "/demo-runtime.php?" in r.url or "/assets/models/" in r.url else None)
            assert page.goto(origin + path, wait_until="load").ok
            demo = page.locator("iframe.live-demo-frame").content_frame
            status = demo.get_by_role("status")
            video_input = demo.locator("#videoInput")
            video_btn = demo.get_by_role("button", name="Upload Video")
            stop = demo.get_by_role("button", name="Stop Live Input")
            video = demo.locator("#viewer video")
            results = demo.locator("#predictionList")

            bad_file = {"name": "bad.mp4", "mimeType": "video/mp4", "buffer": b"not a video"}
            video_input.set_input_files(bad_file)
            expect(status).to_contain_text("The video could not be decoded")
            expect(video).to_have_count(0)
            expect(stop).to_be_disabled()
            expect(results).not_to_contain_text("% confidence")
            assert not downloads, downloads
            check_upload_results_navigation(page, demo, video_btn)

            frame = page.locator("iframe.live-demo-frame")
            frame.evaluate("""element => {
                const win = element.contentWindow;
                const schedule = win.setTimeout.bind(win);
                win.setTimeout = (callback, delay, ...args) =>
                    schedule(callback, delay === 15000 ? 1500 : delay, ...args);
                const media = win.HTMLMediaElement.prototype;
                const load = media.load;
                media.load = function () {
                    if (!this.getAttribute('src')?.startsWith('blob:')) return load.call(this);
                    media.load = load;
                    this.removeAttribute('src');
                };
            }""")
            video_input.set_input_files(fixtures[0])
            expect(status).to_contain_text("first video frame took too long to decode", timeout=7000)
            expect(video).to_have_count(0)
            expect(stop).to_be_disabled()
            assert not downloads, downloads

            frame.evaluate("""element => {
                const win = element.contentWindow;
                const fetch = win.fetch.bind(win);
                win.interruptedVideoCheck = { waiting: false, aborted: false };
                win.fetch = (resource, options) => {
                    const check = win.interruptedVideoCheck;
                    if (!check.waiting && String(resource).endsWith('/metadata.json')) {
                        check.waiting = true;
                        return new win.Promise((resolve, reject) => options.signal.addEventListener('abort', () => {
                            check.aborted = true;
                            reject(options.signal.reason);
                        }, { once: true }));
                    }
                    return fetch(resource, options);
                };
            }""")
            video_input.set_input_files(fixtures[0])
            expect(status).to_contain_text("Classifying the first video frame")
            page.wait_for_function("document.querySelector('iframe.live-demo-frame').contentWindow.interruptedVideoCheck.waiting")
            stop.focus()
            video.dispatch_event("error")
            expect(status).to_contain_text("The video could not continue playing")
            expect(video).to_have_count(0)
            expect(stop).to_be_disabled()
            expect(video_btn).to_be_focused()
            assert frame.evaluate("element => element.contentWindow.interruptedVideoCheck.aborted")

            # Hold model metadata during preparation; Stop must not wait for inference to initialize.
            model_url = re.compile(r"/assets/models/[^/]+/metadata\.json$")
            pending = []
            hold_model = lambda route: pending.append(route)
            page.route(model_url, hold_model)
            with page.expect_request(model_url):
                video_input.set_input_files(fixtures[0])
            expect(video).to_have_attribute("aria-label", "Uploaded video preview")
            stop.press("Enter")
            expect(video_btn).to_be_focused()
            expect(video).to_have_count(0)
            expect(status).to_contain_text("stopped")
            assert len(pending) == 1
            pending[0].continue_()
            page.unroute(model_url, hold_model)

            for fixture in fixtures:
                video_input.set_input_files(fixture)
                expect(status).to_have_text(re.compile(r"Uploaded video finished\. .*result:"), timeout=60_000)
                assert video.evaluate("v => v.controls && v.ended && v.src.startsWith('blob:')")
                expect(stop).to_be_enabled()
                expect(results).to_contain_text("% confidence")
                expect(demo.get_by_role("button", name="Read current camera prediction")).not_to_be_visible()
            check_upload_results_navigation(page, demo, video_btn)
            video.evaluate("v => { v.currentTime = 0; return v.play(); }")
            expect(status).to_contain_text("Uploaded video inference running")
            video.evaluate("v => v.pause()")
            expect(status).to_contain_text("Uploaded video paused")
            video.evaluate("v => v.play()")
            expect(status).to_contain_text("Uploaded video inference running")
            expect(status).to_contain_text("Uploaded video finished")
            stop.press("Enter")
            expect(video_btn).to_be_focused()
            expect(video).to_have_count(0)
            expect(results).not_to_contain_text("% confidence")
            expect(demo.get_by_role("button", name="View upload results")).not_to_be_visible()

            page.evaluate("""() => {
                const win = document.querySelector('iframe.live-demo-frame').contentWindow;
                const classifyPausedFrames = win.classifyPausedDemoFrames;
                const seekCheck = win.seekCheck = { hold: false, rendered: [] };
                win.classifyPausedDemoFrames = (video, signal, predict, render, fail) => {
                    classifyPausedFrames(video, signal, async element => {
                        const hold = seekCheck.hold;
                        seekCheck.hold = false;
                        const prediction = await predict(element);
                        if (hold) await new win.Promise(resolve => { seekCheck.release = resolve; });
                        return prediction;
                    }, (prediction, time) => {
                        seekCheck.rendered.push(time);
                        render(prediction, time);
                    }, fail);
                };
                const media = win.HTMLMediaElement.prototype;
                const play = media.play;
                media.play = function () {
                    media.play = play;
                    return win.Promise.reject(new win.DOMException('Autoplay blocked by test', 'NotAllowedError'));
                };
            }""")
            video_input.set_input_files(fixtures[1])
            expect(status).to_have_text(re.compile(r"Press Play in the video preview\. .*result:"))
            assert video.evaluate("v => v.paused && v.controls")
            expect(results).to_contain_text("% confidence")
            initial = demo.locator("#laneStatus").inner_text()
            video.evaluate("v => { v.currentTime = 1.25; }")
            expect(status).to_have_text(re.compile(r"Uploaded video paused at 1\.25 s\. .*result:"))
            expect(demo.locator("#laneStatus")).not_to_have_text(initial)
            video.evaluate("v => { v.currentTime = 0.20; }")
            expect(status).to_have_text(re.compile(r"Uploaded video paused at 0\.20 s\. .*result:"))
            assert video.evaluate("v => v.paused && v.controls")
            video.evaluate("v => { window.seekCheck.hold = true; v.currentTime = 0.55; }")
            page.wait_for_function("typeof document.querySelector('iframe.live-demo-frame').contentWindow.seekCheck.release === 'function'")
            video.evaluate("""v => new Promise(resolve => {
                v.addEventListener('seeked', resolve, {once: true});
                v.currentTime = 1.4;
            })""")
            video.evaluate("() => window.seekCheck.release()")
            expect(status).to_have_text(re.compile(r"Uploaded video paused at 1\.40 s\. .*result:"))
            rendered_times = video.evaluate("() => window.seekCheck.rendered")
            assert len(rendered_times) == 3 and isclose(rendered_times[-1], 1.4, abs_tol=0.005), rendered_times
            video.evaluate("v => v.play()")
            expect(status).to_contain_text("Uploaded video finished")
            stop.press("Enter")
            expect(video_btn).to_be_focused()
            expect(video).to_have_count(0)

            page.emulate_media(reduced_motion="reduce")
            assert video_input.evaluate("matchMedia('(prefers-reduced-motion: reduce)').matches")
            video_input.set_input_files(fixtures[1])
            expect(status).to_have_text(re.compile(r"Press Play in the video preview\. .*result:"))
            assert video.evaluate("v => v.paused && v.currentTime === 0 && v.controls")
            expect(results).to_contain_text("% confidence")

            upload_results = demo.get_by_role("button", name="View upload results")
            upload_results.focus()
            frame.evaluate("""iframe => {
                const win = iframe.contentWindow;
                for (const event of ['pagehide', 'pageshow']) {
                    win.dispatchEvent(new win.PageTransitionEvent(event, {persisted: true}));
                }
            }""")
            expect(status).to_contain_text("Uploaded video was cleared when you left the demo")
            expect(video).to_have_count(0)
            expect(video_btn).to_be_focused()
            expect(stop).to_be_disabled()
            expect(upload_results).to_be_hidden()
            expect(results).not_to_contain_text("% confidence")

            video_input.set_input_files(fixtures[1])
            expect(status).to_have_text(re.compile(r"Press Play in the video preview\. .*result:"))
            video.press("Space")
            expect(status).to_contain_text("Uploaded video inference running")
            expect(status).to_contain_text("Uploaded video finished")
            stop.press("Enter")
            expect(video_btn).to_be_focused()
            expect(video).to_have_count(0)
            assert not sent, sent
            assert page.evaluate("document.documentElement.scrollWidth === 320")
            print(f"PASS {path}: playback, reduced motion, paused seeks, history restoration, video recovery, and no media uploads")
        finally:
            page.close()


def verify_demos(page, origin):
    for path in DEMO_PATHS:
        runtime_requests = []
        original_requests = []

        def watch_runtime(request):
            if "/demo-runtime.php?" in request.url or "/assets/models/" in request.url:
                runtime_requests.append(request.url)
            elif request.resource_type == "image" and urlsplit(request.url).path in {"/artifact.php", "/vessel-sample.php"}:
                original_requests.append(request.url)

        page.on("request", watch_runtime)
        page.goto(origin + path, wait_until="load")
        iframe = page.locator("iframe.live-demo-frame")
        iframe.scroll_into_view_if_needed()
        demo = iframe.content_frame
        status = demo.get_by_role("status")
        privacy = page.get_by_role("link", name="Demo privacy details")
        expect(privacy).to_have_attribute("href", "privacy.php#demo-privacy")
        expect(demo.get_by_text(re.compile("camera frames stay in your browser"))).to_be_visible()
        expect(status).to_contain_text("Choose a sample")
        first = demo.locator(".sample-card").first
        feedback = demo.locator("#sampleFeedback")
        result_section = demo.locator("#demo-predictions")
        expect(feedback).to_be_hidden()
        expect(first).to_have_attribute("aria-pressed", "false")
        cards = demo.locator(".sample-card")
        expect(cards).to_have_count(6 if path == "/autonomous-driving-demo.php" else 9)
        thumbnail_total = 0
        limit = {
            "/autonomous-driving-demo.php": 80_000,
            "/face-mask-demo.php": 45_000,
            "/vessel-demo.php": 110_000,
        }[path]
        compact_limit = {
            "/autonomous-driving-demo.php": 38_000,
            "/face-mask-demo.php": 30_000,
            "/vessel-demo.php": 57_000,
        }[path]
        compact_total = 0
        thumbnail_urls = set()
        for card in cards.all():
            thumb = card.locator("img")
            expect(thumb).to_have_attribute("loading", "lazy")
            href = thumb.evaluate("(image) => image.src")
            assert href.startswith(origin + "/assets/images/demo-samples/") and href.endswith(".webp"), href
            response = page.request.head(href)
            assert response.ok and response.headers["content-type"] == "image/webp", href
            thumbnail_total += int(response.headers["content-length"])
            compact_source = card.locator("picture source")
            expect(compact_source).to_have_attribute("media", "(max-width: 860px)")
            compact = compact_source.evaluate("source => new URL(source.srcset, source.baseURI).href")
            assert compact == href.removesuffix(".webp") + "-compact.webp", compact
            response = page.request.head(compact)
            assert response.ok and response.headers["content-type"] == "image/webp", compact
            compact_total += int(response.headers["content-length"])
            thumbnail_urls.add(href)
        assert 0 < thumbnail_total <= limit and len(thumbnail_urls) == cards.count(), (path, thumbnail_total)
        assert 0 < compact_total <= compact_limit and compact_total < thumbnail_total, (path, compact_total)
        assert not runtime_requests and not original_requests, (path, runtime_requests, original_requests)
        original = urljoin(origin + "/", first.get_attribute("data-src"))
        if path == "/face-mask-demo.php":
            expect(demo.get_by_role("heading", level=1)).to_have_text("Teachable Machine Mask Classifier")
        first.press("Enter")
        expect(status).to_have_text(RESULT, timeout=60_000)
        expect(first.locator("+ #sampleFeedback .sample-feedback-message")).to_have_text(status.inner_text())
        assert any("/demo-runtime.php?" in url for url in runtime_requests)
        if path == "/face-mask-demo.php":
            model_requests = [url for url in runtime_requests if "/assets/models/" in url]
            assert model_requests and all("/session-10-tm/" in url for url in model_requests), model_requests
        assert original_requests == [original], (path, original_requests)
        expect(demo.locator("#viewer img")).to_have_attribute("src", first.get_attribute("data-src"))
        page.remove_listener("request", watch_runtime)
        expect(first).to_have_attribute("aria-pressed", "true")
        label = first.locator(".sample-card-title").inner_text()
        note = first.locator(".sample-card-note").inner_text()
        expect(first).to_have_accessible_name(f"{label} {note}")
        assert "status:" in status.aria_snapshot()
        for width in (320, 390):
            page.set_viewport_size({"width": width, "height": 844})
            page.wait_for_function(
                """() => {
                    const frame = document.querySelector('iframe.live-demo-frame');
                    const shell = frame?.contentDocument?.querySelector('main.shell');
                    return shell && frame.clientWidth >= 200 &&
                        document.documentElement.scrollWidth === document.documentElement.clientWidth &&
                        frame.contentDocument.documentElement.scrollWidth <= frame.clientWidth + 1 &&
                        Math.abs(frame.clientHeight - shell.getBoundingClientRect().height) <= 2;
                }"""
            )
        previous_result = status.inner_text()
        demo.get_by_role("button", name="Try a built-in sample").press("Enter")
        expect(demo.get_by_role("region", name="Built-in samples")).to_be_focused()
        second = demo.locator(".sample-card").last
        second.scroll_into_view_if_needed()
        second.focus()
        page.keyboard.press("Enter")
        expect(second).to_have_attribute("aria-pressed", "true")
        expect(status).not_to_have_text(previous_result)
        expect(status).to_have_text(RESULT)
        expect(second).to_be_focused()
        summary = second.locator("+ #sampleFeedback .sample-feedback-message")
        expect(summary).to_have_text(status.inner_text())
        expect(summary).to_be_in_viewport()
        page.keyboard.press("Tab")
        details = feedback.get_by_role("button", name="View full predictions")
        expect(details).to_be_focused()
        page.keyboard.press("Enter")
        expect(result_section).to_be_focused()
        expect(result_section).to_be_in_viewport()
        page.keyboard.press("Tab")
        expect(demo.get_by_role("button", name="Back to selected sample")).to_be_focused()
        page.keyboard.press("Enter")
        expect(second).to_be_focused()
        expect(second).to_be_in_viewport()

        page.set_viewport_size({"width": 320, "height": 720})
        demo.get_by_role("button", name="Try a built-in sample").tap()
        first.tap()
        expect(first.locator("+ #sampleFeedback .sample-feedback-message")).to_have_text(RESULT)
        expect(first.locator("+ #sampleFeedback .sample-feedback-message")).to_be_in_viewport()
        details.tap()
        expect(result_section).to_be_in_viewport()
        demo.get_by_role("button", name="Back to selected sample").tap()
        expect(first).to_be_in_viewport()
        print(f"PASS {path}: mobile reflow, inline sample feedback, keyboard and touch prediction round trips")


def verify_demo_entry(browser, origin):
    page = browser.new_page(viewport={"width": 390, "height": 844},
                            is_mobile=browser.browser_type.name != "firefox", has_touch=True)
    try:
        for path in DEMO_PATHS:
            assert page.goto(origin + path, wait_until="load").ok
            frame = page.locator("iframe.live-demo-frame")
            frame.content_frame.locator("#uploadBtn").wait_for(state="attached", timeout=15_000)
            expect(frame.content_frame.locator(".shell")).to_have_class("shell shell--embedded")
            # Read the child controls without scrolling the outer page to the iframe.
            box = frame.evaluate("""async (frame) => {
                await document.fonts.ready;
                const doc = frame.contentDocument;
                const button = doc?.getElementById('uploadBtn');
                if (!button) return null;
                const bounds = button.getBoundingClientRect();
                return { bottom: frame.getBoundingClientRect().top + bounds.bottom, viewport: innerHeight };
            }""")
            assert box and 0 < box["bottom"] <= box["viewport"], (path, box)
            title = page.title().split(" | ")[0]
            expect(page.get_by_role("heading", level=1, name=title)).to_be_visible()
            expect(frame.content_frame.get_by_role("heading", level=1)).to_have_class("demo-context")
            standalone = page.get_by_role("link", name="Open standalone demo")
            href = standalone.get_attribute("href")
            standalone.press("Enter")
            expect(page).to_have_url(urljoin(origin + "/", href))
            frame_title = page.get_by_role("heading", level=1)
            expect(frame_title).not_to_have_class("demo-context")
            assert frame_title.bounding_box()["height"] > 1
            expect(page.get_by_text(re.compile("camera frames stay in your browser"))).to_be_visible()
    finally:
        page.close()
    print("PASS demo input controls above the fold and full standalone context on a 390px mobile viewport")


def verify_demo_touch_targets(browser, origin):
    page = browser.new_page(viewport={"width": 320, "height": 844},
                            is_mobile=browser.browser_type.name != "firefox", has_touch=True)
    try:
        assert page.evaluate("matchMedia('(pointer: coarse)').matches")
        for path in DEMO_PATHS:
            assert page.goto(origin + path, wait_until="load").ok
            frame = page.locator("iframe.live-demo-frame").content_frame
            upload = frame.locator("#uploadBtn")
            expect(upload).to_be_visible()
            buttons = frame.locator(".controls button")
            sizes = buttons.evaluate_all("""buttons => buttons.map(button => {
                const {left, right, width, height} = button.getBoundingClientRect();
                return {id: button.id, left, right, width, height, view: innerWidth};
            })""")
            assert sizes and all(s["width"] >= 44 and s["height"] >= 44 and
                                 0 <= s["left"] < s["right"] <= s["view"] for s in sizes), (path, sizes)

            bounds = upload.bounding_box()
            with page.expect_file_chooser() as chooser:
                upload.tap(position={"x": bounds["width"] / 2, "y": bounds["height"] - 3})
            assert chooser.value.element.get_attribute("id") == "imageInput", path
    finally:
        page.close()
    print("PASS 44px demo touch targets and image chooser activation at 320px")


def verify_mask_model_choice(browser, origin):
    url = origin + "/face-mask-demo.php"
    page = browser.new_page(viewport={"width": 390, "height": 844}, is_mobile=True, has_touch=True)
    try:
        model_requests = []
        page.on("request", lambda r: model_requests.append(r.url) if "/assets/models/" in r.url else None)
        assert page.goto(url, wait_until="load").ok
        choices = page.get_by_role("navigation", name="Face mask model")
        light = choices.get_by_role("link", name="Teachable Machine (2 MB)")
        capstone = choices.get_by_role("link", name="ResNet50 (47 MB)")
        frame = page.locator("#live-demo iframe")
        title = frame.content_frame.get_by_role("heading", level=1)
        expect(light).to_have_attribute("aria-current", "true")
        expect(title).to_have_text("Teachable Machine Mask Classifier")
        capstone.press("Enter")
        expect(page).to_have_url(url + "?engine=capstone")
        expect(page.locator('link[rel="canonical"]')).to_have_attribute("href", url)
        expect(capstone).to_have_attribute("aria-current", "true")
        expect(light).not_to_have_attribute("aria-current", "true")
        expect(title).to_have_text("ResNet50 Mask Classifier")
        standalone = page.get_by_role("link", name="Open standalone demo")
        assert urlsplit(standalone.get_attribute("href")).query == "engine=capstone"
        assert not model_requests, model_requests

        sample = frame.content_frame.locator(".sample-card").first
        with page.expect_response(re.compile(r"/assets/models/session-10-capstone-resnet50-fp16/model\.json\?v=[a-f0-9]{12}$")) as packed:
            sample.press("Enter")
        assert packed.value.ok
        assert any(weight.get("quantization", {}).get("dtype") == "float16"
                   for group in packed.value.json()["weightsManifest"] for weight in group["weights"])
        expect(frame.content_frame.get_by_role("status")).to_have_text(RESULT, timeout=60_000)
        assert model_requests and all("/session-10-capstone-resnet50-fp16/" in item for item in model_requests)
        model_requests.clear()
        light.tap()
        expect(page).to_have_url(url)
        expect(title).to_have_text("Teachable Machine Mask Classifier")
        expect(light).to_have_attribute("aria-current", "true")
        assert not model_requests, model_requests
        assert page.goto(url + "?engine[]=capstone").ok
        expect(light).to_have_attribute("aria-current", "true")
        expect(title).to_have_text("Teachable Machine Mask Classifier")
    finally:
        page.close()
    print("PASS face mask model choice, distinct standalone and embedded modes, canonical URL, and on-demand ResNet50 inference")


def verify_demo_landscape(browser, origin):
    page = browser.new_page(viewport={"width": 844, "height": 390},
                            is_mobile=browser.browser_type.name != "firefox", has_touch=True)
    try:
        for path in DEMO_PATHS:
            page.set_viewport_size({"width": 844, "height": 390})
            url = origin + path
            assert page.goto(url, wait_until="load").ok
            target = page.get_by_role("region", name="Embedded demo")
            frame = target.locator("iframe")
            demo = frame.content_frame
            link = page.get_by_role("link", name="Jump to demo")
            expect(link).to_be_visible()
            link.press("Enter")
            expect(page).to_have_url(url + "#live-demo")
            expect(target).to_be_focused()
            expect(demo.locator("#uploadBtn")).to_be_in_viewport()
            page.keyboard.press("Tab")
            if browser.browser_type.name == "firefox":
                # Gecko exposes the iframe itself before entering its controls.
                expect(frame).to_be_focused()
                page.keyboard.press("Tab")
            expect(demo.locator("#uploadBtn")).to_be_focused()
            assert frame.evaluate("""(el) => {
                const doc = el.contentDocument;
                const grid = doc.querySelector('.sample-grid');
                const cards = [...grid.querySelectorAll('.sample-card')];
                return cards.length > 0 && grid.scrollHeight < 660 && cards.every(card => {
                    const image = card.querySelector('img').getBoundingClientRect();
                    return image.width === 64 && image.height === 64 && card.scrollWidth <= card.clientWidth + 2;
                });
            }"""), path
            # A resize back to portrait must preserve the same loaded input controls.
            page.set_viewport_size({"width": 390, "height": 844})
            expect(link).not_to_be_visible()
            expect(demo.get_by_role("button", name="Try a built-in sample")).to_be_visible()
            assert frame.evaluate("""(el) => {
                const doc = el.contentDocument;
                return doc.documentElement.scrollWidth <= el.clientWidth + 1 && document.documentElement.scrollWidth === 390;
            }"""), path
    finally:
        page.close()
    print("PASS landscape demo jump, compact sample rows, and portrait reflow")


def verify_sticky_demo_focus(browser, origin):
    with browser.new_page(viewport={"width": 1180, "height": 535}, reduced_motion="reduce") as page:
        for path in DEMO_PATHS:
            assert page.goto(origin + path).ok
            frame = page.locator("iframe.live-demo-frame")
            frame.scroll_into_view_if_needed()
            demo = frame.content_frame
            upload = demo.locator("#uploadBtn")
            expect(upload).to_be_visible()
            # Put the auto-height frame under the stuck header, then reverse-tab from Camera.
            demo.locator("#startBtn").evaluate("(button) => button.focus({preventScroll: true})")
            assert frame.evaluate("""frame => {
                const upload = frame.contentDocument.getElementById('uploadBtn');
                const offset = () => frame.getBoundingClientRect().top + frame.clientTop + upload.getBoundingClientRect().top;
                window.scrollBy({top: offset() - 15, behavior: 'instant'});
                const nav = document.querySelector('.nav-shell').getBoundingClientRect();
                return nav.top <= 1 && offset() + upload.offsetHeight < nav.bottom;
            }"""), path
            if demo.locator("#videoBtn:visible").count():
                page.keyboard.press("Shift+Tab")
                expect(demo.locator("#videoBtn")).to_be_focused()
                page.wait_for_function("""() => {
                    const frame = document.querySelector('iframe.live-demo-frame');
                    const nav = document.querySelector('.nav-shell').getBoundingClientRect();
                    return frame.getBoundingClientRect().top + frame.clientTop +
                        frame.contentDocument.activeElement.getBoundingClientRect().top >= nav.bottom + 3;
                }""", timeout=5000)
            page.keyboard.press("Shift+Tab")
            expect(upload).to_be_focused()
            page.wait_for_function("""() => {
                const frame = document.querySelector('iframe.live-demo-frame');
                const nav = document.querySelector('.nav-shell').getBoundingClientRect();
                const rect = frame.contentDocument.querySelector('#uploadBtn').getBoundingClientRect();
                const top = frame.getBoundingClientRect().top + frame.clientTop + rect.top;
                return top >= nav.bottom + 3 && top + rect.height <= innerHeight;
            }""", timeout=5000)
    print("PASS keyboard focus in all flagship frames stays below the sticky desktop navigation")


def verify_demo_startup_fallback(browser, origin):
    projects = (
        "/autonomous-driving-capstone.php", "/capstone-session-10.php", "/automating-port-operations.php",
    )
    for mode in ("no JavaScript", "missing runtime helper", "missing startup script", "no WebAssembly"):
        page = browser.new_page(viewport={"width": 320, "height": 844}, java_script_enabled=mode != "no JavaScript")
        try:
            if mode == "missing runtime helper":
                page.route(re.compile(r"/assets/js/demo-runtime\.js(?:\?|$)"), lambda route: route.abort())
            if mode == "missing startup script":
                page.route(re.compile(r"/assets/js/demo-startup\.js(?:\?|$)"), lambda route: route.abort())
            if mode == "no WebAssembly":
                page.add_init_script("window.WebAssembly = undefined;")
            for path, project in zip(DEMO_PATHS, projects):
                for standalone in (False, True):
                    assert page.goto(origin + path).ok
                    if standalone:
                        page.get_by_role("link", name="Open standalone demo").press("Enter")
                        demo = page
                    else:
                        demo = page.frame_locator("iframe.live-demo-frame")
                    fallback = demo.locator("[data-demo-unavailable]")
                    if mode == "no WebAssembly" and path != DEMO_PATHS[0]:
                        expect(fallback).not_to_be_visible()
                        expect(demo.locator(".sample-card").first).to_be_visible()
                        continue
                    expect(fallback).to_be_visible()
                    expect(fallback).to_contain_text("needs JavaScript")
                    expect(demo.get_by_role("button")).to_have_count(0)
                    link = fallback.get_by_role("link", name=re.compile("project and saved results"))
                    expect(link).to_have_attribute("href", project)
                    link.press("Enter")
                    expect(page).to_have_url(origin + project)
        finally:
            page.close()

    for disabled in (True, False):
        page = browser.new_page(viewport={"width": 320, "height": 844}, java_script_enabled=not disabled)
        try:
            if not disabled:
                page.route(re.compile(r"/assets/js/demo-frame\.js(?:\?|$)"), lambda route: route.abort())
            for path, engines in (
                ("/session-10-mask-test.php", ("capstone", "optimized", "tm")),
                ("/capstone-session-10.php", ("tm", "capstone")),
            ):
                assert page.goto(origin + path).ok
                panels = page.locator("details[data-demo-disclosure]")
                expect(panels).to_have_count(len(engines))
                for index, engine in enumerate(engines):
                    panel = panels.nth(index)
                    panel.locator("summary").press("Enter")
                    link = panel.get_by_role("link", name=re.compile("standalone"))
                    expect(link).to_be_visible()
                    expect(panel.locator("iframe")).not_to_be_visible()
                    assert not panel.locator("iframe").get_attribute("src")
                    assert parse_qs(urlsplit(link.get_attribute("href")).query)["engine"] == [engine]
                    assert page.locator("html").evaluate("(el) => el.scrollWidth === el.clientWidth")
        finally:
            page.close()
    print("PASS keyboard-accessible demo fallbacks with JavaScript disabled, helpers blocked, or WASM unavailable")


def verify_embed_delivery_recovery(browser, origin):
    for path, filename, outage in (
        ("/autonomous-driving-demo.php", "autonomous-driving-classifier.html", "abort"),
        ("/vessel-demo.php", "automating-port-operations-detector.html", "503"),
        ("/face-mask-demo.php", "session-10-maskdetector.html", "timeout"),
        ("/session-10-mask-test.php", "session-10-maskdetector.html", "503"),
    ):
        page = browser.new_page(viewport={"width": 390, "height": 844}, is_mobile=True, has_touch=True)
        comparison = path == "/session-10-mask-test.php"
        frame_route = re.compile(r"/assets/demos/" + re.escape(filename) + r"\?")
        attempts = []
        held = []
        try:
            page.add_init_script("""(() => {
                const schedule = window.setTimeout;
                window.setTimeout = (callback, delay, ...args) =>
                    schedule(callback, delay === 20000 ? 1500 : delay, ...args);
            })()""")

            def fail_once(route):
                attempts.append(route.request.url)
                if len(attempts) > 1:
                    route.continue_()
                elif outage == "abort":
                    route.abort()
                elif outage == "503":
                    route.fulfill(status=503, content_type="text/html", body="<title>Demo temporarily unavailable</title>")
                else:
                    held.append(route)

            page.route(frame_route, fail_once)
            response = page.goto(origin + path, wait_until="domcontentloaded")
            assert response.ok
            scope = page.locator("details[data-demo-disclosure]").first if comparison else page.locator("main")
            iframe = scope.locator("iframe.live-demo-frame")
            if comparison:
                scope.locator("summary").press("Enter")
            else:
                iframe.evaluate("el => { if (!el.hidden) el.scrollIntoView({block:'center'}); }")
            status = scope.get_by_role("status", include_hidden=True)
            # WebKit may leave a blocked frame blank without a load event.
            failure = {
                "timeout": "took too long to load",
                "503": "could not load",
                "abort": re.compile(r"could not load|took too long to load"),
            }[outage]
            expect(status).to_contain_text(failure, timeout=10_000)
            expect(iframe).to_be_hidden()
            expect(scope.locator("iframe.live-demo-frame[src]")).to_have_count(0)
            for route in held:
                route.abort()
            standalone = scope.get_by_role("link", name=re.compile("standalone"))
            expect(standalone).to_be_visible()
            assert urlsplit(standalone.get_attribute("href")).path.endswith("/" + filename)
            retry = scope.get_by_role("button", name="Retry embedded demo")
            if not comparison:
                page.set_viewport_size({"width": 844, "height": 390})
                page.get_by_role("link", name="Jump to demo").press("Enter")
                expect(page).to_have_url(origin + path + "#live-demo")
                expect(page.get_by_role("region", name="Embedded demo")).to_be_focused()
                page.keyboard.press("Tab")
                expect(retry).to_be_focused()
            retry.press("Enter")
            expect(status).to_have_text("Embedded demo ready.", timeout=15_000)
            expect(status).to_be_focused()
            expect(retry).to_be_hidden()
            expect(iframe.content_frame.get_by_role("button", name="Try a built-in sample")).to_be_visible()
            page.keyboard.press("Tab")
            expect(iframe.content_frame.locator("#uploadBtn")).to_be_focused()
            assert len(attempts) == 2
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
            if comparison:
                scope.locator("summary").press("Enter")
                expect(iframe).to_be_hidden()
                expect(scope.locator("iframe.live-demo-frame[src]")).to_have_count(0)
                expect(status).to_be_empty()
                scope.locator("summary").press("Enter")
                expect(iframe.content_frame.locator("#uploadBtn")).to_be_visible()
                expect(status).to_be_empty()
                assert len(attempts) == 3
        finally:
            page.close()
    print("PASS embedded frame abort, HTTP outage, timeout, keyboard retry, and comparison reopening")


def verify_sample_thumbnail_failure(browser, origin):
    page = browser.new_page(viewport={"width": 390, "height": 844})
    try:
        preview = re.compile(r"/assets/images/demo-samples/vessel-v01-compact\.webp$")
        page.route(preview, lambda route: route.abort())
        assert page.goto(origin + "/assets/demos/automating-port-operations-detector.html").ok
        sample = page.locator(".sample-card").first
        sample.scroll_into_view_if_needed()
        expect(sample.locator("img")).to_be_hidden()
        expect(sample).to_have_accessible_name("Reference Sample 01 Built-in vessel image")
        sample.press("Enter")
        expect(page.get_by_role("status")).to_have_text(RESULT, timeout=60_000)
        expect(page.locator("#viewer img")).to_have_attribute("src", sample.get_attribute("data-src"))
    finally:
        page.close()
    print("PASS unavailable sample thumbnail preserves keyboard selection and original-image inference")


def verify_responsive_demo_thumbnails(browser, origin):
    for width, compact in ((390, True), (844, True), (1100, False)):
        with browser.new_page(viewport={"width": width, "height": 844}, device_scale_factor=2) as page:
            for path in DEMO_PATHS:
                requested = []

                def record(request):
                    if "/assets/images/demo-samples/" in request.url:
                        requested.append(request.url)

                page.on("request", record)
                assert page.goto(origin + path).ok
                frame = page.locator("iframe.live-demo-frame")
                frame.scroll_into_view_if_needed()
                assert frame.evaluate("(el, compact) => (el.clientWidth <= 860) === compact", compact), path
                image = frame.content_frame.locator(".sample-card img").first
                image.scroll_into_view_if_needed()
                selected, natural_width, natural_height, displayed = image.evaluate("""async image => {
                    await image.decode();
                    return [image.currentSrc, image.naturalWidth, image.naturalHeight, image.getBoundingClientRect().width];
                }""")
                assert selected.endswith("-compact.webp") == compact, (width, path, selected)
                assert requested and all(url.endswith("-compact.webp") == compact for url in requested), requested
                if compact:
                    assert (natural_width, natural_height) == (192, 192) and 50 <= displayed <= 64, (path, displayed)
                else:
                    assert max(natural_width, natural_height) <= 320 and displayed > 64, (path, displayed)
                page.remove_listener("request", record)
    print("PASS compact mobile and landscape thumbnails only; desktop keeps the original previews")


def verify_vessel_baseline_predictions(browser, origin):
    from hashlib import sha256

    page = browser.new_page(viewport={"width": 320, "height": 844}, java_script_enabled=False)
    url = origin + "/automating-port-operations.php"
    try:
        assert page.goto(url).ok
        card = page.get_by_role("link", name=re.compile(r"^Custom CNN plot Confusion matrix"))
        card.press("Enter")
        expect(page).to_have_url(url + "#vessel-baseline-predictions")
        section = page.get_by_role("region", name="Custom CNN confusion matrix")
        expect(section).to_be_focused()
        chart = section.get_by_role("link", name="View original confusion matrix image")
        chart_path = parse_qs(urlsplit(chart.get_attribute("href")).query)["path"][0]
        chart_raw = page.request.get(origin + "/artifact.php?" + urlencode({"path": chart_path}))
        assert chart_raw.ok and chart_raw.headers["content-type"].startswith("image/png")
        digest = sha256(chart_raw.body()).hexdigest()
        if origin != "https://francisburnet.com" and digest != "846c025c38c3207fff29bf72426ada140b43a3a8e9ebfb0ee8b27ffe889cb246":
            expect(section).to_contain_text("verified text breakdown is unavailable")
            expect(section.get_by_role("table")).to_have_count(0)
            print("PASS vessel confusion matrix fallback for a different local heatmap")
            return
        assert digest == "846c025c38c3207fff29bf72426ada140b43a3a8e9ebfb0ee8b27ffe889cb246"
        expect(section).to_contain_text("94 of 237 test images")
        expect(section).to_contain_text("3 of 9 classes")
        report = section.get_by_role("link", name="Read the baseline classification report")
        path = parse_qs(urlsplit(report.get_attribute("href")).query)["path"][0]
        raw = page.request.get(origin + "/artifact.php?" + urlencode({"path": path}))
        assert raw.ok
        saved = {}
        for line in raw.text().splitlines():
            if match := re.fullmatch(r"\s*([a-z_]+)\s+([\d.]+)\s+([\d.]+)\s+([\d.]+)\s+(\d+)\s*", line):
                label, precision, recall, f1, support = match.groups()
                saved[label.replace("_", " ").capitalize()] = (float(precision), float(recall), float(f1), int(support))
        assert len(saved) == 9
        section.get_by_text("Show predictions by actual class", exact=True).press("Enter")
        table = section.get_by_role("table", name=re.compile("^Custom CNN predictions"))
        expect(table).to_be_visible()
        expect(table.locator("tbody tr")).to_have_count(9)
        predicted_totals = dict.fromkeys(saved, 0)
        correct_by_label = {}
        for row in table.locator("tbody tr").all():
            label = row.locator('th[scope="row"]').inner_text()
            correct, errors = row.get_by_role("cell").all_inner_texts()
            correct = int(correct)
            wrong = {} if errors == "None" else {
                name.capitalize(): int(count) for name, count in (entry.split(": ") for entry in errors.split("; "))
            }
            assert label not in wrong and set(wrong).issubset(saved)
            assert correct + sum(wrong.values()) == saved[label][3]
            correct_by_label[label] = correct
            for prediction, count in (wrong | {label: correct}).items():
                predicted_totals[prediction] += count
        for label, correct in correct_by_label.items():
            precision, recall, f1, support = saved[label]
            denominator = predicted_totals[label]
            assert round(correct / denominator, 4) == precision if denominator else precision == 0
            assert round(correct / support, 4) == recall
            assert round(2 * correct / (denominator + support), 4) == f1
        assert sum(correct_by_label.values()) == 94
        assert page.evaluate("document.documentElement.scrollWidth === 320")
        for link in (chart, report):
            link.press("Enter")
            page.get_by_role("link", name=re.compile(r"^Back to .*Port Operations")).press("Enter")
            expect(page).to_have_url(url + "#vessel-baseline-predictions")
            expect(section).to_be_focused()
    finally:
        page.close()
    print("PASS vessel matrix counts, matching classification report, 320px reflow, and keyboard artifact returns")


def verify_case_studies(page, origin):
    page.set_viewport_size({"width": 320, "height": 844})
    vessel_url = origin + "/automating-port-operations.php"
    assert page.goto(vessel_url).ok
    notebook = page.get_by_role("link", name="Read Saved Notebook")
    preview = page.request.head(urljoin(vessel_url, notebook.get_attribute("href")))
    assert preview.ok and preview.headers["content-type"].startswith("text/html")
    expect(page.get_by_role("link", name="View in Colab (new tab)")).to_have_attribute(
        "href", re.compile(r"^https://colab\.research\.google\.com/github/FrancisBurnet/francisburnet/blob/main/.+\.ipynb$")
    )
    expect(page.get_by_text("Retraining requires", exact=False)).to_contain_text("original training images")
    results = page.locator("#model-results")
    metrics_link = results.get_by_role("link", name="View model comparison JSON")
    params = parse_qs(urlsplit(metrics_link.get_attribute("href")).query)
    raw_metrics = page.request.get(origin + "/artifact.php?" + urlencode({"path": params["path"][0]}))
    assert raw_metrics.ok
    metrics = raw_metrics.json()
    baseline = f"{metrics['custom_cnn']['accuracy']:.2%}"
    transfer = f"{metrics['transfer_learning']['accuracy']:.2%}"
    expect(results).to_contain_text("evaluated on different held-out splits")
    splits = results.get_by_role("region", name="Test splits by class")
    manifests = []
    for label, model, score in (
        ("Custom CNN", "Custom CNN baseline", baseline),
        ("MobileNetV2", "MobileNetV2 transfer learning", transfer),
    ):
        link = splits.get_by_role("link", name=f"{label} split manifest")
        view = urljoin(vessel_url, link.get_attribute("href"))
        query = parse_qs(urlsplit(view).query)
        assert query["return"] == ["automating-port-operations.php#vessel-test-splits"]
        raw = page.request.get(origin + "/artifact.php?" + urlencode({"path": query["path"][0]}))
        assert raw.ok
        split = raw.json()
        assert sum(value["test"] for value in split["class_counts"].values()) == split["test_total"]
        manifests.append(split)
        row = results.get_by_role("row", name=re.compile(model))
        expect(row.get_by_role("cell").nth(0)).to_have_text(str(split["test_total"]))
        expect(row.get_by_role("cell").nth(1)).to_have_text(score)
    splits.locator("summary").press("Enter")
    table = splits.get_by_role("table", name="Held-out images by source label")
    expect(table.locator("tbody tr")).to_have_count(9)
    for category in manifests[0]["class_counts"]:
        name = category.replace("_", " ").capitalize()
        row = table.get_by_role("row").filter(has=page.get_by_role("rowheader", name=name, exact=True))
        expect(row.get_by_role("cell")).to_have_text([
            str(split["class_counts"][category]["test"]) for split in manifests
        ])
    assert page.evaluate("document.documentElement.scrollWidth === 320")
    splits.get_by_role("link", name="Custom CNN split manifest").press("Enter")
    page.get_by_role("link", name=re.compile(r"^Back to .*Port Operations")).press("Enter")
    expect(page).to_have_url(vessel_url + "#vessel-test-splits")
    expect(splits).to_be_focused()
    metadata_link = results.get_by_role("link", name=re.compile("browser export"))
    metadata = page.request.get(origin + "/" + metadata_link.get_attribute("href"))
    assert metadata.ok
    expect(results).to_contain_text(f"{metadata.json()['testAccuracy']:.2%} test accuracy for its source model")
    assert page.evaluate("document.documentElement.scrollWidth === 320")
    metrics_link.click()
    expect(page.get_by_role("heading", level=1)).to_contain_text("model_comparison_summary.json")
    page.get_by_role("link", name=re.compile(r"^Back to .*Port Operations")).click()
    expect(page).to_have_url(vessel_url + "#model-results")
    expect(results).to_be_focused()

    assert page.goto(origin + "/").ok
    home_card = page.locator(".highlight-tile").filter(has=page.get_by_role("heading", name="Vessel Type Classifier for Port Operations"))
    expect(home_card).to_contain_text(f"On separate test splits, the saved runs recorded {baseline} accuracy for the custom CNN and {transfer} for MobileNetV2.")
    mask_card = page.locator(".highlight-tile").filter(has=page.get_by_role("heading", name="3-Class Face Mask Detector"))
    mask_course = urljoin(origin + "/", mask_card.get_by_role("link", name="View Capstone").get_attribute("href"))
    driving_card = page.locator(".highlight-tile").filter(has=page.get_by_role("heading", name="Autonomous Driving Vehicle Detection"))
    driving_url = urljoin(origin + "/", driving_card.get_by_role("link", name="View Project").get_attribute("href"))

    assert page.goto(mask_course).ok
    summary_link = page.get_by_role("link", name="Open Summary JSON", exact=True).first
    mask_evidence = page.request.get(urljoin(mask_course, summary_link.get_attribute("href")))
    assert mask_evidence.ok
    mask_summary = mask_evidence.json()
    assert mask_summary["best_model"]["model"] == "ResNet50"
    accuracy = f"{mask_summary['best_model']['test_accuracy']:.2%}"
    train, test = (sum(group[split] for group in mask_summary["generated_counts"].values()) for split in ("train", "test"))
    expect(page.get_by_text("The browser runs the Session 10 ResNet50", exact=False)).to_contain_text(
        f"original course evaluation recorded {accuracy} test accuracy"
    )

    assert page.goto(driving_url).ok
    yolo_link = page.get_by_role("link", name=re.compile("Final detector results"))
    yolo_evidence = page.request.get(urljoin(driving_url, yolo_link.get_attribute("href")))
    assert yolo_evidence.ok
    yolo = {row["metric"]: float(row["value"]) for row in DictReader(yolo_evidence.text().splitlines())}
    yolo_result = page.locator("#project-writeup").get_by_role("listitem").filter(has_text="YOLOv8n:")
    for label, key in (("mAP@50", "test_map50"), ("mAP@50\u201395", "test_map50_95"), ("precision", "test_precision"), ("recall", "test_recall")):
        expect(yolo_result).to_contain_text(f"{label} {yolo[key]:.4f}")
    expect(page.get_by_text("The live demo uses a separate vehicle image classifier", exact=False)).to_contain_text("does not run YOLOv8n")
    expect(page.get_by_role("link", name="Try Browser Vehicle Classifier")).to_have_attribute("href", "autonomous-driving-demo.php")

    assert page.goto(origin + "/").ok
    expect(mask_card).to_contain_text(f"{accuracy} accuracy on the original course test split")
    expect(driving_card).to_contain_text(f"{yolo['test_map50']:.4f} mAP@50 on the blind test")
    expect(mask_card).to_contain_text(f"{train:,} training images and {test:,} held-out test images")
    expect(mask_card).to_contain_text("a separate Teachable Machine classifier")
    assert page.goto(driving_url).ok
    charts = page.locator("#crash-record-charts")
    for position, value in enumerate(("2022", "California", "22 deaths")):
        expect(charts.locator("figure").nth(position).locator("figcaption")).to_contain_text(value)
    state_summary = charts.locator("summary")
    state_summary.focus()
    page.keyboard.press("Enter")
    expect(charts.get_by_text(re.compile("^California 91;"))).to_be_visible()
    assert page.evaluate("document.documentElement.scrollWidth === 320")
    for label in ("yearly event counts", "country event counts", "Autopilot death distribution"):
        charts.get_by_role("link", name=re.compile(label)).click()
        expect(page.get_by_role("table", name=re.compile("CSV preview"))).to_be_visible()
        page.get_by_role("link", name=re.compile("Back to Autonomous Driving")).click()
        expect(page).to_have_url(driving_url + "#crash-record-charts")
    print("PASS case studies: source-backed metrics, keyboard chart data, and mobile reflow")


def verify_project_banners(page, origin):
    page.set_viewport_size({"width": 320, "height": 844})
    for path in (
        "/autonomous-driving-capstone.php",
        "/automating-port-operations.php",
        "/capstone-session-10.php",
        "/capstone-1.php",
    ):
        assert page.goto(origin + path, wait_until="load").ok
        banner = page.locator("main .hero-visual").first
        assert banner.evaluate(
            """async (banner) => {
                await document.fonts.ready;
                const img = banner.querySelector('img');
                await img.decode();
                const imageUrl = new URL(img.currentSrc);
                const frame = banner.getBoundingClientRect();
                const copy = banner.querySelector('.hero-overlay').getBoundingClientRect();
                const page = document.documentElement;
                return imageUrl.pathname.endsWith('-480.webp') && img.naturalWidth > 0 &&
                    copy.top >= frame.top && copy.bottom <= frame.bottom &&
                    page.clientWidth === 320 && page.scrollWidth === page.clientWidth;
            }"""
        ), path
    print("PASS project banners: mobile WebP selection, visible copy, and page reflow")


def verify_csv_preview_reflow(browser, origin):
    page = browser.new_page(viewport={"width": 320, "height": 720})
    try:
        for path, columns, wide in (
            (
                "Projects/Deep Learning Specialization/Autonomous Driving Capstone/outputs/tables/4a_events_by_year.csv",
                ["event_year_from_date", "event_count"], False,
            ),
            (
                "Incremental Capstones/Machine Learning Using Python/Capstone Session 8/ratings.csv",
                ["userId", "movieId", "rating", "timestamp"], True,
            ),
            (
                "Incremental Capstones/Applied Data Science with Python/Capstone 1/NSMES1988.csv",
                ["Column 1", "visits", "nvisits"], True,
            ),
        ):
            for embed in (False, True):
                address = origin + "/artifact.php?" + urlencode({"path": path, "mode": "view", "embed": int(embed)})
                response = page.goto(address)
                assert response.ok and "noindex" in response.headers["x-robots-tag"]
                region = page.get_by_role("region", name="CSV data")
                table = region.get_by_role("table", name=re.compile(r"^CSV preview"))
                headers = table.get_by_role("columnheader").all_text_contents()
                assert headers[:len(columns)] == columns and all(name.strip() for name in headers), path
                row = table.locator("tbody tr").first
                expect(row.get_by_role("cell")).to_have_count(len(headers))
                assert table.locator("tbody tr").count() <= 40
                assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), path
                assert region.evaluate("el => el.scrollWidth > el.clientWidth") == wide, path
                if wide:
                    region.focus()
                    expect(region).to_be_focused()
                    assert region.evaluate("""el => el.dispatchEvent(new KeyboardEvent('keydown', {
                        key: 'ArrowRight', ctrlKey: true, bubbles: true, cancelable: true
                    }))""")
                    region.press("ArrowRight")
                    assert region.evaluate("el => el.scrollLeft") > 0
                    region.press("ArrowLeft")
                    assert region.evaluate("el => el.scrollLeft") == 0
    finally:
        page.close()
    print("PASS small CSV reflow, named headers, bounded rows, and keyboard scrolling in page and embed")


def verify_datasets_and_profile(page, origin):
    page.set_viewport_size({"width": 320, "height": 844})
    assert page.goto(origin + "/#datasets", wait_until="load").ok
    datasets = page.locator("#datasets")
    links = datasets.get_by_role("link", name=re.compile(r"^(Preview CSV|Read attribution)\s*:"))
    expect(links).to_have_count(8)
    expect(datasets.get_by_role("link", name=re.compile(r"^View capstone\s*:"))).to_have_count(8)
    for link in links.all():
        href = link.get_attribute("href")
        assert page.request.head(origin + "/" + href, timeout=12_000).status == 200, href
    datasets.get_by_role("link", name=re.compile(r"^Preview CSV\s*: Movie Ratings$")).press("Enter")
    expect(page.get_by_role("table", name=re.compile("CSV preview"))).to_be_visible()
    page.get_by_role("link", name="Back to Portfolio").press("Enter")
    expect(page).to_have_url(origin + "/#datasets")
    assert page.evaluate("document.documentElement.scrollWidth === 320")

    contact_url = origin + "/contact.php"
    footer = page.get_by_role("contentinfo")
    footer.get_by_role("link", name="Contact Francis Burnet").press("Enter")
    expect(page).to_have_url(contact_url)
    contact = page.get_by_role("region", name="Contact and Profiles")
    profile_link = contact.get_by_role("link", name="Francis Burnet on GitHub")
    github_profile = profile_link.get_attribute("href")
    assert github_profile == "https://github.com/FrancisBurnet"
    linkedin = contact.get_by_role("link", name="Francis Burnet on LinkedIn")
    expect(linkedin).to_have_attribute("href", "https://www.linkedin.com/in/francisburnet")
    linkedin.focus()
    expect(linkedin).to_be_focused()
    expect(contact.locator("address")).to_contain_text("PO Box 1381, Bellmawr, NJ 08099")
    page.wait_for_load_state("load")
    assert page.evaluate("async () => { await document.fonts.ready; return document.documentElement.scrollWidth === 320; }")
    for route in ("privacy.php", "terms.php", "disclaimer.php", "copyright.php"):
        assert page.goto(origin + "/" + route).ok
        main = page.get_by_role("main")
        expect(main.locator("address")).to_contain_text("PO Box 1381, Bellmawr, NJ 08099")
        main.get_by_role("link", name="Contact Francis Burnet").press("Enter")
        expect(page).to_have_url(contact_url)
    profile_url = origin + "/who-is-francis-burnet.php"
    assert page.goto(profile_url).ok
    profile = json.loads(page.locator('script[type="application/ld+json"]').text_content())
    assert profile["@type"] == "ProfilePage" and profile["url"] == profile_url
    person = profile["mainEntity"]
    assert person["@type"] == "Person" and person["name"] == "Francis Burnet"
    assert person["sameAs"] == [github_profile]
    expect(page.get_by_role("img", name="Francis Burnet headshot").first).to_be_visible()
    assert page.request.head(person["image"]).ok
    print("PASS dataset links, keyboard preview return, contact links, and profile structured data")


def verify_certificates(page, origin):
    url = origin + "/certificates.php"
    for width in (320, 1440):
        page.set_viewport_size({"width": width, "height": 900})
        assert page.goto(url, wait_until="load").ok
        carousel = page.get_by_role("region", name="Featured certificates")
        carousel.get_by_role("button", name="Next certificate").press("Enter")
        carousel.get_by_role("link", name="Read Certificate Record: Microsoft Azure AI Fundamentals (AI-900)").press("Enter")
        expect(page).to_have_url(url + "#certificate-ai-900")
        record = page.get_by_role("article", name="Microsoft Azure AI Fundamentals (AI-900)")
        expect(record).to_be_focused()
        expect(record).to_contain_text("course completion, not a Microsoft exam result")
        assert record.evaluate("el => el.getBoundingClientRect().top >= Math.max(0, document.querySelector('nav').getBoundingClientRect().bottom)")
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
        assert page.locator("footer .policy-list a").evaluate_all(
            "links => links.length > 0 && links.every(link => { const r = link.getBoundingClientRect(); return r.width >= 24 && r.height >= 24; })"
        )

    gallery = page.get_by_role("region", name="All Certificate Records")
    expect(gallery.get_by_role("article")).to_have_count(8)
    assert gallery.locator("time").evaluate_all("items => items.map(el => el.dateTime)") == [
        "2026-04-16", "2026-05-28", "2026-05-26", "2026-03-16",
        "2026-04-17", "2026-02-03", "2026-01-27", "2026-02-04",
    ]
    assert gallery.get_by_text("Francis Burnet", exact=True).count() == 8
    assert gallery.get_by_text("Certificate code", exact=True).count() == 6
    flagship = gallery.get_by_role("article", name="Microsoft AI Engineer Program")
    expect(flagship.get_by_text("Microsoft and Simplilearn", exact=True)).to_be_visible()
    original_files = gallery.get_by_role("link", name=re.compile(r"^Open (?:PDF|Image): "))
    expect(original_files).to_have_count(16)
    for link in original_files.all():
        response = page.request.head(origin + "/" + link.get_attribute("href"))
        assert response.ok and response.headers["content-type"].split(";")[0] in ("image/jpeg", "application/pdf"), response.url
    print("PASS eight HTML certificate records, keyboard navigation, mobile reflow, and original files")


def verify_certificate_carousel_focus(browser, origin):
    for motion in ("reduce", "no-preference"):
        page = browser.new_page(viewport={"width": 390, "height": 844}, reduced_motion=motion)
        try:
            url = origin + "/certificates.php"
            assert page.goto(url, wait_until="load").ok
            carousel = page.get_by_role("region", name="Featured certificates")
            expect(carousel).to_have_attribute("aria-roledescription", "carousel")
            duration = float(carousel.locator(".carousel-item.active").evaluate("slide => getComputedStyle(slide).transitionDuration").removesuffix("s"))
            assert (duration < 0.001) == (motion == "reduce"), (motion, duration)
            expect(carousel).to_have_attribute("data-bs-ride", "false")
            flagship = carousel.get_by_role("heading", name="Microsoft AI Engineer Program")
            azure = carousel.get_by_role("heading", name="Microsoft Azure AI Fundamentals (AI-900)")
            carousel.get_by_role("link", name="Read Certificate Record: Microsoft AI Engineer Program").press("ArrowRight")
            expect(azure).to_be_focused()
            expect(azure).to_be_in_viewport()
            page.keyboard.press("ArrowLeft")
            expect(flagship).to_be_focused()
            expect(flagship).to_be_in_viewport()
            next_button = carousel.get_by_role("button", name="Next certificate")
            next_button.press("Enter")
            expect(carousel.locator(".carousel-item.active").get_by_role("heading")).to_have_text("Microsoft Azure AI Fundamentals (AI-900)")
            expect(next_button).to_be_focused()
            indicator = carousel.get_by_role("button", name="Microsoft AI Engineer Program")
            indicator.press("Enter")
            expect(carousel.locator(".carousel-item.active").get_by_role("heading")).to_have_text("Microsoft AI Engineer Program")
            expect(indicator).to_be_focused()
            expect(indicator).to_have_attribute("aria-current", "true")
        finally:
            page.close()
    print("PASS certificate carousel focus during arrow navigation, button activation, and reduced motion")


def verify_certificate_previews(browser, origin):
    url = origin + "/certificates.php"
    for width, scale, expected_width in ((390, 1, 480), (390, 2, 960), (1440, 1, 960)):
        page = browser.new_page(viewport={"width": width, "height": 844}, device_scale_factor=scale)
        try:
            original_requests = []
            page.on("request", lambda r: original_requests.append(r.url) if "/assets/certificates/" in r.url else None)
            assert page.goto(url, wait_until="load").ok
            carousel = page.get_by_role("region", name="Featured certificates")
            active = carousel.locator(".carousel-item.active img")
            active.scroll_into_view_if_needed()
            assert active.evaluate("async img => { await img.decode(); return img.complete; }")
            first_url = active.evaluate("img => img.currentSrc")
            assert first_url.endswith(f"/certificate-previews/ai-engineer-{expected_width}.webp"), first_url
            carousel.get_by_role("button", name="Next certificate").press("Enter")
            expect(active).to_have_attribute("src", re.compile(r"/ai-900-480\.webp$"))
            assert active.evaluate("async img => { await img.decode(); return img.naturalWidth > 0; }")
            gallery = page.get_by_role("region", name="All Certificate Records")
            if scale == 1 and width == 390:
                previews = gallery.locator("img")
                expect(previews).to_have_count(8)
                total_bytes = 0
                for image in previews.all():
                    image.scroll_into_view_if_needed()
                    assert image.evaluate("async img => { await img.decode(); return img.naturalWidth === 480; }")
                    preview = image.evaluate("img => img.currentSrc")
                    response = page.request.head(preview)
                    assert response.ok and response.headers.get("content-type") == "image/webp"
                    total_bytes += int(response.headers["content-length"])
                assert total_bytes < 145_000, total_bytes
            assert not original_requests, original_requests
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), width
        finally:
            page.close()
    print("PASS responsive featured certificate images, eight lightweight gallery previews, and no automatic original downloads")


def verify_first_party_fonts(browser, origin):
    page = browser.new_page(viewport={"width": 320, "height": 844})
    try:
        external_fonts = []
        def block_external_font(route):
            external_fonts.append(route.request.url)
            route.abort()

        page.route(re.compile(r"^https://fonts\.(?:googleapis|gstatic)\.com/"), block_external_font)
        responses = {}
        page.on("response", lambda response: responses.update({response.url: response}) if response.url.endswith(".woff2") else None)
        files = ("space-grotesk-v22-latin.woff2", "serif-4-v15-w400-600-latin.woff2")
        for route in ("/", "/who-is-francis-burnet.php"):
            assert page.goto(origin + route, wait_until="load").ok
            fonts_loaded = page.evaluate("""async () => {
                await document.fonts.ready;
                return Array.from(document.fonts).filter(face => face.status === 'loaded').map(face => face.family);
            }""")
            assert {"Space Grotesk", "Source Serif 4"} <= {name.strip("\"'") for name in fonts_loaded}, (route, fonts_loaded)
            assert page.evaluate("document.documentElement.scrollWidth === 320")
        assert not external_fonts, external_fonts
        for file in files:
            response = responses[origin + "/assets/css/" + file]
            assert response.ok and response.headers["content-type"].split(";")[0] == "font/woff2"
        assert origin + "/assets/css/serif-4-v15-latin.woff2" not in responses
        compact_serif = page.request.get(origin + "/assets/css/" + files[1])
        assert compact_serif.ok and len(compact_serif.body()) < 85_000
        for subset in ("cyrillic-ext", "cyrillic", "greek", "vietnamese", "latin-ext"):
            font = page.request.get(origin + f"/assets/css/serif-4-v15-w400-600-{subset}.woff2")
            assert font.ok and font.headers["content-type"].split(";")[0] == "font/woff2", subset

        page.route("**/assets/css/*.woff2", lambda route: route.abort())
        assert page.goto(origin + "/contact.php", wait_until="load").ok
        expect(page.get_by_role("heading", level=1, name="Connect With Francis Burnet")).to_be_visible()
        expect(page.get_by_role("main").get_by_role("link", name="Francis Burnet on LinkedIn")).to_be_visible()
        assert page.evaluate("async () => { await document.fonts.ready; return document.documentElement.scrollWidth === 320; }")
    finally:
        page.close()
    print("PASS smaller same-origin serif, all language subsets, and narrow fallback without fonts")


def verify_home_font_preload(browser, origin):
    font = "/assets/css/space-grotesk-v22-latin.woff2"
    for width, route, preloaded in ((390, "/", True), (1440, "/", False), (390, "/about.php", False)):
        page = browser.new_page(viewport={"width": width, "height": 844})
        try:
            requests = []
            page.on("request", lambda request: requests.append(request.url) if request.url == origin + font else None)
            assert page.goto(origin + route, wait_until="load").ok
            assert page.evaluate("""async () => {
                await document.fonts.ready;
                return [...document.fonts].some(face => face.family.replace(/["']/g, '') === 'Space Grotesk'
                    && face.status === 'loaded');
            }""")
            assert requests == [origin + font], (width, route, requests)
            initiators = page.evaluate("url => performance.getEntriesByName(url).map(entry => entry.initiatorType)", origin + font)
            assert initiators == ["link" if preloaded else "css"], (width, route, initiators)
        finally:
            page.close()
    print("PASS mobile homepage preload reuses the existing font request and does not affect desktop or other pages")


def verify_certificate_fallback(browser, origin):
    for mode in ("no JavaScript", "Bootstrap blocked", "site script blocked"):
        page = browser.new_page(viewport={"width": 320, "height": 844}, java_script_enabled=mode != "no JavaScript")
        try:
            if mode == "Bootstrap blocked":
                page.route("**/bootstrap-5-3-3.php?asset=js", lambda route: route.abort())
            if mode == "site script blocked":
                page.route(re.compile(r"/assets/js/main\.js(?:\?|$)"), lambda route: route.abort())
            url = origin + "/certificates.php"
            assert page.goto(url, wait_until="load").ok
            featured = page.get_by_role("region", name="Featured certificates")
            expect(featured.get_by_role("heading", level=3)).to_have_count(1)
            expect(featured.get_by_role("button")).to_have_count(0)
            assert featured.get_attribute("aria-roledescription") is None
            link = featured.get_by_role("link", name=re.compile("^Read Certificate Record"))
            href = link.get_attribute("href")
            link.press("Enter")
            expect(page).to_have_url(url + href)
            expect(page.locator(href)).to_be_focused()
            gallery = page.get_by_role("region", name="All Certificate Records")
            expect(gallery.get_by_role("article")).to_have_count(8)
            page.get_by_role("link", name="Browse all certificate records").press("Enter")
            expect(gallery).to_be_focused()
            assert page.evaluate("document.documentElement.scrollWidth === 320"), mode
        finally:
            page.close()
    print("PASS certificate records and keyboard links with carousel scripts unavailable")


def verify_navigation_without_cdn(browser, origin):
    page = browser.new_page(viewport={"width": 320, "height": 740}, is_mobile=True, has_touch=True)
    try:
        page.route(re.compile(r"^https://cdn\.jsdelivr\.net/"), lambda route: route.abort())
        assets = []
        page.on("response", lambda response: assets.append(response) if "/bootstrap-5-3-3.php?asset=" in response.url else None)
        assert page.goto(origin + "/", wait_until="load").ok
        assert len(assets) == 2
        for response in assets:
            assert response.ok and urlsplit(response.url).netloc == urlsplit(origin).netloc
            assert "immutable" in response.headers.get("cache-control", "")
            assert response.headers.get("content-encoding") == "gzip", response.url
        assert page.request.get(origin + "/bootstrap-5-3-3.php?asset=unknown").status == 404
        nav = page.get_by_role("navigation", name="Primary")
        toggle = nav.get_by_role("button", name="Toggle navigation")
        projects = nav.get_by_role("button", name="Projects", exact=True)
        expect(projects).not_to_be_visible()
        toggle.press("Enter")
        expect(toggle).to_have_attribute("aria-expanded", "true")
        projects.focus()
        projects.press("Enter")
        overview = nav.get_by_role("link", name="All Projects")
        expect(overview).to_be_visible()
        overview.press("Escape")
        expect(projects).to_be_focused()
        expect(overview).not_to_be_visible()
        projects.press("Enter")
        overview.press("Enter")
        expect(page).to_have_url(origin + "/projects.php")
        page.wait_for_load_state("load")
        layout = page.evaluate("""async () => {
            await document.fonts.ready;
            return [document.documentElement.clientWidth, document.documentElement.scrollWidth];
        }""")
        assert layout == [320, 320], layout

        url = origin + "/certificates.php"
        assert page.goto(url, wait_until="load").ok
        carousel = page.get_by_role("region", name="Featured certificates")
        expect(carousel).to_have_attribute("aria-roledescription", "carousel")
        carousel.get_by_role("button", name="Next certificate").press("Enter")
        carousel.get_by_role("link", name="Read Certificate Record: Microsoft Azure AI Fundamentals (AI-900)").press("Enter")
        expect(page).to_have_url(url + "#certificate-ai-900")
        expect(page.get_by_role("article", name="Microsoft Azure AI Fundamentals (AI-900)")).to_be_focused()
    finally:
        page.close()
    print("PASS compressed first-party Bootstrap, keyboard navigation and carousel with jsDelivr blocked")


def verify_home_brand_and_grouped_navigation(browser, origin):
    for width, height in ((1440, 900), (1024, 600), (1024, 410), (390, 844), (320, 560)):
        page = browser.new_page(viewport={"width": width, "height": height})
        try:
            assert page.goto(origin + "/", wait_until="load").ok
            main = page.get_by_role("main")
            hero = main.get_by_role("heading", level=1, name="Francis Burnet - AI Engineering Portfolio")
            logo = hero.get_by_role("img")
            expect(logo).to_have_attribute("src", "assets/images/fb-logo-long-dark.png")
            assert logo.evaluate("""image => image.complete && image.naturalWidth > 0
                && Math.abs(image.width / image.height - 1437 / 356) < .1""")
            assert 174 <= logo.bounding_box()["width"] <= 680
            if height >= 560:
                expect(logo).to_be_in_viewport(ratio=1)
            expect(page.locator(".hero-shell")).not_to_have_class(re.compile("hero-shell--compact"))
            assert [heading.split(" ", 3)[0] for heading in main.get_by_role("heading", level=2).all_inner_texts()] == [
                "Built", "Training", "Datasets", "Interactive", "What", "Quick",
            ]

            nav = page.get_by_role("navigation", name="Primary")
            nav.get_by_role("link", name="Francis Burnet home").focus()
            page.keyboard.press("Tab")
            if width < 992:
                toggle = nav.get_by_role("button", name="Toggle navigation")
                expect(toggle).to_be_focused()
                page.keyboard.press("Enter")
                nav.locator("#mainNav.collapse.show").wait_for(state="visible")
                page.keyboard.press("Tab")
            expect(nav.get_by_role("link", name="Home", exact=True)).to_be_focused()
            page.keyboard.press("Tab")
            for label, group_count, overview, last_link, next_item in (
                ("About", 0, "About The Platform", "Certificates", "Incremental Capstone"),
                ("Incremental Capstone", 3, "All Capstones", "Capstone 12", "Projects"),
                ("Projects", 4, "All Projects", "Landsc8pe", "Live Demos"),
                ("Live Demos", 0, "All Live Demos", "Vessel Classifier", "Contact"),
            ):
                trigger = nav.get_by_role("button", name=label, exact=True)
                expect(trigger).to_be_focused()
                panel = page.locator("#" + trigger.get_attribute("aria-controls"))
                page.keyboard.press("Enter")
                expect(trigger).to_have_attribute("aria-expanded", "true")
                expect(panel.get_by_role("link", name=overview, exact=True)).to_be_visible()
                dimensions = panel.evaluate("""(panel) => {
                    const rect = panel.getBoundingClientRect();
                    const groups = [...panel.querySelectorAll('.dropdown-group')].map(item => item.getBoundingClientRect());
                    const fits = node => node.scrollHeight <= node.clientHeight + 1 && node.scrollWidth <= node.clientWidth + 1;
                    const stack = document.getElementById('mainNav');
                    return { noScroll: fits(panel) && (innerWidth >= 992 || fits(stack)),
                        onPage: rect.left >= 0 && rect.right <= innerWidth && document.documentElement.scrollWidth === innerWidth,
                        firstRow: groups.filter(group => group.top === groups[0].top).length,
                        insideViewport: rect.top >= 0 && rect.bottom <= innerHeight };
                }""")
                assert dimensions["noScroll"] and dimensions["onPage"], (width, height, label, dimensions)
                assert dimensions["firstRow"] == (group_count if width >= 992 else min(group_count, 1)), dimensions
                if width >= 992 and height >= 600:
                    assert dimensions["insideViewport"], (width, height, label, dimensions)
                links = panel.get_by_role("link").all()
                for link in links:
                    page.keyboard.press("Tab")
                    expect(link).to_be_focused()
                expect(panel.get_by_role("link", name=last_link, exact=True)).to_be_focused()
                page.keyboard.press("Shift+Tab")
                expect(links[-2]).to_be_focused()
                page.keyboard.press("Escape")
                expect(trigger).to_be_focused()
                expect(panel).to_be_hidden()
                page.keyboard.press("ArrowDown")
                expect(links[0]).to_be_focused()
                for link in links[1:]:
                    page.keyboard.press("ArrowDown")
                    expect(link).to_be_focused()
                page.keyboard.press("Tab")
                next_role = "link" if next_item == "Contact" else "button"
                expect(nav.get_by_role(next_role, name=next_item, exact=True)).to_be_focused()
                expect(panel).to_be_hidden()
        finally:
            page.close()
    print("PASS prominent original homepage logo and grouped navigation without nested scrollbars, including keyboard focus")


def verify_home_wordmark_delivery(browser, origin):
    for width, height, scale, filename, limit in (
        (320, 720, 2, "fb-wordmark.webp", 12_000),
        (390, 844, 3, "fb-logo-long-dark-960.webp", 180_000),
        (1440, 900, 2, "fb-logo-long-dark-1437.webp", 295_000),
    ):
        page = browser.new_page(viewport={"width": width, "height": height}, device_scale_factor=scale)
        try:
            assert page.goto(origin + "/", wait_until="load").ok
            logo = page.get_by_role("heading", level=1, name="Francis Burnet - AI Engineering Portfolio").get_by_role("img")
            url = origin + "/assets/images/" + filename
            assert logo.evaluate("async img => { await img.decode(); return img.currentSrc; }") == url
            asset = page.request.head(url)
            assert asset.ok and asset.headers["content-type"] == "image/webp"
            assert 0 < int(asset.headers["content-length"]) <= limit, (filename, asset.headers)
            assert not page.evaluate("""() => performance.getEntriesByType('resource')
                .some(entry => entry.name.endsWith('/fb-logo-long-dark.png'))""")
            if width == 1440:
                assert logo.evaluate("""async (img) => {
                    const png = new Image();
                    png.src = img.src;
                    await png.decode();
                    const readPixels = image => {
                        const canvas = document.createElement('canvas');
                        canvas.width = png.naturalWidth;
                        canvas.height = png.naturalHeight;
                        const context = canvas.getContext('2d');
                        context.drawImage(image, 0, 0, canvas.width, canvas.height);
                        return context.getImageData(0, 0, canvas.width, canvas.height).data;
                    };
                    const original = readPixels(png);
                    const variant = readPixels(img);
                    return original.every((value, i) => value === variant[i]);
                }"""), "Full-resolution wordmark WebP must match the original pixels"
                page.locator("#portfolio-title source").evaluate("source => { source.type = 'image/x-unsupported'; }")
                page.wait_for_function("document.querySelector('.home-hero-logo').currentSrc.endsWith('/fb-logo-long-dark.png')")
                expect(logo).to_be_visible()
        finally:
            page.close()
    print("PASS responsive homepage wordmark sizes, pixel-identical full-resolution WebP, and PNG fallback")


def verify_home_link_names(browser, origin):
    page = browser.new_page(viewport={"width": 320, "height": 720}, java_script_enabled=False)
    try:
        assert page.goto(origin + "/").ok
        highlights = page.get_by_role("region", name="Training Highlights")
        routes = (
            ("View Project", "Autonomous Driving Vehicle Detection", "autonomous-driving-capstone.php"),
            ("Live Demo", "Autonomous Driving Vehicle Classifier", "autonomous-driving-demo.php"),
            ("View Project", "Vessel Type Classifier for Port Operations", "automating-port-operations.php"),
            ("Live Demo", "Vessel Type Classifier", "vessel-demo.php"),
            ("View Project", "Landsc8pe Instant Lawn Quote Concept", "landsc8pe.php"),
            ("View Capstone", "3-Class Face Mask Detector", "capstone-session-10.php"),
            ("Live Demo", "Face Mask Detector", "face-mask-demo.php"),
            ("View Capstone", "Bike Rental Demand Estimation", "capstone-session-5.php"),
            ("View Capstone", "Adult Census Income Classifier", "capstone-session-6.php"),
            ("View Capstone", "Movie Recommendation Systems", "capstone-session-8.php"),
            ("View Capstone", "Bank Customer Churn", "capstone-session-9.php"),
            ("View Capstone", "Credit Card Customer Segmentation", "capstone-session-7.php"),
        )
        expect(highlights.get_by_role("link")).to_have_count(len(routes))
        for label, detail, route in routes:
            link = highlights.get_by_role("link", name=re.compile(rf"^{label}\s*:\s+{re.escape(detail)}$"))
            expect(link).to_have_attribute("href", route)
            assert page.request.head(origin + "/" + route, max_redirects=0).status == 200, route
        playground = page.get_by_role("link", name=re.compile(r"^Open TF Playground\s*\(new tab\)$"))
        expect(playground).to_have_attribute("target", "_blank")
        expect(playground).to_have_attribute("href", "https://playground.tensorflow.org/")
        highlights.get_by_role("link", name=re.compile(r"^Live Demo\s*:\s+Vessel Type Classifier$")).press("Enter")
        expect(page).to_have_url(origin + "/vessel-demo.php")
    finally:
        page.close()
    print("PASS distinct homepage project and demo link names, working destinations, and keyboard activation")


def verify_forced_colors(browser, origin):
    for palette in ("light", "dark"):
        page = browser.new_page(viewport={"width": 390, "height": 844}, forced_colors="active", color_scheme=palette)
        try:
            assert page.goto(origin + "/").ok
            toggle = page.get_by_role("button", name="Toggle navigation")
            assert toggle.locator(".navbar-toggler-icon").evaluate("""icon => {
                const bars = getComputedStyle(icon, '::before');
                const middle = getComputedStyle(icon, '::after');
                const button = getComputedStyle(icon.closest('button'));
                return matchMedia('(forced-colors: active)').matches && getComputedStyle(icon).backgroundImage === 'none'
                    && bars.borderBlockStartWidth === '2px' && bars.borderBlockEndWidth === '2px'
                    && middle.borderBlockStartWidth === '2px' && bars.borderBlockStartColor === button.color
                    && bars.borderBlockStartColor !== button.backgroundColor;
            }"""), palette
            toggle.press("Enter")
            expect(toggle).to_have_attribute("aria-expanded", "true")
            expect(page.get_by_role("link", name="Contact", exact=True)).to_be_visible()

            for url, has_meter in (
                ("autonomous-driving-classifier.html", True),
                ("automating-port-operations-detector.html", True),
                ("session-10-maskdetector.html?engine=tm", False),
            ):
                assert page.goto(origin + "/assets/demos/" + url).ok
                cards = page.locator(".sample-card")
                first, second = cards.nth(0), cards.nth(1)
                first.press("Enter")
                expect(page.get_by_role("status")).to_have_text(RESULT, timeout=60_000)
                expect(first).to_have_attribute("aria-pressed", "true")
                expect(first).to_have_css("border-top-style", "double")
                expect(second).to_have_attribute("aria-pressed", "false")
                expect(second).to_have_css("border-top-style", "solid")
                page.get_by_role("button", name="View full predictions").press("Enter")
                expect(page.locator("#demo-predictions")).to_be_focused()
                if has_meter:
                    assert page.locator(".prediction-meter").evaluate("""meter => {
                        const track = getComputedStyle(meter);
                        const bar = getComputedStyle(meter.firstElementChild);
                        return track.borderTopWidth === '1px' && track.borderTopColor !== track.backgroundColor
                            && bar.backgroundColor !== track.backgroundColor && bar.backgroundImage === 'none';
                    }"""), (palette, url)
                page.get_by_role("button", name="Back to selected sample").press("Enter")
                expect(first).to_be_focused()
                expect(first).to_have_css("outline-style", "solid")
                assert page.evaluate("document.documentElement.scrollWidth === innerWidth"), (palette, url)
        finally:
            page.close()
    print("PASS light and dark forced-colors: mobile menu icon, selected samples, confidence meters, and keyboard focus")


def verify_navigation_fallback(browser, origin):
    for case in ("no JavaScript", "Bootstrap unavailable", "main script unavailable"):
        page = browser.new_page(viewport={"width": 320, "height": 720}, java_script_enabled=case != "no JavaScript")
        try:
            if case == "Bootstrap unavailable":
                page.route("**/bootstrap-5-3-3.php?asset=js", lambda route: route.abort())
            elif case == "main script unavailable":
                page.route("**/assets/js/main.js?*", lambda route: route.abort())

            assert page.goto(origin + "/capstone-session-10.php").ok
            nav = page.get_by_role("navigation", name="Primary")
            menu = nav.locator("[data-nav-fallback]")
            toggle = menu.locator("summary")
            expect(toggle).to_be_visible()
            expect(nav.get_by_role("button", name="Toggle navigation")).to_be_hidden()
            toggle.press("Enter")
            expect(menu.get_by_role("link")).to_have_count(6)
            assert page.evaluate("document.documentElement.scrollWidth === 320")
            menu.get_by_role("link", name="Contact", exact=True).press("Enter")
            expect(page).to_have_url(origin + "/contact.php")
            toggle.press("Enter")
            expect(menu.get_by_role("link", name="Contact", exact=True)).to_have_attribute("aria-current", "page")
            menu.get_by_role("link", name="About", exact=True).press("Enter")
            expect(page).to_have_url(origin + "/about.php")
            page.get_by_role("link", name="Certificates and training").press("Enter")
            expect(page).to_have_url(origin + "/certificates.php")
            toggle.press("Enter")
            menu.get_by_role("link", name="Live Demos", exact=True).press("Enter")
            expect(page).to_have_url(origin + "/#live-demos")
            expect(page.get_by_role("link", name="Open Mask Demo")).to_be_visible()
            page.set_viewport_size({"width": 1440, "height": 900})
            expect(toggle).to_be_visible()
            toggle.press("Enter")
            expect(menu.get_by_role("link", name="Home", exact=True)).to_have_attribute("aria-current", "page")
        finally:
            page.close()
    print("PASS keyboard navigation at 320px and desktop with JavaScript or either navigation script unavailable")


def verify_driving_input_switch(page, origin):
    # Hold the default prediction in flight, then activate two newer inputs.
    hook = """
        window.drivingRunCheck = { calls: 0, overlaps: 0, started: false };
        const sessionRun = ort.InferenceSession.prototype.run;
        let busy = false;
        ort.InferenceSession.prototype.run = async function (...args) {
            const check = window.drivingRunCheck;
            if (busy) {
                check.overlaps++;
                throw new Error('Concurrent session run');
            }
            busy = true;
            try {
                if (++check.calls === 1) {
                    await new Promise(resolve => {
                        check.release = resolve;
                        check.started = true;
                    });
                }
                return await sessionRun.apply(this, args);
            } finally { busy = false; }
        };
    """
    anchor = "                const loaded = await ort.InferenceSession.create"

    def inject_regression_hook(route):
        reply = route.fetch()
        html = reply.text()
        if anchor not in html:
            route.abort()
            raise AssertionError("Could not install the driving session test hook")
        # Insert into the existing inline script, after the ONNX runtime was loaded.
        html = html.replace(anchor, hook + anchor, 1)
        route.fulfill(response=reply, body=html)

    url = origin + "/assets/demos/autonomous-driving-classifier.html"
    page.route(url, inject_regression_hook)
    try:
        assert page.goto(url, wait_until="domcontentloaded").ok
        samples = page.locator(".sample-card")
        samples.first.press("Enter")
        page.wait_for_function("window.drivingRunCheck?.started", timeout=60_000)
        samples.nth(1).press("Enter")
        samples.nth(2).press("Enter")
        selected_label = samples.nth(2).locator(".sample-card-title").inner_text()
        page.wait_for_function("document.querySelector('#viewer img')?.complete")
        page.evaluate("window.drivingRunCheck.release()")
        expect(page.get_by_role("status")).to_contain_text(f"Prediction complete for built-in sample: {selected_label}.")
        assert page.evaluate("[drivingRunCheck.calls, drivingRunCheck.overlaps]") == [2, 0]
    finally:
        page.unroute(url, inject_regression_hook)
    print("PASS driving model serializes inference and discards a superseded input")


def verify_portfolio_descriptions(page, origin):
    page.set_viewport_size({"width": 320, "height": 844})
    assert page.goto(origin + "/about.php", wait_until="load").ok
    main = page.get_by_role("main")
    expect(main.get_by_role("heading", name="From notebook to browser")).to_be_visible()
    expect(main).to_contain_text("ONNX Runtime Web")
    expect(main).to_contain_text("TensorFlow.js")
    expect(main).not_to_contain_text(re.compile(r"Python API|Chart\.js|MVC-style"))
    expect(main.get_by_role("link", name="View portfolio source on GitHub")).to_have_attribute(
        "href", "https://github.com/FrancisBurnet/francisburnet"
    )
    assert page.evaluate("async () => { await document.fonts.ready; return document.documentElement.scrollWidth === 320; }")
    main.get_by_role("link", name="Try live demos").press("Enter")
    expect(page).to_have_url(origin + "/#live-demos")

    for session, title, model_count, columns, metrics in (
        (5, "Bike Rental Demand Estimation", 3, {"rmse", "mae", "r2"}, ("RMSE", "MAE", "R\u00b2")),
        (6, "Adult Census Income Classifier", 6, {"accuracy", "f1_score"}, ("accuracy", "F1")),
    ):
        card = page.locator(".highlight-tile").filter(has=page.get_by_role("heading", name=title, exact=True))
        href = card.get_by_role("link", name="View Capstone").get_attribute("href")
        assert href == f"capstone-session-{session}.php"
        source = f"Incremental Capstones/Machine Learning Using Python/Capstone Session {session}/outputs/session_{session}_model_metrics.csv"
        export = page.request.get(origin + "/artifact.php?" + urlencode({"path": source}))
        assert export.ok
        reader = DictReader(export.text().splitlines())
        rows = list(reader)
        assert set(reader.fieldnames) == {"model"} | columns and len(rows) == model_count
        for metric in metrics:
            expect(card).to_contain_text(metric)
        if session == 5:
            for row in rows:
                expect(card).to_contain_text(row["model"].split()[0])
        else:
            expect(card).to_contain_text("compared six classifiers")
            expect(card).not_to_contain_text("ROC-AUC")

    expect(page.locator(".highlight-tile").filter(has_text="Landsc8pe Instant Lawn Quote Concept")).to_contain_text("does not process photos")
    assert page.goto(origin + "/projects.php#projects-live-class-project", wait_until="load").ok
    expect(page.locator("#projects-live-class-project")).to_contain_text("not a working service")
    print("PASS architecture links and source-backed homepage model and prototype descriptions")


def verify_capstone_model_scores(browser, origin):
    from statistics import mean

    page = browser.new_page(viewport={"width": 320, "height": 844}, java_script_enabled=False)
    try:
        for number, caption, file, headers, context in (
            (5, "Bike rental demand: held-out scores", "model_metrics", ["Model", "RMSE", "MAE", "R-squared"], "same 80:20 split"),
            (6, "Adult Census income: held-out scores", "model_metrics", ["Model", "Accuracy", "F1"], "Only the training split was oversampled"),
            (8, "Movie recommendations: five-fold rating errors", "model_cv_results", ["Model", "Mean RMSE", "Lowest-fold RMSE"], "same five rating folds"),
            (10, "Face mask detection: course test scores", "model_comparison", ["Model", "Test accuracy", "Test loss"], "not the exported browser models"),
        ):
            url = origin + f"/capstone-session-{number}.php"
            assert page.goto(url).ok
            if number == 6:
                description = page.locator('meta[name="description"]').get_attribute("content")
                assert "accuracy and F1" in description and "ROC-AUC" not in description
                expect(page.locator('meta[property="og:description"]')).to_have_attribute("content", description)
            if number == 10:
                page.get_by_role("link", name="Read the model scores as a table").press("Enter")
            else:
                page.get_by_role("navigation", name="On this page").get_by_role("link", name="Results").press("Enter")
            results = page.get_by_role("region", name="Outputs And Results")
            expect(results).to_be_focused()
            expect(results).to_contain_text(context)
            table = results.get_by_role("table", name=caption)
            assert table.locator('thead th[scope="col"]').all_text_contents() == headers
            assert page.evaluate("document.documentElement.scrollWidth === 320")
            source = results.get_by_role("link", name="View source metrics CSV")
            params = parse_qs(urlsplit(source.get_attribute("href")).query)
            track = "Deep Learning Specialization" if number == 10 else "Machine Learning Using Python"
            path = f"Incremental Capstones/{track}/Capstone Session {number}/outputs/session_{number}_{file}.csv"
            assert params.get("path") == [path]
            reply = page.request.get(origin + "/artifact.php?" + urlencode({"path": path}))
            assert reply.ok
            records = list(DictReader(reply.text().splitlines()))
            if number == 5:
                expected = [[r["model"], f'{float(r["rmse"]):.2f}', f'{float(r["mae"]):.2f}', f'{float(r["r2"]):.3f}'] for r in records]
            elif number == 6:
                expected = [[r["model"], f'{float(r["accuracy"]):.2%}', f'{float(r["f1_score"]):.3f}'] for r in records]
            elif number == 8:
                models = {r["model"] for r in records}
                scores = {model: [float(r["rmse"]) for r in records if r["model"] == model] for model in models}
                assert len(models) == 3 and all(len(folds) == 5 for folds in scores.values())
                expected = [[model, f"{mean(folds):.3f}", f"{min(folds):.3f}"]
                            for model, folds in sorted(scores.items(), key=lambda item: mean(item[1]))]
            else:
                expected = [[r["model"], f'{float(r["test_accuracy"]):.2%}', f'{float(r["test_loss"]):.4f}']
                            for r in sorted(records, key=lambda row: float(row["test_accuracy"]), reverse=True)]
            actual = [row.locator('th[scope="row"], td').all_text_contents() for row in table.locator("tbody tr").all()]
            assert actual == expected, (number, actual, expected)
            source.press("Enter")
            page.get_by_role("link", name=re.compile(r"^Back to Capstone")).press("Enter")
            expect(page).to_have_url(url + "#outputs-and-results")
            expect(results).to_be_focused()
    finally:
        page.close()
    print("PASS bike, census, movie, and face mask model tables match saved CSV scores and support keyboard artifact round trips")


def verify_churn_confusion_counts(browser, origin):
    url = origin + "/capstone-session-9.php"
    page = browser.new_page(viewport={"width": 320, "height": 844}, java_script_enabled=False)
    try:
        assert page.goto(url).ok
        page.get_by_role("link", name="Read the churn counts as a table").press("Enter")
        results = page.get_by_role("region", name="Outputs And Results")
        expect(results).to_be_focused()
        table = results.get_by_role("table", name="Bank customer churn: held-out confusion matrix")
        assert table.locator('thead th[scope="col"]').all_text_contents() == [
            "Actual outcome", "Predicted stayed", "Predicted left",
        ]
        assert table.locator('tbody th[scope="row"]').all_text_contents() == ["Stayed", "Left"]
        source = results.get_by_role("link", name="View source churn summary JSON")
        path = "Incremental Capstones/Deep Learning Specialization/Capstone Session 9/outputs/session_9_summary.json"
        assert parse_qs(urlsplit(source.get_attribute("href")).query).get("path") == [path]
        reply = page.request.get(origin + "/artifact.php?" + urlencode({"path": path}))
        assert reply.ok
        stayed, left = reply.json()["confusion_matrix"]
        assert table.locator("tbody td").all_text_contents() == [f"{count:,}" for count in stayed + left]
        expect(results).to_contain_text(f"detected {left[1]:,} of {sum(left):,} customers who left and missed {left[0]:,}")
        assert page.evaluate("document.documentElement.scrollWidth === 320")
        source.press("Enter")
        page.get_by_role("link", name=re.compile(r"^Back to Capstone")).press("Enter")
        expect(page).to_have_url(url + "#outputs-and-results")
        expect(results).to_be_focused()
    finally:
        page.close()
    print("PASS churn confusion matrix matches the saved test counts and supports keyboard artifact round trips")


def verify_project_index(browser, origin):
    url = origin + "/projects.php"
    groups = (
        ("Computer Vision", "projects-deep-learning", (
            "autonomous-driving-capstone.php", "automating-port-operations.php", "capstone-session-10.php",
        )),
        ("Applied Data Science", "projects-applied-data-science", ("capstone-4.php",)),
        ("Machine Learning", "projects-machine-learning", ("capstone-session-5.php", "capstone-session-6.php", "capstone-session-8.php")),
        ("Product Prototype", "projects-live-class-project", ("landsc8pe.php",)),
        ("Python for AI", "projects-python-for-ai", ("certificates.php#certificate-python-for-ai",)),
    )
    page = browser.new_page(viewport={"width": 320, "height": 844}, java_script_enabled=False)
    try:
        assert page.goto(url, wait_until="load").ok
        expect(page.get_by_role("heading", level=1, name="Selected AI Engineering Projects")).to_be_visible()
        main = page.get_by_role("main")
        expect(main).not_to_contain_text(re.compile(r"Placeholder|View Section|\bPlanned\b"))
        sections = page.get_by_role("navigation", name="Project categories")
        for title, anchor, paths in groups:
            sections.get_by_role("link", name=title, exact=True).press("Enter")
            section = main.get_by_role("region", name=title, exact=True)
            expect(page).to_have_url(url + "#" + anchor)
            expect(section).to_be_focused()
            for path in paths:
                link = section.locator(f'a[href="{path}"]')
                expect(link).to_be_visible()
                assert page.request.head(urljoin(url, path)).ok, path
        vision = main.get_by_role("region", name="Computer Vision")
        expect(vision.get_by_role("img")).to_have_count(3)
        for label, path in (("vehicle", "autonomous-driving"), ("vessel", "vessel"), ("mask", "face-mask")):
            expect(vision.get_by_role("link", name=f"Try {label} classifier")).to_have_attribute("href", path + "-demo.php")
        for width in (320, 768, 1440):
            page.set_viewport_size({"width": width, "height": 844})
            assert page.evaluate("document.documentElement.scrollWidth === innerWidth"), width
            assert vision.locator("img").evaluate_all("async imgs => { await Promise.all(imgs.map(img => img.decode())); return imgs.every(img => img.naturalWidth === 720); }")
        main.get_by_role("link", name="Python for AI course certificate").press("Enter")
        expect(page).to_have_url(origin + "/certificates.php#certificate-python-for-ai")
        expect(page.locator("#certificate-python-for-ai")).to_be_focused()
    finally:
        page.close()

    page = browser.new_page(viewport={"width": 1440, "height": 844})
    try:
        assert page.goto(origin + "/").ok
        nav = page.get_by_role("navigation", name="Primary")
        nav.get_by_role("button", name="Projects", exact=True).press("Enter")
        expect(nav.get_by_role("link", name="View Computer Vision", exact=True)).to_be_visible()
        expect(nav.get_by_role("link", name=re.compile("Python For AI Projects|Machine Learning Projects|Applied Data Science Projects"))).to_have_count(0)
        nav.get_by_role("link", name="View Machine Learning", exact=True).press("Enter")
        expect(page).to_have_url(url + "#projects-machine-learning")
        expect(page.get_by_role("region", name="Machine Learning", exact=True)).to_be_focused()
    finally:
        page.close()
    print("PASS project categories, published evidence and demo links, image reflow, and legacy bookmark targets")


def verify_navigation_and_prototypes(page, origin):
    for width, height, position in ((320, 256, "static"), (1280, 400, "static"), (1440, 880, "sticky")):
        page.set_viewport_size({"width": width, "height": height})
        assert page.goto(origin + "/", wait_until="load").ok
        nav = page.get_by_role("navigation", name="Primary")
        assert nav.evaluate("el => getComputedStyle(el).position") == position
        # Start at the dataset list and move backward across the viewport boundary.
        page.get_by_role("link", name="Browse Capstones on GitHub").focus()
        for _ in range(23):
            page.keyboard.press("Shift+Tab")
            hidden = page.evaluate(
                """() => new Promise(resolve => requestAnimationFrame(() => {
                    const nav = document.querySelector('nav.sticky-top').getBoundingClientRect();
                    const focused = document.activeElement;
                    const r = focused.getBoundingClientRect();
                    resolve(Boolean(focused.closest('main') && nav.top < 1 &&
                        r.bottom > 0 && r.bottom <= nav.bottom && nav.bottom < innerHeight));
                }))"""
            )
            assert not hidden, (width, height)

    page.set_viewport_size({"width": 320, "height": 256})
    assert page.goto(origin + "/incremental-capstone.php").ok
    tracks = page.get_by_role("region", name="Capstone Tracks")
    expect(tracks.get_by_role("link")).to_have_count(3)
    tracks.get_by_role("link", name="Deep Learning").press("Enter")
    expect(page).to_have_url(origin + "/incremental-capstone.php#deep-learning")
    assert page.locator('script[src*="chart.js"], #demoChart').count() == 0
    alias = page.request.get(origin + "/landsc8pe/", max_redirects=0)
    assert alias.status == 301 and alias.headers["location"] == origin + "/landsc8pe.php"
    assert page.goto(origin + "/landsc8pe.php").ok
    page.get_by_role("link", name="View launch pricing concept").press("Enter")
    expect(page).to_have_url(origin + "/landsc8pe.php#launch-offer")
    expect(page.locator("#launch-offer")).to_contain_text("not a redeemable offer")
    assert page.evaluate("document.documentElement.scrollWidth === 320")
    page.get_by_role("link", name="Discuss the project").press("Enter")
    expect(page).to_have_url(origin + "/contact.php")
    print("PASS keyboard focus visibility, capstone tracks, and Landsc8pe concept links")


def verify_mask_comparison(page, origin):
    page.set_viewport_size({"width": 320, "height": 844})
    response = page.goto(origin + "/session-10-mask-test.php", wait_until="domcontentloaded")
    assert "noindex" in response.headers.get("x-robots-tag", ""), response.url
    panels = page.locator("details[data-demo-disclosure]")
    expect(panels).to_have_count(3)
    assert panels.locator("iframe[src]").count() == 0

    for title in ("ResNet50", "MobileNetV2", "Teachable Machine"):
        summary = page.locator("summary").get_by_text(title, exact=True)
        summary.focus()
        page.keyboard.press("Enter")
        panel = page.locator("details[data-demo-disclosure][open]")
        iframe = panel.locator("iframe")
        frame = iframe.content_frame
        expect(frame.get_by_role("heading", level=1)).to_contain_text(title, timeout=20_000)
        status = frame.get_by_role("status")
        expect(status).to_contain_text("Choose a sample")
        frame.locator(".sample-card").first.press("Enter")
        expect(status).to_contain_text("Top result: With Mask", timeout=60_000)
        assert iframe.evaluate("(f) => f.contentDocument.documentElement.scrollWidth <= f.clientWidth + 1")
        for sample, label in ((3, "Without Mask"), (6, "Mask Worn Incorrect")):
            frame.locator(".sample-card").nth(sample).click()
            expect(status).to_contain_text("Top result: " + label)
            rows = frame.locator("#label-container .prediction").all_inner_texts()
            assert len(rows) == 3, (title, rows)
            bounds = []
            for row in rows:
                if row.endswith("Less than 0.1% confidence"):
                    bounds.append((0, 0.1))
                else:
                    score = float(re.search(r"(\d+\.\d)% confidence$", row)[1])
                    assert 0 <= score <= 100, (title, row)
                    bounds.append((max(0, score - 0.05), min(100, score + 0.05)))
            assert sum(low for low, _ in bounds) <= 100.000001, (title, rows)
            assert sum(high for _, high in bounds) >= 99.999999, (title, rows)
        summary.focus()
        page.keyboard.press("Enter")
        expect(page.locator("details[data-demo-disclosure] iframe[src]")).to_have_count(0)
        expect(iframe).not_to_be_visible()
        print(f"PASS {title}: mask comparison fixtures, keyboard and mobile reflow")


def verify_accessibility_states(browser, origin, axe_script):
    def scan(frame, label):
        if not frame.evaluate("typeof axe === 'object'"):
            frame.add_script_tag(path=axe_script)
        violations = frame.evaluate("""async () => {
            const {violations} = await axe.run({
                runOnly: {type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']},
                resultTypes: ['violations']
            });
            return violations.map(rule => [rule.id, rule.nodes.map(node => node.target)]);
        }""")
        assert not violations, (label, violations)
        print(f"PASS axe: {label}", flush=True)

    dimensions = {"width": 320, "height": 720}
    with browser.new_page(viewport=dimensions, has_touch=True) as page:
        assert page.goto(origin + "/").ok
        page.get_by_role("button", name="Toggle navigation").press("Enter")
        page.locator("#mainNav.show").wait_for()
        for label in ("About", "Incremental Capstone", "Projects", "Live Demos"):
            trigger = page.get_by_role("button", name=label, exact=True)
            trigger.press("Enter")
            expect(trigger).to_have_attribute("aria-expanded", "true")
            scan(page, "open " + label + " menu")
            trigger.press("Escape")
            expect(trigger).to_have_attribute("aria-expanded", "false")

    for path in DEMO_PATHS:
        with browser.new_page(viewport=dimensions, has_touch=True, is_mobile=True) as page:
            assert page.goto(origin + path).ok
            iframe = page.locator("iframe.live-demo-frame")
            iframe.scroll_into_view_if_needed()
            demo = iframe.element_handle().content_frame()
            demo.locator(".sample-card").last.press("Enter")
            expect(demo.get_by_role("status")).to_have_text(RESULT, timeout=90_000)
            scan(demo, path + " embedded prediction")

    with browser.new_page(viewport=dimensions, has_touch=True) as page:
        page.route("**/assets/demos/session-10-maskdetector.html?**", lambda route: route.fulfill(
            status=503, content_type="text/html", body="<title>Demo unavailable</title>"))
        assert page.goto(origin + "/face-mask-demo.php").ok
        page.locator("iframe.live-demo-frame").evaluate("el => { if (!el.hidden) el.scrollIntoView({block:'center'}); }")
        expect(page.get_by_role("button", name="Retry embedded demo")).to_be_visible(timeout=25_000)
        scan(page, "failed frame and retry control")

    with browser.new_page(viewport=dimensions, has_touch=True) as page:
        page.route("**/assets/models/**/metadata.json", lambda route: route.fulfill(status=503, body="Unavailable"))
        assert page.goto(origin + "/assets/demos/automating-port-operations-detector.html").ok
        page.locator(".sample-card").last.press("Enter")
        expect(page.get_by_role("status")).to_contain_text("Could not complete the prediction")
        scan(page, "vessel model failure")

    with browser.new_page(viewport=dimensions, has_touch=True) as page:
        assert page.goto(origin + "/assets/demos/session-10-maskdetector.html?engine=tm").ok
        page.evaluate("""() => {
            navigator.mediaDevices.getUserMedia = () => Promise.reject(new DOMException('Test denied', 'NotAllowedError'));
        }""")
        page.locator("#startBtn").press("Enter")
        expect(page.get_by_role("status")).to_contain_text("Camera permission was denied")
        scan(page, "mask camera denial")

    with browser.new_page(viewport=dimensions, has_touch=True) as page:
        assert page.goto(origin + "/assets/demos/autonomous-driving-classifier.html").ok
        with page.expect_file_chooser() as pending:
            page.locator("#uploadBtn").press("Enter")
        pending.value.set_files({"name": "invalid.png", "mimeType": "image/png", "buffer": b"not an image"})
        expect(page.get_by_role("status")).to_contain_text("Could not run uploaded image inference")
        scan(page, "driving invalid image")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--url", default=LIVE_ORIGIN)
    parser.add_argument("--comparison", action="store_true", help="also test the driving input race and all three mask comparison models")
    parser.add_argument("--media", action="store_true", help="also test model outages, file uploads, and simulated camera recovery")
    parser.add_argument("--firefox-demos", action="store_true", help="run the focused Firefox demo suite instead of the Chromium suite")
    parser.add_argument("--axe-states", type=Path, metavar="AXE_MIN_JS",
                        help="run only the interactive accessibility checks with a local axe-core script")
    parser.add_argument("--transport-only", action="store_true", help="check public TLS, HTTP redirects, and HSTS only")
    parser.add_argument("--mobile-performance", action="store_true", help="measure three cold mobile lab loads per key page")
    args = parser.parse_args()
    if args.axe_states and not args.axe_states.is_file():
        parser.error("--axe-states requires a readable local axe.min.js file")
    separate_modes = (bool(args.axe_states), args.firefox_demos, args.transport_only, args.mobile_performance)
    if sum(separate_modes) > 1 or (any(separate_modes) and (args.media or args.comparison)):
        parser.error("focused modes run separately from one another and from --media or --comparison")
    origin = args.url.rstrip("/")
    if args.transport_only and origin != LIVE_ORIGIN:
        parser.error("--transport-only is a separate smoke mode for the public portfolio origin")
    with sync_playwright() as playwright:
        if args.mobile_performance:
            with playwright.chromium.launch(channel="chrome") as browser:
                measure_mobile_performance(browser, origin)
            return
        if args.transport_only or (origin == LIVE_ORIGIN and not args.firefox_demos and not args.axe_states):
            request = playwright.request.new_context()
            try:
                verify_live_transport(request)
            finally:
                request.dispose()
        if args.transport_only:
            return
        if args.axe_states:
            with playwright.chromium.launch(channel="chrome") as browser:
                verify_accessibility_states(browser, origin, args.axe_states.resolve())
            return
        if args.firefox_demos:
            with playwright.firefox.launch() as browser:
                verify_skip_link_keyboard(browser, origin)
                verify_demo_entry(browser, origin)
                verify_demo_touch_targets(browser, origin)
                verify_demo_landscape(browser, origin)
                verify_sticky_demo_focus(browser, origin)
                page = browser.new_page(viewport={"width": 390, "height": 844}, has_touch=True)
                try:
                    verify_demos(page, origin)
                finally:
                    page.close()
                verify_camera_startup_recovery(browser, origin)
                verify_large_image_uploads(browser, origin)
            return
        browser = playwright.chromium.launch(channel="chrome")
        page = browser.new_page(viewport={"width": 390, "height": 844}, is_mobile=True, has_touch=True)
        robots = verify_pages(page, origin)
        verify_canonical_aliases(page, origin)
        verify_index_boundaries(page, origin, robots)
        verify_skip_link_keyboard(browser, origin)
        verify_error_recovery(page, origin)
        verify_pdf_preview(browser, origin)
        verify_pdf_preview_stall(browser, origin)
        verify_pdf_preview_resize(browser, origin)
        verify_notebook_reader(browser, origin)
        verify_share_metadata(page, origin, robots)
        verify_capstone_evidence(page, origin)
        verify_capstone_artifact_link_names(browser, origin)
        verify_capstone_evidence_images(browser, origin)
        verify_capstone_notebook_loading(browser, origin)
        verify_artifact_preview_recovery(browser, origin)
        verify_capstone_outline(browser, origin)
        verify_assignment_directions(browser, origin)
        verify_capstone_titles(browser, origin)
        verify_enlarged_navigation_and_banners(browser, origin)
        verify_playground_handoff(page, origin)
        verify_capstone_overviews(browser, origin)
        verify_text_spacing(page, origin)
        verify_enlarged_mobile_content(browser, origin)
        verify_case_studies(page, origin)
        verify_vessel_baseline_predictions(browser, origin)
        verify_project_banners(page, origin)
        verify_csv_preview_reflow(browser, origin)
        verify_datasets_and_profile(page, origin)
        verify_certificates(page, origin)
        verify_certificate_carousel_focus(browser, origin)
        verify_certificate_fallback(browser, origin)
        verify_certificate_previews(browser, origin)
        verify_portfolio_descriptions(page, origin)
        verify_capstone_model_scores(browser, origin)
        verify_churn_confusion_counts(browser, origin)
        verify_project_index(browser, origin)
        verify_navigation_and_prototypes(page, origin)
        verify_first_party_fonts(browser, origin)
        verify_home_font_preload(browser, origin)
        verify_navigation_without_cdn(browser, origin)
        verify_home_brand_and_grouped_navigation(browser, origin)
        verify_home_wordmark_delivery(browser, origin)
        verify_home_link_names(browser, origin)
        verify_forced_colors(browser, origin)
        verify_navigation_fallback(browser, origin)
        verify_runtime_delivery(page, origin)
        verify_demo_entry(browser, origin)
        verify_demo_touch_targets(browser, origin)
        verify_demo_landscape(browser, origin)
        verify_sticky_demo_focus(browser, origin)
        verify_demo_startup_fallback(browser, origin)
        verify_embed_delivery_recovery(browser, origin)
        verify_demos(page, origin)
        verify_responsive_demo_thumbnails(browser, origin)
        verify_mask_model_choice(browser, origin)
        if args.comparison:
            verify_sample_thumbnail_failure(browser, origin)
            verify_driving_input_switch(page, origin)
            verify_mask_comparison(page, origin)
        if args.media:
            verify_corrupt_model_recovery(browser, origin)
            verify_camera_startup_recovery(browser, origin)
            verify_still_image_recovery(browser, origin)
            verify_superseded_demo_images(browser, origin)
            verify_large_image_uploads(browser, origin)
            verify_model_load_cancellation(browser, origin)
            verify_model_offline_recovery(browser, origin)
            verify_model_download_progress(browser, origin)
            verify_camera_stop_cancels_model(browser, origin)
            verify_demo_recovery(browser, origin)
            verify_vessel_backend_fallback(browser, origin)
            verify_mask_backend_fallback(browser, origin)
            verify_video_inference_pacing(browser, origin)
            verify_mask_portrait_camera(browser, origin)
            verify_video_uploads(browser, origin)
        browser.close()


if __name__ == "__main__":
    main()
