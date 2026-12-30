<?php

$overview = match ($capstoneProject['key']) {
    'capstone-1' => [
        'Prepare healthcare data for analysis',
        'I profiled 4,406 records in NSMES1988, checked all 19 columns for missing values, and identified categorical fields that could use less memory.',
        'The input had no missing values. I exported a JSON copy, then dropped the redundant index column and saved NSMES1988new.csv for Capstone 2.',
    ],
    'capstone-2' => [
        'Restore meaningful units to the healthcare data',
        'I kept the original age and income fields and added age in years and income in dollars. I also reviewed numeric types and compared memory usage before and after optimizations.',
        'The updated CSV retains all 4,406 records for Capstones 3 and 4. Visits averaged 5.77 but had a median of 4, so the typical record had fewer visits than the mean suggests.',
    ],
    'capstone-3' => [
        'Compare healthcare use and income across groups',
        'I used pandas pivot tables to compare record counts, mean visits, and mean income by region and health status, then grouped the data by demographics and coverage.',
        'Women averaged 6.01 visits and men averaged 5.42 in this dataset, while women had lower mean income. These are descriptive differences, not estimates of causal effects.',
    ],
    'capstone-4' => [
        'Visualize healthcare use without confusing correlation and causation',
        'I used Matplotlib to chart health and region counts and average visits, then compared numeric fields with a correlation matrix and scatter plots.',
        'Emergency visits and hospital stays had a correlation of 0.476. The perfect correlations between age or income and their rescaled copies follow from the unit conversion, not from a new finding.',
    ],
    'capstone-session-5' => [
        'Estimate hourly demand for rental bikes',
        'I derived calendar features from the Seoul rental data, then encoded categorical features and scaled numeric ones. I compared linear, Lasso, and ridge regression on the same 80/20 split.',
        'The saved comparison ranks Lasso first by held-out root mean squared error. All three models had similar errors on this split.',
    ],
    'capstone-session-6' => [
        'Compare six classifiers on Adult Census income',
        'I audited missing-value markers, encoded and scaled features, and oversampled only the training split so that the test split kept its original class balance.',
        'Random forest led the saved comparison on both accuracy and F1. F1 complements accuracy here because the higher-income class is the minority.',
    ],
    'capstone-session-7' => [
        'Segment credit card customers using PCA and K-means',
        'I filled missing values, scaled 18 features for 8,950 accounts, and used principal component analysis (PCA) to examine variance and visualize the clusters.',
        'Eight components cover at least 85% of the variance. The elbow comparison led to five clusters; the two largest account for about 75% of the records.',
    ],
    'capstone-session-8' => [
        'Recommend movies from rating patterns',
        'I joined MovieLens titles and ratings, predicted a rating for Twelve Monkeys from similar users, and found similar movies to Jurassic Park using item correlations.',
        'SVD beat NMF and KNNBasic on average root mean squared error across five folds in the saved scikit-surprise run.',
    ],
    'capstone-session-9' => [
        'Predict bank customer churn',
        'I removed identifying fields, encoded and scaled the remaining features, and trained a small neural network to predict whether a customer would leave the bank.',
        'The saved test run detected only 157 of 407 customers who left. The confusion matrix shows why overall accuracy alone is not enough to judge this model.',
    ],
    'capstone-session-10' => [
        'Compare transfer-learning models for three mask classes',
        'I prepared stratified splits for correctly worn masks, incorrectly worn masks, and no masks. ResNet50 and EfficientNetB0 each trained for eight epochs in the saved course run.',
        'ResNet50 led on held-out accuracy in that run and supplies the weights for the browser demo. That course result is separate from the browser export checks.',
    ],
    'capstone-session-11' => [
        'Classify product reviews with a CNN-LSTM',
        'I labeled ratings above three as positive, tokenized the review text, and padded it to 150 tokens. The hybrid model uses a convolution to detect local patterns and an LSTM to read them in sequence.',
        'Positive labels account for about 92% of the full dataset. The saved test accuracy should be read in that context, not as proof of strong performance on negative reviews.',
    ],
    'capstone-session-12' => [
        'Reconstruct dental images after adding synthetic noise',
        'I converted the images to 256 by 256 grayscale, added Gaussian noise at a factor of 0.2, and trained a convolutional autoencoder to reconstruct the clean input.',
        'The saved test panels compare noisy and reconstructed images. The experiment uses synthetic noise and does not establish clinical usefulness.',
    ],
    default => null,
};

if ($overview === null) {
    return;
}
?>
<section class="content-card p-4 p-lg-5 mb-4" aria-labelledby="project-overview-heading">
    <h2 id="project-overview-heading" class="section-title"><?php echo htmlspecialchars($overview[0], ENT_QUOTES, 'UTF-8'); ?></h2>
    <p><?php echo htmlspecialchars($overview[1], ENT_QUOTES, 'UTF-8'); ?></p>
    <p class="mb-0"><?php echo htmlspecialchars($overview[2], ENT_QUOTES, 'UTF-8'); ?></p>
</section>
