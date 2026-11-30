<?php
/*
 * My ID Card (user/Idcard): the card on screen, a size (normal card, half A4, full A4), and Print,
 * PNG, JPEG and PDF. The preview fits the screen; printing and saving use the real size.
 */
$e = function ($v) { return html_escape((string) $v); };
$vertical = $card && !empty($card->enable_vertical_card);
// printed width of the card (mm) for each size
$sizes = $vertical
    ? array('card' => array('Normal ID card (54 × 85.6 mm)', 54), 'half' => array('Large (half an A4 page)', 95), 'a4' => array('Full A4 page', 170))
    : array('card' => array('Normal ID card (85.6 × 54 mm)', 85.6), 'half' => array('Large (half an A4 page)', 140), 'a4' => array('Full A4 page', 190));
$file = 'id-card-' . ($student ? preg_replace('/[^A-Za-z0-9_-]+/', '-', $student->admission_no) : 'student');
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&display=swap">
<?php $this->load->view('idcard/_styles'); ?>
<style>
.idp-wrap{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:20px;align-items:start}
@media (max-width:991px){.idp-wrap{grid-template-columns:minmax(0,1fr)}}
.idp-stage{background:repeating-conic-gradient(#f1f5f9 0 25%,#f8fafc 0 50%) 0 0/24px 24px;border:1px solid #e2e8f0;border-radius:12px;padding:28px 16px;display:flex;justify-content:center;align-items:flex-start;min-height:360px;overflow:hidden}
.idp-scale{transform-origin:top center}
.idp-panel{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:18px}
.idp-panel h4{margin:0 0 12px;font-size:15px;font-weight:700}
.idp-size label{display:flex;gap:10px;align-items:flex-start;padding:9px 10px;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:8px;cursor:pointer;font-weight:500}
.idp-size label:has(input:checked){border-color:#2563eb;background:#eff6ff}
.idp-size small{display:block;color:#64748b;font-weight:400}
.idp-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:14px}
.idp-actions .btn{display:flex;align-items:center;justify-content:center;gap:6px;font-weight:600}
.idp-actions .idp-print{grid-column:span 2}
.idp-note{font-size:12.5px;color:#64748b;margin:12px 0 0}
.idp-status{font-size:13px;margin-top:10px;min-height:18px}
.idp-caption{text-align:center;color:#475569;font-size:13px;margin-top:10px}
.idp-map{display:flex;align-items:center;gap:12px;margin:4px 0 6px;font-size:12.5px;color:#64748b}
.idp-sheet{position:relative;flex:0 0 auto;width:52px;height:74px;border:1px solid #cbd5e1;border-radius:2px;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.08)}
.idp-sheet i{position:absolute;left:50%;top:3.4%;transform:translateX(-50%);background:#2563eb;border-radius:1px;transition:width .2s,height .2s}
#idpPrint{display:none}
@media print{
    @page{size:A4 portrait;margin:10mm}
    body *{visibility:hidden}
    #idpPrint,#idpPrint *{visibility:visible}
    #idpPrint{display:flex;position:absolute;left:0;top:0;width:100%;justify-content:center}
}
</style>
<div class="content-wrapper">
    <section class="content-header">
        <h1><i class="fa fa-id-card-o"></i> <?php echo $is_parent ? 'ID Card' : 'My ID Card'; ?></h1>
    </section>
    <section class="content">
        <?php if (!$student) { ?>
            <div class="alert alert-info">No student record is linked to this account for the current session.</div>
        <?php } elseif (!$card) { ?>
            <div class="alert alert-info">The school has not set up an ID card design yet. Ask the school office.</div>
        <?php } else { ?>
            <div class="idp-wrap">
                <div>
                    <div class="idp-stage" id="idpStage">
                        <div class="idp-scale" id="idpScale">
                            <?php $this->load->view('idcard/_card', array('card' => $card, 'student' => $student, 'school' => $school, 'session' => $session, 'scan' => $scan, 'barcode_url' => $barcode_url)); ?>
                        </div>
                    </div>
                    <div class="idp-caption" id="idpCaption"></div>
                </div>
                <div class="idp-panel">
                    <?php if (count($designs) > 1) { ?>
                        <h4>Design</h4>
                        <form method="get" style="margin-bottom:14px">
                            <select name="design" class="form-control" onchange="this.form.submit()" aria-label="Card design">
                                <?php foreach ($designs as $d) { ?><option value="<?php echo (int) $d->id; ?>"<?php echo (int) $d->id === (int) $card->id ? ' selected' : ''; ?>><?php echo $e($d->title); ?></option><?php } ?>
                            </select>
                        </form>
                    <?php } ?>
                    <h4>Size</h4>
                    <div class="idp-size" role="radiogroup" aria-label="Size">
                        <?php $first = true; foreach ($sizes as $key => $s) { ?>
                            <label><input type="radio" name="idp_size" value="<?php echo $e($key); ?>" data-mm="<?php echo $e($s[1]); ?>"<?php echo $first ? ' checked' : ''; ?>>
                                <span><?php echo $e($s[0]); ?><small><?php echo $key === 'card' ? 'Cut out and keep in a card holder.' : ($key === 'half' ? 'Bigger: easier to scan, still fits a folder.' : 'The biggest: the card fills the width of the page.'); ?></small></span></label>
                        <?php $first = false; } ?>
                    </div>
                    <div class="idp-map"><span class="idp-sheet" aria-hidden="true"><i id="idpSheetCard"></i></span><span id="idpMapText"></span></div>
                    <div class="idp-actions">
                        <button type="button" class="btn btn-primary idp-print" data-act="print"><i class="fa fa-print"></i> Print</button>
                        <button type="button" class="btn btn-default" data-act="png"><i class="fa fa-file-image-o"></i> PNG</button>
                        <button type="button" class="btn btn-default" data-act="jpeg"><i class="fa fa-file-photo-o"></i> JPEG</button>
                        <button type="button" class="btn btn-default" data-act="pdf" style="grid-column:span 2"><i class="fa fa-file-pdf-o"></i> PDF</button>
                    </div>
                    <div class="idp-status" id="idpStatus" role="status" aria-live="polite"></div>
                    <p class="idp-note">Print at <b>100% / actual size</b> (not "fit to page") for the exact size. The QR code is what the school scans for attendance: keep it clean and uncovered.</p>
                </div>
            </div>
            <div id="idpPrint"></div>
        <?php } ?>
    </section>
</div>
<?php if ($student && $card) { ?>
<script src="<?php echo base_url('backend/js/vendor/qrcode-generator.min.js'); ?>"></script>
<script src="<?php echo base_url('backend/js/vendor/html2canvas.min.js'); ?>"></script>
<script src="<?php echo base_url('backend/js/vendor/jspdf.umd.min.js'); ?>"></script>
<script src="<?php echo base_url('backend/js/idcard.js'); ?>?v=<?php echo (int) @filemtime(FCPATH . 'backend/js/idcard.js'); ?>"></script>
<script>
(function () {
    var card = document.querySelector('#idpScale .idc'), stage = document.getElementById('idpStage'), scaleBox = document.getElementById('idpScale');
    var status = document.getElementById('idpStatus'), vertical = card.getAttribute('data-vertical') === '1', baseMm = vertical ? 54 : 85.6;
    var fileName = <?php echo json_encode($file); ?>;
    document.body.appendChild(document.getElementById('idpPrint')); // printed alone, from the top of the page
    function size() { var r = document.querySelector('input[name=idp_size]:checked'); return { key: r.value, mm: parseFloat(r.getAttribute('data-mm')) }; }
    // the preview: big enough to read whatever the size (the printed size is in the caption and on the little A4 sheet)
    function fit() {
        var s = size(), room = Math.min(stage.clientWidth - 32, vertical ? 400 : 640);
        card.style.fontSize = (room / baseMm) + 'px';
        scaleBox.style.transform = 'none';
        scaleBox.style.width = card.offsetWidth + 'px';
        scaleBox.style.height = card.offsetHeight + 'px';
        var hMm = s.mm * (vertical ? 85.6 / 54 : 54 / 85.6);
        document.getElementById('idpCaption').textContent = 'Prints at ' + (Math.round(s.mm * 10) / 10) + ' × ' + (Math.round(hMm * 10) / 10) + ' mm';
        var sheet = document.getElementById('idpSheetCard');
        sheet.style.width = (s.mm / 210 * 100) + '%';
        sheet.style.height = (hMm / 297 * 100) + '%';
        document.getElementById('idpMapText').textContent = s.key === 'card' ? 'The real size of an ID card.' : (s.key === 'half' ? 'About half of an A4 page.' : 'Almost a whole A4 page.');
    }
    document.querySelectorAll('input[name=idp_size]').forEach(function (r) { r.addEventListener('change', fit); });
    window.addEventListener('resize', fit);
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(fit); }
    fit();
    document.querySelectorAll('.idp-actions [data-act]').forEach(function (b) {
        b.addEventListener('click', function () {
            var act = b.getAttribute('data-act'), s = size();
            if (act === 'print') {
                // a copy at the real size (in mm) for the printer
                var box = document.getElementById('idpPrint');
                box.innerHTML = '';
                var copy = card.cloneNode(true);
                copy.style.fontSize = (s.mm / baseMm) + 'mm';
                box.appendChild(copy);
                window.print();
                return;
            }
            status.textContent = 'Preparing your ' + act.toUpperCase() + '…';
            b.disabled = true;
            IdCard.save(card, act, s.mm, s.key === 'card' ? 'card' : 'a4', fileName + (s.key === 'card' ? '' : '-' + s.key)).then(function () {
                status.textContent = 'Saved: check your downloads.';
            }, function () {
                status.textContent = 'The file could not be made. Try again, or use Print.';
            }).then(function () { b.disabled = false; });
        });
    });
}());
</script>
<?php } ?>
