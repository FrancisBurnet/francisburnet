<?php

declare(strict_types=1);

$healthcareFields = [
    'visits, nvisits' => 'Physician office visits and non-physician office visits.',
    'ovisits, novisits' => 'Hospital outpatient visits with and without a physician.',
    'emergency, hospital' => 'Emergency room visits and hospital stays.',
    'health, chronic, adl' => 'Self-reported health, number of chronic conditions, and whether a condition limits activities of daily living.',
    'region' => 'Region of residence.',
    'age, income' => 'In the original CSV, age is measured in decades and family income in units of 10,000 US dollars.',
    'gender, married, school, employed' => 'Gender, marital status, years of education, and employment status.',
    'insurance, medicaid' => 'Whether the person has private insurance and whether they have Medicaid coverage.',
];

return match ($capstoneProject['key']) {
    'capstone-1' => [
        'goal' => 'Inspect, clean, and export the NSMES1988.csv healthcare dataset for later analysis.',
        'fields' => $healthcareFields,
        'steps' => [
            'Import the Python libraries and load NSMES1988.csv into a dataframe. Report the row and column counts and the data types.',
            'Check whether any data is missing. Review the values, types, and ranges of age and income in particular.',
            'Export the data as NSMES1988.json, then inspect and comment on the JSON output.',
            'Measure dataframe memory usage. Recommend smaller or more appropriate data types and any changes needed before detailed analysis.',
            'Export the cleaned dataframe as NSMES1988new.csv for the next assignment. Record the main observations in a short report.',
        ],
    ],
    'capstone-2' => [
        'goal' => 'Use the cleaned NSMES1988new.csv handoff to restore meaningful units, summarize the data, and prepare the next CSV.',
        'fields' => $healthcareFields,
        'steps' => [
            'Load NSMES1988new.csv. Measure its memory use and compare it with the previous session.',
            'Multiply the original age values by 10 to obtain years and income values by 10,000 to obtain US dollars.',
            'Compute and report basic statistics. Save NSMES1988updated.csv and compare the earlier statistics with the output of pandas describe().',
            'Identify columns for which numeric summary statistics are not meaningful and recommend suitable data types. Optionally apply the changes and export a further CSV.',
            'Record your observations and recommendations in the notebook Markdown cells.',
        ],
    ],
    'capstone-3' => [
        'goal' => 'Use NSMES1988updated.csv and pandas to compare healthcare use, health, and income across demographic and economic groups.',
        'fields' => $healthcareFields,
        'steps' => [
            'Load NSMES1988updated.csv. Identify data types and categorical variables, then make pivot tables by health and region.',
            'Compare types of visits alongside gender, marital status, years of education, income, employment, insurance, and Medicaid coverage.',
            'Create distribution tables for counts by age group and gender, and for health status by gender.',
            'Create income distribution tables by gender and region. Analyze how income varies with age in years.',
            'Report the findings from the pivot tables and demographic comparisons.',
        ],
    ],
    'capstone-4' => [
        'goal' => 'Visualize and interpret results from the NSMES1988updated.csv healthcare dataset.',
        'fields' => $healthcareFields,
        'steps' => [
            'Load NSMES1988updated.csv in pandas. Choose a Python plotting library and explain the choice.',
            'Chart the previous session\'s categorical analyses of self-reported health and region.',
            'Plot this session\'s analyses, including correlations between numeric variables. Use the data in their reported units when interpreting the charts.',
            'Report what the figures show and record your observations.',
        ],
    ],
    'capstone-session-5' => [
        'goal' => 'Predict how many bikes will be rented each hour so a rental operator can maintain a stable supply. Use the rental history, calendar, and weather variables in FloridaBikeRentals.csv.',
        'fields' => [
            'Date' => 'Calendar date. Convert it to a date type before deriving calendar features.',
            'Rented Bike Count' => 'Number of bikes rented in the hour. This is the target to predict.',
            'Hour' => 'Hour of the day.',
            'Temperature and Dew Point Temperature' => 'Air temperature and dew point, both in degrees Celsius.',
            'Humidity' => 'Relative humidity as a percentage.',
            'Wind Speed and Visibility' => 'Wind speed in meters per second. The supplied CSV labels visibility in units of 10 meters.',
            'Solar Radiation' => 'Solar energy in megajoules per square meter.',
            'Rainfall and Snowfall' => 'Rain in millimeters and snow in centimeters.',
            'Seasons' => 'Winter, spring, summer, or fall.',
            'Holiday and Functioning Day' => 'Holiday versus non-holiday, and whether the rental service was operating.',
        ],
        'steps' => [
            'Load FloridaBikeRentals.csv. Check each column for nulls and handle any missing values.',
            'Parse Date and derive day of month, month, day of week, and a weekday or weekend indicator.',
            'Use a heatmap to examine feature correlations. Plot the distribution of Rented Bike Count and histograms of all numeric features.',
            'Plot rental counts against each categorical feature with box plots. Put the category on the horizontal axis and Rented Bike Count on the vertical axis.',
            'Use Seaborn categorical plots to examine rentals by hour, holiday, rainfall, snowfall, day of week, and weekday versus weekend. Explain what the plots show.',
            'Encode categorical variables numerically, for example with pandas get_dummies(). Use Rented Bike Count as the target and split the data 80:20 with random_state set to 1.',
            'Standardize the training features. Fit Linear, Lasso, and Ridge regression to predict hourly demand and compare their results.',
        ],
    ],
    'capstone-session-6' => [
        'goal' => 'Classify Adult Census records by income category and compare six supervised models.',
        'fields' => [
            'age, workclass, occupation' => 'Age, employment class, and occupation.',
            'fnlwgt' => 'Final census sample weight.',
            'education, education.num' => 'Education category and its numeric level.',
            'marital.status, relationship, sex' => 'Marital status, household relationship, and recorded sex.',
            'capital.gain, capital.loss' => 'Recorded capital gains and losses.',
            'hours.per.week, native.country' => 'Hours worked per week and native country.',
            'income' => 'The classification target: annual income at or below $50,000, or above $50,000.',
        ],
        'steps' => [
            'Load adultcensusincome.csv. Handle nulls and question-mark missing values, then check the target distribution for class imbalance.',
            'Plot income counts, the age distribution, education and education.num counts, and the proportions of the marital-status categories.',
            'Compare income counts across age, education, marital status, and sex. Use a correlation heatmap to identify associations with income.',
            'Encode categorical features, separate income from the predictors, and use an 80:20 split with random_state set to 42. Fit StandardScaler and resample with a method such as SMOTE or RandomOverSampler on the training split only.',
            'Train logistic regression, K-nearest neighbors, a support vector machine, naive Bayes, a decision tree, and a random forest.',
            'Compare accuracy and F1 on the held-out test split and identify the strongest model.',
        ],
    ],
    'capstone-session-7' => [
        'goal' => 'Find patterns in credit-card usage by grouping customers in CC GENERAL.csv. Use principal component analysis (PCA) to reduce the feature space, then use K-means to find clusters.',
        'fields' => [
            'CUST_ID' => 'Customer identifier, not a numeric behavior feature.',
            'BALANCE and BALANCE_FREQUENCY' => 'Account balance and how often it was updated. The frequency score ranges from 0 to 1.',
            'PURCHASES, ONEOFF_PURCHASES, INSTALLMENTS_PURCHASES' => 'Purchase totals, including one-off and installment purchase amounts.',
            'PURCHASES_FREQUENCY, ONEOFF_PURCHASES_FREQUENCY, PURCHASES_INSTALLMENTS_FREQUENCY' => 'How often the customer purchased overall, in one transaction, or in installments.',
            'PURCHASES_TRX' => 'Number of purchase transactions.',
            'CASH_ADVANCE, CASH_ADVANCE_FREQUENCY, CASH_ADVANCE_TRX' => 'Cash advance amount, frequency, and transaction count.',
            'CREDIT_LIMIT' => 'Customer credit limit.',
            'PAYMENTS, MINIMUM_PAYMENTS, PRC_FULL_PAYMENT' => 'Amount paid, minimum payments, and the proportion of payments made in full.',
            'TENURE' => 'Length of time the customer had the card.',
        ],
        'steps' => [
            'Import the Python libraries, load CC GENERAL.csv, check for missing values, and handle them. Scale the numeric features with StandardScaler.',
            'Run PCA across the feature columns. Plot cumulative explained variance against the number of components and identify how many are needed to reach 85%.',
            'Fit a two-component PCA for visualization. Identify the two feature columns with the strongest covariance and interpret the covariance matrix from get_covariance().',
            'On the two-component PCA data, fit K-means for 2 through 11 clusters. Plot inertia against the cluster count and use the elbow of the curve to select a count.',
            'Refit K-means at the selected count. Plot the first component against the second, using a distinct color for each cluster.',
        ],
    ],
    'capstone-session-8' => [
        'goal' => 'Compare user-based, item-based, and model-based movie recommendations using movies.csv and ratings.csv.',
        'fields' => [
            'movies.csv' => 'movieId identifies the movie. title gives its name and genres lists its categories.',
            'ratings.csv' => 'userId identifies the viewer, movieId identifies the movie, rating is the viewer score, and timestamp records when it was submitted.',
        ],
        'steps' => [
            'Load both CSV files and join them on movieId. With pandas pivot_table(), create a user-item matrix with userId as rows, title as columns, and rating as values.',
            'For user-based filtering, fill missing values within each row with that user\'s mean rating and calculate Pearson correlations between users.',
            'Select the correlations with User 1, sort in descending order, remove undefined values, and choose the 50 most correlated neighbors.',
            'Predict User 1\'s rating for movieId 32. For the neighboring users with ratings, multiply each rating by its correlation with User 1. Divide the sum of those products by the sum of the correlations.',
            'For item-based filtering, fill missing values within each column with that movie\'s mean rating and calculate Pearson correlations between movies. Select correlations with Jurassic Park (1993), sort in descending order, and remove undefined values. Report the 10 most similar movies other than Jurassic Park itself.',
            'Compare KNNBasic with mean squared difference (MSD) similarity and 20 neighbors, Singular Value Decomposition (SVD), and Non-Negative Matrix Factorization (NMF). Use five-fold cross-validation and root mean square error (RMSE) for each. Report the best scores and parameters.',
        ],
    ],
    'capstone-session-9' => [
        'goal' => 'Train a neural network to predict whether a bank customer will leave. The staged CSV is named Churn_Modeling.csv.',
        'fields' => [
            'RowNumber, CustomerId, Surname' => 'Record number, customer identifier, and last name. Do not use them as features.',
            'CreditScore, Geography, Gender' => 'Credit score, country or market, and recorded gender.',
            'Age, Tenure' => 'Customer age and years with the bank.',
            'Balance, NumOfProducts' => 'Account balance and number of bank products used.',
            'HasCrCard, IsActiveMember, EstimatedSalary' => 'Credit card ownership, whether the customer is active, and estimated salary.',
            'Exited' => 'Binary prediction target. One means the customer left the bank.',
        ],
        'steps' => [
            'Load the dataset, exclude the first three identifying columns, and set Exited apart from the predictors.',
            'Label encode Gender and one-hot encode Geography. Use an 80:20 train/test split with random_state set to 0.',
            'Build a Keras Sequential model with six ReLU units in the hidden layer and one sigmoid output. Compile with Adam and binary cross-entropy, and track accuracy.',
            'Train for 10 epochs at a batch size of 10. Report test accuracy and the confusion matrix.',
            'Predict churn for the example customer: France, credit score 600, male, age 40, tenure three years, balance $60,000, two products, a credit card, active membership, and estimated salary $50,000.',
        ],
    ],
    'capstone-session-10' => [
        'goal' => 'Train and compare two transfer-learning models that classify whether a face mask is worn correctly, incorrectly, or not at all.',
        'fields' => [
            'Image file' => 'A 128 by 128 RGB image from separate training and test folders.',
            'Class label' => 'One of with_mask, without_mask, or mask_worn_incorrect.',
        ],
        'steps' => [
            'Use Keras ImageDataGenerator to reserve 20% of the training images for validation. Load the separate test set without that split.',
            'Use EfficientNetB0 as the first backbone, followed by global average pooling, 0.2 dropout, and a three-unit softmax layer.',
            'Build the second model with a ResNet50 backbone, global average pooling, 0.5 dropout, and the same three-class output.',
            'For each model, use Adam, categorical cross-entropy, and accuracy. Allow up to 25 epochs with learning-rate reduction and early stopping based on validation loss. Plot training and validation accuracy and loss.',
            'Compare the two models and identify the better performer. Show 10 test images with both their true and predicted labels from the selected model.',
        ],
    ],
    'capstone-session-11' => [
        'goal' => 'Train a CNN-LSTM to classify product reviews as positive or negative using the supplied review corpus. The assignment names GrammarandProductReviews.csv; the staged source is a workbook and the notebook exports its CSV.',
        'fields' => [
            'reviews.text, reviews.rating' => 'Review text for the predictor and numeric rating for creating the target. A rating above 3 is positive.',
            'reviews.title, reviews.id, reviews.numHelpful' => 'Review title, identifier, and helpfulness count.',
            'reviews.date, reviews.dateAdded, reviews.dateSeen' => 'When the review was written, added, and seen.',
            'reviews.didPurchase, reviews.doRecommend' => 'Whether the reviewer reported a purchase or recommended the product.',
            'reviews.userCity, reviews.userProvince, reviews.username, reviews.sourceURLs' => 'Reviewer location, username, and review source URLs.',
            'id, keys, brand, categories, manufacturer, manufacturerNumber, name' => 'Product identifiers and merchandising or manufacturer details.',
            'dateAdded, dateUpdated, ean, upc' => 'Product record dates and product codes.',
        ],
        'steps' => [
            'Load the reviews, derive positive or negative labels from reviews.rating, and use reviews.text as the input. Reserve 20% of the rows for testing.',
            'Fit a tokenizer on training text only, with a vocabulary of 20,000 words. Convert both splits with that tokenizer and pad sequences to 150 tokens with zeros at the end. One-hot encode the two target classes.',
            'Use an integer input of length 150, then a 50-dimensional embedding and two identical convolution blocks: 64 ReLU filters of width 5, max pooling of width 5, and 0.2 dropout.',
            'Follow the convolution blocks with a 64-unit LSTM and a two-unit softmax. Train with Adam for five epochs, using batches of 64, and report test loss and accuracy.',
            'For the optional follow-up, repeat the experiment with the full Grammar and Online Product Reviews dataset and compare with the subset result.',
        ],
    ],
    'capstone-session-12' => [
        'goal' => 'Build an autoencoder to reconstruct clean panoramic dental X-rays from images with synthetic noise.',
        'fields' => [
            'Image identifiers' => 'The source collection numbers 116 de-identified panoramic images.',
            'x_train, x_test' => 'Original images in the training and test splits.',
            'y_train, y_test' => 'Companion arrays in the assignment archive. The denoising targets are the original x_train and x_test images.',
        ],
        'steps' => [
            'Load Dental-Panaromic-Autoencoder.npz with NumPy. Add normally distributed noise scaled by 0.2 to both image splits, then clip the resulting values to the range 0 to 1.',
            'Show the first five clean training images and their noisy versions.',
            'Build a Keras Model with an encoder using two stride-2, 3 by 3 ReLU convolutions with 64 then 32 filters. Reverse the downsampling with two transposed convolutions with 32 then 64 filters, followed by a one-channel sigmoid output. The assignment describes 256 by 256 RGB inputs; the saved notebook prepares grayscale inputs and targets.',
            'Train for 50 epochs with Adam and mean squared error, mapping noisy training images to originals and validating on the noisy and clean test pair. Plot training and validation mean absolute error and loss.',
            'Evaluate reconstruction on the test split. Pass images through the encoder and decoder, and compare the first 10 noisy test images with their reconstructed versions to assess denoising.',
        ],
    ],
    default => null,
};
