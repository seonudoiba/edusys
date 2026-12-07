<?php
/* Freshers Registration & Clearance in the student portal (user/Onboarding). */
$e = function ($v) { return html_escape((string) $v); };
$can = !$is_parent;
$pill = array('pending' => '', 'submitted' => 'warn', 'returned' => 'off', 'cleared' => 'on');
$pct = $summary['total'] ? (int) round(($summary['cleared'] / $summary['total']) * 100) : 0;
?>
<style>
.ob-wrap{max-width:920px}
.ob-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:12px;margin:0 0 14px}
.ob-head h1{margin:0;font-size:22px;font-weight:700}
.ob-card{background:#fff;border:1px solid #e5e9f0;border-radius:12px;margin-bottom:14px;overflow:hidden}
.ob-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;padding:12px 16px;background:#f8fafc;border-bottom:1px solid #eef1f5}
.ob-card-head h3{margin:0 0 2px;font-size:15px;font-weight:700}
.ob-body{padding:14px 16px}
.ob-pill{display:inline-block;border-radius:99px;padding:2px 10px;font-size:11.5px;font-weight:700;background:#f1f5f9;color:#475569;white-space:nowrap}
.ob-pill.on{background:#dcfce7;color:#166534}.ob-pill.off{background:#fee2e2;color:#991b1b}.ob-pill.warn{background:#fef3c7;color:#92400e}
.ob-bar{height:8px;background:#e2e8f0;border-radius:99px;overflow:hidden;margin-top:8px}
.ob-bar > i{display:block;height:100%;background:#16a34a}
.ob-kv{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:8px 14px;margin-bottom:8px}
.ob-kv div b{display:block;font-size:11px;text-transform:uppercase;color:#64748b}
</style>
<div class="content-wrapper">
    <section class="content">
        <div class="ob-wrap">
            <div class="ob-head">
                <div>
                    <h1>Freshers Registration &amp; Clearance</h1>
                    <?php if ($student) { ?>
                        <div class="text-muted">
                            <?php echo $e(trim(($student['programme'] ?: '') . ($student['level'] ? ' · ' . $student['level'] : ''))); ?>
                            <?php if (!empty($student['admission_no'])) { ?> · <?php echo $e(Institution::term('matric_no') . ' ' . $student['admission_no']); ?><?php } ?>
                        </div>
                    <?php } ?>
                </div>
                <?php if ($units) { ?>
                    <div>
                        <a class="btn btn-default btn-sm" href="<?php echo site_url('user/onboarding/slip'); ?>" target="_blank" rel="noopener">
                            <i class="fa fa-print"></i> <?php echo $summary['complete'] ? 'Print clearance certificate' : 'Print clearance slip'; ?>
                        </a>
                    </div>
                <?php } ?>
            </div>

            <?php if ($msg) { ?><div class="alert alert-<?php echo $e($msg[0]); ?>" role="status"><?php echo $e($msg[1]); ?></div><?php } ?>

            <?php if (!$units) { ?>
                <div class="ob-card"><div class="ob-body text-muted">No freshers registration units are configured yet.</div></div>
            <?php } else { ?>
                <div class="ob-card">
                    <div class="ob-body">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
                            <div>
                                <b><?php echo (int) $summary['cleared']; ?> of <?php echo (int) $summary['total']; ?> registrations cleared</b>
                                <?php if ($summary['submitted']) { ?> · <span class="text-muted"><?php echo (int) $summary['submitted']; ?> waiting for review</span><?php } ?>
                                <?php if ($summary['returned']) { ?> · <span class="text-danger"><?php echo (int) $summary['returned']; ?> returned for correction</span><?php } ?>
                            </div>
                            <span class="ob-pill <?php echo $summary['complete'] ? 'on' : ($summary['returned'] ? 'off' : ($summary['submitted'] ? 'warn' : '')); ?>">
                                <?php echo $summary['complete'] ? 'All cleared' : $pct . '% complete'; ?>
                            </span>
                        </div>
                        <div class="ob-bar"><i style="width:<?php echo $pct; ?>%"></i></div>
                    </div>
                </div>

                <?php foreach ($units as $i => $u) {
                    $uid = (int) $u['id'];
                    $rec = $records[$uid] ?? null;
                    $st = $rec ? $rec['status'] : 'pending';
                    $d = $rec ? $rec['data'] : array();
                    $locked = $st === 'cleared';
                ?>
                    <div class="ob-card">
                        <div class="ob-card-head">
                            <div>
                                <h3><?php echo ($i + 1) . '. ' . $e($u['name']); ?></h3>
                                <?php if ($u['description'] !== '') { ?><div class="text-muted" style="font-size:12.5px"><?php echo $e($u['description']); ?></div><?php } ?>
                            </div>
                            <span class="ob-pill <?php echo $pill[$st] ?? ''; ?>"><?php echo $e($statuses[$st] ?? $st); ?></span>
                        </div>
                        <div class="ob-body">
                            <?php if ($st === 'returned' && !empty($rec['staff_note'])) { ?>
                                <div class="alert alert-danger" style="margin-bottom:12px">
                                    <b>Returned for correction:</b> <?php echo $e($rec['staff_note']); ?>
                                </div>
                            <?php } elseif ($st === 'cleared') { ?>
                                <div class="alert alert-success" style="margin-bottom:10px">
                                    <b>Cleared</b>
                                    <?php if (!empty($rec['staff_ref'])) { ?> · Ref: <b><?php echo $e($rec['staff_ref']); ?></b><?php } ?>
                                    <?php if (!empty($rec['reviewed_at'])) { ?> · <?php echo $e(date('j M Y', strtotime($rec['reviewed_at']))); ?><?php } ?>
                                    <?php if (!empty($rec['staff_note'])) { ?><div style="margin-top:4px"><?php echo $e($rec['staff_note']); ?></div><?php } ?>
                                </div>
                            <?php } elseif ($st === 'submitted') { ?>
                                <div class="alert alert-info" style="margin-bottom:12px">
                                    Submitted on <?php echo $e(date('j M Y, g:ia', strtotime($rec['submitted_at']))); ?> — awaiting review. You can update your submission below while it is pending.
                                </div>
                            <?php } ?>

                            <?php if ($locked || !$can) { ?>
                                <?php if ($d || !empty($rec['attachment'])) { ?>
                                    <div class="ob-kv">
                                        <?php if ($u['kind'] === 'medical') { ?>
                                            <div><b>Blood group</b><?php echo $e($d['blood_group'] ?? '—'); ?></div>
                                            <div><b>Genotype</b><?php echo $e($d['genotype'] ?? '—'); ?></div>
                                            <div><b>Emergency contact</b><?php echo $e(trim(($d['emergency_name'] ?? '') . (!empty($d['emergency_phone']) ? ' (' . $d['emergency_phone'] . ')' : '')) ?: '—'); ?></div>
                                            <?php if (!empty($d['allergies'])) { ?><div><b>Allergies</b><?php echo $e($d['allergies']); ?></div><?php } ?>
                                            <?php if (!empty($d['conditions'])) { ?><div><b>Conditions</b><?php echo $e($d['conditions']); ?></div><?php } ?>
                                        <?php } else { ?>
                                            <?php if (!empty($d['ref_no'])) { ?><div><b>Reference / Receipt No.</b><?php echo $e($d['ref_no']); ?></div><?php } ?>
                                        <?php } ?>
                                        <?php if (!empty($d['student_note'])) { ?><div><b>Note</b><?php echo $e($d['student_note']); ?></div><?php } ?>
                                        <?php if (!empty($rec['attachment'])) { ?>
                                            <div><b>Document</b> <a href="<?php echo site_url('user/onboarding/download/' . (int) $rec['id']); ?>"><i class="fa fa-download"></i> Download</a></div>
                                        <?php } ?>
                                    </div>
                                <?php } elseif (!$can) { ?>
                                    <p class="text-muted" style="margin:0">No submission yet.</p>
                                <?php } ?>
                            <?php } else { ?>
                                <?php echo form_open_multipart('user/onboarding/submit/' . $uid); ?>
                                    <?php if ($u['kind'] === 'medical') { ?>
                                        <div class="row">
                                            <div class="col-sm-3 col-xs-6 form-group">
                                                <label for="bg_<?php echo $uid; ?>">Blood group</label>
                                                <select id="bg_<?php echo $uid; ?>" name="blood_group" class="form-control" required>
                                                    <option value="">Choose…</option>
                                                    <?php $curBg = $d['blood_group'] ?? ($student['blood_group'] ?? '');
                                                    foreach ($blood_groups as $bg) { ?><option value="<?php echo $e($bg); ?>"<?php echo $curBg === $bg ? ' selected' : ''; ?>><?php echo $e($bg); ?></option><?php } ?>
                                                </select>
                                            </div>
                                            <div class="col-sm-3 col-xs-6 form-group">
                                                <label for="gt_<?php echo $uid; ?>">Genotype</label>
                                                <select id="gt_<?php echo $uid; ?>" name="genotype" class="form-control" required>
                                                    <option value="">Choose…</option>
                                                    <?php $curGt = $d['genotype'] ?? '';
                                                    foreach ($genotypes as $gt) { ?><option value="<?php echo $e($gt); ?>"<?php echo $curGt === $gt ? ' selected' : ''; ?>><?php echo $e($gt); ?></option><?php } ?>
                                                </select>
                                            </div>
                                            <div class="col-sm-3 form-group">
                                                <label for="en_<?php echo $uid; ?>">Emergency contact</label>
                                                <input id="en_<?php echo $uid; ?>" name="emergency_name" class="form-control" required maxlength="120" value="<?php echo $e($d['emergency_name'] ?? ''); ?>" placeholder="Parent / guardian name">
                                            </div>
                                            <div class="col-sm-3 form-group">
                                                <label for="ep_<?php echo $uid; ?>">Emergency phone</label>
                                                <input id="ep_<?php echo $uid; ?>" name="emergency_phone" class="form-control" required maxlength="30" value="<?php echo $e($d['emergency_phone'] ?? ''); ?>" placeholder="080...">
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-sm-6 form-group">
                                                <label for="al_<?php echo $uid; ?>">Allergies (if any)</label>
                                                <input id="al_<?php echo $uid; ?>" name="allergies" class="form-control" maxlength="255" value="<?php echo $e($d['allergies'] ?? ''); ?>" placeholder="e.g. Penicillin, none">
                                            </div>
                                            <div class="col-sm-6 form-group">
                                                <label for="co_<?php echo $uid; ?>">Chronic conditions / medications</label>
                                                <input id="co_<?php echo $uid; ?>" name="conditions" class="form-control" maxlength="255" value="<?php echo $e($d['conditions'] ?? ''); ?>" placeholder="e.g. Asthma, none">
                                            </div>
                                        </div>
                                    <?php } else { ?>
                                        <div class="row">
                                            <div class="col-sm-5 form-group">
                                                <label for="ref_<?php echo $uid; ?>">Reference / receipt number</label>
                                                <input id="ref_<?php echo $uid; ?>" name="ref_no" class="form-control" maxlength="80" value="<?php echo $e($d['ref_no'] ?? ''); ?>" placeholder="Receipt, teller or verification ref">
                                            </div>
                                            <div class="col-sm-7 form-group">
                                                <label for="nt_<?php echo $uid; ?>">Details / note</label>
                                                <input id="nt_<?php echo $uid; ?>" name="student_note" class="form-control" maxlength="500" value="<?php echo $e($d['student_note'] ?? ''); ?>" placeholder="Any additional details for this unit">
                                            </div>
                                        </div>
                                    <?php } ?>
                                    <div class="row" style="align-items:flex-end">
                                        <div class="col-sm-8 form-group">
                                            <label for="fl_<?php echo $uid; ?>">
                                                Supporting document <?php echo $u['requires_upload'] && empty($rec['attachment']) ? '(required)' : '(optional)'; ?>
                                            </label>
                                            <input id="fl_<?php echo $uid; ?>" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                            <span class="help-block" style="margin:4px 0 0">PDF, JPG, PNG or Word (max <?php echo Tx_onboarding::MAX_MB; ?> MB; combine multiple pages into one PDF if needed).</span>
                                            <?php if (!empty($rec['attachment'])) { ?>
                                                <span class="help-block" style="margin:4px 0 0">Current file: <a href="<?php echo site_url('user/onboarding/download/' . (int) $rec['id']); ?>"><i class="fa fa-download"></i> Download</a> (upload another to replace)</span>
                                            <?php } ?>
                                        </div>
                                        <div class="col-sm-4 form-group text-right">
                                            <button class="btn btn-primary"><i class="fa fa-send"></i> <?php echo $st === 'pending' ? 'Submit' : 'Update submission'; ?></button>
                                        </div>
                                    </div>
                                <?php echo form_close(); ?>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            <?php } ?>
        </div>
    </section>
</div>
