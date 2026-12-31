# Site Hardening

Keep accessibility, SEO, security headers, and responsive safeguards in the site source so they survive redeploys.

## Shared source files

- `web/includes/header.php`
  - Canonical URLs
  - Description, Open Graph, and Twitter metadata
  - Security-related response headers
  - Default robots behavior with page-level override support
  - Skip link entry point
- `web/includes/page-metadata.php`
  - Indexable portfolio routes and their distinct page titles and descriptions
- `web/includes/nav.php`
  - Primary navigation labeling
  - `aria-current` support for active items
- `web/includes/footer.php`
  - Safer external-link rel attributes
- `web/includes/page-hero.php`
  - Shared hero heading level control for correct `h1` structure
- `web/public/assets/css/styles.css`
  - Focus visibility
  - Reduced-motion support
  - Mobile layout tightening
  - Skip-link styling
- `web/public/assets/js/main.js`
  - External-link rel hardening
  - Main-content focus fallback
- `web/public/robots.txt`
  - Search crawler guidance; artifact and demo sample routes can be crawled so engines can read their `noindex` directives
- `web/public/sitemap.php`
  - XML sitemap generated from the indexable route registry; standalone demo embeds stay out of search

## Environment values

Optional environment values:

```text
SITE_BASE_URL=https://francisburnet.com
```

If this is not set, the application falls back to `https://francisburnet.com`.

## Verification checklist

After deploy, verify:

1. `https://francisburnet.com/`
2. `https://francisburnet.com/projects.php`
3. `https://francisburnet.com/incremental-capstone.php`
4. `https://francisburnet.com/robots.txt`
5. `https://francisburnet.com/sitemap.php`

Check for:

- visible keyboard focus
- working skip link
- one clear top-level `h1`
- canonical and description metadata
- redirect from HTTPS `www` and `/index.php` to the apex homepage, preserving query strings
- no first-party project thumbnails missing and no third-party iframe on the homepage
- `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, and `X-Robots-Tag` headers

The public crawler check confirms all sitemap pages are crawlable and that artifact previews (embedded and standalone), raw files, downloads, and demo sample endpoints return `X-Robots-Tag: noindex, nofollow`. Standalone browser demos carry a robots meta directive instead. `noindex` controls indexing, not access to public resources. `robots.txt` advertises the sitemap for discovery without a sign-in. An authenticated [Search Console property](https://search.google.com/search-console?resource_id=sc-domain%3Afrancisburnet.com) is still needed to verify sitemap processing, Google-selected canonicals, and indexing status. The anonymous property URL redirected to the public sign-in page.

The sitemap emits explicit UTC `lastmod` dates for materially updated routes in `web/includes/page-metadata.php`. Update a route date when publishing a meaningful change to its content, key functionality, links, or structured data. Do not derive dates from file mtimes, deploy time, or minor styling and maintenance changes. Leave entries undated when the content change date is not verified. The crawl check verifies the date format and the canonical portfolio URLs; this is not a search indexing claim. On December 31, 2026, Google's public CrUX Vis reported no field data for the canonical origin; the previous browser measurements remain lab results only.

Canonical portfolio pages use the executed PHP route rather than trusting appended path information. GET and HEAD aliases such as `/projects.php/old`, `/index.php/old`, and `/sitemap.php/old` permanently redirect to the matching route on the configured origin and retain the query string. Unknown pages that use the shared header default to noindex. The smoke suite checks normal and aliased routes; this does not report Google's selected canonicals.

Thirteen core routes use eleven purpose-built JPEG share images. Landscape cards are 1200 by 627 pixels; the profile uses a square portrait. Other pages retain the branded fallback. Live vessel and face-mask links use their own verified sample images instead of the case-study cards, without displaying fixed prediction scores. Both mask engine links share the same canonical demo card. The homepage has a `WebSite` record linked to the portfolio owner's `Person` on the `ProfilePage`. The production smoke suite checks metadata, image URLs, and decoded dimensions. Public requests with LinkedIn, X, and Facebook crawler user agents fetched all 29 pages and decoded all advertised images; this does not verify platform card caches or search indexing. Rebuild the cards with `py -3.12 scripts/build-share-images.py` (Pillow and the staged demo fixtures); `--demo-only` refreshes only the vessel and mask demo cards.

The tab icon and portable 404 use a 96-pixel PNG under 4 KB. The original 1000-pixel monogram stays available as the social fallback. Regenerate the tab icon with `py -3.12 scripts/build-favicon.py` (Pillow). The smoke suite checks the browser icon and social metadata independently.

On December 30, 2026, verified TLS for the apex and `www`: both names serve the same trusted Let's Encrypt certificate through March 25, 2027 at 16:08 UTC. The active certificate matched Plesk's domain certificate record, and the SSL It! renewal task was scheduled hourly. The older, expired standalone Certbot copy was not the certificate being served. No forced issuance, renewal, DNS change, or shared-server configuration change was made. Both HTTP variants redirected to the canonical HTTPS site and preserved the query string.

The public smoke suite verifies normal TLS trust and hostname validation on both hosts, checks permanent HTTP-to-HTTPS redirects without losing the query string, and requires HSTS on the canonical response. Run just these checks with `py -3.12 scripts/verify-portfolio.py --transport-only`. This reports the live certificate expiration without pinning an issuer or certificate and does not trigger renewal.

## Demo Release Check

Run the read-only Chromium smoke check with an installed Chrome and Python Playwright:

```powershell
py -3.12 scripts/verify-portfolio.py
py -3.12 scripts/verify-portfolio.py --url http://127.0.0.1:8080
py -3.12 scripts/verify-portfolio.py --comparison
py -3.12 scripts/verify-portfolio.py --comparison --media
```

With Playwright Firefox installed (`py -3.12 -m playwright install firefox`), run `py -3.12 scripts/verify-portfolio.py --firefox-demos` for the focused Gecko check. It exercises narrow portrait and landscape reflow, sample inference, keyboard and touch handoffs, simulated camera startup failures, and large still-image uploads. Firefox tabs to the titled frame before its first control. The check passed against production in Playwright Firefox 150.0.2 after `716091e`. This runs desktop Firefox at narrow viewport sizes, not Firefox on a physical phone.

Run `py -3.12 scripts/verify-portfolio.py --axe-states <path-to-axe.min.js>` with `axe-core@4.11.1` extracted from the official npm package. This separate 320px Chromium check scans all four open dropdowns, results in each flagship frame, and representative frame, model, camera, and upload failures. It injects axe only into the automated browser; the deployed site does not load it. This augments the initial-page scan and is not a WCAG conformance or screen-reader assessment.

On the driving, face mask, and vessel demo pages, test 320px and 390px portrait, then resize to desktop and back. The same-origin iframe should fit its container and follow its content height without clipping. Check built-in samples, valid and invalid uploads, camera allow and deny, and stopping camera capture. The alternate Teachable Machine link should run a local model without requesting the camera. Verify that status and still-image results are announced without repeatedly announcing live video frames.

For physical-device acceptance, record the phone, OS, browser, demo URL, and which steps passed. Open `/autonomous-driving-demo.php`, `/vessel-demo.php`, and `/face-mask-demo.php` on the live site in portrait, then rotate one open demo to landscape and back. Try a built-in sample and a non-sensitive image. Deny the camera once and check the sample still works; then allow it, confirm the preview and a prediction, switch to another tab or app, and confirm the camera stops and does not resume on return. On driving and vessel, also upload a short local MP4, pause and replay it, then stop it. Use VoiceOver or TalkBack for at least one sample or upload and check that its status and result are announced. Do not include camera footage or personal media in the test record.

The flagship demo pages use the compact portfolio header, a short model description, and a direct link to the standalone reader. Their embedded views move input controls above duplicate visual headings while retaining accessible frame context; standalone and comparison views retain their full headings and descriptions. The smoke suite checks that an input control fits in the first 390 by 844 viewport and that the standalone demos still show titles and privacy context.

Short viewports expose a Jump to demo link. It focuses the embedded demo section, which stays available if the frame fails or is retried. Tab then reaches the upload control or the retry button. At medium iframe widths the sample galleries use two columns of compact thumbnail rows rather than large preview tiles. The smoke suite checks the jump, keyboard handoff, and portrait reflow with the same embedded document still loaded.

For coarse pointers, the three flagship demos give upload, camera, and stop controls at least 44 CSS pixels of height without changing their mouse and trackpad styling. The smoke suite checks the controls fit at 320px and that a tap near the bottom of Upload Image opens the local file chooser.

Embed and standalone demo controls remain hidden until their startup scripts initialize. With JavaScript disabled or a startup dependency blocked, visitors can reach the saved project evidence from the demo. Driving also supplies this fallback when WebAssembly is unavailable. The mask comparison disclosures always show direct standalone links; frames stay hidden if the embedding script fails. Startup checks do not download model weights, request camera access, or replace the retry path for model downloads that fail after activation.

If the embedded document itself is blocked, missing, invalid, or stalls, the host page removes the blank frame and offers a keyboard-accessible retry beside the existing standalone link. The 20-second window starts when a lazy flagship frame first enters the viewport, or when a comparison is opened. The retry reloads only that frame. A valid demo document keeps its own startup and model error messages. The smoke suite exercises blocked navigation, an HTTP outage, a held response, keyboard retry, and reopening a comparison without stale status.

The December 30, 2026 reviewed releases passed public Chromium reflow, sample selection, and image upload checks, plus simulated camera allow, deny, and stop on the three flagship demos. Chromium also passed invalid video upload, playback and prediction, natural finish, repeat upload, and Stop for driving and vessel demos. The alternate Teachable Machine and ResNet50 comparison models predict when opened and unload when closed. WebKit with an emulated iPhone viewport passed homepage and flagship demo reflow and sample inference.

The driving and vessel demos now decode local video before loading a model. A finished clip keeps its player and result, can be paused or replayed, and is released when stopped or replaced. If reduced motion is enabled or the browser denies autoplay, the first-frame result is available without playback; the visitor can then use Play. Seeking while paused runs inference on the selected frame and announces its timestamp and result without resuming playback. The `--media` smoke test generates synthetic MP4 and WebM clips and verifies both embedded players, including reduced motion, paused seeks, early cancellation, keyboard focus, and the absence of media uploads. Native video decoding on a physical phone remains a separate check.

If an uploaded video does not produce its first frame within 15 seconds, the demo releases it without starting a model download. A decode error while the first frame is being classified aborts model initialization, clears the preview, and lets the visitor choose another input. The media suite tests both failures on the embedded driving and vessel demos, then verifies normal playback and retry behavior.

When leaving a demo, an uploaded clip and its predictions are cleared together. On history restoration, the restored demo explains that the clip was cleared, and Upload Video receives focus if the previously focused video control disappeared. Ordinary sample and image results are not cleared by this video handler. The media regression dispatches persisted page lifecycle events, then uploads the clip again to verify recovery.

Continuous camera and video predictions use presented video frames where the browser exposes that API and are limited to 10 predictions per second. Older browsers use paced animation callbacks instead. Preview playback rate, sample and upload decoding, and the initial uploaded-video prediction do not change. The `--media` regression checks sparse and fast synthetic streams, the fallback, and cancellation. This measures inference work, not physical-phone battery life or responsiveness.

The vessel demo keeps TensorFlow.js WebGL when available and lazily loads its same-version WebAssembly backend if TensorFlow.js falls back to plain CPU and the browser supports WASM. It downloads one binary (about 117-140 KB compressed) plus 35 KB of backend JavaScript, only after the visitor selects an input. The runtime, binaries, and notices come from the unmodified `@tensorflow/tfjs-backend-wasm@4.22.0` distribution and its pinned upstream license sources. A synthetic 390px no-WebGL trial on desktop Chromium found 2 predictions in 6.3 seconds with plain CPU and 17 in 4.2 seconds with WASM; it is not a physical-device benchmark. In Chrome, all nine reference images produced the same displayed scores on the plain CPU and WASM backends. WebGL kept the same top labels but is not required to match CPU confidence values.

All three mask engines use the same lazy fallback without changing their models or preprocessing. On a desktop Chrome test with WebGL disabled and a 390px viewport, median warm sample-to-result time across nine reference images changed from 492 ms to 66 ms for Teachable Machine, from 1,474 ms to 98 ms for MobileNetV2, and from 2,314 ms to 155 ms for ResNet50. These are browser lab timings after model loading, not phone or network timings. The media regression compares the displayed CPU and WASM scores on every mask sample, retries a failed runtime download before requesting weights, and checks live camera pacing on the lightweight model.

The vessel, ResNet50 mask, and MobileNetV2 mask demos limit the longest edge of uploaded still images to 1024 pixels before creating the inference tensor. The preview still uses the original, which the browser must decode locally. Small images, built-in samples, video, camera, and the other model paths are unchanged. The `--media` check verifies portrait and landscape JPEGs, original preview dimensions, working keyboard result navigation, and no media uploads.

Still-image loading and decoding time out after 15 seconds without starting model inference. A stalled built-in sample can be retried, and an uploaded HEIC or HEIF photo that the browser cannot decode gets guidance to export as JPEG or PNG. Browser-decodable images are still accepted, and no file is sent for conversion. The media check reproduces the failure in all three embedded demos, verifies retained keyboard focus and an empty preview, then runs successful sample and local-image retries.

Switching to another input cancels the superseded still-image load rather than leaving it until the timeout. The prior image source is cleared; a superseded upload also releases its local object URL. This does not cancel a shared model download or replace the newer input's status. The media suite holds a sample and a local decode in separate checks, selects another sample by keyboard, and verifies the old attempt is released and only the new sample is shown and classified.

The public crawl passed all 29 sitemap pages for HTTP 200, unique titles and descriptions, self-canonicals, and one main heading. Automated axe checks reported no violations on those 29 pages plus four standalone demo views at 390px in Chromium. Keyboard checks covered the skip link, submenu focus return, certificate carousel, notebook scrolling, and an external Playground preset. A scoped NVDA 2026.3.3 test in headed Chrome confirmed announcements for the homepage skip link, a live sample prediction in each flagship demo and the lightweight mask benchmark, and the named dataset and artifact return links. These checks are not a site-wide conformance assessment. Physical-phone testing, broader assistive-technology and document coverage, and Search Console validation remain separate checks.

Shared navigation and the certificate carousel use first-party Bootstrap assets. The versioned endpoint serves the pinned npm Bootstrap distribution (including Popper in the bundle) with gzip negotiation and immutable caching. When updating it, use a new versioned URL; release the endpoint, two minified assets, license notices, and shared includes together. The browser smoke test blocks jsDelivr and still requires keyboard navigation, submenu focus return, and the carousel to work.

The certificate page exposes the featured record and full eight-record gallery without scripting. It gives the feature carousel semantics and reveals slide controls only after Bootstrap initializes. The smoke suite checks the gallery and keyboard focus with JavaScript disabled and with either script blocked, as well as the enhanced carousel.

The certificate carousel does not autoplay and honors reduced motion. Arrow navigation from a link inside a slide moves focus to the incoming certificate heading instead of leaving it on a hidden link. Next, Previous, and the slide selectors keep their own focus, so they can be used repeatedly. The smoke test exercises focused slide changes and the reduced-motion setting in the browser.

The certificate page displays lazy WebP previews and keeps the original JPEG and PDF links. Featured certificates offer 480w and 960w previews, and the eight gallery cards use 480w images totaling 133 KB. Regenerate them with `py -3.12 scripts/build-certificate-previews.py` (Pillow with WebP support) after restoring the reviewed certificate originals. The browser suite checks source selection, decoded previews, and that the page does not fetch originals before a visitor follows an original-file link.

The primary menu starts as a native HTML disclosure. The richer Bootstrap navigation replaces it only when both Collapse and Dropdown are available and the visitor has not already entered the fallback. When JavaScript is disabled or either navigation script fails, the six primary links still work. The About page links directly to the professional profile and certificates. The smoke suite checks all three fallback conditions at mobile and desktop widths.

Primary navigation links use explicit sequential focus stops because the tested WebKit configuration skipped ordinary anchors with Tab, including links in open dropdowns. The links retain their native roles and document order, and hidden panels remain out of the sequence. The browser check walks all four dropdowns with Tab, Shift+Tab and arrow keys and verifies Escape and normal exit from the menu at desktop and narrow widths. Below 360px, the homepage uses slightly less space before the original logo so it fits at 320 by 560 in WebKit without shrinking the logo or tagline.

The shared skip link also has an explicit tab stop so WebKit reaches it before the navigation. A real first Tab reveals it, and Enter moves focus to the main landmark without JavaScript. The browser check covers the homepage, projects, a live demo, contact, and artifact error recovery.

Preserve the original homepage design during remediation: the full Francis Burnet wordmark leads the page, followed by the open build overview, training highlights, datasets, playgrounds, and launch links. The prominent wordmark also provides the page's accessible H1. The grouped Capstones and Projects menus show track columns on wider screens and expand in the page on phones, without scrolling inside either menu. Keep each existing destination and verify that Escape closes the submenu and returns focus to its button.

In forced-colors mode the mobile navigation icon uses the system button color, and a double border distinguishes the current demo sample from a focused or unselected sample. The driving and vessel confidence meters use a system-color fill and border in addition to their numeric text. The browser smoke test covers light and dark Chromium forced-colors emulation. It does not change the Windows theme or substitute for testing with a physical device.

The homepage training buttons keep their visible labels and include distinct project or demo names for screen-reader link lists. The homepage Playground link identifies the new tab. Public anonymous Chromium verified that all four optional TensorFlow Playground presets load with the intended dataset and activation, but the external app uses a desktop-width viewport on phones. It remains a link, not an embedded or required part of the case studies. The Session 9 Colab notebook also opened anonymously; executing it was not part of this check.

The shared stylesheet declares first-party WOFF2 subsets for Space Grotesk v22 and Source Serif 4 v15. The Source Serif derivatives keep the original character mappings and optical-size axis, but remove weights outside the existing CSS range of 400 to 600. Regenerate with `python scripts/build-portfolio-serif.py` in an environment with FontTools and Brotli, using the original checked-in subsets. The site does not request Google Fonts CSS or preconnect to its domains. The SIL Open Font License notices are alongside the font files in `web/public/assets/css`. Keep the versioned filenames, declarations, and notices together when updating. The smoke test checks that both fonts load from the portfolio, all language subsets are served, and contact remains usable at 320px with font downloads blocked.

The subsequent 320px scan covered all 29 sitemap pages and four additional demo views in Chromium and WebKit. It found no violations under the selected axe A/AA rules or overflow in the checked page and control bounds after repairs. With a WCAG-style text-spacing override, Capstone 11's workbook name and inline notebook reflowed, and the mask demo's sample captions retained their padding and visible keyboard focus. The smoke suite also checks that each flagship sample button announces its title once. This scan did not cover every interaction state, third-party page, or document.

The production recheck at `30f3276` ran axe-core 4.11.1 at 320px in Chromium with WCAG 2/2.1 A and AA tags and the WCAG 2.2 AA tag. The 29 sitemap pages and four standalone demo views had no reported violation groups in their initial top-level documents. Embedded documents were not scanned within their parents; the four named standalone routes were checked directly. This is not a conformance determination.

The shared navigation no longer sticks on narrow or short viewports. On desktop, keyboard focus is moved into view when a sticky header would cover it. Local and public browser checks covered short-viewport navigation, Escape focus return, the skip link, and reverse tabbing. The capstone hub links directly to all three tracks and no longer loads Chart.js for placeholder data. The Landsc8pe prototype marks its sample quote and launch offer as illustrative and routes inquiries to the portfolio contact page, without accepting bookings.

Keyboard focus inside a same-origin demo frame also triggers this reveal when a host-page sticky header would cover the control. The regression puts each flagship frame behind the header and uses reverse Tab through its real input controls. Standalone views, unstuck headers, and link or button focus already in view do not trigger the frame scroll adjustment.

The Projects page leads with the three computer-vision case studies and their demos, then links published data-science and machine-learning work and the Landsc8pe prototype. Project navigation no longer points to planned-work placeholders. Existing category fragments still resolve, including the old Python for AI section, which now links to its published certificate record.

The certificate gallery's 16 unique image and PDF links returned 200. The three featured projects' 46 artifact links returned 200 after replacing unsupported archive links with dataset attribution and retaining the working PDF writeup. HTTP availability does not establish that a PDF itself is accessible.

All eight certificate records now expose the recipient, issuer, date, and any printed certificate code or project count in HTML. A featured certificate links directly to its named record with keyboard focus. The joint Microsoft and Simplilearn program completion and the Simplilearn Azure AI Fundamentals course completion are described as such in the gallery, profile, and search metadata. The original images and PDFs remain available; only one of the eight PDFs has a structure tree, and the PDFs themselves were not modified. Public Chromium and WebKit passed keyboard, reflow, and targeted axe checks for the certificates page at 320px and 1440px. Shared footer policy links now have a minimum 24 CSS pixel target.

A crawl of the main content on all 29 live sitemap pages found 505 unique same-origin link, iframe, and image targets after repair; all 505 returned HTTP 200 to HEAD requests. Capstone 10 links to the Teachable Machine JSON manifest rather than its non-listable directory. Capstones 11 and 12 link to the published GitHub file pages for the source workbook and dataset archive, without expanding the site's artifact allowlist. The portfolio smoke suite checks all three evidence links.

All 13 live Colab links opened their expected notebook in an anonymous Chrome session. That verifies viewing, not execution in a hosted runtime. The 11 code cells of the Capstone 1 verification notebook also ran locally in an isolated temporary directory using live inputs and generated the JSON, cleaned CSV, and chart. The vessel notebook is labeled as a viewing link: retraining requires the project checkout and original images, which are not published. All four linked TensorFlow Playground presets loaded their expected dataset, activation and layer count and advanced training in Chrome; the noisy preset now explicitly enables L2 at 0.001. The external Playground's layout was 1024 CSS pixels wide at a 390px viewport, so Capstones 9-12 link directly to their first-party notebook evidence as an alternative.

Live CSV, notebook, Markdown, PDF, and PNG previews fit a 320px Chromium viewport without page-level horizontal scrolling, exposed one main heading, and passed the automated axe checks used for this audit. Keyboard testing verified the CSV skip link, column headers, horizontal scrolling, and return to the driving project section. All four pages of the driving PDF rendered with expandable, selectable text; blocking the renderer left the original and download available. Extracted text does not replace tagged PDFs or equivalent HTML for complex documents.

The CSV viewer fits two-column data to the available width and keeps wider tables in a named, keyboard-scrollable region. It labels blank or missing headers by position, pads short preview rows, and ignores an optional UTF-8 byte-order mark. These are preview-only changes: raw files and downloads are unchanged. The smoke check verifies standalone and embedded previews at 320px and checks that only unmodified arrow keys are handled by the scrolling script.

Standalone notebook previews provide links to the opening headings of Markdown cells and reconstruct rectangular Pandas tables from saved cell text. Tables have scoped headers, named scroll regions, and a 40-row preview limit. Complex tables fall back to saved text when available. The viewer does not execute notebook code, pass through notebook-authored HTML, or embed notebook images; project artifacts and the unchanged original notebook remain available. Run `scripts/test-notebook-preview.php` with PHP's DOM extension to check escaping, table formats, and fallback behavior.

Capstones no longer render their full notebook into the initial case-study HTML. Open notebook reader goes straight to the first-party viewer, even without JavaScript, and returns keyboard focus to the originating Notebook section. Preview notebook here fetches the same reader in a named frame only while the disclosure is open. Colab, original files, and downloads remain separate from the preview.

The PDF preview uses matching, precompressed `pdfjs-dist@4.4.168` display and worker bundles from the site's runtime endpoint. Update both files, the versioned identifiers, and the license together. The viewer keeps one canvas in the page at a time and provides keyboard previous/next controls, a page status, and selectable text for the current page. The text disclosure precedes the canvas so a reader does not have to scroll past the image, and it stays open when the page changes. The original PDF and download work independently of the preview. The browser regression test pages through the driving writeup with the former CDN blocked, checks the canvas and text, and verifies keyboard access and recovery when the first-party renderer is unavailable.

The standalone and inline PDF viewers re-render only the current page when the available width changes, retaining the existing resolution cap. A resize does not re-download the PDF, re-announce the page number, reset keyboard focus, or collapse extracted text. The smoke test rotates a 2x viewport in both viewers and checks the rendered canvas size after each change.

Each of the 12 capstones has keyboard-focusable section jumps for project directions, walkthrough, files, notebook, and results. The inline directions PDF loads only when its disclosure opens; the full viewer and download remain separate links. In cold Chromium mobile contexts, the previous public pages automatically requested 1.69 MB on Capstone 1 and 1.14 MB on Session 10 for the renderer and PDF alone (response body lengths, excluding iframe HTML). The revised pages request zero PDF or renderer bytes before activation. The smoke test verifies this on all 12 routes and exercises section focus and artifact round trips on the two different capstone templates.

Inline notebook and PDF disclosures show a keyboard-accessible retry if the embedded document is blocked, invalid, or does not load within 20 seconds. The full-page reader and original/download links are separate from the inline preview. Closing the disclosure unloads the frame and clears the previous status. The browser check injects a blocked request, a server error, and a stalled response, then verifies recovery and a fresh reopen.

Once the PDF viewer opens, its first-page preview has a separate 20-second deadline. A failed or timed-out attempt leaves the original PDF link available, releases the previous PDF loading task, and exposes a keyboard-accessible retry without reloading the artifact page. The browser check stalls the PDF request in both views and verifies recovery, focus, and pagination; a separate check blocks the renderer module once and verifies retry.

All 12 capstone pages have structured HTML assignment directions, including dataset field definitions, ordered tasks, and the key parameters needed to follow the assigned workflows. Three original assignments are untagged (Sessions 5, 7, and 8); the remaining PDFs have structure trees but their dataset tables lack header cells. The HTML omits decorative slides, follows staged field names when they differ, and distinguishes the saved notebook from the assignment where needed. The original PDF viewer and downloads remain available and unchanged. The browser suite checks all 12 HTML sections and PDF links at 320px with JavaScript disabled. The former `/capstone-template.php` placeholder redirects to the capstone hub and is absent from the sitemap.

The capstone hub links, page headings, document titles, and social titles use the same project names from the route metadata; the numbered course labels remain in the banner and hub. Each capstone has a visible breadcrumb to its track and matching BreadcrumbList data. The browser suite verifies the link targets, focus return, schema, and banner reflow across 320px, 768px, 992px, and 1440px. This checks site output, not how search engines display the result.

Desktop navigation wraps when custom text settings would otherwise overflow. Desktop banners keep the existing image and overlay but can grow to fit their copy rather than clipping it. The browser check covers custom spacing and a 200% root font size on representative pages at the desktop breakpoint. This checks those text settings and components, not whole-site conformance or browser zoom behavior.

At 320 CSS pixels with a 200% root font size, the certificate feature, notebook console, profile cards, and the driving and vessel result columns can shrink their grid tracks and wrap their text. The Projects cards and Landsc8pe title can wrap, and the mask sample thumbnail yields width to its caption. The smoke test measures the rendered text against clipping containers and checks the certificate and notebook keyboard links. This is an enlarged-text regression check, not a browser zoom or physical assistive-technology assessment.

The homepage links eight named datasets or attributions to their first-party previews and corresponding capstone pages. Public Chromium and WebKit checks verified the preview links, keyboard return to the dataset section, and 320px reflow for the homepage, contact page, and profile. The profile page exposes `ProfilePage` and `Person` structured data with the verified GitHub profile and public headshot. Structured data was checked in the public HTML, not in Search Console.

The site no longer advertises `hello@francisburnet.com`: GoDaddy's authoritative DNS returned no MX records and Plesk confirmed the mailbox did not exist. The contact page links to the public LinkedIn and GitHub profiles and retains the existing mailing address. The footer and policy pages link back to that page. LinkedIn limits anonymous access; message delivery there and postal delivery were not tested. Add an email link only after the owner supplies the intended public address or approves a mailbox destination and inbound delivery is verified.

The demo and privacy pages distinguish visitor media from model downloads and model caching. Instrumented Chromium tests with generated images, short clips where supported, and simulated camera input observed no request bodies, non-read HTTP requests or WebSockets during the tested inference flows, and no microphone tracks.

The driving demo serializes ONNX inference and discards inputs replaced before their turn. The extended smoke test holds the initial inference open, changes the sample twice, and verifies only the final sample is processed next. That test passed against the live site in both Chromium and WebKit.

The driving, vessel, and mask galleries show the current loading status, result, or error next to the selected sample without creating a second live announcement. The full predictions and return controls move focus between the results and the selected sample. The browser smoke check verifies the round trip and visible feedback from the last sample on a narrow embedded view; the extended check verifies nearby feedback for injected runtime failures.

Image and video uploads expose View upload results next to the announced status. The results panel returns keyboard focus to the exact upload control, and successful, failed, or canceled file selection does not force focus into the preview. The extended checks exercise the file chooser, invalid and valid images, embedded video results, return focus, and replacing uploads with another input.

The three galleries use lazy-loaded WebP thumbnails. At frame widths up to 860px, where thumbnails display at up to 64 CSS pixels, the browser selects 192px square previews instead of the existing desktop files. The compact set is 118 KB across all 24 files, down from the desktop set of 208 KB (43% fewer image bytes). The regression checks which files are actually requested at narrow, landscape, and desktop widths. Inference still requests the original image only when a sample is selected. A missing thumbnail leaves the sample button and original input usable. Regenerate the thumbnails from the verified fixtures with `py -3.12 scripts/build-demo-thumbnails.py` (Pillow with WebP support); use `--compact-only` to leave desktop files untouched.

The portfolio smoke test compares the homepage and port-operations case study against the saved model comparison and split manifests, and checks the browser export figure separately against its metadata. The saved runs reported 39.66% for the custom CNN on 237 held-out images and 86.32% for MobileNetV2 on a different set of 351 images. The results do not establish a head-to-head comparison on a common test set. The case study shows the nine class counts in HTML with linked manifests and keyboard return. The browser export metadata separately recorded 84.33% for its source model. The driving case study adds text summaries for its prediction grids and crash-record charts, an expandable list of the state counts shown, and three linked CSV previews with verified return links to the chart section.

The driving writeup has an HTML alternative because its PDF has no document structure tree. The three flagship demos also passed Chromium checks for keyboard sample selection, accessibility-tree status, late camera permission after cancellation, permission denial, and keyboard Stop. The camera tests use simulated input and do not substitute for screen-reader or physical-phone testing.

The vessel case study exposes the baseline confusion matrix as compact HTML grouped by actual class, with links back from the original chart and classification report. Its 94 correct predictions out of 237 match the published 39.66% run, not the earlier notebook output. The transcribed counts are rendered only when the saved image digest, split counts, and accuracy agree. When replacing that image, verify the new counts against the corresponding report and split before updating the text equivalent. The browser test reconciles the displayed counts with per-class precision, recall, and F1 without JavaScript.

The camera controls request permission independently of model initialization. A permission denial does not start another model request, and a failed model load releases an opened stream and offers a retry. Still-image failures clear the previous prediction. The `--media` production check injects model HTTP 503 responses, corrupt and valid images, and simulated camera denial, permission after cancellation, and successful capture. It passed for the driving, vessel, ResNet50, and lightweight mask views and confirmed video tracks ended with audio disabled. WebKit on Windows also passed the embedded denial flow with a simulated camera API; it has no native camera API in that test environment.

Camera capture also stops on document hiding, page leave, track disconnect, or an explicit track mute indicating the feed is unavailable. These paths clear the live preview and prediction, cancel pending model work, return focus to Start when Stop or the camera readout was focused, and never reopen capture automatically, even if the track unmutes. A late permission response is discarded. The simulated camera regression covers these events and verifies that a completed still-image result is unaffected. This does not replace device-level camera or tab-switch verification.

After permission is granted, the camera has 12 seconds to start playback and deliver a usable frame on an unmuted track before model loading begins. A track ending, playback failure, or a timeout releases the stream and offers sample or upload instead. The permission prompt itself is not timed out. The media check covers playback reporting success without usable frames in all three demos and verifies that permission arriving after a newer sample selection does not replace its result.

Once a camera result is available, **Read current camera prediction** reports the label and confidence in the existing status region without stopping the stream or announcing each frame. The control disappears when capture stops or is replaced. On a physical phone, verify that VoiceOver or TalkBack reads the result only when requested and that focus returns to the camera start control if capture is interrupted while the readout is focused.

The noindex Session 10 comparison page runs the ResNet50, experimental MobileNetV2, and Teachable Machine exports on demand. It exposes the same built-in fixtures to each independent panel. All three recognized the three checked classes in mobile-sized Chromium and WebKit; the fixture check is not an accuracy benchmark or evidence that MobileNetV2 should replace the flagship model.

The demos pin their browser inference libraries and share one in-flight model load per frame. A failed model request can be retried by selecting a sample again. The driving demo caches only the current revision of its ONNX model on the visitor's device, where Cache Storage is available. In a live Chromium test, the first visit transferred 10.37 MB for the model and the next visit transferred no model bytes (3.24 s and 0.40 s to first result in that run). When replacing the ONNX binary, update `modelRevision` to the first 12 hexadecimal characters of its SHA-256 and release the model and wrapper together. Uploaded media and camera frames are not part of that cache.

If a versioned model fails validation or initialization, the retry bypasses browser caching for that model; cleanup is limited to the attempted model file or weight files. Driving writes to Cache Storage only after ONNX initialization succeeds. The media regression serves malformed model bytes with HTTP 200, verifies recovery and cache reuse on a later visit, and checks that unrelated cache entries survive.

Model loading has a two-minute deadline, except for the larger ResNet50 mask export, which has five minutes. Cancel model load is available during that wait, including beside the selected sample. It clears the pending attempt and permits a fresh selection. Stopping camera or video also cancels a pending load. The model and weight fetches use an abort signal; any inference session created after cancellation is released rather than published. The extended browser check simulates a stalled fetch, verifies its abort signal and a real retry, and exercises both deadline lengths with a shortened test clock.

If the browser reports that it went offline during model loading, the demo ends that attempt instead of waiting out the deadline. On reconnection the visitor can choose the same input again without reloading the page. The event does not disable or unload an already initialized model. The `--media` check takes the browser offline during a held model request, verifies cancellation and keyboard retry, then processes a local still image with the connection off and no new model requests.

While model bytes arrive, the demos show the amount received for the current attempt. Updates are at least four seconds apart, with one polite live region and a visual copy beside the selected sample. The count excludes runtime scripts and model weights served by the site's Cache Storage helper; it is not a percentage or a time estimate. The existing loading message still covers initialization, cached loads, and browsers without stream support. Cancel, failure, and success clear the count. The extended browser check holds a weight stream after its first bytes and verifies progress, cancellation, keyboard focus, and retry.

All first-party demos wait for an explicit input before requesting runtimes or model files. The versioned `demo-runtime.php` route serves precompressed, unmodified npm distributions with an identity response for clients without gzip: `onnxruntime-web@1.31.1` (`dist/ort.wasm.bundle.min.mjs` and `dist/ort-wasm-simd-threaded.wasm`), `@tensorflow/tfjs@4.22.0` (`dist/tf.min.js`), and `@teachablemachine/image@0.8.5` (`dist/teachablemachine-image.min.js`). Update the versioned asset identifiers, compressed files, and corresponding notices together. The smoke test blocks jsDelivr and injects first-party runtime and model failures before verifying retry, upload, and simulated camera flows. A Chromium comparison on all six driving samples matched the displayed predictions and scores; the runtime alone transferred 3.82 MB instead of 4.92 MB with the former CDN build. This is a lab transfer measurement and excludes the unchanged model.

The public face-mask demo opens with the 2 MB Teachable Machine benchmark. Its model links also offer the 47 MB ResNet50 capstone export without requiring JavaScript for navigation. Both choices share the canonical demo page; the selected model controls the embedded and standalone links. Existing direct ResNet50 and comparison links retain their original model. Neither choice downloads a runtime or model until the visitor selects a sample, upload, or camera. Changing models starts a new input session and does not transfer visitor media. Vessel and supported TensorFlow.js mask variants cache only their own versioned same-origin weights, not sample images or user media. Live WebKit returned predictions but requested weights again after reloading the frames. When replacing a TensorFlow.js export, hash the UTF-8 lines `<lowercase SHA-256 of each file>  <filename>\n` in filename order, and use the first 12 hexadecimal characters of that SHA-256 as the revision.

The ResNet50 capstone option uses the same topology, class order, and preprocessing with 47.33 MB of mixed-precision browser files; the unchanged FP32 originals total 94.50 MB and remain available for rollback. Generate a new bundle from the verified FP32 export with `scripts/pack-resnet50-browser-weights.py SOURCE DESTINATION` (NumPy). The packer keeps tensors outside the float16 range as float32. Run `scripts/verify-resnet50-browser-weights.py SOURCE DESTINATION TEST_SPLIT` (TensorFlow, NumPy, and Pillow) on the original local Session 10 test split before promoting an updated bundle. The 1,873-image rerun using browser-equivalent resize and preprocessing yielded identical top classes and 98.34% accuracy for both exports. The maximum score difference was 0.00521 on a 0-1 scale. This is a separate evaluation from the course's reported 98.51%. All nine built-in fixtures also retained their top class in both Chromium and WebKit.

In a fresh-context Chromium comparison against the same local server at a 390px viewport, 25 Mbps and 80 ms latency, the median time from sample selection to the first result was 33.84 s for FP32 and 18.09 s for the packed export (three runs each). Browser-reported model transfers were 94.51 MB and 47.34 MB. Neither requested model files before sample selection. These are controlled lab results, not field measurements.

In a separate cold Chromium loopback trial at 390px, 3 Mbps and 100 ms latency, the default Teachable Machine option produced its first sample result in 12.78 s with 2.25 MB in model requests. ResNet50 took 132.42 s and 47.34 MB in model requests, beyond its former two-minute deadline. Both modes transferred zero model and runtime bytes while idle. These are single controlled runs per model, not field or physical-device timings.

Throttled Chromium lab samples measured homepage resource transfer at 2.27 MB before and 0.163 MB after. Desktop LCP moved from 8.34 s to 2.48 s in single samples. Prioritizing the first case-study image reduced the mobile LCP median from 3.06 s to 2.16 s across three runs per version with the same throttling. These are lab observations, not field Core Web Vitals.

The restored homepage wordmark uses the existing 720px WebP plus lossless 960px and 1437px WebP variants generated from the original PNG with `py -3.12 scripts/build-home-wordmark.py`. The original PNG remains the format fallback. The browser check verifies the candidate selected at 320px (2x), 390px (3x), and 1440px (2x), confirms that supporting browsers do not download the fallback, and compares the full-resolution variant's decoded pixels with the original.

The shared page banner uses responsive WebP derivatives with the original PNG as a fallback. Regenerate the derivatives with `py -3.12 scripts/build-hero-webp.py` in an environment with Pillow and WebP support. The mobile layout keeps the title and description in normal document flow below the image, and long artifact filenames and requirement headings can wrap. Chromium and WebKit selected 480w, 800w, and 1536w assets at 320px (1x), 390px (2x), and 1440px (1x) respectively on the nine checked public routes.

For cold Chromium mobile lab runs at 390px (2x), with 120 ms latency, 1.6 Mbps downstream and 4x CPU throttling, median LCP over three runs per version went from 17.38 s to 2.52 s on driving, 16.54 s to 3.24 s on vessel, and 30.98 s to 3.21 s on Session 10. The corresponding banner bodies fell from 2.67 MB, 2.66 MB and 2.20 MB to 73 KB, 85 KB and 56 KB. These measurements do not establish field performance.

At the `30f3276` production baseline, three fresh 390px (2x) Chromium runs per page with the same network and CPU settings measured median LCP of 3.00 s on the homepage and 2.14 s, 2.13 s, and 2.12 s on the driving, vessel, and face mask demo entry pages. Median top-frame transfer was 210 KB for the homepage and 189 KB for each entry page; it excludes requests made inside the frames. The three demos requested no model or inference runtime before interaction in these trials. These are controlled browser observations, not mobile field Core Web Vitals or measurements of time to first prediction.

The homepage preloads the existing Latin Space Grotesk font below 768px, where the intro text was the LCP element in cold Chromium tests. Four interleaved 390px (2x) A/B pairs used an identical captured homepage response with or without the hint, live supporting assets, 120 ms latency, 1.6 Mbps downstream and 4x CPU throttling. Median LCP was 2.85 s without the hint and 2.34 s with it. The regression test verifies a single font request, no desktop or other-page preload, and the unchanged CSS font face. These timings are lab results, not field data.

The capstone pages present their methods and findings as HTML rather than text baked into overview graphics. The old graphics sometimes conflicted with saved evidence: Session 8 named the wrong winning model, Session 9 showed credit-card clustering instead of bank churn, and Session 10 showed a different training run. The original files and direct URLs were retained, but the pages no longer feature or link them. Maintain the overview against the executed notebook and its saved outputs in `web/includes/capstones/project-overview.php`; the walkthrough still retains the supporting plots and artifact links.

The Bike Rental, Adult Census, and Movie Recommendations Results sections render their saved model comparisons as semantic HTML tables. The pages distinguish held-out regression and classification scores from five-fold rating errors, and link to the full CSVs with keyboard return to Results. The browser regression checks the displayed values against the CSVs at 320px with JavaScript disabled. Adult Census is linked from the project index and its search and share descriptions name the recorded metrics, accuracy and F1.

The bank churn and face mask capstones link their walkthrough charts to semantic Results tables. The churn matrix distinguishes actual and predicted outcomes and reports missed churn cases at the notebook's 0.5 cutoff. The face mask table distinguishes the original course test scores from the browser exports. Both tables are checked against their saved JSON or CSV, including keyboard return to Results at 320px without JavaScript. The original plots and downloads remain available.

Capstones 1-4 defer below-fold charts and screenshots and reserve their space using the original images' intrinsic dimensions. In cold 390px (2x) Chromium runs before the change, those resources transferred 144 KB, 73 KB, 73 KB, and 401 KB respectively before any scroll, deduplicating repeated image URLs. With the change the same initial-view check reports zero requests for these images. This measures only the deferred evidence, not total page weight or field performance. The smoke suite verifies on-scroll decoding, stable dimensions, and unchanged eager hero loading.

Capstones 1-4 keep their short visible View and Download labels but include the selected file or chart in each accessible name. Image links for the full-size charts announce the new tab. Preview return links focus Screenshot Evidence or Requirement Walkthrough when opened there, rather than sending readers to the general file list. The browser test exercises those return paths and verifies attachment responses at 320px without JavaScript.

## Remaining acceptance checks

The December 31 read-only release reconciliation compared all 60 public and include files added or modified after `30f3276` with the live site account. They matched the reviewed `b8b78bd` checkout byte for byte. This does not compare unrelated hosting configuration or local course and model files.

- Run the physical-phone checklist above with VoiceOver or TalkBack. Browser emulation and desktop NVDA do not validate native camera permission, phone app switching, or mobile screen-reader announcements.
- In the authorized Search Console property, check `https://francisburnet.com/sitemap.php` in Sitemaps, then inspect the homepage and the three demo entry URLs. Record sitemap status and Google's indexing/canonical decisions; the public crawl only proves the site output.
- The named `francisburnet.test` check still reports the project link missing. The loopback preview remains the verified development path. Follow [Herd setup](HERD_SETUP.md) when Windows elevation is available, and require `scripts/test-local-preview.ps1` to pass before calling the named link restored.

## Known server-level gap

`X-Powered-By: PleskLin` is still added by the hosting layer. That value is not controlled by this repository and must be changed in the Plesk/nginx configuration if it is to be removed.
