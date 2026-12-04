<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Pre-degree & Direct Entry: the subject combinations and their streams, the students with internal points
 * (best three subjects) and the board's grades and points, the board entry per student, importing the board's
 * result list (CSV), registering everyone for their combination's subjects, the direct entry list (CSV) and, at a
 * university or polytechnic, moving a successful student into a degree programme.
 */
class Predegree extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!in_array(Institution::type(), array('pre_degree', 'university', 'polytechnic'), true)) {
            show_404();
        }
        $this->load->library(array('Tx_predegree', 'Course_registration'));
    }

    private function filters()
    {
        return array('programme' => (int) $this->input->get('programme'), 'stream' => (string) $this->input->get('stream'));
    }

    public function index()
    {
        $this->need('tx_predegree');
        $f = $this->filters();
        $rows = $this->tx_predegree->students($f);
        if ($this->input->get('csv') === 'de') {
            $this->de_csv(array_filter($rows, function ($r) { return $r['qualifies']; }));
        }
        $this->page('tertiary/predegree/index', array('title' => 'Pre-degree & Direct Entry', 'f' => $f, 'rows' => $rows,
            'programmes' => $this->tx_predegree->programmes(), 'degrees' => Institution::type() === 'pre_degree' ? array() : $this->tx_predegree->degree_programmes(),
            'levels' => $this->levels(), 'min' => (float) $this->course_registration->setting('pd_min_points'),
            'can_edit' => $this->can('tx_predegree', 'can_edit'), 'can_add' => $this->can('tx_predegree', 'can_add')), 'tertiary/predegree');
    }

    /** A student's board entry and grades. */
    public function candidate($student_id = 0)
    {
        $this->need('tx_predegree');
        $ids = array_map('intval', array_column($this->tx_predegree->programmes(), 'id')) ?: array(0); // before the query below is built
        $sp = $this->db->select('sp.*, st.admission_no, st.firstname, st.middlename, st.lastname, p.name AS programme')->from('tx_student_programmes sp')
            ->join('students st', 'st.id = sp.student_id')->join('tx_programmes p', 'p.id = sp.programme_id')
            ->where('sp.student_id', (int) $student_id)->where_in('sp.programme_id', $ids)
            ->order_by('sp.id', 'desc')->limit(1)->get()->row_array() ?: show_404();
        if ($this->input->method() === 'post') {
            $this->need('tx_predegree', 'can_edit');
            $error = $this->tx_predegree->save_candidate((int) $student_id, $this->input->post());
            $this->done('tertiary/predegree/candidate/' . (int) $student_id, $error ?: 'Board entry and grades saved.', $error ? 'danger' : 'success');
        }
        $cand = $this->db->where('student_id', (int) $student_id)->order_by('year', 'desc')->get('tx_external_candidates')->row_array();
        $grades = array();
        if ($cand) {
            foreach ($this->db->where('candidate_id', (int) $cand['id'])->get('tx_external_results')->result_array() as $g) {
                $grades[(int) $g['course_id']] = $g['grade'];
            }
        }
        $this->page('tertiary/predegree/candidate', array('title' => 'Board entry', 'sp' => $sp, 'cand' => $cand, 'grades' => $grades,
            'subjects' => $this->tx_predegree->subjects((int) $sp['programme_id']), 'internal' => $this->tx_predegree->internal_points((int) $student_id),
            'can_edit' => $this->can('tx_predegree', 'can_edit')), 'tertiary/predegree');
    }

    /** The board's result list: candidate number, subject (course code), grade. */
    public function import()
    {
        $this->need('tx_predegree', 'can_edit');
        if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            $this->done('tertiary/predegree', 'Choose a CSV file.', 'danger');
        }
        $cands = $courses = array();
        foreach ($this->db->select('id, candidate_no')->where('candidate_no <>', '')->get('tx_external_candidates')->result_array() as $c) {
            $cands[strtoupper($c['candidate_no'])] = (int) $c['id'];
        }
        foreach ($this->db->select('id, code')->get('tx_courses')->result_array() as $c) {
            $courses[strtoupper($c['code'])] = (int) $c['id'];
        }
        $fh = fopen($_FILES['file']['tmp_name'], 'r');
        $n = 0;
        $bad = array();
        while (($cols = fgetcsv($fh)) !== false) {
            $no = strtoupper(preg_replace('/[^A-Za-z0-9\/-]/', '', (string) ($cols[0] ?? '')));
            $code = strtoupper(preg_replace('/\s+/', '', (string) ($cols[1] ?? '')));
            $grade = (string) ($cols[2] ?? '');
            if ($no === '' || strcasecmp($no, 'candidateno') === 0 || strcasecmp($no, 'candidate') === 0) {
                continue;
            }
            if (!isset($cands[$no]) || !isset($courses[$code]) || !$this->tx_predegree->put_grade($cands[$no], $courses[$code], $grade)) {
                $bad[] = $no . ' ' . $code;
                continue;
            }
            $n++;
        }
        fclose($fh);
        $this->done('tertiary/predegree', $n . ' grade' . ($n === 1 ? '' : 's') . ' imported.' . ($bad ? ' Not matched: ' . implode(', ', array_slice($bad, 0, 10)) . '.' : ''), $bad ? 'warning' : 'success');
    }

    public function streams()
    {
        $this->need('tx_predegree', 'can_edit');
        foreach ((array) $this->input->post('stream') as $id => $s) {
            $this->db->where('id', (int) $id)->update('tx_programmes', array('stream' => mb_substr(trim(strip_tags((string) $s)), 0, 40)));
        }
        $this->course_registration->save_setting('pd_min_points', (string) max(0, min(15, (float) $this->input->post('pd_min_points'))));
        $this->done('tertiary/predegree', 'Streams and the direct entry minimum saved.');
    }

    public function register_all()
    {
        $this->need('tx_predegree', 'can_add');
        list($n, $skipped, $error) = $this->tx_predegree->register_all();
        $this->done('tertiary/predegree', $error ?: $n . ' student' . ($n === 1 ? '' : 's') . ' registered for their combination\'s subjects this semester.' . ($skipped ? ' ' . $skipped . ' skipped (registered already, or no subjects this semester).' : ''), $error ? 'danger' : 'success');
    }

    public function progress()
    {
        $this->need('tx_predegree', 'can_edit');
        $ids = array_map('intval', (array) $this->input->post('student_ids'));
        $prog = (int) $this->input->post('programme_id');
        $level = (int) $this->input->post('level_id');
        $n = 0;
        $errors = array();
        foreach ($ids as $sid) {
            $e = $this->tx_predegree->progress($sid, $prog, $level);
            if ($e) {
                $errors[] = $e;
            } else {
                $n++;
            }
        }
        $this->done('tertiary/predegree', $n . ' moved into the degree programme.' . ($errors ? ' ' . $errors[0] : ''), $errors ? 'warning' : 'success');
    }

    private function de_csv(array $rows)
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="direct-entry-list-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, array('RegNo', 'Surname', 'FirstName', 'MiddleName', 'Gender', 'DateOfBirth', 'State', 'Combination', 'Board', 'CandidateNo', 'Year', 'Grades', 'Points', 'Course', 'Institution', 'Phone', 'Email'));
        foreach ($rows as $r) {
            $c = $r['candidate'];
            fputcsv($out, array($r['admission_no'], strtoupper($r['lastname']), $r['firstname'], $r['middlename'], $r['gender'], $r['dob'], $r['state'], $r['programme'],
                $c['board'] ?? '', $c['candidate_no'] ?? '', $c['year'] ?? '', implode(' ', array_map(function ($g) { return $g['code'] . ':' . $g['grade']; }, $r['grades'])),
                $r['external_points'], $c['de_choice'] ?? '', $c['de_institution'] ?? '', $r['mobileno'], $r['email']));
        }
        fclose($out);
        exit;
    }
}
