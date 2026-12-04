<?php
/* Course Evaluation in the portal (user/Evaluation). */
$e = function ($v) { return html_escape((string) $v); };
$todo = array_values(array_filter($courses, function ($c) { return !$c['done']; }));
$current = null;
foreach ($todo as $c) {
    if (!$current || (int) $c['id'] === $pick) {
        $current = $c;
    }
}
?>
<style>
.ev-wrap{max-width:900px}
.ev-wrap h1{margin:0 0 6px;font-size:22px;font-weight:700}
.ev-card{background:#fff;border:1px solid #e5e9f0;border-radius:12px;margin-bottom:16px;overflow:hidden}
.ev-card h3{margin:0;padding:11px 16px;font-size:14px;font-weight:700;background:#f8fafc;border-bottom:1px solid #eef1f5}
.ev-q{padding:12px 16px;border-top:1px solid #eef1f5}
.ev-scale{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
.ev-scale label{display:flex;align-items:center;gap:4px;border:1px solid #cbd5e1;border-radius:8px;padding:5px 10px;font-weight:600;cursor:pointer;margin:0}
.ev-scale input:checked + span{color:#1d4ed8}
.ev-list{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px}
.ev-list a,.ev-list span{border-radius:99px;padding:4px 12px;font-weight:700;font-size:12.5px;border:1px solid #e2e8f0;background:#fff}
.ev-list .done{background:#dcfce7;color:#166534;border-color:#bbf7d0}
.ev-list .on{background:#1e3a8a;color:#fff;border-color:#1e3a8a}
</style>
<div class="content-wrapper">
    <section class="content">
        <div class="ev-wrap">
            <h1>Course Evaluation</h1>
            <p class="text-muted">Your answers are saved without your name. Each course can be evaluated once.</p>
            <?php if ($msg) { ?><div class="alert alert-<?php echo $e($msg[0]); ?>" role="status"><?php echo $e($msg[1]); ?></div><?php } ?>
            <?php if (!$open) { ?><div class="alert alert-info">Course evaluation is not open at the moment.</div>
            <?php } elseif (!$courses) { ?><div class="alert alert-info">You have no registered courses this semester.</div>
            <?php } else { ?>
                <div class="ev-list"><?php foreach ($courses as $c) { ?>
                    <?php if ($c['done']) { ?><span class="done">✓ <?php echo $e($c['code']); ?></span><?php } else { ?><a class="<?php echo $current && (int) $current['id'] === (int) $c['id'] ? 'on' : ''; ?>" href="<?php echo site_url('user/evaluation?course=' . (int) $c['id']); ?>"><?php echo $e($c['code']); ?></a><?php } ?>
                <?php } ?></div>
                <?php if (!$current) { ?><div class="alert alert-success">You have evaluated all your courses this semester. Thank you.</div><?php } else { ?>
                <?php echo form_open('user/evaluation/submit'); ?><input type="hidden" name="course_id" value="<?php echo (int) $current['id']; ?>">
                    <div class="ev-card"><h3><?php echo $e($current['code'] . ' · ' . $current['title']); ?></h3>
                        <?php foreach ($questions as $i => $q) { ?>
                            <div class="ev-q"><div><?php echo ($i + 1) . '. ' . $e($q['text']); ?></div>
                                <div class="ev-scale" role="radiogroup" aria-label="<?php echo $e($q['text']); ?>"><?php foreach (array(1 => 'Strongly disagree', 2 => 'Disagree', 3 => 'Not sure', 4 => 'Agree', 5 => 'Strongly agree') as $v => $label) { ?>
                                    <label><input type="radio" name="answer[<?php echo (int) $q['id']; ?>]" value="<?php echo $v; ?>" required><span><?php echo $v; ?> · <?php echo $e($label); ?></span></label><?php } ?></div></div>
                        <?php } ?>
                        <div class="ev-q"><label for="evC">Anything else (optional)</label><textarea id="evC" name="comment" class="form-control" rows="3" maxlength="2000"></textarea></div>
                    </div>
                    <button class="btn btn-primary">Send my answers for <?php echo $e($current['code']); ?></button>
                <?php echo form_close(); ?>
                <?php } ?>
            <?php } ?>
        </div>
    </section>
</div>
