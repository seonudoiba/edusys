<?php
/*
 * The course registration form (Course_registration::form_data), one page per student: the school's heading,
 * the student's details and photo, the courses with units, the total, and signature and approval lines.
 * Opened from the student portal and from Course Registrations (one or many, to print or save as PDF).
 */
$e = function ($v) { return html_escape((string) $v); };
$CI = &get_instance();
$kinds = array('normal' => '', 'elective' => 'Elective', 'carry_over' => 'Carry-over', 'extra' => 'Extra');
$when = function ($d) { return $d ? date('j M Y', strtotime($d)) : ''; };
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Course registration form</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#e5e7eb;font-family:Arial,Helvetica,sans-serif;color:#111827;font-size:13px}
.bar{position:sticky;top:0;background:#0f172a;color:#fff;padding:10px 20px;display:flex;justify-content:space-between;align-items:center;z-index:2}
.bar button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-weight:700;cursor:pointer}
.page{width:210mm;min-height:297mm;margin:16px auto;background:#fff;padding:14mm 14mm 12mm;position:relative;box-shadow:0 4px 20px rgba(0,0,0,.15)}
.head{display:flex;align-items:center;gap:14px;border-bottom:2px solid #111827;padding-bottom:8px}
.head img{width:64px;height:64px;object-fit:contain}
.head h1{margin:0;font-size:18px;text-transform:uppercase;letter-spacing:.02em}
.head p{margin:2px 0 0;color:#374151}
.title{text-align:center;font-weight:800;font-size:15px;letter-spacing:.08em;margin:12px 0 10px;text-transform:uppercase}
.who{display:flex;gap:14px;align-items:flex-start}
.who table{flex:1;border-collapse:collapse}
.who td{padding:3px 6px;vertical-align:top}
.who td:first-child{font-weight:700;width:30%;white-space:nowrap}
.photo{width:30mm;height:36mm;border:1px solid #9ca3af;object-fit:cover;display:block}
.nophoto{width:30mm;height:36mm;border:1px dashed #9ca3af;display:flex;align-items:center;justify-content:center;color:#9ca3af;font-size:11px;text-align:center}
.courses{width:100%;border-collapse:collapse;margin-top:12px}
.courses th,.courses td{border:1px solid #9ca3af;padding:5px 7px;text-align:left}
.courses th{background:#f3f4f6;font-size:12px;text-transform:uppercase}
.courses td.n,.courses th.n{text-align:center;width:34px}
.courses td.u,.courses th.u{text-align:center;width:56px}
.courses tfoot td{font-weight:800}
.status{margin-top:10px;padding:6px 10px;border:1px solid #d1d5db;background:#f9fafb}
.signs{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:34px}
.signs div{border-top:1px solid #111827;padding-top:5px;text-align:center;font-size:12px}
.signs small{display:block;color:#4b5563;margin-top:2px}
.foot{position:absolute;left:14mm;right:14mm;bottom:8mm;display:flex;justify-content:space-between;color:#6b7280;font-size:11px}
@media print{body{background:#fff}.bar{display:none}.page{margin:0;box-shadow:none;page-break-after:always}.page:last-child{page-break-after:auto}@page{size:A4;margin:0}}
</style>
</head>
<body>
<div class="bar"><span>Course registration form<?php echo count($regs) > 1 ? 's (' . count($regs) . ')' : ''; ?></span><button type="button" onclick="window.print()">Print / save as PDF</button></div>
<?php foreach ($regs as $f) { $r = $f['reg']; $s = $f['student']; $total = 0; ?>
<div class="page">
    <div class="head">
        <?php if (!empty($f['school']['image'])) { ?><img src="<?php echo $e(base_url('uploads/school_content/logo/' . $f['school']['image'])); ?>" alt=""><?php } ?>
        <div><h1><?php echo $e($f['school']['name']); ?></h1><p><?php echo $e($f['school']['address']); ?></p></div>
    </div>
    <div class="title">Course Registration Form</div>
    <div class="who">
        <table>
            <tr><td>Name</td><td><?php echo $e(strtoupper($s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename'])); ?></td></tr>
            <tr><td><?php echo $e(Institution::term('matric_no')); ?></td><td><?php echo $e($s['admission_no']); ?></td></tr>
            <tr><td><?php echo $e(Institution::term('faculty')); ?></td><td><?php echo $e($f['programme']['faculty']); ?></td></tr>
            <tr><td>Department</td><td><?php echo $e($f['programme']['department']); ?></td></tr>
            <tr><td>Programme</td><td><?php echo $e($f['programme']['name']); ?></td></tr>
            <tr><td>Level</td><td><?php echo $e($f['level']); ?></td></tr>
            <tr><td>Session / semester</td><td><?php echo $e($f['semester']['session'] . ' · ' . $f['semester']['name']); ?></td></tr>
        </table>
        <?php if (!empty($s['image'])) { ?><img class="photo" src="<?php echo $e($CI->media_storage->getImageURL($s['image'])); ?>" alt=""><?php } else { ?><div class="nophoto">Passport photograph</div><?php } ?>
    </div>
    <table class="courses">
        <thead><tr><th class="n">S/N</th><th>Course code</th><th>Course title</th><th class="u">Units</th><th>Remark</th></tr></thead>
        <tbody>
        <?php foreach ($r['courses'] as $i => $c) { $total += (int) $c['units']; ?>
            <tr><td class="n"><?php echo $i + 1; ?></td><td><?php echo $e($c['code']); ?></td><td><?php echo $e($c['title']); ?></td><td class="u"><?php echo (int) $c['units']; ?></td><td><?php echo $e($kinds[$c['kind']] ?? ''); ?></td></tr>
        <?php } ?>
        </tbody>
        <tfoot><tr><td colspan="3" style="text-align:right">Total units</td><td class="u"><?php echo $total; ?></td><td></td></tr></tfoot>
    </table>
    <div class="status">
        Status: <b><?php echo $e(Course_registration::STATUSES[$r['status']] ?? $r['status']); ?></b>
        <?php if ($r['submitted_at']) { ?> · submitted <?php echo $e($when($r['submitted_at'])); ?><?php } ?>
        <?php if ($f['adviser']) { ?> · level adviser: <?php echo $e($f['adviser'] . ', ' . $when($r['adviser_at'])); ?><?php } ?>
        <?php if ($f['approver'] && $r['status'] === 'approved') { ?> · approved by <?php echo $e($f['approver'] . ', ' . $when($r['approved_at'])); ?><?php } ?>
        <?php if (!empty($r['is_late'])) { ?> · <b>late registration</b><?php } ?>
    </div>
    <div class="signs">
        <div>Student's signature &amp; date</div>
        <div>Level adviser<?php if ($f['adviser']) { ?><small><?php echo $e($f['adviser']); ?></small><?php } ?></div>
        <div>Head of department</div>
    </div>
    <div class="foot"><span>Printed <?php echo date('j M Y, g:i a'); ?></span><span><?php echo $e($s['admission_no']); ?></span></div>
</div>
<?php } ?>
</body>
</html>
