<?php
/* Admissions (Screening) (tertiary/Admissions). */
$e = function ($v) { return html_escape((string) $v); };
$pill = array('offered' => 'on', 'accepted' => 'on', 'cleared' => 'on', 'enrolled' => 'on', 'rejected' => 'off', 'declined' => 'off');
$num = function ($v) { return $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); };
?>
<?php $this->load->view('tertiary/_style'); ?>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head">
            <div><h1><i class="fa fa-user-plus"></i> Admissions</h1>
                <p>Applications from the online admission form, ranked by aggregate = UTME × <?php echo $e($settings['adm_utme_weight']); ?> + post-UTME × <?php echo $e($settings['adm_post_weight']); ?>, with the O'Level check.</p></div>
            <div class="tx-actions">
                <a class="btn btn-default" href="<?php echo site_url('tertiary/admissions/caps?session=' . (int) $f['session']); ?>"><i class="fa fa-download"></i> Admission list (CAPS CSV)</a>
                <a class="btn btn-default" href="<?php echo site_url('tertiary/admissions/matriculation?session=' . (int) $f['session']); ?>" target="_blank" rel="noopener"><i class="fa fa-list"></i> Matriculation list</a>
            </div>
        </div>

        <div class="tx-card" style="margin-bottom:16px">
            <div class="tx-card-head"><h3>Programmes: cut-off, places and offers</h3></div>
            <table class="table tx-table">
                <thead><tr><th>Programme</th><th>Applied (1st choice)</th><th>Offered</th><th>Cut-off</th><th>Places</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($programmes as $p) { $st = $stats[(int) $p['id']] ?? array(); ?>
                    <tr><td><b><?php echo $e($p['name']); ?></b></td><td><?php echo array_sum($st); ?></td><td><?php echo (int) ($offered[(int) $p['id']] ?? 0); ?></td>
                        <?php if ($can_edit) { ?>
                            <td colspan="2"><?php echo form_open('tertiary/admissions/programme', array('style' => 'display:flex;gap:4px')); ?><input type="hidden" name="programme_id" value="<?php echo (int) $p['id']; ?>">
                                <input name="cutoff" class="form-control input-sm" style="width:80px" value="<?php echo $e($num($p['admission_cutoff'])); ?>" aria-label="Cut-off">
                                <input name="places" class="form-control input-sm" style="width:80px" value="<?php echo (int) $p['admission_places']; ?>" aria-label="Places"><button class="btn btn-default btn-sm">Save</button><?php echo form_close(); ?></td>
                            <td class="text-right"><div class="tx-row-actions" style="justify-content:flex-end">
                                <?php foreach (array('first' => 'Offer by merit (1st choices)', 'second' => '2nd choices') as $ch => $label) { ?>
                                    <?php echo form_open('tertiary/admissions/offer_merit', array('class' => 'tx-inline', 'onsubmit' => "return confirm('Offer places in " . $e(addslashes($p['name'])) . " to the best applicants above the cut-off (" . $ch . " choices)?')")); ?>
                                        <input type="hidden" name="programme_id" value="<?php echo (int) $p['id']; ?>"><input type="hidden" name="choice" value="<?php echo $ch; ?>">
                                        <button class="btn btn-<?php echo $ch === 'first' ? 'primary' : 'default'; ?> btn-xs"><?php echo $label; ?></button>
                                    <?php echo form_close(); ?>
                                <?php } ?>
                            </div></td>
                        <?php } else { ?><td><?php echo $e($num($p['admission_cutoff'])); ?></td><td><?php echo (int) $p['admission_places'] ?: 'no limit'; ?></td><td></td><?php } ?>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
            <p class="tx-muted tx-pad">Offers by merit go only to applicants with the O'Level requirement and a post-UTME score, at or above the cut-off, best first, until the places (0 = no limit) are filled.</p>
        </div>

        <form method="get" class="tx-filter">
            <select name="session" class="form-control" aria-label="Session"><?php foreach ($sessions as $s) { ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $s['id'] === (int) $f['session'] ? ' selected' : ''; ?>><?php echo $e($s['session']); ?></option><?php } ?></select>
            <select name="programme" class="form-control" aria-label="Programme"><option value="">All programmes</option><?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"<?php echo (int) $p['id'] === $f['programme'] ? ' selected' : ''; ?>><?php echo $e($p['name']); ?></option><?php } ?></select>
            <select name="status" class="form-control" aria-label="Status"><option value="">Any status</option><?php foreach ($statuses as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $k === $f['status'] ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select>
            <input type="search" name="q" class="form-control" placeholder="Name, JAMB or reference no" value="<?php echo $e($f['q']); ?>" aria-label="Search">
            <button class="btn btn-default"><i class="fa fa-filter"></i> Show</button>
        </form>
        <?php if (!$rows) { ?>
            <div class="tx-empty"><i class="fa fa-user-plus"></i><b>No applications <?php echo array_filter(array($f['programme'], $f['status'], $f['q'])) ? 'match' : 'yet'; ?></b><span>Applicants fill in the online admission form on the school's website.</span></div>
        <?php } else { ?>
        <?php echo form_open('tertiary/admissions/scores'); ?>
            <input type="hidden" name="programme" value="<?php echo (int) $f['programme']; ?>"><input type="hidden" name="status" value="<?php echo $e($f['status']); ?>">
            <div class="tx-card">
                <table class="table tx-table">
                    <thead><tr><th>#</th><th>Applicant</th><th>JAMB</th><th>Choices</th><th>UTME</th><th>Post-UTME</th><th>Aggregate</th><th>O'Level</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $i => $r) { ?>
                        <tr><td><?php echo $i + 1; ?></td>
                            <td><a href="<?php echo site_url('tertiary/admissions/view/' . (int) $r['id']); ?>"><b><?php echo $e(strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename'])); ?></b></a><div class="tx-muted"><?php echo $e($r['reference_no']); ?><?php echo $r['entry_mode'] === 'direct_entry' ? ' · direct entry' : ''; ?></div></td>
                            <td><span class="tx-code"><?php echo $e($r['jamb_no']); ?></span></td>
                            <td class="tx-muted"><?php echo $e($r['first_choice'] . ($r['second_choice'] ? ' / ' . $r['second_choice'] : '')); ?></td>
                            <td><?php echo $r['utme_score'] !== null ? (int) $r['utme_score'] : '—'; ?></td>
                            <td><?php if ($can_edit && $r['status'] === 'applied') { ?><input name="score[<?php echo (int) $r['id']; ?>]" class="form-control input-sm" style="width:70px" value="<?php echo $e($num($r['post_utme_score'])); ?>" aria-label="Post-UTME score"><?php } else { echo $e($num($r['post_utme_score'])); } ?></td>
                            <td><b><?php echo $e($num($r['aggregate'])); ?></b></td>
                            <td><span class="tx-pill <?php echo $r['olevel_ok'] ? 'on' : 'off'; ?>" title="<?php echo $e($r['olevel_note']); ?>"><?php echo $r['olevel_ok'] ? 'meets' : 'short'; ?></span></td>
                            <td><span class="tx-pill <?php echo $pill[$r['status']] ?? ''; ?>"><?php echo $e($statuses[$r['status']] ?? $r['status']); ?></span><?php if ($r['offered_programme']) { ?><div class="tx-muted"><?php echo $e($r['offered_programme']); ?></div><?php } ?></td></tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <?php if ($can_edit) { ?><p style="margin-top:8px"><button class="btn btn-primary"><i class="fa fa-save"></i> Save post-UTME scores</button> <span class="tx-muted">Out of 100. Aggregates are worked out as you save.</span></p><?php } ?>
        <?php echo form_close(); ?>
        <?php } ?>

        <?php if ($can_edit) { ?>
        <div class="tx-grid-2" style="margin-top:16px">
            <div class="tx-card"><div class="tx-card-head"><h3><i class="fa fa-upload"></i> Import post-UTME scores</h3></div>
                <?php echo form_open_multipart('tertiary/admissions/import', array('class' => 'tx-card-body')); ?>
                    <input type="file" name="file" accept=".csv,text/csv" required aria-label="CSV file"> <button class="btn btn-default btn-sm" style="margin-top:6px">Import</button>
                    <p class="tx-muted" style="margin:6px 0 0">Columns: <b>JAMB registration number, score</b> (out of 100), e.g. from the screening CBT's results.</p>
                <?php echo form_close(); ?></div>
            <div class="tx-card"><div class="tx-card-head"><h3><i class="fa fa-cog"></i> Admission settings</h3></div>
                <?php echo form_open('tertiary/admissions/settings', array('class' => 'tx-card-body')); ?>
                    <div class="row">
                        <div class="col-sm-4 form-group"><label for="asU">UTME weight</label><input id="asU" name="adm_utme_weight" class="form-control" value="<?php echo $e($settings['adm_utme_weight']); ?>"><span class="help-block">0.125 = UTME ÷ 8</span></div>
                        <div class="col-sm-4 form-group"><label for="asP">Post-UTME weight</label><input id="asP" name="adm_post_weight" class="form-control" value="<?php echo $e($settings['adm_post_weight']); ?>"><span class="help-block">0.5 = ÷ 2</span></div>
                        <div class="col-sm-4 form-group"><label for="asC">O'Level credits</label><input id="asC" name="adm_min_credits" type="number" min="0" max="9" class="form-control" value="<?php echo (int) $settings['adm_min_credits']; ?>"></div>
                    </div>
                    <div class="form-group"><label for="asR">Subjects that need a credit (one per line)</label><textarea id="asR" name="adm_required_subjects" class="form-control" rows="2"><?php echo $e(str_replace('|', "\n", $settings['adm_required_subjects'])); ?></textarea></div>
                    <div class="form-group"><label for="asI">Documents for clearance (one per line)</label><textarea id="asI" name="adm_clearance_items" class="form-control" rows="4"><?php echo $e(str_replace('|', "\n", $settings['adm_clearance_items'])); ?></textarea></div>
                    <div class="form-group" style="max-width:220px"><label for="asF">Acceptance fee (on the letter)</label><input id="asF" name="adm_acceptance_fee" class="form-control" value="<?php echo $e($settings['adm_acceptance_fee']); ?>"></div>
                    <button class="btn btn-primary">Save settings</button>
                <?php echo form_close(); ?></div>
        </div>
        <?php } ?>
    </section>
</div>
