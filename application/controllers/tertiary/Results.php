<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Results: a semester's courses with their results' stage (lecturer → HOD → Dean → Senate / Academic Board →
 * published) and what this member of staff may do; entering scores (the course's lecturers, or anyone who
 * may enter any course's scores), CSV import, the change log; the master mark sheet (Senate broadsheet) of a
 * programme and level; the results settings (CGPA with carry-overs, fees before results).
 */
class Results extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('Course_registration', 'Tertiary_results', 'Tx_grading'));
    }

    private function semester()
    {
        $id = (int) ($this->input->get('semester') ?: $this->input->post('semester_id'));
        $sem = $id ? $this->db->select('s.*, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->where('s.id', $id)->get()->row_array() : null;
        return $sem ?: $this->course_registration->current_semester();
    }

    private function semesters()
    {
        return $this->db->select('s.id, s.name, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->order_by('ss.session', 'desc')->order_by('s.number', 'desc')->get()->result_array();
    }

    /** The course with its department and faculty. */
    private function course($id)
    {
        return $this->db->select('c.*, d.name AS department, d.faculty_id')->from('tx_courses c')->join('tx_departments d', 'd.id = c.department_id', 'left')
            ->where('c.id', (int) $id)->get()->row_array();
    }

    private function can_flags($course_id, $semester_id)
    {
        $staff = (int) $this->customlib->getStaffID();
        $allocated = $this->db->where(array('semester_id' => (int) $semester_id, 'course_id' => (int) $course_id, 'staff_id' => $staff))->count_all_results('tx_course_allocations') > 0;
        return array('enter' => $allocated || $this->can('tx_results', 'can_edit'), 'all' => $this->can('tx_structure', 'can_edit'),
            'approve' => $this->can('tx_results_approve', 'can_edit'), 'allocated' => $allocated);
    }

    public function index()
    {
        $this->need('tx_results');
        $sem = $this->semester();
        $dept = (int) $this->input->get('department');
        $mine = (bool) $this->input->get('mine');
        $rows = array();
        if ($sem) {
            $this->db->select('c.id, c.code, c.title, c.credit_units, c.department_id, d.faculty_id, d.name AS department, COUNT(DISTINCT rc.id) AS students, COUNT(DISTINCT s.id) AS scored', false)
                ->from('tx_registration_courses rc')->join('tx_registrations r', 'r.id = rc.registration_id')->join('tx_courses c', 'c.id = rc.course_id')
                ->join('tx_departments d', 'd.id = c.department_id', 'left')->join('tx_scores s', 's.registration_course_id = rc.id', 'left')
                ->where('r.semester_id', (int) $sem['id'])->where('r.status <>', 'draft')->where('rc.dropped_at IS NULL', null, false);
            if ($dept) {
                $this->db->where('c.department_id', $dept);
            }
            $courses = $this->db->group_by('c.id')->order_by('d.name')->order_by('c.code')->get()->result_array();
            $reach = $this->tertiary_results->reach((int) $this->customlib->getStaffID());
            $stages = array();
            foreach ($this->db->where('semester_id', (int) $sem['id'])->get('tx_course_results')->result_array() as $cr) {
                $stages[(int) $cr['course_id']] = $cr;
            }
            foreach ($courses as $c) {
                $res = isset($stages[(int) $c['id']]) ? $stages[(int) $c['id']] : array('stage' => 'draft', 'id' => 0, 'note' => null);
                $can = $this->can_flags((int) $c['id'], (int) $sem['id']);
                $c['res'] = $res;
                $c['actions'] = $this->tertiary_results->actions($res, $c, $reach, $can);
                $c['can_enter'] = $can['enter'];
                if ($mine && !$c['actions'] && !$can['allocated']) {
                    continue;
                }
                $rows[] = $c;
            }
        }
        $this->page('tertiary/results/index', array(
            'title' => 'Results',
            'sem' => $sem,
            'semesters' => $this->semesters(),
            'rows' => $rows,
            'department' => $dept,
            'mine' => $mine,
            'departments' => $this->department_options(),
            'stages' => Tertiary_results::STAGES,
            'programmes' => $this->db->select('id, name')->order_by('name')->get('tx_programmes')->result_array(),
            'levels' => $this->levels(),
            'can_settings' => $this->can('tx_results_approve', 'can_edit'),
            'settings' => $this->course_registration->settings(),
        ), 'tertiary/results');
    }

    /** A course's scores: entered while a draft, shown otherwise; the actions; the change log. */
    public function scores($course_id = 0)
    {
        $this->need('tx_results');
        $sem = $this->semester();
        $course = $this->course($course_id);
        if (!$sem || !$course) {
            show_404();
        }
        $can = $this->can_flags((int) $course['id'], (int) $sem['id']);
        $res = $this->tertiary_results->result_row((int) $course['id'], (int) $sem['id']);
        $students = $this->tertiary_results->course_students((int) $course['id'], (int) $sem['id']);
        $scale = null;
        foreach ($students as $s) {
            $scale = $this->tx_grading->scale_for_programme((int) $s['programme_id']);
            break;
        }
        $log = $this->db->select('a.*, st.admission_no, sf.name AS staff_name, sf.surname AS staff_surname')->from('tx_scores_audit a')
            ->join('tx_registration_courses rc', 'rc.id = a.registration_course_id', 'left')->join('tx_registrations r', 'r.id = rc.registration_id', 'left')
            ->join('students st', 'st.id = r.student_id', 'left')->join('staff sf', 'sf.id = a.staff_id', 'left')
            ->group_start()->where_in('a.registration_course_id', array_map('intval', array_column($students, 'rc_id')) ?: array(0))
            ->or_like('a.note', 'course ' . (int) $course['id'] . ', semester ' . (int) $sem['id'] . ':', 'after')->group_end()
            ->order_by('a.id', 'desc')->limit(200)->get()->result_array();
        $this->page('tertiary/results/scores', array(
            'title' => $course['code'] . ' scores',
            'sem' => $sem,
            'course' => $course,
            'res' => $res,
            'students' => $students,
            'scale' => $scale,
            'editable' => $res['stage'] === 'draft' && $can['enter'],
            'actions' => $this->tertiary_results->actions($res, $course, $this->tertiary_results->reach((int) $this->customlib->getStaffID()), $can),
            'stages' => Tertiary_results::STAGES,
            'statuses' => Tertiary_results::SCORE_STATUSES,
            'log' => $log,
            'cbt' => $res['stage'] === 'draft' && $can['enter'] ? $this->tertiary_results->cbt_exams($course, $sem) : array(),
        ), 'tertiary/results');
    }

    /** Puts a CBT exam's scores into the CA or exam column (scaled to the column, or as scored). */
    public function cbt($course_id = 0)
    {
        $this->need('tx_results');
        $sem = $this->semester();
        $course = $this->course($course_id);
        if (!$sem || !$course || $this->input->method() !== 'post') {
            show_404();
        }
        if (!$this->can_flags((int) $course['id'], (int) $sem['id'])['enter']) {
            access_denied();
        }
        $back = 'tertiary/results/scores/' . (int) $course['id'] . '?semester=' . (int) $sem['id'];
        $exam = (int) $this->input->post('onlineexam_id');
        $listed = array_map('intval', array_column($this->tertiary_results->cbt_exams($course, $sem), 'id'));
        if (!in_array($exam, $listed, true)) {
            $this->done($back, 'Choose a CBT exam that students of this course sat this session.', 'danger');
        }
        $column = $this->input->post('column') === 'exam' ? 'exam' : 'ca';
        list($n, $errors, $missed) = $this->tertiary_results->cbt_pull($course, $sem, $exam, $column, $this->input->post('mode') !== 'raw', (int) $this->customlib->getStaffID());
        $this->done($back, $n . ' ' . ($column === 'exam' ? 'exam' : 'CA') . ' score' . ($n === 1 ? '' : 's') . ' taken from the CBT exam.'
            . ($missed ? ' ' . $missed . ' student' . ($missed === 1 ? '' : 's') . ' did not sit it (left as they were).' : '') . ($errors ? ' ' . implode(' ', array_slice($errors, 0, 8)) : ''), $errors ? 'warning' : 'success');
    }

    public function save_scores($course_id = 0)
    {
        $this->need('tx_results');
        $sem = $this->semester();
        $course = $this->course($course_id);
        if (!$sem || !$course || $this->input->method() !== 'post') {
            show_404();
        }
        if (!$this->can_flags((int) $course['id'], (int) $sem['id'])['enter']) {
            access_denied();
        }
        $input = array();
        foreach ((array) $this->input->post('s') as $rc => $v) {
            $input[(int) $rc] = array('ca' => $v['ca'] ?? '', 'exam' => $v['exam'] ?? '', 'status' => $v['status'] ?? 'normal');
        }
        list($n, $errors) = $this->tertiary_results->save_scores($course, (int) $sem['id'], $input, (int) $this->customlib->getStaffID());
        $this->done('tertiary/results/scores/' . (int) $course['id'] . '?semester=' . (int) $sem['id'], $n . ' score' . ($n === 1 ? '' : 's') . ' saved.' . ($errors ? ' Not saved: ' . implode(' ', array_slice($errors, 0, 6)) : ''), $errors ? 'warning' : 'success');
    }

    /** CSV: matric number, CA, exam (a header row is skipped). */
    public function import($course_id = 0)
    {
        $this->need('tx_results');
        $sem = $this->semester();
        $course = $this->course($course_id);
        if (!$sem || !$course || $this->input->method() !== 'post') {
            show_404();
        }
        if (!$this->can_flags((int) $course['id'], (int) $sem['id'])['enter']) {
            access_denied();
        }
        $back = 'tertiary/results/scores/' . (int) $course['id'] . '?semester=' . (int) $sem['id'];
        if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            $this->done($back, 'Choose a CSV file.', 'danger');
        }
        $by_matric = array();
        foreach ($this->tertiary_results->course_students((int) $course['id'], (int) $sem['id']) as $s) {
            $by_matric[strtoupper(trim($s['admission_no']))] = (int) $s['rc_id'];
        }
        $input = $unknown = array();
        $fh = fopen($_FILES['file']['tmp_name'], 'r');
        $line = 0;
        while (($cols = fgetcsv($fh)) !== false && $line < 5000) {
            $line++;
            $m = strtoupper(trim((string) ($cols[0] ?? '')));
            if ($m === '' || ($line === 1 && !isset($by_matric[$m]) && !is_numeric($cols[1] ?? ''))) {
                continue;
            }
            if (!isset($by_matric[$m])) {
                $unknown[] = $m;
                continue;
            }
            $input[$by_matric[$m]] = array('ca' => trim((string) ($cols[1] ?? '')), 'exam' => trim((string) ($cols[2] ?? '')), 'status' => 'normal');
        }
        fclose($fh);
        list($n, $errors) = $this->tertiary_results->save_scores($course, (int) $sem['id'], $input, (int) $this->customlib->getStaffID(), 'import');
        if ($unknown) {
            $errors[] = 'Not registered for this course: ' . implode(', ', array_slice($unknown, 0, 10)) . (count($unknown) > 10 ? '…' : '') . '.';
        }
        $this->done($back, $n . ' score' . ($n === 1 ? '' : 's') . ' imported.' . ($errors ? ' ' . implode(' ', array_slice($errors, 0, 8)) : ''), $errors ? 'warning' : 'success');
    }

    /** submit, hod, dean, approve, publish, return (reason), unlock (reason). */
    public function act($course_id = 0)
    {
        $this->need('tx_results');
        $sem = $this->semester();
        $course = $this->course($course_id);
        if (!$sem || !$course || $this->input->method() !== 'post') {
            show_404();
        }
        $res = $this->tertiary_results->result_row((int) $course['id'], (int) $sem['id']);
        $action = (string) $this->input->post('action');
        $back = (string) $this->input->post('back') === 'list' ? 'tertiary/results?semester=' . (int) $sem['id'] : 'tertiary/results/scores/' . (int) $course['id'] . '?semester=' . (int) $sem['id'];
        $allowed = $this->tertiary_results->actions($res, $course, $this->tertiary_results->reach((int) $this->customlib->getStaffID()), $this->can_flags((int) $course['id'], (int) $sem['id']));
        if (!in_array($action, $allowed, true)) {
            $this->done($back, 'That step is not yours to take now.', 'warning');
        }
        $error = $this->tertiary_results->act($res, $action, (int) $this->customlib->getStaffID(), $this->text('reason', 230));
        $words = array('submit' => 'Sent to the HOD.', 'hod' => 'Approved for the department: sent to the Dean.', 'dean' => 'Approved for the faculty: sent to Senate / Academic Board.',
            'approve' => 'Approved. The exams office can publish it.', 'publish' => 'Published: students see these results, and their GPA and CGPA are worked out.',
            'return' => 'Returned to the lecturer with your reason.', 'unlock' => 'Unlocked: the scores can be changed again.');
        $this->done($back, $error ?: $words[$action], $error ? 'danger' : 'success');
    }

    /** The master mark sheet: students of a programme and level, their courses this semester, GPA and CGPA. */
    public function sheet()
    {
        $this->need('tx_results');
        $sem = $this->semester();
        $prog = (int) $this->input->get('programme');
        $level = (int) $this->input->get('level');
        $p = $this->db->select('p.*, d.name AS department, f.name AS faculty')->from('tx_programmes p')->join('tx_departments d', 'd.id = p.department_id', 'left')
            ->join('tx_faculties f', 'f.id = d.faculty_id', 'left')->where('p.id', $prog)->get()->row_array();
        if (!$sem || !$p || !$level) {
            $this->done('tertiary/results', 'Choose a programme and a level for the mark sheet.', 'warning');
        }
        $scale = $this->tx_grading->scale_for_programme($prog);
        $rows = $this->db->select('r.student_id, st.admission_no, st.firstname, st.middlename, st.lastname, rc.course_id, rc.units, c.code, s.total, s.letter, s.point, s.passed, s.status AS score_status, cr.stage')
            ->from('tx_registrations r')->join('students st', 'st.id = r.student_id')->join('tx_registration_courses rc', 'rc.registration_id = r.id')
            ->join('tx_courses c', 'c.id = rc.course_id')->join('tx_scores s', 's.registration_course_id = rc.id', 'left')
            ->join('tx_course_results cr', 'cr.course_id = rc.course_id AND cr.semester_id = r.semester_id', 'left')
            ->where(array('r.semester_id' => (int) $sem['id'], 'r.programme_id' => $prog, 'r.level_id' => $level))->where('r.status <>', 'draft')
            ->where('rc.dropped_at IS NULL', null, false)->order_by('st.lastname')->order_by('c.code')->get()->result_array();
        $students = $courses = array();
        foreach ($rows as $r) {
            $courses[(int) $r['course_id']] = array('code' => $r['code'], 'units' => (int) $r['units'], 'stage' => $r['stage'] ?: 'draft');
            $sid = (int) $r['student_id'];
            if (!isset($students[$sid])) {
                $students[$sid] = array('matric' => $r['admission_no'], 'name' => strtoupper($r['lastname']) . ', ' . trim($r['firstname'] . ' ' . $r['middlename']), 'cells' => array());
            }
            $students[$sid]['cells'][(int) $r['course_id']] = $r;
        }
        uasort($courses, function ($a, $b) { return strcmp($a['code'], $b['code']); });
        // this semester from the scores (published or not); cumulative from earlier stored results
        $mode = $this->course_registration->setting('cgpa_mode');
        foreach ($students as $sid => &$s) {
            $tcu = $tce = 0;
            $tgp = 0.0;
            $fails = array();
            foreach ($s['cells'] as $c) {
                if ($c['total'] === null || !in_array($c['score_status'], Tertiary_results::COUNTED, true)) {
                    continue;
                }
                $tcu += (int) $c['units'];
                $tgp += (int) $c['units'] * (float) $c['point'];
                $tce += $c['passed'] ? (int) $c['units'] : 0;
                if (!$c['passed']) {
                    $fails[] = $c['code'];
                }
            }
            $prev = $this->db->select('sr.cum_tcu, sr.cum_tgp, sr.carry_overs')->from('tx_semester_results sr')->join('tx_semesters sm', 'sm.id = sr.semester_id')
                ->join('sessions ss', 'ss.id = sm.session_id')->where('sr.student_id', $sid)->where('sr.semester_id <>', (int) $sem['id'])
                ->where("(ss.session < " . $this->db->escape($sem['session']) . " OR (ss.session = " . $this->db->escape($sem['session']) . " AND sm.number < " . (int) $sem['number'] . "))", null, false)
                ->order_by('ss.session', 'desc')->order_by('sm.number', 'desc')->limit(1)->get()->row_array();
            $cum_tcu = ($prev ? (int) $prev['cum_tcu'] : 0) + $tcu;
            $cum_tgp = ($prev ? (float) $prev['cum_tgp'] : 0) + $tgp;
            $s += array('tcu' => $tcu, 'tce' => $tce, 'tgp' => $tgp, 'gpa' => $tcu ? round($tgp / $tcu, 2) : 0, 'cgpa' => $cum_tcu ? round($cum_tgp / $cum_tcu, 2) : 0,
                'fails' => $fails, 'earlier_carry' => $prev ? $prev['carry_overs'] : '');
        }
        unset($s);
        $this->load->view('tertiary/results/sheet', array('sem' => $sem, 'p' => $p, 'level' => $this->db->select('name')->where('id', $level)->get('tx_levels')->row('name'),
            'courses' => $courses, 'students' => $students, 'scale' => $scale, 'mode' => $mode,
            'school' => $this->db->select('name, address, image')->get('sch_settings')->row_array()));
    }

    public function settings()
    {
        $this->need('tx_results_approve', 'can_edit');
        $this->course_registration->save_setting('cgpa_mode', $this->input->post('cgpa_mode') === 'latest' ? 'latest' : 'all');
        $this->course_registration->save_setting('results_need_fees', $this->input->post('results_need_fees') ? '1' : '0');
        // the CGPA rule changed: every student's results are worked out again
        $n = 0;
        foreach ($this->db->distinct()->select('student_id')->get('tx_semester_results')->result_array() as $r) {
            $this->tertiary_results->recompute_student((int) $r['student_id']);
            $n++;
        }
        $this->done('tertiary/results', 'Results settings saved.' . ($n ? ' ' . $n . ' student' . ($n === 1 ? '\'s' : 's\'') . ' results worked out again.' : ''));
    }
}
