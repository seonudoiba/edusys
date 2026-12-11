<?php
/* Configurable Freshers Registration units (tertiary/Onboarding::units). */
$e = function ($v) { return html_escape((string) $v); };
$nextSort = $units ? (int) end($units)['sort'] + 10 : 10;
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div>
                <h1><i class="fa fa-sliders"></i> Registration Units</h1>
                <p><a href="<?php echo site_url('tertiary/onboarding'); ?>"><i class="fa fa-arrow-left"></i> Freshers Registration</a> · Steps newly admitted students complete (medicals, registry, bursary, faculty, department, library, etc.).</p>
            </div>
        </div>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,2fr) minmax(300px,1fr);align-items:start">
            <div class="tx-card">
                <table class="table tx-table">
                    <thead><tr><th>Order</th><th>Unit</th><th>Type</th><th>Upload</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($units as $u) { $n = isset($used[(int) $u['id']]) ? $used[(int) $u['id']] : 0; ?>
                        <tr>
                            <td><?php echo (int) $u['sort']; ?></td>
                            <td>
                                <b><?php echo $e($u['name']); ?></b>
                                <?php if ($u['description'] !== '') { ?><div class="tx-muted"><?php echo $e($u['description']); ?></div><?php } ?>
                            </td>
                            <td><?php echo $u['kind'] === 'medical' ? '<span class="tx-pill">Medical form</span>' : 'Standard'; ?></td>
                            <td><?php echo $u['requires_upload'] ? 'Required' : 'Optional'; ?></td>
                            <td><span class="tx-pill <?php echo $u['active'] ? 'on' : 'off'; ?>"><?php echo $u['active'] ? 'Active' : 'Off'; ?></span></td>
                            <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                                <?php if ($can_edit) { ?>
                                    <button type="button" class="btn btn-default btn-xs tx-unit-edit"
                                        data-id="<?php echo (int) $u['id']; ?>"
                                        data-name="<?php echo $e($u['name']); ?>"
                                        data-code="<?php echo $e($u['code']); ?>"
                                        data-kind="<?php echo $e($u['kind']); ?>"
                                        data-description="<?php echo $e($u['description']); ?>"
                                        data-upload="<?php echo (int) $u['requires_upload']; ?>"
                                        data-sort="<?php echo (int) $u['sort']; ?>"
                                        data-active="<?php echo (int) $u['active']; ?>"><i class="fa fa-pencil"></i> Edit</button>
                                <?php } ?>
                                <?php if ($can_delete && !$n) { ?>
                                    <?php echo form_open('tertiary/onboarding/delete_unit/' . (int) $u['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Delete this registration unit?')")); ?>
                                        <button class="btn btn-link btn-xs text-danger">Delete</button>
                                    <?php echo form_close(); ?>
                                <?php } ?>
                            </div></td>
                        </tr>
                    <?php } ?>
                    <?php if (!$units) { ?><tr><td colspan="6" class="tx-muted">No registration units yet.</td></tr><?php } ?>
                    </tbody>
                </table>
            </div>
            <?php if ($can_add || $can_edit) { ?>
            <div class="tx-card">
                <div class="tx-card-head"><h3 id="ouTitle">Add registration unit</h3></div>
                <?php echo form_open('tertiary/onboarding/save_unit', array('id' => 'ouForm')); ?>
                <div class="tx-card-body">
                    <input type="hidden" name="id" value="">
                    <div class="form-group">
                        <label for="ouName">Name</label>
                        <input id="ouName" name="name" class="form-control" required maxlength="100" placeholder="e.g. Hostel Clearance">
                    </div>
                    <div class="row">
                        <div class="col-sm-7 form-group">
                            <label for="ouKind">Form type</label>
                            <select id="ouKind" name="kind" class="form-control">
                                <?php foreach ($kinds as $k => $label) { ?><option value="<?php echo $e($k); ?>"><?php echo $e($label); ?></option><?php } ?>
                            </select>
                        </div>
                        <div class="col-sm-5 form-group">
                            <label for="ouSort">Order</label>
                            <input id="ouSort" name="sort" type="number" min="0" max="9999" class="form-control" value="<?php echo $nextSort; ?>">
                        </div>
                    </div>
                    <input type="hidden" name="code" value="">
                    <div class="form-group">
                        <label for="ouDesc">Instructions for the student</label>
                        <textarea id="ouDesc" name="description" class="form-control" rows="2" maxlength="255" placeholder="What the student should fill or upload"></textarea>
                    </div>
                    <div class="checkbox"><label><input type="checkbox" name="requires_upload" value="1"> Require supporting document upload</label></div>
                    <div class="checkbox"><label><input type="checkbox" name="active" value="1" checked> Active</label></div>
                    <button class="btn btn-primary"><i class="fa fa-check"></i> Save unit</button>
                    <button type="button" class="btn btn-link" id="ouNew" style="display:none">Add a new one instead</button>
                </div>
                <?php echo form_close(); ?>
            </div>
            <?php } ?>
        </div>
    </section>
</div>
<script>
$(function () {
    var $f = $('#ouForm'), canAdd = <?php echo $can_add ? 'true' : 'false'; ?>;
    $('.tx-unit-edit').on('click', function () {
        var $b = $(this);
        $f.find('[name=id]').val($b.data('id'));
        $f.find('[name=name]').val($b.data('name')).trigger('focus');
        $f.find('[name=code]').val($b.data('code'));
        $f.find('[name=kind]').val($b.data('kind'));
        $f.find('[name=description]').val($b.data('description'));
        $f.find('[name=sort]').val($b.data('sort'));
        $f.find('[name=requires_upload]').prop('checked', Number($b.data('upload')) === 1);
        $f.find('[name=active]').prop('checked', Number($b.data('active')) === 1);
        $('#ouTitle').text('Edit registration unit');
        if (canAdd) { $('#ouNew').show(); }
    });
    $('#ouNew').on('click', function () {
        $f[0].reset();
        $f.find('[name=id]').val('');
        $f.find('[name=code]').val('');
        $f.find('[name=active]').prop('checked', true);
        $('#ouTitle').text('Add registration unit');
        $(this).hide();
    });
});
</script>
