<?php
/* Graduation (tertiary/Graduation): final year, graduating list (check, clearance, approval), approved. */
$e = function ($v) { return html_escape((string) $v); };
$q = function (array $x) use ($f) { return site_url('tertiary/graduation?' . http_build_query(array_filter($x + array('session' => $f['session'], 'programme' => $f['programme'])))); };
$pill = array('candidate' => '', 'cleared' => 'on', 'approved' => 'on', 'withheld' => 'off');
?>
<?php $this->load->view('tertiary/_style'); ?>
<style>
.gr-tabs{display:flex;gap:6px;margin-bottom:14px;flex-wrap:wrap}
.gr-tabs a{padding:7px 14px;border-radius:99px;background:#fff;border:1px solid #e2e8f0;font-weight:700;color:#334155}
.gr-tabs a.on{background:#1e3a8a;color:#fff;border-color:#1e3a8a}
.gr-checks{font-size:12px;line-height:1.5}
.gr-checks .no{color:#b91c1c;font-weight:700}
.gr-unit{display:inline-flex;align-items:center;gap:3px;margin:0 8px 3px 0;font-size:12px;font-weight:600;white-space:nowrap}
</style>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-graduation-cap"></i> Graduation</h1><p>Final-year check, clearance by units, <?php echo Institution::type() === 'university' ? 'Senate' : 'Academic Board'; ?> approval, notifications of result.</p></div>
            <div class="tx-actions">
                <a class="btn btn-default" target="_blank" rel="noopener" href="<?php echo site_url('tertiary/graduation/convocation?session=' . (int) $f['session']); ?>"><i class="fa fa-list"></i> Convocation list</a>
                <a class="btn btn-default" href="<?php echo site_url('tertiary/graduation/nysc?session=' . (int) $f['session']); ?>"><i class="fa fa-download"></i> NYSC list (CSV)</a>
            </div>
        </div>
        <div class="gr-tabs">
            <a class="<?php echo $tab === 'final' ? 'on' : ''; ?>" href="<?php echo $q(array('tab' => 'final')); ?>">Final-year students</a>
            <a class="<?php echo $tab === 'list' ? 'on' : ''; ?>" href="<?php echo $q(array('tab' => 'list')); ?>">Graduating list</a>
            <a class="<?php echo $tab === 'approved' ? 'on' : ''; ?>" href="<?php echo $q(array('tab' => 'approved')); ?>">Approved</a>
        </div>
        <?php if ($tab !== 'final') { ?>
        <form method="get" class="tx-filter"><input type="hidden" name="tab" value="<?php echo $e($tab); ?>">
            <select name="session" class="form-control" aria-label="Session"><?php foreach ($sessions as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $s['id'] === (int) $f['session'] ? ' selected' : ''; ?>><?php echo $e($s['session']); ?></option><?php } ?></select>
            <select name="programme" class="form-control" aria-label="Programme"><option value="">All programmes</option><?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"<?php echo (int) $p['id'] === $f['programme'] ? ' selected' : ''; ?>><?php echo $e($p['name']); ?></option><?php } ?></select>
            <button class="btn btn-default"><i class="fa fa-filter"></i> Show</button>
        </form>
        <?php } ?>

        <?php if ($tab === 'final') { ?>
            <?php if (!$final) { ?><div class="tx-empty"><i class="fa fa-users"></i><b>No active students in the last level of their programme</b></div><?php } else { ?>
            <?php echo form_open('tertiary/graduation/add'); ?><input type="hidden" name="session" value="<?php echo (int) $f['session']; ?>">
                <div class="tx-card"><table class="table tx-table"><thead><tr><th><input type="checkbox" onclick="document.querySelectorAll('.gr-pick').forEach(function(c){c.checked=this.checked}.bind(this))" aria-label="All"></th><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Student</th><th>Programme</th><th>Level</th><th></th></tr></thead><tbody>
                <?php foreach ($final as $r) { $on = isset($listed[(int) $r['student_id']]); ?>
                    <tr><td><?php if ($can_add) { ?><input type="checkbox" class="gr-pick" name="student_ids[]" value="<?php echo (int) $r['student_id']; ?>"<?php echo $on ? '' : ' checked'; ?> aria-label="Pick"><?php } ?></td>
                        <td><span class="tx-code"><?php echo $e($r['admission_no']); ?></span></td><td><?php echo $e(strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename'])); ?></td>
                        <td><?php echo $e($r['programme']); ?></td><td><?php echo $e($r['level']); ?></td><td><?php echo $on ? '<span class="tx-pill on">on the list</span>' : ''; ?></td></tr>
                <?php } ?>
                </tbody></table></div>
                <?php if ($can_add) { ?><p style="margin-top:8px"><button class="btn btn-primary"><i class="fa fa-plus"></i> Put the ticked on the graduating list and check them</button></p><?php } ?>
            <?php echo form_close(); ?>
            <?php } ?>

        <?php } elseif ($tab === 'list') { ?>
            <?php if (!$rows) { ?><div class="tx-empty"><i class="fa fa-graduation-cap"></i><b>No one on the graduating list<?php echo $f['programme'] ? ' for this programme' : ''; ?></b><span>Start from Final-year students.</span></div><?php } else { ?>
            <?php if ($can_edit) { echo form_open('tertiary/graduation/recheck', array('style' => 'margin-bottom:8px')); ?><input type="hidden" name="session" value="<?php echo (int) $f['session']; ?>"><button class="btn btn-default btn-sm"><i class="fa fa-refresh"></i> Check everyone again</button> <span class="tx-muted">After results or payments change.</span><?php echo form_close(); } ?>
            <?php echo form_open('tertiary/graduation/clearance', array('id' => 'grClear')); ?><input type="hidden" name="session" value="<?php echo (int) $f['session']; ?>"><input type="hidden" name="programme" value="<?php echo (int) $f['programme']; ?>"><?php echo form_close(); ?>
            <?php echo form_open('tertiary/graduation/approve', array('id' => 'grApprove')); ?><input type="hidden" name="session" value="<?php echo (int) $f['session']; ?>"><?php echo form_close(); ?>
            <div class="tx-card"><table class="table tx-table"><thead><tr><th></th><th>Graduand</th><th>CGPA / class</th><th>Check</th><th>Clearance</th><th>Status</th><th></th></tr></thead><tbody>
            <?php foreach ($rows as $g) { $checks = json_decode((string) $g['checks'], true) ?: array(); $cl = json_decode((string) $g['clearance'], true) ?: array(); $ready = $g['status'] === 'cleared' && Tx_graduation::passes($checks); ?>
                <tr><td><?php if ($can_edit && $g['status'] !== 'approved') { ?><input type="checkbox" form="grApprove" name="ids[]" value="<?php echo (int) $g['id']; ?>"<?php echo $ready ? ' checked' : ' disabled'; ?> aria-label="Approve"><?php } ?></td>
                    <td><b><?php echo $e(strtoupper($g['lastname']) . ', ' . trim($g['firstname'] . ' ' . $g['middlename'])); ?></b><div class="tx-muted"><?php echo $e($g['admission_no'] . ' · ' . $g['programme']); ?></div></td>
                    <td><b><?php echo $g['cgpa'] !== null ? $e(number_format((float) $g['cgpa'], 2)) : '—'; ?></b><div class="tx-muted"><?php echo $e($g['class_of_degree']); ?></div></td>
                    <td class="gr-checks"><?php foreach ($checks as $c) { ?><div class="<?php echo $c['ok'] ? '' : 'no'; ?>"><?php echo $c['ok'] ? '✓' : '✗'; ?> <?php echo $e($c['text']); ?></div><?php } ?></td>
                    <td><input type="hidden" form="grClear" name="shown[]" value="<?php echo (int) $g['id']; ?>">
                        <?php foreach ($units as $i => $u) { ?><label class="gr-unit"><input type="checkbox" form="grClear" name="clear[<?php echo (int) $g['id']; ?>][<?php echo $i; ?>]" value="1"<?php echo isset($cl[$u]) ? ' checked' : ''; ?><?php echo $can_edit && $g['status'] !== 'approved' ? '' : ' disabled'; ?>> <?php echo $e($u); ?></label><?php } ?></td>
                    <td><span class="tx-pill <?php echo $pill[$g['status']] ?? ''; ?>"><?php echo $e(Tx_graduation::STATUSES[$g['status']] ?? $g['status']); ?></span></td>
                    <td class="text-right"><?php if ($can_edit && $g['status'] !== 'approved') { echo form_open('tertiary/graduation/withhold/' . (int) $g['id'], array('class' => 'tx-inline')); ?><button class="btn btn-link btn-xs"><?php echo $g['status'] === 'withheld' ? 'Release' : 'Withhold'; ?></button><?php echo form_close(); } ?></td></tr>
            <?php } ?>
            </tbody></table></div>
            <?php if ($can_edit) { ?>
                <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;margin-top:10px">
                    <button class="btn btn-default" form="grClear"><i class="fa fa-save"></i> Save clearance</button>
                    <div style="display:flex;gap:6px;align-items:flex-end"><div><label for="grDate" style="display:block;margin:0">Date of <?php echo Institution::type() === 'university' ? 'Senate' : 'Academic Board'; ?> approval</label><input id="grDate" type="date" name="senate_date" form="grApprove" class="form-control" required></div>
                        <button class="btn btn-success" form="grApprove" onclick="return confirm('Approve the ticked graduands? Their programme records become graduated.')"><i class="fa fa-check"></i> Approve the ticked</button></div>
                </div>
                <p class="tx-muted" style="margin-top:6px">Only cleared graduands whose check passes can be ticked for approval.</p>
            <?php } ?>
            <?php } ?>

        <?php } else { ?>
            <?php if (!$rows) { ?><div class="tx-empty"><i class="fa fa-graduation-cap"></i><b>No approved graduands<?php echo $f['programme'] ? ' for this programme' : ''; ?> this session</b></div><?php } else { ?>
            <p><a class="btn btn-primary" target="_blank" rel="noopener" href="<?php echo site_url('tertiary/graduation/letter?' . http_build_query(array_filter(array('session' => $f['session'], 'programme' => $f['programme'])))); ?>"><i class="fa fa-print"></i> Print all notifications of result</a></p>
            <div class="tx-card"><table class="table tx-table"><thead><tr><th>Graduand</th><th>Class</th><th>With effect from</th><th>Certificate</th><th></th></tr></thead><tbody>
            <?php foreach ($rows as $g) { ?>
                <tr><td><b><?php echo $e(strtoupper($g['lastname']) . ', ' . trim($g['firstname'] . ' ' . $g['middlename'])); ?></b><div class="tx-muted"><?php echo $e($g['admission_no'] . ' · ' . $g['programme'] . ' · ' . $g['code']); ?></div></td>
                    <td><?php echo $e($g['class_of_degree']); ?> <span class="tx-muted">(<?php echo $e(number_format((float) $g['cgpa'], 2)); ?>)</span></td>
                    <td><?php echo $e(date('j M Y', strtotime($g['senate_date']))); ?></td>
                    <td><?php if ($can_edit) { echo form_open('tertiary/graduation/certificate/' . (int) $g['id'], array('style' => 'display:flex;gap:4px;flex-wrap:wrap')); ?>
                            <input name="certificate_no" class="form-control input-sm" style="width:110px" placeholder="Cert. no" value="<?php echo $e($g['certificate_no']); ?>" aria-label="Certificate number">
                            <input type="date" name="convocation_date" class="form-control input-sm" style="width:140px" value="<?php echo $e($g['convocation_date']); ?>" aria-label="Convocation date">
                            <input name="collected_by" class="form-control input-sm" style="width:150px" placeholder="Collected by" value="<?php echo $e($g['collected_by']); ?>" aria-label="Collected by">
                            <button class="btn btn-default btn-sm">Save</button>
                        <?php echo form_close(); } else { echo $e($g['certificate_no'] ?: ''); } ?>
                        <?php if ($g['collected_at']) { ?><div class="tx-muted">Collected <?php echo $e(date('j M Y', strtotime($g['collected_at']))); ?></div><?php } ?></td>
                    <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end"><a class="btn btn-default btn-xs" target="_blank" rel="noopener" href="<?php echo site_url('tertiary/graduation/letter/' . (int) $g['id']); ?>">Notification of result</a>
                        <?php if ($can_edit) { echo form_open('tertiary/graduation/unapprove/' . (int) $g['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Take this approval back? The letter will no longer check as valid.')")); ?><button class="btn btn-link btn-xs">Take back</button><?php echo form_close(); } ?></div></td></tr>
            <?php } ?>
            </tbody></table></div>
            <?php } ?>
        <?php } ?>

        <?php if ($can_edit) { ?>
        <div class="tx-card" style="margin-top:16px;max-width:720px"><div class="tx-card-head"><h3><i class="fa fa-cog"></i> Graduation settings</h3></div>
            <?php echo form_open('tertiary/graduation/settings', array('class' => 'tx-card-body')); ?>
                <div class="row">
                    <div class="col-sm-5 form-group"><label for="gsU">Clearance units (one per line)</label><textarea id="gsU" name="grad_clearance_units" class="form-control" rows="5"><?php echo $e(str_replace('|', "\n", $settings['grad_clearance_units'])); ?></textarea></div>
                    <div class="col-sm-7">
                        <div class="form-group"><label for="gsN">Notification of result: signatory's name</label><input id="gsN" name="nr_signatory_name" class="form-control" maxlength="120" value="<?php echo $e($settings['nr_signatory_name']); ?>"></div>
                        <div class="form-group"><label for="gsT">Title</label><input id="gsT" name="nr_signatory_title" class="form-control" maxlength="150" value="<?php echo $e($settings['nr_signatory_title']); ?>" placeholder="e.g. Deputy Registrar II"></div>
                        <div class="form-group"><label for="gsD">Unit</label><input id="gsD" name="nr_signatory_unit" class="form-control" maxlength="150" value="<?php echo $e($settings['nr_signatory_unit']); ?>" placeholder="e.g. Examinations and Records Unit"></div>
                        <div class="form-group" style="max-width:200px"><label for="gsY">Valid for (years, 0 = no line)</label><input id="gsY" name="nr_valid_years" type="number" min="0" max="20" class="form-control" value="<?php echo (int) $settings['nr_valid_years']; ?>"></div>
                    </div>
                </div>
                <button class="btn btn-primary">Save settings</button>
            <?php echo form_close(); ?></div>
        <?php } ?>
    </section>
</div>
