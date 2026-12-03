<?php
/* Add or edit a course (tertiary/Courses::edit). */
$e = function ($v) { return html_escape((string) $v); };
$picker = function ($name, array $chosen) use ($all_courses, $e) { ?>
    <select name="<?php echo $name; ?>[]" class="form-control" multiple size="6">
        <?php foreach ($all_courses as $o) { ?><option value="<?php echo (int) $o['id']; ?>"<?php echo in_array((int) $o['id'], $chosen, true) ? ' selected' : ''; ?>><?php echo $e($o['code'] . ' – ' . $o['title']); ?></option><?php } ?>
    </select>
<?php };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-book"></i> <?php echo $e($title); ?></h1>
            <p><a href="<?php echo site_url('tertiary/courses'); ?>"><i class="fa fa-arrow-left"></i> <?php echo $e(Institution::term('courses')); ?></a></p></div></div>
        <div class="tx-card" style="max-width:900px">
            <?php echo form_open('tertiary/courses/edit/' . (int) $id); ?>
            <div class="tx-card-body">
                <div class="row">
                    <div class="col-md-3 form-group"><label for="cCode">Code</label><input id="cCode" name="code" class="form-control" required maxlength="20" value="<?php echo $e($c['code']); ?>" placeholder="CSC101">
                        <span class="help-block">Spaces are removed: CSC 101 → CSC101.</span></div>
                    <div class="col-md-9 form-group"><label for="cTitle">Title</label><input id="cTitle" name="title" class="form-control" required maxlength="200" value="<?php echo $e($c['title']); ?>" placeholder="Introduction to Computer Science"></div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group"><label for="cDept">Department (owner)</label>
                        <select id="cDept" name="department_id" class="form-control" required><option value="">Choose…</option>
                            <?php foreach ($departments as $did => $label) { ?><option value="<?php echo (int) $did; ?>"<?php echo (int) $c['department_id'] === $did ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select></div>
                    <div class="col-md-2 form-group"><label for="cUnits">Units</label><input id="cUnits" name="credit_units" type="number" min="0" max="30" class="form-control" value="<?php echo (int) $c['credit_units']; ?>"></div>
                    <div class="col-md-2 form-group"><label for="cHours">Hours</label><input id="cHours" name="hours" type="number" min="0" class="form-control" value="<?php echo (int) $c['hours']; ?>"><span class="help-block">Vocational units.</span></div>
                    <div class="col-md-2 form-group"><label for="cKind">Kind</label>
                        <select id="cKind" name="kind" class="form-control"><?php foreach ($kinds as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $c['kind'] === $k ? ' selected' : ''; ?>><?php echo $e(strtok($label, ' ')); ?></option><?php } ?></select></div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group"><label for="cLevel">Usual level</label>
                        <select id="cLevel" name="level_id" class="form-control"><option value="">—</option>
                            <?php foreach ($levels as $l) { ?><option value="<?php echo (int) $l['id']; ?>"<?php echo (int) $c['level_id'] === (int) $l['id'] ? ' selected' : ''; ?>><?php echo $e($l['name']); ?></option><?php } ?></select></div>
                    <div class="col-md-4 form-group"><label for="cSem">Usual semester</label>
                        <select id="cSem" name="semester_number" class="form-control"><?php foreach (array(1 => 'First', 2 => 'Second', 3 => 'Third / summer') as $n => $label) { ?><option value="<?php echo $n; ?>"<?php echo (int) $c['semester_number'] === $n ? ' selected' : ''; ?>><?php echo $label; ?></option><?php } ?></select></div>
                    <div class="col-md-4 form-group"><label>&nbsp;</label>
                        <div class="checkbox" style="margin:6px 0 0"><label><input type="checkbox" name="has_practical" value="1"<?php echo $c['has_practical'] ? ' checked' : ''; ?>> Has a practical</label>
                            &nbsp; <label><input type="checkbox" name="active" value="1"<?php echo $c['active'] ? ' checked' : ''; ?>> Active</label></div></div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group"><label>Prerequisites <span class="tx-muted">(must be passed first)</span></label><?php $picker('prereq_ids', $reqs['prerequisite']); ?></div>
                    <div class="col-md-6 form-group"><label>Co-requisites <span class="tx-muted">(taken in the same semester)</span></label><?php $picker('coreq_ids', $reqs['corequisite']); ?></div>
                </div>
                <p class="tx-muted" style="margin-top:-6px">Hold Ctrl (Cmd on a Mac) to choose more than one.</p>
                <div class="row">
                    <div class="col-md-4 form-group"><label for="cCa">Continuous assessment (CA) out of</label>
                        <input id="cCa" name="ca_max" type="number" min="0" max="100" class="form-control" value="<?php echo (int) ($c['ca_max'] ?? 30); ?>">
                        <span class="help-block">The exam is out of the rest of 100 (30 → exam out of 70).</span></div>
                </div>
                <div class="form-group"><label for="cDesc">Description</label><textarea id="cDesc" name="description" class="form-control" rows="3" maxlength="2000"><?php echo $e($c['description']); ?></textarea></div>
            </div>
            <div class="tx-card-head" style="border-top:1px solid #eef1f5;border-bottom:0;justify-content:flex-end">
                <a class="btn btn-default" href="<?php echo site_url('tertiary/courses'); ?>">Cancel</a>
                <button class="btn btn-primary"><i class="fa fa-check"></i> Save course</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </section>
</div>
