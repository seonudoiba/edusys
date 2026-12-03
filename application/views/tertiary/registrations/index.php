<?php
/* Course Registrations (tertiary/Registrations). */
$e = function ($v) { return html_escape((string) $v); };
$pill = array('approved' => 'on', 'returned' => 'off');
$q = function (array $extra = array()) use ($sem, $f) { return http_build_query(array_filter(array_merge(array('semester' => $sem ? $sem['id'] : null), $f, $extra), 'strlen')); };
$waiting = ($counts['submitted'] ?? 0) + ($counts['adviser_approved'] ?? 0);
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-list-ol"></i> Course Registrations</h1>
                <p><?php echo $sem ? $e($sem['name'] . ', ' . $sem['session']) . ' · ' . $e($window[1]) : 'No current semester: set one in Sessions &amp; Semesters.'; ?>
                <?php if (!$reach['all']) { ?><br>You see the students of the levels you advise and the departments you head.<?php } ?></p></div>
            <?php if ($sem) { ?>
                <div class="tx-actions">
                    <a class="btn btn-default" href="<?php echo site_url('tertiary/registrations/unregistered?' . $q()); ?>"><i class="fa fa-user-times"></i> Not registered</a>
                    <a class="btn btn-default" href="<?php echo site_url('tertiary/registrations/forms?' . $q()); ?>" target="_blank" rel="noopener"><i class="fa fa-print"></i> Print approved forms</a>
                    <?php if ($can_edit && $waiting) { ?><?php echo form_open('tertiary/registrations/approve_all', array('class' => 'tx-inline', 'onsubmit' => "return confirm('Approve every registration waiting for you that passes the checks?')")); ?>
                        <input type="hidden" name="semester_id" value="<?php echo (int) $sem['id']; ?>"><button class="btn btn-primary"><i class="fa fa-check"></i> Approve all that pass the checks</button><?php echo form_close(); ?><?php } ?>
                </div>
            <?php } ?>
        </div>
        <form method="get" class="tx-filter">
            <select name="semester" class="form-control" aria-label="Semester"><?php foreach ($semesters as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo $sem && (int) $s['id'] === (int) $sem['id'] ? ' selected' : ''; ?>><?php echo $e($s['session'] . ' · ' . $s['name']); ?></option><?php } ?></select>
            <select name="programme" class="form-control" aria-label="Programme"><option value="">All programmes</option><?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"<?php echo (int) $p['id'] === $f['programme'] ? ' selected' : ''; ?>><?php echo $e($p['name']); ?></option><?php } ?></select>
            <select name="level" class="form-control" aria-label="Level"><option value="">All levels</option><?php foreach ($levels as $l) { ?><option value="<?php echo (int) $l['id']; ?>"<?php echo (int) $l['id'] === $f['level'] ? ' selected' : ''; ?>><?php echo $e($l['name']); ?></option><?php } ?></select>
            <select name="status" class="form-control" aria-label="Status"><option value="">Any status</option><?php foreach ($statuses as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $k === $f['status'] ? ' selected' : ''; ?>><?php echo $e($label . (isset($counts[$k]) ? ' (' . $counts[$k] . ')' : '')); ?></option><?php } ?></select>
            <button class="btn btn-default"><i class="fa fa-filter"></i> Show</button>
        </form>
        <?php if (!$rows) { ?>
            <div class="tx-empty"><i class="fa fa-list-ol"></i><b>No registrations <?php echo array_filter($f) ? 'match' : 'yet'; ?></b><span>Students register in their portal (Course Registration) while registration is open.</span></div>
        <?php } else { ?>
            <div class="tx-card">
                <table class="table tx-table">
                    <thead><tr><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Name</th><th>Programme</th><th>Level</th><th>Units</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r) { ?>
                        <tr>
                            <td><span class="tx-code"><?php echo $e($r['admission_no']); ?></span></td>
                            <td><a href="<?php echo site_url('tertiary/registrations/view/' . (int) $r['id']); ?>"><b><?php echo $e(strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename'])); ?></b></a></td>
                            <td><?php echo $e($r['programme']); ?></td>
                            <td><?php echo $e($r['level']); ?></td>
                            <td><?php echo (int) $r['total_units']; ?></td>
                            <td><span class="tx-pill <?php echo $pill[$r['status']] ?? ''; ?>"><?php echo $e($statuses[$r['status']] ?? $r['status']); ?></span><?php if ($r['is_late']) { ?> <span class="tx-pill off">late</span><?php } ?></td>
                            <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                                <?php if ($can_edit && $r['may_act']) { ?><?php echo form_open('tertiary/registrations/approve/' . (int) $r['id'], array('class' => 'tx-inline')); ?><button class="btn btn-primary btn-xs"><i class="fa fa-check"></i> Approve</button><?php echo form_close(); ?><?php } ?>
                                <a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/registrations/view/' . (int) $r['id']); ?>">Open</a>
                            </div></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <p class="tx-muted"><?php echo count($rows); ?> shown.</p>
        <?php } ?>

        <?php if ($this->rbac->hasPrivilege('tx_structure', 'can_edit')) { ?>
            <details class="tx-card" style="margin-top:8px"><summary class="tx-card-head" style="cursor:pointer;border-bottom:0"><h3><i class="fa fa-cog"></i> Registration settings</h3></summary>
                <?php echo form_open('tertiary/registrations/settings'); ?>
                <div class="tx-card-body">
                    <div class="checkbox"><label><input type="checkbox" name="pay_before_registration" value="1"<?php echo $settings['pay_before_registration'] === '1' ? ' checked' : ''; ?>> Students must pay the fees that are due before they can register</label></div>
                    <div class="checkbox"><label><input type="checkbox" name="two_step_approval" value="1"<?php echo $settings['two_step_approval'] === '1' ? ' checked' : ''; ?>> Two approvals: the level adviser, then the HOD (otherwise one approval is enough)</label></div>
                    <div class="form-group" style="max-width:360px"><label for="rsMax">Lecturer workload warning above (units a semester)</label>
                        <input id="rsMax" type="number" min="0" name="lecturer_max_units" class="form-control" value="<?php echo (int) $settings['lecturer_max_units']; ?>"><span class="help-block">0 = no warning. Shown in Course Allocation.</span></div>
                    <p class="tx-muted">Registration dates (open, close, add/drop) are set on each semester in Sessions &amp; Semesters. Level advisers are chosen in Course Allocation.</p>
                    <button class="btn btn-primary">Save settings</button>
                </div>
                <?php echo form_close(); ?>
            </details>
        <?php } ?>
    </section>
</div>
