<?php
/* Freshers Registration & Clearance list (tertiary/Onboarding). */
$e = function ($v) { return html_escape((string) $v); };
$matricLabel = Institution::term('matric_no');
$pill = array('pending' => '', 'submitted' => 'warn', 'returned' => 'off', 'cleared' => 'on');
?>
<?php $this->load->view('tertiary/_style'); ?>
<style>
.tx-pill.warn{background:#fef3c7;color:#92400e}
.ob-dots{display:flex;flex-wrap:wrap;gap:4px}
.ob-dot{display:inline-block;padding:1px 7px;border-radius:99px;font-size:11px;font-weight:600;background:#f1f5f9;color:#475569;white-space:nowrap}
.ob-dot.cleared{background:#dcfce7;color:#166534}
.ob-dot.submitted{background:#fef3c7;color:#92400e}
.ob-dot.returned{background:#fee2e2;color:#991b1b}
.ob-bar{height:6px;background:#e2e8f0;border-radius:99px;overflow:hidden;min-width:90px;margin-top:4px}
.ob-bar > i{display:block;height:100%;background:#16a34a}
</style>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div>
                <h1><i class="fa fa-clipboard"></i> Freshers Registration</h1>
                <p>Medical screening, document verification, bursary, faculty, department, library and other onboarding registrations for newly admitted students.</p>
            </div>
            <div class="tx-actions">
                <a class="btn btn-default" href="<?php echo site_url('tertiary/onboarding/units'); ?>"><i class="fa fa-sliders"></i> Registration units (<?php echo count($units); ?>)</a>
            </div>
        </div>

        <form method="get" class="tx-filter">
            <select name="session" class="form-control" aria-label="Session">
                <?php foreach ($sessions as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $s['id'] === (int) $f['session'] ? ' selected' : ''; ?>><?php echo $e($s['session']); ?></option><?php } ?>
            </select>
            <select name="programme" class="form-control" aria-label="Programme">
                <option value="">All programmes</option>
                <?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"<?php echo (int) $p['id'] === $f['programme'] ? ' selected' : ''; ?>><?php echo $e($p['name']); ?></option><?php } ?>
            </select>
            <select name="unit" class="form-control" aria-label="Registration unit">
                <option value="">All units</option>
                <?php foreach ($units as $u) { ?><option value="<?php echo (int) $u['id']; ?>"<?php echo (int) $u['id'] === $f['unit'] ? ' selected' : ''; ?>><?php echo $e($u['name']); ?></option><?php } ?>
            </select>
            <select name="status" class="form-control" aria-label="Status">
                <option value="">Any status</option>
                <?php foreach ($statuses as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $k === $f['status'] ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?>
                <option value="all_cleared"<?php echo $f['status'] === 'all_cleared' ? ' selected' : ''; ?>>All units cleared</option>
            </select>
            <input type="search" name="q" class="form-control" placeholder="Name, <?php echo $e(strtolower($matricLabel)); ?> or JAMB" value="<?php echo $e($f['q']); ?>" aria-label="Search">
            <button class="btn btn-default"><i class="fa fa-filter"></i> Show</button>
        </form>

        <?php if ($can_add) { ?>
            <div class="tx-card" style="margin-bottom:14px">
                <?php echo form_open('tertiary/onboarding/add_student', array('class' => 'tx-card-body', 'style' => 'display:flex;flex-wrap:wrap;gap:8px;align-items:center')); ?>
                    <input type="hidden" name="session" value="<?php echo (int) $f['session']; ?>">
                    <span class="tx-muted">Need to open clearance for a transfer or existing student?</span>
                    <input name="admission_no" class="form-control input-sm" style="max-width:220px" placeholder="<?php echo $e($matricLabel); ?>" required aria-label="<?php echo $e($matricLabel); ?>">
                    <button class="btn btn-default btn-sm"><i class="fa fa-plus"></i> Open registration</button>
                <?php echo form_close(); ?>
            </div>
        <?php } ?>

        <?php if (!$units) { ?>
            <div class="tx-empty">
                <i class="fa fa-sliders"></i>
                <b>No active registration units</b>
                <span>Configure at least one unit (such as Medical Screening, Registry, Library) to track freshers registrations.</span>
                <a class="btn btn-primary btn-sm" href="<?php echo site_url('tertiary/onboarding/units'); ?>">Configure units</a>
            </div>
        <?php } elseif (!$rows) { ?>
            <div class="tx-empty">
                <i class="fa fa-clipboard"></i>
                <b>No newly admitted students match</b>
                <span>Students enrolled in this session appear here automatically, or you can open one by <?php echo $e(strtolower($matricLabel)); ?> above.</span>
            </div>
        <?php } else { ?>
            <div class="tx-card">
                <table class="table tx-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student</th>
                            <th><?php echo $e($matricLabel); ?></th>
                            <th>Programme</th>
                            <th>Progress</th>
                            <th>Units</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $i => $r) {
                        $sum = $r['summary'];
                        $pct = $sum['total'] ? (int) round(($sum['cleared'] / $sum['total']) * 100) : 0;
                        $name = strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename']);
                    ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td>
                                <a href="<?php echo site_url('tertiary/onboarding/view/' . (int) $r['student_id']); ?>"><b><?php echo $e($name); ?></b></a>
                                <?php if (!empty($r['jamb_no'])) { ?><div class="tx-muted">JAMB <?php echo $e($r['jamb_no']); ?></div><?php } ?>
                            </td>
                            <td><span class="tx-code"><?php echo $e($r['admission_no']); ?></span></td>
                            <td>
                                <?php echo $e($r['programme'] ?: '—'); ?>
                                <?php if (!empty($r['level'])) { ?><div class="tx-muted"><?php echo $e($r['level']); ?></div><?php } ?>
                            </td>
                            <td>
                                <span class="tx-pill <?php echo $sum['complete'] ? 'on' : ($sum['submitted'] ? 'warn' : ($sum['returned'] ? 'off' : '')); ?>">
                                    <?php echo (int) $sum['cleared']; ?> / <?php echo (int) $sum['total']; ?> cleared
                                </span>
                                <div class="ob-bar"><i style="width:<?php echo $pct; ?>%"></i></div>
                            </td>
                            <td>
                                <div class="ob-dots">
                                    <?php foreach ($units as $u) {
                                        $st = isset($r['records'][(int) $u['id']]) ? $r['records'][(int) $u['id']]['status'] : 'pending';
                                    ?>
                                        <span class="ob-dot <?php echo $e($st); ?>" title="<?php echo $e($u['name'] . ': ' . ($statuses[$st] ?? $st)); ?>"><?php echo $e($u['name']); ?></span>
                                    <?php } ?>
                                </div>
                            </td>
                            <td class="text-right">
                                <div class="tx-row-actions" style="justify-content:flex-end">
                                    <a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/onboarding/view/' . (int) $r['student_id']); ?>"><i class="fa fa-check-square-o"></i> Review</a>
                                    <?php if ($sum['complete']) { ?>
                                        <a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/onboarding/slip/' . (int) $r['student_id']); ?>" target="_blank" rel="noopener"><i class="fa fa-print"></i> Slip</a>
                                    <?php } ?>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </section>
</div>
