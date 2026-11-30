<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student ID Cards</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&display=swap">
    <?php
    /*
     * Certificate > Generate ID Card: the chosen students' cards at the real size (85.6 x 54 mm), as
     * many as fit on an A4 sheet, to cut out. The card is views/idcard/_card.php, the same as in the
     * student portal (My ID Card); its QR code is drawn sharp and big enough for QR Code Attendance.
     */
    $this->load->view('idcard/_styles');
    ?>
    <style>
        body { margin: 0; font-family: 'Montserrat', Arial, sans-serif; background: #f1f5f9; color: #1e293b; }
        .no-print-bar { position: fixed; top: 0; left: 0; right: 0; height: 50px; background: #0f172a; color: #fff; display: flex; align-items: center; justify-content: space-between; padding: 0 24px; z-index: 10; box-shadow: 0 2px 10px rgba(0, 0, 0, .25); }
        .no-print-bar h3 { margin: 0; font-size: 14px; font-weight: 600; }
        .no-print-bar small { opacity: .75; font-weight: 400; margin-left: 8px; }
        .no-print-bar button { padding: 7px 16px; font: 600 13px inherit; border: 0; border-radius: 5px; cursor: pointer; color: #fff; background: #2563eb; margin-left: 8px; }
        .no-print-bar .btn-close { background: #475569; }
        .cards { padding: 70px 16px 30px; display: flex; flex-wrap: wrap; justify-content: center; gap: 6mm; max-width: 210mm; margin: 0 auto; }
        @page { size: A4 portrait; margin: 8mm; }
        @media print {
            body { background: #fff; }
            .no-print-bar { display: none; }
            .cards { padding: 0; gap: 4mm; justify-content: flex-start; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <h3><?php echo !empty($id_card[0]->title) ? html_escape($id_card[0]->title) : 'Student ID Cards'; ?> (<?php echo count($students); ?>)<small>Print at 100% (actual size), then cut out the cards.</small></h3>
        <div>
            <button type="button" onclick="window.print()">&#128438; Print ID Cards</button>
            <button type="button" class="btn-close" onclick="window.close()">&#10006; Close</button>
        </div>
    </div>
    <div class="cards">
        <?php
        $this->load->library('media_storage');
        $card = $id_card[0];
        $scan = !empty($sch_settingdata->scan_code_type) && $sch_settingdata->scan_code_type === 'barcode' ? 'barcode' : 'qrcode';
        $session_name = isset($sch_setting[0]['current_session']['session']) ? $sch_setting[0]['current_session']['session'] : (isset($sch_settingdata->session) ? $sch_settingdata->session : '');
        foreach ($students as $student) {
            $this->load->view('idcard/_card', array(
                'card' => $card, 'student' => $student, 'school' => $sch_settingdata, 'session' => $session_name, 'scan' => $scan,
                'barcode_url' => !empty($student->barcode) ? $this->media_storage->getImageURL($student->barcode) : '',
            ));
        }
        ?>
    </div>
    <script src="<?php echo base_url('backend/js/vendor/qrcode-generator.min.js'); ?>"></script>
    <script src="<?php echo base_url('backend/js/idcard.js'); ?>?v=<?php echo (int) @filemtime(FCPATH . 'backend/js/idcard.js'); ?>"></script>
    <script>IdCard.drawQr(document); // now, before the page prints</script>
</body>
</html>
