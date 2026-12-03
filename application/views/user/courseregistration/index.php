<?php
/* Course Registration (user/Courseregistration). */
$e = function ($v) { return html_escape((string) $v); };
$kind_names = array('core' => 'Core', 'required' => 'Required', 'general' => 'General studies', 'elective' => 'Elective', 'carry_over' => 'Carry-over');
$tone = array('draft' => '#64748b', 'submitted' => '#b45309', 'adviser_approved' => '#b45309', 'approved' => '#15803d', 'returned' => '#b91c1c');
$can_change = !$is_parent && !empty($window) && in_array($window[0], array('open', 'late'), true) && empty($fees_block);
?>
<style>
.cr-wrap{max-width:980px}
.cr-top{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-start;justify-content:space-between;margin-bottom:14px}
.cr-top h1{margin:0 0 4px;font-size:22px;font-weight:700}
.cr-meta{color:#64748b}
.cr-status{display:inline-flex;align-items:center;gap:6px;border-radius:99px;padding:5px 12px;font-weight:700;font-size:13px;background:#f1f5f9}
.cr-card{background:#fff;border:1px solid #e5e9f0;border-radius:12px;overflow:hidden;margin-bottom:14px}
.cr-card h3{margin:0;padding:12px 16px;font-size:14px;font-weight:700;background:#f8fafc;border-bottom:1px solid #eef1f5;text-transform:uppercase;letter-spacing:.04em;color:#475569}
.cr-row{display:flex;align-items:center;gap:12px;padding:10px 16px;border-bottom:1px solid #f1f5f9}
.cr-row:last-child{border-bottom:0}
.cr-row input{width:18px;height:18px;margin:0}
.cr-row .code{font-family:ui-monospace,Menlo,Consolas,monospace;font-weight:700;color:#3730a3;width:72px}
.cr-row .title{flex:1;min-width:0}
.cr-row .units{font-weight:700;width:58px;text-align:right}
.cr-tag{display:inline-block;font-size:11px;font-weight:700;border-radius:99px;padding:1px 8px;background:#f1f5f9;color:#475569;margin-left:6px}
.cr-tag.carry{background:#fee2e2;color:#991b1b}
.cr-bar{position:sticky;bottom:0;background:#fff;border:1px solid #e5e9f0;border-radius:12px;padding:12px 16px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;box-shadow:0 -6px 20px -12px rgba(15,23,42,.3)}
.cr-total{font-size:16px}.cr-total b{font-size:22px}
.cr-total.bad b{color:#b91c1c}.cr-total.good b{color:#15803d}
.cr-errors{margin:0 0 12px;padding-left:18px;color:#b91c1c}
@media (max-width:600px){.cr-row .code{width:auto}.cr-row{flex-wrap:wrap}}
</style>
<div class="content-wrapper">
    <section class="content">
        <div class="cr-wrap">
            <?php if (!empty($msg)) { ?><div class="alert alert-<?php echo $e($msg[0]); ?>" role="status"><?php echo $e($msg[1]); ?></div><?php } ?>
            <?php if (!$sem) { ?>
                <div class="alert alert-info">The school has not opened a semester for registration yet.</div>
            <?php } elseif (!$rec) { ?>
                <div class="alert alert-info">You are not in an active programme. Ask the faculty or the admissions office.</div>
            <?php } else { ?>
                <div class="cr-top">
                    <div>
                        <h1>Course Registration</h1>
                        <div class="cr-meta"><?php echo $e($sem['name'] . ', ' . $sem['session']); ?> · <?php echo $e($rec['programme'] . ', ' . $rec['level']); ?></div>
                        <div class="cr-meta"><?php echo $e($window[1]); ?></div>
                    </div>
                    <div style="text-align:right">
                        <?php if ($reg) { ?>
                            <span class="cr-status" style="color:<?php echo $e($tone[$reg['status']] ?? '#475569'); ?>"><i class="fa fa-circle"></i> <?php echo $e($statuses[$reg['status']] ?? $reg['status']); ?></span>
                            <?php if ($reg['status'] !== 'draft') { ?><div style="margin-top:8px"><a class="btn btn-default btn-sm" href="<?php echo site_url('user/courseregistration/form'); ?>" target="_blank" rel="noopener"><i class="fa fa-print"></i> Course form</a></div><?php } ?>
                        <?php } else { ?><span class="cr-status">Not started</span><?php } ?>
                    </div>
                </div>
                <?php if ($reg && $reg['status'] === 'returned' && $reg['return_reason']) { ?>
                    <div class="alert alert-warning"><b>Returned:</b> <?php echo $e($reg['return_reason']); ?> Make the changes and submit again.</div>
                <?php } ?>
                <?php if ($fees_block) { ?>
                    <div class="alert alert-warning"><?php echo $e($fees_block[1]); ?> <a href="<?php echo site_url('user/user/getfees'); ?>">See your fees</a>.</div>
                <?php } ?>
                <?php if (!$offer) { ?>
                    <div class="alert alert-info">No courses are set for your programme, level and semester yet. Ask your department.</div>
                <?php } else { ?>
                <?php echo form_open('user/courseregistration/save', array('id' => 'crForm')); ?>
                    <?php $groups = array('Your courses this semester' => array_filter($offer, function ($c) { return $c['own_level']; }),
                        'Other courses of your programme this semester (to retake or take early)' => array_filter($offer, function ($c) { return !$c['own_level']; }));
                    foreach ($groups as $heading => $list) { if (!$list) { continue; } ?>
                        <div class="cr-card">
                            <h3><?php echo $e($heading); ?></h3>
                            <?php foreach ($list as $cid => $c) { $on = in_array((int) $cid, $chosen, true); ?>
                                <label class="cr-row">
                                    <input type="checkbox" name="course_ids[]" value="<?php echo (int) $cid; ?>" data-units="<?php echo (int) $c['credit_units']; ?>"<?php echo $on ? ' checked' : ''; ?><?php echo $c['compulsory'] || !$can_change ? ' onclick="return false" aria-readonly="true"' : ''; ?>>
                                    <span class="code"><?php echo $e($c['code']); ?></span>
                                    <span class="title"><?php echo $e($c['title']); ?>
                                        <span class="cr-tag<?php echo $c['kind'] === 'carry_over' ? ' carry' : ''; ?>"><?php echo $e($kind_names[$c['kind']] ?? $c['kind']); ?></span>
                                        <?php if ($c['compulsory']) { ?><span class="cr-tag">compulsory</span><?php } ?>
                                        <?php if (!$c['own_level'] && !empty($c['level_name'])) { ?><span class="cr-tag"><?php echo $e($c['level_name']); ?></span><?php } ?></span>
                                    <span class="units"><?php echo (int) $c['credit_units']; ?> u</span>
                                </label>
                            <?php } ?>
                        </div>
                    <?php } ?>
                    <?php if (!empty($check[0]) && $reg && in_array($reg['status'], array('draft', 'returned'), true)) { ?>
                        <ul class="cr-errors"><?php foreach ($check[0] as $err) { ?><li><?php echo $e($err); ?></li><?php } ?></ul>
                    <?php } ?>
                    <div class="cr-bar">
                        <div class="cr-total" id="crTotal" data-min="<?php echo (int) $limits['min']; ?>" data-max="<?php echo (int) $limits['max']; ?>">
                            <b id="crUnits">0</b> units
                            <?php if ($limits['min'] || $limits['max']) { ?><span class="cr-meta"> · allowed <?php echo (int) $limits['min']; ?>–<?php echo (int) $limits['max'] ?: '∞'; ?></span><?php } ?>
                        </div>
                        <?php if ($can_change) { ?>
                            <div>
                                <?php if (!$reg || in_array($reg['status'], array('draft', 'returned'), true)) { ?><button class="btn btn-default" name="submit" value="0"><i class="fa fa-save"></i> Save</button><?php } ?>
                                <button class="btn btn-primary" name="submit" value="1" onclick="return confirm('<?php echo $reg && $reg['status'] === 'approved' ? 'Changing an approved registration sends it back for approval. Continue?' : 'Submit your registration for approval?'; ?>')"><i class="fa fa-paper-plane"></i> <?php echo $reg && !in_array($reg['status'], array('draft', 'returned'), true) ? 'Submit the changes' : 'Submit'; ?></button>
                            </div>
                        <?php } elseif ($is_parent) { ?><span class="cr-meta">Your child registers from their own portal.</span><?php } ?>
                    </div>
                <?php echo form_close(); ?>
                <?php } ?>
            <?php } ?>
        </div>
    </section>
</div>
<script>
(function () {
    var form = document.getElementById('crForm');
    if (!form) { return; }
    var total = document.getElementById('crTotal'), out = document.getElementById('crUnits');
    function sum() {
        var u = 0;
        form.querySelectorAll('input[name="course_ids[]"]:checked').forEach(function (i) { u += +i.getAttribute('data-units'); });
        out.textContent = u;
        var min = +total.getAttribute('data-min'), max = +total.getAttribute('data-max');
        total.classList.toggle('bad', (min && u < min) || (max && u > max));
        total.classList.toggle('good', !!(min || max) && !((min && u < min) || (max && u > max)));
    }
    form.addEventListener('change', sum);
    sum();
}());
</script>
