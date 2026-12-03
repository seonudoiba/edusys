<?php
/*
 * The official transcript: every semester's courses (unit, grade, point), GPA and CGPA, the final CGPA and the
 * class of degree, the registrar's signature line, and a QR code that opens the public verification page
 * (verify/transcript/<code>). $d: Tertiary_results::document_data(); $t: the tx_transcripts row.
 */
$e = function ($v) { return html_escape((string) $v); };
$CI = &get_instance();
$s = $d['student'];
$rec = $d['rec'];
$logo = !empty($d['school']['image']) ? base_url('uploads/school_content/logo/' . $d['school']['image']) : '';
$verify = site_url('verify/transcript/' . $t['code']);
$pts = function ($v) { return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); };
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Transcript <?php echo $e($s['admission_no']); ?></title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#e5e7eb;font-family:Arial,Helvetica,sans-serif;color:#111;font-size:11.5px}
.bar{position:sticky;top:0;background:#0f172a;color:#fff;padding:9px 18px;display:flex;justify-content:space-between;align-items:center;z-index:3}
.bar button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-weight:700;cursor:pointer}
.doc{width:210mm;margin:14px auto;background:#fff;padding:12mm 13mm;position:relative}
.top{display:flex;align-items:center;gap:12px;border-bottom:2px solid #111;padding-bottom:8px}
.top img{width:64px;height:64px;object-fit:contain}
.top h1{margin:0;font-size:16px;text-transform:uppercase}
.top p{margin:2px 0 0}
.title{text-align:center;font-weight:800;font-size:14px;letter-spacing:.1em;margin:10px 0}
.who{display:grid;grid-template-columns:1fr 1fr;gap:2px 18px;margin-bottom:8px}
.who b{display:inline-block;min-width:118px}
.sems{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.sem{border:1px solid #9ca3af;break-inside:avoid}
.sem h4{margin:0;padding:4px 6px;background:#f3f4f6;font-size:11px;text-transform:uppercase;border-bottom:1px solid #9ca3af}
.sem table{width:100%;border-collapse:collapse}
.sem td,.sem th{padding:2px 5px;border-bottom:1px solid #eee}
.sem td.n,.sem th.n{text-align:center;width:34px}
.sem .tot{display:flex;justify-content:space-between;padding:3px 6px;font-weight:700;background:#fafafa}
.final{margin-top:12px;display:flex;justify-content:space-between;align-items:flex-end;gap:16px}
.final .box{border:2px solid #111;padding:8px 12px;font-size:13px}
.qr{text-align:center;font-size:9.5px;color:#374151}
.qr img{width:30mm;height:30mm;image-rendering:pixelated;display:block;margin:0 auto 3px}
.sign{margin-top:26px;display:flex;justify-content:space-between}
.sign div{border-top:1px solid #111;padding-top:3px;min-width:60mm;text-align:center}
.note{margin-top:8px;color:#4b5563;font-size:10px}
@media print{body{background:#fff}.bar{display:none}.doc{margin:0;width:auto}@page{size:A4;margin:9mm}}
</style></head><body>
<div class="bar"><span>Transcript <?php echo $e($s['admission_no']); ?> · <?php echo $e($t['code']); ?></span><button type="button" onclick="window.print()">Print / save as PDF</button></div>
<div class="doc">
    <div class="top"><?php if ($logo) { ?><img src="<?php echo $e($logo); ?>" alt=""><?php } ?>
        <div><h1><?php echo $e($d['school']['name']); ?></h1><p><?php echo $e($d['school']['address']); ?></p><p><b>Office of the Registrar</b></p></div></div>
    <div class="title">ACADEMIC TRANSCRIPT</div>
    <div class="who">
        <div><b>Name:</b> <?php echo $e(strtoupper($s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename'])); ?></div>
        <div><b><?php echo $e(Institution::term('matric_no')); ?>:</b> <?php echo $e($s['admission_no']); ?></div>
        <div><b><?php echo $e(Institution::term('faculty')); ?>:</b> <?php echo $e($rec['faculty'] ?? ''); ?></div>
        <div><b>Department:</b> <?php echo $e($rec['department'] ?? ''); ?></div>
        <div><b>Programme:</b> <?php echo $e(($rec['award_title'] ?? '') ?: ($rec['programme'] ?? '')); ?></div>
        <div><b>Entry:</b> <?php echo $e(($rec['entry_session'] ?? '') . ' · ' . (Institution::ENTRY_MODES[$rec['entry_mode'] ?? ''] ?? '')); ?></div>
        <?php if (!empty($s['dob']) && $s['dob'] !== '0000-00-00') { ?><div><b>Date of birth:</b> <?php echo $e(date('j F Y', strtotime($s['dob']))); ?></div><?php } ?>
        <div><b>Status:</b> <?php echo $e(Institution::STATUSES[$rec['status'] ?? 'active'] ?? ''); ?></div>
    </div>
    <div class="sems">
    <?php foreach ($d['st']['sessions'] as $session => $sems) { foreach ($sems as $sem) { $r = $sem['result']; ?>
        <div class="sem"><h4><?php echo $e($session . ' · ' . $sem['semester'] . ' · ' . $sem['level']); ?></h4>
            <table><thead><tr><th style="text-align:left">Course</th><th class="n">Unit</th><th class="n">Grade</th><th class="n">Point</th></tr></thead><tbody>
            <?php foreach ($sem['courses'] as $c) { $counted = in_array($c['score_status'], Tertiary_results::COUNTED, true); ?>
                <tr><td><?php echo $e($c['code'] . ' ' . $c['title']); ?></td><td class="n"><?php echo (int) $c['units']; ?></td><td class="n"><?php echo $e($c['letter']); ?></td>
                    <td class="n"><?php echo $counted ? $e($pts((int) $c['units'] * (float) $c['point'])) : '—'; ?></td></tr>
            <?php } ?>
            </tbody></table>
            <?php if ($r) { ?><div class="tot"><span>Units <?php echo (int) $r['tcu']; ?> / passed <?php echo (int) $r['tce']; ?></span><span>GPA <?php echo number_format((float) $r['gpa'], 2); ?> · CGPA <?php echo number_format((float) $r['cgpa'], 2); ?></span></div><?php } ?>
        </div>
    <?php } } ?>
    </div>
    <div class="final">
        <div class="box">Final CGPA: <b><?php echo number_format((float) $t['cgpa'], 2); ?></b><?php if ($t['class_name'] !== '') { ?> &nbsp;·&nbsp; Class: <b><?php echo $e(strtoupper($t['class_name'])); ?></b><?php } ?>
            <?php if ($d['st']['scale']) { ?><div class="note">Grades on <?php echo $e($d['st']['scale']['name']); ?>: <?php echo $e(implode(', ', array_map(function ($b) { return $b['letter'] . ' ' . rtrim(rtrim(number_format((float) $b['min_score'], 2, '.', ''), '0'), '.') . '+ = ' . rtrim(rtrim(number_format((float) $b['point'], 2, '.', ''), '0'), '.'); }, $d['st']['scale']['bands']))); ?></div><?php } ?></div>
        <div class="qr"><div class="idc-qr-img" data-qr="<?php echo $e($verify); ?>" style="width:30mm;height:30mm;margin:0 auto"></div>Scan to verify<br><?php echo $e($t['code']); ?></div>
    </div>
    <div class="sign"><div>Registrar</div><div>Date: <?php echo $e(date('j F Y', strtotime($t['created_at']))); ?></div></div>
    <p class="note">This transcript is valid only with the registrar's signature and the school's seal. Check it at <?php echo $e($verify); ?></p>
</div>
<script src="<?php echo base_url('backend/js/vendor/qrcode-generator.min.js'); ?>"></script>
<script src="<?php echo base_url('backend/js/idcard.js'); ?>"></script>
<script>IdCard.drawQr(document);</script>
</body></html>
