<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';
require_once APPPATH . 'libraries/Institution.php';

/**
 * Lecturers at a higher institution: their courses this semester and lecture attendance, as Lecture Attendance
 * and My Courses on the website (permissions tx_attendance and tx_my_courses; edit on tx_attendance = any course).
 *
 *   GET  api/v1/lectures
 *        -> semester, min_percent, today [slots: day, start, end, course_id, code, title, kind, kind_label, venue,
 *           lecturer], courses [id, code, title, units, role, students, lectures, average, below],
 *           can {attendance, message, sms}
 *   GET  api/v1/lectures/course?course_id=
 *        -> course {id, code, title, units}, students [id, name, matric, programme, level, photo, attended, held,
 *           percent, barred, may_sit], lectures [id, held_on, start, topic, present, by], results {stage, label}
 *   GET  api/v1/lectures/lecture?id=   -> lecture {id, course_id, held_on, start, topic}, marks {student id: status}
 *   POST api/v1/lectures/attendance {course_id, held_on, start?, topic?, lecture_id?, marks: [{student_id,
 *        status: present|late|absent|excused}]}: records the lecture (one per course, date and start: sent again
 *        it updates the same lecture) and the marks -> lecture_id, saved
 *   POST api/v1/lectures/scan {lecture_id | course_id, held_on?, start?; code}: an ID card's matric number marks
 *        the student present (the lecture is recorded if needed) -> student {id, name, matric}, again, lecture_id
 *   POST api/v1/lectures/message {course_id, message, sms?}: to the course's students, in the app and as SMS
 *        when asked -> in_app, recipients, sent
 *
 * Primary and secondary schools: 404 not_here.
 */
class Lectures extends Api_Controller
{
    private $sem;

    public function __construct()
    {
        parent::__construct();
        $this->need_user(array('staff'));
        if (!Institution::is_tertiary()) {
            $this->fail(404, 'not_here', 'Lectures are for universities, polytechnics and colleges.');
        }
        $this->load->library('Api_campus');
        $this->sem = $this->api_campus->semester();
    }

    public function index()
    {
        if (!$this->staff_can('tx_attendance') && !$this->staff_can('tx_my_courses')) {
            $this->fail(403, 'no_permission', 'Your role does not include lectures. Ask the school\'s admin.');
        }
        $sem = $this->sem;
        $this->ok(array(
            'semester' => Api_campus::semester_out($sem),
            'min_percent' => $this->api_campus->min_percent(),
            'today' => $sem ? $this->api_campus->lecturer_today($this->who['id'], $sem) : array(),
            'courses' => $sem ? $this->api_campus->lecturer_courses($this->who['id'], $sem) : array(),
            'can' => array('attendance' => $this->staff_can('tx_attendance', 'can_add'),
                'message' => $this->staff_can('tx_attendance') || $this->staff_can('tx_my_courses'),
                'sms' => $this->staff_can('sms', 'can_view') && $this->sms_ready()),
        ));
    }

    public function course()
    {
        $course = $this->allowed_course((int) $this->input('course_id', 0), 'tx_my_courses');
        $sem = $this->sem;
        $students = $this->tx_timetable->class_students((int) $course['id'], (int) $sem['id']);
        $att = $this->tx_timetable->attendance((int) $course['id'], (int) $sem['id'], array_map('intval', array_column($students, 'id')));
        $out_students = array();
        $this->load->library('Api_people');
        foreach ($students as $s) {
            $a = $att[(int) $s['id']];
            $out_students[] = array('id' => (int) $s['id'], 'name' => Api_campus::student_name($s), 'matric' => (string) $s['admission_no'],
                'programme' => (string) $s['programme'], 'level' => (string) $s['level'], 'registration' => (string) $s['status'],
                'photo' => $this->api_people->picture((string) $s['image'], strtolower((string) $s['gender']) === 'female' ? 'uploads/student_images/default_female.jpg' : 'uploads/student_images/default_male.jpg'),
                'attended' => (int) $a['attended'], 'held' => (int) $a['counted'], 'percent' => $a['percent'], 'barred' => (bool) $a['barred'],
                'may_sit' => $this->tx_timetable->may_sit($a));
        }
        $lectures = $this->db->select('l.id, l.held_on, l.start_time, l.topic, s.name, s.surname')->from('tx_lectures l')->join('staff s', 's.id = l.staff_id', 'left')
            ->where(array('l.course_id' => (int) $course['id'], 'l.semester_id' => (int) $sem['id']))->order_by('l.held_on', 'desc')->order_by('l.start_time', 'desc')
            ->get()->result_array();
        $present = array();
        if ($lectures) {
            foreach ($this->db->select('lecture_id, COUNT(*) AS n')->where_in('lecture_id', array_map('intval', array_column($lectures, 'id')))
                ->where_in('status', array('present', 'late'))->group_by('lecture_id')->get('tx_lecture_attendance')->result_array() as $p) {
                $present[(int) $p['lecture_id']] = (int) $p['n'];
            }
        }
        $stage = $this->db->select('stage')->where(array('course_id' => (int) $course['id'], 'semester_id' => (int) $sem['id']))->get('tx_course_results')->row('stage');
        $this->load->library('Tertiary_results');
        $this->ok(array(
            'course' => array('id' => (int) $course['id'], 'code' => (string) $course['code'], 'title' => (string) $course['title'], 'units' => (int) $course['credit_units']),
            'min_percent' => $this->api_campus->min_percent(),
            'students' => $out_students,
            'lectures' => array_map(function ($l) use ($present) {
                return array('id' => (int) $l['id'], 'held_on' => $l['held_on'], 'start' => $l['start_time'] ? substr($l['start_time'], 0, 5) : null,
                    'topic' => (string) $l['topic'], 'present' => $present[(int) $l['id']] ?? 0, 'by' => trim($l['name'] . ' ' . $l['surname']));
            }, $lectures),
            'results' => array('stage' => $stage ?: 'none', 'label' => $stage ? (Tertiary_results::STAGES[$stage] ?? $stage) : 'No scores entered yet'),
        ));
    }

    public function lecture()
    {
        list($lecture) = $this->lecture_row((int) $this->input('id', 0), 'can_view');
        $marks = array();
        foreach ($this->db->select('student_id, status')->where('lecture_id', (int) $lecture['id'])->get('tx_lecture_attendance')->result_array() as $m) {
            $marks[(string) $m['student_id']] = $m['status'];
        }
        $this->ok(array('lecture' => $this->lecture_out($lecture), 'marks' => (object) $marks));
    }

    public function attendance()
    {
        $this->need_method('POST');
        $this->need_permission('tx_attendance', 'can_add');
        $lecture_id = (int) $this->input('lecture_id', 0);
        $lecture = null;
        if ($lecture_id) {
            list($lecture, $course) = $this->lecture_row($lecture_id, 'can_add');
            $semester_id = (int) $lecture['semester_id'];
        } else {
            $course = $this->allowed_course((int) $this->input('course_id', 0), 'tx_attendance');
            $semester_id = (int) $this->sem['id'];
        }
        // every mark is checked before anything is written
        $allowed = array_flip(array_map('intval', array_column($this->tx_timetable->class_students((int) $course['id'], $semester_id), 'id')));
        $marks = (array) $this->input('marks', array());
        foreach ($marks as $m) {
            if (!isset($allowed[(int) ($m['student_id'] ?? 0)])) {
                $this->fail(400, 'student', 'A student in the list is not registered for ' . $course['code'] . '.');
            }
            if (!isset(Tx_timetable::MARKS[$m['status'] ?? ''])) {
                $this->fail(400, 'status', 'Mark each student present, late, absent or excused.');
            }
        }
        if (!$lecture) {
            $lecture = $this->find_or_create_lecture($course);
        }
        foreach ($marks as $m) {
            $this->put((int) $lecture['id'], (int) $m['student_id'], (string) $m['status'], 'app');
        }
        $topic = trim(mb_substr((string) $this->input('topic', ''), 0, 255));
        if ($topic !== '') {
            $this->db->where('id', (int) $lecture['id'])->update('tx_lectures', array('topic' => $topic));
        }
        $this->ok(array('lecture_id' => (int) $lecture['id'], 'saved' => count($marks)));
    }

    public function scan()
    {
        $this->need_method('POST');
        $this->need_permission('tx_attendance', 'can_add');
        $code = trim((string) $this->input('code', ''));
        if ($code === '') {
            $this->fail(400, 'code', 'Scan a card or type a matric number.');
        }
        if ((int) $this->input('lecture_id', 0)) {
            list($lecture, $course) = $this->lecture_row((int) $this->input('lecture_id', 0), 'can_add');
        } else {
            $course = $this->allowed_course((int) $this->input('course_id', 0), 'tx_attendance');
            $lecture = $this->find_or_create_lecture($course);
        }
        $student = null;
        foreach ($this->tx_timetable->class_students((int) $course['id'], (int) $lecture['semester_id']) as $s) {
            if (strcasecmp($s['admission_no'], $code) === 0) {
                $student = $s;
                break;
            }
        }
        if (!$student) {
            $known = $this->db->where('admission_no', $code)->count_all_results('students');
            $this->fail(404, $known ? 'not_registered' : 'unknown_card', $known ? $code . ' is not registered for ' . $course['code'] . '.' : 'Unknown card: ' . $code . '.');
        }
        $had = $this->db->select('status')->where(array('lecture_id' => (int) $lecture['id'], 'student_id' => (int) $student['id']))->get('tx_lecture_attendance')->row('status');
        if ($had !== 'present') {
            $this->put((int) $lecture['id'], (int) $student['id'], 'present', 'qr');
        }
        $this->ok(array('student' => array('id' => (int) $student['id'], 'name' => Api_campus::student_name($student), 'matric' => (string) $student['admission_no']),
            'again' => $had === 'present', 'lecture_id' => (int) $lecture['id']));
    }

    public function message()
    {
        $this->need_method('POST');
        $course = $this->allowed_course((int) $this->input('course_id', 0), 'tx_my_courses');
        $text = trim(preg_replace('/[ \t]+/', ' ', (string) $this->input('message', '')));
        if ($text === '') {
            $this->fail(400, 'message', 'Write the message.');
        }
        if (mb_strlen($text) > 480) {
            $this->fail(400, 'message', 'Keep the message to 480 characters.');
        }
        $sms = filter_var($this->input('sms', false), FILTER_VALIDATE_BOOLEAN);
        if ($sms && (!$this->staff_can('sms', 'can_view') || !$this->sms_ready())) {
            $this->fail(409, 'no_sms', 'Text messages (SMS) are not available to you.');
        }
        $this->load->library('App_push');
        if (!$sms && !$this->app_push->enabled('message')) {
            $this->fail(409, 'message_off', 'The school has switched off app messages. Send it as a text instead.');
        }
        $students = $this->tx_timetable->class_students((int) $course['id'], (int) $this->sem['id']);
        $ids = array_map('intval', array_column($students, 'id'));
        $staff = $this->db->select('name, surname')->where('id', $this->who['id'])->get('staff')->row();
        $from = $staff ? trim($staff->name . ' ' . $staff->surname) : 'Your lecturer';
        $in_app = 0;
        if ($ids) {
            $users = array_column($this->db->select('id')->where('role', 'student')->where_in('user_id', $ids)->get('users')->result_array(), 'id');
            $in_app = $this->app_push->notify('student', $users, 'message', 'msg:' . $this->who['id'] . ':' . date('YmdHis') . ':' . substr(md5($text), 0, 8),
                $from . ' · ' . $course['code'], $text, null, array('course' => $course['code']));
        }
        $phones = array();
        $sent = 0;
        if ($sms && $ids) {
            foreach ($this->db->select('mobileno')->where_in('id', $ids)->get('students')->result_array() as $r) {
                $p = preg_replace('/[^\d+]/', '', (string) $r['mobileno']);
                if (strlen($p) >= 7) {
                    $phones[$p] = true;
                }
            }
            $this->load->library('smsgateway');
            foreach (array_keys($phones) as $p) {
                try {
                    if ($this->smsgateway->sendSMS($p, $text, '', '') !== false) {
                        $sent++;
                    }
                } catch (Throwable $e) {
                    log_message('error', 'api course sms: ' . $e->getMessage());
                }
            }
        }
        if ($in_app === 0 && !$phones) {
            $this->fail(409, $sms ? 'no_numbers' : 'no_app_users', $sms ? 'No students of ' . $course['code'] . ' have a phone number on record.'
                : 'No students of ' . $course['code'] . ' use the app yet. Send it as a text instead.');
        }
        $this->ok(array('in_app' => $in_app, 'recipients' => count($phones), 'sent' => $sent));
    }

    // ------------------------------------------------------------------ helpers

    /** The lecture of this course on held_on (today by default) at start (or none): found, or recorded now. */
    private function find_or_create_lecture(array $course)
    {
        $date = (string) $this->input('held_on', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d')) {
            $this->fail(400, 'held_on', 'Give the date of the lecture: today or earlier.');
        }
        $start = (string) $this->input('start', '');
        $start = preg_match('/^([01]\d|2[0-3]):[0-5]\d/', $start) ? substr($start, 0, 5) . ':00' : null;
        $key = array('semester_id' => (int) $this->sem['id'], 'course_id' => (int) $course['id'], 'held_on' => $date);
        $this->db->where($key);
        $start === null ? $this->db->where('start_time IS NULL', null, false) : $this->db->where('start_time', $start);
        $lecture = $this->db->get('tx_lectures')->row_array();
        if (!$lecture) {
            $this->db->insert('tx_lectures', $key + array('start_time' => $start, 'topic' => null, 'staff_id' => (int) $this->who['id'], 'created_at' => date('Y-m-d H:i:s')));
            $lecture = $this->db->where('id', (int) $this->db->insert_id())->get('tx_lectures')->row_array();
        }
        return $lecture;
    }

    private function need_semester()
    {
        if (!$this->sem) {
            $this->fail(409, 'no_semester', 'The school has not set the current semester.');
        }
    }

    /** The course, when this lecturer may see it: allocated this semester, or edit rights on attendance. */
    private function allowed_course($course_id, $category)
    {
        $this->need_semester();
        if (!$this->staff_can($category) && !$this->staff_can('tx_attendance')) {
            $this->fail(403, 'no_permission', 'Your role does not include lectures. Ask the school\'s admin.');
        }
        $course = $this->db->where('id', (int) $course_id)->get('tx_courses')->row_array();
        if (!$course) {
            $this->fail(404, 'no_course', 'That course was not found.');
        }
        if (!in_array((int) $course_id, $this->api_campus->allocated($this->who['id'], $this->sem), true) && !$this->staff_can('tx_attendance', 'can_edit')) {
            $this->fail(403, 'not_your_course', $course['code'] . ' is not allocated to you this semester.');
        }
        return $course;
    }

    /** [lecture, course] when this lecturer may see (or mark) it. */
    private function lecture_row($id, $permission)
    {
        $lecture = $this->db->where('id', (int) $id)->get('tx_lectures')->row_array();
        if (!$lecture) {
            $this->fail(404, 'no_lecture', 'That lecture was not found.');
        }
        $course = $this->allowed_course((int) $lecture['course_id'], $permission === 'can_view' ? 'tx_my_courses' : 'tx_attendance');
        return array($lecture, $course);
    }

    private function lecture_out(array $l)
    {
        return array('id' => (int) $l['id'], 'course_id' => (int) $l['course_id'], 'held_on' => $l['held_on'],
            'start' => $l['start_time'] ? substr($l['start_time'], 0, 5) : null, 'topic' => (string) $l['topic']);
    }

    private function put($lecture_id, $student_id, $status, $method)
    {
        $key = array('lecture_id' => $lecture_id, 'student_id' => $student_id);
        $row = array('status' => $status, 'method' => $method, 'marked_by' => (int) $this->who['id'], 'marked_at' => date('Y-m-d H:i:s'));
        if ($this->db->where($key)->count_all_results('tx_lecture_attendance')) {
            $this->db->where($key)->update('tx_lecture_attendance', $row);
        } else {
            $this->db->insert('tx_lecture_attendance', $key + $row);
        }
    }

    private function sms_ready()
    {
        $this->load->model('smsconfig_model');
        return (bool) $this->smsconfig_model->getActiveSMS();
    }
}
