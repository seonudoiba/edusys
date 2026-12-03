<?php
/* Students in Programmes (tertiary/Students). */
$e = function ($v) { return html_escape((string) $v); };
$pill = array('active' => 'on', 'graduated' => 'on', 'withdrawn' => 'off', 'rusticated' => 'off', 'suspended' => 'off');
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-users"></i> Students in Programmes</h1>
                <p>A student's programme and level are their <?php echo $e(strtolower(Institution::term('programme'))); ?> and level on Add/Edit Student; moving them there moves them here.</p></div>
            <div class="tx-actions">
                <a class="btn btn-primary" href="<?php echo site_url('student/create'); ?>"><i class="fa fa-user-plus"></i> Admit a student</a>
                <?php if ($can_edit) { ?><?php echo form_open('tertiary/students/sync', array('class' => 'tx-inline')); ?><button class="btn btn-default"><i class="fa fa-refresh"></i> Bring up to date</button><?php echo form_close(); ?><?php } ?>
            </div>
        </div>
        <?php if ($unplaced) { ?>
            <div class="alert alert-warning"><?php echo (int) $unplaced; ?> student<?php echo $unplaced === 1 ? ' is' : 's are'; ?> in this session but not in a programme yet (their class or section is not a level or programme). Edit them and choose a level and programme.</div>
        <?php } ?>
        <form method="get" class="tx-filter">
            <input type="search" name="q" class="form-control" placeholder="Name or <?php echo $e(strtolower(Institution::term('matric_no'))); ?>" value="<?php echo $e($f['q']); ?>" aria-label="Search">
            <select name="programme" class="form-control" aria-label="Programme"><option value="">All programmes</option>
                <?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"<?php echo (int) $p['id'] === $f['programme'] ? ' selected' : ''; ?>><?php echo $e($p['name']); ?></option><?php } ?></select>
            <select name="level" class="form-control" aria-label="Level"><option value="">All levels</option>
                <?php foreach ($levels as $l) { ?><option value="<?php echo (int) $l['id']; ?>"<?php echo (int) $l['id'] === $f['level'] ? ' selected' : ''; ?>><?php echo $e($l['name']); ?></option><?php } ?></select>
            <select name="status" class="form-control" aria-label="Status"><option value="">Any status</option>
                <?php foreach ($statuses as $k => $label) { if ($k === 'changed') { continue; } ?><option value="<?php echo $e($k); ?>"<?php echo $k === $f['status'] ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select>
            <button class="btn btn-default"><i class="fa fa-filter"></i> Show</button>
        </form>
        <?php if (!$rows) { ?>
            <div class="tx-empty"><i class="fa fa-users"></i><b>No students <?php echo array_filter($f) ? 'match' : 'in programmes yet'; ?></b>
                <span>Admit students with Add Student: choose their level and programme.</span></div>
        <?php } else { ?>
            <div class="tx-card">
                <table class="table tx-table">
                    <thead><tr><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Name</th><th>Programme</th><th>Level</th><th>Entry</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r) { ?>
                        <tr>
                            <td><span class="tx-code"><?php echo $e($r['admission_no']); ?></span></td>
                            <td><a href="<?php echo site_url('student/view/' . (int) $r['student_id']); ?>"><b><?php echo $e(strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename'])); ?></b></a></td>
                            <td><?php echo $e($r['programme']); ?></td>
                            <td><?php echo $e($r['level']); ?></td>
                            <td class="tx-muted"><?php echo $e(isset($modes[$r['entry_mode']]) ? $modes[$r['entry_mode']] : $r['entry_mode']); ?></td>
                            <td><span class="tx-pill <?php echo isset($pill[$r['status']]) ? $pill[$r['status']] : ''; ?>"><?php echo $e(isset($statuses[$r['status']]) ? strtok($statuses[$r['status']], ' ') : $r['status']); ?></span>
                                <?php if ($r['status_reason']) { ?><div class="tx-muted"><?php echo $e($r['status_reason']); ?></div><?php } ?></td>
                            <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                                <a class="btn btn-default btn-xs" href="<?php echo site_url('student/edit/' . (int) $r['student_id']); ?>" title="Change level or programme"><i class="fa fa-pencil"></i> Edit</a>
                                <?php if ($can_edit) { ?><button type="button" class="btn btn-default btn-xs" data-toggle="modal" data-target="#stStatus" data-id="<?php echo (int) $r['id']; ?>" data-status="<?php echo $e($r['status']); ?>" data-name="<?php echo $e($r['firstname'] . ' ' . $r['lastname']); ?>">Status</button><?php } ?>
                            </div></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <p class="tx-muted"><?php echo count($rows); ?> shown.</p>
        <?php } ?>
    </section>
</div>
<?php if ($can_edit) { ?>
<div class="modal fade" id="stStatus" tabindex="-1" role="dialog" aria-labelledby="stStatusTitle">
    <div class="modal-dialog modal-sm" role="document"><div class="modal-content">
        <?php echo form_open('tertiary/students/status'); ?>
        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button><h4 class="modal-title" id="stStatusTitle">Status</h4></div>
        <div class="modal-body">
            <input type="hidden" name="id">
            <div class="form-group"><label for="stS">Status</label>
                <select id="stS" name="status" class="form-control"><?php foreach ($statuses as $k => $label) { if ($k === 'changed') { continue; } ?><option value="<?php echo $e($k); ?>"><?php echo $e($label); ?></option><?php } ?></select></div>
            <div class="form-group"><label for="stR">Reason</label><input id="stR" name="reason" class="form-control" maxlength="255" placeholder="e.g. Senate decision, 12 March 2027"><span class="help-block">Needed for anything but Active.</span></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
        <?php echo form_close(); ?>
    </div></div>
</div>
<script>
$(function () {
    $('#stStatus').on('show.bs.modal', function (ev) {
        var b = $(ev.relatedTarget), f = $(this).find('form');
        f[0].reset(); f.find('[name=id]').val(b.data('id')); f.find('[name=status]').val(b.data('status'));
        $('#stStatusTitle').text('Status: ' + b.data('name'));
    });
});
</script>
<?php } ?>
