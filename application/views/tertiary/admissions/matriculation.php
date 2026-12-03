<?php
/* Matriculation list (tertiary/Admissions::matriculation): students enrolled through admissions this session. */
$e = function ($v) { return html_escape((string) $v); };
$by = array();
foreach ($rows as $r) {
    $by[$r['programme']][] = $r;
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Matriculation list</title>
<style>
body{margin:0;background:#e5e7eb;font-family:Arial,Helvetica,sans-serif;font-size:12.5px;color:#111}
.bar{position:sticky;top:0;background:#0f172a;color:#fff;padding:9px 18px;display:flex;justify-content:space-between;align-items:center}
.bar button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-weight:700;cursor:pointer}
.doc{width:210mm;margin:14px auto;background:#fff;padding:12mm}
h1{text-align:center;font-size:16px;text-transform:uppercase;margin:0}
.sub{text-align:center;margin:4px 0 12px;font-weight:700}
h2{font-size:13px;margin:14px 0 4px}
table{width:100%;border-collapse:collapse}
th,td{border:1px solid #9ca3af;padding:4px 6px;text-align:left}
th{background:#f3f4f6}
@media print{body{background:#fff}.bar{display:none}.doc{margin:0;width:auto}@page{size:A4;margin:10mm}}
</style></head><body>
<div class="bar"><span>Matriculation list</span><button type="button" onclick="window.print()">Print</button></div>
<div class="doc">
    <h1><?php echo $e($school['name']); ?></h1>
    <div class="sub">Matriculation list · <?php echo $e($session); ?> academic session · <?php echo count($rows); ?> student<?php echo count($rows) === 1 ? '' : 's'; ?></div>
    <?php foreach ($by as $prog => $list) { ?>
        <h2><?php echo $e($prog); ?> (<?php echo count($list); ?>)</h2>
        <table><thead><tr><th>S/N</th><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Name</th><th>Sex</th><th>Level</th><th>Entry</th><th>JAMB no</th></tr></thead><tbody>
            <?php foreach ($list as $i => $r) { ?><tr><td><?php echo $i + 1; ?></td><td><?php echo $e($r['admission_no']); ?></td><td><?php echo $e(strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename'])); ?></td>
                <td><?php echo $e($r['gender']); ?></td><td><?php echo $e($r['level']); ?></td><td><?php echo $r['entry_mode'] === 'direct_entry' ? 'DE' : 'UTME'; ?></td><td><?php echo $e($r['jamb_no']); ?></td></tr><?php } ?>
        </tbody></table>
    <?php } ?>
    <?php if (!$rows) { ?><p>No one has been enrolled through admissions this session yet.</p><?php } ?>
</div>
</body></html>
