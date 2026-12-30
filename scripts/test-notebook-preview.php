<?php

declare(strict_types=1);

require_once __DIR__ . '/../web/includes/notebook-preview.php';

function verify(bool $condition, string $description): void
{
    if (!$condition) {
        throw new RuntimeException($description);
    }
}

$table = '<table class="dataframe" onclick="unexpected()"><thead><tr><th></th><th>Visits</th></tr></thead>'
    . '<tbody><tr><th>West</th><td><img src="https://example.invalid/" onerror="unexpected()">'
    . '<a href="javascript:unexpected()">7</a> &amp; &lt;9</td></tr></tbody></table>';

$safe = notebook_dataframe($table, 'Cell 2, output 1') ?? '';
verify(str_contains($safe, '<th scope="col">Visits</th>'), 'Column header was not preserved');
verify(str_contains($safe, '<th scope="row">West</th>'), 'Row header was not preserved');
verify(str_contains($safe, '<td>7 &amp; &lt;9</td>'), 'Cell text was not preserved and escaped');
verify(!preg_match('/unexpected|example\.invalid|<img|<a\b/', $safe), 'Original HTML leaked into the preview');
verify(notebook_dataframe(str_replace('<th>Visits', '<th colspan="2">Visits', $table), 'Complex') === null, 'Unsupported spans were accepted');
verify(notebook_dataframe(str_replace('dataframe', 'unsupported', $table), 'Other') === null, 'Non-dataframe output was accepted');
$levels = str_replace('</thead>', '<tr><th>Region</th><th>Count</th></tr></thead>', $table);
$rectangular = notebook_dataframe($levels, 'Pivot') ?? '';
verify(str_contains($rectangular, 'scope="col">Visits / Count') && str_contains($rectangular, 'scope="col">Region'), 'Rectangular heading levels were not preserved');

$rows = str_repeat('<tr><td>0</td><td>1</td></tr>', 42);
$manyRows = preg_replace('/<tbody>.*<\/tbody>/', '<tbody>' . $rows . '</tbody>', $table);
$limited = notebook_dataframe($manyRows, 'Saved table') ?? '';
verify(substr_count($limited, '<tr>') === 41 && str_contains($limited, 'first 40 saved rows'), 'Row limit was not applied and announced');

$output = notebook_render_output([
    'data' => ['text/html' => '<script>unexpected()</script>', 'text/plain' => ['<hello>', ' world']],
], 'Fallback', true);
verify($output === '<pre>&lt;hello&gt; world</pre>', 'Unsupported HTML did not fall back to saved text');
verify(notebook_render_output(['output_type' => 'error', 'ename' => 'Example', 'evalue' => 'message'], 'Error', true)
    === '<pre>Example: message</pre>', 'Saved error was not rendered');

$notebook = json_encode(['cells' => [
    ['cell_type' => 'markdown', 'source' => "# First\nSecond line"],
    ['cell_type' => 'code', 'source' => 'print("<tag>")'],
    ['cell_type' => 'markdown', 'source' => ["## Next\n", "Last line"]],
]]);
$rendered = notebook_render_preview($notebook, static function (array $lines): string {
    return notebook_escape(implode(' | ', $lines));
}, 1, true);
verify(str_contains($rendered, '# First | Second line') && str_contains($rendered, '## Next | Last line'), 'Notebook source forms did not match');
verify(str_contains($rendered, 'href="#notebook-cell-3"') && str_contains($rendered, 'id="notebook-cell-3" tabindex="-1"'), 'Outline target is missing');
verify(str_contains($rendered, 'print(&quot;&lt;tag&gt;&quot;)'), 'Code cell text was not escaped');
verify(str_contains(notebook_render_preview('invalid JSON', static fn(): string => '', 1), 'No notebook cells'), 'Malformed notebook fallback is missing');

echo "PASS notebook output escaping, table semantics and limits, source forms, and outline\n";
