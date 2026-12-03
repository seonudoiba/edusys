<?php
/* Lecture timetable to print (tertiary/Timetable::printable): days down, times across. */
$e = function ($v) { return html_escape((string) $v); };
$by_day = array();
foreach ($slots as $s) {
    $by_day[(int) $s['day']][] = $s;
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Lecture timetable</title>
<style>
body{margin:0;background:#e5e7eb;font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#111}
.bar{position:sticky;top:0;background:#0f172a;color:#fff;padding:9px 18px;display:flex;justify-content:space-between;align-items:center}
.bar button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-weight:700;cursor:pointer}
.doc{width:277mm;margin:14px auto;background:#fff;padding:10mm;box-sizing:border-box}
h1{text-align:center;font-size:16px;text-transform:uppercase;margin:0}
.sub{text-align:center;margin:4px 0 12px;font-weight:700}
table{width:100%;border-collapse:collapse}
th,td{border:1px solid #9ca3af;padding:5px 6px;text-align:left;vertical-align:top}
th{background:#f3f4f6;width:90px}
.s{display:inline-block;border:1px solid #cbd5e1;border-radius:5px;padding:3px 6px;margin:2px;min-width:120px}
.s b{display:block}
@media print{body{background:#fff}.bar{display:none}.doc{margin:0;width:auto}@page{size:A4 landscape;margin:8mm}}
</style></head><body>
<div class="bar"><span>Lecture timetable</span><button type="button" onclick="window.print()">Print</button></div>
<div class="doc">
    <h1><?php echo $e($school['name']); ?></h1>
    <div class="sub">Lecture timetable · <?php echo $e($sem['session'] . ' · ' . $sem['name']); ?><?php echo $for !== '' ? ' · ' . $e($for) : ''; ?></div>
    <table><tbody>
        <?php foreach (Tx_timetable::DAYS as $d => $dname) { if ($d > 5 && empty($by_day[$d])) { continue; } ?>
            <tr><th><?php echo $e($dname); ?></th><td>
                <?php foreach ($by_day[$d] ?? array() as $s) { ?><span class="s"><?php echo $e(Tx_timetable::hm($s['start_time']) . '–' . Tx_timetable::hm($s['end_time'])); ?><b><?php echo $e($s['code']); ?><?php echo $s['kind'] !== 'lecture' ? ' (' . $e(Tx_timetable::KINDS[$s['kind']]) . ')' : ''; ?></b><?php echo $e($s['venue'] ?: ''); ?><br><?php echo $e(trim($s['staff_name'] . ' ' . $s['staff_surname'])); ?></span><?php } ?>
                <?php if (empty($by_day[$d])) { ?><span style="color:#9ca3af">—</span><?php } ?>
            </td></tr>
        <?php } ?>
    </tbody></table>
</div>
</body></html>
