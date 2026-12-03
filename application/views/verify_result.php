<?php
/* Public check of a notification of result (Verify::result). Shows only what confirms a paper copy. */
$e = function ($v) { return html_escape((string) $v); };
$ok = $g && $g['status'] === 'approved' && !$g['revoked_at'];
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Result check · <?php echo $e($school['name']); ?></title>
<style>
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;padding:16px;box-sizing:border-box}
.card{background:#fff;border-radius:16px;box-shadow:0 20px 50px -24px rgba(15,23,42,.35);max-width:460px;width:100%;overflow:hidden}
.top{padding:18px 20px;display:flex;gap:12px;align-items:center;border-bottom:1px solid #e2e8f0}
.top img{width:48px;height:48px;object-fit:contain}
.top b{display:block;font-size:15px}
.badge{margin:18px 20px 6px;padding:12px 14px;border-radius:12px;font-weight:800;font-size:16px}
.badge.ok{background:#dcfce7;color:#166534}
.badge.no{background:#fee2e2;color:#991b1b}
dl{margin:8px 20px 20px;display:grid;grid-template-columns:auto 1fr;gap:8px 14px}
dt{color:#64748b;font-size:13px}
dd{margin:0;font-weight:700}
.note{margin:0 20px 18px;color:#64748b;font-size:12px}
</style></head><body>
<div class="card">
    <div class="top"><?php if (!empty($school['image'])) { ?><img src="<?php echo $e(base_url('uploads/school_content/logo/' . $school['image'])); ?>" alt=""><?php } ?>
        <div><b><?php echo $e($school['name']); ?></b><span><?php echo $e($school['address']); ?></span></div></div>
    <?php if ($ok) { ?>
        <div class="badge ok">✓ This notification of result is genuine</div>
        <dl>
            <dt>Name</dt><dd><?php echo $e(strtoupper($g['lastname']) . ', ' . trim($g['firstname'] . ' ' . $g['middlename'])); ?></dd>
            <dt><?php echo $e(Institution::term('matric_no')); ?></dt><dd><?php echo $e($g['admission_no']); ?></dd>
            <dt>Award</dt><dd><?php echo $e($g['award_title'] ?: $g['programme']); ?></dd>
            <?php if ($g['class_of_degree']) { ?><dt>Class</dt><dd><?php echo $e($g['class_of_degree']); ?></dd><?php } ?>
            <dt>With effect from</dt><dd><?php echo $e(date('j F Y', strtotime($g['senate_date']))); ?></dd>
            <dt>Code</dt><dd><?php echo $e($g['code']); ?></dd>
        </dl>
        <p class="note">Compare these details with the paper copy. Anything different means the copy was changed.</p>
    <?php } else { ?>
        <div class="badge no">✗ <?php echo $g ? 'This notification of result has been withdrawn' : 'No notification of result with this code'; ?></div>
        <p class="note">Code checked: <?php echo $e($code ?: '—'); ?>. Contact the registry of <?php echo $e($school['name']); ?> to confirm.</p>
    <?php } ?>
</div>
</body></html>
