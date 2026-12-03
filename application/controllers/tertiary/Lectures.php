<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Lecture Attendance: a lecturer's courses this semester (or every course, with edit), the lectures held, and
 * each student's attendance against the minimum for the exam. A lecture is recorded with its date, time and topic,
 * then attendance is taken from the class list (present, late, absent, excused) or by scanning the students' ID
 * card QR codes (the matric number), which marks them present.
 */
class Lectures extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('Tx_timetable', 'Course_registration'));
    }

    private function sem()
    {
        return $this->course_registration->current_semester();
    }

    private function all()
    {
        return $this->can('tx_attendance', 'can_edit');
    }

    /** The course, if this member of staff may take its attendance (allocated, or may see all). */
    private function allowed_course($course_id, array $sem)
    {
        $course = $this->db->where('id', (int) $course_id)->get('tx_courses')->row_array();
        if (!$course) {
            show_404();
        }
        if (!$this->all() && !$this->db->where(array('semester_id' => (int) $sem['id'], 'course_id' => (int) $course_id, 'staff_id' => (int) $this->customlib->getStaffID()))->count_all_results('tx_course_allocations')) {
            access_denied();
        }
        return $course;
    }

    public function index()
    {
        $this->need('tx_attendance');
        $sem = $this->sem();
        $rows = array();
        $all = $this->all(); // the permission check may query: before the query below is built
        if ($sem) {
            $this->db->select('c.id, c.code, c.title, c.credit_units')->from('tx_courses c');
            if ($all) {
                $this->db->join('tx_course_allocations a', 'a.course_id = c.id AND a.semester_id = ' . (int) $sem['id'], 'left')->group_by(array('c.id', 'c.code', 'c.title', 'c.credit_units'))
                    ->where('c.active', 1)->where('c.semester_number', (int) $sem['number']);
            } else {
                $this->db->join('tx_course_allocations a', 'a.course_id = c.id')->where(array('a.semester_id' => (int) $sem['id'], 'a.staff_id' => (int) $this->customlib->getStaffID()));
            }
            $rows = $this->db->order_by('c.code')->get()->result_array();
            $min = (float) $this->course_registration->setting('att_min_percent');
            foreach ($rows as &$r) {
                $r['lectures'] = $this->db->where(array('course_id' => (int) $r['id'], 'semester_id' => (int) $sem['id']))->count_all_results('tx_lectures');
                $att = $this->tx_timetable->attendance((int) $r['id'], (int) $sem['id']);
                $r['students'] = count($att);
                $pcts = array_filter(array_column($att, 'percent'), function ($p) { return $p !== null; });
                $r['average'] = $pcts ? round(array_sum($pcts) / count($pcts), 1) : null;
                $r['below'] = count(array_filter($att, function ($a) use ($min) { return $a['barred']; }));
            }
            unset($r);
            if ($all) {
                $rows = array_values(array_filter($rows, function ($r) { return $r['students'] || $r['lectures']; }));
            }
        }
        $this->page('tertiary/lectures/index', array('title' => 'Lecture Attendance', 'sem' => $sem, 'rows' => $rows, 'all' => $all,
            'min' => (float) $this->course_registration->setting('att_min_percent')), 'tertiary/lectures');
    }

    /** A course: lectures held and the students' attendance; record a lecture. */
    public function course($course_id = 0)
    {
        $this->need('tx_attendance');
        $sem = $this->sem() ?: show_404();
        $course = $this->allowed_course($course_id, $sem);
        $students = $this->tx_timetable->class_students((int) $course['id'], (int) $sem['id']);
        $lectures = $this->db->select('l.*, s.name AS staff_name, s.surname AS staff_surname')->from('tx_lectures l')->join('staff s', 's.id = l.staff_id', 'left')
            ->where(array('l.course_id' => (int) $course['id'], 'l.semester_id' => (int) $sem['id']))->order_by('l.held_on', 'desc')->order_by('l.start_time', 'desc')->get()->result_array();
        $present = array();
        if ($lectures) {
            foreach ($this->db->select('lecture_id, COUNT(*) AS n')->where_in('lecture_id', array_map('intval', array_column($lectures, 'id')))->where_in('status', array('present', 'late'))
                ->group_by('lecture_id')->get('tx_lecture_attendance')->result_array() as $p) {
                $present[(int) $p['lecture_id']] = (int) $p['n'];
            }
        }
        $slot = $this->db->select('start_time')->where(array('course_id' => (int) $course['id'], 'semester_id' => (int) $sem['id'], 'day' => (int) date('N')))->order_by('start_time')->get('tx_timetable')->row('start_time');
        $this->page('tertiary/lectures/course', array(
            'title' => $course['code'] . ' attendance',
            'sem' => $sem,
            'course' => $course,
            'students' => $students,
            'lectures' => $lectures,
            'present' => $present,
            'att' => $this->tx_timetable->attendance((int) $course['id'], (int) $sem['id'], array_map('intval', array_column($students, 'id'))),
            'min' => (float) $this->course_registration->setting('att_min_percent'),
            'slot' => $slot,
            'can_add' => $this->can('tx_attendance', 'can_add'),
        ), 'tertiary/lectures');
    }

    public function add($course_id = 0)
    {
        $this->need('tx_attendance', 'can_add');
        $sem = $this->sem() ?: show_404();
        $course = $this->allowed_course($course_id, $sem);
        $date = (string) $this->input->post('held_on');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d')) {
            $this->done('tertiary/lectures/course/' . (int) $course['id'], 'Choose the date of the lecture (today or earlier).', 'danger');
        }
        $time = (string) $this->input->post('start_time');
        $this->db->insert('tx_lectures', array('semester_id' => (int) $sem['id'], 'course_id' => (int) $course['id'], 'held_on' => $date,
            'start_time' => preg_match('/^\d{2}:\d{2}/', $time) ? substr($time, 0, 5) . ':00' : null, 'topic' => $this->text('topic', 255) ?: null,
            'staff_id' => (int) $this->customlib->getStaffID() ?: null, 'created_at' => date('Y-m-d H:i:s')));
        $this->done('tertiary/lectures/mark/' . (int) $this->db->insert_id(), 'Lecture recorded: take the attendance.');
    }

    private function lecture($id)
    {
        $lecture = $this->db->where('id', (int) $id)->get('tx_lectures')->row_array() ?: show_404();
        $sem = $this->db->where('id', (int) $lecture['semester_id'])->get('tx_semesters')->row_array() ?: show_404();
        return array($lecture, $sem, $this->allowed_course((int) $lecture['course_id'], $sem));
    }

    /** Take attendance: the class list with a mark each, and the QR scanner. */
    public function mark($id = 0)
    {
        $this->need('tx_attendance');
        list($lecture, $sem, $course) = $this->lecture($id);
        $marks = array();
        foreach ($this->db->where('lecture_id', (int) $lecture['id'])->get('tx_lecture_attendance')->result_array() as $m) {
            $marks[(int) $m['student_id']] = $m;
        }
        $this->page('tertiary/lectures/mark', array(
            'title' => $course['code'] . ' attendance, ' . date('j M Y', strtotime($lecture['held_on'])),
            'lecture' => $lecture,
            'course' => $course,
            'students' => $this->tx_timetable->class_students((int) $course['id'], (int) $sem['id']),
            'marks' => $marks,
            'can_add' => $this->can('tx_attendance', 'can_add'),
        ), 'tertiary/lectures');
    }

    /** Saves the list: mark[student id] => present|late|absent|excused. */
    public function save($id = 0)
    {
        $this->need('tx_attendance', 'can_add');
        list($lecture, $sem, $course) = $this->lecture($id);
        $allowed = array_flip(array_map('intval', array_column($this->tx_timetable->class_students((int) $course['id'], (int) $sem['id']), 'id')));
        $n = 0;
        foreach ((array) $this->input->post('mark') as $sid => $status) {
            if (isset($allowed[(int) $sid]) && isset(Tx_timetable::MARKS[$status])) {
                $this->put((int) $lecture['id'], (int) $sid, $status, 'list');
                $n++;
            }
        }
        $topic = $this->text('topic', 255);
        $this->db->where('id', (int) $lecture['id'])->update('tx_lectures', array('topic' => $topic !== '' ? $topic : $lecture['topic']));
        $this->done('tertiary/lectures/course/' . (int) $course['id'], 'Attendance saved for ' . $n . ' student' . ($n === 1 ? '' : 's') . '.');
    }

    /** A scanned ID card (the matric number): marks the student present. JSON. */
    public function scan($id = 0)
    {
        $this->need('tx_attendance', 'can_add');
        list($lecture, $sem, $course) = $this->lecture($id);
        $code = trim((string) $this->input->post('code'));
        $out = array('ok' => false, 'msg' => '');
        $student = null;
        foreach ($this->tx_timetable->class_students((int) $course['id'], (int) $sem['id']) as $s) {
            if (strcasecmp($s['admission_no'], $code) === 0) {
                $student = $s;
                break;
            }
        }
        if (!$student) {
            $out['msg'] = $this->db->where('admission_no', $code)->count_all_results('students') ? $code . ' is not registered for ' . $course['code'] . '.' : 'Unknown card: ' . $code;
        } else {
            $had = $this->db->select('status')->where(array('lecture_id' => (int) $lecture['id'], 'student_id' => (int) $student['id']))->get('tx_lecture_attendance')->row('status');
            if ($had !== 'present') {
                $this->put((int) $lecture['id'], (int) $student['id'], 'present', 'qr');
            }
            $out = array('ok' => true, 'student_id' => (int) $student['id'], 'again' => $had === 'present',
                'msg' => strtoupper($student['lastname']) . ', ' . $student['firstname'] . ' (' . $student['admission_no'] . ')' . ($had === 'present' ? ': already present' : ': present'));
        }
        $this->output->set_content_type('application/json')->set_output(json_encode($out + array('csrf' => $this->security->get_csrf_hash())));
    }

    private function put($lecture_id, $student_id, $status, $method)
    {
        $key = array('lecture_id' => $lecture_id, 'student_id' => $student_id);
        $row = array('status' => $status, 'method' => $method, 'marked_by' => (int) $this->customlib->getStaffID() ?: null, 'marked_at' => date('Y-m-d H:i:s'));
        if ($this->db->where($key)->count_all_results('tx_lecture_attendance')) {
            $this->db->where($key)->update('tx_lecture_attendance', $row);
        } else {
            $this->db->insert('tx_lecture_attendance', $key + $row);
        }
    }

    public function delete($id = 0)
    {
        $this->need('tx_attendance', 'can_add');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        list($lecture, $sem, $course) = $this->lecture($id);
        $this->db->where('lecture_id', (int) $lecture['id'])->delete('tx_lecture_attendance');
        $this->db->where('id', (int) $lecture['id'])->delete('tx_lectures');
        $this->done('tertiary/lectures/course/' . (int) $course['id'], 'Lecture and its attendance removed.');
    }
}
