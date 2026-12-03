<?php
/* Accreditation & Returns (tertiary/Returns). */
$e = function ($v) { return html_escape((string) $v); };
$csv = function ($which) use ($session) { return site_url('tertiary/returns?' . http_build_query(array('session' => $session, 'csv' => $which))); };
$ratio = $total_staff ? round($total_students / $total_staff, 1) : null;
?>
<?php $this->load->view('tertiary/_style'); ?>
<style>
.rt-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:16px}
.rt-kpi{background:#fff;border:1px solid #e5e9f0;border-radius:12px;padding:12px 14px}
.rt-kpi span{display:block;color:#64748b;font-size:12px;text-transform:uppercase;letter-spacing:.05em;font-weight:700}
.rt-kpi b{font-size:24px}
@media print{.main-sidebar,.main-header,.tx-filter,.rt-csv,.main-footer{display:none!important}.content-wrapper{margin:0!important}}
</style>
<div class="content-wrapper">
    <section class="content">
        <div class="tx-head"><div><h1><i class="fa fa-bar-chart"></i> Accreditation &amp; Returns</h1><p><?php echo $e($school); ?>: students, academic staff and graduates for NUC, NBTE or NCCE returns and visits.</p></div>
            <div class="tx-actions"><button class="btn btn-default" onclick="window.print()"><i class="fa fa-print"></i> Print</button></div></div>
        <form method="get" class="tx-filter"><label for="rtS" style="margin:0">Graduates of</label><select id="rtS" name="session" class="form-control" onchange="this.form.submit()"><?php foreach ($sessions as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $s['id'] === $session ? ' selected' : ''; ?>><?php echo $e($s['session']); ?></option><?php } ?></select></form>
        <div class="rt-kpis">
            <div class="rt-kpi"><span>Students</span><b><?php echo (int) $total_students; ?></b></div>
            <div class="rt-kpi"><span>Academic staff</span><b><?php echo (int) $total_staff; ?></b></div>
            <div class="rt-kpi"><span>Staff : students</span><b><?php echo $ratio === null ? '—' : '1 : ' . $e($ratio); ?></b></div>
            <div class="rt-kpi"><span>Graduates</span><b><?php echo array_sum(array_map('array_sum', $grads)); ?></b></div>
        </div>
        <div class="tx-card" style="margin-bottom:16px"><div class="tx-card-head"><h3>Students by programme, level and sex</h3><a class="btn btn-default btn-xs rt-csv" href="<?php echo $csv('students'); ?>">CSV</a></div>
            <?php if (!$students) { ?><p class="tx-pad tx-muted">No students in programmes yet.</p><?php } else { ?>
            <div style="overflow-x:auto"><table class="table tx-table"><thead><tr><th>Programme</th><?php foreach ($levels as $l) { ?><th><?php echo $e($l); ?><div class="tx-muted" style="text-transform:none">M / F</div></th><?php } ?><th>Total</th></tr></thead><tbody>
                <?php foreach ($students as $p => $by) { $sum = 0; ?><tr><td><b><?php echo $e($p); ?></b></td>
                    <?php foreach ($levels as $l) { $mf = $by[$l] ?? array(); $sum += array_sum($mf); ?><td><?php echo $mf ? (int) ($mf['M'] ?? 0) . ' / ' . (int) ($mf['F'] ?? 0) : '<span class="tx-muted">—</span>'; ?></td><?php } ?>
                    <td><b><?php echo $sum; ?></b></td></tr><?php } ?>
            </tbody></table></div>
            <?php } ?></div>
        <div class="tx-grid-2" style="margin-bottom:16px">
            <div class="tx-card"><div class="tx-card-head"><h3>Academic staff by department and rank</h3><a class="btn btn-default btn-xs rt-csv" href="<?php echo $csv('staff'); ?>">CSV</a></div>
                <?php if (!$staff) { ?><p class="tx-pad tx-muted">No active staff with the Teacher (lecturer) role.</p><?php } else { ?>
                <table class="table tx-table"><tbody><?php foreach ($staff as $dep => $by) { ?><tr><td><b><?php echo $e($dep); ?></b></td><td><?php foreach ($by as $rank => $n) { ?><div><?php echo $e($rank); ?>: <b><?php echo (int) $n; ?></b></div><?php } ?></td></tr><?php } ?></tbody></table>
                <?php } ?></div>
            <div class="tx-card"><div class="tx-card-head"><h3>Highest qualification</h3></div>
                <?php if (!$quals) { ?><p class="tx-pad tx-muted">—</p><?php } else { ?>
                <table class="table tx-table"><tbody><?php foreach ($quals as $q => $n) { ?><tr><td><?php echo $e($q); ?></td><td><b><?php echo (int) $n; ?></b></td><td class="tx-muted"><?php echo $total_staff ? round(100 * $n / $total_staff) . '%' : ''; ?></td></tr><?php } ?></tbody></table>
                <p class="tx-pad tx-muted">From each staff member's Qualification (Human Resource).</p>
                <?php } ?></div>
        </div>
        <div class="tx-card"><div class="tx-card-head"><h3>Graduates by class</h3><a class="btn btn-default btn-xs rt-csv" href="<?php echo $csv('graduates'); ?>">CSV</a></div>
            <?php if (!$grads) { ?><p class="tx-pad tx-muted">No graduates approved in this session.</p><?php } else { ?>
            <table class="table tx-table"><tbody><?php foreach ($grads as $p => $by) { ?><tr><td><b><?php echo $e($p); ?></b></td><td><?php foreach ($by as $c => $n) { ?><span class="tx-pill" style="margin:0 4px 4px 0"><?php echo $e($c); ?>: <?php echo (int) $n; ?></span><?php } ?></td><td><b><?php echo array_sum($by); ?></b></td></tr><?php } ?></tbody></table>
            <?php } ?></div>
    </section>
</div>
