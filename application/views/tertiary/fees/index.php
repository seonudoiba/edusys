<?php
/* Fees by Programme (tertiary/Fees). */
$e = function ($v) { return html_escape((string) $v); };
$any = '<span class="tx-muted">any</span>';
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-money"></i> Fees by Programme</h1>
                <p>Which fee group goes to which students: by programme, level, study mode and entry mode. Fee groups and amounts are in Fees &gt; Fees Master.</p></div>
            <?php if ($can_edit && $rules) { ?><div class="tx-actions"><?php echo form_open('tertiary/feerules/assign', array('class' => 'tx-inline')); ?><button class="btn btn-primary"><i class="fa fa-check"></i> Assign all rules</button><?php echo form_close(); ?></div><?php } ?>
        </div>
        <?php if (!$groups) { ?>
            <div class="tx-empty"><i class="fa fa-money"></i><b>No fee groups in this session yet</b><span>Make them in Fees &gt; Fees Master (e.g. "School fees – 100 Level", "Acceptance fee"), then come back to say who pays them.</span></div>
        <?php } else { ?>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,2fr) minmax(300px,1fr);align-items:start">
            <div class="tx-card">
                <table class="table tx-table">
                    <thead><tr><th>Fee group</th><th>Programme</th><th>Level</th><th>Mode</th><th>Entry</th><th>Students</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($rules as $r) { ?>
                        <tr>
                            <td><b><?php echo $e(isset($groups[(int) $r['fee_session_group_id']]) ? $groups[(int) $r['fee_session_group_id']] : '?'); ?></b></td>
                            <td><?php echo $r['programme'] ? $e($r['programme']) : $any; ?></td>
                            <td><?php echo $r['level'] ? $e($r['level']) : $any; ?></td>
                            <td><?php echo $r['study_mode'] ? $e($modes[$r['study_mode']] ?? $r['study_mode']) : $any; ?></td>
                            <td><?php echo $r['entry_mode'] ? $e($entry_modes[$r['entry_mode']] ?? $r['entry_mode']) : $any; ?></td>
                            <td><?php echo (int) $r['matching']; ?><?php if ($r['waiting']) { ?> <span class="tx-pill off"><?php echo (int) $r['waiting']; ?> not given yet</span><?php } ?></td>
                            <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                                <?php if ($can_edit && $r['waiting']) { ?><?php echo form_open('tertiary/feerules/assign/' . (int) $r['id'], array('class' => 'tx-inline')); ?><button class="btn btn-default btn-xs">Assign</button><?php echo form_close(); ?><?php } ?>
                                <?php if ($can_delete) { ?><?php echo form_open('tertiary/feerules/delete/' . (int) $r['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Delete this rule? Fees already given stay.')")); ?><button class="btn btn-link btn-xs text-danger">Delete</button><?php echo form_close(); ?><?php } ?>
                            </div></td>
                        </tr>
                    <?php } ?>
                    <?php if (!$rules) { ?><tr><td colspan="7" class="tx-muted">No rules yet. Add one: for example School fees for 100 Level, all programmes.</td></tr><?php } ?>
                    </tbody>
                </table>
            </div>
            <?php if ($can_add) { ?>
            <div class="tx-card">
                <div class="tx-card-head"><h3>Add a rule</h3></div>
                <?php echo form_open('tertiary/feerules/save'); ?>
                <div class="tx-card-body">
                    <div class="form-group"><label for="frGroup">Fee group</label>
                        <select id="frGroup" name="fee_session_group_id" class="form-control" required><?php foreach ($groups as $gid => $name) { ?><option value="<?php echo (int) $gid; ?>"><?php echo $e($name); ?></option><?php } ?></select></div>
                    <div class="form-group"><label for="frProg">Programme</label>
                        <select id="frProg" name="programme_id" class="form-control"><option value="">Any programme</option><?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"><?php echo $e($p['name']); ?></option><?php } ?></select></div>
                    <div class="form-group"><label for="frLevel">Level</label>
                        <select id="frLevel" name="level_id" class="form-control"><option value="">Any level</option><?php foreach ($levels as $l) { ?><option value="<?php echo (int) $l['id']; ?>"><?php echo $e($l['name']); ?></option><?php } ?></select></div>
                    <div class="row">
                        <div class="col-sm-6 form-group"><label for="frMode">Study mode</label>
                            <select id="frMode" name="study_mode" class="form-control"><option value="">Any</option><?php foreach ($modes as $k => $label) { ?><option value="<?php echo $e($k); ?>"><?php echo $e($label); ?></option><?php } ?></select></div>
                        <div class="col-sm-6 form-group"><label for="frEntry">Entry mode</label>
                            <select id="frEntry" name="entry_mode" class="form-control"><option value="">Any</option><?php foreach ($entry_modes as $k => $label) { ?><option value="<?php echo $e($k); ?>"><?php echo $e($label); ?></option><?php } ?></select></div>
                    </div>
                    <?php if ($can_edit) { ?><div class="checkbox"><label><input type="checkbox" name="assign_now" value="1" checked> Give the fees to matching students now</label></div><?php } ?>
                    <button class="btn btn-primary"><i class="fa fa-check"></i> Save rule</button>
                </div>
                <?php echo form_close(); ?>
            </div>
            <?php } ?>
        </div>
        <?php } ?>
    </section>
</div>
