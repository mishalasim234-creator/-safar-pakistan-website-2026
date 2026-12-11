
<?php
if (!isset($pageTitle)) {
    $pageTitle = "SAFAR PAKISTAN";
}

if (!isset($pageCSS)) {
    $pageCSS = "";
}

$cssVersion = time();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <!-- Global CSS -->
    <link rel="stylesheet"
          href="/SafarPakistan/assets/css/global.css?v=<?php echo $cssVersion; ?>">

    <!-- Page CSS -->
    <?php if ($pageCSS !== ""): ?>

        <link rel="stylesheet"
              href="/SafarPakistan/assets/css/<?php echo htmlspecialchars($pageCSS); ?>?v=<?php echo $cssVersion; ?>">

    <?php endif; ?>

</head>

<body>
