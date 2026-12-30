"""Run read-only browser smoke checks against the live site or local PHP preview."""

import argparse
import re
from xml.etree import ElementTree

from playwright.sync_api import expect, sync_playwright


DEMO_PATHS = (
    "/autonomous-driving-demo.php",
    "/face-mask-demo.php",
    "/vessel-demo.php",
)
RESULT = re.compile("Top result|Low-confidence result")
SITEMAP_NS = "{http://www.sitemaps.org/schemas/sitemap/0.9}"


def verify_pages(page, origin):
    sitemap = page.request.get(origin + "/sitemap.php")
    assert sitemap.ok, sitemap.status
    urls = [entry.text for entry in ElementTree.fromstring(sitemap.body()).iter(SITEMAP_NS + "loc")]
    assert urls and len(urls) == len(set(urls))
    assert origin + "/who-is-francis-burnet.php" in urls
    seen_titles = set()
    for url in urls:
        assert url.startswith(origin + "/"), url
        reply = page.request.get(url, max_redirects=0)
        assert reply.status == 200, (url, reply.status)
        title, canonical, description, headings = page.evaluate(
            """html => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                return [doc.title, doc.querySelector('link[rel=canonical]')?.href,
                    doc.querySelector('meta[name=description]')?.content, doc.querySelectorAll('main h1').length];
            }""",
            reply.text(),
        )
        assert title and title not in seen_titles and canonical == url and description and headings == 1, url
        seen_titles.add(title)
    print(f"PASS {len(urls)} canonical sitemap pages")


def verify_demos(page, origin):
    for path in DEMO_PATHS:
        page.goto(origin + path, wait_until="domcontentloaded")
        iframe = page.locator("iframe.live-demo-frame")
        iframe.scroll_into_view_if_needed()
        demo = iframe.content_frame
        status = demo.get_by_role("status")
        expect(status).to_have_text(RESULT, timeout=35_000)
        expect(demo.locator(".sample-card").first).to_have_attribute("aria-pressed", "true")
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
        second = demo.locator(".sample-card").nth(1)
        second.focus()
        page.keyboard.press("Enter")
        expect(second).to_have_attribute("aria-pressed", "true")
        expect(status).not_to_have_text(previous_result)
        expect(status).to_have_text(RESULT)
        print(f"PASS {path}: mobile reflow, keyboard samples, accessible result")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--url", default="https://francisburnet.com")
    args = parser.parse_args()
    origin = args.url.rstrip("/")
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(channel="chrome")
        page = browser.new_page(viewport={"width": 390, "height": 844}, is_mobile=True, has_touch=True)
        verify_pages(page, origin)
        verify_demos(page, origin)
        browser.close()


if __name__ == "__main__":
    main()
