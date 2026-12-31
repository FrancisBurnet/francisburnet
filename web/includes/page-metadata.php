<?php

declare(strict_types=1);

$portfolioPages = [
    '/' => ['AI Engineering Portfolio', 'Francis Burnet builds applied machine learning projects, browser-based AI demos, and reproducible data science workflows.'],
    '/about.php' => ['About the Portfolio', 'How Francis Burnet built this AI engineering portfolio, from model training and notebook evidence to browser inference and deployment.'],
    '/who-is-francis-burnet.php' => ['About Francis Burnet', 'Meet Francis Burnet and explore his work in applied AI, computer vision, machine learning, and web engineering.'],
    '/certificates.php' => ['Certificates and AI Training', 'View the Microsoft and Simplilearn AI Engineer Program completion certificate and training records in Azure AI, data science, and machine learning.'],
    '/contact.php' => ['Contact', 'Contact Francis Burnet about AI engineering work, collaboration, or questions about the portfolio.'],
    '/projects.php' => ['Selected AI Engineering Projects', 'Explore computer vision projects, browser classifiers, applied machine learning, and product prototypes.'],
    '/incremental-capstone.php' => ['Data Science and Machine Learning Capstones', 'Explore 12 capstones across applied data science, machine learning, and deep learning, with notebooks and supporting results.'],
    '/autonomous-driving-capstone.php' => ['Road-Scene Vehicle Detection with YOLOv8n', 'Compare vehicle detection approaches, inspect blind-test YOLOv8n results, and review the road-scene computer vision notebook.'],
    '/autonomous-driving-demo.php' => ['Live Road-Scene Vehicle Classifier', 'Test a browser-based vehicle classifier using a built-in sample, uploaded image or video, or your camera.'],
    '/automating-port-operations.php' => ['Vessel Classification for Port Operations', 'Compare a custom CNN with transfer learning for classifying vessels, with test results, training plots, and a browser demo.'],
    '/vessel-demo.php' => ['Live Vessel Classifier', 'Classify vessels in your browser with built-in reference images, an uploaded image or video, or a webcam.'],
    '/face-mask-demo.php' => ['Live Face Mask Classifier', 'Try two three-class face mask classifiers in your browser: the lightweight Teachable Machine benchmark and the ResNet50 capstone export.'],
    '/landsc8pe.php' => ['Landsc8pe Lawn Quote Prototype', 'Explore a product concept for photo-based lawn-service quoting and booking.'],
    '/capstone-1.php' => ['Healthcare Data Import and Cleaning', 'Profile and clean the NSMES healthcare survey data and export a reusable dataset for later capstones.'],
    '/capstone-2.php' => ['Healthcare Data Processing and Statistics', 'Compare feature scaling and memory use, analyze summary statistics, and prepare the healthcare dataset for downstream work.'],
    '/capstone-3.php' => ['Healthcare Pivot Tables and Grouped Analysis', 'Use pivot tables and grouped summaries to explore categorical patterns in survey data.'],
    '/capstone-4.php' => ['Healthcare Data Visualization and Correlation', 'Explore healthcare survey distributions and relationships with saved plots, correlation analysis, and notebook evidence.'],
    '/capstone-session-5.php' => ['Bike Rental Demand Forecasting', 'Compare regression models for bike rental demand using time, weather, and seasonal features.'],
    '/capstone-session-6.php' => ['Adult Census Income Classification', 'Compare held-out accuracy and F1 for six Adult Census income classifiers, with the saved metrics and notebook.'],
    '/capstone-session-7.php' => ['Credit Card Customer Segmentation', 'Explore credit card customer segments using scaling, principal component analysis, and K-means clustering.'],
    '/capstone-session-8.php' => ['Movie Recommendations with Collaborative Filtering', 'Compare user-based, item-based, and model-based movie recommendation methods on a user-item ratings matrix.'],
    '/capstone-session-9.php' => ['Bank Customer Churn with Neural Networks', 'Read the churn modeling notebook and evaluate the workflow behind an artificial neural network classifier.'],
    '/capstone-session-10.php' => ['Three-Class Face Mask Detection', 'Compare EfficientNetB0 and ResNet50 on a three-class mask dataset, inspect held-out results, and try the browser exports.'],
    '/capstone-session-11.php' => ['Grammar and Product Review Classification', 'Explore sequence models for text classification, with notebooks, evaluation outputs, and project evidence.'],
    '/capstone-session-12.php' => ['Dental Image Denoising with Autoencoders', 'Review a denoising autoencoder for panoramic dental images, with example reconstructions and evaluation evidence.'],
    '/privacy.php' => ['Privacy Policy', 'How the Francis Burnet portfolio handles visit data, demo inputs, third-party tools, and direct communications.'],
    '/terms.php' => ['Terms of Use', 'Terms for using the Francis Burnet portfolio, demonstrations, notebooks, and downloadable materials.'],
    '/disclaimer.php' => ['Disclaimer', 'Scope and limitations of Francis Burnet’s educational portfolio, technical demos, and model outputs.'],
    '/copyright.php' => ['Copyright and Attribution', 'Copyright and attribution information for the portfolio and its third-party materials.'],
];

// Change these UTC dates only when the corresponding live page changes materially.
$portfolioLastModified = [
    '/' => '2026-12-31', // Restored original branding, clarified project links, and updated the portfolio descriptions.
    '/projects.php' => '2026-12-31', // Replaced placeholders with the published project index.
    '/autonomous-driving-demo.php' => '2026-12-31',
    '/vessel-demo.php' => '2026-12-31',
    '/face-mask-demo.php' => '2026-12-31',
    '/capstone-session-9.php' => '2026-12-31', // Added the saved churn confusion matrix as HTML.
    '/capstone-session-10.php' => '2026-12-31', // Published the original course model comparison as HTML.
];

$portfolioShareCards = [
    'portfolio' => ['Road-scene detection, vessel classification, and face-mask results from the portfolio.', 1200, 627],
    'road-scene' => ['Road-camera frames with YOLOv8n vehicle detections marked by bounding boxes.', 1200, 627],
    'vehicle-classifier' => ['Built-in car and bus sample images for the browser vehicle classifier.', 1200, 627],
    'vessel' => ['Vessel classifier showing a buoy image and ranked classification results.', 1200, 627],
    'vessel-demo-samples' => ['Built-in cruise ship, freight boat, and sailboat samples for the live vessel classifier.', 1200, 627],
    'face-mask' => ['Face-mask project test images labeled with predicted mask classes.', 1200, 627],
    'face-mask-demo-samples' => ['Built-in samples showing a mask worn correctly, no mask, and a mask worn incorrectly.', 1200, 627],
    'capstones' => ['Illustration of the portfolio capstone tracks in data science, machine learning, and deep learning.', 1200, 627],
    'certificates' => ['Microsoft and Simplilearn AI Engineer Program completion certificate for Francis Burnet.', 1200, 627],
    'landsc8pe' => ['Landsc8pe lawn-service prototype logo.', 1200, 627],
    'francis-burnet' => ['Francis Burnet headshot.', 600, 600],
];

$portfolioShareRoutes = [
    '/' => 'portfolio',
    '/about.php' => 'portfolio',
    '/projects.php' => 'portfolio',
    '/who-is-francis-burnet.php' => 'francis-burnet',
    '/certificates.php' => 'certificates',
    '/incremental-capstone.php' => 'capstones',
    '/autonomous-driving-capstone.php' => 'road-scene',
    '/autonomous-driving-demo.php' => 'vehicle-classifier',
    '/automating-port-operations.php' => 'vessel',
    '/vessel-demo.php' => 'vessel-demo-samples',
    '/capstone-session-10.php' => 'face-mask',
    '/face-mask-demo.php' => 'face-mask-demo-samples',
    '/landsc8pe.php' => 'landsc8pe',
];
