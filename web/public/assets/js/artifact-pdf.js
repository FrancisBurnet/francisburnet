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

function updateControls() {
    previous.setAttribute('aria-disabled', String(rendering || pageNumber === 1));
    next.setAttribute('aria-disabled', String(rendering || pageNumber === pdf.numPages));
}

async function showPage(number) {
    rendering = true;
    updateControls();
    status.textContent = `Loading page ${number} of ${pdf.numPages}...`;
    let page;
    try {
        page = await pdf.getPage(number);
        const base = page.getViewport({ scale: 1 });
        const shellStyle = getComputedStyle(pageShell);
        const insets = parseFloat(shellStyle.paddingLeft) + parseFloat(shellStyle.paddingRight) + 2;
        const width = Math.min(viewer.clientWidth || Math.max(status.clientWidth - insets, 1), 900);
        const density = Math.min(window.devicePixelRatio || 1, 2);
        const scale = Math.min(width * density / base.width, Math.sqrt(4_000_000 / (base.width * base.height)));
        const viewport = page.getViewport({ scale });
        const canvas = document.createElement('canvas');
        canvas.width = Math.ceil(viewport.width);
        canvas.height = Math.ceil(viewport.height);
        canvas.className = 'pdf-canvas';
        canvas.setAttribute('role', 'img');
        canvas.setAttribute('aria-label', `Visual preview of PDF page ${number}`);

        const [extracted] = await Promise.all([
            page.getTextContent().catch(() => null),
            page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise,
        ]);
        const selectable = extracted?.items
            .filter((item) => typeof item.str === 'string')
            .map((item) => item.str + (item.hasEOL ? '\n' : ' '))
            .join('').trim();

        viewer.replaceChildren(canvas);
        pageNumber = number;
        heading.textContent = `Page ${number}`;
        textSummary.textContent = `Page ${number} text`;
        text.textContent = selectable || 'No selectable text was available for this page.';
        controls.hidden = pdf.numPages <= 1;
        pageShell.hidden = false;
        status.textContent = `Page ${number} of ${pdf.numPages}`;
    } catch (error) {
        console.error(error);
        status.textContent = 'This page of the PDF could not load. Open the original PDF using the link above.';
    } finally {
        page?.cleanup();
        rendering = false;
        updateControls();
    }
}

function changePage(offset) {
    const number = pageNumber + offset;
    if (!rendering && number >= 1 && number <= pdf.numPages) showPage(number);
}

previous.addEventListener('click', () => changePage(-1));
next.addEventListener('click', () => changePage(1));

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
