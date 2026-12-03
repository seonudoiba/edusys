<?php
/* Grading Scales (tertiary/Grading). */
$e = function ($v) { return html_escape((string) $v); };
$num = function ($v) { return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); };
$editing = null;
foreach ($scales as $s) {
    if ((int) $s['id'] === $edit) {
        $editing = $s;
    }
}
if (!$editing && $this->input->get('new') !== null && $scales) {
    $editing = $scales[0];
    $editing['id'] = 0;
    $editing['name'] = 'New scale';
}
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-sliders"></i> Grading Scales</h1>
                <p>Score bands with their grade point, the classes of degree, and the CGPA below which a student is on probation. Changes apply to scores entered from now on.</p></div>
            <?php if ($can_add) { ?><div class="tx-actions"><a class="btn btn-default" href="<?php echo site_url('tertiary/grading?new=1'); ?>"><i class="fa fa-plus"></i> New scale (a copy)</a></div><?php } ?>
        </div>
        <?php if ($editing && ($can_edit || $can_add)) { ?>
            <div class="tx-card" style="margin-bottom:16px">
                <div class="tx-card-head"><h3><?php echo $editing['id'] ? 'Edit ' . $e($editing['name']) : 'New scale'; ?></h3></div>
                <?php echo form_open('tertiary/grading/save/' . (int) $editing['id']); ?>
                <div class="tx-card-body">
                    <div class="row">
                        <div class="col-sm-6 form-group"><label for="gsName">Name</label><input id="gsName" name="name" class="form-control" required maxlength="80" value="<?php echo $e($editing['name']); ?>"></div>
                        <div class="col-sm-3 form-group"><label for="gsMax">Highest grade point</label><input id="gsMax" name="max_point" type="number" step="0.01" class="form-control" value="<?php echo $e($num($editing['max_point'])); ?>"></div>
                        <div class="col-sm-3 form-group"><label for="gsProb">Probation below CGPA</label><input id="gsProb" name="probation_cgpa" type="number" step="0.01" class="form-control" value="<?php echo $e($num($editing['probation_cgpa'])); ?>"><span class="help-block">0 = none.</span></div>
                    </div>
                    <div class="tx-grid-2" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr))">
                        <div><label>Grade bands</label>
                            <table class="table table-condensed" id="gsBands"><thead><tr><th>From</th><th>To</th><th>Grade</th><th>Point</th><th>Pass</th><th></th></tr></thead><tbody>
                            <?php foreach (array_merge($editing['bands'], array(array('min_score' => '', 'max_score' => '', 'letter' => '', 'point' => '', 'passed' => 1))) as $i => $b) { ?>
                                <tr><td><input name="band[<?php echo $i; ?>][min]" class="form-control input-sm" value="<?php echo $b['min_score'] === '' ? '' : $e($num($b['min_score'])); ?>" aria-label="From"></td>
                                    <td><input name="band[<?php echo $i; ?>][max]" class="form-control input-sm" value="<?php echo $b['max_score'] === '' ? '' : $e($num($b['max_score'])); ?>" aria-label="To"></td>
                                    <td><input name="band[<?php echo $i; ?>][letter]" class="form-control input-sm" maxlength="4" value="<?php echo $e($b['letter']); ?>" aria-label="Grade"></td>
                                    <td><input name="band[<?php echo $i; ?>][point]" class="form-control input-sm" value="<?php echo $b['point'] === '' ? '' : $e($num($b['point'])); ?>" aria-label="Point"></td>
                                    <td><input type="checkbox" name="band[<?php echo $i; ?>][passed]" value="1"<?php echo $b['passed'] ? ' checked' : ''; ?> aria-label="Passes"></td>
                                    <td><button type="button" class="btn btn-link btn-xs text-danger" onclick="this.closest('tr').remove()" aria-label="Remove">&times;</button></td></tr>
                            <?php } ?>
                            </tbody></table>
                            <span class="tx-muted">Leave the last row empty, or fill it to add a grade.</span>
                        </div>
                        <div><label>Classes of degree</label>
                            <table class="table table-condensed"><thead><tr><th>CGPA from</th><th>to</th><th>Class</th><th></th></tr></thead><tbody>
                            <?php foreach (array_merge($editing['classes'], array(array('min_cgpa' => '', 'max_cgpa' => '', 'name' => ''))) as $i => $c) { ?>
                                <tr><td><input name="class[<?php echo $i; ?>][min]" class="form-control input-sm" value="<?php echo $c['min_cgpa'] === '' ? '' : $e($num($c['min_cgpa'])); ?>" aria-label="From"></td>
                                    <td><input name="class[<?php echo $i; ?>][max]" class="form-control input-sm" value="<?php echo $c['max_cgpa'] === '' ? '' : $e($num($c['max_cgpa'])); ?>" aria-label="To"></td>
                                    <td><input name="class[<?php echo $i; ?>][name]" class="form-control input-sm" value="<?php echo $e($c['name']); ?>" aria-label="Class"></td>
                                    <td><button type="button" class="btn btn-link btn-xs text-danger" onclick="this.closest('tr').remove()" aria-label="Remove">&times;</button></td></tr>
                            <?php } ?>
                            </tbody></table>
                        </div>
                    </div>
                    <button class="btn btn-primary"><i class="fa fa-check"></i> Save scale</button> <a class="btn btn-link" href="<?php echo site_url('tertiary/grading'); ?>">Cancel</a>
                </div>
                <?php echo form_close(); ?>
            </div>
        <?php } ?>
        <div class="tx-grid-2">
            <?php foreach ($scales as $s) { ?>
                <div class="tx-card">
                    <div class="tx-card-head"><div><h3><?php echo $e($s['name']); ?> <?php if ($s['is_default']) { ?><span class="tx-pill on">default</span><?php } ?></h3>
                        <div class="tx-muted">Highest point <?php echo $e($num($s['max_point'])); ?><?php echo (float) $s['probation_cgpa'] > 0 ? ' · probation below ' . $e($num($s['probation_cgpa'])) : ''; ?><?php echo isset($in_use[$s['id']]) ? ' · ' . (int) $in_use[$s['id']] . ' programme(s)' : ''; ?></div></div>
                        <div class="tx-row-actions">
                            <?php if ($can_edit) { ?><a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/grading?edit=' . (int) $s['id']); ?>"><i class="fa fa-pencil"></i> Edit</a>
                                <?php if (!$s['is_default']) { ?><?php echo form_open('tertiary/grading/make_default/' . (int) $s['id'], array('class' => 'tx-inline')); ?><button class="btn btn-default btn-xs">Make default</button><?php echo form_close(); ?><?php } ?><?php } ?>
                        </div>
                    </div>
                    <table class="table tx-table"><thead><tr><th>Score</th><th>Grade</th><th>Point</th></tr></thead><tbody>
                        <?php foreach ($s['bands'] as $b) { ?><tr><td><?php echo $e($num($b['min_score']) . '–' . $num($b['max_score'])); ?></td><td><b><?php echo $e($b['letter']); ?></b><?php echo $b['passed'] ? '' : ' <span class="tx-pill off">fail</span>'; ?></td><td><?php echo $e($num($b['point'])); ?></td></tr><?php } ?>
                    </tbody></table>
                    <?php if ($s['classes']) { ?><div class="tx-card-body tx-muted"><?php foreach ($s['classes'] as $c) { ?><div><?php echo $e($c['name']); ?>: <?php echo $e($num($c['min_cgpa']) . '–' . $num($c['max_cgpa'])); ?></div><?php } ?></div><?php } ?>
                </div>
            <?php } ?>
        </div>
    </section>
</div>
