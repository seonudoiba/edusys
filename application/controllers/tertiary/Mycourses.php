<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * My Courses (lecturers): the courses allocated to me this semester, how many students registered, and each
 * course's class list (approved registrations, and those waiting for approval marked) to print for lectures,
 * attendance and exams.
 */
class Mycourses extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('Course_registration');
    }

    public function index()
    {
        $this->need('tx_my_courses');
        $sem = $this->course_registration->current_semester();
        $staff = (int) $this->customlib->getStaffID();
        $rows = array();
        if ($sem) {
            $rows = $this->db->select('a.role, c.id, c.code, c.title, c.credit_units, d.name AS department')->from('tx_course_allocations a')
                ->join('tx_courses c', 'c.id = a.course_id')->join('tx_departments d', 'd.id = c.department_id', 'left')
                ->where(array('a.semester_id' => (int) $sem['id'], 'a.staff_id' => $staff))->order_by('c.code')->get()->result_array();
            foreach ($rows as &$r) {
                $r['students'] = $this->count_students((int) $r['id'], (int) $sem['id']);
            }
            unset($r);
        }
        $this->page('tertiary/mycourses/index', array('title' => 'My Courses', 'sem' => $sem, 'rows' => $rows), 'tertiary/mycourses');
    }

    /** A course's class list: mine (allocated to me) or any, for someone who may see all allocations. */
    public function classlist($course_id = 0)
    {
        $this->need('tx_my_courses');
        $sem = $this->course_registration->current_semester();
        $course = $this->db->select('c.*, d.name AS department')->from('tx_courses c')->join('tx_departments d', 'd.id = c.department_id', 'left')->where('c.id', (int) $course_id)->get()->row_array();
        if (!$sem || !$course) {
            show_404();
        }
        $mine = $this->db->where(array('semester_id' => (int) $sem['id'], 'course_id' => (int) $course_id, 'staff_id' => (int) $this->customlib->getStaffID()))->count_all_results('tx_course_allocations');
        if (!$mine && !$this->can('tx_allocation', 'can_view')) {
            access_denied();
        }
        $students = $this->db->select('st.admission_no, st.firstname, st.middlename, st.lastname, st.gender, p.name AS programme, l.name AS level, r.status, rc.kind')
            ->from('tx_registration_courses rc')->join('tx_registrations r', 'r.id = rc.registration_id')->join('students st', 'st.id = r.student_id')
            ->join('tx_programmes p', 'p.id = r.programme_id', 'left')->join('tx_levels l', 'l.id = r.level_id', 'left')
            ->where(array('rc.course_id' => (int) $course_id, 'r.semester_id' => (int) $sem['id']))->where('r.status <>', 'draft')
            ->where('rc.dropped_at IS NULL', null, false)->order_by('st.lastname')->order_by('st.firstname')->get()->result_array();
        $lecturers = $this->db->select('s.name, s.surname, a.role')->from('tx_course_allocations a')->join('staff s', 's.id = a.staff_id')
            ->where(array('a.semester_id' => (int) $sem['id'], 'a.course_id' => (int) $course_id))->order_by('a.role')->get()->result_array();
        $this->page('tertiary/mycourses/classlist', array('title' => $course['code'] . ' class list', 'sem' => $sem, 'course' => $course, 'students' => $students, 'lecturers' => $lecturers), 'tertiary/mycourses');
    }

    private function count_students($course_id, $semester_id)
    {
        return (int) $this->db->select('COUNT(*) AS n', false)->from('tx_registration_courses rc')->join('tx_registrations r', 'r.id = rc.registration_id')
            ->where(array('rc.course_id' => $course_id, 'r.semester_id' => $semester_id))->where('r.status <>', 'draft')
            ->where('rc.dropped_at IS NULL', null, false)->get()->row()->n;
    }
}
