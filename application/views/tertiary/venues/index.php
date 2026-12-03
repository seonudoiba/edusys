<?php
/* Venues (tertiary/Venues). */
$e = function ($v) { return html_escape((string) $v); };
$v = $edit ?: array('id' => 0, 'name' => '', 'code' => '', 'type' => 'lecture_hall', 'capacity' => '', 'exam_capacity' => '', 'active' => 1);
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-building-o"></i> Venues</h1><p>Lecture halls, laboratories, workshops and exam halls, for the lecture and exam timetables.</p></div></div>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,2fr) minmax(300px,1fr);align-items:start">
            <div class="tx-card">
                <?php if (!$rows) { ?><div class="tx-empty" style="margin:16px"><i class="fa fa-building-o"></i><b>No venues yet</b><span>Add the halls and rooms lectures and exams hold in.</span></div><?php } else { ?>
                <table class="table tx-table">
                    <thead><tr><th>Venue</th><th>Type</th><th>Seats</th><th>Exam seats</th><th>Lectures / week</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r) { ?>
                        <tr<?php echo $r['active'] ? '' : ' style="opacity:.55"'; ?>><td><b><?php echo $e($r['name']); ?></b> <?php if ($r['code'] !== '') { ?><span class="tx-code"><?php echo $e($r['code']); ?></span><?php } ?><?php echo $r['active'] ? '' : ' <span class="tx-pill">inactive</span>'; ?></td>
                            <td><?php echo $e($types[$r['type']] ?? $r['type']); ?></td><td><?php echo (int) $r['capacity']; ?></td><td><?php echo (int) $r['exam_capacity'] ?: '<span class="tx-muted">same</span>'; ?></td><td><?php echo (int) ($use[(int) $r['id']] ?? 0); ?></td>
                            <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                                <a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/timetable?venue=' . (int) $r['id']); ?>">Timetable</a>
                                <?php if ($can_edit) { ?><a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/venues?edit=' . (int) $r['id']); ?>">Edit</a><?php } ?>
                                <?php if ($can_delete) { echo form_open('tertiary/venues/delete/' . (int) $r['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Delete this venue?')")); ?><button class="btn btn-default btn-xs"><i class="fa fa-trash"></i></button><?php echo form_close(); } ?>
                            </div></td></tr>
                    <?php } ?>
                    </tbody>
                </table>
                <?php } ?>
            </div>
            <?php if ($v['id'] ? $can_edit : $can_add) { ?>
            <div class="tx-card"><div class="tx-card-head"><h3><?php echo $v['id'] ? 'Edit venue' : 'Add a venue'; ?></h3></div>
                <?php echo form_open('tertiary/venues/save', array('class' => 'tx-card-body')); ?><input type="hidden" name="id" value="<?php echo (int) $v['id']; ?>">
                    <div class="form-group"><label for="vN">Name</label><input id="vN" name="name" class="form-control" maxlength="120" required value="<?php echo $e($v['name']); ?>" placeholder="e.g. Lecture Theatre 1"></div>
                    <div class="row"><div class="col-xs-6 form-group"><label for="vC">Code</label><input id="vC" name="code" class="form-control" maxlength="20" value="<?php echo $e($v['code']); ?>" placeholder="LT1"></div>
                        <div class="col-xs-6 form-group"><label for="vT">Type</label><select id="vT" name="type" class="form-control"><?php foreach ($types as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $v['type'] === $k ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select></div></div>
                    <div class="row"><div class="col-xs-6 form-group"><label for="vS">Seats</label><input id="vS" name="capacity" type="number" min="0" class="form-control" value="<?php echo $e($v['capacity']); ?>"></div>
                        <div class="col-xs-6 form-group"><label for="vE">Exam seats</label><input id="vE" name="exam_capacity" type="number" min="0" class="form-control" value="<?php echo $e($v['exam_capacity']); ?>"><span class="help-block">Spaced for exams; empty = all seats.</span></div></div>
                    <?php if ($v['id']) { ?><div class="form-group"><label><input type="checkbox" name="active" value="0"<?php echo $v['active'] ? '' : ' checked'; ?>> Inactive (kept for past timetables)</label></div><?php } ?>
                    <button class="btn btn-primary"><?php echo $v['id'] ? 'Save' : 'Add venue'; ?></button> <?php if ($v['id']) { ?><a class="btn btn-link" href="<?php echo site_url('tertiary/venues'); ?>">Cancel</a><?php } ?>
                <?php echo form_close(); ?></div>
            <?php } ?>
        </div>
    </section>
</div>
