<?php
/* Courses (tertiary/Courses). */
$e = function ($v) { return html_escape((string) $v); };
$C = Institution::term('courses');
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-book"></i> <?php echo $e($C); ?></h1>
                <p>The catalogue of <?php echo $e(strtolower($C)); ?>. Each belongs to a department; programmes take them into their curriculum.</p></div>
            <?php if ($can_add && $departments) { ?>
                <div class="tx-actions">
                    <a class="btn btn-primary" href="<?php echo site_url('tertiary/courses/edit' . ($f['department'] ? '?department=' . $f['department'] : '')); ?>"><i class="fa fa-plus"></i> Add <?php echo $e(strtolower(Institution::term('course'))); ?></a>
                    <button type="button" class="btn btn-default" data-toggle="collapse" data-target="#crsImport" aria-expanded="false"><i class="fa fa-upload"></i> Import CSV</button>
                </div>
            <?php } ?>
        </div>
        <?php if ($can_add) { ?>
            <div class="collapse" id="crsImport">
                <div class="tx-card" style="margin-bottom:16px"><div class="tx-card-body">
                    <?php echo form_open_multipart('tertiary/courses/import', array('class' => 'form-inline', 'style' => 'display:flex;flex-wrap:wrap;gap:10px;align-items:center')); ?>
                        <input type="file" name="file" accept=".csv,text/csv" required aria-label="CSV file">
                        <button class="btn btn-primary btn-sm"><i class="fa fa-upload"></i> Import</button>
                    <?php echo form_close(); ?>
                    <p class="tx-muted" style="margin:8px 0 0">Columns, in this order: <b>code, title, units, department code, level, semester, kind</b>.
                        For example: <code>CSC101, Introduction to Computer Science, 2, CSC, 100, 1, core</code>. Kind is core, elective, required or general.
                        A course whose code is already there is updated.</p>
                </div></div>
            </div>
        <?php } ?>
        <form method="get" class="tx-filter">
            <input type="search" name="q" class="form-control" placeholder="Code or title" value="<?php echo $e($f['q']); ?>" aria-label="Search">
            <select name="department" class="form-control" aria-label="Department"><option value="">All departments</option>
                <?php foreach ($departments as $id => $label) { ?><option value="<?php echo (int) $id; ?>"<?php echo $id === $f['department'] ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select>
            <select name="level" class="form-control" aria-label="Level"><option value="">All levels</option>
                <?php foreach ($levels as $l) { ?><option value="<?php echo (int) $l['id']; ?>"<?php echo (int) $l['id'] === $f['level'] ? ' selected' : ''; ?>><?php echo $e($l['name']); ?></option><?php } ?></select>
            <select name="semester" class="form-control" aria-label="Semester"><option value="">Any semester</option>
                <?php foreach (array(1 => 'First', 2 => 'Second', 3 => 'Third / summer') as $n => $label) { ?><option value="<?php echo $n; ?>"<?php echo $n === $f['semester'] ? ' selected' : ''; ?>><?php echo $label; ?></option><?php } ?></select>
            <button class="btn btn-default"><i class="fa fa-filter"></i> Show</button>
        </form>
        <?php if (!$courses) { ?>
            <div class="tx-empty"><i class="fa fa-book"></i><b>No <?php echo $e(strtolower($C)); ?> <?php echo array_filter($f) ? 'match' : 'yet'; ?></b>
                <span><?php echo $departments ? 'Add them one by one, or import a CSV.' : 'Add your departments first.'; ?></span></div>
        <?php } else { ?>
            <div class="tx-card">
                <table class="table tx-table">
                    <thead><tr><th>Code</th><th>Title</th><th>Units</th><th>Level</th><th>Semester</th><th>Kind</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($courses as $c) { ?>
                        <tr>
                            <td><span class="tx-code"><?php echo $e($c['code']); ?></span></td>
                            <td><b><?php echo $e($c['title']); ?></b><?php if ($c['has_practical']) { ?> <span class="tx-pill">practical</span><?php } ?><?php if (!$c['active']) { ?> <span class="tx-pill off">not active</span><?php } ?>
                                <div class="tx-muted"><?php echo $e($c['dept_code']); ?></div></td>
                            <td><?php echo (int) $c['credit_units']; ?></td>
                            <td><?php echo $e($c['level_name'] ?: '—'); ?></td>
                            <td><?php echo (int) $c['semester_number']; ?></td>
                            <td><?php echo $e(isset($kinds[$c['kind']]) ? strtok($kinds[$c['kind']], ' ') : $c['kind']); ?></td>
                            <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                                <?php if ($can_edit) { ?><a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/courses/edit/' . (int) $c['id']); ?>"><i class="fa fa-pencil"></i> Edit</a><?php } ?>
                                <?php if ($can_delete) { ?><?php echo form_open('tertiary/courses/delete/' . (int) $c['id'], array('class' => 'tx-inline', 'onsubmit' => "return confirm('Delete " . $e($c['code']) . "?')")); ?><button class="btn btn-link btn-xs text-danger">Delete</button><?php echo form_close(); ?><?php } ?>
                            </div></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <p class="tx-muted"><?php echo count($courses); ?> shown<?php echo count($courses) >= 1000 ? ' (the first 1,000: narrow the filter)' : ''; ?>.</p>
        <?php } ?>
    </section>
</div>
