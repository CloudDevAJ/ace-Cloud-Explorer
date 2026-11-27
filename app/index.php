<?php
date_default_timezone_set('America/Toronto');

$bucket = 'ace-cloud-explorer-2026';
$object = 'services.json';
$s3Source = "s3://{$bucket}/{$object}";

/*
 * Protects the page from unsafe HTML stored in JSON.
 */
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$services = [];
$categories = [];
$errorMessage = '';
$connected = false;

/*
 * Find the AWS CLI installed on the EC2 instance.
 */
$awsPath = trim((string)shell_exec('command -v aws 2>/dev/null'));

if ($awsPath === '') {
    $errorMessage = 'AWS CLI is not available on the web server.';
} else {
    /*
     * Download services.json from the private S3 bucket.
     * The EC2 IAM role provides temporary permission.
     */
    $command = escapeshellarg($awsPath)
        . ' s3 cp '
        . escapeshellarg($s3Source)
        . ' - --region us-east-1 --only-show-errors 2>&1';

    $rawData = shell_exec($command);
    $decodedData = json_decode((string)$rawData, true);

    if (is_array($decodedData)) {
        $services = $decodedData;
        $connected = true;

        foreach ($services as $service) {
            if (!empty($service['category'])) {
                $categories[] = $service['category'];
            }
        }

        $categories = array_values(array_unique($categories));
        sort($categories);
    } else {
        $errorMessage = 'The application could not read valid service data from S3.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ACE Cloud Service Explorer</title>

    <style>
        :root {
            --background: #eef4fa;
            --surface: #ffffff;
            --primary: #172a46;
            --secondary: #2367a8;
            --accent: #ff9900;
            --text: #26384d;
            --muted: #66788a;
            --border: #dce5ee;
            --success: #16844a;
            --error: #b42318;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
        }

        header {
            padding: 52px 20px 70px;
            color: white;
            text-align: center;
            background:
                linear-gradient(135deg, rgba(23, 42, 70, 0.98),
                rgba(35, 103, 168, 0.94));
        }

        header h1 {
            margin: 0 0 12px;
            font-size: clamp(2rem, 5vw, 3.3rem);
        }

        header p {
            max-width: 700px;
            margin: auto;
            color: #e6eef7;
            font-size: 1.05rem;
            line-height: 1.6;
        }

        .container {
            width: min(1160px, 92%);
            margin: -35px auto 50px;
        }

        .control-panel {
            padding: 24px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            box-shadow: 0 12px 32px rgba(23, 42, 70, 0.11);
        }

        .status-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }

        .status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 13px;
            color: var(--success);
            background: #eaf8f0;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
        }

        .status-dot {
            width: 9px;
            height: 9px;
            background: var(--success);
            border-radius: 50%;
        }

        .service-count {
            color: var(--muted);
            font-size: 0.92rem;
        }

        .search-input {
            width: 100%;
            padding: 14px 17px;
            color: var(--text);
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 1rem;
            outline: none;
        }

        .search-input:focus {
            background: white;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(35, 103, 168, 0.12);
        }

        .category-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 18px;
        }

        .category-button {
            padding: 10px 16px;
            color: var(--secondary);
            background: white;
            border: 1px solid var(--secondary);
            border-radius: 22px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .category-button:hover,
        .category-button.active {
            color: white;
            background: var(--secondary);
        }

        .section-heading {
            margin: 32px 0 18px;
        }

        .section-heading h2 {
            margin-bottom: 5px;
            color: var(--primary);
        }

        .section-heading p {
            margin: 0;
            color: var(--muted);
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(275px, 1fr));
            gap: 20px;
        }

        .service-card {
            padding: 23px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-top: 4px solid var(--accent);
            border-radius: 14px;
            box-shadow: 0 5px 17px rgba(23, 42, 70, 0.07);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .service-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(23, 42, 70, 0.13);
        }

        .category-label {
            display: inline-block;
            margin-bottom: 13px;
            padding: 6px 10px;
            color: var(--secondary);
            background: #eaf2fa;
            border-radius: 16px;
            font-size: 0.78rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .service-card h3 {
            margin: 0 0 11px;
            color: var(--primary);
        }

        .description {
            min-height: 48px;
            color: var(--muted);
            line-height: 1.5;
        }

        .use-case {
            margin: 18px 0 0;
            padding-top: 14px;
            border-top: 1px solid var(--border);
            line-height: 1.5;
        }

        .use-case strong {
            color: var(--primary);
        }

        .error-message {
            padding: 18px;
            color: var(--error);
            background: #fff1f0;
            border: 1px solid #f4c7c3;
            border-radius: 10px;
        }

        .no-results {
            display: none;
            padding: 35px;
            color: var(--muted);
            text-align: center;
            background: var(--surface);
            border-radius: 12px;
        }

        footer {
            padding: 25px;
            color: var(--muted);
            text-align: center;
            background: white;
            border-top: 1px solid var(--border);
        }

        @media (max-width: 600px) {
            header {
                padding-top: 40px;
            }

            .control-panel {
                padding: 18px;
            }

            .category-button {
                flex-grow: 1;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>ACE Cloud Service Explorer</h1>

    <p>
        Explore commonly used AWS cloud services and learn what they do,
        their categories, and practical use cases.
    </p>
</header>

<main class="container">

    <?php if ($connected): ?>

        <section class="control-panel">
            <div class="status-row">
                <div class="status">
                    <span class="status-dot"></span>
                    Connected to private Amazon S3
                </div>

                <div class="service-count">
                    <span id="visibleCount"><?= count($services) ?></span>
                    of <?= count($services) ?> services displayed
                </div>
            </div>

            <input
                type="search"
                id="searchInput"
                class="search-input"
                placeholder="Search AWS services or use cases..."
                aria-label="Search AWS services"
            >

            <div class="category-tabs">
                <button
                    type="button"
                    class="category-button active"
                    data-category="all"
                >
                    All Services
                </button>

                <?php foreach ($categories as $category): ?>
                    <button
                        type="button"
                        class="category-button"
                        data-category="<?= e(strtolower($category)) ?>"
                    >
                        <?= e($category) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="section-heading">
            <h2>AWS Services</h2>
            <p>
                The information below is loaded dynamically from
                <?= e($object) ?> in Amazon S3.
            </p>
        </section>

        <section class="services-grid" id="servicesGrid">

            <?php foreach ($services as $service): ?>

                <?php
                $name = $service['name'] ?? 'Unnamed Service';
                $category = $service['category'] ?? 'Other';
                $description = $service['description'] ?? 'No description available.';
                $useCase = $service['use_case'] ?? 'No use case available.';

                $searchText = strtolower(
                    $name . ' ' . $category . ' ' . $description . ' ' . $useCase
                );
                ?>

                <article
                    class="service-card"
                    data-category="<?= e(strtolower($category)) ?>"
                    data-search="<?= e($searchText) ?>"
                >
                    <span class="category-label">
                        <?= e($category) ?>
                    </span>

                    <h3><?= e($name) ?></h3>

                    <p class="description">
                        <?= e($description) ?>
                    </p>

                    <p class="use-case">
                        <strong>Common use:</strong>
                        <?= e($useCase) ?>
                    </p>
                </article>

            <?php endforeach; ?>

        </section>

        <div class="no-results" id="noResults">
            No matching AWS services were found.
        </div>

    <?php else: ?>

        <div class="error-message">
            <strong>Connection error:</strong>
            <?= e($errorMessage) ?>
        </div>

    <?php endif; ?>

</main>

<footer>
    ACE Cloud Service Explorer |
    Data source: Private Amazon S3 bucket |
    <?= date('Y') ?>
</footer>

<script>
    const searchInput = document.getElementById('searchInput');
    const categoryButtons = document.querySelectorAll('.category-button');
    const serviceCards = document.querySelectorAll('.service-card');
    const visibleCount = document.getElementById('visibleCount');
    const noResults = document.getElementById('noResults');

    let selectedCategory = 'all';

    function filterServices() {
        const searchValue = searchInput.value.toLowerCase().trim();
        let numberVisible = 0;

        serviceCards.forEach(card => {
            const cardCategory = card.dataset.category;
            const cardSearchText = card.dataset.search;

            const categoryMatches =
                selectedCategory === 'all' ||
                cardCategory === selectedCategory;

            const searchMatches =
                cardSearchText.includes(searchValue);

            const shouldDisplay = categoryMatches && searchMatches;

            card.style.display = shouldDisplay ? 'block' : 'none';

            if (shouldDisplay) {
                numberVisible++;
            }
        });

        visibleCount.textContent = numberVisible;
        noResults.style.display = numberVisible === 0 ? 'block' : 'none';
    }

    categoryButtons.forEach(button => {
        button.addEventListener('click', () => {
            categoryButtons.forEach(item => {
                item.classList.remove('active');
            });

            button.classList.add('active');
            selectedCategory = button.dataset.category;

            filterServices();
        });
    });

    searchInput.addEventListener('input', filterServices);
</script>

</body>
</html>
