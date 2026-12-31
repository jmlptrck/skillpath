# Phase 5 · Business Analytics Practice Lab and Dataset Generator

This is the development brief for the restored SkillPath workspace. Consult AGENTS.md and PROGRESS.md for conventions and verified status. PROJECT_REQUIREMENTS.md was absent at intake. The following is scope, not a list of delivered features.

Work in the existing Laravel application with SQLite, authenticated verified team routes, private local files, local assets and trusted Python utilities. Inspect the branch, worktree and previous phases before changing anything. Preserve all data, existing credentials, curriculum identifiers and progress. Never reset the database or automatically commit or push. Never execute uploaded Python or notebooks. Phase 6 may address isolated execution.

## Release sequence

Build reusable infrastructure first. Complete and verify one full activity including actual downloads, notebook execution, grading and feedback before expanding. Publish only working content. No empty destinations, invented scores, recycled activities with just names or numbers changed, or mixing the 36 teaching datasets into these 100 practice activities.

### 5A · Infrastructure and dashboard

Dedicated sidebar section and responsive cards, forms, keyboard controls, search, filters, pagination, loading and empty states, difficulty and progress, both themes. Destinations include Practice Dashboard, Browse Activities, Guided Practice, Independent Practice, Dataset Generator, Data Cleaning, Data Transformation, Exploratory Data Analysis, Data Visualization, Clustering, Anomaly Detection, Machine Learning, Debugging, Mock Laboratory Exam, Business Case Studies, Capstone Assessments, My Submissions, Practice History, Bookmarked Activities and Review Mistakes.

Calculate available, completed, remaining, percent, average and best score, attempts, time, practice streak, recent completions, incomplete work, recommendations, strongest and weakest skills, difficulty and topic performance from the signed-in learner's records. Interactive weekly practice, monthly performance, improvement, topic mastery and completion charts with text equivalents. Quick actions for resume, random challenge, generation, mock exam and review.

### 5B · On-demand dataset generator

Cover retail, e-commerce, banking, education, transportation, logistics, healthcare operations, human resources, manufacturing, telecommunications, hotels, restaurants, energy consumption, marketing and inventory management. Sizes 50, 100, 250, 500, 1000, 2500, 5000, 10000, 25000, 50000 and bounded custom sizes. Clean, beginner, intermediate, advanced, expert and random difficulty. Configurable seed and issue percentages.

Create coherent fictional Philippine records and peso amounts first, then inject and document missing values, duplicate rows and identifiers, wrong types, capitalization, whitespace, currency and percent strings, mixed and invalid dates, wrong categories, negatives, impossible values, outliers, inconsistent units, calculation mistakes, unmatched customer IDs and missing relationships. Retain clean truth and accurate issue log separately. Generate, regenerate, preview, save history and download CSV, Excel and starter notebook with a scenario and requirements. Manage resources and storage.

### Standard activity contract

Unique ID, title, difficulty, topic, objectives, prerequisites, duration, scenario, problem, dataset description and dimensions, dictionary, preview, downloads, required libraries, tasks, deliverables, progressive hints, submission, rubric, reference solution, output, interpretation, stretch task and follow-up. ZIP for learners with raw_dataset.csv, raw_dataset.xlsx, data_dictionary.xlsx, starter_notebook.ipynb, instructions.md and requirements.txt. Keep reference_solution.ipynb, cleaned_dataset.csv, expected_results.json, validation_rules.json, data_quality_issues.json and applicable reference_report.pdf separate and gated. Use relative paths, preserve raw inputs, and execute all notebooks.

### 5C · Beginner, 25 activities

50–500 records and 8–15 tasks per activity. Guided examples, beginner explanations, optional hints and complete reference.

- B01 Importing CSV Files · B02 Importing Excel Files · B03 Understanding Dataset Structure · B04 Identifying Data Types · B05 Exploring Customer Information
- B06 Selecting Rows and Columns · B07 Filtering Sales Transactions · B08 Sorting Product Records · B09 Renaming Columns · B10 Adding and Removing Columns
- B11 Calculating Total Revenue · B12 Calculating Discounts · B13 Calculating Employee Salaries · B14 Mean, Median, and Mode · B15 Minimum, Maximum, and Range
- B16 Identifying Missing Values · B17 Handling Missing Values · B18 Identifying Duplicate Records · B19 Removing Confirmed Duplicates · B20 Correcting Data Types
- B21 Cleaning Text Data · B22 Standardizing Categories · B23 Creating Bar Charts · B24 Creating Line Charts · B25 Exporting a Cleaned Dataset

### 5D · Intermediate, 30 activities

500–2,000 records and 15–25 tasks. Multiple quality problems, independent coding, interpretation and full solutions.

- I01 Cleaning E-Commerce Customer Records · I02 Cleaning Supermarket Transactions · I03 Cleaning Employee Attendance · I04 Cleaning Restaurant Orders · I05 Cleaning Online Shopping Data
- I06 Handling Multiple Missing Value Types · I07 Comparing Imputation Techniques · I08 Correcting Mixed Date Formats · I09 Cleaning Currency and Percentages · I10 Standardizing Categorical Data
- I11 IQR Outliers · I12 Z-Score Outliers · I13 Investigating Invalid Transactions · I14 Customer Data Transformation · I15 Product Feature Engineering
- I16 Encoding Categorical Data · I17 Normalization and Standardization · I18 Merging Customer and Order Datasets · I19 Combining Inventory and Product Data · I20 GroupBy and Aggregation
- I21 Pivot Tables · I22 Monthly Sales Analysis · I23 Customer Purchasing Behavior · I24 Product Profitability · I25 Employee Performance Analysis
- I26 Correlation Analysis · I27 Distribution Analysis · I28 Business Data Visualization · I29 Complete Exploratory Data Analysis · I30 Complete Dataset Preparation

### 5E · Advanced, 25 activities

2,000–10,000 records and 20–35 analytical tasks. Independent decisions, justification, interpretation, relevant model evaluation, recommendations and full solutions.

- A01 Advanced Dataset Preparation · A02 Multi-Table Data Integration · A03 Advanced Feature Engineering · A04 Statistical Outlier Investigation · A05 K-Means Customer Segmentation
- A06 K-Means Product Segmentation · A07 DBSCAN Customer Segmentation · A08 Geographic DBSCAN · A09 Agglomerative Clustering · A10 Divisive DIANA
- A11 Comparing Four Clustering Algorithms · A12 Determining Optimal Cluster Counts · A13 RFM Segmentation · A14 Churn Analysis · A15 Churn Prediction
- A16 Employee Attrition Prediction · A17 Linear Regression Sales Prediction · A18 Product Demand Prediction · A19 Classification Model Comparison · A20 Isolation Forest
- A21 Local Outlier Factor · A22 Comparing Anomaly Detection Methods · A23 Market Basket Analysis · A24 Time-Series Forecasting · A25 Complete Machine Learning Pipeline

### 5F · Real-world challenges, 15 activities

5,000–50,000 records with related tables where appropriate. Learner defines problem, features, cleaning, methods, visuals, conclusions and recommendations. Hide full solutions before attempts.

- R01 Davao del Sur Retail Sales Investigation · R02 Philippine E-Commerce Customer Segmentation · R03 Supermarket Inventory Optimization · R04 Telecommunications Customer Retention · R05 Transportation Route Efficiency
- R06 Shipping and Voyage Energy Consumption · R07 Employee Productivity and Attrition · R08 Hotel Booking Cancellation Analysis · R09 Restaurant Customer Behavior · R10 Banking Transaction Anomaly Detection
- R11 Marketing Campaign Performance · R12 Manufacturing Production Efficiency · R13 Healthcare Appointment Operations · R14 University Student Performance Analysis · R15 Multi-Branch Business Intelligence Analysis

### 5G · Five capstones

Retail Sales Performance Analysis, Customer Segmentation and Profiling, E-Commerce Customer Churn Analysis, Inventory and Demand Forecasting, Complete Business Analytics Consulting Project. Each needs at least 10,000 source rows, multiple related raw and uncleaned tables, dictionary, objectives, deliverables, preparation, analytical and visualization requirements, rubric, reference notebook, report and recommendations. Minimal guidance.

### 5H · Interactive cleaning simulator

Show indexed, typed tables with missing and duplicate indicators, statistics, unique values, dimensions and quality. Support confirmed duplicate removal, missingness handling, rename, type conversion, category normalization, currency and percentage cleanup, dates, invalid replacements, calculated fields, outlier investigation and feature selection. Explain purpose, equivalent Pandas, affected records and before/after. Log reasoning and operations. Undo, redo, reset and export CSV, Excel, history, script and reproducible notebook. Preserve original and distinguish valid returns, unusual orders and legitimate extremes.

### 5I · Clustering laboratory

Select data, preview, choose numeric features, exclude IDs, handle missingness, scale, configure, fit, compare, interpret and justify. Disclose sampling and cost limits. K-Means needs k, initialization, seed, iterations, centers, inertia, elbow and silhouette. DBSCAN needs epsilon, minimum samples, metric, core/border/noise and percentage. Agglomerative needs cluster count, single/complete/average/Ward, compatible distances and dendrogram. DIANA needs genuine maximum-diameter splits, splinter formation, distances, repeated reassignment, trace, hierarchy and membership. Include scatter, distributions, centers, dendrograms, elbow, silhouette plots, profiles and feature comparisons. Compare cluster counts, silhouette, Davies–Bouldin, Calinski–Harabasz, noise, distribution and interpretability. Mark undefined metrics and explain exclusions. Require reasons beyond a single score.

### 5J · Mock laboratory examination

Cleaning, preparation, Pandas, statistics, visualization, clustering, anomaly detection, machine learning, comprehensive or random. Difficulty and 30/60/90/120/180 minutes or unlimited. New dataset on retake. Requirements only. No hints or references during attempts. Server-enforced countdown survives refresh, autosave, upload, timestamp, results and explained solutions after submission.

### 5K · Submissions and evaluation

Secure private CSV, Excel, notebook, Python, interpretations and recommendations. Static inspection only. Verify required columns, types, missingness, confirmed duplicates, categories, dates, calculations, totals, relationships and deliverables. Tolerances, equivalent methods and label-invariant clusters. Separate automatic, self, manual and unverified criteria. Never invent subjective scores.

Customizable 100-point preparation rubric allocates understanding 10, missingness 15, duplicates 10, types 10, consistency 10, outliers 10, transformation 10, validation 10, code 5 and interpretation 10. Separate clustering, ML, visualization, statistics, forecasting and case rubrics. Display verified points, pending points, final only when fully reviewed, correct/incorrect/missing items, explanations, corrections, related lessons, exercises and retry. Excellent ≥90, Proficient ≥80, Developing ≥70, Needs Improvement ≥60, otherwise Requires Review. Default mastery 80%.

For each task progressively reveal concept, function, partial code and complete solution. Include purpose, full code, line explanations, expected output, DataFrame preview, interpretation, pitfalls, alternatives and reference notebook and dataset downloads.

### 5L · Performance and release checks

Record activity, version, seed, difficulty, timestamps, submitted files, score breakdown, hints, attempts, feedback, completion and weak topics. Integrate dashboard, one-time XP, badges, study streak, goals, recommendations and analytics. Bound uploads and runtime, authorize every download, document Windows setup and offline use.

Validate all 100 distinct objectives, dictionaries, data logic, raw immutability, reproducibility, download access, reference calculations, clean-kernel notebooks, valid alternatives and incorrect work, logout persistence, timers, XP uniqueness, older lessons, offline use, mobile and both themes. Run Python, PHP, frontend build and browser checks. Record actual verified counts, gaps and exact next task in PROGRESS.md. No fabricated passes or premature completion.
