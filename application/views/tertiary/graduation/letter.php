<?php
/*
 * Notification of result (tertiary/Graduation::letter), TERTIARY_PLAN.md 13.2: one page per graduand on the
 * registrar's letterhead with the school's name in microtext behind, the award and class "with effect from" the
 * Senate approval date, the signatory from the settings, the validity line and a QR code to verify/result/<code>.
 */
$e = function ($v) { return html_escape((string) $v); };
$logo = !empty($school['image']) ? base_url('uploads/school_content/logo/' . $school['image']) : '';
$micro = str_repeat(strtoupper($school['name']) . ' · ', 2500);
$years = (int) ($settings['nr_valid_years'] ?? 2);
$words = array(1 => 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten');
$ordinal = function ($ts) { $d = (int) date('j', $ts); $s = ($d % 100 >= 11 && $d % 100 <= 13) ? 'th' : (array('th', 'st', 'nd', 'rd')[$d % 10] ?? 'th'); return $d . $s . ' ' . date('F, Y', $ts); };
$exam = array('university' => 'UNIVERSITY DEGREE EXAMINATION', 'polytechnic' => 'DIPLOMA EXAMINATION', 'college_education' => 'NCE EXAMINATION', 'monotechnic' => 'DIPLOMA EXAMINATION');
$type = Institution::type();
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Notification of result</title>
<style>
body{margin:0;background:#e5e7eb;font-family:'Times New Roman',Georgia,serif;color:#111;font-size:14.5px;line-height:1.55}
.bar{position:sticky;top:0;background:#0f172a;color:#fff;padding:9px 18px;display:flex;justify-content:space-between;align-items:center;font-family:Arial,sans-serif;z-index:3}
.bar button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-weight:700;cursor:pointer}
.page{position:relative;width:210mm;height:297mm;margin:14px auto;background:#fff;padding:14mm 16mm 14mm 24mm;box-sizing:border-box;overflow:hidden;page-break-after:always}
.micro{position:absolute;inset:0;font:5px/6px Arial,sans-serif;color:rgba(30,64,175,.09);word-break:break-all;overflow:hidden;pointer-events:none;letter-spacing:.3px}
.band{position:absolute;left:0;top:0;bottom:0;width:9mm;background:linear-gradient(#1e3a8a,#15803d)}
.page > *:not(.micro):not(.band):not(.foot){position:relative}
.head{display:flex;gap:14px;align-items:center;border-bottom:2px solid #1e3a8a;padding-bottom:8px}
.head img{width:70px;height:70px;object-fit:contain}
.head h1{margin:0;font:700 20px Arial,sans-serif;text-transform:uppercase;color:#1e3a8a}
.head p{margin:1px 0 0;font:12px Arial,sans-serif}
.ref{display:flex;justify-content:space-between;margin:14px 0 10px;font-weight:700}
h2{text-align:center;font-size:14.5px;margin:14px 0 2px;text-decoration:underline}
h3{text-align:center;font-size:15px;margin:0 0 12px;letter-spacing:.06em}
.sign{margin-top:30px;display:flex;justify-content:space-between;align-items:flex-end}
.sign .who b{display:block}
.qr{text-align:center;font:9.5px Arial,sans-serif;color:#374151}
.qr img,.qr canvas{width:28mm!important;height:28mm!important;image-rendering:pixelated;display:block;margin:0 auto 3px}
.valid{margin-top:18px;font-style:italic;font-size:13px}
.foot{position:absolute;left:24mm;right:16mm;bottom:9mm;border-top:1px solid #cbd5e1;padding-top:4px;font:10.5px Arial,sans-serif;color:#475569;text-align:center}
@media print{body{background:#fff}.bar{display:none}.page{margin:0}@page{size:A4;margin:0}}
</style></head><body>
<div class="bar"><span>Notification of result · <?php echo count($rows); ?> letter<?php echo count($rows) === 1 ? '' : 's'; ?></span><button type="button" onclick="window.print()">Print / save as PDF</button></div>
<?php foreach ($rows as $g) { $verify = site_url('verify/result/' . $g['code']); $title = strtolower((string) $g['gender']) === 'female' ? 'Miss' : 'Mr.'; ?>
<div class="page">
    <div class="micro" aria-hidden="true"><?php echo $e($micro); ?></div><div class="band"></div>
    <div class="head"><?php if ($logo) { ?><img src="<?php echo $e($logo); ?>" alt=""><?php } ?>
        <div><h1><?php echo $e($school['name']); ?></h1><p><b>OFFICE OF THE REGISTRAR</b></p><p><?php echo $e($school['address']); ?></p><p><?php echo $e(trim($school['email'] . ' · ' . $school['phone'], ' ·')); ?></p></div></div>
    <div class="ref"><span><?php echo $e($g['admission_no']); ?></span><span><?php echo $e(date('j F, Y')); ?></span></div>
    <p><?php echo $e($title . ' ' . strtoupper($g['lastname']) . ' ' . trim($g['firstname'] . ' ' . $g['middlename'])); ?>,<br>Department of <?php echo $e($g['department']); ?>,<br><?php echo $e($school['name']); ?>.</p>
    <h2><?php echo $e(($exam[$type] ?? 'FINAL EXAMINATION') . ' – ' . $g['session'] . ' ACADEMIC SESSION'); ?></h2>
    <h3>NOTIFICATION OF RESULT</h3>
    <p>I am pleased to inform you that you were successful in the Final Examination for the <?php echo $e($g['award_title'] ?: $g['programme']); ?> held in the <?php echo $e($g['session']); ?> Academic Session.</p>
    <p>Consequently, the <?php echo $type === 'university' ? 'Senate' : 'Academic Board'; ?> of the <?php echo $e($school['name']); ?> has awarded you the <b><?php echo $e($g['award_title'] ?: $g['programme']); ?><?php echo $g['class_of_degree'] ? ' – ' . $e(strtoupper($g['class_of_degree'])) : ''; ?></b>
        with effect from <b><?php echo $e($ordinal(strtotime($g['senate_date']))); ?></b>.</p>
    <p>Please accept my congratulations.</p>
    <div class="sign">
        <div class="who"><br><br>
            <b><?php echo $e($settings['nr_signatory_name'] ?? ''); ?></b>
            <?php echo $e($settings['nr_signatory_title'] ?? ''); ?><?php if (!empty($settings['nr_signatory_unit'])) { ?><br><?php echo $e($settings['nr_signatory_unit']); ?><?php } ?><br>For: Registrar</div>
        <div class="qr"><div class="idc-qr-img" data-qr="<?php echo $e($verify); ?>" style="width:28mm;height:28mm;margin:0 auto"></div>Scan to verify<br><?php echo $e($g['code']); ?></div>
    </div>
    <?php if ($years > 0) { ?><p class="valid">This Notification of Result is valid for <?php echo $e(($words[$years] ?? $years) . ' (' . $years . ')'); ?> year<?php echo $years === 1 ? '' : 's'; ?> from the date of issuance.</p><?php } ?>
    <div class="foot"><?php echo $e($school['name']); ?> · Check this letter at <?php echo $e($verify); ?></div>
</div>
<?php } ?>
<script src="<?php echo base_url('backend/js/vendor/qrcode-generator.min.js'); ?>"></script>
<script src="<?php echo base_url('backend/js/idcard.js'); ?>"></script>
<script>IdCard.drawQr(document);</script>
</body></html>
