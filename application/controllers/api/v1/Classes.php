<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';

/**
 * The K-12 teacher in the app (MOBILE_APP_PLAN.md section 3): today's periods, taking a class's attendance,
 * scanning ID cards, a text message to a class. Staff only, with the website's permissions:
 *
 *   GET  api/v1/classes
 *        -> date, day, mode (day|period: the school's attendance setting), can {attendance, scan, message, sms},
 *           periods: today's timetable for this teacher [time_from, time_to, class, section, subject, room],
 *           classes: the classes they may take attendance for [class_id, class, section_id, section, mine,
 *           class_teacher, students, marked (today)], qr_types: the attendance types for scanning (when can.scan)
 *   GET  api/v1/classes/students?class_id=&section_id=[&date=YYYY-MM-DD]
 *        -> the class register for the day: types (the school's active attendance types, with kind:
 *           present|absent|late|excused|half|holiday|other), students [student_session_id, name, admission_no,
 *           roll_no, photo, type_id (null: not marked), remark], marked, holiday
 *   POST api/v1/classes/attendance {class_id, section_id, date, holiday?, marks: [{student_session_id, type_id, remark?}]}
 *        saves the register as the website's Student Attendance does (insert or update per student and day);
 *        students newly marked absent get the school's absent alert. Sent again unchanged (the app's offline
 *        queue), it changes nothing.
 *   POST api/v1/classes/scan {code[, type_id]}
 *        an ID card's QR or barcode (the admission number), as QR Code Attendance: without type_id, who it is
 *        and whether today is marked; with type_id (one of qr_types), marks today
 *   POST api/v1/classes/message {class_id, section_id, to: parents|students, message, sms?}
 *        a message to the class's parents or students: in the app (inbox and push, App_push) to those who use
 *        it, and with sms also as a text to every number on record through the school's SMS gateway; logged
 *        as the website's class messages -> in_app, recipients (numbers texted), sent
 *
 * Who may take attendance for which class: as the website, every class with the Student Attendance permission;
 * when the school limits teachers to their classes (General Setting: class teacher restriction), a teacher only
 * the classes they are class teacher of.
 */
class Classes extends Api_Controller
{
    private $setting;

    public function __construct()
    {
        parent::__construct();
        $this->need_user(array('staff'));
        $this->setting = $this->db->select('session_id, attendence_type, date_format')->get('sch_settings')->row();
    }

    public function index()
    {
        $this->load->library('Api_teacher');
        $scan = $this->staff_can('qr_code_attendance', 'can_view');
        $this->ok(array(
            'date' => date('Y-m-d'),
            'day' => date('l'),
            'mode' => $this->period_mode() ? 'period' : 'day',
            'can' => array(
                'attendance' => $this->staff_can('student_attendance', 'can_add'),
                'scan' => $scan,
                'message' => $this->staff_can('sms', 'can_view') || $this->staff_can('email', 'can_view'),
                'sms' => $this->staff_can('sms', 'can_view') && $this->sms_ready(),
            ),
            'periods' => $this->api_teacher->periods($this->who['id']),
            'classes' => $this->staff_can('student_attendance', 'can_view') ? $this->api_teacher->classes($this->who['id'], $this->staff_role(), true) : array(),
            'qr_types' => $scan ? array_values(array_filter($this->types()['by_id'], function ($t) { return $t['qr']; })) : array(),
        ));
    }

    public function students()
    {
        $this->need_permission('student_attendance', 'can_view');
        $class = $this->class_section();
        $date = $this->day();
        $types = $this->types();
        $rows = $this->register($class, $date);
        $marked = $holidays = 0;
        foreach ($rows as &$r) {
            if ($r['type_id'] !== null) {
                $marked++;
                $holidays += isset($types['by_id'][$r['type_id']]) && $types['by_id'][$r['type_id']]['kind'] === 'holiday' ? 1 : 0;
            }
            unset($r['attendance_id']);
        }
        unset($r);
        $this->ok(array('class' => $class, 'date' => $date, 'types' => array_values($types['by_id']), 'students' => $rows,
            'marked' => $marked, 'holiday' => $marked > 0 && $holidays === count($rows)));
    }

    public function attendance()
    {
        $this->need_method('POST');
        $this->need_permission('student_attendance', 'can_add');
        if ($this->period_mode()) {
            $this->fail(409, 'period_mode', 'The school takes attendance per period. Use the website for now.');
        }
        $class = $this->class_section();
        $date = $this->day();
        $types = $this->types();
        $holiday = filter_var($this->input('holiday', false), FILTER_VALIDATE_BOOLEAN);
        if ($holiday && !$types['holiday']) {
            $this->fail(400, 'no_holiday_type', 'The school has no Holiday attendance type.');
        }
        $marks = $this->input('marks', array());
        if (!is_array($marks)) {
            $this->fail(400, 'marks', 'Send marks as a list.');
        }
        $register = array();
        foreach ($this->register($class, $date) as $r) {
            $register[$r['student_session_id']] = $r;
        }
        $insert = $update = $absent = array();
        $now = date('Y-m-d H:i:s');
        foreach ($marks as $m) {
            $ss = is_array($m) ? (int) (isset($m['student_session_id']) ? $m['student_session_id'] : 0) : 0;
            if (!isset($register[$ss])) {
                $this->fail(400, 'not_in_class', 'A student in the list is not in this class.');
            }
            $type = $holiday ? $types['holiday'] : (int) (isset($m['type_id']) ? $m['type_id'] : 0);
            if (!isset($types['by_id'][$type])) {
                $this->fail(400, 'type', 'Choose one of the school\'s attendance types.');
            }
            $remark = trim(mb_substr((string) (isset($m['remark']) ? $m['remark'] : ''), 0, 200));
            $was = $register[$ss];
            if ($was['attendance_id']) {
                if ($was['type_id'] !== $type || $was['remark'] !== $remark) {
                    $update[] = array('id' => $was['attendance_id'], 'attendence_type_id' => $type, 'remark' => $remark);
                }
            } else {
                $insert[] = array('student_session_id' => $ss, 'date' => $date, 'attendence_type_id' => $type, 'remark' => $remark,
                    'qrcode_attendance' => 0, 'biometric_attendence' => 0, 'user_agent' => 'EduSYS app', 'created_at' => $now);
                if ($types['by_id'][$type]['kind'] === 'absent') {
                    $absent[] = $ss;
                }
            }
        }
        if (($insert || $update) && !$this->stuattendence_model->add($insert, $update)) {
            $this->fail(500, 'not_saved', 'The attendance could not be saved. Try again.');
        }
        $alerts = 0;
        if ($absent) { // the website's absent alert (mail, SMS, app as the school set it up), only for marks made now
            try {
                $this->config->load('mailsms');
                $this->load->library('mailsmsconf');
                $shown = date($this->setting->date_format ?: 'd/m/Y', strtotime($date));
                $this->mailsmsconf->mailsms('absent_attendence', $absent, $shown);
                $alerts = count($absent);
            } catch (Throwable $e) {
                log_message('error', 'api absent alert: ' . $e->getMessage());
            }
        }
        $this->ok(array('date' => $date, 'added' => count($insert), 'changed' => count($update), 'absent_alerts' => $alerts));
    }

    public function scan()
    {
        $this->need_method('POST');
        $this->need_permission('qr_code_attendance', 'can_view');
        $code = trim((string) $this->input('code', ''));
        if ($code === '' || mb_strlen($code) > 100) {
            $this->fail(400, 'code', 'Scan an ID card.');
        }
        $today = date('Y-m-d');
        $s = $this->db->select('students.id, students.firstname, students.middlename, students.lastname, students.admission_no, students.image, students.gender,
                student_session.id AS student_session_id, classes.class, sections.section, student_attendences.id AS attendance_id, attendence_type.type AS marked_as')
            ->from('students')->join('student_session', 'student_session.student_id = students.id')
            ->join('classes', 'classes.id = student_session.class_id')->join('sections', 'sections.id = student_session.section_id')
            ->join('student_attendences', 'student_attendences.student_session_id = student_session.id AND student_attendences.date = ' . $this->db->escape($today), 'left')
            ->join('attendence_type', 'attendence_type.id = student_attendences.attendence_type_id', 'left')
            ->where('student_session.session_id', (int) $this->setting->session_id)->where('students.is_active', 'yes')
            ->where('students.admission_no', $code)->get()->row_array();
        if (!$s) {
            $this->fail(404, 'unknown_card', 'No student of this session has this card. Try again or check with the office.');
        }
        $types = array();
        foreach ($this->types()['by_id'] as $t) {
            if ($t['qr']) {
                $types[] = $t;
            }
        }
        $student = array(
            'student_session_id' => (int) $s['student_session_id'],
            'name' => $this->name($s),
            'admission_no' => (string) $s['admission_no'],
            'class' => $s['class'],
            'section' => $s['section'],
            'photo' => $this->photo($s),
        );
        $type = (int) $this->input('type_id', 0);
        if (!$type) {
            $this->ok(array('student' => $student, 'marked_as' => $s['marked_as'] !== null ? (string) $s['marked_as'] : null, 'qr_types' => $types));
            return;
        }
        $allowed = array_filter($types, function ($t) use ($type) { return $t['id'] === $type; });
        if (!$allowed) {
            $this->fail(400, 'type', 'Choose one of the attendance types for scanning.');
        }
        $this->load->model('qrattendance/qrsetting_model');
        $done = $this->qrsetting_model->onlineStudentattendence(array(
            'date' => $today, 'student_session_id' => (int) $s['student_session_id'], 'attendence_type_id' => $type, 'qrcode_attendance' => 1,
            'remark' => '', 'created_at' => date('Y-m-d H:i:s'), 'user_agent' => 'EduSYS app',
            'biometric_device_data' => json_encode(array('uid' => '', 'user_id' => '', 't' => '', 'ip' => $this->input->ip_address(), 'serial_number' => '')),
        ));
        if (empty($done['status'])) {
            $this->ok(array('student' => $student, 'saved' => false, 'marked_as' => (string) $s['marked_as'], 'message' => 'Already marked today.'));
            return;
        }
        $marked = array_values($allowed)[0];
        $this->ok(array('student' => $student, 'saved' => true, 'marked_as' => $marked['type']));
    }

    public function message()
    {
        $this->need_method('POST');
        if (!$this->staff_can('sms', 'can_view') && !$this->staff_can('email', 'can_view')) {
            $this->fail(403, 'no_permission', 'Your role does not allow messages. Ask the school\'s admin.');
        }
        $class = $this->class_section();
        $to = (string) $this->input('to', 'parents');
        if (!in_array($to, array('parents', 'students'), true)) {
            $this->fail(400, 'to', 'Send to parents or students.');
        }
        $text = trim(preg_replace('/[ \t]+/', ' ', (string) $this->input('message', '')));
        if ($text === '') {
            $this->fail(400, 'message', 'Write the message.');
        }
        if (mb_strlen($text) > 480) {
            $this->fail(400, 'message', 'Keep the message to 480 characters.');
        }
        $sms = filter_var($this->input('sms', false), FILTER_VALIDATE_BOOLEAN);
        if ($sms && !$this->staff_can('sms', 'can_view')) {
            $this->fail(403, 'no_permission', 'Your role does not allow text messages (SMS).');
        }
        if ($sms && !$this->sms_ready()) {
            $this->fail(409, 'no_sms', 'The school has not set up text messages (SMS).');
        }
        $this->load->library('App_push');
        if (!$sms && !$this->app_push->enabled('message')) {
            $this->fail(409, 'message_off', 'The school has switched off app messages. Send it as a text instead.');
        }
        $rows = $this->db->select('students.id, students.parent_id, students.guardian_phone, students.mobileno')->from('student_session')
            ->join('students', 'students.id = student_session.student_id')
            ->where('student_session.session_id', (int) $this->setting->session_id)->where('student_session.class_id', $class['class_id'])
            ->where('student_session.section_id', $class['section_id'])->where('students.is_active', 'yes')->get()->result_array();
        $staff = $this->db->select('name, surname')->where('id', $this->who['id'])->get('staff')->row();
        $from = $staff ? trim($staff->name . ' ' . $staff->surname) : 'Your teacher';
        $label = $class['class'] . ' ' . $class['section'];

        // in the app, free: the parents (or students) who use it
        $in_app = 0;
        $ref = 'msg:' . $this->who['id'] . ':' . date('YmdHis') . ':' . substr(md5($text), 0, 8);
        if ($to === 'parents') {
            $in_app = $this->app_push->notify('parent', array_column($rows, 'parent_id'), 'message', $ref, $from . ' · ' . $label, $text, null,
                array('class' => $label));
        } elseif ($rows) {
            $users = array_column($this->db->select('id')->where('role', 'student')->where_in('user_id', array_column($rows, 'id'))->get('users')->result_array(), 'id');
            $in_app = $this->app_push->notify('student', $users, 'message', $ref, $from . ' · ' . $label, $text, null, array('class' => $label));
        }

        // as a text, when asked: every number on record
        $phones = $list = array();
        $sent = 0;
        if ($sms) {
            foreach ($rows as $r) {
                $phone = preg_replace('/[^\d+]/', '', (string) ($to === 'parents' ? $r['guardian_phone'] : $r['mobileno']));
                if (strlen($phone) >= 7 && !isset($phones[$phone])) {
                    $phones[$phone] = true;
                    $list[] = array('user_id' => (int) $r['id'], 'email' => '', 'mobileno' => $phone, 'app_key' => '', 'role' => $to === 'parents' ? 'parent' : 'student');
                }
            }
            $this->load->library('smsgateway');
            foreach (array_keys($phones) as $phone) {
                try {
                    if ($this->smsgateway->sendSMS($phone, $text, '', '') !== false) {
                        $sent++;
                    }
                } catch (Throwable $e) {
                    log_message('error', 'api class sms: ' . $e->getMessage());
                }
            }
        }
        if ($in_app === 0 && !$phones) {
            $this->fail(409, $sms ? 'no_numbers' : 'no_app_users',
                $sms ? 'No ' . $to . ' in this class have a phone number on record.' : 'No ' . $to . ' in this class use the app yet. Send it as a text instead.');
        }
        $this->db->insert('messages', array(
            'is_class' => 1, 'is_schedule' => 0, 'sent' => 1,
            'title' => mb_substr('App: ' . $label . ' ' . $to . ' (' . $from . ')', 0, 200),
            'message' => $text, 'send_through' => json_encode($sms ? array('app', 'sms') : array('app')), 'send_mail' => 0, 'send_sms' => $sms ? 1 : 0,
            'schedule_class' => $class['class_id'], 'schedule_section' => json_encode(array((string) $class['section_id'])),
            'user_list' => json_encode($list), 'created_at' => date('Y-m-d H:i:s'),
        ));
        $this->ok(array('to' => $to, 'in_app' => $in_app, 'recipients' => count($phones), 'sent' => $sent));
    }

    // ------------------------------------------------------------------ helpers

    private function period_mode()
    {
        return (string) $this->setting->attendence_type === '1';
    }

    private function sms_ready()
    {
        $this->load->model('smsconfig_model');
        return (bool) $this->smsconfig_model->getActiveSMS();
    }

    /** The class and section asked for, if this person may use it; else 403/404. */
    private function class_section()
    {
        $class_id = (int) $this->input('class_id', 0);
        $section_id = (int) $this->input('section_id', 0);
        $this->load->library('Api_teacher');
        foreach ($this->api_teacher->classes($this->who['id'], $this->staff_role()) as $c) {
            if ($c['class_id'] === $class_id && $c['section_id'] === $section_id) {
                return $c;
            }
        }
        $this->fail(403, 'not_your_class', 'This class is not one you can take attendance for.');
    }

    /** The day asked for (YYYY-MM-DD, today by default), not in the future. */
    private function day()
    {
        $date = (string) $this->input('date', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date) || date('Y-m-d', strtotime($date)) !== $date) {
            $this->fail(400, 'date', 'Give the date as YYYY-MM-DD.');
        }
        if ($date > date('Y-m-d')) {
            $this->fail(400, 'future', 'Attendance cannot be taken for a day still to come.');
        }
        return $date;
    }

    /** The school's active attendance types: by_id [id, type, key, kind, qr], and the holiday type's id. */
    private function types()
    {
        $by_id = array();
        $holiday = 0;
        foreach ($this->db->select('id, type, key_value, for_qr_attendance')->where('is_active', 'yes')->order_by('id')->get('attendence_type')->result_array() as $t) {
            $name = strtolower(trim($t['type']));
            $key = trim(html_entity_decode(strip_tags((string) $t['key_value']), ENT_QUOTES, 'UTF-8'));
            if (strpos($name, 'holiday') !== false) {
                $kind = 'holiday';
            } elseif (strpos($name, 'absent') !== false) {
                $kind = 'absent';
            } elseif (strpos($name, 'excuse') !== false) {
                $kind = 'excused';
            } elseif (strpos($name, 'late') !== false) {
                $kind = 'late';
            } elseif (strpos($name, 'half') !== false) {
                $kind = 'half';
            } elseif (strpos($name, 'present') !== false) {
                $kind = 'present';
            } else {
                $kind = 'other';
            }
            if ($kind === 'holiday' && !$holiday) {
                $holiday = (int) $t['id'];
            }
            $by_id[(int) $t['id']] = array('id' => (int) $t['id'], 'type' => $t['type'], 'key' => $key, 'kind' => $kind, 'qr' => (int) $t['for_qr_attendance'] === 1);
        }
        return array('by_id' => $by_id, 'holiday' => $holiday);
    }

    /** The class's students of the session with their mark for the day. */
    private function register(array $class, $date)
    {
        $rows = $this->db->select('student_session.id AS student_session_id, students.id, students.firstname, students.middlename, students.lastname,
                students.admission_no, students.roll_no, students.image, students.gender, student_attendences.id AS attendance_id,
                student_attendences.attendence_type_id, student_attendences.remark')
            ->from('student_session')->join('students', 'students.id = student_session.student_id')
            ->join('student_attendences', 'student_attendences.student_session_id = student_session.id AND student_attendences.date = ' . $this->db->escape($date), 'left')
            ->where('student_session.session_id', (int) $this->setting->session_id)->where('student_session.class_id', $class['class_id'])
            ->where('student_session.section_id', $class['section_id'])->where('students.is_active', 'yes')
            ->order_by('students.firstname')->order_by('students.lastname')->get()->result_array();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array(
                'student_session_id' => (int) $r['student_session_id'],
                'id' => (int) $r['id'],
                'name' => $this->name($r),
                'admission_no' => (string) $r['admission_no'],
                'roll_no' => (string) $r['roll_no'],
                'photo' => $this->photo($r),
                'attendance_id' => $r['attendance_id'] !== null ? (int) $r['attendance_id'] : 0,
                'type_id' => $r['attendence_type_id'] !== null ? (int) $r['attendence_type_id'] : null,
                'remark' => (string) $r['remark'],
            );
        }
        return $out;
    }

    private function name(array $r)
    {
        return trim(preg_replace('/\s+/', ' ', $r['firstname'] . ' ' . $r['middlename'] . ' ' . $r['lastname']));
    }

    private function photo(array $r)
    {
        $this->load->library('Api_people');
        if (!empty($r['image'])) {
            return $this->api_people->picture($r['image']);
        }
        return null;
    }
}
