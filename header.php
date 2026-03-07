<?php
// -----------------------------------------------------------------------------
//  header.php
// -----------------------------------------------------------------------------

$darkClass = '';
if (isset($_COOKIE['settings'])) {
    $cookieSettings = json_decode($_COOKIE['settings'], true);
    if (is_array($cookieSettings) && (int)($cookieSettings['darkmode'] ?? 0) === 1) {
        $darkClass = 'dark';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0c82d8">
    <title>TRAMANN LINGUA</title>
    <link rel="icon" type="image/png" href="../logos/favicon.png">
    <link rel="stylesheet" href="style.css">
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body class="<?php echo $darkClass; ?>">
