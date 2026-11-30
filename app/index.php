<?php
date_default_timezone_set('America/Toronto');

// AWS configuration
$bucket = getenv('ACE_S3_BUCKET') ?: 'ace-cloud-explorer-2026';
$region = getenv('AWS_REGION') ?: 'us-east-1';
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
        . ' - --region '
        . escapeshellarg($region)
        . ' --only-show-errors 2>&1';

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
