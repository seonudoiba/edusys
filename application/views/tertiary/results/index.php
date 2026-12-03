<?php
/* Results (tertiary/Results): the semester's courses and their results' stage. */
$e = function ($v) { return html_escape((string) $v); };
$labels = array('submit' => 'Send to HOD', 'hod' => 'Approve (HOD)', 'dean' => 'Approve (Dean)', 'approve' => 'Approve (Senate)', 'publish' => 'Publish');
$tone = array('published' => 'on', 'draft' => '');
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-bar-chart"></i> Results</h1>
                <p><?php echo $sem ? $e($sem['name'] . ', ' . $sem['session']) : 'No current semester.'; ?> · Lecturer enters scores → HOD → Dean → Senate / Academic Board → published. Students see published results only.</p></div>
        </div>
        <form method="get" class="tx-filter">
            <select name="semester" class="form-control" aria-label="Semester"><?php foreach ($semesters as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo $sem && (int) $s['id'] === (int) $sem['id'] ? ' selected' : ''; ?>><?php echo $e($s['session'] . ' · ' . $s['name']); ?></option><?php } ?></select>
            <select name="department" class="form-control" aria-label="Department"><option value="">All departments</option><?php foreach ($departments as $id => $label) { ?><option value="<?php echo (int) $id; ?>"<?php echo $id === $department ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select>
            <label class="tx-muted" style="margin:0;font-weight:500"><input type="checkbox" name="mine" value="1"<?php echo $mine ? ' checked' : ''; ?>> Only mine (my courses, or waiting for me)</label>
            <button class="btn btn-default"><i class="fa fa-filter"></i> Show</button>
        </form>
        <?php if (!$rows) { ?>
            <div class="tx-empty"><i class="fa fa-bar-chart"></i><b>No courses to show</b><span>Courses appear here once students have registered for them this semester.</span></div>
        <?php } else { ?>
            <div class="tx-card">
                <table class="table tx-table">
                    <thead><tr><th>Course</th><th>Department</th><th>Scored</th><th>Stage</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $c) { $res = $c['res']; ?>
                        <tr>
                            <td><span class="tx-code"><?php echo $e($c['code']); ?></span> <?php echo $e($c['title']); ?></td>
                            <td class="tx-muted"><?php echo $e($c['department']); ?></td>
                            <td><?php echo (int) $c['scored']; ?> / <?php echo (int) $c['students']; ?></td>
                            <td><span class="tx-pill <?php echo $tone[$res['stage']] ?? 'off'; ?>"><?php echo $e($stages[$res['stage']]); ?></span>
                                <?php if (!empty($res['note'])) { ?><div class="tx-muted"><?php echo $e($res['note']); ?></div><?php } ?></td>
                            <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                                <?php foreach ($c['actions'] as $a) { if (!isset($labels[$a])) { continue; } ?>
                                    <?php echo form_open('tertiary/results/act/' . (int) $c['id'], array('class' => 'tx-inline')); ?>
                                        <input type="hidden" name="semester_id" value="<?php echo (int) $sem['id']; ?>"><input type="hidden" name="action" value="<?php echo $a; ?>"><input type="hidden" name="back" value="list">
                                        <button class="btn btn-primary btn-xs"><?php echo $labels[$a]; ?></button>
                                    <?php echo form_close(); ?>
                                <?php } ?>
                                <a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/results/scores/' . (int) $c['id'] . '?semester=' . (int) $sem['id']); ?>"><?php echo $c['can_enter'] && $res['stage'] === 'draft' ? '<i class="fa fa-pencil"></i> Scores' : 'Open'; ?></a>
                            </div></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
        <?php if ($sem) { ?>
        <div class="tx-grid-2" style="margin-top:16px">
            <div class="tx-card"><div class="tx-card-head"><h3><i class="fa fa-table"></i> Master mark sheet</h3></div>
                <form method="get" action="<?php echo site_url('tertiary/results/sheet'); ?>" target="_blank" class="tx-card-body" style="display:flex;flex-wrap:wrap;gap:8px">
                    <input type="hidden" name="semester" value="<?php echo (int) $sem['id']; ?>">
                    <select name="programme" class="form-control" style="width:auto" required aria-label="Programme"><option value="">Programme…</option><?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"><?php echo $e($p['name']); ?></option><?php } ?></select>
                    <select name="level" class="form-control" style="width:auto" required aria-label="Level"><option value="">Level…</option><?php foreach ($levels as $l) { ?><option value="<?php echo (int) $l['id']; ?>"><?php echo $e($l['name']); ?></option><?php } ?></select>
                    <button class="btn btn-primary"><i class="fa fa-print"></i> Open</button>
                </form>
            </div>
            <?php if ($can_settings) { ?>
            <div class="tx-card"><div class="tx-card-head"><h3><i class="fa fa-cog"></i> Results settings</h3></div>
                <?php echo form_open('tertiary/results/settings', array('class' => 'tx-card-body')); ?>
                    <div class="form-group"><label for="rsMode">A course taken again (carry-over)</label>
                        <select id="rsMode" name="cgpa_mode" class="form-control"><option value="all"<?php echo $settings['cgpa_mode'] !== 'latest' ? ' selected' : ''; ?>>Both attempts count in the CGPA (usual)</option><option value="latest"<?php echo $settings['cgpa_mode'] === 'latest' ? ' selected' : ''; ?>>Only the latest attempt counts</option></select></div>
                    <div class="checkbox"><label><input type="checkbox" name="results_need_fees" value="1"<?php echo $settings['results_need_fees'] === '1' ? ' checked' : ''; ?>> Students see their results only when the fees that are due are paid</label></div>
                    <button class="btn btn-primary">Save</button>
                <?php echo form_close(); ?>
            </div>
            <?php } ?>
        </div>
        <?php } ?>
    </section>
</div>
