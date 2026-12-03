<?php
/* Exam attendance sheet (tertiary/Exams::sheet): one page per venue, students by seat with photo and signature columns. */
$e = function ($v) { return html_escape((string) $v); };
$by = array();
foreach ($seats as $s) {
    $by[(int) $s['venue_id']][] = $s;
}
$CI = &get_instance();
$CI->load->library('media_storage');
$photo = function ($s) use ($CI) { // the same photo the statement of result uses; none: a blank box
    return !empty($s['image']) ? $CI->media_storage->getImageURL($s['image']) : '';
};
$head = function ($venue) use ($exam, $school, $invigilators, $e) {
    return '<div class="head"><h1>' . $e($school['name']) . '</h1><div class="sub">Examination attendance sheet · ' . $e($exam['session'] . ' · ' . $exam['semester']) . '</div>'
        . '<table class="meta"><tr><td><b>Course:</b> ' . $e($exam['code'] . ' · ' . $exam['title']) . ' (' . (int) $exam['credit_units'] . ' units)</td><td><b>Department:</b> ' . $e($exam['department']) . '</td></tr>'
        . '<tr><td><b>Date:</b> ' . $e(date('l j F Y', strtotime($exam['exam_date']))) . ', ' . $e(Tx_timetable::hm($exam['start_time'])) . ' (' . (int) $exam['duration_min'] . ' min)</td><td><b>Venue:</b> ' . $e($venue) . '</td></tr>'
        . '<tr><td colspan="2"><b>Invigilators:</b> ' . $e(implode(', ', array_filter($invigilators)) ?: '…………………………………………') . '</td></tr></table></div>';
};
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?php echo $e($exam['code']); ?> attendance sheet</title>
<style>
body{margin:0;background:#e5e7eb;font-family:Arial,Helvetica,sans-serif;font-size:11.5px;color:#111}
.bar{position:sticky;top:0;background:#0f172a;color:#fff;padding:9px 18px;display:flex;justify-content:space-between;align-items:center;z-index:2}
.bar button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-weight:700;cursor:pointer}
.page{width:210mm;min-height:297mm;margin:14px auto;background:#fff;padding:10mm;box-sizing:border-box;page-break-after:always}
h1{text-align:center;font-size:15px;text-transform:uppercase;margin:0}
.sub{text-align:center;margin:3px 0 8px;font-weight:700}
table{width:100%;border-collapse:collapse}
.meta td{padding:2px 0;border:0}
.list{margin-top:8px}
.list th,.list td{border:1px solid #6b7280;padding:3px 5px;text-align:left;vertical-align:middle}
.list th{background:#f3f4f6}
.list img{width:34px;height:40px;object-fit:cover;display:block}
.sig{width:30mm}
.foot{margin-top:14px;display:flex;justify-content:space-between;gap:20px}
.foot div{flex:1;border-top:1px solid #111;padding-top:3px;text-align:center}
.warn{border:1px solid #b91c1c;color:#7f1d1d;border-radius:6px;padding:6px 8px;margin-top:10px}
@media print{body{background:#fff}.bar{display:none}.page{margin:0;width:auto;min-height:auto;padding:0}@page{size:A4;margin:9mm}}
</style></head><body>
<div class="bar"><span><?php echo $e($exam['code']); ?> attendance sheet · <?php echo count($seats); ?> seated</span><button type="button" onclick="window.print()">Print</button></div>
<?php if (!$seats) { ?><div class="page"><?php echo $head('—'); ?><p class="warn">No seats have been given for this exam yet. Give the seats on the Exam Timetable first.</p></div><?php } ?>
<?php foreach ($by as $vid => $list) { ?>
    <div class="page"><?php echo $head($venues[$vid] ?? ''); ?>
        <table class="list"><thead><tr><th>Seat</th><th>Photo</th><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Name</th><th>Answer booklet no.</th><th class="sig">Signature in</th><th class="sig">Signature out</th></tr></thead><tbody>
            <?php foreach ($list as $s) { ?><tr><td><b><?php echo (int) $s['seat_no']; ?></b></td><td><?php if ($photo($s) !== '') { ?><img src="<?php echo $e($photo($s)); ?>" alt="" onerror="this.style.visibility='hidden'"><?php } ?></td><td><?php echo $e($s['admission_no']); ?></td>
                <td><?php echo $e(strtoupper($s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename'])); ?></td><td></td><td></td><td></td></tr><?php } ?>
        </tbody></table>
        <div class="foot"><div>Chief invigilator: name and signature</div><div>Number present ……… · absent ………</div></div>
    </div>
<?php } ?>
<?php if ($barred) { ?>
    <div class="page"><?php echo $head('All venues'); ?>
        <p class="warn"><b>Not to sit this exam</b> (lecture attendance below the minimum and not allowed). They have no seat.</p>
        <table class="list"><thead><tr><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Name</th><th>Attendance</th></tr></thead><tbody>
            <?php foreach ($barred as $s) { $a = $att[(int) $s['id']]; ?><tr><td><?php echo $e($s['admission_no']); ?></td><td><?php echo $e(strtoupper($s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename'])); ?></td><td><?php echo (int) $a['attended'] . ' of ' . (int) $a['counted'] . ' (' . $e($a['percent']) . '%)'; ?></td></tr><?php } ?>
        </tbody></table>
    </div>
<?php } ?>
</body></html>
