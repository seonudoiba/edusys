<?php
/* Cohorts (tertiary/Cohorts). */
$e = function ($v) { return html_escape((string) $v); };
$x = $edit ?: array('id' => 0, 'name' => '', 'programme_id' => 0, 'starts' => '', 'ends' => '', 'staff_id' => 0, 'capacity' => '', 'status' => 'planned');
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-wrench"></i> Cohorts</h1><p>Batches of each trade, starting any month, assessed unit by unit for competence. <?php echo $all ? '' : 'The cohorts you teach.'; ?></p></div></div>
        <?php if (!$rows) { ?><div class="tx-empty"><i class="fa fa-wrench"></i><b>No cohorts yet</b><span><?php echo $all ? 'Start one below. Its trade is a programme; its units are the courses in the programme\'s curriculum.' : 'No cohort names you as its instructor.'; ?></span></div><?php } else { ?>
        <div class="tx-card"><table class="table tx-table"><thead><tr><th>Cohort</th><th>Trade</th><th>Dates</th><th>Instructor</th><th>Students</th><th>Status</th><th></th></tr></thead><tbody>
            <?php foreach ($rows as $r) { $n = $counts[(int) $r['id']] ?? array('n' => 0, 'certified' => 0); ?>
                <tr><td><b><?php echo $e($r['name']); ?></b></td><td><?php echo $e($r['programme']); ?></td>
                    <td class="tx-muted"><?php echo $r['starts'] ? $e(date('M Y', strtotime($r['starts'])) . ($r['ends'] ? ' – ' . date('M Y', strtotime($r['ends'])) : '')) : '—'; ?></td>
                    <td><?php echo $e(trim($r['staff_name'] . ' ' . $r['staff_surname'])) ?: '<span class="tx-muted">—</span>'; ?></td>
                    <td><?php echo (int) $n['n']; ?><?php echo (int) $r['capacity'] ? ' / ' . (int) $r['capacity'] : ''; ?><div class="tx-muted"><?php echo (int) $n['certified']; ?> certified</div></td>
                    <td><span class="tx-pill <?php echo $r['status'] === 'running' ? 'on' : ''; ?>"><?php echo $e(Tx_competence::COHORT_STATUSES[$r['status']]); ?></span></td>
                    <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end"><a class="btn btn-primary btn-xs" href="<?php echo site_url('tertiary/cohorts/view/' . (int) $r['id']); ?>">Open</a>
                        <?php if ($all) { ?><a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/cohorts?edit=' . (int) $r['id']); ?>#coForm">Edit</a><?php } ?></div></td></tr>
            <?php } ?>
        </tbody></table></div>
        <?php } ?>
        <?php if ($all) { ?>
        <div class="tx-card" id="coForm" style="margin-top:16px;max-width:820px"><div class="tx-card-head"><h3><?php echo $x['id'] ? 'Edit cohort' : 'Start a cohort'; ?></h3></div>
            <?php echo form_open('tertiary/cohorts/save', array('class' => 'tx-card-body')); ?><input type="hidden" name="id" value="<?php echo (int) $x['id']; ?>">
                <div class="row">
                    <div class="col-sm-5 form-group"><label for="coN">Name</label><input id="coN" name="name" class="form-control" maxlength="120" required value="<?php echo $e($x['name']); ?>" placeholder="e.g. Welding, March 2027"></div>
                    <div class="col-sm-7 form-group"><label for="coP">Trade (programme)</label><select id="coP" name="programme_id" class="form-control" required><option value="">Choose…</option><?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"<?php echo (int) $p['id'] === (int) $x['programme_id'] ? ' selected' : ''; ?>><?php echo $e($p['name']); ?></option><?php } ?></select></div>
                </div>
                <div class="row">
                    <div class="col-sm-3 col-xs-6 form-group"><label for="coS">Starts</label><input id="coS" type="date" name="starts" class="form-control" value="<?php echo $e($x['starts']); ?>"></div>
                    <div class="col-sm-3 col-xs-6 form-group"><label for="coE">Ends</label><input id="coE" type="date" name="ends" class="form-control" value="<?php echo $e($x['ends']); ?>"></div>
                    <div class="col-sm-2 col-xs-6 form-group"><label for="coC">Capacity</label><input id="coC" type="number" min="0" name="capacity" class="form-control" value="<?php echo $e($x['capacity']); ?>" placeholder="0 = any"></div>
                    <div class="col-sm-4 col-xs-6 form-group"><label for="coT">Status</label><select id="coT" name="status" class="form-control"><?php foreach (Tx_competence::COHORT_STATUSES as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $k === $x['status'] ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select></div>
                </div>
                <div class="form-group" style="max-width:420px"><label for="coI">Instructor</label><select id="coI" name="staff_id" class="form-control"><option value="">Choose…</option><?php foreach ($staff as $id => $name) { ?><option value="<?php echo (int) $id; ?>"<?php echo (int) $id === (int) $x['staff_id'] ? ' selected' : ''; ?>><?php echo $e($name); ?></option><?php } ?></select></div>
                <button class="btn btn-primary"><?php echo $x['id'] ? 'Save' : 'Start cohort'; ?></button> <?php if ($x['id']) { ?><a class="btn btn-link" href="<?php echo site_url('tertiary/cohorts'); ?>">Cancel</a><?php } ?>
            <?php echo form_close(); ?></div>
        <?php } ?>
    </section>
</div>
