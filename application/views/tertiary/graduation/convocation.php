<?php
/* Convocation list (tertiary/Graduation::convocation): approved graduands by programme and class of degree. */
$e = function ($v) { return html_escape((string) $v); };
$by = array();
foreach ($rows as $r) {
    $by[$r['award_title'] ?: $r['programme']][$r['class_of_degree'] ?: 'Pass'][] = $r;
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Convocation list</title>
<style>
body{margin:0;background:#e5e7eb;font-family:Arial,Helvetica,sans-serif;font-size:12.5px;color:#111}
.bar{position:sticky;top:0;background:#0f172a;color:#fff;padding:9px 18px;display:flex;justify-content:space-between;align-items:center}
.bar button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-weight:700;cursor:pointer}
.doc{width:210mm;margin:14px auto;background:#fff;padding:12mm;box-sizing:border-box}
h1{text-align:center;font-size:16px;text-transform:uppercase;margin:0}
.sub{text-align:center;margin:4px 0 12px;font-weight:700}
h2{font-size:14px;margin:16px 0 4px;border-bottom:2px solid #111}
h3{font-size:12.5px;margin:8px 0 3px;text-transform:uppercase;color:#334155}
table{width:100%;border-collapse:collapse;margin-bottom:6px}
th,td{border:1px solid #9ca3af;padding:3px 6px;text-align:left}
th{background:#f3f4f6}
@media print{body{background:#fff}.bar{display:none}.doc{margin:0;width:auto}@page{size:A4;margin:10mm}}
</style></head><body>
<div class="bar"><span>Convocation list</span><button type="button" onclick="window.print()">Print</button></div>
<div class="doc">
    <h1><?php echo $e($school['name']); ?></h1>
    <div class="sub">Convocation list · <?php echo $e($session); ?> · <?php echo count($rows); ?> graduand<?php echo count($rows) === 1 ? '' : 's'; ?></div>
    <?php foreach ($by as $prog => $classes) { ?>
        <h2><?php echo $e($prog); ?></h2>
        <?php foreach ($classes as $class => $list) { ?>
            <h3><?php echo $e($class); ?> (<?php echo count($list); ?>)</h3>
            <table><thead><tr><th>S/N</th><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Name</th><th>CGPA</th></tr></thead><tbody>
                <?php foreach ($list as $i => $r) { ?><tr><td><?php echo $i + 1; ?></td><td><?php echo $e($r['admission_no']); ?></td><td><?php echo $e(strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename'])); ?></td><td><?php echo $e(number_format((float) $r['cgpa'], 2)); ?></td></tr><?php } ?>
            </tbody></table>
        <?php } ?>
    <?php } ?>
    <?php if (!$rows) { ?><p>No graduands have been approved this session yet.</p><?php } ?>
</div>
</body></html>
