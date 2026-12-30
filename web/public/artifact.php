<?php

declare(strict_types=1);

header('X-Robots-Tag: noindex, nofollow');

function normalized_return_target(string $candidate): ?string
{
    if ($candidate === '') {
        return null;
    }

    $parts = parse_url($candidate);
    if ($parts === false) {
        return null;
    }

    if (isset($parts['scheme']) || isset($parts['host'])) {
        return null;
    }

    $path = $parts['path'] ?? '';
    if ($path === '' || str_starts_with($path, '//') || basename($path) === 'artifact.php') {
        return null;
    }

    $normalized = ltrim($path, '/');
    if ($normalized === '') {
        return null;
    }

    if (!empty($parts['query'])) {
        $normalized .= '?' . $parts['query'];
    }

    if (!empty($parts['fragment'])) {
        $normalized .= '#' . $parts['fragment'];
    }

    return $normalized;
}

function artifact_back_url(): string
{
    $requestedReturn = is_string($_GET['return'] ?? null) ? trim($_GET['return']) : '';
    $normalizedReturn = normalized_return_target($requestedReturn);
    if ($normalizedReturn !== null) {
        return $normalizedReturn;
    }

    $referer = isset($_SERVER['HTTP_REFERER']) ? trim((string) $_SERVER['HTTP_REFERER']) : '';
    if ($referer !== '') {
        $parts = parse_url($referer);
        if ($parts !== false) {
            $refererHost = $parts['host'] ?? '';
            $currentHost = $_SERVER['HTTP_HOST'] ?? '';
            if ($refererHost === '' || strcasecmp($refererHost, $currentHost) === 0) {
                $path = $parts['path'] ?? '';
                $query = $parts['query'] ?? '';
                $fragment = $parts['fragment'] ?? '';
                $candidate = $path;
                if ($query !== '') {
                    $candidate .= '?' . $query;
                }
                if ($fragment !== '') {
                    $candidate .= '#' . $fragment;
                }
                $normalizedReferer = normalized_return_target($candidate);
                if ($normalizedReferer !== null) {
                    return $normalizedReferer;
                }
            }
        }
    }

    return 'incremental-capstone.php';
}

function artifact_back_context(string $backUrl, array $capstoneProjects, array $publishedProjects, array $navItems): array
{
    $backPath = parse_url($backUrl, PHP_URL_PATH);
    if ($backPath === 'index.php') {
        return [
            'label' => 'Portfolio',
            'href' => '/' . substr($backUrl, strlen('index.php')),
            'isCapstone' => false,
        ];
    }
    $backFile = $backPath ?: '';

    foreach ($capstoneProjects as $project) {
        if (($project['href'] ?? '') === $backFile) {
            return [
                'label' => (string) $project['label'],
                'href' => $backUrl,
                'isCapstone' => true,
            ];
        }
    }

    foreach ($publishedProjects as $project) {
        if (!empty($project['available']) && ($project['href'] ?? '') === $backFile) {
            return [
                'label' => (string) ($project['publicTitle'] ?? $project['label']),
                'href' => $backUrl,
                'isCapstone' => false,
            ];
        }
    }

    foreach ($navItems as $item) {
        if (($item['href'] ?? '') === $backFile) {
            return [
                'label' => (string) $item['label'],
                'href' => $backUrl,
                'isCapstone' => strcasecmp((string) $item['label'], 'Incremental Capstone') === 0,
            ];
        }
    }

    return [
        'label' => 'Incremental Capstone Hub',
        'href' => 'incremental-capstone.php',
        'isCapstone' => true,
    ];
}

function artifact_failure(int $status, string $message): never
{
    http_response_code($status);
    header('Cache-Control: no-store');
    $mode = is_string($_GET['mode'] ?? null) ? strtolower(trim($_GET['mode'])) : '';
    if ($mode !== 'view' || ($_GET['download'] ?? null) === '1') {
        header('Content-Type: text/plain; charset=utf-8');
        exit($message);
    }

    require __DIR__ . '/../includes/config.php';
    $back = artifact_back_context(artifact_back_url(), $capstoneProjects, $publishedProjects, $navItems);
    $pageTitle = 'Artifact unavailable | Francis Burnet';
    $pageDescription = 'Return to the project or browse the portfolio for its available artifacts.';
    $pageRobots = 'noindex, nofollow';
    $embed = ($_GET['embed'] ?? null) === '1';
    header('Content-Type: text/html; charset=utf-8');
    if ($embed) {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Artifact unavailable | Francis Burnet</title>
    <link rel="stylesheet" href="/bootstrap-5-3-3.php?asset=css">
</head>
<body>
<main class="p-3">
        <?php
    } else {
        require __DIR__ . '/../includes/header.php';
        require __DIR__ . '/../includes/nav.php';
        ?>
<main id="main-content" class="container py-5" tabindex="-1">
    <section class="content-card p-4 p-lg-5" aria-labelledby="artifact-unavailable-heading">
        <?php
    }
    ?>
        <h1 id="artifact-unavailable-heading" class="h2">Artifact unavailable</h1>
        <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="<?php echo htmlspecialchars($back['href'], ENT_QUOTES, 'UTF-8'); ?>" target="_top">Back to <?php echo htmlspecialchars($back['label'], ENT_QUOTES, 'UTF-8'); ?></a>
            <a class="btn btn-outline-dark" href="/projects.php" target="_top">Browse projects</a>
        </div>
    <?php if (!$embed): ?>
    </section>
    <?php endif; ?>
</main>
    <?php if ($embed): ?>
</body>
</html>
    <?php else: ?>
        <?php require __DIR__ . '/../includes/footer.php'; ?>
    <?php endif;
    exit;
}

function artifact_inline_markup(string $text): string
{
    $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    return (string) preg_replace('/`([^`]+)`/', '<code>$1</code>', $escaped);
}

function artifact_render_markdown_lines(array $lines, int $headingOffset = 1): string
{
    $html = [];
    $inList = false;

    foreach ($lines as $line) {
        $trimmed = trim((string) $line);
        if ($trimmed === '') {
            if ($inList) {
                $html[] = '</ul>';
                $inList = false;
            }
            continue;
        }

        if (preg_match('/^(#{1,6})\s+(.*)$/', $trimmed, $matches) === 1) {
            if ($inList) {
                $html[] = '</ul>';
                $inList = false;
            }
            $level = min(6, strlen($matches[1]) + $headingOffset);
            $html[] = sprintf('<h%d>%s</h%d>', $level, artifact_inline_markup($matches[2]), $level);
            continue;
        }

        if (preg_match('/^[-*]\s+(.*)$/', $trimmed, $matches) === 1) {
            if (!$inList) {
                $html[] = '<ul>';
                $inList = true;
            }
            $html[] = '<li>' . artifact_inline_markup($matches[1]) . '</li>';
            continue;
        }

        if ($inList) {
            $html[] = '</ul>';
            $inList = false;
        }

        $html[] = '<p>' . artifact_inline_markup($trimmed) . '</p>';
    }

    if ($inList) {
        $html[] = '</ul>';
    }

    return implode("\n", $html);
}

function artifact_render_notebook(array $decoded, string $rawContent): string
{
    $cells = $decoded['cells'] ?? null;
    if (!is_array($cells)) {
        return '<div class="viewer"><pre>' . htmlspecialchars($rawContent, ENT_QUOTES, 'UTF-8') . '</pre></div>';
    }

    ob_start();
    ?>
    <div class="notebook-view">
        <?php foreach ($cells as $index => $cell): ?>
            <?php
            $cellType = strtolower((string) ($cell['cell_type'] ?? 'unknown'));
            $language = (string) ($cell['metadata']['language'] ?? ($cellType === 'code' ? 'python' : $cellType));
            $sourceLines = is_array($cell['source'] ?? null) ? $cell['source'] : [];
            $sourceText = implode('', array_map(static fn($line): string => (string) $line, $sourceLines));
            $outputs = is_array($cell['outputs'] ?? null) ? $cell['outputs'] : [];
            ?>
            <section class="notebook-cell notebook-cell--<?php echo htmlspecialchars($cellType, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="notebook-cell__meta">
                    Cell <?php echo $index + 1; ?>
                    <span><?php echo htmlspecialchars(ucfirst($cellType), ENT_QUOTES, 'UTF-8'); ?><?php echo $cellType === 'code' ? ' · ' . htmlspecialchars($language, ENT_QUOTES, 'UTF-8') : ''; ?></span>
                </div>

                <?php if ($cellType === 'markdown'): ?>
                    <div class="notebook-markdown">
                        <?php echo artifact_render_markdown_lines($sourceLines); ?>
                    </div>
                <?php else: ?>
                    <div class="viewer notebook-code"><pre><?php echo htmlspecialchars($sourceText, ENT_QUOTES, 'UTF-8'); ?></pre></div>
                    <?php if ($outputs !== []): ?>
                        <div class="notebook-output">
                            <div class="notebook-output__label">Output</div>
                            <?php foreach ($outputs as $output): ?>
                                <?php
                                $outputText = '';
                                if (isset($output['text'])) {
                                    $textValue = $output['text'];
                                    $outputText = is_array($textValue) ? implode('', array_map(static fn($line): string => (string) $line, $textValue)) : (string) $textValue;
                                } elseif (isset($output['data']['text/plain'])) {
                                    $textValue = $output['data']['text/plain'];
                                    $outputText = is_array($textValue) ? implode('', array_map(static fn($line): string => (string) $line, $textValue)) : (string) $textValue;
                                }
                                ?>
                                <?php if ($outputText !== ''): ?>
                                    <pre><?php echo htmlspecialchars($outputText, ENT_QUOTES, 'UTF-8'); ?></pre>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
    <?php

    return (string) ob_get_clean();
}

$projectRootCandidates = [
    realpath(__DIR__ . '/../../'),
    realpath(__DIR__ . '/../'),
];

$projectRoot = false;
foreach ($projectRootCandidates as $candidate) {
    if ($candidate !== false && is_dir($candidate . DIRECTORY_SEPARATOR . 'Incremental Capstones')) {
        $projectRoot = $candidate;
        break;
    }
}

$capstoneRoot = $projectRoot ? realpath($projectRoot . DIRECTORY_SEPARATOR . 'Incremental Capstones') : false;
$projectsRoot = $projectRoot ? realpath($projectRoot . DIRECTORY_SEPARATOR . 'Projects') : false;

if (!$projectRoot || !$capstoneRoot || !$projectsRoot) {
    artifact_failure(500, 'Project files are temporarily unavailable.');
}

$relativePath = is_string($_GET['path'] ?? null) ? trim($_GET['path']) : '';
$relativePath = str_replace('\\', '/', $relativePath);
$relativePath = ltrim($relativePath, '/');

if ($relativePath === '' || str_contains($relativePath, '..') || str_contains($relativePath, "\0")) {
    artifact_failure(400, 'This link does not identify an artifact.');
}

$targetPath = realpath($projectRoot . DIRECTORY_SEPARATOR . $relativePath);

if (!$targetPath || !is_file($targetPath)) {
    artifact_failure(404, 'This file may have moved or may no longer be published.');
}

$allowedRootPrefixes = [
    rtrim($capstoneRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR,
    rtrim($projectsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR,
];

$isAllowedArtifact = false;
foreach ($allowedRootPrefixes as $allowedRootPrefix) {
    if (str_starts_with($targetPath, $allowedRootPrefix)) {
        $isAllowedArtifact = true;
        break;
    }
}

if (!$isAllowedArtifact) {
    artifact_failure(403, 'This file is not available in the artifact viewer.');
}

$extension = strtolower((string) pathinfo($targetPath, PATHINFO_EXTENSION));
$allowedExtensions = [
    'csv',
    'ipynb',
    'json',
    'jpeg',
    'jpg',
    'md',
    'pdf',
    'png',
    'txt',
    'webp',
];

if (!in_array($extension, $allowedExtensions, true)) {
    artifact_failure(403, 'This file is not available in the artifact viewer.');
}

$mimeMap = [
    'csv' => 'text/csv; charset=utf-8',
    'ipynb' => 'application/json; charset=utf-8',
    'json' => 'application/json; charset=utf-8',
    'jpeg' => 'image/jpeg',
    'jpg' => 'image/jpeg',
    'md' => 'text/markdown; charset=utf-8',
    'pdf' => 'application/pdf',
    'png' => 'image/png',
    'txt' => 'text/plain; charset=utf-8',
    'webp' => 'image/webp',
];

$contentType = $mimeMap[$extension] ?? 'application/octet-stream';
$mode = is_string($_GET['mode'] ?? null) ? strtolower(trim($_GET['mode'])) : '';
$embed = isset($_GET['embed']) && $_GET['embed'] === '1';
$download = isset($_GET['download']) && $_GET['download'] === '1';
$viewerScript = '';
$showRawFileLink = $extension !== 'pdf';
$viewerIntro = 'This view keeps the artifact inside the FrancisBurnet workflow and presents the file in a readable browser page when possible.';

if ($mode === 'view') {
    $rawContent = in_array($extension, ['md', 'ipynb', 'json', 'txt'], true)
        ? (string) file_get_contents($targetPath)
        : '';
    $downloadUrl = 'artifact.php?' . http_build_query([
        'path' => $relativePath,
        'download' => '1',
    ]);
    $inlineUrl = 'artifact.php?' . http_build_query([
        'path' => $relativePath,
    ]);
    $displayTitle = basename($targetPath);
    $renderedBody = '';
    $backUrl = artifact_back_url();

    if ($extension === 'pdf') {
        $renderedBody = '<p><a href="' . htmlspecialchars($inlineUrl, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer">Open original PDF (new tab)</a></p>'
            . '<p>Use the page text below each preview for selectable text. Extracted text may not preserve tables, images, or reading order.</p>'
            . '<div class="pdf-status" id="pdf-status" role="status" aria-atomic="true"></div>'
            . '<div class="pdf-viewer" id="pdf-viewer"></div>';
        $viewerScript = <<<'HTML'
    <script type="module">
        const pdfUrl = __PDF_URL__;
        const statusNode = document.getElementById('pdf-status');
        const viewerNode = document.getElementById('pdf-viewer');

        const render = async () => {
            statusNode.textContent = 'Loading PDF pages...';
            try {
                const pdfjsLib = await import('https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.4.168/pdf.min.mjs');
                pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.4.168/pdf.worker.min.mjs';
                const pdf = await pdfjsLib.getDocument(pdfUrl).promise;
                statusNode.textContent = `Rendering ${pdf.numPages} page(s)...`;

                for (let pageNumber = 1; pageNumber <= pdf.numPages; pageNumber += 1) {
                    const page = await pdf.getPage(pageNumber);
                    const baseViewport = page.getViewport({ scale: 1 });
                    const targetWidth = Math.min(viewerNode.clientWidth || 900, 900);
                    const scale = targetWidth / baseViewport.width;
                    const viewport = page.getViewport({ scale });
                    const canvas = document.createElement('canvas');
                    const context = canvas.getContext('2d');

                    canvas.width = Math.ceil(viewport.width);
                    canvas.height = Math.ceil(viewport.height);
                    canvas.className = 'pdf-canvas';
                    canvas.setAttribute('role', 'img');
                    canvas.setAttribute('aria-label', `Visual preview of PDF page ${pageNumber}`);

                    const pageShell = document.createElement('section');
                    pageShell.className = 'pdf-page';
                    const heading = document.createElement('h2');
                    heading.className = 'h5';
                    heading.textContent = `Page ${pageNumber}`;
                    const textView = document.createElement('details');
                    const summary = document.createElement('summary');
                    summary.textContent = `Page ${pageNumber} text`;
                    const text = document.createElement('pre');
                    const extracted = await page.getTextContent().catch(() => null);
                    const copy = extracted?.items
                        .filter((item) => typeof item.str === 'string')
                        .map((item) => item.str + (item.hasEOL ? '\n' : ' '))
                        .join('').trim();
                    text.textContent = copy || 'No selectable text was available for this page.';
                    textView.append(summary, text);
                    pageShell.append(heading, canvas, textView);
                    viewerNode.appendChild(pageShell);

                    await page.render({ canvasContext: context, viewport }).promise;
                }

                statusNode.textContent = `Rendered ${pdf.numPages} page(s).`;
            } catch (error) {
                console.error(error);
                statusNode.textContent = 'The PDF preview could not load. Open the original PDF using the link above.';
            }
        };

        render();
    </script>
HTML;
        $viewerScript = str_replace(
            '__PDF_URL__',
            json_encode($inlineUrl, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP),
            $viewerScript
        );
    } elseif (in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)) {
        $renderedBody = '<div class="image-frame">'
            . '<img class="artifact-image" src="' . htmlspecialchars($inlineUrl, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($displayTitle, ENT_QUOTES, 'UTF-8') . '">'
            . '</div>';
    } elseif ($extension === 'csv') {
        $handle = fopen($targetPath, 'rb');
        $rows = [];
        $headers = [];
        if ($handle !== false) {
            $headers = fgetcsv($handle, 0, ',', '"', '') ?: [];
            $rowLimit = 40;
            $rowCount = 0;
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false && $rowCount < $rowLimit) {
                $rows[] = $row;
                $rowCount++;
            }
            fclose($handle);
        }

        ob_start();
        ?>
        <div class="table-wrap" role="region" aria-label="CSV data" tabindex="0">
            <table>
                <caption>CSV preview (up to 40 data rows)</caption>
                <thead>
                    <tr>
                        <?php foreach ($headers as $header): ?>
                            <th scope="col"><?php echo htmlspecialchars((string) $header, ENT_QUOTES, 'UTF-8'); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <?php foreach ($row as $value): ?>
                                <td><?php echo htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        $renderedBody = (string) ob_get_clean();
        $viewerScript = <<<'HTML'
    <script>
        const csvPreview = document.querySelector('.table-wrap');
        csvPreview.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
            if (csvPreview.scrollWidth <= csvPreview.clientWidth) return;
            event.preventDefault();
            csvPreview.scrollBy({ left: event.key === 'ArrowRight' ? 80 : -80 });
        });
    </script>
HTML;
    } elseif ($extension === 'md') {
        $lines = preg_split('/\R/', $rawContent) ?: [];
        $renderedBody = artifact_render_markdown_lines($lines);
    } elseif ($extension === 'ipynb') {
        $decoded = json_decode($rawContent, true);
        $renderedBody = is_array($decoded)
            ? artifact_render_notebook($decoded, $rawContent)
            : '<div class="viewer"><pre>' . htmlspecialchars($rawContent, ENT_QUOTES, 'UTF-8') . '</pre></div>';
    } elseif ($extension === 'json') {
        $decoded = json_decode($rawContent, true);
        $prettyJson = $decoded === null ? $rawContent : json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $renderedBody = '<div class="viewer"><pre>' . htmlspecialchars((string) $prettyJson, ENT_QUOTES, 'UTF-8') . '</pre></div>';
    } else {
        $renderedBody = '<div class="viewer"><pre>' . htmlspecialchars($rawContent, ENT_QUOTES, 'UTF-8') . '</pre></div>';
    }

    $headExtras = <<<'HTML'
    <style>
        body.embed-mode {
            margin: 0;
            background: #fff;
        }

        .embed-shell {
            padding: 0;
            margin: 0;
        }

        .artifact-viewer-shell {
            background: #ffffff;
            border: 1px solid #dbe4ee;
            border-radius: 1rem;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.12);
        }

        .artifact-viewer-top {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 1rem;
            align-items: flex-start;
        }

        .artifact-viewer-top > div {
            min-width: 0;
            max-width: 100%;
        }

        .artifact-viewer-top h1 {
            overflow-wrap: anywhere;
        }

        .artifact-breadcrumb {
            margin-bottom: 1rem;
        }

        .artifact-breadcrumb .breadcrumb {
            margin-bottom: 0;
        }

        .artifact-kicker {
            display: inline-block;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #0b3c5d;
            background: #e0f2fe;
            border: 1px solid #93c5fd;
            border-radius: 999px;
            padding: 0.25rem 0.65rem;
        }

        .artifact-path {
            color: #475569;
            word-break: break-all;
        }

        .artifact-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            justify-content: flex-end;
        }

        .rendered {
            margin-top: 1rem;
            background: #fff;
            border: 1px solid #dbe4ee;
            border-radius: 1rem;
            padding: 1rem;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .embed-mode .rendered {
            margin-top: 0;
            padding: 0;
            border: 0;
            border-radius: 0;
            box-shadow: none;
            overflow: visible;
        }

        .rendered h1,
        .rendered h2,
        .rendered h3,
        .rendered h4,
        .rendered h5,
        .rendered h6 {
            margin-top: 0;
            color: #0b3c5d;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        th,
        td {
            border: 1px solid #dbe4ee;
            padding: 0.55rem 0.7rem;
            text-align: left;
            vertical-align: top;
            overflow-wrap: anywhere;
        }

        th {
            background: #f8fafc;
        }

        .table-wrap {
            overflow: auto;
            max-width: 100%;
        }

        .table-wrap:focus-visible,
        .pdf-page summary:focus-visible {
            outline: 3px solid #0b3c5d;
            outline-offset: -3px;
        }

        .pdf-status {
            margin-top: 1rem;
            color: #0b3c5d;
            font-weight: 600;
        }

        .pdf-viewer {
            margin-top: 1rem;
            display: grid;
            gap: 1rem;
            grid-template-columns: minmax(0, 1fr);
        }

        .pdf-page {
            background: #fff;
            border: 1px solid #dbe4ee;
            border-radius: 1rem;
            padding: 0.75rem;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            min-width: 0;
        }

        .pdf-page details {
            margin-top: 0.75rem;
        }

        .pdf-page summary {
            padding: 0.45rem 0;
            color: #0b3c5d;
        }

        .pdf-page pre {
            max-width: 72ch;
            margin-top: 0.5rem;
        }

        .pdf-canvas {
            display: block;
            width: 100%;
            max-width: 900px;
            height: auto;
            margin: 0 auto;
            border-radius: 0.5rem;
            background: #fff;
        }

        .image-frame {
            margin-top: 1rem;
            background: #fff;
            border: 1px solid #dbe4ee;
            border-radius: 1rem;
            padding: 1rem;
        }

        .artifact-image {
            display: block;
            max-width: 100%;
            height: auto;
            margin: 0 auto;
            border-radius: 0.75rem;
            border: 1px solid #dbe4ee;
        }

        .viewer {
            margin-top: 1rem;
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 1rem;
            padding: 1rem;
            overflow: auto;
            border: 1px solid #1e293b;
        }

        pre {
            margin: 0;
            white-space: pre-wrap;
            word-break: break-word;
            font-family: Consolas, "Courier New", monospace;
            font-size: 0.92rem;
            line-height: 1.5;
        }

        .notebook-view {
            display: grid;
            gap: 1rem;
        }

        .notebook-cell {
            border: 1px solid #dbe4ee;
            border-radius: 1rem;
            background: #f8fafc;
            overflow: hidden;
        }

        .notebook-cell__meta {
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            background: #e2e8f0;
            color: #0f172a;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        .notebook-markdown {
            padding: 1rem;
        }

        .notebook-markdown > :last-child {
            margin-bottom: 0;
        }

        .notebook-markdown code,
        .notebook-output code {
            background: #e2e8f0;
            color: #0f172a;
            border-radius: 0.4rem;
            padding: 0.1rem 0.35rem;
        }

        .notebook-code {
            margin-top: 0;
            border-radius: 0;
            border-left: 0;
            border-right: 0;
            border-bottom: 0;
        }

        .notebook-output {
            padding: 1rem;
            background: #fff;
            border-top: 1px solid #dbe4ee;
        }

        .notebook-output__label {
            margin-bottom: 0.5rem;
            color: #0b3c5d;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .notebook-output pre {
            background: #f8fafc;
            color: #0f172a;
            border: 1px solid #dbe4ee;
            border-radius: 0.75rem;
            padding: 0.85rem;
        }

        @media (max-width: 768px) {
            .artifact-actions {
                justify-content: flex-start;
            }
        }
    </style>
HTML;
    $pageScripts = $viewerScript;

    if ($embed) {
        header('Content-Type: text/html; charset=utf-8');
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($displayTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="robots" content="noindex, nofollow">
    <?php echo $headExtras; ?>
</head>
<body class="embed-mode">
    <main class="embed-shell">
        <h1><?php echo htmlspecialchars($displayTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
        <div class="rendered">
            <?php echo $renderedBody; ?>
        </div>
    </main>
    <?php echo $pageScripts; ?>
</body>
</html>
        <?php
        exit;
    }

    require_once __DIR__ . '/../includes/config.php';
    $currentPage = 'Incremental Capstone';
    $pageTitle = $displayTitle . ' | Artifact Viewer';
    $pageRobots = 'noindex, nofollow';
    $backContext = artifact_back_context($backUrl, $capstoneProjects, $publishedProjects, $navItems);
    $backLabel = 'Back to ' . $backContext['label'];
    $breadcrumbs = [
        ['label' => 'Incremental Capstone', 'href' => 'incremental-capstone.php'],
    ];
    if (($backContext['href'] ?? '') !== 'incremental-capstone.php' && ($backContext['isCapstone'] ?? false)) {
        $breadcrumbs[] = [
            'label' => (string) $backContext['label'],
            'href' => (string) $backContext['href'],
        ];
    }
    $breadcrumbs[] = ['label' => 'Artifact Viewer', 'href' => ''];
    header('Content-Type: text/html; charset=utf-8');
    require_once __DIR__ . '/../includes/header.php';
    require_once __DIR__ . '/../includes/nav.php';
    ?>
<main id="main-content" class="container py-5" tabindex="-1">
    <section class="content-card p-4 p-lg-5 artifact-viewer-shell">
        <nav class="artifact-breadcrumb" aria-label="breadcrumb">
            <ol class="breadcrumb">
                <?php foreach ($breadcrumbs as $breadcrumb): ?>
                    <?php if (($breadcrumb['href'] ?? '') !== ''): ?>
                        <li class="breadcrumb-item"><a href="<?php echo htmlspecialchars((string) $breadcrumb['href'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $breadcrumb['label'], ENT_QUOTES, 'UTF-8'); ?></a></li>
                    <?php else: ?>
                        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars((string) $breadcrumb['label'], ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ol>
        </nav>
        <div class="artifact-viewer-top">
            <div>
                <span class="artifact-kicker mb-2">Artifact Viewer</span>
                <h1 class="section-title h2 mt-3 mb-2"><?php echo htmlspecialchars($displayTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
                <p class="artifact-path mb-0"><?php echo htmlspecialchars($relativePath, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <div class="artifact-actions">
                <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars($backContext['href'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8'); ?></a>
                <a class="btn btn-primary" href="<?php echo htmlspecialchars($downloadUrl, ENT_QUOTES, 'UTF-8'); ?>">Download Original File</a>
                <?php if ($showRawFileLink): ?>
                    <a class="btn btn-outline-secondary" href="<?php echo htmlspecialchars($inlineUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Open Raw File</a>
                <?php endif; ?>
            </div>
        </div>
        <p class="mt-4 mb-0"><?php echo htmlspecialchars($viewerIntro, ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="rendered">
            <?php echo $renderedBody; ?>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php
    exit;
}

$disposition = $download ? 'attachment' : 'inline';

header('Content-Type: ' . $contentType);
header('Content-Length: ' . (string) filesize($targetPath));
if ($download) {
    header('Content-Disposition: ' . $disposition . '; filename="' . basename($targetPath) . '"');
}
header('X-Content-Type-Options: nosniff');

readfile($targetPath);
exit;
