<?php
/*
 * Statement of result (FUNAAB's layout, TERTIARY_PLAN.md 13.1): one page per academic session with both
 * semesters; Course Code, Course Title, Unit, Point (units × grade point), Grade; per semester the units
 * obtainable, units obtained, GPA and CGPA; the class of degree after the final semester of a graduate.
 * $d: Tertiary_results::document_data().
 */
$e = function ($v) { return html_escape((string) $v); };
$CI = &get_instance();
$s = $d['student'];
$rec = $d['rec'];
$logo = !empty($d['school']['image']) ? base_url('uploads/school_content/logo/' . $d['school']['image']) : '';
$photo = !empty($s['image']) ? $CI->media_storage->getImageURL($s['image']) : '';
$graduated = $rec && $rec['status'] === 'graduated';
$first = true;
$pts = function ($v) { return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); };
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Statement of result</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#e5e7eb;font-family:Arial,Helvetica,sans-serif;color:#111;font-size:12.5px}
.bar{position:sticky;top:0;background:#0f172a;color:#fff;padding:9px 18px;display:flex;justify-content:space-between;align-items:center;z-index:3}
.bar button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-weight:700;cursor:pointer}
.page{width:210mm;min-height:297mm;margin:14px auto;background:#fff;padding:12mm 14mm 16mm;position:relative;overflow:hidden}
.wm{position:absolute;left:50%;top:52%;width:120mm;transform:translate(-50%,-50%);opacity:.07;pointer-events:none}
.page > *:not(.wm):not(.photo):not(.foot){position:relative}
.top{display:flex;align-items:center;gap:12px}
.top img.crest{width:70px;height:70px;object-fit:contain}
.top h1{margin:0;font-size:17px;text-transform:uppercase}
.top p{margin:2px 0 0;font-weight:700}
.photo{position:absolute;right:14mm;top:27mm;width:28mm;height:32mm;border:1px solid #9ca3af;object-fit:cover}
.photo.empty{display:flex;align-items:center;justify-content:center;color:#9ca3af;font-size:10px}
.hdr{margin:12px 0 6px}
.hdr .t{font-weight:800}
.hdr table td{padding:2px 10px 2px 0}
.hdr table td:first-child{font-weight:800;text-transform:uppercase;white-space:nowrap}
h3{margin:12px 0 4px;font-size:12.5px;text-transform:uppercase}
.c{width:100%;border-collapse:collapse}
.c th,.c td{border:1px solid #6b7280;padding:3px 7px}
.c th{background:#f9fafb}
.c td.n,.c th.n{text-align:center;width:52px}
.sum{margin:6px 0 4px 34%;width:56%}
.sum td{padding:2px 4px}
.sum td:last-child{text-align:right;font-weight:700;width:60px}
.remark{margin-top:14px;font-weight:800;text-transform:uppercase}
.foot{position:absolute;left:14mm;right:14mm;bottom:8mm;display:flex;justify-content:space-between;font-size:11px}
.foot i{color:#374151}
.reg{margin-top:20px;font-style:italic}
@media print{body{background:#fff}.bar{display:none}.page{margin:0;page-break-after:always}.page:last-child{page-break-after:auto}@page{size:A4;margin:0}}
</style></head><body>
<div class="bar"><span>Statement of result: <?php echo $e($s['admission_no']); ?></span><button type="button" onclick="window.print()">Print / save as PDF</button></div>
<?php if (!$d['st']['sessions']) { ?><div class="page"><p>No published results yet.</p></div><?php } ?>
<?php foreach ($d['st']['sessions'] as $session => $sems) { $lvl = $sems[0]['level']; ?>
<div class="page">
    <?php if ($logo) { ?><img class="wm" src="<?php echo $e($logo); ?>" alt=""><?php } ?>
    <?php if ($first) { ?>
        <div class="top"><?php if ($logo) { ?><img class="crest" src="<?php echo $e($logo); ?>" alt=""><?php } ?>
            <div><h1><?php echo $e($d['school']['name']); ?></h1><p><?php echo $e($d['school']['address']); ?></p><p>OFFICE OF THE REGISTRAR</p></div></div>
        <?php if ($photo) { ?><img class="photo" src="<?php echo $e($photo); ?>" alt=""><?php } else { ?><div class="photo empty">Photograph</div><?php } ?>
        <div class="hdr"><div class="t">STATEMENT OF RESULT</div>
            <table><tr><td><?php echo $e($session); ?></td><td><b>Academic Session</b></td></tr>
                <tr><td>Name:</td><td><?php echo $e(strtoupper($s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename'])); ?></td></tr>
                <tr><td><?php echo $e(Institution::term('matric_no')); ?>:</td><td><?php echo $e($s['admission_no']); ?> &nbsp; <b><?php echo $e($lvl); ?></b></td></tr>
                <tr><td>Degree option:</td><td><?php echo $e(strtoupper($rec ? $rec['programme'] : '')); ?></td></tr></table></div>
    <?php } else { ?>
        <div class="hdr"><table><tr><td>Statement of result</td><td><b><?php echo $e($session); ?></b> Academic Session</td></tr>
            <tr><td>Degree option:</td><td><?php echo $e(strtoupper($rec ? $rec['programme'] : '')); ?> &nbsp; <b><?php echo $e(Institution::term('matric_no')); ?>:</b> <?php echo $e($s['admission_no']); ?> &nbsp; <b>Level:</b> <?php echo $e($lvl); ?></td></tr></table></div>
    <?php } $first = false; ?>
    <?php foreach ($sems as $sem) { $r = $sem['result']; ?>
        <h3><?php echo $e($sem['semester']); ?></h3>
        <table class="c"><thead><tr><th>Course Code</th><th>Course Title</th><th class="n">Unit</th><th class="n">Point</th><th class="n">Grade</th></tr></thead><tbody>
            <?php foreach ($sem['courses'] as $c) { $counted = in_array($c['score_status'], Tertiary_results::COUNTED, true); ?>
                <tr><td><?php echo $e($c['code']); ?></td><td><?php echo $e(strtoupper($c['title'])); ?></td><td class="n"><?php echo (int) $c['units']; ?></td>
                    <td class="n"><?php echo $counted ? $e($pts((int) $c['units'] * (float) $c['point'])) : '—'; ?></td><td class="n"><?php echo $e($c['letter']); ?></td></tr>
            <?php } ?>
        </tbody></table>
        <?php if ($r) { ?>
        <table class="sum">
            <tr><td>Total Semester Units Obtainable</td><td><?php echo (int) $r['tcu']; ?></td></tr>
            <tr><td>Number of Units Obtained</td><td><?php echo (int) $r['tce']; ?></td></tr>
            <tr><td>Grade Point Average (G.P.A.)</td><td><?php echo number_format((float) $r['gpa'], 2); ?></td></tr>
            <tr><td>Cumulative Grade Point Average (C.G.P.A.)</td><td><?php echo number_format((float) $r['cgpa'], 2); ?></td></tr>
        </table>
        <?php } ?>
    <?php } ?>
    <div class="reg">Registrar</div>
    <?php if ($graduated && $session === array_key_last($d['st']['sessions']) && $d['st']['class']) { ?>
        <div class="remark">Passed, with <?php echo $e($d['st']['class']); ?></div>
    <?php } ?>
    <div class="foot"><i>Printed: <?php echo date('n/j/Y g:i:s A'); ?></i><span>NB: This is not a replacement for the official Transcript.</span></div>
</div>
<?php } ?>
</body></html>
