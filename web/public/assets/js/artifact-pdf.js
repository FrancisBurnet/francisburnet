const viewer = document.getElementById('pdf-viewer');
const status = document.getElementById('pdf-status');
const controls = document.getElementById('pdf-controls');
const previous = document.getElementById('pdf-previous');
const next = document.getElementById('pdf-next');
const heading = document.getElementById('pdf-page-heading');
const textSummary = document.getElementById('pdf-page-text-label');
const text = document.getElementById('pdf-page-text');
const pageShell = document.getElementById('pdf-page');

let pdf;
let pageNumber = 1;
let rendering = false;
let renderedWidth;
let resizeTimer;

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
    rendering = true;
    updateControls();
    if (!resizeOnly) status.textContent = `Loading page ${number} of ${pdf.numPages}...`;
    const pixelWidth = targetPixelWidth();
    let page;
    try {
        page = await pdf.getPage(number);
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
    } catch (error) {
        console.error(error);
        if (!resizeOnly) status.textContent = 'This page of the PDF could not load. Open the original PDF using the link above.';
    } finally {
        page?.cleanup();
        rendering = false;
        // Do not repeatedly retry a failed refresh at the same size.
        renderedWidth = pixelWidth;
        updateControls();
        scheduleResize();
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

async function openPdf() {
    status.textContent = 'Loading PDF preview...';
    try {
        const pdfjs = await import('/demo-runtime.php?asset=pdfjs-4-4-168');
        pdfjs.GlobalWorkerOptions.workerSrc = '/demo-runtime.php?asset=pdfjs-4-4-168-worker';
        pdf = await pdfjs.getDocument({
            url: document.getElementById('pdf-original').href,
            isEvalSupported: false,
        }).promise;
        await showPage(1);
    } catch (error) {
        console.error(error);
        status.textContent = 'The PDF preview could not load. Open the original PDF using the link above.';
    }
}

openPdf();
