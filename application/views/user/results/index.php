<?php
/* My Results (user/Results). */
$e = function ($v) { return html_escape((string) $v); };
$standing = array('good' => array('Good standing', '#15803d'), 'probation' => array('On probation', '#b45309'), 'withdrawal' => array('Advised to withdraw', '#b91c1c'));
$pts = function ($v) { return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); };
?>
<style>
.rs-wrap{max-width:1000px}
.rs-head{display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;align-items:flex-start;margin-bottom:14px}
.rs-head h1{margin:0 0 4px;font-size:22px;font-weight:700}
.rs-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px}
.rs-kpi{background:#fff;border:1px solid #e5e9f0;border-radius:12px;padding:12px 14px}
.rs-kpi span{display:block;color:#64748b;font-size:12px;text-transform:uppercase;letter-spacing:.05em;font-weight:700}
.rs-kpi b{font-size:24px}
.rs-sem{background:#fff;border:1px solid #e5e9f0;border-radius:12px;overflow:hidden;margin-bottom:14px}
.rs-sem h3{margin:0;padding:11px 16px;font-size:14px;font-weight:700;background:#f8fafc;border-bottom:1px solid #eef1f5;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap}
.rs-sem table{width:100%;margin:0}
.rs-sem td,.rs-sem th{padding:7px 16px!important}
.rs-f{color:#b91c1c;font-weight:700}
</style>
<div class="content-wrapper">
    <section class="content">
        <div class="rs-wrap">
            <?php if ($owing) { ?>
                <div class="alert alert-warning">Your results are available once the fees that are due are paid (<?php echo $e(number_format($owing, 2)); ?> owing). <a href="<?php echo site_url('user/user/getfees'); ?>">See your fees</a>.</div>
            <?php } elseif (!$d || !$d['st']['sessions']) { ?>
                <div class="alert alert-info">No results have been published for you yet.</div>
            <?php } else { $st = $d['st']; $last = null; foreach ($st['sessions'] as $sems) { foreach ($sems as $x) { $last = $x['result'] ?: $last; } } ?>
                <div class="rs-head">
                    <div><h1>My Results</h1><div class="text-muted"><?php echo $e(($d['rec']['programme'] ?? '') . ' · ' . ($d['rec']['level'] ?? '')); ?></div></div>
                    <a class="btn btn-primary" href="<?php echo site_url('user/results/statement'); ?>" target="_blank" rel="noopener"><i class="fa fa-print"></i> Statement of result</a>
                    <a class="btn btn-default" href="<?php echo site_url('user/mytranscripts'); ?>"><i class="fa fa-file-text-o"></i> Request a transcript</a>
                    <a class="btn btn-default" href="<?php echo site_url('user/complaints'); ?>"><i class="fa fa-flag-o"></i> Complain about a grade</a>
                </div>
                <div class="rs-kpis">
                    <div class="rs-kpi"><span>CGPA</span><b><?php echo number_format((float) $st['cgpa'], 2); ?></b><?php if ($st['scale']) { ?> / <?php echo $e($pts($st['scale']['max_point'])); ?><?php } ?></div>
                    <?php if ($st['class']) { ?><div class="rs-kpi"><span><?php echo ($d['rec']['status'] ?? '') === 'graduated' ? 'Class of degree' : 'Class at this CGPA'; ?></span><b style="font-size:17px"><?php echo $e($st['class']); ?></b></div><?php } ?>
                    <?php if ($last) { $sg = $standing[$last['standing']] ?? $standing['good']; ?><div class="rs-kpi"><span>Standing</span><b style="font-size:17px;color:<?php echo $sg[1]; ?>"><?php echo $e($sg[0]); ?></b></div><?php } ?>
                    <div class="rs-kpi"><span>Units passed</span><b><?php echo (int) $earned; ?></b><?php if ($needed) { ?> of <?php echo (int) $needed; ?> to graduate<?php } ?></div>
                </div>
                <?php if ($outstanding) { ?><div class="alert alert-warning"><b>Carry-overs to take again:</b> <?php echo $e($outstanding); ?>. They are added to your course registration in their semester.</div><?php } ?>
                <?php foreach (array_reverse($st['sessions'], true) as $session => $sems) { foreach (array_reverse($sems) as $sem) { $r = $sem['result']; ?>
                    <div class="rs-sem">
                        <h3><span><?php echo $e($session . ' · ' . $sem['semester'] . ' · ' . $sem['level']); ?></span>
                            <?php if ($r) { ?><span>GPA <?php echo number_format((float) $r['gpa'], 2); ?> · CGPA <?php echo number_format((float) $r['cgpa'], 2); ?></span><?php } ?></h3>
                        <table class="table"><thead><tr><th>Code</th><th>Title</th><th>Units</th><th>Grade</th><th>Point</th></tr></thead><tbody>
                            <?php foreach ($sem['courses'] as $c) { ?><tr><td><?php echo $e($c['code']); ?></td><td><?php echo $e($c['title']); ?></td><td><?php echo (int) $c['units']; ?></td>
                                <td class="<?php echo $c['letter'] === 'F' ? 'rs-f' : ''; ?>"><b><?php echo $e($c['letter']); ?></b></td><td><?php echo $e($pts((int) $c['units'] * (float) $c['point'])); ?></td></tr><?php } ?>
                        </tbody></table>
                        <?php if ($r) { ?><div class="text-muted" style="padding:8px 16px">Units registered <?php echo (int) $r['tcu']; ?> · passed <?php echo (int) $r['tce']; ?> · points <?php echo $e($pts($r['tgp'])); ?></div><?php } ?>
                    </div>
                <?php } } ?>
            <?php } ?>
        </div>
    </section>
</div>
