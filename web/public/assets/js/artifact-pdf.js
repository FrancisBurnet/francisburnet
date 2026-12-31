const viewer = document.getElementById('pdf-viewer');
const status = document.getElementById('pdf-status');
const controls = document.getElementById('pdf-controls');
const previous = document.getElementById('pdf-previous');
const next = document.getElementById('pdf-next');
const retry = document.getElementById('pdf-retry');
const heading = document.getElementById('pdf-page-heading');
const textSummary = document.getElementById('pdf-page-text-label');
const text = document.getElementById('pdf-page-text');
const pageShell = document.getElementById('pdf-page');

let pdf;
let pageNumber = 1;
let rendering = false;
let renderedWidth;
let resizeTimer;
let opening = false;
let pdfjs;
let attempts = 0;

function updateControls() {
    previous.setAttribute('aria-disabled', String(rendering || pageNumber === 1));
    next.setAttribute('aria-disabled', String(rendering || pageNumber === pdf.numPages));
}

function targetPixelWidth() {
    const shellStyle = getComputedStyle(pageShell);
    const insets = parseFloat(shellStyle.paddingLeft) + parseFloat(shellStyle.paddingRight) + 2;
    const width = Math.min(viewer.clientWidth || Math.max(status.clientWidth - insets, 1), 900);
    return Math.round(width * Math.min(window.devicePixelRatio || 1, 2));
}

function scheduleResize() {
    clearTimeout(resizeTimer);
    if (pageShell.hidden || rendering || targetPixelWidth() === renderedWidth) return;
    resizeTimer = setTimeout(() => {
        if (!rendering && targetPixelWidth() !== renderedWidth) showPage(pageNumber, true);
    }, 150);
}

async function showPage(number, resizeOnly = false) {
    const documentPdf = pdf;
    rendering = true;
    updateControls();
    if (!resizeOnly) status.textContent = `Loading page ${number} of ${pdf.numPages}...`;
    const pixelWidth = targetPixelWidth();
    let page;
    try {
        page = await documentPdf.getPage(number);
        if (pdf !== documentPdf) return false;
        const base = page.getViewport({ scale: 1 });
        const scale = Math.min(pixelWidth / base.width, Math.sqrt(4_000_000 / (base.width * base.height)));
        const viewport = page.getViewport({ scale });
        const canvas = document.createElement('canvas');
        canvas.width = Math.ceil(viewport.width);
        canvas.height = Math.ceil(viewport.height);
        canvas.className = 'pdf-canvas';
        canvas.setAttribute('role', 'img');
        canvas.setAttribute('aria-label', `Visual preview of PDF page ${number}`);

        const [extracted] = await Promise.all([
            resizeOnly ? null : page.getTextContent().catch(() => null),
            page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise,
        ]);

        if (pdf !== documentPdf) return false;
        viewer.replaceChildren(canvas);
        if (!resizeOnly) {
            const selectable = extracted?.items
                .filter((item) => typeof item.str === 'string')
                .map((item) => item.str + (item.hasEOL ? '\n' : ' '))
                .join('').trim();
            pageNumber = number;
            heading.textContent = `Page ${number}`;
            textSummary.textContent = `Page ${number} text`;
            text.textContent = selectable || 'No selectable text was available for this page.';
            controls.hidden = pdf.numPages <= 1;
            pageShell.hidden = false;
            status.textContent = `Page ${number} of ${pdf.numPages}`;
        }
        return true;
    } catch {
        if (pdf === documentPdf && !resizeOnly) {
            status.textContent = 'This page of the PDF could not load. Open the original PDF using the link above.';
        }
        return false;
    } finally {
        page?.cleanup();
        if (pdf === documentPdf) {
            rendering = false;
            // Do not repeatedly retry a failed refresh at the same size.
            renderedWidth = pixelWidth;
            updateControls();
            scheduleResize();
        }
    }
}

function changePage(offset) {
    const number = pageNumber + offset;
    if (!rendering && number >= 1 && number <= pdf.numPages) showPage(number);
}

previous.addEventListener('click', () => changePage(-1));
next.addEventListener('click', () => changePage(1));
window.addEventListener('resize', scheduleResize);
if ('ResizeObserver' in window) new ResizeObserver(scheduleResize).observe(viewer);
retry?.addEventListener('click', openPdf);

async function openPdf() {
    if (opening) return;
    opening = true;
    retry?.setAttribute('aria-disabled', 'true');
    status.textContent = 'Loading PDF preview...';
    const attempt = attempts++;
    const suffix = attempt ? `&retry=${attempt}` : '';
    let task;
    let expired = false;
    let timer;

    const loadFirstPage = async () => {
        if (!pdfjs) {
            const runtime = await import('/demo-runtime.php?asset=pdfjs-4-4-168' + suffix);
            if (expired) return false;
            pdfjs = runtime;
        }
        pdfjs.GlobalWorkerOptions.workerSrc = '/demo-runtime.php?asset=pdfjs-4-4-168-worker' + suffix;
        task = pdfjs.getDocument({url: document.getElementById('pdf-original').href, isEvalSupported: false});
        const documentPdf = await task.promise;
        if (expired) return false;
        pdf = documentPdf;
        return showPage(1);
    };

    try {
        const deadline = new Promise((resolve) => {
            timer = setTimeout(() => {
                expired = true;
                resolve(false);
            }, 20_000);
        });
        if (await Promise.race([loadFirstPage(), deadline])) {
            if (retry) {
                if (document.activeElement === retry) status.focus({ preventScroll: true });
                retry.hidden = true;
            }
            return;
        }
    } catch (error) {
        console.error(error);
    } finally {
        clearTimeout(timer);
        opening = false;
        retry?.removeAttribute('aria-disabled');
    }

    pdf = undefined;
    // PDF.js can retain a failed worker bootstrap inside its module instance.
    pdfjs = undefined;
    rendering = false;
    task?.destroy().catch((error) => console.error(error));
    const reason = expired ? 'The PDF preview took too long to load.' : 'The PDF preview could not load.';
    const recovery = retry ? 'Retry the preview or open the original PDF above.' : 'Open the original PDF above.';
    status.textContent = `${reason} ${recovery}`;
    if (retry) retry.hidden = false;
}

openPdf();
