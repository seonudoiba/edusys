<?php
/* Pre-degree & Direct Entry (tertiary/Predegree). */
$e = function ($v) { return html_escape((string) $v); };
$pts = function ($v) { return $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.'); };
$streams = array_unique(array_filter(array_column($programmes, 'stream')));
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-level-up"></i> Pre-degree &amp; Direct Entry</h1><p>Subject combinations, internal and board results, and the direct entry list (best three subjects; <?php echo $e($pts($min)); ?> points or more qualify).</p></div>
            <div class="tx-actions">
                <a class="btn btn-default" href="<?php echo site_url('tertiary/predegree?' . http_build_query(array_filter($f + array('csv' => 'de')))); ?>"><i class="fa fa-download"></i> Direct entry list (CSV)</a>
                <?php if ($can_add) { echo form_open('tertiary/predegree/register_all', array('class' => 'tx-inline', 'onsubmit' => "return confirm('Register every pre-degree student for their combination\\'s subjects this semester?')")); ?><button class="btn btn-default"><i class="fa fa-list-ol"></i> Register everyone for their combination</button><?php echo form_close(); } ?>
            </div>
        </div>
        <?php if (!$programmes) { ?><div class="alert alert-info">No pre-degree programmes yet. Add subject combinations in Programmes with the award Pre-degree, JUPEB, IJMB, A-Level, Pre-ND or Foundation<?php echo Institution::type() === 'pre_degree' ? ' (at a pre-degree college every programme counts)' : ''; ?>.</div><?php } ?>
        <form method="get" class="tx-filter">
            <select name="programme" class="form-control" aria-label="Combination"><option value="">All combinations</option><?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"<?php echo (int) $p['id'] === $f['programme'] ? ' selected' : ''; ?>><?php echo $e($p['name']); ?></option><?php } ?></select>
            <select name="stream" class="form-control" aria-label="Stream"><option value="">All streams</option><?php foreach ($streams as $s) { ?><option<?php echo $s === $f['stream'] ? ' selected' : ''; ?>><?php echo $e($s); ?></option><?php } ?></select>
            <button class="btn btn-default"><i class="fa fa-filter"></i> Show</button>
        </form>
        <?php if (!$rows) { ?><div class="tx-empty"><i class="fa fa-users"></i><b>No pre-degree students<?php echo array_filter($f) ? ' for this choice' : ' yet'; ?></b></div><?php } else { ?>
        <?php echo form_open('tertiary/predegree/progress', array('id' => 'pdMove')); ?><?php echo form_close(); ?>
        <div class="tx-card"><table class="table tx-table"><thead><tr><?php if ($degrees && $can_edit) { ?><th></th><?php } ?><th>Student</th><th>Combination</th><th>Internal (best 3)</th><th>Board</th><th>Grades</th><th>Points</th><th>Direct entry</th><th></th></tr></thead><tbody>
            <?php foreach ($rows as $r) { $c = $r['candidate']; ?>
                <tr><?php if ($degrees && $can_edit) { ?><td><?php if ($r['status'] === 'active') { ?><input type="checkbox" form="pdMove" name="student_ids[]" value="<?php echo (int) $r['student_id']; ?>" aria-label="Move"><?php } ?></td><?php } ?>
                    <td><b><?php echo $e(strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename'])); ?></b><div class="tx-muted"><?php echo $e($r['admission_no']); ?><?php echo $r['status'] !== 'active' ? ' · moved on' : ''; ?></div></td>
                    <td><?php echo $e($r['programme']); ?><div class="tx-muted"><?php echo $e($r['stream']); ?></div></td>
                    <td><?php echo $e($pts($r['internal_points'])); ?></td>
                    <td><?php echo $c ? $e($c['board'] . ' ' . $c['year']) . '<div class="tx-muted">' . $e($c['candidate_no']) . '</div>' : '<span class="tx-muted">—</span>'; ?></td>
                    <td class="tx-muted"><?php echo $e(implode(' ', array_map(function ($g) { return $g['code'] . ' ' . $g['grade']; }, $r['grades']))); ?></td>
                    <td><b><?php echo $e($pts($r['external_points'])); ?></b></td>
                    <td><?php echo $r['qualifies'] ? '<span class="tx-pill on">qualifies</span>' : ($r['external_points'] !== null ? '<span class="tx-pill off">below</span>' : ''); ?><?php if ($c && $c['de_choice']) { ?><div class="tx-muted"><?php echo $e($c['de_choice'] . ($c['de_institution'] ? ', ' . $c['de_institution'] : '')); ?></div><?php } ?></td>
                    <td class="text-right"><a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/predegree/candidate/' . (int) $r['student_id']); ?>">Board entry</a></td></tr>
            <?php } ?>
        </tbody></table></div>
        <?php if ($degrees && $can_edit) { ?>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;margin-top:10px">
                <div><label for="pdP" style="display:block;margin:0">Move the ticked into</label><select id="pdP" name="programme_id" form="pdMove" class="form-control" required><option value="">Degree programme…</option><?php foreach ($degrees as $p) { ?><option value="<?php echo (int) $p['id']; ?>"><?php echo $e($p['name']); ?></option><?php } ?></select></div>
                <div><label for="pdL" style="display:block;margin:0">at</label><select id="pdL" name="level_id" form="pdMove" class="form-control" required><?php foreach ($levels as $l) { ?><option value="<?php echo (int) $l['id']; ?>"><?php echo $e($l['name']); ?></option><?php } ?></select></div>
                <button class="btn btn-primary" form="pdMove" onclick="return confirm('Move the ticked students into this programme? Their pre-degree record is kept.')">Move</button>
            </div>
        <?php } ?>
        <?php } ?>
        <?php if ($can_edit) { ?>
        <div class="tx-grid-2" style="margin-top:16px">
            <div class="tx-card"><div class="tx-card-head"><h3><i class="fa fa-upload"></i> Import the board's results</h3></div>
                <?php echo form_open_multipart('tertiary/predegree/import', array('class' => 'tx-card-body')); ?>
                    <input type="file" name="file" accept=".csv,text/csv" required aria-label="CSV file"> <button class="btn btn-default btn-sm" style="margin-top:6px">Import</button>
                    <p class="tx-muted" style="margin:6px 0 0">Columns: <b>candidate number, subject code, grade</b> (A to F). Give each student's candidate number on their Board entry first.</p>
                <?php echo form_close(); ?></div>
            <div class="tx-card"><div class="tx-card-head"><h3><i class="fa fa-cog"></i> Streams and direct entry</h3></div>
                <?php echo form_open('tertiary/predegree/streams', array('class' => 'tx-card-body')); ?>
                    <?php foreach ($programmes as $p) { ?><div class="form-group" style="display:flex;gap:8px;align-items:center"><label style="flex:1;margin:0;font-weight:500"><?php echo $e($p['name']); ?></label>
                        <input name="stream[<?php echo (int) $p['id']; ?>]" class="form-control" style="width:170px" list="pdStreams" value="<?php echo $e($p['stream']); ?>" aria-label="Stream of <?php echo $e($p['name']); ?>"></div><?php } ?>
                    <datalist id="pdStreams"><?php foreach (Tx_predegree::STREAMS as $s) { ?><option><?php echo $e($s); ?></option><?php } ?></datalist>
                    <div class="form-group" style="max-width:240px"><label for="pdMin">Points to qualify (best three)</label><input id="pdMin" name="pd_min_points" type="number" step="0.5" min="0" max="15" class="form-control" value="<?php echo $e($pts($min)); ?>"></div>
                    <button class="btn btn-primary">Save</button>
                <?php echo form_close(); ?></div>
        </div>
        <?php } ?>
    </section>
</div>
