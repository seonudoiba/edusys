<?php
/* Curriculum (tertiary/Curriculum): a programme's courses by level and semester. */
$e = function ($v) { return html_escape((string) $v); };
$sem_names = array(1 => 'First semester', 2 => 'Second semester', 3 => 'Third / summer');
?>
<?php $this->load->view('tertiary/_style'); ?>
<style>
.cu-level{margin-bottom:18px}
.cu-sems{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:0}
.cu-sem{border-top:1px solid #eef1f5;padding:12px 16px}
.cu-sem + .cu-sem{border-left:1px solid #eef1f5}
@media (max-width:700px){.cu-sem + .cu-sem{border-left:0}}
.cu-sem h4{font-size:13px;text-transform:uppercase;letter-spacing:.05em;color:#475569;margin:0 0 8px;display:flex;justify-content:space-between;gap:8px}
.cu-sem h4 b{color:#0f172a}
.cu-row{display:flex;align-items:center;gap:8px;padding:5px 0;border-bottom:1px dashed #eef1f5}
.cu-row .t{flex:1;min-width:0}
.cu-row .u{font-weight:700;width:28px;text-align:right}
.cu-add{margin-top:8px}
.cu-add select[multiple]{height:110px}
.cu-limits{display:flex;gap:6px;align-items:center;margin-top:8px;font-size:12.5px;color:#64748b}
.cu-limits input{width:64px}
</style>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-list-alt"></i> Curriculum</h1>
                <p>The <?php echo $e(strtolower(Institution::term('courses'))); ?> a programme takes in each level and semester, and how many units a student may register.</p></div>
            <?php if ($programmes) { ?>
            <form method="get" class="tx-filter" style="margin:0">
                <select name="programme" class="form-control" onchange="this.form.submit()" aria-label="Programme">
                    <?php foreach ($programmes as $o) { ?><option value="<?php echo (int) $o['id']; ?>"<?php echo $p && (int) $p['id'] === (int) $o['id'] ? ' selected' : ''; ?>><?php echo $e($o['name'] . ' (' . $o['code'] . ')'); ?></option><?php } ?>
                </select>
                <?php if (!empty($versions) && count($versions) > 1) { ?>
                    <select name="version" class="form-control" onchange="this.form.submit()" aria-label="Curriculum version">
                        <?php foreach ($versions as $v) { ?><option value="<?php echo $e($v); ?>"<?php echo $v === $version ? ' selected' : ''; ?>><?php echo $e($v === '' ? 'Version: none' : 'Version ' . $v); ?></option><?php } ?>
                    </select>
                <?php } ?>
            </form>
            <?php } ?>
        </div>
        <?php if (!$p) { ?>
            <div class="tx-empty"><i class="fa fa-graduation-cap"></i><b>Add a programme first</b><a class="btn btn-primary btn-sm" href="<?php echo site_url('tertiary/programmes'); ?>"><?php echo $e(Institution::term('programmes')); ?></a></div>
        <?php } else { ?>
            <p class="tx-muted">Curriculum version: <b><?php echo $e($version !== '' ? $version : 'none set'); ?></b><?php echo $version === (string) $p['curriculum_version'] ? ' (for new students)' : ' (an earlier version: students who entered under it follow it)'; ?>.
                Change the version for new students on the <a href="<?php echo site_url('tertiary/programmes/edit/' . (int) $p['id']); ?>">programme</a>.</p>
            <?php foreach ($levels as $l) { ?>
                <div class="tx-card cu-level">
                    <div class="tx-card-head"><h3><?php echo $e($l['name']); ?></h3></div>
                    <div class="cu-sems">
                        <?php foreach (array(1, 2) as $n) {
                            $list = isset($grid[(int) $l['id']][$n]) ? $grid[(int) $l['id']][$n] : array();
                            $units = array_sum(array_map('intval', array_column($list, 'credit_units')));
                            $lim = isset($limits[(int) $l['id']][$n]) ? $limits[(int) $l['id']][$n] : null; ?>
                            <div class="cu-sem">
                                <h4><span><?php echo $sem_names[$n]; ?></span><span><b><?php echo $units; ?></b> units</span></h4>
                                <?php foreach ($list as $r) { ?>
                                    <div class="cu-row">
                                        <span class="tx-code"><?php echo $e($r['code']); ?></span>
                                        <span class="t"><?php echo $e($r['title']); ?> <?php if ($r['kind'] !== 'core') { ?><span class="tx-pill"><?php echo $e($kinds[$r['kind']] ?? $r['kind']); ?></span><?php } ?></span>
                                        <span class="u"><?php echo (int) $r['credit_units']; ?></span>
                                        <?php if ($can_edit) { ?><?php echo form_open('tertiary/curriculum/remove/' . (int) $r['id'], array('class' => 'tx-inline')); ?><button class="btn btn-link btn-xs text-danger" title="Take out" aria-label="Take <?php echo $e($r['code']); ?> out">&times;</button><?php echo form_close(); ?><?php } ?>
                                    </div>
                                <?php } ?>
                                <?php if (!$list) { ?><p class="tx-muted" style="margin:0">No courses yet.</p><?php } ?>
                                <?php if ($can_edit) { ?>
                                    <details class="cu-add"><summary class="btn btn-default btn-xs"><i class="fa fa-plus"></i> Add courses</summary>
                                        <?php echo form_open('tertiary/curriculum/add', array('style' => 'margin-top:8px')); ?>
                                            <input type="hidden" name="programme_id" value="<?php echo (int) $p['id']; ?>">
                                            <input type="hidden" name="level_id" value="<?php echo (int) $l['id']; ?>">
                                            <input type="hidden" name="semester_number" value="<?php echo $n; ?>">
                                            <input type="hidden" name="version" value="<?php echo $e($version); ?>">
                                            <select name="course_ids[]" class="form-control" multiple aria-label="Courses to add">
                                                <?php // courses set for this level and semester first
                                                usort($courses, function ($a, $b) use ($l, $n) { $ka = ((int) $a['level_id'] === (int) $l['id'] && (int) $a['semester_number'] === $n) ? 0 : 1; $kb = ((int) $b['level_id'] === (int) $l['id'] && (int) $b['semester_number'] === $n) ? 0 : 1; return $ka <=> $kb ?: strcmp($a['code'], $b['code']); });
                                                foreach ($courses as $c) { ?><option value="<?php echo (int) $c['id']; ?>"><?php echo $e($c['code'] . ' – ' . $c['title'] . ' (' . (int) $c['credit_units'] . ')'); ?></option><?php } ?>
                                            </select>
                                            <div style="display:flex;gap:6px;margin-top:6px">
                                                <select name="kind" class="form-control input-sm" style="width:auto" aria-label="Kind"><?php foreach ($kinds as $k => $label) { ?><option value="<?php echo $e($k); ?>"><?php echo $e($label); ?></option><?php } ?></select>
                                                <button class="btn btn-primary btn-sm">Add</button>
                                            </div>
                                        <?php echo form_close(); ?>
                                    </details>
                                    <?php echo form_open('tertiary/curriculum/limits', array('class' => 'cu-limits')); ?>
                                        <input type="hidden" name="programme_id" value="<?php echo (int) $p['id']; ?>">
                                        <input type="hidden" name="level_id" value="<?php echo (int) $l['id']; ?>">
                                        <input type="hidden" name="semester_number" value="<?php echo $n; ?>">
                                        <input type="hidden" name="version" value="<?php echo $e($version); ?>">
                                        Units a student may register: min <input type="number" name="min_units" min="0" class="form-control input-sm" value="<?php echo $lim ? (int) $lim['min_units'] : ''; ?>" aria-label="Minimum units">
                                        max <input type="number" name="max_units" min="0" class="form-control input-sm" value="<?php echo $lim ? (int) $lim['max_units'] : ''; ?>" aria-label="Maximum units">
                                        <button class="btn btn-default btn-xs">Save</button>
                                    <?php echo form_close(); ?>
                                <?php } elseif ($lim) { ?>
                                    <div class="cu-limits">Units a student may register: <?php echo (int) $lim['min_units']; ?>–<?php echo (int) $lim['max_units']; ?></div>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
        <?php } ?>
    </section>
</div>
