<?php
/* Take a lecture's attendance (tertiary/Lectures::mark): the class list, and scanning ID card QR codes. */
$e = function ($v) { return html_escape((string) $v); };
?>
<?php $this->load->view('tertiary/_style'); ?>
<style>
.lm-scan{display:none;margin-bottom:12px}
.lm-scan.on{display:block}
#lmReader{max-width:420px}
#lmLog{list-style:none;padding:0;margin:8px 0 0;max-height:160px;overflow:auto;font-size:13px}
#lmLog li{padding:3px 0;border-bottom:1px solid #eef1f5}
#lmLog .bad{color:#b91c1c}
.lm-marks label{margin:0 8px 0 0;font-weight:600;font-size:12.5px;white-space:nowrap}
tr.lm-hit{background:#ecfdf5}
</style>
<div class="content-wrapper">
    <section class="content">
        <?php $this->load->view('tertiary/_msg', array('tx_msg' => $tx_msg)); ?>
        <div class="tx-head"><div><h1><i class="fa fa-check-circle-o"></i> <?php echo $e($course['code']); ?>, <?php echo $e(date('l j M Y', strtotime($lecture['held_on']))); ?></h1>
            <p><a href="<?php echo site_url('tertiary/lectures/course/' . (int) $course['id']); ?>"><i class="fa fa-arrow-left"></i> <?php echo $e($course['code']); ?> attendance</a> · <?php echo count($students); ?> students</p></div>
            <?php if ($can_add) { ?><div class="tx-actions"><button type="button" class="btn btn-default" id="lmScanBtn"><i class="fa fa-qrcode"></i> Scan ID cards</button></div><?php } ?></div>
        <?php if ($can_add) { ?>
        <div class="tx-card lm-scan" id="lmScan"><div class="tx-card-body">
            <div id="lmReader"></div>
            <p class="tx-muted" style="margin:6px 0 0">Hold each student's ID card QR code to the camera: they are marked present at once. Or type a matric number:</p>
            <form id="lmType" style="display:flex;gap:6px;max-width:420px;margin-top:6px"><input class="form-control" id="lmCode" placeholder="Matric number" aria-label="Matric number"><button class="btn btn-default">Mark present</button></form>
            <ul id="lmLog"></ul>
        </div></div>
        <?php } ?>
        <?php echo form_open('tertiary/lectures/save/' . (int) $lecture['id'], array('id' => 'lmForm')); ?>
            <div class="tx-card">
                <div class="tx-card-head"><div class="form-inline" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center"><label for="lmTopic" style="margin:0">Topic</label><input id="lmTopic" name="topic" class="form-control" maxlength="255" style="min-width:260px" value="<?php echo $e($lecture['topic']); ?>"<?php echo $can_add ? '' : ' disabled'; ?>></div>
                    <?php if ($can_add) { ?><div><button type="button" class="btn btn-default btn-xs" data-all="present">All present</button> <button type="button" class="btn btn-default btn-xs" data-all="absent">All absent</button></div><?php } ?></div>
                <table class="table tx-table"><thead><tr><th>#</th><th><?php echo $e(Institution::term('matric_no')); ?></th><th>Student</th><th>Mark</th></tr></thead><tbody>
                <?php foreach ($students as $i => $s) { $m = $marks[(int) $s['id']] ?? null; $cur = $m ? $m['status'] : 'absent'; // not marked yet: absent until scanned or ticked ?>
                    <tr data-student="<?php echo (int) $s['id']; ?>"><td><?php echo $i + 1; ?></td><td><span class="tx-code"><?php echo $e($s['admission_no']); ?></span></td><td><?php echo $e(strtoupper($s['lastname']) . ', ' . trim($s['firstname'] . ' ' . $s['middlename'])); ?><?php echo $m && $m['method'] === 'qr' ? ' <i class="fa fa-qrcode tx-muted" title="Scanned"></i>' : ''; ?></td>
                        <td class="lm-marks"><?php foreach (Tx_timetable::MARKS as $k => $label) { ?><label><input type="radio" name="mark[<?php echo (int) $s['id']; ?>]" value="<?php echo $e($k); ?>"<?php echo $cur === $k ? ' checked' : ''; ?><?php echo $can_add ? '' : ' disabled'; ?>> <?php echo $e($label); ?></label><?php } ?></td></tr>
                <?php } ?>
                </tbody></table>
            </div>
            <?php if ($can_add) { ?><p style="margin-top:10px"><button class="btn btn-primary"><i class="fa fa-save"></i> Save attendance</button></p><?php } ?>
        <?php echo form_close(); ?>
        <?php if ($can_add) { echo form_open('tertiary/lectures/delete/' . (int) $lecture['id'], array('onsubmit' => "return confirm('Remove this lecture and its attendance?')")); ?><button class="btn btn-link" style="color:#b91c1c;padding:0">Remove this lecture</button><?php echo form_close(); } ?>
    </section>
</div>
<?php if ($can_add) { ?>
<script src="<?php echo base_url('backend/qrattendance/html5-qrcode.min.js'); ?>"></script>
<script>
(function () {
    var url = <?php echo json_encode(site_url('tertiary/lectures/scan/' . (int) $lecture['id'])); ?>;
    var csrfName = <?php echo json_encode($this->security->get_csrf_token_name()); ?>, csrf = <?php echo json_encode($this->security->get_csrf_hash()); ?>;
    var log = document.getElementById('lmLog'), busy = {}, scanner = null;
    document.querySelectorAll('[data-all]').forEach(function (b) {
        b.addEventListener('click', function () { document.querySelectorAll('input[type=radio][value="' + b.dataset.all + '"]').forEach(function (r) { r.checked = true; }); });
    });
    function note(text, bad) { var li = document.createElement('li'); li.textContent = text; if (bad) { li.className = 'bad'; } log.insertBefore(li, log.firstChild); }
    function send(code) {
        code = String(code || '').trim();
        if (!code || busy[code]) { return; }
        busy[code] = true; setTimeout(function () { delete busy[code]; }, 4000);
        var body = new URLSearchParams(); body.append('code', code); body.append(csrfName, csrf);
        fetch(url, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (d) {
            if (d.csrf) { csrf = d.csrf; document.querySelectorAll('input[name="' + csrfName + '"]').forEach(function (i) { i.value = d.csrf; }); }
            note(d.msg, !d.ok);
            if (d.ok) {
                var row = document.querySelector('tr[data-student="' + d.student_id + '"]');
                if (row) { var r = row.querySelector('input[value=present]'); if (r) { r.checked = true; } row.classList.add('lm-hit'); }
            }
        }).catch(function () { note('Could not reach the server: try again.', true); });
    }
    document.getElementById('lmType').addEventListener('submit', function (ev) { ev.preventDefault(); var i = document.getElementById('lmCode'); send(i.value); i.value = ''; i.focus(); });
    document.getElementById('lmScanBtn').addEventListener('click', function () {
        var box = document.getElementById('lmScan');
        box.classList.toggle('on');
        if (!box.classList.contains('on')) { if (scanner) { scanner.stop().catch(function () {}); } return; }
        if (typeof Html5Qrcode === 'undefined') { note('The scanner did not load: type matric numbers instead.', true); return; }
        scanner = scanner || new Html5Qrcode('lmReader', { formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE, Html5QrcodeSupportedFormats.CODE_128], experimentalFeatures: { useBarCodeDetectorIfSupported: true }, verbose: false });
        scanner.start({ facingMode: 'environment' }, { fps: 15, qrbox: { width: 240, height: 240 } }, send, function () {}).catch(function (err) { note('Camera not available (' + err + '): type matric numbers instead.', true); });
    });
}());
</script>
<?php } ?>
