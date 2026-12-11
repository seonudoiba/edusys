<?php
/* Programmes (tertiary/Programmes). */
$e = function ($v) { return html_escape((string) $v); };
$level_names = array_column($levels, 'name', 'id');
$modes = Programmes::MODES;
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-graduation-cap"></i> <?php echo $e(Institution::term('programmes')); ?></h1>
                <p>What students are admitted to study. Each runs through its levels; students in it are listed by level and programme across the system.</p></div>
            <?php if (($can_add && $departments) || (!empty($award_titles_enabled) && ($can_add || $can_edit || $can_delete))) { ?>
                <div class="tx-actions">
                    <?php if (!empty($award_titles_enabled) && ($can_add || $can_edit || $can_delete)) { ?>
                        <button type="button" class="btn btn-default" data-toggle="modal" data-target="#txAwardTitlesModal"><i class="fa fa-certificate"></i> Award titles<?php echo !empty($award_titles) ? ' (' . count($award_titles) . ')' : ''; ?></button>
                    <?php } ?>
                    <?php if ($can_add && $departments) { ?>
                        <a class="btn btn-primary" href="<?php echo site_url('tertiary/programmes/edit' . ($department ? '?department=' . $department : '')); ?>"><i class="fa fa-plus"></i> Add programme</a>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
        <form method="get" class="tx-filter">
            <select name="department" class="form-control" onchange="this.form.submit()" aria-label="Department">
                <option value="">All departments</option>
                <?php foreach ($departments as $id => $label) { ?><option value="<?php echo (int) $id; ?>"<?php echo $id === $department ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?>
            </select>
        </form>
        <?php if (!$departments) { ?>
            <div class="tx-empty"><i class="fa fa-sitemap"></i><b>Add your departments first</b><span>Every programme belongs to a department.</span>
                <a class="btn btn-primary btn-sm" href="<?php echo site_url('tertiary/structure'); ?>"><?php echo $e(Institution::term('faculties')); ?> &amp; Departments</a></div>
        <?php } elseif (!$programmes) { ?>
            <div class="tx-empty"><i class="fa fa-graduation-cap"></i><b>No programmes yet</b><span>Add one, e.g. "B.Sc Computer Science", 4 years from 100 Level.</span></div>
        <?php } else { ?>
            <div class="tx-card">
                <table class="table tx-table">
                    <thead><tr><th>Programme</th><th>Code</th><th>Department</th><th>Award</th><th>Mode</th><th>Duration</th><th>Students</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($programmes as $p) { $n = isset($students[(int) $p['id']]) ? $students[(int) $p['id']] : 0; ?>
                        <tr>
                            <td><b><?php echo $e($p['name']); ?></b><?php if (!$p['active']) { ?> <span class="tx-pill off">not active</span><?php } ?>
                                <?php if ($p['award_title'] !== '') { ?><div class="tx-muted"><?php echo $e($p['award_title']); ?></div><?php } ?></td>
                            <td><span class="tx-code"><?php echo $e($p['code']); ?></span></td>
                            <td><?php echo $e($p['department']); ?></td>
                            <td><?php echo $e($p['award']); ?></td>
                            <td><?php echo $e(isset($modes[$p['study_mode']]) ? $modes[$p['study_mode']] : $p['study_mode']); ?></td>
                            <td><?php echo (int) $p['duration_years']; ?> yr<?php echo (int) $p['duration_years'] === 1 ? '' : 's'; ?><?php if ($p['first_level_id'] && isset($level_names[$p['first_level_id']])) { ?><div class="tx-muted">from <?php echo $e($level_names[$p['first_level_id']]); ?></div><?php } ?></td>
                            <td><?php echo $n; ?></td>
                            <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                                <a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/curriculum?programme=' . (int) $p['id']); ?>"><i class="fa fa-list"></i> Curriculum</a>
                                <?php if ($can_edit) { ?><a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/programmes/edit/' . (int) $p['id']); ?>"><i class="fa fa-pencil"></i> Edit</a><?php } ?>
                                <?php if ($can_delete && !$n) { ?><?php echo form_open('tertiary/programmes/delete/' . (int) $p['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Delete this programme and its curriculum?')")); ?><button class="btn btn-link btn-xs text-danger">Delete</button><?php echo form_close(); ?><?php } ?>
                            </div></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </section>
</div>
<?php if (!empty($award_titles_enabled) && ($can_add || $can_edit || $can_delete)) { ?>
<div class="modal fade" id="txAwardTitlesModal" tabindex="-1" role="dialog" aria-labelledby="txAwardTitlesLabel">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
            <h4 class="modal-title" id="txAwardTitlesLabel">Full titles of the award</h4>
        </div>
        <div class="modal-body">
            <?php if ($can_add || $can_edit) { ?>
                <?php echo form_open('tertiary/programmes/save_award_title', array('id' => 'txAtForm', 'style' => (!$can_add ? 'display:none;' : '') . 'margin-bottom:14px')); ?>
                    <input type="hidden" name="id" value="">
                    <div class="form-group" style="margin-bottom:6px">
                        <label for="txAtTitle" id="txAtFormLabel">Add award title</label>
                        <div class="input-group">
                            <input id="txAtTitle" name="title" class="form-control" required maxlength="200" placeholder="e.g. Bachelor of Science (Computer Science)">
                            <span class="input-group-btn">
                                <button type="submit" class="btn btn-primary" id="txAtSubmit">Add</button>
                                <button type="button" class="btn btn-default" id="txAtCancel" style="display:none">Cancel</button>
                            </span>
                        </div>
                    </div>
                    <span class="help-block" style="margin:0">Selected from the "Full title of the award" dropdown when adding or editing a programme.</span>
                <?php echo form_close(); ?>
            <?php } ?>
            <?php if (!empty($award_titles)) { ?>
                <table class="table tx-table" style="border-top:1px solid #eef1f5">
                    <thead><tr><th>Award title</th><th>Programmes</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($award_titles as $at) { $used = isset($award_title_counts[(int) $at['id']]) ? $award_title_counts[(int) $at['id']] : 0; ?>
                        <tr>
                            <td><b><?php echo $e($at['title']); ?></b></td>
                            <td><?php echo $used; ?></td>
                            <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                                <?php if ($can_edit) { ?>
                                    <button type="button" class="btn btn-default btn-xs tx-at-edit" data-id="<?php echo (int) $at['id']; ?>" data-title="<?php echo $e($at['title']); ?>"><i class="fa fa-pencil"></i> Rename</button>
                                <?php } ?>
                                <?php if ($can_delete && !$used) { ?>
                                    <?php echo form_open('tertiary/programmes/delete_award_title/' . (int) $at['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Delete this award title?')")); ?>
                                        <button class="btn btn-link btn-xs text-danger">Delete</button>
                                    <?php echo form_close(); ?>
                                <?php } ?>
                            </div></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            <?php } else { ?>
                <p class="tx-muted" style="margin:0">No award titles yet. Add one above so it can be selected on programmes.</p>
            <?php } ?>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Close</button></div>
    </div></div>
</div>
<?php if ($can_add || $can_edit) { ?>
<script>
$(function () {
    var $form = $('#txAtForm'), canAdd = <?php echo $can_add ? 'true' : 'false'; ?>;
    function resetAtForm() {
        $form[0].reset();
        $form.find('[name=id]').val('');
        $('#txAtFormLabel').text('Add award title');
        $('#txAtSubmit').text('Add');
        $('#txAtCancel').hide();
        if (!canAdd) { $form.hide(); }
    }
    $('.tx-at-edit').on('click', function () {
        $form.show();
        $form.find('[name=id]').val($(this).data('id'));
        $('#txAtTitle').val($(this).data('title')).trigger('focus');
        $('#txAtFormLabel').text('Rename award title');
        $('#txAtSubmit').text('Save');
        $('#txAtCancel').show();
    });
    $('#txAtCancel').on('click', resetAtForm);
    $('#txAwardTitlesModal').on('hidden.bs.modal', resetAtForm);
});
</script>
<?php } ?>
<?php } ?>
