<?php

declare(strict_types=1);

function notebook_escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function notebook_text(mixed $value): string
{
    if (is_string($value)) {
        return $value;
    }
    if (is_array($value)) {
        return implode('', array_filter($value, 'is_string'));
    }
    return '';
}

function notebook_dataframe(string $html, string $label): ?string
{
    if ($html === '' || strlen($html) > 512_000 || !class_exists(DOMDocument::class)) {
        return null;
    }

    // Parse the saved data only. Never return notebook-authored markup or attributes.
    $document = new DOMDocument();
    if (!$document->loadHTML('<meta charset="utf-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
        return null;
    }
    $xpath = new DOMXPath($document);
    $tables = $xpath->query('//table');
    if ($tables->length !== 1) {
        return null;
    }
    $table = $tables->item(0);
    if (!in_array('dataframe', preg_split('/\s+/', $table->getAttribute('class')), true)) {
        return null;
    }

    $head = $xpath->query('./thead/tr', $table);
    $rows = $xpath->query('./tbody/tr', $table);
    if (!$head->length || !$rows->length || $xpath->query('.//*[@rowspan or @colspan]', $table)->length) {
        return null;
    }
    $columnCount = $xpath->query('./th | ./td', $head->item(0))->length;
    if (!$columnCount || $columnCount > 100) {
        return null;
    }

    // Flatten rectangular Pandas headings so each column has one explicit label.
    $columns = array_fill(0, $columnCount, []);
    foreach ($head as $headerRow) {
        $headCells = $xpath->query('./th | ./td', $headerRow);
        if ($headCells->length !== $columnCount) {
            return null;
        }
        foreach ($headCells as $i => $cell) {
            $value = trim($cell->textContent);
            if ($value !== '' && !in_array($value, $columns[$i], true)) {
                $columns[$i][] = $value;
            }
        }
    }

    $rowLimit = 40;
    $body = [];
    foreach ($rows as $i => $row) {
        if ($i >= $rowLimit) {
            break;
        }
        $cells = $xpath->query('./th | ./td', $row);
        if ($cells->length !== $columnCount) {
            return null;
        }
        $line = '<tr>';
        $isRowHeader = true;
        foreach ($cells as $cell) {
            $isRowHeader = $isRowHeader && $cell->nodeName === 'th';
            $tag = $isRowHeader ? 'th' : 'td';
            $line .= ($isRowHeader ? '<th scope="row">' : '<td>') . notebook_escape(trim($cell->textContent)) . "</$tag>";
        }
        $body[] = $line . '</tr>';
    }

    $headHtml = '';
    foreach ($columns as $column) {
        $value = implode(' / ', $column);
        $headHtml .= $value === '' ? '<td></td>' : '<th scope="col">' . notebook_escape($value) . '</th>';
    }
    $caption = notebook_escape($label);
    if ($rows->length > $rowLimit) {
        $caption .= ' (first ' . $rowLimit . ' saved rows)';
    }
    return '<div class="notebook-table" role="region" aria-label="' . $caption . '" tabindex="0">'
        . '<table><caption>' . $caption . '</caption><thead><tr>' . $headHtml . '</tr></thead><tbody>'
        . implode('', $body) . '</tbody></table></div>';
}

function notebook_render_output(array $output, string $label, bool $includeTables): string
{
    $data = is_array($output['data'] ?? null) ? $output['data'] : [];
    $table = $includeTables ? notebook_dataframe(notebook_text($data['text/html'] ?? null), $label) : null;
    if ($table !== null) {
        return $table;
    }
    $text = notebook_text($output['text'] ?? $data['text/plain'] ?? $data['text/markdown'] ?? null);
    if ($text === '' && ($output['output_type'] ?? '') === 'error') {
        $text = trim(notebook_text($output['ename'] ?? null) . ': ' . notebook_text($output['evalue'] ?? null), ': ');
    }
    $rendered = $text === '' ? '' : '<pre>' . notebook_escape($text) . '</pre>';
    if (isset($data['image/png']) || isset($data['image/jpeg']) || isset($data['image/svg+xml'])) {
        $rendered .= '<p class="notebook-output-note">Image output is not shown here. See the project artifacts or original notebook.</p>';
    }
    return $rendered;
}

function notebook_render_preview(string $raw, callable $renderMarkdown, int $headingOffset, bool $showContents = false): string
{
    $decoded = json_decode($raw, true);
    $cells = $decoded['cells'] ?? null;
    if (!is_array($cells) || $cells === []) {
        return '<p>No notebook cells could be read. Review the original file for details.</p>';
    }

    $outline = [];
    if ($showContents) {
        foreach (array_values($cells) as $index => $cell) {
            if (!is_array($cell) || ($cell['cell_type'] ?? '') !== 'markdown') {
                continue;
            }
            // Take the opening heading, not headings inside code examples later in a cell.
            if (preg_match('/\A\s*#{1,6}[ \t]+([^\r\n]+)/', notebook_text($cell['source'] ?? null), $match)) {
                $outline[$index + 1] = trim(str_replace('`', '', $match[1]));
            }
        }
    }

    ob_start();
    ?>
    <?php if (count($outline) > 1): ?>
        <nav class="notebook-outline" aria-label="Notebook sections">
            <details>
                <summary>Notebook sections</summary>
                <ol>
                    <?php foreach ($outline as $number => $heading): ?>
                        <li value="<?php echo $number; ?>"><a href="#notebook-cell-<?php echo $number; ?>"><?php echo notebook_escape($heading); ?></a></li>
                    <?php endforeach; ?>
                </ol>
            </details>
        </nav>
    <?php endif; ?>
    <div class="notebook-view">
        <?php foreach (array_values($cells) as $index => $cell): ?>
            <?php
            if (!is_array($cell)) {
                continue;
            }
            $number = $index + 1;
            $type = in_array($cell['cell_type'] ?? '', ['markdown', 'code', 'raw'], true) ? $cell['cell_type'] : 'raw';
            $language = notebook_text($cell['metadata']['language'] ?? $decoded['metadata']['language_info']['name'] ?? 'python');
            $source = notebook_text($cell['source'] ?? null);
            $outputs = [];
            foreach (is_array($cell['outputs'] ?? null) ? array_values($cell['outputs']) : [] as $position => $output) {
                if (is_array($output)) {
                    $outputs[] = notebook_render_output($output, 'Cell ' . $number . ', output ' . ($position + 1), $showContents);
                }
            }
            $outputHtml = implode('', $outputs);
            ?>
            <div class="notebook-cell notebook-cell--<?php echo $type; ?>"<?php if (isset($outline[$number])): ?> id="notebook-cell-<?php echo $number; ?>" tabindex="-1"<?php endif; ?>>
                <div class="notebook-cell__meta">
                    Cell <?php echo $number; ?>
                    <span><?php echo ucfirst($type); ?><?php if ($type === 'code' && $language !== ''): ?> &middot; <?php echo notebook_escape($language); ?><?php endif; ?></span>
                </div>
                <?php if ($type === 'markdown'): ?>
                    <div class="notebook-markdown"><?php echo $renderMarkdown(preg_split('/\R/', $source) ?: [], $headingOffset); ?></div>
                <?php else: ?>
                    <div class="viewer notebook-code"><pre><?php echo notebook_escape($source); ?></pre></div>
                    <?php if ($outputHtml !== ''): ?>
                        <div class="notebook-output">
                            <div class="notebook-output__label">Saved output</div>
                            <?php echo $outputHtml; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php

    return (string) ob_get_clean();
}
