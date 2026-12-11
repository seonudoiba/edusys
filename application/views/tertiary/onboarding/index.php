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

        <!-- <?php if ($can_add) { ?>
            <div class="tx-card" style="margin-bottom:14px">
                <?php echo form_open('tertiary/onboarding/add_student', array('class' => 'tx-card-body', 'style' => 'display:flex;flex-wrap:wrap;gap:8px;align-items:center')); ?>
                    <input type="hidden" name="session" value="<?php echo (int) $f['session']; ?>">
                    <span class="tx-muted">Need to open clearance for a transfer or existing student?</span>
                    <input name="admission_no" class="form-control input-sm" style="max-width:220px" placeholder="<?php echo $e($matricLabel); ?>" required aria-label="<?php echo $e($matricLabel); ?>">
                    <button class="btn btn-default btn-sm"><i class="fa fa-plus"></i> Open registration</button>
                <?php echo form_close(); ?>
            </div>
        <?php } ?> -->

        <?php if ($can_add) { ?>
    <div class="tx-card" style="margin-bottom:14px">
        <div class="tx-card-body">
            <?php echo form_open('tertiary/onboarding/add_student', array('style' => 'display:flex;flex-wrap:wrap;gap:8px;align-items:center')); ?>
                <input type="hidden" name="session" value="<?php echo (int) $f['session']; ?>">

                <label class="tx-muted" for="ob_scope" style="margin:0">Open onboarding for:</label>
                <select id="ob_scope" name="scope" class="form-control input-sm" style="max-width:220px" onchange="ob_scope_changed(this.value)" required>
                    <option value="individual">One student (<?php echo $e($matricLabel); ?>)</option>
                    <option value="programme">All in a programme</option>
                    <option value="level">All at a level</option>
                    <option value="department">All in a department</option>
                    <option value="faculty">All in a faculty</option>
                    <option value="school">All new students in the school</option>
                </select>

                <input id="ob_value_individual" name="value" class="form-control input-sm" style="max-width:240px"
                       placeholder="<?php echo $e($matricLabel); ?>" aria-label="Matric">

                <select id="ob_value_programme" name="value_programme" class="form-control input-sm" style="display:none;max-width:280px" aria-label="Programme">
                    <option value="">Choose programme…</option>
                    <?php foreach ($programmes as $p) { ?>
                        <option value="<?php echo (int) $p['id']; ?>"><?php echo $e($p['name']); ?></option>
                    <?php } ?>
                </select>

                <select id="ob_value_level" name="value_level" class="form-control input-sm" style="display:none;max-width:200px" aria-label="Level">
                    <option value="">Choose level…</option>
                    <?php foreach ($this->db->select('id,name')->order_by('rank')->get('tx_levels')->result_array() as $lv) { ?>
                        <option value="<?php echo (int) $lv['id']; ?>"><?php echo $e($lv['name']); ?></option>
                    <?php } ?>
                </select>

                <select id="ob_value_department" name="value_department" class="form-control input-sm" style="display:none;max-width:280px" aria-label="Department">
                    <option value="">Choose department…</option>
                    <?php foreach ($this->db->select('d.id, d.name, f.name AS faculty')->from('tx_departments d')
                                     ->join('tx_faculties f', 'f.id = d.faculty_id', 'left')->order_by('f.name, d.name')
                                     ->get()->result_array() as $dp) { ?>
                        <option value="<?php echo (int) $dp['id']; ?>"><?php echo $e(($dp['faculty'] ? $dp['faculty'] . ' · ' : '') . $dp['name']); ?></option>
                    <?php } ?>
                </select>

                <select id="ob_value_faculty" name="value_faculty" class="form-control input-sm" style="display:none;max-width:240px" aria-label="Faculty">
                    <option value="">Choose faculty…</option>
                    <?php foreach ($this->db->select('id,name')->order_by('name')->get('tx_faculties')->result_array() as $fa) { ?>
                        <option value="<?php echo (int) $fa['id']; ?>"><?php echo $e($fa['name']); ?></option>
                    <?php } ?>
                </select>

                <button class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Open registration</button>
            <?php echo form_close(); ?>
        </div>
    </div>
    <script>
    function ob_scope_changed(v) {
        ['individual','programme','level','department','faculty'].forEach(function (k) {
            var el = document.getElementById('ob_value_' + k);
            if (el) { el.style.display = (k === v) ? '' : 'none'; }
        });
    }
    // Only one "value" is submitted: rename the visible one to "value", hide others.
    (function () {
        var form = document.querySelector('#ob_scope').closest('form');
        form.addEventListener('submit', function () {
            var scope = form.querySelector('#ob_scope').value;
            ['individual','programme','level','department','faculty'].forEach(function (k) {
                var el = form.querySelector('#ob_value_' + k);
                if (!el) return;
                if (k === scope) {
                    el.setAttribute('name', 'value');
                } else {
                    el.removeAttribute('name');
                }
            });
        });
    })();
    </script>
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
