<?php

declare(strict_types=1);

require_once __DIR__ . '/../artifact-helpers.php';

$capstoneRoot = 'Incremental Capstones/Applied Data Science with Python/Capstone 1';
$artifactSectionReturnPath = anchored_return_path('data-artifact-links');
$colabVerificationConfig = $colabVerificationConfig ?? [];
$colabConfig = $colabVerificationConfig['capstone-1'] ?? [];
$verificationNotebookPath = $capstoneRoot . '/capstone_1_colab_verification.ipynb';
$verificationNotebookViewUrl = project_artifact_url($verificationNotebookPath, true);
$originalNotebookPath = $capstoneRoot . '/capstone_1.ipynb';
$originalDatasetPath = $capstoneRoot . '/NSMES1988.csv';
$cleanedDatasetPath = $capstoneRoot . '/outputs/NSMES1988new.csv';
$jsonExportPath = $capstoneRoot . '/outputs/NSMES1988.json';
$infographicPath = $capstoneRoot . '/infographic_capstone_1.png';
$publicDatasetRepoNote = 'I can also publish a lightweight public dataset mirror under the FrancisBurnet account when that makes the Colab workflow cleaner, while the live site continues to host the project artifacts.';
$colabLaunchReady = !empty($colabConfig['launchUrl']);
$verificationNotebookAvailable = project_artifact_exists($verificationNotebookPath);
$verificationNotebookPreviewUrl = $verificationNotebookViewUrl;
if ($verificationNotebookAvailable) {
    $verificationNotebookVersion = filemtime(project_artifact_fs_path($verificationNotebookPath));
    if ($verificationNotebookVersion !== false) {
        $verificationNotebookPreviewUrl .= '&v=' . rawurlencode((string) $verificationNotebookVersion);
    }
}
$verificationNotebookEmbedUrl = $verificationNotebookPreviewUrl . '&embed=1';
$verificationNotebookHtml = project_render_notebook_html($verificationNotebookPath);
$verificationFlow = [
    'Notebook preview and launch link.',
    'Dataset, JSON export, and cleaned CSV output.',
    'Project file links for review.',
    'Capstone 1 notebook workspace.',
];
$verificationInputs = [
    [
        'label' => 'Live Dataset URL',
        'url' => project_artifact_absolute_url($originalDatasetPath, false, true),
        'note' => 'Primary dataset link served from the live site.',
    ],
    [
        'label' => 'Original Notebook Download URL',
        'url' => project_artifact_absolute_url($originalNotebookPath, false, true),
        'note' => 'Original notebook file as served by the live site.',
    ],
    [
        'label' => 'Colab Notebook URL',
        'url' => project_artifact_absolute_url($verificationNotebookPath, false, true),
        'note' => 'Colab notebook published with Capstone 1.',
    ],
    [
        'label' => 'Cleaned CSV Output URL',
        'url' => project_artifact_absolute_url($cleanedDatasetPath, false, true),
        'note' => 'Cleaned CSV output published with the project.',
    ],
    [
        'label' => 'JSON Output URL',
        'url' => project_artifact_absolute_url($jsonExportPath, false, true),
        'note' => 'JSON export published with the project.',
    ],
];

if (!empty($colabConfig['publicDatasetMirrorUrl'])) {
    $verificationInputs[] = [
        'label' => 'Public Dataset Mirror URL',
        'url' => $colabConfig['publicDatasetMirrorUrl'],
        'note' => 'Optional public-repo dataset mirror when I want a lightweight dataset repository.',
    ];
}

$screenshotArtifacts = project_collect_screenshot_artifacts($capstoneRoot);
$screenshotsAvailable = $screenshotArtifacts !== [];
$screenshotManifestPath = project_screenshot_manifest_path($capstoneRoot);
$plotArtifacts = project_collect_relative_paths($capstoneRoot . '/outputs/plots', ['*.png', '*.jpg', '*.jpeg', '*.webp', '*.gif', '*.svg']);
$plotsAvailable = $plotArtifacts !== [];
$infographicAvailable = project_artifact_exists($infographicPath);

$heroImagePath = 'assets/images/hero-capstone-default.png';
$heroEyebrow = 'Applied Data Science';
$heroTitle = 'Capstone 1';
$heroSubtitle = 'Data loading, profiling, cleanup recommendations, JSON export, and the first handoff dataset for the NSMES healthcare analysis series.';
$heroImageAlt = 'Modern AI engineering workspace hero image for Capstone 1';
require __DIR__ . '/../page-hero.php';
$outlinePdfPath = $capstoneRoot . '/Capstone_Session_1.pdf';
require __DIR__ . '/page-outline.php';

$assetLinks = [
    [
        'label' => 'Original Project PDF',
        'summary' => 'View the copied project directions PDF used as the source requirement document.',
        'viewHref' => project_artifact_url($capstoneRoot . '/Capstone_Session_1.pdf', true, false, $artifactSectionReturnPath),
        'downloadHref' => project_artifact_url($capstoneRoot . '/Capstone_Session_1.pdf', false, true),
    ],
    [
        'label' => 'Notebook Evidence',
        'summary' => 'Open the original Capstone 1 notebook in a browser-friendly viewer page.',
        'viewHref' => project_artifact_url($capstoneRoot . '/capstone_1.ipynb', true, false, $artifactSectionReturnPath),
        'downloadHref' => project_artifact_url($capstoneRoot . '/capstone_1.ipynb', false, true),
    ],
    [
        'label' => 'Requirements Checklist',
        'summary' => 'Open the Capstone 1 requirements file created for the website workflow.',
        'viewHref' => project_artifact_url($capstoneRoot . '/requirements/capstone_1_requirements.md', true, false, $artifactSectionReturnPath),
        'downloadHref' => project_artifact_url($capstoneRoot . '/requirements/capstone_1_requirements.md', false, true),
    ],
    [
        'label' => 'Original CSV Dataset',
        'summary' => 'Open the original source file `NSMES1988.csv` in a browser-friendly viewer page.',
        'viewHref' => project_artifact_url($capstoneRoot . '/NSMES1988.csv', true, false, $artifactSectionReturnPath),
        'downloadHref' => project_artifact_url($capstoneRoot . '/NSMES1988.csv', false, true),
    ],
    [
        'label' => 'JSON Export',
        'summary' => 'View the `NSMES1988.json` artifact produced by the notebook.',
        'viewHref' => project_artifact_url($capstoneRoot . '/outputs/NSMES1988.json', true, false, $artifactSectionReturnPath),
        'downloadHref' => project_artifact_url($capstoneRoot . '/outputs/NSMES1988.json', false, true),
    ],
    [
        'label' => 'Cleaned CSV Handoff',
        'summary' => 'Open the cleaned `NSMES1988new.csv` handoff file in a browser-friendly viewer page.',
        'viewHref' => project_artifact_url($capstoneRoot . '/outputs/NSMES1988new.csv', true, false, $artifactSectionReturnPath),
        'downloadHref' => project_artifact_url($capstoneRoot . '/outputs/NSMES1988new.csv', false, true),
    ],
];

if ($infographicAvailable) {
    $assetLinks[] = [
        'label' => 'Project Infographic',
        'summary' => 'Open the Capstone 1 infographic that summarizes the workflow, dataset, and outputs.',
        'viewHref' => project_artifact_url($infographicPath, true, false, $artifactSectionReturnPath),
        'downloadHref' => project_artifact_url($infographicPath, false, true),
    ];
}

if ($screenshotsAvailable) {
    foreach ($screenshotArtifacts as $index => $screenshotArtifact) {
        $assetLinks[] = [
            'label' => 'Screenshot Evidence ' . ($index + 1),
            'summary' => 'Open staged screenshot evidence image ' . ($index + 1) . ' for Capstone 1.',
            'viewHref' => project_artifact_url($screenshotArtifact, true, false, $artifactSectionReturnPath),
            'downloadHref' => project_artifact_url($screenshotArtifact, false, true),
        ];
    }
} elseif ($screenshotManifestPath !== null) {
    $assetLinks[] = [
        'label' => 'Screenshot Manifest',
        'summary' => 'Open the staged manifest describing the screenshot evidence that still needs to be added for Capstone 1.',
        'viewHref' => project_artifact_url($screenshotManifestPath, true, false, $artifactSectionReturnPath),
        'downloadHref' => project_artifact_url($screenshotManifestPath, false, true),
    ];
}

if (project_artifact_exists($verificationNotebookPath)) {
    $assetLinks[] = [
        'label' => 'Colab Notebook',
        'summary' => 'Open or download the Colab-ready notebook for Capstone 1.',
        'viewHref' => project_artifact_url($verificationNotebookPath, true, false, $artifactSectionReturnPath),
        'downloadHref' => project_artifact_url($verificationNotebookPath, false, true),
    ];
}

$requirements = [
    ['id' => '1a', 'text' => 'Import relevant Python libraries necessary for Python programming and Numpy for numerical operations.', 'section' => 'PDF p.15 / Notebook 1a', 'evidence' => 'The rebuilt notebook imports `io`, `json`, `numpy`, `pandas`, `matplotlib.pyplot`, and `display` before the data steps begin.'],
    ['id' => '1b', 'text' => 'Import the CSV file `NSMES1988.csv` into a dataframe.', 'section' => 'Notebook C?-T2', 'evidence' => 'Notebook loads `NSMES1988.csv` with `pd.read_csv(...)` and previews the dataframe.'],
    ['id' => '1c', 'text' => 'Inspect the dataset and report rows, columns, and data types.', 'section' => 'Notebook C1-T4', 'evidence' => 'Notebook reports shape, columns, `info()`, descriptive statistics, and a head preview.'],
    ['id' => '1d', 'text' => 'Find out if the data is clean or if the data has missing values.', 'section' => 'Notebook C1-T5', 'evidence' => 'Notebook computes missing-value counts and percentages for every column.'],
    ['id' => '1e', 'text' => 'Comment on the data types, their values and range, specifically on `age` and `income` columns.', 'section' => 'Notebook C1-T6', 'evidence' => 'Notebook documents dtype, range, and age encoding notes for `age` and `income`.'],
    ['id' => '1f', 'text' => 'Export the data to JSON as `NSMES1988.json` and view and enter your comments.', 'section' => 'Notebook C1-T7', 'evidence' => 'Notebook exports JSON and previews a snippet for format comments.'],
    ['id' => '1g', 'text' => 'Perform memory information on the data and recommend what non-default data types would optimize dataframe memory settings.', 'section' => 'Notebook C1-T8', 'evidence' => 'Notebook measures memory usage and recommends category conversion candidates.'],
    ['id' => '1h', 'text' => 'Recommend what changes should be made on the dataframe before attempting a detailed data analysis.', 'section' => 'Notebook C1-T9', 'evidence' => 'Notebook recommends dropping the index-like `Unnamed: 0` column before downstream analysis.'],
    ['id' => '1i', 'text' => 'Export the dataframe as a new CSV file `NSMES1988new.csv` and store it locally for other assignments.', 'section' => 'Notebook C1-T9', 'evidence' => 'Notebook exports the cleaned dataframe to `outputs/NSMES1988new.csv`.'],
    ['id' => '1j', 'text' => 'Write a short report on the visual observations of the data.', 'section' => 'Notebook 1j / PDF p.16', 'evidence' => 'The rebuilt notebook now generates a two-panel visual summary, saves `capstone_1_visual_observations.png`, and prints a short observations report beneath the charts.'],
];

$walkthrough = [
    [
        'id' => '1a',
        'title' => 'Library Imports Required by the PDF',
        'notebookSection' => '1a',
        'requirement' => 'Import relevant Python libraries necessary for Python programming and Numpy for numerical operations.',
        'summary' => 'The rebuilt notebook starts with a dedicated import cell that loads the core analysis and plotting libraries used throughout the capstone workflow.',
        'results' => [
            'The notebook now imports `numpy` explicitly, which satisfies the PDF wording for numerical operations.',
            'The import cell also loads `pandas`, `matplotlib.pyplot`, `io`, `json`, and `display` for the later steps.',
            'This requirement is now backed by a dedicated notebook step instead of inferred from partial notebook fragments.',
        ],
        'code' => <<<'PY'
import io
import json
import numpy as np
import pandas as pd
import matplotlib.pyplot as plt
from IPython.display import display
PY,
    ],
    [
        'id' => '1b',
        'title' => 'Load the Source CSV into a Dataframe',
        'notebookSection' => 'C?-T2',
        'requirement' => 'Import the CSV file `NSMES1988.csv` into a dataframe.',
        'summary' => 'The notebook loads the required CSV file and confirms the dataframe shape.',
        'results' => [
            'The dataset is loaded from the expected default filename: `NSMES1988.csv`.',
            'The notebook confirms shape immediately after loading: `(4406, 19)`.',
            'A head preview is displayed as initial evidence that the dataframe loaded successfully.',
        ],
        'code' => <<<'PY'
dataset_path = DATASET_PATH
df = pd.read_csv(dataset_path)

print("Loaded:", dataset_path)
print("Shape:", df.shape)
display(df.head())
PY,
    ],
    [
        'id' => '1c',
        'title' => 'Inspection and Basic Profiling',
        'notebookSection' => 'C1-T4',
        'requirement' => 'Inspect the data and report details such as rows, columns, and data types.',
        'summary' => 'The notebook profiles the dataset with `shape`, `columns`, `info`, numeric `describe()`, and a head preview before any transformation.',
        'results' => [
            '`df.shape = (4406, 19)`.',
            '11 numeric columns and 8 non-numeric columns were identified.',
            '`Unnamed: 0` is visible during inspection and is later treated as index-like cleanup work.',
        ],
        'code' => <<<'PY'
# Inspection
print("Shape:", df.shape)
print("\nColumns:")
print(df.columns.tolist())

print("\nInfo:")
df.info()

print("\nDescribe (numeric):")
display(df.describe())

print("\nHead:")
display(df.head())
PY,
    ],
    [
        'id' => '1d',
        'title' => 'Missing Values and Cleanliness Check',
        'notebookSection' => 'C1-T5',
        'requirement' => 'Find out if the data is clean or if the data has missing values.',
        'summary' => 'Missing-value counts and percentages were computed for every field to verify whether any treatment was required before export.',
        'results' => [
            'All copied columns returned `0` missing values.',
            'No missing-value treatment was required before continuing to export tasks.',
            'The cleanliness check is now mapped directly to the PDF bullet instead of being inferred from the workflow prompt.',
        ],
        'code' => <<<'PY'
# Missing values
na_counts = df.isna().sum().sort_values(ascending=False)
na_pct = (df.isna().mean() * 100).round(2)
missing_summary = pd.DataFrame({"missing_count": na_counts, "missing_pct": na_pct})
display(missing_summary[missing_summary["missing_count"] > 0] if (missing_summary["missing_count"] > 0).any() else missing_summary.head())
PY,
    ],
    [
        'id' => '1e',
        'title' => 'Age and Income Interpretation',
        'notebookSection' => 'C1-T6',
        'requirement' => 'Comment on the data types, their values and range, specifically on `age` and `income` columns.',
        'summary' => 'The page preserves the notebook interpretation that age is stored as years divided by 10 and verifies the ranges for both `age` and `income`.',
        'results' => [
            '`age` uses `float64` with a range of `6.6` to `10.9`.',
            '`income` uses `float64` with a range of `-1.0125` to `54.8351`.',
            'Example interpretation preserved from the project notes: `age = 6.9` corresponds to 69 years.',
        ],
        'code' => <<<'PY'
# Age + income notes
for col in ["age", "income"]:
    if col in df.columns:
        print(f"\n{col} dtype:", df[col].dtype)
        print(df[col].describe())
    else:
        print(f"Column not found: {col}")
PY,
    ],
    [
        'id' => '1f',
        'title' => 'JSON Export and Format Comment',
        'notebookSection' => 'C1-T7',
        'requirement' => 'Export the data to JSON as `NSMES1988.json` and view and enter your comments.',
        'summary' => 'The notebook exported the full dataframe using `records` orientation and previewed a snippet to confirm the row-wise object structure.',
        'results' => [
            'Artifact saved as `outputs/NSMES1988.json`.',
            'The JSON is row-oriented and suitable for downstream systems that expect one object per record.',
        ],
        'code' => <<<'PY'
# Export JSON
json_path = BASE_DIR / "outputs" / "NSMES1988.json"
json_path.parent.mkdir(parents=True, exist_ok=True)

df.to_json(json_path, orient="records")
print("Saved:", json_path)

# Preview first ~500 chars
with open(json_path, "r", encoding="utf-8") as f:
    snippet = f.read(500)
print("\nJSON snippet (first 500 chars):\n", snippet)
PY,
    ],
    [
        'id' => '1g',
        'title' => 'Memory Usage and Dtype Recommendations',
        'notebookSection' => 'C1-T8',
        'requirement' => 'Perform memory information on the data and recommend what non-default data types would optimize dataframe memory settings.',
        'summary' => 'The notebook measures total dataframe memory and identifies category-conversion candidates.',
        'results' => [
            'Total memory usage: `2,263,919` bytes (`2.159 MB`).',
            'Recommended category columns: `health`, `adl`, `region`, `gender`, `married`, `employed`, `insurance`, `medicaid`.',
        ],
        'code' => <<<'PY'
# Memory usage
mem = df.memory_usage(deep=True).sum()
print("Total memory (bytes):", mem)
print("Total memory (MB):", round(mem / (1024**2), 3))
candidate_category = [c for c in ["health","adl","region","gender","married","employed","insurance","medicaid"] if c in df.columns]
print("Recommended category columns:", candidate_category)
PY,
    ],
    [
        'id' => '1h',
        'title' => 'Recommended Dataframe Changes Before Detailed Analysis',
        'notebookSection' => 'C1-T9',
        'requirement' => 'Recommend what changes should be made on the dataframe before attempting a detailed data analysis.',
        'summary' => 'The notebook recommends removing the index-like `Unnamed: 0` column before deeper analysis.',
        'results' => [
            'Recommended cleanup: drop `Unnamed: 0` before detailed analysis.',
            'The recommendation is separated here because the PDF states it as its own bullet before the final CSV export.',
            'The same cleanup step is reused in the cleaned CSV handoff export.',
        ],
        'code' => <<<'PY'
df_clean = df.copy()

if "Unnamed: 0" in df_clean.columns:
    df_clean = df_clean.drop(columns=["Unnamed: 0"])
    print("Dropped column: Unnamed: 0")
PY,
    ],
    [
        'id' => '1i',
        'title' => 'Cleaned CSV Handoff Export',
        'notebookSection' => 'C1-T9',
        'requirement' => 'Export the dataframe as a new CSV file `NSMES1988new.csv` and store it locally for other assignments.',
        'summary' => 'After the recommended cleanup is applied, the notebook saves the cleaned handoff file for later capstone work.',
        'results' => [
            'Artifact saved as `outputs/NSMES1988new.csv`.',
            'Resulting shape: `(4406, 18)`.',
            'The exported file is the cleaned handoff used for the next assignment stage.',
        ],
        'code' => <<<'PY'
out_csv = BASE_DIR / "outputs" / "NSMES1988new.csv"
out_csv.parent.mkdir(parents=True, exist_ok=True)

df_clean.to_csv(out_csv, index=False)
print("Saved:", out_csv)
print("Shape:", df_clean.shape)
PY,
    ],
    [
        'id' => '1j',
        'title' => 'Short Report on Visual Observations',
        'notebookSection' => '1j',
        'requirement' => 'Write a short report on the visual observations of the data.',
        'summary' => 'The rebuilt notebook closes with a dedicated visual-observations step that plots the data, saves the figure, and prints a short written report from the same working dataframe.',
        'results' => [
            'The notebook generates a two-panel figure covering health-category counts and the income distribution.',
            'The chart is saved as `outputs/capstone_1_visual_observations.png` during notebook execution.',
            'A short observations report is printed immediately after the figure so the PDF requirement is satisfied in the same step.',
        ],
        'code' => <<<'PY'
fig, axes = plt.subplots(1, 2, figsize=(14, 5))

df['health'].value_counts(dropna=False).plot(kind='bar', ax=axes[0], color='#328cc1')
df['income'].plot(kind='hist', bins=20, ax=axes[1], color='#d9b310')

visual_report_path = OUTPUT_DIR / 'capstone_1_visual_observations.png'
fig.savefig(visual_report_path, bbox_inches='tight')

print('Saved visual observations figure to:', visual_report_path)
print('- The most common health category in the dataset is average.')
print('- The income distribution is right-skewed with fewer high-income observations.')
PY,
    ],
];
?>
<section class="content-card p-4 p-lg-5 mb-4">
    <div class="d-flex flex-column flex-lg-row justify-content-between gap-4">
        <div>
            <span class="hero-chip mb-3">Applied Data Science</span>
            <h2 class="section-title">Capstone 1: Data Import and Cleaning</h2>
            <p class="mb-3">Capstone 1 covers data import, inspection, data quality review, JSON export, memory review, and cleaned CSV export.</p>
            <p class="mb-0"><strong>Mapped source folder:</strong> <?php echo htmlspecialchars($capstoneRoot, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="artifact-card p-3">
            <span class="artifact-label mb-2">Quick Facts</span>
            <ul class="mb-0 ps-3">
                <li>Dataset: <code>NSMES1988.csv</code></li>
                <li>Notebook workflow: <code>1a</code> through <code>1j</code> in PDF order</li>
                <li>Primary exports: <code>NSMES1988.json</code>, <code>NSMES1988new.csv</code></li>
                <li>Current execution mode: artifact-backed presentation with no live rerun yet</li>
            </ul>
        </div>
    </div>
</section>

<?php if ($infographicAvailable): ?>
    <?php echo project_render_infographic_section(
        $infographicPath,
        'Capstone 1 Infographic',
        'This infographic gives a quick visual overview of the first healthcare-data capstone before the page moves into the full requirement-by-requirement walkthrough.',
        $artifactSectionReturnPath
    ); ?>
<?php endif; ?>

<?php echo project_render_embedded_pdf_section($outlinePdfPath); ?>

<section class="content-card p-4 p-lg-5 mb-4">
    <h2 class="section-title">Requirement Checklist</h2>
    <p>The checklist below follows the PDF task bullets from pages 15 and 16.</p>
    <div class="row row-cols-1 row-cols-lg-2 g-3 mt-1">
        <?php foreach ($requirements as $requirement): ?>
            <div class="col">
                <div class="requirement-card p-3">
                    <span class="requirement-id"><?php echo htmlspecialchars($requirement['id'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <h3 class="h5 mt-2 mb-2"><?php echo htmlspecialchars($requirement['text'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="mb-1 text-muted">Source mapping: <?php echo htmlspecialchars($requirement['section'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="mb-0 text-muted">Evidence note: <?php echo htmlspecialchars($requirement['evidence'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section id="requirements-walkthrough" class="content-card p-4 p-lg-5 mb-4" tabindex="-1" aria-labelledby="requirements-walkthrough-heading">
    <h2 id="requirements-walkthrough-heading" class="section-title">Requirement Walkthrough</h2>
    <p>Each block below covers one requirement and the matching notebook evidence.</p>
    <div class="d-grid gap-4 mt-3">
        <?php foreach ($walkthrough as $section): ?>
            <article class="requirement-card p-4">
                <span class="requirement-id"><?php echo htmlspecialchars($section['id'], ENT_QUOTES, 'UTF-8'); ?></span>
                <h3 class="h4 mt-2 mb-2"><?php echo htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                <p class="mb-2"><strong>Notebook section:</strong> <?php echo htmlspecialchars($section['notebookSection'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="mb-2"><strong>Requirement:</strong> <?php echo htmlspecialchars($section['requirement'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p><?php echo htmlspecialchars($section['summary'], ENT_QUOTES, 'UTF-8'); ?></p>
                <div class="d-grid gap-3">
                    <div class="evidence-card p-3">
                        <span class="artifact-label mb-2">Results Capture</span>
                        <ul class="mb-0 ps-3">
                            <?php foreach ($section['results'] as $result): ?>
                                <li><?php echo htmlspecialchars($result, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="code-shell"><pre><code><?php echo htmlspecialchars($section['code'], ENT_QUOTES, 'UTF-8'); ?></code></pre></div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($plotsAvailable): ?>
<section class="content-card p-4 p-lg-5 mb-4">
    <h2 class="section-title">Charts and Plots</h2>
    <p>Charts generated by the notebook. Click any image to open full-size, or use the download button to save the file.</p>
    <div class="row g-4 mt-1">
        <?php foreach ($plotArtifacts as $plotPath): ?>
            <div class="col-12">
                <div class="artifact-card p-3">
                    <a href="<?php echo htmlspecialchars(project_artifact_url($plotPath), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">
                        <img src="<?php echo htmlspecialchars(project_artifact_url($plotPath), ENT_QUOTES, 'UTF-8'); ?>"
                             alt="<?php echo htmlspecialchars(basename($plotPath), ENT_QUOTES, 'UTF-8'); ?>"
                             class="img-fluid rounded" style="max-width:100%;">
                    </a>
                    <div class="mt-3">
                        <a class="btn btn-primary btn-sm"
                           href="<?php echo htmlspecialchars(project_artifact_url($plotPath, false, true), ENT_QUOTES, 'UTF-8'); ?>"
                           download>
                            Download <?php echo htmlspecialchars(basename($plotPath), ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section id="data-artifact-links" class="content-card p-4 p-lg-5 mb-4" tabindex="-1" aria-labelledby="data-artifact-links-heading">
    <h2 id="data-artifact-links-heading" class="section-title">Data and Artifact Links</h2>
    <p>The links below open the Capstone 1 project files.</p>
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 mt-1">
        <?php foreach ($assetLinks as $asset): ?>
            <div class="col">
                <div class="artifact-card p-3">
                    <span class="artifact-label mb-2">Artifact</span>
                    <h3 class="h5"><?php echo htmlspecialchars($asset['label'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="mb-3"><?php echo htmlspecialchars($asset['summary'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <div class="artifact-actions">
                            <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars($asset['viewHref'], ENT_QUOTES, 'UTF-8'); ?>">View<span class="visually-hidden">: <?php echo htmlspecialchars($asset['label'], ENT_QUOTES, 'UTF-8'); ?></span></a>
                            <a class="btn btn-primary" href="<?php echo htmlspecialchars($asset['downloadHref'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Download</a>
                        </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section id="notebook-evidence" class="content-card p-4 p-lg-5 mb-4" tabindex="-1" aria-labelledby="notebook-evidence-heading">
    <h2 id="notebook-evidence-heading" class="section-title">Colab Notebook</h2>
    <p>This section provides the notebook preview, launch link, and project file links.</p>
    <p class="text-muted mb-0">Project files and outputs remain available on this page.</p>
    <div class="row g-3 mt-1">
        <div class="col-12">
            <div class="integration-console">
                <div class="console-toolbar">
                    <div class="console-lights" aria-hidden="true">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <div class="console-title">Capstone 1 Notebook Workspace</div>
                    <?php if ($colabLaunchReady): ?>
                        <a class="console-launch" href="<?php echo htmlspecialchars((string) $colabConfig['launchUrl'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Launch Colab</a>
                    <?php else: ?>
                        <div class="console-state is-pending">Colab Pending</div>
                    <?php endif; ?>
                </div>
                <div class="console-body">
                    <div class="console-panel">
                        <span class="artifact-label mb-2">Embedded Notebook Preview</span>
                        <?php if ($verificationNotebookHtml !== null): ?>
                            <div class="console-notebook-preview" role="region" aria-label="Notebook preview" tabindex="0">
                                <?php echo $verificationNotebookHtml; ?>
                            </div>
                        <?php else: ?>
                            <div class="console-placeholder">
                                The Colab notebook artifact is not available yet.
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="console-panel">
                        <span class="artifact-label mb-2">Project Notes</span>
                        <ul class="console-list mb-0">
                            <?php foreach ($verificationFlow as $flowItem): ?>
                                <li><?php echo htmlspecialchars($flowItem, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="artifact-card p-3">
                <span class="artifact-label mb-2">Launch Controls</span>
                <h3 class="h5">Notebook Launch</h3>
                <p class="mb-3">Launch the matching notebook in Google Colab or open the source file.</p>
                <div class="artifact-actions">
                    <?php if ($colabLaunchReady): ?>
                        <a class="btn btn-primary" href="<?php echo htmlspecialchars((string) $colabConfig['launchUrl'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Launch Colab</a>
                    <?php else: ?>
                        <span class="btn btn-secondary disabled">Colab Launch Pending</span>
                    <?php endif; ?>
                    <?php if (!empty($colabConfig['publicNotebookSourceUrl'])): ?>
                        <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars((string) $colabConfig['publicNotebookSourceUrl'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">View Notebook Source</a>
                    <?php endif; ?>
                </div>
                <div class="evidence-card p-3 mt-3">
                    <span class="artifact-label mb-2">Project File Links</span>
                    <ul class="mb-0 ps-3">
                        <?php foreach ($verificationInputs as $input): ?>
                            <li>
                                <strong><?php echo htmlspecialchars($input['label'], ENT_QUOTES, 'UTF-8'); ?>:</strong>
                                <?php if (!empty($input['url'])): ?>
                                    <a href="<?php echo htmlspecialchars((string) $input['url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Open <?php echo htmlspecialchars((string) $input['label'], ENT_QUOTES, 'UTF-8'); ?></a>
                                <?php else: ?>
                                    <span>Available after the site is served from the live public domain.</span>
                                <?php endif; ?>
                                <div class="text-muted small mt-1"><?php echo htmlspecialchars($input['note'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <p class="mb-0 mt-3 text-muted">Colab and source links follow the configured notebook path.</p>
            </div>
        </div>
    </div>
</section>

<section class="content-card p-4 p-lg-5 mb-4">
    <h2 class="section-title">Execution Notes</h2>
    <div class="status-note p-3">
        <p class="mb-2"><strong>Current mode:</strong> notebook-backed project evidence with downloadable artifacts.</p>
        <p class="mb-2">This page presents the code, files, and outputs.</p>
        <p class="mb-0">The notebook opens in Google Colab when launched.</p>
    </div>
</section>

<?php if ($screenshotsAvailable): ?>
<section class="content-card p-4 p-lg-5 mb-4">
    <h2 class="section-title">Screenshot Evidence</h2>
    <div class="row g-3 mt-1">
        <?php foreach ($screenshotArtifacts as $index => $screenshotArtifact): ?>
            <?php
                $screenshotBase = pathinfo((string) basename($screenshotArtifact), PATHINFO_FILENAME);
                $screenshotTitle = ucwords(str_replace(['_', '-'], ' ', (string) $screenshotBase));
            ?>
            <div class="col-lg-6">
                <div class="artifact-card p-3">
                    <span class="artifact-label mb-2">Screenshot <?php echo (int) ($index + 1); ?></span>
                    <h3 class="h5"><?php echo htmlspecialchars($screenshotTitle, ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="mb-3">Notebook execution evidence captured from the Capstone 1 workflow.</p>
                    <img class="img-fluid rounded border mb-3" src="<?php echo htmlspecialchars(project_artifact_url($screenshotArtifact), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($screenshotTitle, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="artifact-actions">
                        <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars(project_artifact_url($screenshotArtifact, true, false, $artifactSectionReturnPath), ENT_QUOTES, 'UTF-8'); ?>">View</a>
                        <a class="btn btn-primary" href="<?php echo htmlspecialchars(project_artifact_url($screenshotArtifact, false, true), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Download</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section id="outputs-and-results" class="content-card p-4 p-lg-5 mb-4" tabindex="-1" aria-labelledby="outputs-and-results-heading">
    <h2 id="outputs-and-results-heading" class="section-title">Outputs and Results</h2>
    <div class="row g-3 mt-1">
        <div class="col-lg-6">
            <div class="evidence-card p-3">
                <span class="artifact-label mb-2">Key Outputs</span>
                <ul class="mb-0 ps-3">
                    <li><code>outputs/NSMES1988.json</code> preserves the row-wise JSON export requested by the capstone.</li>
                    <li><code>outputs/NSMES1988new.csv</code> becomes the cleaned handoff file for Capstone 2.</li>
                    <li>The final notebook step saves <code>outputs/capstone_1_visual_observations.png</code> when the visual report is executed.</li>
                    <li>The raw dataset stayed complete with no missing-value remediation required.</li>
                </ul>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="evidence-card p-3">
                <span class="artifact-label mb-2">Key Findings</span>
                <ul class="mb-0 ps-3">
                    <li>Age is encoded as years divided by 10 and needs interpretation in the narrative.</li>
                    <li><code>Unnamed: 0</code> behaves like an index column and was dropped from the cleaned export.</li>
                    <li>Memory optimization opportunities are concentrated in repeated label columns.</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="content-card p-4 p-lg-5">
    <h2 class="section-title">Submission Evidence</h2>
    <div class="row g-3 mt-1">
        <div class="col-lg-6">
            <div class="evidence-card p-3">
                <span class="artifact-label mb-2">Available Evidence</span>
                <ul class="mb-0 ps-3">
                    <li>Project PDF</li>
                    <li>Notebook source with executed outputs</li>
                    <li>Requirements checklist for the website workflow</li>
                    <li>JSON and cleaned CSV artifacts</li>
                </ul>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="evidence-card p-3">
                <span class="artifact-label mb-2">Screenshot Status</span>
                <ul class="mb-0 ps-3">
                    <?php if ($screenshotsAvailable): ?>
                        <li><?php echo count($screenshotArtifacts); ?> screenshot evidence file(s).</li>
                        <?php foreach ($screenshotArtifacts as $screenshotArtifact): ?>
                            <li><?php echo htmlspecialchars(basename($screenshotArtifact), ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php endforeach; ?>
                    <?php elseif ($screenshotManifestPath !== null): ?>
                        <li>No screenshot images are available yet.</li>
                        <li>The screenshot manifest is present at <code>Capstone 1/Screenshots/README.md</code>.</li>
                        <li>Add ordered evidence images under <code>Capstone 1/Screenshots/</code>.</li>
                    <?php else: ?>
                        <li>The <code>Capstone 1/Screenshots/</code> folder is missing.</li>
                        <li>Add the folder and ordered evidence images.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</section>
