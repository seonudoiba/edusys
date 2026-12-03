<?php
/* Level Advisers (tertiary/Allocation::advisers). */
$e = function ($v) { return html_escape((string) $v); };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-user-circle"></i> Level Advisers</h1>
            <p><a href="<?php echo site_url('tertiary/allocation'); ?>"><i class="fa fa-arrow-left"></i> Course Allocation</a> · A level adviser approves their students' course registrations first; the HOD approves after.</p></div></div>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,2fr) minmax(280px,1fr);align-items:start">
            <div class="tx-card">
                <table class="table tx-table">
                    <thead><tr><th>Level</th><th>Programme</th><th>Adviser</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r) { ?>
                        <tr><td><b><?php echo $e($r['level']); ?></b></td><td><?php echo $r['programme'] ? $e($r['programme']) : '<span class="tx-muted">all programmes</span>'; ?></td>
                            <td><?php echo $e(trim($r['name'] . ' ' . $r['surname'])); ?></td>
                            <td class="text-right"><?php if ($can_delete) { ?><?php echo form_open('tertiary/allocation/remove_adviser/' . (int) $r['id'], array('class' => 'tx-inline')); ?><button class="btn btn-link btn-xs text-danger">Remove</button><?php echo form_close(); ?><?php } ?></td></tr>
                    <?php } ?>
                    <?php if (!$rows) { ?><tr><td colspan="4" class="tx-muted">No level advisers yet. Until there are, HODs and admins approve registrations.</td></tr><?php } ?>
                    </tbody>
                </table>
            </div>
            <?php if ($can_edit) { ?>
            <div class="tx-card"><div class="tx-card-head"><h3>Add a level adviser</h3></div>
                <?php echo form_open('tertiary/allocation/add_adviser'); ?>
                <div class="tx-card-body">
                    <div class="form-group"><label for="avLevel">Level</label><select id="avLevel" name="level_id" class="form-control" required><?php foreach ($levels as $l) { ?><option value="<?php echo (int) $l['id']; ?>"><?php echo $e($l['name']); ?></option><?php } ?></select></div>
                    <div class="form-group"><label for="avProg">Programme</label><select id="avProg" name="programme_id" class="form-control"><option value="">All programmes of the level</option><?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"><?php echo $e($p['name']); ?></option><?php } ?></select></div>
                    <div class="form-group"><label for="avStaff">Adviser</label><select id="avStaff" name="staff_id" class="form-control" required><option value="">Choose…</option><?php foreach ($staff as $sid => $label) { ?><option value="<?php echo (int) $sid; ?>"><?php echo $e($label); ?></option><?php } ?></select></div>
                    <button class="btn btn-primary">Add</button>
                </div>
                <?php echo form_close(); ?>
            </div>
            <?php } ?>
        </div>
    </section>
</div>
