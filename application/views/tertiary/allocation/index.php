<?php
/* Course Allocation (tertiary/Allocation). */
$e = function ($v) { return html_escape((string) $v); };
$by_dept = array();
foreach ($courses as $c) {
    $by_dept[$c['department'] ?: '—'][] = $c;
}
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-random"></i> Course Allocation</h1>
                <p><?php echo $sem ? $e($sem['name'] . ', ' . $sem['session']) . ': who teaches each course. Lecturers see their courses and class lists in My Courses.' : 'No current semester: set one in Sessions &amp; Semesters.'; ?></p></div>
            <div class="tx-actions"><a class="btn btn-default" href="<?php echo site_url('tertiary/allocation/advisers'); ?>"><i class="fa fa-user-circle"></i> Level advisers</a></div>
        </div>
        <form method="get" class="tx-filter">
            <select name="semester" class="form-control" aria-label="Semester"><?php foreach ($semesters as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo $sem && (int) $s['id'] === (int) $sem['id'] ? ' selected' : ''; ?>><?php echo $e($s['session'] . ' · ' . $s['name']); ?></option><?php } ?></select>
            <select name="department" class="form-control" aria-label="Department"><option value="">All departments</option><?php foreach ($departments as $id => $label) { ?><option value="<?php echo (int) $id; ?>"<?php echo $id === $department ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select>
            <button class="btn btn-default"><i class="fa fa-filter"></i> Show</button>
        </form>
        <div class="tx-grid-2" style="grid-template-columns:minmax(0,2fr) minmax(260px,1fr);align-items:start">
            <div>
                <?php if (!$courses) { ?><div class="tx-empty"><i class="fa fa-book"></i><b>No courses for this semester</b><span>Courses appear once they are in a programme's curriculum for this semester.</span></div><?php } ?>
                <?php foreach ($by_dept as $dname => $list) { ?>
                    <div class="tx-card" style="margin-bottom:14px">
                        <div class="tx-card-head"><h3><?php echo $e($dname); ?></h3></div>
                        <table class="table tx-table">
                            <thead><tr><th>Course</th><th>Units</th><th>Students</th><th>Lecturers</th></tr></thead>
                            <tbody>
                            <?php foreach ($list as $c) { $cid = (int) $c['id']; ?>
                                <tr id="c<?php echo $cid; ?>">
                                    <td><span class="tx-code"><?php echo $e($c['code']); ?></span> <?php echo $e($c['title']); ?></td>
                                    <td><?php echo (int) $c['credit_units']; ?></td>
                                    <td><?php echo (int) ($regs[$cid] ?? 0); ?></td>
                                    <td>
                                        <?php foreach ($alloc[$cid] ?? array() as $a) { ?>
                                            <div style="display:flex;align-items:center;gap:6px;margin-bottom:3px">
                                                <span><?php echo $e(trim($a['name'] . ' ' . $a['surname'])); ?></span><span class="tx-pill<?php echo $a['role'] === 'lead' ? ' on' : ''; ?>"><?php echo $a['role'] === 'lead' ? 'lead' : 'assistant'; ?></span>
                                                <?php if ($can_delete) { ?><?php echo form_open('tertiary/allocation/remove/' . (int) $a['id'], array('class' => 'tx-inline')); ?><button class="btn btn-link btn-xs text-danger" aria-label="Remove">&times;</button><?php echo form_close(); ?><?php } ?>
                                            </div>
                                        <?php } ?>
                                        <?php if (empty($alloc[$cid])) { ?><span class="tx-pill off">no lecturer</span><?php } ?>
                                        <?php if ($can_edit) { ?>
                                            <?php echo form_open('tertiary/allocation/add', array('style' => 'display:flex;gap:4px;margin-top:4px;flex-wrap:wrap')); ?>
                                                <input type="hidden" name="semester_id" value="<?php echo (int) $sem['id']; ?>"><input type="hidden" name="course_id" value="<?php echo $cid; ?>"><input type="hidden" name="department" value="<?php echo (int) $department; ?>">
                                                <select name="staff_id" class="form-control input-sm" style="width:auto;max-width:200px" aria-label="Lecturer"><option value="">Add a lecturer…</option><?php foreach ($staff as $sid => $label) { ?><option value="<?php echo (int) $sid; ?>"><?php echo $e($label); ?></option><?php } ?></select>
                                                <select name="role" class="form-control input-sm" style="width:auto" aria-label="Role"><option value="lead">Lead</option><option value="assistant">Assistant</option></select>
                                                <button class="btn btn-default btn-sm">Add</button>
                                            <?php echo form_close(); ?>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            </div>
            <div class="tx-card">
                <div class="tx-card-head"><h3>Lecturer load</h3><?php if ($max_units) { ?><span class="tx-muted">limit <?php echo $max_units; ?> units</span><?php } ?></div>
                <table class="table tx-table"><tbody>
                    <?php foreach ($load as $l) { $over = $max_units && (int) $l['units'] > $max_units; ?>
                        <tr><td><?php echo $e(trim($l['name'] . ' ' . $l['surname'])); ?><div class="tx-muted"><?php echo (int) $l['courses']; ?> course<?php echo (int) $l['courses'] === 1 ? '' : 's'; ?></div></td>
                            <td class="text-right"><b<?php echo $over ? ' style="color:#b91c1c"' : ''; ?>><?php echo (int) $l['units']; ?></b> units<?php if ($over) { ?><div><span class="tx-pill off">over the limit</span></div><?php } ?></td></tr>
                    <?php } ?>
                    <?php if (!$load) { ?><tr><td class="tx-muted">No one allocated yet.</td></tr><?php } ?>
                </tbody></table>
            </div>
        </div>
    </section>
</div>
