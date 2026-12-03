<?php
/* Faculties & Departments (tertiary/Structure). */
$e = function ($v) { return html_escape((string) $v); };
$F = Institution::term('faculty');
$Fs = Institution::term('faculties');
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-sitemap"></i> <?php echo $e($Fs); ?> &amp; Departments</h1>
                <p>Each department belongs to a <?php echo $e(strtolower($F)); ?>. Programmes and courses belong to a department.</p></div>
            <?php if ($can_add) { ?>
                <div class="tx-actions">
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#txFaculty" data-new="1"><i class="fa fa-plus"></i> Add <?php echo $e(strtolower($F)); ?></button>
                    <?php if ($faculties) { ?><button type="button" class="btn btn-default" data-toggle="modal" data-target="#txDept" data-new="1"><i class="fa fa-plus"></i> Add department</button><?php } ?>
                </div>
            <?php } ?>
        </div>

        <?php if (!$faculties) { ?>
            <div class="tx-empty"><i class="fa fa-university"></i><b>No <?php echo $e(strtolower($Fs)); ?> yet</b>
                <span>Start with your <?php echo $e(strtolower($Fs)); ?> (e.g. "<?php echo $F === 'School' ? 'School of Science and Technology' : 'Faculty of Science'; ?>"), then add their departments.</span></div>
        <?php } ?>

        <div class="tx-cards">
            <?php foreach ($faculties as $f) { $deps = isset($departments[(int) $f['id']]) ? $departments[(int) $f['id']] : array(); ?>
                <div class="tx-card">
                    <div class="tx-card-head">
                        <div>
                            <h3><?php echo $e($f['name']); ?> <?php if ($f['code'] !== '') { ?><span class="tx-code"><?php echo $e($f['code']); ?></span><?php } ?></h3>
                            <div class="tx-muted">Dean: <?php echo $f['dean_staff_id'] && isset($staff[(int) $f['dean_staff_id']]) ? $e($staff[(int) $f['dean_staff_id']]) : '<i>not set</i>'; ?> · <?php echo count($deps); ?> department<?php echo count($deps) === 1 ? '' : 's'; ?></div>
                        </div>
                        <div class="tx-row-actions">
                            <?php if ($can_edit) { ?><button type="button" class="btn btn-default btn-xs" data-toggle="modal" data-target="#txFaculty"
                                data-id="<?php echo (int) $f['id']; ?>" data-name="<?php echo $e($f['name']); ?>" data-code="<?php echo $e($f['code']); ?>"
                                data-dean="<?php echo (int) $f['dean_staff_id']; ?>" data-sort="<?php echo (int) $f['sort']; ?>"><i class="fa fa-pencil"></i> Edit</button><?php } ?>
                            <?php if ($can_delete && !$deps) { ?><?php echo form_open('tertiary/structure/delete_faculty/' . (int) $f['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Delete this " . strtolower($F) . "?')")); ?><button class="btn btn-link btn-xs text-danger">Delete</button><?php echo form_close(); ?><?php } ?>
                        </div>
                    </div>
                    <?php if ($deps) { ?>
                        <table class="table tx-table">
                            <thead><tr><th>Department</th><th>Code</th><th>Head of department</th><th>Programmes</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($deps as $d) { $n = isset($programme_counts[(int) $d['id']]) ? $programme_counts[(int) $d['id']] : 0; ?>
                                <tr>
                                    <td><b><?php echo $e($d['name']); ?></b></td>
                                    <td><span class="tx-code"><?php echo $e($d['code']); ?></span></td>
                                    <td><?php echo $d['hod_staff_id'] && isset($staff[(int) $d['hod_staff_id']]) ? $e($staff[(int) $d['hod_staff_id']]) : '<span class="tx-muted">not set</span>'; ?></td>
                                    <td><a href="<?php echo site_url('tertiary/programmes?department=' . (int) $d['id']); ?>"><?php echo $n; ?></a></td>
                                    <td class="text-right">
                                        <?php if ($can_edit) { ?><button type="button" class="btn btn-default btn-xs" data-toggle="modal" data-target="#txDept"
                                            data-id="<?php echo (int) $d['id']; ?>" data-faculty="<?php echo (int) $d['faculty_id']; ?>" data-name="<?php echo $e($d['name']); ?>"
                                            data-code="<?php echo $e($d['code']); ?>" data-hod="<?php echo (int) $d['hod_staff_id']; ?>" data-sort="<?php echo (int) $d['sort']; ?>"><i class="fa fa-pencil"></i> Edit</button><?php } ?>
                                        <?php if ($can_delete && !$n) { ?><?php echo form_open('tertiary/structure/delete_department/' . (int) $d['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Delete this department?')")); ?><button class="btn btn-link btn-xs text-danger">Delete</button><?php echo form_close(); ?><?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    <?php } else { ?>
                        <p class="tx-muted tx-pad">No departments yet.</p>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </section>
</div>

<?php $staff_select = function ($name, $id) use ($staff, $e) { ?>
    <select name="<?php echo $name; ?>" id="<?php echo $id; ?>" class="form-control"><option value="">Not set</option>
        <?php foreach ($staff as $sid => $label) { ?><option value="<?php echo (int) $sid; ?>"><?php echo $e($label); ?></option><?php } ?>
    </select>
<?php }; ?>

<div class="modal fade" id="txFaculty" tabindex="-1" role="dialog" aria-labelledby="txFacultyTitle">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <?php echo form_open('tertiary/structure/save_faculty'); ?>
        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button><h4 class="modal-title" id="txFacultyTitle"><?php echo $e($F); ?></h4></div>
        <div class="modal-body">
            <input type="hidden" name="id">
            <div class="form-group"><label for="txfName">Name</label><input id="txfName" name="name" class="form-control" required maxlength="150" placeholder="<?php echo $F === 'School' ? 'School of Science and Technology' : 'Faculty of Science'; ?>"></div>
            <div class="row">
                <div class="col-sm-6 form-group"><label for="txfCode">Short code</label><input id="txfCode" name="code" class="form-control" maxlength="20" placeholder="e.g. COLPHYS"></div>
                <div class="col-sm-6 form-group"><label for="txfSort">Order</label><input id="txfSort" name="sort" type="number" class="form-control" value="0"></div>
            </div>
            <div class="form-group"><label for="txfDean"><?php echo $F === 'School' ? 'Dean / Head of school' : 'Dean'; ?></label><?php $staff_select('dean_staff_id', 'txfDean'); ?></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
        <?php echo form_close(); ?>
    </div></div>
</div>

<div class="modal fade" id="txDept" tabindex="-1" role="dialog" aria-labelledby="txDeptTitle">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <?php echo form_open('tertiary/structure/save_department'); ?>
        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button><h4 class="modal-title" id="txDeptTitle">Department</h4></div>
        <div class="modal-body">
            <input type="hidden" name="id">
            <div class="form-group"><label for="txdFaculty"><?php echo $e($F); ?></label>
                <select id="txdFaculty" name="faculty_id" class="form-control" required><?php foreach ($faculties as $f) { ?><option value="<?php echo (int) $f['id']; ?>"><?php echo $e($f['name']); ?></option><?php } ?></select></div>
            <div class="form-group"><label for="txdName">Name</label><input id="txdName" name="name" class="form-control" required maxlength="150" placeholder="Computer Science"></div>
            <div class="row">
                <div class="col-sm-6 form-group"><label for="txdCode">Code</label><input id="txdCode" name="code" class="form-control" required maxlength="20" placeholder="CSC">
                    <span class="help-block">Letters and numbers, used in course codes and matric numbers.</span></div>
                <div class="col-sm-6 form-group"><label for="txdSort">Order</label><input id="txdSort" name="sort" type="number" class="form-control" value="0"></div>
            </div>
            <div class="form-group"><label for="txdHod">Head of department</label><?php $staff_select('hod_staff_id', 'txdHod'); ?></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
        <?php echo form_close(); ?>
    </div></div>
</div>

<script>
$(function () {
    // the modals are filled from the button that opened them (empty for "Add")
    function fill(modal, map) {
        $(modal).on('show.bs.modal', function (ev) {
            var b = $(ev.relatedTarget), f = $(this).find('form')[0];
            f.reset();
            $(f).find('[name=id]').val(b.data('new') ? '' : (b.data('id') || ''));
            if (!b.data('new')) { $.each(map, function (field, key) { var v = b.data(key); if (v !== undefined) { $(f).find('[name=' + field + ']').val(v === 0 ? '' : v); } }); }
        });
    }
    fill('#txFaculty', { name: 'name', code: 'code', dean_staff_id: 'dean', sort: 'sort' });
    fill('#txDept', { faculty_id: 'faculty', name: 'name', code: 'code', hod_staff_id: 'hod', sort: 'sort' });
});
</script>
