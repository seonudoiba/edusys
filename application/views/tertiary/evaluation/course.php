<?php
/* A course's evaluation (tertiary/Evaluation::course). */
$e = function ($v) { return html_escape((string) $v); };
?>
<?php $this->load->view('tertiary/_style'); ?>
<style>
.ev-bar{display:flex;height:12px;border-radius:6px;overflow:hidden;background:#f1f5f9;min-width:160px}
.ev-bar span{display:block;height:100%}
</style>
<div class="content-wrapper">
    <section class="content">
        <div class="tx-head"><div><h1><i class="fa fa-star-half-o"></i> <?php echo $e($course['code']); ?> evaluation</h1>
            <p><a href="<?php echo site_url('tertiary/evaluation?semester=' . (int) $sem['id']); ?>"><i class="fa fa-arrow-left"></i> Course Evaluation</a> · <?php echo $e($course['title'] . ' · ' . $sem['session'] . ' · ' . $sem['name']); ?>
                · <?php echo (int) $d['n']; ?> of <?php echo (int) $registered; ?> students answered<?php echo $d['lecturers'] ? ' · ' . $e(implode(', ', $d['lecturers'])) : ''; ?></p></div></div>
        <?php if ($d['n'] < $min) { ?><div class="alert alert-info">Fewer than <?php echo (int) $min; ?> answers: nothing is shown.</div><?php } else { ?>
        <div class="tx-card" style="margin-bottom:16px"><table class="table tx-table"><thead><tr><th>Question</th><th>Average</th><th>Answers 1 → 5</th></tr></thead><tbody>
            <?php $colors = array(1 => '#dc2626', 2 => '#f97316', 3 => '#eab308', 4 => '#84cc16', 5 => '#16a34a'); foreach ($d['questions'] as $q) { ?>
                <tr><td><?php echo $e($q['text']); ?></td><td><b><?php echo $e(number_format($q['sum'] / $q['n'], 2)); ?></b></td>
                    <td><div class="ev-bar" title="<?php echo $e(implode(' · ', array_map(function ($k, $v) { return $k . ': ' . $v; }, array_keys($q['spread']), $q['spread']))); ?>"><?php foreach ($q['spread'] as $k => $v) { if ($v) { ?><span style="width:<?php echo round(100 * $v / $q['n'], 1); ?>%;background:<?php echo $colors[$k]; ?>"></span><?php } } ?></div></td></tr>
            <?php } ?>
        </tbody></table></div>
        <div class="tx-card"><div class="tx-card-head"><h3>Comments (<?php echo count($d['comments']); ?>)</h3></div>
            <?php if (!$d['comments']) { ?><p class="tx-pad tx-muted">No comments.</p><?php } ?>
            <?php foreach ($d['comments'] as $c) { ?><div style="padding:10px 16px;border-top:1px solid #eef1f5;white-space:pre-wrap"><?php echo $e($c); ?></div><?php } ?></div>
        <?php } ?>
    </section>
</div>
