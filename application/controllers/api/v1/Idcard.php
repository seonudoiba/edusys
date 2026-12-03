<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';

/**
 * The student's ID card for the app to draw (students and parents): the school's design (Certificate >
 * Student ID Card), as My ID Card shows it (views/idcard/_card.php), and the code QR Code Attendance scans.
 *
 *   GET api/v1/idcard[?student_id=][&design=]
 *     -> design {id, title, vertical, color, logo, background, signature}, designs [id, title],
 *        school {name, address}, session, student {name, photo, admission_no}, rows [[label, value]],
 *        code {type: qrcode|barcode, value}  (null when the design shows no code)
 *     404 no_design when the school has none yet. Printing or saving a PDF: api/v1/webpass {to: "idcard"}.
 */
class Idcard extends Api_Controller
{
    public function index()
    {
        $this->need_user(array('student', 'parent'));
        $student = $this->student();
        if (!$student) {
            $this->fail(404, 'no_student', 'No student is linked to this account for the current session.');
        }
        $designs = $this->db->where('status', 1)->order_by('id', 'desc')->get('id_card')->result();
        if (!$designs) {
            $this->fail(404, 'no_design', 'The school has not set up an ID card yet. Ask the school office.');
        }
        $want = (int) $this->input('design', 0);
        $card = $designs[0];
        foreach ($designs as $d) {
            if ((int) $d->id === $want) {
                $card = $d;
            }
        }
        $rows = $this->student_model->getStudentsByArray(array($student['id']));
        $s = $rows[0];
        $school = $this->setting_model->getSetting();
        $line = function ($key, $fallback) { return $this->lang->line($key) ?: $fallback; };
        $dob = !empty($s->dob) && $s->dob !== '0000-00-00' ? date($this->customlib->getSchoolDateFormat(), strtotime($s->dob)) : '';
        $fields = array();
        if (!empty($card->enable_admission_no)) { $fields[] = array($line('admission_no', 'Admission No'), (string) $s->admission_no); }
        if (!empty($card->enable_class)) { $fields[] = array($line('class', 'Class'), trim($s->class . ' ' . $s->section)); }
        if (!empty($card->enable_dob) && $dob !== '') { $fields[] = array($line('d_o_b', 'Date of birth'), $dob); }
        if (!empty($card->enable_blood_group) && !empty($s->blood_group)) { $fields[] = array($line('blood_group', 'Blood group'), (string) $s->blood_group); }
        if (!empty($card->enable_fathers_name) && !empty($s->father_name)) { $fields[] = array($line('father_name', 'Father'), (string) $s->father_name); }
        if (!empty($card->enable_mothers_name) && !empty($s->mother_name)) { $fields[] = array($line('mother_name', 'Mother'), (string) $s->mother_name); }
        if (!empty($card->enable_phone) && !empty($s->mobileno)) { $fields[] = array($line('phone', 'Phone'), (string) $s->mobileno); }
        if (!empty($card->enable_address) && !empty($s->current_address)) { $fields[] = array($line('address', 'Address'), (string) $s->current_address); }
        $file = function ($dir, $name) { return $name ? base_url('uploads/student_id_card/' . $dir . '/' . rawurlencode($name)) : null; };
        $this->ok(array(
            'design' => array('id' => (int) $card->id, 'title' => !empty($card->title) && stripos($card->title, 'sample') === false ? $card->title : 'Student Identity Card',
                'vertical' => !empty($card->enable_vertical_card),
                'color' => !empty($card->header_color) && preg_match('/^#[0-9a-f]{3,8}$/i', $card->header_color) ? $card->header_color : '#1e3a8a',
                'logo' => $file('logo', $card->logo), 'background' => $file('background', $card->background), 'signature' => $file('signature', $card->sign_image)),
            'designs' => array_map(function ($d) { return array('id' => (int) $d->id, 'title' => (string) $d->title); }, $designs),
            'school' => array('name' => !empty($card->school_name) ? $card->school_name : $school->name, 'address' => !empty($card->school_address) ? $card->school_address : (string) $school->address),
            'session' => (string) $school->session,
            'student' => array('name' => $student['name'], 'photo' => $student['photo'], 'admission_no' => $student['admission_no']),
            'rows' => $fields,
            'code' => !empty($card->enable_student_barcode)
                ? array('type' => !empty($school->scan_code_type) && $school->scan_code_type === 'barcode' ? 'barcode' : 'qrcode', 'value' => (string) $s->admission_no)
                : null,
        ));
    }
}
