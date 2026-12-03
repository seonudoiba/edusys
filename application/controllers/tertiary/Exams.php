<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Exam Timetable of a semester: course, date, start, duration, venues, invigilators. Students writing two exams at
 * once or an invigilator in two halls is refused; sharing a hall is a warning (seats are checked when given).
 * Seats: the students who may sit (attendance at the minimum, or allowed) in matric number order, venue by
 * venue. Attendance sheet per venue with photos, seat numbers and a signature column. Eligibility per course:
 * attendance of each student, and allowing one below the minimum (exams office, or the course's HOD) with a reason.
 */
class Exams extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('Tx_timetable', 'Course_registration', 'Tertiary_results'));
    }

    private function semester()
    {
        $id = (int) $this->input->get_post('semester');
        $sem = $id ? $this->db->select('s.*, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->where('s.id', $id)->get()->row_array() : null;
        return $sem ?: $this->course_registration->current_semester();
    }

    public function index()
    {
        $this->need('tx_exams');
        $sem = $this->semester();
        $rows = array();
        if ($sem) {
            $rows = $this->db->select('e.*, c.code, c.title, c.department_id')->from('tx_exams e')->join('tx_courses c', 'c.id = e.course_id')->where('e.semester_id', (int) $sem['id'])
                ->order_by('e.exam_date')->order_by('e.start_time')->get()->result_array();
            foreach ($rows as &$r) {
                $r['students'] = count($this->tx_timetable->class_students((int) $r['course_id'], (int) $sem['id']));
                $r['seated'] = $this->db->where('exam_id', (int) $r['id'])->count_all_results('tx_exam_seats');
            }
            unset($r);
        }
        $edit = (int) $this->input->get('edit');
        $staff = $this->staff_options();
        $this->page('tertiary/exams/index', array(
            'title' => 'Exam Timetable',
            'sem' => $sem,
            'rows' => $rows,
            'edit' => $edit ? $this->db->where('id', $edit)->get('tx_exams')->row_array() : null,
            'semesters' => $this->db->select('s.id, s.name, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->order_by('ss.session', 'desc')->order_by('s.number')->get()->result_array(),
            'courses' => $this->db->select('id, code, title')->where('active', 1)->order_by('code')->get('tx_courses')->result_array(),
            'venues' => $this->db->where('active', 1)->order_by('name')->get('tx_venues')->result_array(),
            'venue_names' => $this->tx_timetable->venue_names(),
            'staff' => $staff,
            'warnings' => $this->session->flashdata('tx_warnings') ?: array(),
            'min' => (float) $this->course_registration->setting('att_min_percent'),
            'can_add' => $this->can('tx_exams', 'can_add'),
            'can_edit' => $this->can('tx_exams', 'can_edit'),
            'can_delete' => $this->can('tx_exams', 'can_delete'),
        ), 'tertiary/exams');
    }

    public function save()
    {
        $id = (int) $this->input->post('id');
        $this->need('tx_exams', $id ? 'can_edit' : 'can_add');
        $sem = $this->semester();
        $back = 'tertiary/exams?semester=' . (int) ($sem['id'] ?? 0);
        $date = (string) $this->input->post('exam_date');
        $start = (string) $this->input->post('start_time');
        $course = (int) $this->input->post('course_id');
        if (!$sem || !$course || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}/', $start)) {
            $this->done($back, 'Choose the course, the date and the start time.', 'danger');
        }
        $have = $this->db->select('id')->where(array('semester_id' => (int) $sem['id'], 'course_id' => $course))->get('tx_exams')->row('id');
        if ($have && (int) $have !== $id) {
            $this->done($back . '&edit=' . (int) $have, 'This course already has an exam this semester: change it here.', 'warning');
        }
        $exam = array('semester_id' => (int) $sem['id'], 'course_id' => $course, 'exam_date' => $date, 'start_time' => substr($start, 0, 5) . ':00',
            'duration_min' => max(15, min(600, (int) $this->input->post('duration_min') ?: 120)),
            'venue_ids' => implode(',', array_unique(array_filter(array_map('intval', (array) $this->input->post('venue_ids'))))),
            'invigilator_ids' => implode(',', array_unique(array_filter(array_map('intval', (array) $this->input->post('invigilator_ids'))))),
            'note' => $this->text('note', 150) ?: null);
        list($errors, $warnings) = $this->tx_timetable->exam_clashes($exam, $id);
        if ($errors) {
            $this->done($back . ($id ? '&edit=' . $id : ''), 'Not saved: ' . implode(' ', $errors), 'danger');
        }
        if ($id) {
            $old = $this->db->where('id', $id)->get('tx_exams')->row_array();
            $this->db->where('id', $id)->update('tx_exams', $exam);
            if ($old && ($old['venue_ids'] !== $exam['venue_ids'] || $old['exam_date'] !== $exam['exam_date'] || substr($old['start_time'], 0, 5) !== substr($exam['start_time'], 0, 5))) {
                $this->db->where('exam_id', $id)->delete('tx_exam_seats'); // the seats no longer fit: give them again
                $this->db->where('id', $id)->update('tx_exams', array('seats_at' => null));
                $warnings[] = 'The date, time or venues changed: give the seats again.';
            }
        } else {
            $this->db->insert('tx_exams', $exam + array('created_at' => date('Y-m-d H:i:s')));
        }
        $this->session->set_flashdata('tx_warnings', $warnings);
        $this->done($back, $warnings ? 'Saved, with warnings below.' : 'Saved.', $warnings ? 'warning' : 'success');
    }

    public function delete($id = 0)
    {
        $this->need('tx_exams', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $exam = $this->db->where('id', (int) $id)->get('tx_exams')->row_array();
        if ($exam) {
            $this->db->where('exam_id', (int) $id)->delete('tx_exam_seats');
            $this->db->where('id', (int) $id)->delete('tx_exams');
        }
        $this->done('tertiary/exams?semester=' . (int) ($exam['semester_id'] ?? 0), 'Exam removed.');
    }

    public function seats($id = 0)
    {
        $this->need('tx_exams', 'can_edit');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $exam = $this->db->where('id', (int) $id)->get('tx_exams')->row_array() ?: show_404();
        $error = $this->tx_timetable->allocate_seats($exam);
        $n = $this->db->where('exam_id', (int) $id)->count_all_results('tx_exam_seats');
        $this->done('tertiary/exams?semester=' . (int) $exam['semester_id'], $error ?: $n . ' seat' . ($n === 1 ? '' : 's') . ' given. Students see theirs on My Timetable.', $error ? 'danger' : 'success');
    }

    /** Exam attendance sheet: per venue, students by seat with photo, matric number and signature column. */
    public function sheet($id = 0)
    {
        $this->need('tx_exams');
        $exam = $this->db->select('e.*, c.code, c.title, c.credit_units, d.name AS department, ss.session, s.name AS semester')->from('tx_exams e')
            ->join('tx_courses c', 'c.id = e.course_id')->join('tx_departments d', 'd.id = c.department_id', 'left')
            ->join('tx_semesters s', 's.id = e.semester_id')->join('sessions ss', 'ss.id = s.session_id', 'left')->where('e.id', (int) $id)->get()->row_array() ?: show_404();
        $seats = $this->db->select('es.seat_no, es.venue_id, st.id AS student_id, st.admission_no, st.firstname, st.middlename, st.lastname, st.image, st.gender')
            ->from('tx_exam_seats es')->join('students st', 'st.id = es.student_id')->where('es.exam_id', (int) $id)->order_by('es.venue_id')->order_by('es.seat_no')->get()->result_array();
        $students = $this->tx_timetable->class_students((int) $exam['course_id'], (int) $exam['semester_id']);
        $att = $this->tx_timetable->attendance((int) $exam['course_id'], (int) $exam['semester_id'], array_map('intval', array_column($students, 'id')));
        $barred = array_values(array_filter($students, function ($s) use ($att) { return !$this->tx_timetable->may_sit($att[(int) $s['id']]); }));
        $names = array();
        foreach ($this->db->select('id, name, surname')->get('staff')->result_array() as $s) {
            $names[(int) $s['id']] = trim($s['name'] . ' ' . $s['surname']);
        }
        $this->load->view('tertiary/exams/sheet', array('exam' => $exam, 'seats' => $seats, 'barred' => $barred, 'att' => $att, 'venues' => $this->tx_timetable->venue_names(),
            'invigilators' => array_map(function ($i) use ($names) { return $names[$i] ?? ''; }, Tx_timetable::ids($exam['invigilator_ids'])),
            'school' => $this->db->select('name, address, image')->get('sch_settings')->row_array()));
    }

    /** May this member of staff allow students of this course to sit below the attendance minimum? */
    private function may_allow(array $course)
    {
        if ($this->can('tx_exams', 'can_edit')) {
            return true;
        }
        $reach = $this->tertiary_results->reach((int) $this->customlib->getStaffID());
        return in_array((int) $course['department_id'], $reach['heads'], true);
    }

    /** A course's students with their attendance, who is barred, who was allowed and why. */
    public function eligibility($course_id = 0)
    {
        $this->need('tx_exams');
        $sem = $this->semester() ?: show_404();
        $course = $this->db->where('id', (int) $course_id)->get('tx_courses')->row_array() ?: show_404();
        $students = $this->tx_timetable->class_students((int) $course['id'], (int) $sem['id']);
        $this->page('tertiary/exams/eligibility', array(
            'title' => $course['code'] . ' exam eligibility',
            'sem' => $sem,
            'course' => $course,
            'students' => $students,
            'att' => $this->tx_timetable->attendance((int) $course['id'], (int) $sem['id'], array_map('intval', array_column($students, 'id'))),
            'lectures' => $this->db->where(array('course_id' => (int) $course['id'], 'semester_id' => (int) $sem['id']))->count_all_results('tx_lectures'),
            'min' => (float) $this->course_registration->setting('att_min_percent'),
            'may_allow' => $this->may_allow($course),
        ), 'tertiary/exams');
    }

    public function allow($course_id = 0)
    {
        $this->need('tx_exams');
        $sem = $this->semester() ?: show_404();
        $course = $this->db->where('id', (int) $course_id)->get('tx_courses')->row_array() ?: show_404();
        if (!$this->may_allow($course) || $this->input->method() !== 'post') {
            access_denied();
        }
        $student = (int) $this->input->post('student_id');
        $back = 'tertiary/exams/eligibility/' . (int) $course['id'] . '?semester=' . (int) $sem['id'];
        $key = array('semester_id' => (int) $sem['id'], 'course_id' => (int) $course['id'], 'student_id' => $student);
        if ($this->input->post('undo')) {
            $this->db->where($key)->delete('tx_exam_overrides');
            $this->done($back, 'No longer allowed: the attendance rule applies again.');
        }
        $reason = $this->text('reason', 255);
        if ($reason === '') {
            $this->done($back, 'Give the reason (e.g. medical report seen).', 'danger');
        }
        if (!$this->db->where($key)->count_all_results('tx_exam_overrides')) {
            $this->db->insert('tx_exam_overrides', $key + array('staff_id' => (int) $this->customlib->getStaffID(), 'reason' => $reason, 'created_at' => date('Y-m-d H:i:s')));
        }
        $this->done($back, 'Allowed to sit the exam. Give the seats again if they were given already.');
    }

    public function settings()
    {
        $this->need('tx_exams', 'can_edit');
        $this->course_registration->save_setting('att_min_percent', (string) max(0, min(100, (float) $this->input->post('att_min_percent'))));
        $this->done('tertiary/exams', 'Attendance minimum saved.');
    }
}
