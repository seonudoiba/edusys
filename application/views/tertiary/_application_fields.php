<?php
/*
 * The higher-institution part of the online admission form (themes/modern/pages/admission.php): entry mode,
 * JAMB and UTME, second choice of programme, O'Level results (up to two sittings), direct entry qualification.
 * Read by Tx_admissions::from_post. $n: the section number; $errors: field => message.
 */
$e = function ($v) { return html_escape((string) $v); };
$CI = &get_instance();
$pv = function ($k, $d = '') use ($CI) { $v = $CI->input->post($k); return is_string($v) ? $v : $d; };
$programmes = $CI->db->select('id, name')->where('active', 1)->order_by('name')->get('tx_programmes')->result_array();
$olevel = (array) $CI->input->post('olevel');
$mode = $pv('entry_mode', 'utme');
$err = function ($k) use ($errors, $e) { return isset($errors[$k]) ? '<span class="text-danger">' . $e($errors[$k]) . '</span>' : ''; };
?>
<style>
.tx-adm .row{margin:0 -6px}.tx-adm .row > div{padding:0 6px}
.tx-adm table{width:100%;border-collapse:collapse;margin-top:6px}
.tx-adm td{padding:3px}
.tx-adm .sit{border:1px solid rgba(0,0,0,.1);border-radius:10px;padding:10px;margin-top:10px}
.tx-adm .sit h4{margin:0 0 8px;font-size:15px}
.tx-adm .help{font-size:12.5px;opacity:.75;margin:4px 0 0}
</style>
<section class="st-adm-card tx-adm" data-section="tertiary">
    <h3><span class="st-adm-step"><?php echo (int) $n; ?></span>JAMB and O'Level</h3>
    <div class="row">
        <div class="col-sm-4 form-group"><label for="entry_mode">How you are applying</label>
            <select id="entry_mode" name="entry_mode" class="form-control"><option value="utme"<?php echo $mode !== 'direct_entry' ? ' selected' : ''; ?>>UTME (into the first level)</option><option value="direct_entry"<?php echo $mode === 'direct_entry' ? ' selected' : ''; ?>>Direct entry (with A-Level, ND, NCE…)</option></select></div>
        <div class="col-sm-4 form-group"><label for="jamb_no">JAMB registration number <span class="text-danger">*</span></label>
            <input id="jamb_no" name="jamb_no" class="form-control" maxlength="20" value="<?php echo $e($pv('jamb_no')); ?>" placeholder="e.g. 20261234567AB"><?php echo $err('jamb_no'); ?></div>
        <div class="col-sm-4 form-group"><label for="utme_score">UTME score <span class="tx-utme-req text-danger">*</span></label>
            <input id="utme_score" name="utme_score" class="form-control" inputmode="numeric" maxlength="3" value="<?php echo $e($pv('utme_score')); ?>" placeholder="out of 400"><?php echo $err('utme_score'); ?></div>
    </div>
    <div class="form-group"><label>UTME subjects and scores</label>
        <div class="row">
            <?php for ($i = 0; $i < 4; $i++) { $sub = (array) $CI->input->post('utme_subject'); $sc = (array) $CI->input->post('utme_subject_score'); ?>
                <div class="col-sm-3" style="margin-bottom:6px"><input name="utme_subject[]" class="form-control" list="txSubjects" value="<?php echo $e($sub[$i] ?? ($i === 0 ? 'Use of English' : '')); ?>" aria-label="UTME subject <?php echo $i + 1; ?>">
                    <input name="utme_subject_score[]" class="form-control" inputmode="numeric" maxlength="3" placeholder="score" value="<?php echo $e($sc[$i] ?? ''); ?>" style="margin-top:4px" aria-label="Score"></div>
            <?php } ?>
        </div>
    </div>
    <div class="form-group" style="max-width:520px"><label for="second_choice_id">Second choice of programme (optional)</label>
        <select id="second_choice_id" name="second_choice_id" class="form-control"><option value="">None</option>
            <?php foreach ($programmes as $p) { ?><option value="<?php echo (int) $p['id']; ?>"<?php echo (int) $pv('second_choice_id') === (int) $p['id'] ? ' selected' : ''; ?>><?php echo $e($p['name']); ?></option><?php } ?></select>
        <p class="help">Your first choice is the programme chosen above. If you don't make its cut-off, you may be offered your second choice.</p></div>

    <label>O'Level results <span class="text-danger">*</span></label> <?php echo $err('olevel'); ?>
    <p class="help">At most two sittings. Usually five credits including English Language and Mathematics.</p>
    <?php for ($s = 0; $s < 2; $s++) { $sit = isset($olevel[$s]) && is_array($olevel[$s]) ? $olevel[$s] : array(); ?>
        <div class="sit"><h4><?php echo $s === 0 ? 'First sitting' : 'Second sitting (if any)'; ?></h4>
            <div class="row">
                <div class="col-sm-4"><select name="olevel[<?php echo $s; ?>][exam]" class="form-control" aria-label="Examination"><option value=""><?php echo $s === 0 ? 'Examination…' : 'No second sitting'; ?></option>
                    <?php foreach (Tx_admissions::EXAMS as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo ($sit['exam'] ?? '') === $k ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select></div>
                <div class="col-sm-3"><input name="olevel[<?php echo $s; ?>][year]" class="form-control" inputmode="numeric" maxlength="4" placeholder="Year" value="<?php echo $e($sit['year'] ?? ''); ?>" aria-label="Year"></div>
                <div class="col-sm-5"><input name="olevel[<?php echo $s; ?>][number]" class="form-control" maxlength="30" placeholder="Examination number" value="<?php echo $e($sit['number'] ?? ''); ?>" aria-label="Examination number"></div>
            </div>
            <table><tbody>
                <?php for ($i = 0; $i < 9; $i++) { $subj = $sit['subject'][$i] ?? ($s === 0 ? (array('English Language', 'Mathematics')[$i] ?? '') : ''); ?>
                    <tr><td style="width:70%"><input name="olevel[<?php echo $s; ?>][subject][]" class="form-control input-sm" list="txSubjects" value="<?php echo $e($subj); ?>" placeholder="Subject" aria-label="Subject"></td>
                        <td><select name="olevel[<?php echo $s; ?>][grade][]" class="form-control input-sm" aria-label="Grade"><option value="">Grade</option>
                            <?php foreach (Tx_admissions::GRADES as $g) { ?><option<?php echo ($sit['grade'][$i] ?? '') === $g ? ' selected' : ''; ?>><?php echo $g; ?></option><?php } ?></select></td></tr>
                <?php } ?>
            </tbody></table>
        </div>
    <?php } ?>

    <div class="sit tx-de"<?php echo $mode === 'direct_entry' ? '' : ' hidden'; ?>><h4>Direct entry qualification</h4> <?php echo $err('de'); ?>
        <div class="row">
            <div class="col-sm-3"><select name="de_type" class="form-control" aria-label="Qualification"><?php foreach (Tx_admissions::DE_TYPES as $k => $label) { ?><option value="<?php echo $e($k); ?>"<?php echo $pv('de_type') === $k ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php } ?></select></div>
            <div class="col-sm-4"><input name="de_institution" class="form-control" maxlength="120" placeholder="Institution or examination body" value="<?php echo $e($pv('de_institution')); ?>" aria-label="Institution"></div>
            <div class="col-sm-3"><input name="de_grade" class="form-control" maxlength="60" placeholder="Grade / class (e.g. Upper Credit)" value="<?php echo $e($pv('de_grade')); ?>" aria-label="Grade"></div>
            <div class="col-sm-2"><input name="de_year" class="form-control" inputmode="numeric" maxlength="4" placeholder="Year" value="<?php echo $e($pv('de_year')); ?>" aria-label="Year"></div>
        </div>
    </div>
    <datalist id="txSubjects"><option>Use of English</option><?php foreach (Tx_admissions::SUBJECTS as $s) { ?><option><?php echo $e($s); ?></option><?php } ?></datalist>
</section>
<script>
(function () {
    var m = document.getElementById('entry_mode');
    function show() { var de = m.value === 'direct_entry'; document.querySelector('.tx-de').hidden = !de; document.querySelector('.tx-utme-req').style.display = de ? 'none' : ''; }
    m.addEventListener('change', show); show();
}());
</script>
