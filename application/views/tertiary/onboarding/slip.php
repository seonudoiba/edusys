<?php
/* Printable Freshers' Registration & Clearance Slip / Certificate (tertiary/Onboarding::slip & user/Onboarding::slip). */
$e = function ($v) { return html_escape((string) $v); };
$logo = !empty($school['image']) ? base_url('uploads/school_content/logo/' . $school['image']) : '';
$name = strtoupper($student['lastname']) . ', ' . trim($student['firstname'] . ' ' . $student['middlename']);
$matricLabel = Institution::term('matric_no');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Freshers Registration &amp; Clearance Slip</title>
    <style>
        body{margin:0;background:#e5e7eb;font-family:Arial,Helvetica,sans-serif;color:#111827;font-size:13px;line-height:1.5}
        .bar{position:sticky;top:0;background:#0f172a;color:#fff;padding:9px 18px;display:flex;justify-content:space-between;align-items:center}
        .bar button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:8px 14px;font-weight:700;cursor:pointer}
        .page{width:210mm;min-height:297mm;margin:14px auto;background:#fff;padding:15mm 18mm;box-sizing:border-box}
        .head{display:flex;gap:14px;align-items:center;border-bottom:3px double #111827;padding-bottom:10px}
        .head img{width:68px;height:68px;object-fit:contain}
        .head h1{margin:0;font-size:18px;text-transform:uppercase}
        .head p{margin:2px 0 0;font-size:12px;color:#374151}
        h2{text-align:center;font-size:15px;text-transform:uppercase;margin:16px 0 12px;letter-spacing:.04em}
        .bio{display:grid;grid-template-columns:1fr 1fr;gap:6px 18px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 14px;margin-bottom:14px}
        .bio div b{color:#475569;font-size:11.5px;text-transform:uppercase;display:block}
        table{width:100%;border-collapse:collapse;margin-bottom:16px}
        th,td{border:1px solid #cbd5e1;padding:7px 9px;text-align:left;vertical-align:top}
        th{background:#f1f5f9;font-size:11.5px;text-transform:uppercase;color:#334155}
        .ok{color:#166534;font-weight:700}
        .pend{color:#92400e;font-weight:700}
        .med{border:1px solid #cbd5e1;border-radius:8px;padding:9px 12px;margin-bottom:16px;font-size:12.5px}
        .sign{margin-top:34px;display:flex;justify-content:space-between;align-items:flex-end}
        .sign > div{width:44%;border-top:1px solid #111827;padding-top:6px;text-align:center;font-size:12px}
        @media print{body{background:#fff}.bar{display:none}.page{margin:0}@page{size:A4;margin:0}}
    </style>
</head>
<body>
<div class="bar">
    <span>Freshers Clearance: <?php echo $e($student['admission_no']); ?> (<?php echo (int) $summary['cleared']; ?> / <?php echo (int) $summary['total']; ?> cleared)</span>
    <button type="button" onclick="window.print()">Print / save as PDF</button>
</div>
<div class="page">
    <div class="head">
        <?php if ($logo) { ?><img src="<?php echo $e($logo); ?>" alt=""><?php } ?>
        <div>
            <h1><?php echo $e($school['name']); ?></h1>
            <p><?php echo $e($school['address']); ?></p>
            <p><b>STUDENT ONBOARDING &amp; CLEARANCE</b> · <?php echo $e(trim($school['email'] . ' · ' . $school['phone'], ' ·')); ?></p>
        </div>
    </div>

    <h2>Freshers Registration &amp; Clearance <?php echo $summary['complete'] ? 'Certificate' : 'Slip'; ?></h2>

    <div class="bio">
        <div><b>Full name</b><?php echo $e($name); ?></div>
        <div><b><?php echo $e($matricLabel); ?></b><?php echo $e($student['admission_no']); ?></div>
        <div><b>Programme</b><?php echo $e($student['programme'] ?: '—'); ?></div>
        <div><b>Department / <?php echo $e(Institution::term('faculty')); ?></b><?php echo $e(trim(($student['department'] ?: '') . ($student['faculty'] ? ', ' . $student['faculty'] : ''), ', ') ?: '—'); ?></div>
        <div><b>Level &amp; Entry Session</b><?php echo $e(trim(($student['level'] ?: '') . ($student['entry_session'] ? ' · ' . $student['entry_session'] : ''), ' ·') ?: '—'); ?></div>
        <div><b>Clearance status</b><?php echo $summary['complete'] ? '<span class="ok">FULLY CLEARED</span>' : '<span class="pend">IN PROGRESS (' . (int) $summary['cleared'] . ' of ' . (int) $summary['total'] . ')</span>'; ?></div>
    </div>

    <?php if (!empty($medical)) { ?>
        <div class="med">
            <b>Medical Screening Summary:</b>
            Blood group: <b><?php echo $e($medical['blood_group'] ?? '—'); ?></b> ·
            Genotype: <b><?php echo $e($medical['genotype'] ?? '—'); ?></b>
            <?php if (!empty($medical['staff_ref'])) { ?> · Clinic No: <b><?php echo $e($medical['staff_ref']); ?></b><?php } ?>
            <?php if (!empty($medical['emergency_name'])) { ?> · Emergency contact: <?php echo $e($medical['emergency_name'] . (!empty($medical['emergency_phone']) ? ' (' . $medical['emergency_phone'] . ')' : '')); ?><?php } ?>
        </div>
    <?php } ?>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Registration Unit</th>
                <th>Status</th>
                <th>Reference No.</th>
                <th>Cleared By</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($units as $i => $u) {
            $rec = $records[(int) $u['id']] ?? null;
            $st = $rec ? $rec['status'] : 'pending';
        ?>
            <tr>
                <td><?php echo $i + 1; ?></td>
                <td><b><?php echo $e($u['name']); ?></b></td>
                <td><span class="<?php echo $st === 'cleared' ? 'ok' : 'pend'; ?>"><?php echo $e(Tx_onboarding::STATUSES[$st] ?? $st); ?></span></td>
                <td><?php echo $e($rec['staff_ref'] ?? '—'); ?></td>
                <td><?php echo $rec && $st === 'cleared' ? $e(trim(($rec['staff_name'] ?? '') . ' ' . ($rec['staff_surname'] ?? '')) ?: 'Registry') : '—'; ?></td>
                <td><?php echo $rec && $st === 'cleared' && !empty($rec['reviewed_at']) ? $e(date('j M Y', strtotime($rec['reviewed_at']))) : '—'; ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>

    <div class="sign">
        <div>Student's Signature &amp; Date</div>
        <div>Registrar / Academic Affairs &amp; Date</div>
    </div>
</div>
</body>
</html>
