<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Unsubscribed</title>
    <link rel="stylesheet" href="<?php echo base_url('backend/bootstrap/css/bootstrap.min.css'); ?>">
</head>
<body>
    <div class="container" style="max-width:520px;margin-top:80px;">
        <div class="alert alert-info">
            <h4>You have been unsubscribed.</h4>
            <p><strong><?php echo html_escape($email); ?></strong> will no longer receive newsletters from this school.</p>
        </div>
    </div>
</body>
</html>