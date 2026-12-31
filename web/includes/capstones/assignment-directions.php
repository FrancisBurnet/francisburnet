<?php

declare(strict_types=1);

return match ($capstoneProject['key']) {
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
    default => null,
};
