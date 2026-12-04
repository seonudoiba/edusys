<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Course Evaluation: the semester's courses with the number of answers and the average rating; a course's averages
 * per question, spread and comments (from the minimum number of answers); opening and closing it, the minimum and the
 * questions (edit). Lecturers see their courses, HODs their department, Deans their faculty; edit = every course.
 */
class Evaluation extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (Institution::type() === 'vocational') { // competence-based: no graded results to evaluate or complain about
            show_404();
        }
        $this->load->library(array('Tx_evaluation', 'Tertiary_results', 'Course_registration'));
    }

    private function semester()
    {
        $id = (int) $this->input->get('semester');
        $sem = $id ? $this->db->select('s.*, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->where('s.id', $id)->get()->row_array() : null;
        return $sem ?: $this->course_registration->current_semester();
    }

    /** null (every course) or [departments, faculties, staff id]. */
    private function scope()
    {
        if ($this->can('tx_evaluation', 'can_edit')) {
            return null;
        }
        $me = (int) $this->customlib->getStaffID();
        $reach = $this->tertiary_results->reach($me);
        return array($reach['heads'], $reach['deans'], $me);
    }

    public function index()
    {
        $this->need('tx_evaluation');
        $sem = $this->semester();
        $scope = $this->scope();
        $this->page('tertiary/evaluation/index', array('title' => 'Course Evaluation', 'sem' => $sem, 'rows' => $sem ? $this->tx_evaluation->report((int) $sem['id'], $scope) : array(),
            'semesters' => $this->db->select('s.id, s.name, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->order_by('ss.session', 'desc')->order_by('s.number')->get()->result_array(),
            'open' => $this->tx_evaluation->is_open(), 'min' => $this->tx_evaluation->min_responses(), 'questions' => $this->tx_evaluation->questions(),
            'can_edit' => $scope === null), 'tertiary/evaluation');
    }

    public function course($course_id = 0)
    {
        $this->need('tx_evaluation');
        $sem = $this->semester() ?: show_404();
        $scope = $this->scope();
        $listed = array_map('intval', array_column($this->tx_evaluation->report((int) $sem['id'], $scope), 'course_id'));
        if (!in_array((int) $course_id, $listed, true)) {
            show_404();
        }
        $course = $this->db->where('id', (int) $course_id)->get('tx_courses')->row_array() ?: show_404();
        $this->page('tertiary/evaluation/course', array('title' => $course['code'] . ' evaluation', 'sem' => $sem, 'course' => $course,
            'd' => $this->tx_evaluation->course_detail((int) $sem['id'], (int) $course['id']), 'registered' => $this->tx_evaluation->registered((int) $sem['id'], (int) $course['id']),
            'min' => $this->tx_evaluation->min_responses()), 'tertiary/evaluation');
    }

    public function settings()
    {
        $this->need('tx_evaluation', 'can_edit');
        $this->course_registration->save_setting('eval_open', $this->input->post('eval_open') ? '1' : '0');
        $this->course_registration->save_setting('eval_min_responses', (string) max(1, min(50, (int) $this->input->post('eval_min_responses'))));
        $n = $this->tx_evaluation->save_questions((string) $this->input->post('questions'));
        $this->done('tertiary/evaluation', 'Saved: evaluation ' . ($this->input->post('eval_open') ? 'open' : 'closed') . ', ' . $n . ' question' . ($n === 1 ? '' : 's') . '.');
    }
}
