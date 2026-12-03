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
            <?php if ($can_add && $departments) { ?><div class="tx-actions"><a class="btn btn-primary" href="<?php echo site_url('tertiary/programmes/edit' . ($department ? '?department=' . $department : '')); ?>"><i class="fa fa-plus"></i> Add programme</a></div><?php } ?>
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
