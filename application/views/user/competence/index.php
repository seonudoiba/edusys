<?php
/* My Competence in the portal (user/Competence). */
$e = function ($v) { return html_escape((string) $v); };
$pill = array('competent' => 'on', 'not_yet' => 'off', 'not_assessed' => '');
$issued = $m && $m['code'] && !$m['revoked_at'];
?>
<style>
.cp-wrap{max-width:960px}
.cp-wrap h1{margin:0 0 4px;font-size:22px;font-weight:700}
.cp-card{background:#fff;border:1px solid #e5e9f0;border-radius:12px;margin-bottom:12px;padding:12px 16px}
.cp-pill{display:inline-block;border-radius:99px;padding:1px 9px;font-size:11.5px;font-weight:700;background:#f1f5f9;color:#475569}
.cp-pill.on{background:#dcfce7;color:#166534}.cp-pill.off{background:#fee2e2;color:#991b1b}
.cp-bar{height:10px;background:#e2e8f0;border-radius:99px;overflow:hidden;margin:8px 0 14px}
.cp-bar span{display:block;height:100%;background:#16a34a}
</style>
<div class="content-wrapper">
    <section class="content">
        <div class="cp-wrap">
            <h1><?php echo $is_parent ? 'Competence' : 'My Competence'; ?></h1>
            <?php if ($msg) { ?><div class="alert alert-<?php echo $e($msg[0]); ?>" role="status"><?php echo $e($msg[1]); ?></div><?php } ?>
            <?php if (!$c) { ?><div class="alert alert-info">You are not in a cohort yet. The school adds you when your training starts.</div><?php } else { list($done, $n) = Tx_competence::progress($units, $rows); ?>
                <div class="text-muted"><?php echo $e($c['programme'] . ' · ' . $c['name']); ?><?php echo $c['staff_name'] ? ' · Instructor: ' . $e(trim($c['staff_name'] . ' ' . $c['staff_surname'])) : ''; ?></div>
                <div class="cp-bar" aria-label="<?php echo $done; ?> of <?php echo $n; ?> units competent"><span style="width:<?php echo $n ? round(100 * $done / $n) : 0; ?>%"></span></div>
                <p><b><?php echo $done; ?> of <?php echo $n; ?></b> units competent ·
                    <a href="<?php echo site_url('user/competence/document/statement'); ?>" target="_blank" rel="noopener">Statement of competence</a>
                    <?php if ($issued) { ?> · <a class="btn btn-success btn-sm" href="<?php echo site_url('user/competence/document/certificate'); ?>" target="_blank" rel="noopener"><i class="fa fa-certificate"></i> My certificate</a><?php } ?></p>
                <?php foreach ($units as $u) { $r = $rows[(int) $u['id']] ?? array(); $st = $r['status'] ?? 'not_assessed'; $tasks = json_decode((string) ($r['tasks_done'] ?? '[]'), true) ?: array(); ?>
                    <div class="cp-card"><div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap"><b><?php echo $e($u['code'] . ' · ' . $u['title']); ?></b><span class="cp-pill <?php echo $pill[$st]; ?>"><?php echo $e(Tx_competence::STATUSES[$st]); ?></span></div>
                        <div class="text-muted">Hours: <?php echo $e(rtrim(rtrim((string) ($r['hours'] ?? '0'), '0'), '.') ?: '0'); ?><?php echo (int) $u['hours'] ? ' of ' . (int) $u['hours'] : ''; ?> · Tasks: <?php echo count($tasks); ?> of <?php echo count($u['tasks']); ?><?php echo !empty($r['comment']) ? ' · Instructor: ' . $e($r['comment']) : ''; ?></div>
                        <?php if ($u['tasks']) { ?><ul style="margin:6px 0 0;padding-left:18px"><?php foreach ($u['tasks'] as $t) { ?><li><?php echo in_array((int) $t['id'], array_map('intval', $tasks), true) ? '✓ ' : ''; ?><?php echo $e($t['title']); ?></li><?php } ?></ul><?php } ?>
                        <div style="margin-top:6px"><?php if (!empty($r['evidence'])) { ?>Evidence sent: <?php echo $e(substr($r['evidence'], strpos($r['evidence'], '!') + 1)); ?><?php } ?></div>
                        <?php if (!$is_parent && $st !== 'competent') { echo form_open_multipart('user/competence/upload', array('style' => 'display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-top:6px')); ?>
                            <input type="hidden" name="course_id" value="<?php echo (int) $u['id']; ?>"><input type="file" name="file" required aria-label="Evidence for <?php echo $e($u['code']); ?>">
                            <input name="note" class="form-control input-sm" style="width:200px" maxlength="255" placeholder="What it shows" aria-label="Note">
                            <button class="btn btn-default btn-sm"><?php echo !empty($r['evidence']) ? 'Replace evidence' : 'Upload evidence'; ?></button>
                        <?php echo form_close(); } ?>
                    </div>
                <?php } ?>
            <?php } ?>
        </div>
    </section>
</div>
