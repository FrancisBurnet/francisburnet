<nav class="capstone-outline border-bottom pb-3 mb-4" aria-label="On this page">
    <ul class="list-unstyled d-flex flex-wrap align-items-center gap-2 gap-md-3 mb-0" role="list">
        <?php $outlinePdfPath = $outlinePdfPath ?? $projectPdfPath ?? null; ?>
        <?php if ($outlinePdfPath !== null && project_artifact_exists($outlinePdfPath)): ?>
            <li><a href="#project-directions">Project PDF</a></li>
        <?php endif; ?>
        <li><a href="#requirements-walkthrough">Walkthrough</a></li>
        <li><a href="#data-artifact-links">Data and files</a></li>
        <li><a href="#notebook-evidence">Notebook</a></li>
        <li><a href="#outputs-and-results">Results</a></li>
    </ul>
</nav>
