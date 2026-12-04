<?php
/* Course Evaluation (tertiary/Evaluation). */
$e = function ($v) { return html_escape((string) $v); };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-star-half-o"></i> Course Evaluation</h1>
            <p>Students rate their courses anonymously. <?php echo $open ? '<span class="tx-pill on">open</span>' : '<span class="tx-pill">closed</span>'; ?> · results show from <?php echo (int) $min; ?> answers.</p></div>
            <form method="get" class="tx-filter" style="margin:0"><select name="semester" class="form-control" onchange="this.form.submit()" aria-label="Semester"><?php foreach ($semesters as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $s['id'] === (int) ($sem['id'] ?? 0) ? ' selected' : ''; ?>><?php echo $e($s['session'] . ' · ' . $s['name']); ?></option><?php } ?></select></form></div>
        <?php if (!$rows) { ?><div class="tx-empty"><i class="fa fa-star-half-o"></i><b>No answers yet<?php echo $can_edit ? '' : ' for your courses'; ?></b><span><?php echo $open ? 'Students answer from Course Evaluation in their portal.' : 'Open the evaluation below so students can answer.'; ?></span></div><?php } else { ?>
        <div class="tx-card"><table class="table tx-table"><thead><tr><th>Course</th><th>Answers</th><th>Average (1–5)</th><th></th></tr></thead><tbody>
            <?php foreach ($rows as $r) { $shown = $r['n'] >= $min; ?>
                <tr><td><span class="tx-code"><?php echo $e($r['code']); ?></span> <?php echo $e($r['title']); ?></td><td><?php echo (int) $r['n']; ?></td>
                    <td><?php echo $shown ? '<b>' . $e(number_format((float) $r['average'], 2)) . '</b>' : '<span class="tx-muted">fewer than ' . (int) $min . ' answers</span>'; ?></td>
                    <td class="text-right"><?php if ($shown) { ?><a class="btn btn-default btn-xs" href="<?php echo site_url('tertiary/evaluation/course/' . (int) $r['course_id'] . '?semester=' . (int) $sem['id']); ?>">Details</a><?php } ?></td></tr>
            <?php } ?>
        </tbody></table></div>
        <?php } ?>
        <?php if ($can_edit) { ?>
        <div class="tx-card" style="margin-top:16px;max-width:760px"><div class="tx-card-head"><h3><i class="fa fa-cog"></i> Settings and questions</h3></div>
            <?php echo form_open('tertiary/evaluation/settings', array('class' => 'tx-card-body')); ?>
                <div class="checkbox"><label><input type="checkbox" name="eval_open" value="1"<?php echo $open ? ' checked' : ''; ?>> Open: students can evaluate this semester's courses</label></div>
                <div class="form-group" style="max-width:260px"><label for="evMin">Show results from this many answers</label><input id="evMin" name="eval_min_responses" type="number" min="1" max="50" class="form-control" value="<?php echo (int) $min; ?>"></div>
                <div class="form-group"><label for="evQ">Questions (one per line, rated 1 to 5)</label><textarea id="evQ" name="questions" class="form-control" rows="8"><?php echo $e(implode("\n", array_column($questions, 'text'))); ?></textarea></div>
                <button class="btn btn-primary">Save</button> <span class="tx-muted">Answers store no student; who answered is kept only to stop a second answer.</span>
            <?php echo form_close(); ?></div>
        <?php } ?>
    </section>
</div>
