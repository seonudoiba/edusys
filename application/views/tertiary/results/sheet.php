<?php
/* Master mark sheet (Senate broadsheet) of a programme and level for a semester (tertiary/Results::sheet). */
$e = function ($v) { return html_escape((string) $v); };
$unpublished = count(array_filter($courses, function ($c) { return $c['stage'] !== 'published'; }));
$n = function ($v) { return $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); };
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Master mark sheet</title>
<style>
body{margin:0;font-family:Arial,Helvetica,sans-serif;font-size:11px;color:#111;background:#e5e7eb}
.bar{position:sticky;top:0;background:#0f172a;color:#fff;padding:8px 16px;display:flex;justify-content:space-between;align-items:center}
.bar button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:7px 12px;font-weight:700;cursor:pointer}
.sheet{background:#fff;margin:12px;padding:12px 14px;overflow:auto}
h1{font-size:15px;margin:0;text-transform:uppercase;text-align:center}
.sub{text-align:center;margin:3px 0 10px;font-weight:700}
table{border-collapse:collapse;width:100%}
th,td{border:1px solid #6b7280;padding:3px 4px;text-align:center;white-space:nowrap}
th{background:#f3f4f6}
td.l{text-align:left}
.f{color:#b91c1c;font-weight:700}
.note{margin-top:8px;color:#374151}
.sig{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-top:30px}
.sig div{border-top:1px solid #111;padding-top:4px;text-align:center}
@media print{body{background:#fff}.bar{display:none}.sheet{margin:0;padding:0}@page{size:A4 landscape;margin:8mm}}
</style></head><body>
<div class="bar"><span>Master mark sheet</span><button type="button" onclick="window.print()">Print</button></div>
<div class="sheet">
    <h1><?php echo $e($school['name']); ?></h1>
    <div class="sub"><?php echo $e($p['faculty'] . ' · Department of ' . $p['department']); ?><br><?php echo $e($p['name'] . ' · ' . $level . ' · ' . $sem['name'] . ', ' . $sem['session']); ?> · MASTER MARK SHEET</div>
    <table>
        <thead>
            <tr><th rowspan="2">S/N</th><th rowspan="2"><?php echo $e(Institution::term('matric_no')); ?></th><th rowspan="2">Name</th>
                <?php foreach ($courses as $c) { ?><th><?php echo $e($c['code']); ?></th><?php } ?>
                <th rowspan="2">TCU</th><th rowspan="2">TCE</th><th rowspan="2">TGP</th><th rowspan="2">GPA</th><th rowspan="2">CGPA</th><th rowspan="2">Remarks</th></tr>
            <tr><?php foreach ($courses as $c) { ?><th><?php echo (int) $c['units']; ?> u</th><?php } ?></tr>
        </thead>
        <tbody>
        <?php $i = 0; foreach ($students as $s) { $i++; ?>
            <tr><td><?php echo $i; ?></td><td class="l"><?php echo $e($s['matric']); ?></td><td class="l"><?php echo $e($s['name']); ?></td>
                <?php foreach ($courses as $cid => $c) { $cell = $s['cells'][$cid] ?? null; ?>
                    <td class="<?php echo $cell && $cell['letter'] === 'F' ? 'f' : ''; ?>"><?php echo $cell ? ($cell['total'] === null ? '—' : $e($n($cell['total']) . ' ' . $cell['letter'])) : ''; ?></td>
                <?php } ?>
                <td><?php echo (int) $s['tcu']; ?></td><td><?php echo (int) $s['tce']; ?></td><td><?php echo $e($n($s['tgp'])); ?></td>
                <td><b><?php echo number_format($s['gpa'], 2); ?></b></td><td><b><?php echo number_format($s['cgpa'], 2); ?></b></td>
                <td class="l"><?php echo $s['fails'] ? 'Carry-over: ' . $e(implode(', ', $s['fails'])) : 'Pass'; ?></td></tr>
        <?php } ?>
        <?php if (!$students) { ?><tr><td colspan="<?php echo count($courses) + 9; ?>">No students of this programme and level registered this semester.</td></tr><?php } ?>
        </tbody>
    </table>
    <p class="note">TCU: units registered and counted · TCE: units passed · TGP: units × grade point · GPA = TGP ÷ TCU · CGPA: all semesters
        (<?php echo $mode === 'latest' ? 'latest attempt of a retaken course' : 'every attempt'; ?>). <?php if ($unpublished) { ?><b><?php echo $unpublished; ?> course<?php echo $unpublished === 1 ? ' is' : 's are'; ?> not published yet: the figures may change.</b><?php } ?></p>
    <div class="sig"><div>Head of Department</div><div>Dean</div><div>Examinations Officer</div><div>Chairman, Senate / Academic Board</div></div>
</div>
</body></html>
