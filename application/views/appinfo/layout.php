<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo html_escape($title); ?></title>
    <style>
        :root { color-scheme: light dark; }
        body { margin: 0; font: 17px/1.55 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: Canvas; color: CanvasText; }
        main { max-width: 720px; margin: 0 auto; padding: 32px 20px 64px; }
        h1 { font-size: 30px; line-height: 1.2; margin: 0 0 6px; }
        h2 { font-size: 20px; margin: 32px 0 8px; }
        .muted { opacity: .65; font-size: 15px; }
        li { margin: 4px 0; }
        a { color: #1e6fd9; }
        table { border-collapse: collapse; width: 100%; font-size: 15px; }
        th, td { text-align: left; vertical-align: top; padding: 8px 10px; border-bottom: 1px solid rgba(127,127,127,.3); }
    </style>
</head>
<body>
<main>
    <?php echo $body; ?>
    <p class="muted">Last updated <?php echo html_escape($updated); ?>.</p>
</main>
</body>
</html>
