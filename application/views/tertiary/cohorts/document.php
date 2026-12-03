<?php
/* Statement of competence (every unit with status and hours) or the certificate (landscape, QR to verify/competence/<code>). */
$e = function ($v) { return html_escape((string) $v); };
$logo = !empty($school['image']) ? base_url('uploads/school_content/logo/' . $school['image']) : '';
$name = trim($m['firstname'] . ' ' . $m['middlename'] . ' ' . $m['lastname']);
$verify = $m['code'] ? site_url('verify/competence/' . $m['code']) : '';
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?php echo $doc === 'certificate' ? 'Certificate' : 'Statement of competence'; ?></title>
<style>
body{margin:0;background:#e5e7eb;font-family:Georgia,'Times New Roman',serif;color:#111}
.bar{position:sticky;top:0;background:#0f172a;color:#fff;padding:9px 18px;display:flex;justify-content:space-between;align-items:center;font-family:Arial,sans-serif;z-index:2}
.bar button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-weight:700;cursor:pointer}
.st{width:210mm;min-height:297mm;margin:14px auto;background:#fff;padding:14mm;box-sizing:border-box;font-family:Arial,Helvetica,sans-serif;font-size:12.5px}
.st .head{display:flex;gap:12px;align-items:center;border-bottom:2px solid #111;padding-bottom:8px}
.st .head img{width:60px;height:60px;object-fit:contain}
.st h1{margin:0;font-size:17px;text-transform:uppercase}
.st h2{text-align:center;font-size:15px;margin:14px 0 10px;text-transform:uppercase}
.st table{width:100%;border-collapse:collapse}
.st th,.st td{border:1px solid #6b7280;padding:5px 6px;text-align:left}
.st th{background:#f3f4f6}
.cert{width:297mm;height:210mm;margin:14px auto;background:#fff;box-sizing:border-box;padding:12mm;position:relative}
.cert .frame{position:absolute;inset:8mm;border:3px double #1e3a8a;padding:12mm 16mm;text-align:center;box-sizing:border-box}
.cert img.logo{width:70px;height:70px;object-fit:contain}
.cert .school{font:700 24px Arial,sans-serif;text-transform:uppercase;color:#1e3a8a;margin:4px 0}
.cert .title{font-size:34px;margin:14px 0 4px;letter-spacing:.05em}
.cert .name{font-size:30px;font-style:italic;margin:10px 0;border-bottom:1px solid #94a3b8;display:inline-block;padding:0 30px 4px}
.cert .body{font-size:17px;line-height:1.6;max-width:200mm;margin:0 auto}
.cert .foot{position:absolute;left:16mm;right:16mm;bottom:12mm;display:flex;justify-content:space-between;align-items:flex-end;font-family:Arial,sans-serif;font-size:12px}
.cert .sig{border-top:1px solid #111;width:60mm;padding-top:4px}
.qr{text-align:center;font:9.5px Arial,sans-serif}
.qr img,.qr canvas{width:26mm!important;height:26mm!important;image-rendering:pixelated;display:block;margin:0 auto 2px}
@media print{body{background:#fff}.bar{display:none}.st,.cert{margin:0}@page{size:<?php echo $doc === 'certificate' ? 'A4 landscape' : 'A4'; ?>;margin:0}}
</style></head><body>
<div class="bar"><span><?php echo $doc === 'certificate' ? 'Certificate' : 'Statement of competence'; ?> · <?php echo $e($m['admission_no']); ?></span><button type="button" onclick="window.print()">Print / save as PDF</button></div>
<?php if ($doc === 'statement') { ?>
<div class="st">
    <div class="head"><?php if ($logo) { ?><img src="<?php echo $e($logo); ?>" alt=""><?php } ?><div><h1><?php echo $e($school['name']); ?></h1><div><?php echo $e($school['address']); ?></div></div></div>
    <h2>Statement of competence</h2>
    <p><b>Name:</b> <?php echo $e(strtoupper($m['lastname']) . ', ' . trim($m['firstname'] . ' ' . $m['middlename'])); ?> &nbsp; <b><?php echo $e(Institution::term('matric_no')); ?>:</b> <?php echo $e($m['admission_no']); ?><br>
        <b>Trade:</b> <?php echo $e($c['award_title'] ?: $c['programme']); ?> &nbsp; <b>Cohort:</b> <?php echo $e($c['name']); ?><?php echo $c['starts'] ? ' (' . $e(date('M Y', strtotime($c['starts']))) . ($c['ends'] ? ' – ' . $e(date('M Y', strtotime($c['ends']))) : '') . ')' : ''; ?></p>
    <table><thead><tr><th>Unit</th><th>Title</th><th>Hours</th><th>Tasks</th><th>Result</th><th>Assessed</th></tr></thead><tbody>
        <?php $total = 0; foreach ($units as $u) { $r = $rows[(int) $u['id']] ?? array(); $total += (float) ($r['hours'] ?? 0); $tasks = json_decode((string) ($r['tasks_done'] ?? '[]'), true) ?: array(); ?>
            <tr><td><?php echo $e($u['code']); ?></td><td><?php echo $e($u['title']); ?></td><td><?php echo $e(rtrim(rtrim((string) ($r['hours'] ?? '0'), '0'), '.') ?: '0'); ?><?php echo (int) $u['hours'] ? ' / ' . (int) $u['hours'] : ''; ?></td>
                <td><?php echo count($tasks); ?> / <?php echo count($u['tasks']); ?></td><td><b><?php echo $e(Tx_competence::STATUSES[$r['status'] ?? 'not_assessed']); ?></b></td><td><?php echo !empty($r['assessed_at']) ? $e(date('j M Y', strtotime($r['assessed_at']))) : ''; ?></td></tr>
        <?php } ?>
    </tbody></table>
    <p><b>Total hours logged:</b> <?php echo $e(rtrim(rtrim(number_format($total, 1, '.', ''), '0'), '.') ?: '0'); ?> · <b>Units competent:</b> <?php list($d, $n) = Tx_competence::progress($units, $rows); echo $d . ' of ' . $n; ?></p>
    <p style="margin-top:40px">______________________________<br>Head of the school / Registrar</p>
</div>
<?php } else { ?>
<div class="cert"><div class="frame">
    <?php if ($logo) { ?><img class="logo" src="<?php echo $e($logo); ?>" alt=""><?php } ?>
    <div class="school"><?php echo $e($school['name']); ?></div><div style="font:13px Arial,sans-serif"><?php echo $e($school['address']); ?></div>
    <div class="title">CERTIFICATE OF COMPETENCE</div>
    <div class="body">This is to certify that</div>
    <div class="name"><?php echo $e($name); ?></div>
    <div class="body">having been assessed and found competent in every unit of<br><b><?php echo $e($c['award_title'] ?: $c['programme']); ?></b><br>is awarded this certificate.</div>
    <div class="foot">
        <div><div class="sig">Head of the school</div><div style="margin-top:6px">Date: <?php echo $e(date('j F Y', strtotime($m['certified_at']))); ?></div></div>
        <div><?php echo $e(Institution::term('matric_no') . ': ' . $m['admission_no']); ?><br>Certificate no: <?php echo $e($m['code']); ?></div>
        <div class="qr"><div class="idc-qr-img" data-qr="<?php echo $e($verify); ?>" style="width:26mm;height:26mm;margin:0 auto"></div>Scan to verify</div>
    </div>
</div></div>
<script src="<?php echo base_url('backend/js/vendor/qrcode-generator.min.js'); ?>"></script>
<script src="<?php echo base_url('backend/js/idcard.js'); ?>"></script>
<script>IdCard.drawQr(document);</script>
<?php } ?>
</body></html>
