<?php
/*
 * One student ID card, from the school's ID card design (id_card row: colours, logo, background,
 * signature, which details to show, vertical or horizontal). Used by the student and parent portal
 * (user/idcard) and by Certificate > Generate ID Card (admin/certificate/generatemultiple).
 *
 * Every size is in em and 1em is 1mm at the normal card size (85.6 x 54 mm): the card is made bigger
 * or smaller by changing its font-size only (see _styles.php), so it prints at an exact size.
 * The QR code (what QR Code Attendance scans: the admission number) is drawn in the browser by
 * backend/js/idcard.js, sharp at any size, at least 17 mm wide on the normal card.
 *
 * $card     id_card row (object)          $student  getStudentsByArray() row (object)
 * $school   sch_settings row (object)     $session  the session's name ('2026-27')
 * $scan     'qrcode' or 'barcode' (General Setting > Miscellaneous)
 * $barcode_url  for 'barcode': the Code 128 picture (Customlib::generatebarcode)
 */
$CI = &get_instance();
$e = function ($v) { return html_escape((string) $v); };
$vertical = !empty($card->enable_vertical_card);
$color = !empty($card->header_color) && preg_match('/^#[0-9a-f]{3,8}$/i', $card->header_color) ? $card->header_color : '#1e3a8a';
$school_name = !empty($card->school_name) ? $card->school_name : (isset($school->name) ? $school->name : '');
$school_addr = !empty($card->school_address) ? $card->school_address : (isset($school->address) ? $school->address : '');
$logo = !empty($card->logo) ? $CI->media_storage->getImageURL('uploads/student_id_card/logo/' . $card->logo) : '';
$bg = !empty($card->background) ? $CI->media_storage->getImageURL('uploads/student_id_card/background/' . $card->background) : '';
$sign = !empty($card->sign_image) ? $CI->media_storage->getImageURL('uploads/student_id_card/signature/' . $card->sign_image) : '';
$name = $CI->customlib->getFullName($student->firstname, $student->middlename, $student->lastname,
    isset($school->middlename) ? $school->middlename : 1, isset($school->lastname) ? $school->lastname : 1);
$photo = !empty($student->image) ? $CI->media_storage->getImageURL($student->image)
    : $CI->media_storage->getImageURL(strtolower((string) $student->gender) === 'female' ? 'uploads/student_images/default_female.jpg' : 'uploads/student_images/default_male.jpg');
$dob = !empty($student->dob) && $student->dob !== '0000-00-00' ? date($CI->customlib->getSchoolDateFormat(), strtotime($student->dob)) : '';
$rows = array();
if (!empty($card->enable_admission_no)) { $rows[] = array($CI->lang->line('admission_no') ?: 'Admission No', $student->admission_no); }
if (!empty($card->enable_class)) { $rows[] = array($CI->lang->line('class') ?: 'Class', trim($student->class . ' ' . $student->section)); }
if (!empty($card->enable_dob) && $dob !== '') { $rows[] = array($CI->lang->line('d_o_b') ?: 'Date of birth', $dob); }
if (!empty($card->enable_blood_group) && !empty($student->blood_group)) { $rows[] = array($CI->lang->line('blood_group') ?: 'Blood group', $student->blood_group); }
if (!empty($card->enable_fathers_name) && !empty($student->father_name)) { $rows[] = array($CI->lang->line('father_name') ?: 'Father', $student->father_name); }
if (!empty($card->enable_mothers_name) && !empty($student->mother_name)) { $rows[] = array($CI->lang->line('mother_name') ?: 'Mother', $student->mother_name); }
if (!empty($card->enable_phone) && !empty($student->mobileno)) { $rows[] = array($CI->lang->line('phone') ?: 'Phone', $student->mobileno); }
if (!empty($card->enable_address) && !empty($student->current_address)) { $rows[] = array($CI->lang->line('address') ?: 'Address', $student->current_address); }
$code = !empty($card->enable_student_barcode) ? (string) $student->admission_no : '';
$scan = isset($scan) && $scan === 'barcode' ? 'barcode' : 'qrcode';
$title = !empty($card->title) && stripos($card->title, 'sample') === false ? $card->title : 'Student Identity Card';
?>
<div class="idc <?php echo $vertical ? 'idc-v' : 'idc-h'; ?>" style="--idc-c: <?php echo $e($color); ?>" data-vertical="<?php echo $vertical ? 1 : 0; ?>">
    <?php if ($bg !== '') { ?><img class="idc-bg" src="<?php echo $e($bg); ?>" alt=""><?php } ?>
    <div class="idc-head">
        <?php if ($logo !== '') { ?><img class="idc-logo" src="<?php echo $e($logo); ?>" alt=""><?php } ?>
        <div class="idc-school">
            <div class="idc-school-name"><?php echo $e($school_name); ?></div>
            <?php if ($school_addr !== '') { ?><div class="idc-school-addr"><?php echo $e($school_addr); ?></div><?php } ?>
        </div>
    </div>
    <div class="idc-ribbon"><?php echo $e($title); ?><?php if (!empty($session)) { ?> &middot; <?php echo $e($session); ?><?php } ?></div>
    <div class="idc-body">
        <div class="idc-photo"><img src="<?php echo $e($photo); ?>" alt=""></div>
        <div class="idc-info">
            <?php if (!empty($card->enable_student_name) || !isset($card->enable_student_name)) { ?><div class="idc-name"><?php echo $e($name); ?></div><?php } ?>
            <table class="idc-rows">
                <?php foreach ($rows as $r) { ?><tr><th><?php echo $e($r[0]); ?></th><td><?php echo $e($r[1]); ?></td></tr><?php } ?>
            </table>
        </div>
        <?php if ($code !== '' && $scan === 'qrcode') { ?>
            <div class="idc-qr">
                <div class="idc-qr-img" data-qr="<?php echo $e($code); ?>" role="img" aria-label="QR code: <?php echo $e($code); ?>"></div>
                <div class="idc-qr-text"><?php echo $e($code); ?></div>
            </div>
        <?php } ?>
    </div>
    <?php if ($code !== '' && $scan === 'barcode' && !empty($barcode_url)) { ?>
        <div class="idc-barcode"><img src="<?php echo $e($barcode_url); ?>" alt="Barcode: <?php echo $e($code); ?>"></div>
    <?php } ?>
    <div class="idc-foot">
        <span class="idc-foot-note">If found, please return to the school</span>
        <span class="idc-sign"><?php if ($sign !== '') { ?><img src="<?php echo $e($sign); ?>" alt=""><?php } ?><b>Principal</b></span>
    </div>
</div>
