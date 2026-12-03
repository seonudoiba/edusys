<?php
/*
 * Offer of provisional admission (Welcome::admission_letter): the registrar's letter to an applicant offered a
 * place, with the programme, level, session, entry mode, the acceptance fee and the documents for clearance.
 */
$e = function ($v) { return html_escape((string) $v); };
$logo = !empty($school['image']) ? base_url('uploads/school_content/logo/' . $school['image']) : '';
$name = strtoupper($app['lastname']) . ' ' . trim($app['firstname'] . ' ' . $app['middlename']);
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admission letter</title>
<style>
body{margin:0;background:#e5e7eb;font-family:Georgia,'Times New Roman',serif;color:#111;font-size:14px;line-height:1.55}
.bar{position:sticky;top:0;background:#0f172a;color:#fff;padding:9px 18px;display:flex;justify-content:space-between;align-items:center;font-family:Arial,sans-serif}
.bar button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-weight:700;cursor:pointer}
.page{width:210mm;min-height:297mm;margin:14px auto;background:#fff;padding:16mm 18mm;box-sizing:border-box}
.head{display:flex;gap:14px;align-items:center;border-bottom:3px double #111;padding-bottom:10px}
.head img{width:72px;height:72px;object-fit:contain}
.head h1{margin:0;font-size:19px;text-transform:uppercase;font-family:Arial,sans-serif}
.head p{margin:2px 0 0;font-family:Arial,sans-serif;font-size:12.5px}
.meta{display:flex;justify-content:space-between;margin:14px 0}
h2{font-size:15px;text-decoration:underline;text-transform:uppercase;margin:16px 0 10px}
ol{padding-left:20px}
.sign{margin-top:40px}
.sign b{display:block}
@media print{body{background:#fff}.bar{display:none}.page{margin:0}@page{size:A4;margin:0}}
</style></head><body>
<div class="bar"><span>Admission letter: <?php echo $e($app['reference_no']); ?></span><button type="button" onclick="window.print()">Print / save as PDF</button></div>
<div class="page">
    <div class="head"><?php if ($logo) { ?><img src="<?php echo $e($logo); ?>" alt=""><?php } ?>
        <div><h1><?php echo $e($school['name']); ?></h1><p><?php echo $e($school['address']); ?></p><p><b>OFFICE OF THE REGISTRAR</b> · <?php echo $e(trim($school['email'] . ' · ' . $school['phone'], ' ·')); ?></p></div></div>
    <div class="meta"><span>Ref: <?php echo $e($app['reference_no'] . ($app['jamb_no'] ? ' / JAMB ' . $app['jamb_no'] : '')); ?></span><span><?php echo $e(date('F j, Y', strtotime($app['offered_at'] ?: 'now'))); ?></span></div>
    <p><?php echo $e($name); ?><?php if (trim((string) $app['current_address']) !== '') { ?><br><?php echo nl2br($e($app['current_address'])); ?><?php } ?></p>
    <p>Dear <?php echo $e(trim($app['firstname'] . ' ' . $app['lastname'])); ?>,</p>
    <h2>Offer of provisional admission: <?php echo $e($app['session']); ?> academic session</h2>
    <p>I am pleased to inform you that you have been offered provisional admission into <b><?php echo $e($app['award_title'] ?: $app['programme']); ?></b>,
        Department of <?php echo $e($app['department']); ?><?php echo $app['faculty'] ? ', ' . $e($app['faculty']) : ''; ?>, at <b><?php echo $e($app['level']); ?></b>
        (<?php echo $app['entry_mode'] === 'direct_entry' ? 'direct entry' : 'UTME'; ?>), for the <?php echo $e($app['session']); ?> academic session.
        The programme normally lasts <?php echo (int) $app['duration_years']; ?> year<?php echo (int) $app['duration_years'] === 1 ? '' : 's'; ?>.</p>
    <p>This offer is subject to the following:</p>
    <ol>
        <li>You accept it by paying the acceptance fee<?php echo $fee > 0 ? ' of <b>&#8358;' . number_format($fee, 2) . '</b>' : ''; ?> within two weeks of this letter.</li>
        <li>You present the originals of the following documents for clearance:<?php echo $items ? ' ' . $e(implode('; ', $items)) . '.' : ''; ?></li>
        <li>Your admission is accepted on JAMB's Central Admissions Processing System (CAPS), where it applies.</li>
        <li>If any information you gave is found to be false at any time, the admission will be withdrawn.</li>
    </ol>
    <p>Accept my congratulations.</p>
    <div class="sign">Yours faithfully,<br><br><br><b>Registrar</b><?php echo $e($school['name']); ?></div>
</div>
</body></html>
