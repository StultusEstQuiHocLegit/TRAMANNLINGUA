<?php
// -----------------------------------------------------------------------------
//  header.php
//
//  This file defines the HTML head section for the TRAMANN LINGUA website. It
//  sets sensible defaults for the character set, viewport, the page title and
//  includes the project’s stylesheet and Chart.js from a CDN. According to
//  Chart.js documentation, charts require only a canvas element and are
//  responsive by default, taking up the size of their container【957139356931088†L107-L110】.
//  A favicon is also linked as requested.
//
//  The body element receives a `dark` class when the dark mode cookie has
//  previously been set. This class drives theme‑specific colours in the
//  stylesheet.
// -----------------------------------------------------------------------------

// Determine whether the darkmode cookie is set ("1" means dark mode). When the
// cookie is not present or any other value, the light theme is applied.
$darkClass = (isset($_COOKIE['settings']) &&
              ($settings = json_decode($_COOKIE['settings'], true)) &&
              isset($settings['darkmode']) && $settings['darkmode'] == 1) ? 'dark' : '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TRAMANN LINGUA</title>
    <!-- Favicon for the project -->
    <link rel="icon" type="image/png" href="../logos/favicon.png">
    <!-- Main stylesheet -->
    <link rel="stylesheet" href="style.css">
    <!-- Chart.js CDN. By default Chart.js charts are responsive and occupy
         their container【957139356931088†L107-L110】. -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body class="<?php echo $darkClass; ?>">