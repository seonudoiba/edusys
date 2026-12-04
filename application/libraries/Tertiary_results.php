<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Results of a higher institution (TERTIARY_PLAN.md section 5).
 *
 * Scores: a registered course (tx_registration_courses) gets a CA and an exam score, out of the course's
 * split; the total gives the grade and grade point from the programme's scale (Tx_grading). Statuses:
 * absent and malpractice count as F, sick and incomplete are not counted. Every change is logged.
 *
 * A course's results in a semester move draft → submitted (lecturer) → hod_approved → dean_approved →
 * approved (Senate / Academic Board) → published (exams office). Scores change only in draft; any step can
 * return them to draft with a reason, and the exams office can unlock approved or published results.
 *
 * Students see published courses only. When a course is published or unlocked, the semester results of
 * its students are worked out again (recompute_student): TCU (units registered and counted), TCE (units
 * passed), TGP (units × grade point: FUNAAB's "Point"), GPA = TGP / TCU, and the cumulative CGPA over every
 * semester (all attempts, or the latest attempt of a course: the cgpa_mode setting); the standing
 * (probation below the scale's CGPA, withdrawal after two probations in a row) and the carry-overs left.
 */
class Tertiary_results
{
    const STAGES = array('draft' => 'Lecturer entering scores', 'submitted' => 'Waiting for the HOD', 'hod_approved' => 'Waiting for the Dean',
        'dean_approved' => 'Waiting for Senate / Academic Board', 'approved' => 'Approved, not published', 'published' => 'Published');
    const SCORE_STATUSES = array('normal' => 'Normal', 'absent' => 'Absent (F)', 'malpractice' => 'Malpractice (F)', 'sick' => 'Sick (not counted)', 'incomplete' => 'Incomplete (not counted)');
    const COUNTED = array('normal', 'absent', 'malpractice');
    const MUST_PASS = array('core', 'required', 'general');

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->library('Tx_grading');
    }

    // ------------------------------------------------------------------ a course's results

    public function result_row($course_id, $semester_id, $create = true)
    {
        $db = $this->CI->db;
        $row = $db->where(array('course_id' => (int) $course_id, 'semester_id' => (int) $semester_id))->get('tx_course_results')->row_array();
        if (!$row && $create) {
            $db->insert('tx_course_results', array('course_id' => (int) $course_id, 'semester_id' => (int) $semester_id, 'stage' => 'draft', 'created_at' => date('Y-m-d H:i:s')));
            $row = $db->where('id', (int) $db->insert_id())->get('tx_course_results')->row_array();
        }
        return $row ?: null;
    }

    /** The students registered for a course in a semester (submitted or approved registrations), with their scores. */
    public function course_students($course_id, $semester_id)
    {
        return $this->CI->db->select('rc.id AS rc_id, rc.units, rc.kind, r.student_id, r.programme_id, r.status AS reg_status, st.admission_no, st.firstname, st.middlename, st.lastname,
                p.name AS programme, l.name AS level, s.id AS score_id, s.ca_score, s.exam_score, s.total, s.letter, s.point, s.status AS score_status', false)
            ->from('tx_registration_courses rc')->join('tx_registrations r', 'r.id = rc.registration_id')->join('students st', 'st.id = r.student_id')
            ->join('tx_programmes p', 'p.id = r.programme_id', 'left')->join('tx_levels l', 'l.id = r.level_id', 'left')
            ->join('tx_scores s', 's.registration_course_id = rc.id', 'left')
            ->where(array('rc.course_id' => (int) $course_id, 'r.semester_id' => (int) $semester_id))->where('r.status <>', 'draft')
            ->where('rc.dropped_at IS NULL', null, false)->order_by('st.lastname')->order_by('st.firstname')->get()->result_array();
    }

    /**
     * Saves scores: rc_id => [ca, exam, status]. Only while the course's results are a draft. Empty CA and exam
     * leave a score unentered. @return array [saved, errors]
     */
    public function save_scores(array $course, $semester_id, array $input, $staff_id, $source = 'entry')
    {
        $db = $this->CI->db;
        $res = $this->result_row((int) $course['id'], $semester_id);
        if ($res['stage'] !== 'draft') {
            return array(0, array('These results are ' . strtolower(self::STAGES[$res['stage']]) . ': scores can\'t change now.'));
        }
        $students = array();
        foreach ($this->course_students((int) $course['id'], $semester_id) as $s) {
            $students[(int) $s['rc_id']] = $s;
        }
        $saved = 0;
        $errors = array();
        $now = date('Y-m-d H:i:s');
        foreach ($input as $rc_id => $v) {
            $rc_id = (int) $rc_id;
            if (!isset($students[$rc_id])) {
                continue;
            }
            $st = $students[$rc_id];
            $who = $st['admission_no'];
            $status = isset(self::SCORE_STATUSES[$v['status'] ?? 'normal']) ? $v['status'] : 'normal';
            $ca = trim((string) ($v['ca'] ?? ''));
            $exam = trim((string) ($v['exam'] ?? ''));
            if ($ca === '' && $exam === '' && $status === 'normal') {
                continue; // not entered yet
            }
            foreach (array('CA' => array($ca, (int) $course['ca_max']), 'Exam' => array($exam, (int) $course['exam_max'])) as $label => $pair) {
                if ($pair[0] !== '' && (!is_numeric($pair[0]) || (float) $pair[0] < 0 || (float) $pair[0] > $pair[1])) {
                    $errors[] = $who . ': ' . $label . ' must be a number from 0 to ' . $pair[1] . '.';
                    continue 2;
                }
            }
            $ca_v = $ca === '' ? null : round((float) $ca, 2);
            $ex_v = $exam === '' ? null : round((float) $exam, 2);
            $total = round((float) $ca_v + (float) $ex_v, 2);
            $scale = $this->CI->tx_grading->scale_for_programme((int) $st['programme_id']);
            list($letter, $point, $passed) = $scale ? Tx_grading::grade($scale, $total) : array('', 0.0, 0);
            if (in_array($status, array('absent', 'malpractice'), true)) {
                list($letter, $point, $passed) = array('F', 0.0, 0);
            } elseif (in_array($status, array('sick', 'incomplete'), true)) {
                list($letter, $point, $passed) = array($status === 'sick' ? 'S' : 'I', 0.0, 0);
            }
            $row = array('ca_score' => $ca_v, 'exam_score' => $ex_v, 'total' => $total, 'letter' => $letter, 'point' => $point, 'passed' => $passed,
                'status' => $status, 'entered_by' => (int) $staff_id, 'updated_at' => $now);
            if ($st['score_id']) {
                $before = array('ca_score' => $st['ca_score'], 'exam_score' => $st['exam_score'], 'status' => $st['score_status']);
                $db->where('id', (int) $st['score_id'])->update('tx_scores', $row);
                $score_id = (int) $st['score_id'];
            } else {
                $before = array('ca_score' => null, 'exam_score' => null, 'status' => null);
                $db->insert('tx_scores', $row + array('registration_course_id' => $rc_id, 'created_at' => $now));
                $score_id = (int) $db->insert_id();
            }
            foreach ($before as $field => $old) {
                $new = $row[$field];
                if ((string) $old !== (string) $new && !(is_numeric($old) && is_numeric($new) && (float) $old === (float) $new)) {
                    $db->insert('tx_scores_audit', array('score_id' => $score_id, 'registration_course_id' => $rc_id, 'field' => $field,
                        'before' => $old === null ? null : (string) $old, 'after' => $new === null ? null : (string) $new, 'staff_id' => (int) $staff_id,
                        'source' => $source, 'created_at' => $now));
                }
            }
            $saved++;
        }
        return array($saved, $errors);
    }

    // ------------------------------------------------------------------ CBT exams into the scores

    /** A course's students this semester: student_session id (in the semester's session) => [rc_id, student row]. */
    private function cbt_students(array $course, array $sem)
    {
        $students = $this->course_students((int) $course['id'], (int) $sem['id']);
        $by_student = array();
        foreach ($students as $s) {
            $by_student[(int) $s['student_id']] = $s;
        }
        $out = array();
        if ($by_student) {
            foreach ($this->CI->db->select('id, student_id')->where('session_id', (int) $sem['session_id'])->where_in('student_id', array_keys($by_student))->get('student_session')->result_array() as $ss) {
                $out[(int) $ss['id']] = $by_student[(int) $ss['student_id']];
            }
        }
        return $out;
    }

    /** CBT exams of the semester's session that the course's students sat: [id, exam, from, sat, scored]. */
    public function cbt_exams(array $course, array $sem)
    {
        $ss = $this->cbt_students($course, $sem);
        if (!$ss) {
            return array();
        }
        return $this->CI->db->select('o.id, o.exam, o.exam_from, COUNT(os.id) AS sat, SUM(os.score IS NOT NULL) AS scored', false)->from('onlineexam_students os')
            ->join('onlineexam o', 'o.id = os.onlineexam_id')->where_in('os.student_session_id', array_keys($ss))->where('o.session_id', (int) $sem['session_id'])
            ->group_by(array('o.id', 'o.exam', 'o.exam_from'))->order_by('o.exam_from', 'desc')->get()->result_array();
    }

    /**
     * Puts a CBT exam's scores into the course's CA or exam column: scaled to the column's maximum (score / max x
     * column) or as scored. The other column is kept; students who did not sit it are left as they are.
     * @return array [saved, errors, not sat]
     */
    public function cbt_pull(array $course, array $sem, $exam_id, $column, $scale, $staff_id)
    {
        $column = $column === 'exam' ? 'exam' : 'ca';
        $max = (int) ($column === 'exam' ? $course['exam_max'] : $course['ca_max']);
        $ss = $this->cbt_students($course, $sem);
        $input = array();
        $sat = 0;
        if ($ss) {
            foreach ($this->CI->db->select('student_session_id, score, max_score')->where('onlineexam_id', (int) $exam_id)->where_in('student_session_id', array_keys($ss))
                ->where('score IS NOT NULL', null, false)->get('onlineexam_students')->result_array() as $r) {
                $s = $ss[(int) $r['student_session_id']];
                $value = $scale ? ((float) $r['max_score'] > 0 ? (float) $r['score'] / (float) $r['max_score'] * $max : 0.0) : (float) $r['score'];
                $value = max(0, round($value, 2));
                $input[(int) $s['rc_id']] = array('ca' => $column === 'ca' ? (string) $value : (string) $s['ca_score'], 'exam' => $column === 'exam' ? (string) $value : (string) $s['exam_score'],
                    'status' => $s['score_status'] && !in_array($s['score_status'], array('absent'), true) ? $s['score_status'] : 'normal');
                $sat++;
            }
        }
        list($n, $errors) = $this->save_scores($course, (int) $sem['id'], $input, $staff_id, 'cbt');
        return array($n, $errors, count($ss) - $sat);
    }

    // ------------------------------------------------------------------ the approval chain

    /** Who a member of staff is for results: departments they head, faculties they lead as Dean. */
    public function reach($staff_id)
    {
        $db = $this->CI->db;
        return array(
            'heads' => array_map('intval', array_column($db->select('id')->where('hod_staff_id', (int) $staff_id)->get('tx_departments')->result_array(), 'id')),
            'deans' => array_map('intval', array_column($db->select('id')->where('dean_staff_id', (int) $staff_id)->get('tx_faculties')->result_array(), 'id')),
        );
    }

    /**
     * What this member of staff may do to a course's results now. $can: enter (allocated or may enter any),
     * all (an admin: may act as HOD or Dean anywhere), approve (Senate / publishing / unlocking).
     * @return string[] of submit, hod, dean, approve, publish, return, unlock
     */
    public function actions(array $res, array $course, array $reach, array $can)
    {
        $hod = $can['all'] || in_array((int) $course['department_id'], $reach['heads'], true);
        $dean = $can['all'] || $can['approve'] || in_array((int) $course['faculty_id'], $reach['deans'], true);
        $out = array();
        switch ($res['stage']) {
            case 'draft': if ($can['enter']) { $out[] = 'submit'; } break;
            case 'submitted': if ($hod) { $out = array('hod', 'return'); } break;
            case 'hod_approved': if ($dean) { $out = array('dean', 'return'); } break;
            case 'dean_approved': if ($can['approve']) { $out = array('approve', 'return'); } break;
            case 'approved': if ($can['approve']) { $out = array('publish', 'unlock'); } break;
            case 'published': if ($can['approve']) { $out = array('unlock'); } break;
        }
        return $out;
    }

    /** Moves a course's results along (or back). @return string|null an error */
    public function act(array $res, $action, $staff_id, $reason = '')
    {
        $db = $this->CI->db;
        $now = date('Y-m-d H:i:s');
        $next = array('submit' => array('draft', 'submitted', 'submitted'), 'hod' => array('submitted', 'hod_approved', 'hod'), 'dean' => array('hod_approved', 'dean_approved', 'dean'),
            'approve' => array('dean_approved', 'approved', 'approved'), 'publish' => array('approved', 'published', 'published'));
        if (isset($next[$action])) {
            list($from, $to, $who) = $next[$action];
            if ($res['stage'] !== $from) {
                return 'These results are not at that step any more.';
            }
            if ($action === 'submit') {
                $missing = 0;
                foreach ($this->course_students((int) $res['course_id'], (int) $res['semester_id']) as $s) {
                    $missing += $s['score_id'] ? 0 : 1;
                }
                if ($missing) {
                    return $missing . ' student' . ($missing === 1 ? ' has' : 's have') . ' no score yet. Enter a score or a status (absent, sick...) for everyone.';
                }
            }
            $db->where('id', (int) $res['id'])->update('tx_course_results', array('stage' => $to, $who . '_by' => (int) $staff_id, $who . '_at' => $now, 'note' => null, 'updated_at' => $now));
            if ($to === 'published') {
                $this->recompute_course((int) $res['course_id'], (int) $res['semester_id']);
            }
            return null;
        }
        if ($action === 'return' || $action === 'unlock') {
            if (trim($reason) === '') {
                return 'Give the reason.';
            }
            $was_published = $res['stage'] === 'published';
            $db->where('id', (int) $res['id'])->update('tx_course_results', array('stage' => 'draft', 'note' => ucfirst($action === 'return' ? 'returned' : 'unlocked') . ': ' . mb_substr($reason, 0, 230),
                'hod_by' => null, 'hod_at' => null, 'dean_by' => null, 'dean_at' => null, 'approved_by' => null, 'approved_at' => null, 'published_by' => null, 'published_at' => null, 'updated_at' => $now));
            $db->insert('tx_scores_audit', array('score_id' => 0, 'registration_course_id' => 0, 'field' => 'stage', 'before' => $res['stage'], 'after' => 'draft',
                'staff_id' => (int) $staff_id, 'source' => $action, 'note' => 'course ' . (int) $res['course_id'] . ', semester ' . (int) $res['semester_id'] . ': ' . mb_substr($reason, 0, 200), 'created_at' => $now));
            if ($was_published) {
                $this->recompute_course((int) $res['course_id'], (int) $res['semester_id']);
            }
            return null;
        }
        return 'Unknown action.';
    }

    // ------------------------------------------------------------------ semester results

    public function recompute_course($course_id, $semester_id)
    {
        foreach (array_unique(array_column($this->course_students($course_id, $semester_id), 'student_id')) as $sid) {
            $this->recompute_student((int) $sid);
        }
    }

    /**
     * A student's courses with published results, semester by semester in order (session, then semester number):
     * [semester rows with session, name, number, level, programme_id, courses [code, title, units, point, grade, ...]].
     */
    public function published_history($student_id)
    {
        $db = $this->CI->db;
        $rows = $db->select('r.id AS reg_id, r.semester_id, r.programme_id, r.level_id, sem.name AS semester, sem.number, ss.session, ss.id AS session_id, l.name AS level,
                rc.id AS rc_id, rc.units, rc.kind AS reg_kind, c.id AS course_id, c.code, c.title, c.kind AS course_kind, s.total, s.letter, s.point, s.passed, s.status AS score_status', false)
            ->from('tx_registrations r')->join('tx_semesters sem', 'sem.id = r.semester_id')->join('sessions ss', 'ss.id = sem.session_id', 'left')
            ->join('tx_levels l', 'l.id = r.level_id', 'left')
            ->join('tx_registration_courses rc', 'rc.registration_id = r.id')->join('tx_courses c', 'c.id = rc.course_id')
            ->join('tx_scores s', 's.registration_course_id = rc.id')
            ->join('tx_course_results cr', "cr.course_id = rc.course_id AND cr.semester_id = r.semester_id AND cr.stage = 'published'")
            ->where('r.student_id', (int) $student_id)->where('r.status <>', 'draft')->where('rc.dropped_at IS NULL', null, false)
            ->order_by('ss.session')->order_by('sem.number')->order_by('c.code')->get()->result_array();
        $out = array();
        foreach ($rows as $r) {
            $k = (int) $r['semester_id'];
            if (!isset($out[$k])) {
                $out[$k] = array('semester_id' => $k, 'semester' => $r['semester'], 'number' => (int) $r['number'], 'session' => $r['session'], 'session_id' => (int) $r['session_id'],
                    'level' => $r['level'], 'level_id' => (int) $r['level_id'], 'programme_id' => (int) $r['programme_id'], 'courses' => array());
            }
            $out[$k]['courses'][] = $r;
        }
        return array_values($out);
    }

    /** Works out and stores every semester result of a student from their published courses. */
    public function recompute_student($student_id)
    {
        $db = $this->CI->db;
        $this->CI->load->library('Course_registration');
        $mode = $this->CI->course_registration->setting('cgpa_mode') === 'latest' ? 'latest' : 'all';
        $hist = $this->published_history($student_id);
        $cum = array('tcu' => 0, 'tce' => 0, 'tgp' => 0.0);
        $latest = array(); // course id => [units, units x point, passed]
        $failed = array(); // course id => code (must-pass courses not passed yet)
        $kept = array();
        $prev_probation = false;
        foreach ($hist as $sem) {
            $scale = $this->CI->tx_grading->scale_for_programme($sem['programme_id']);
            $tcu = $tce = 0;
            $tgp = 0.0;
            foreach ($sem['courses'] as $c) {
                if (!in_array($c['score_status'], self::COUNTED, true)) {
                    continue;
                }
                $u = (int) $c['units'];
                $gp = $u * (float) $c['point'];
                $tcu += $u;
                $tgp += $gp;
                $tce += $c['passed'] ? $u : 0;
                $latest[(int) $c['course_id']] = array($u, $gp, (int) $c['passed']);
                if ($c['passed']) {
                    unset($failed[(int) $c['course_id']]);
                } elseif (in_array($c['course_kind'], self::MUST_PASS, true) || $c['reg_kind'] === 'carry_over') {
                    $failed[(int) $c['course_id']] = $c['code'];
                }
            }
            if ($mode === 'all') {
                $cum['tcu'] += $tcu;
                $cum['tce'] += $tce;
                $cum['tgp'] += $tgp;
            } else {
                $cum = array('tcu' => 0, 'tce' => 0, 'tgp' => 0.0);
                foreach ($latest as $l) {
                    $cum['tcu'] += $l[0];
                    $cum['tgp'] += $l[1];
                    $cum['tce'] += $l[2] ? $l[0] : 0;
                }
            }
            $gpa = $tcu ? round($tgp / $tcu, 2) : 0;
            $cgpa = $cum['tcu'] ? round($cum['tgp'] / $cum['tcu'], 2) : 0;
            $probation = $scale && (float) $scale['probation_cgpa'] > 0 && $cum['tcu'] > 0 && $cgpa < (float) $scale['probation_cgpa'];
            $standing = $probation ? ($prev_probation ? 'withdrawal' : 'probation') : 'good';
            $prev_probation = $probation;
            $row = array('programme_id' => $sem['programme_id'], 'level_id' => $sem['level_id'], 'tcu' => $tcu, 'tce' => $tce, 'tgp' => round($tgp, 2), 'gpa' => $gpa,
                'cum_tcu' => $cum['tcu'], 'cum_tce' => $cum['tce'], 'cum_tgp' => round($cum['tgp'], 2), 'cgpa' => $cgpa, 'standing' => $standing,
                'carry_overs' => mb_substr(implode(', ', $failed), 0, 500), 'computed_at' => date('Y-m-d H:i:s'));
            $have = $db->select('id')->where(array('student_id' => (int) $student_id, 'semester_id' => $sem['semester_id']))->get('tx_semester_results')->row_array();
            if ($have) {
                $db->where('id', (int) $have['id'])->update('tx_semester_results', $row);
            } else {
                $db->insert('tx_semester_results', $row + array('student_id' => (int) $student_id, 'semester_id' => $sem['semester_id'], 'created_at' => date('Y-m-d H:i:s')));
            }
            $kept[] = $sem['semester_id'];
        }
        // semesters with no published course any more (unlocked) lose their result
        $db->where('student_id', (int) $student_id);
        if ($kept) {
            $db->where_not_in('semester_id', $kept);
        }
        $db->delete('tx_semester_results');
    }

    // ------------------------------------------------------------------ what other parts need

    /**
     * Carry-overs for a semester's registration: must-pass courses failed (published) with that semester's
     * number and not passed since. @return array course id => course row
     */
    public function carry_overs($student_id, $semester_number)
    {
        $state = array();
        foreach ($this->published_history($student_id) as $sem) {
            foreach ($sem['courses'] as $c) {
                if (!in_array($c['score_status'], self::COUNTED, true)) {
                    continue;
                }
                $must = in_array($c['course_kind'], self::MUST_PASS, true) || $c['reg_kind'] === 'carry_over';
                $state[(int) $c['course_id']] = $c['passed'] ? null : ($must ? $c : null);
            }
        }
        $ids = array_keys(array_filter($state));
        if (!$ids) {
            return array();
        }
        $out = array();
        foreach ($this->CI->db->select('c.id AS course_id, c.code, c.title, c.credit_units, c.semester_number, c.level_id, l.name AS level_name, l.rank')
            ->from('tx_courses c')->join('tx_levels l', 'l.id = c.level_id', 'left')->where_in('c.id', $ids)->get()->result_array() as $c) {
            if ((int) $c['semester_number'] === (int) $semester_number) {
                $out[(int) $c['course_id']] = $c;
            }
        }
        return $out;
    }

    /** Course ids the student has passed (published). */
    public function passed_courses($student_id)
    {
        $ids = array();
        foreach ($this->published_history($student_id) as $sem) {
            foreach ($sem['courses'] as $c) {
                if ($c['passed']) {
                    $ids[] = (int) $c['course_id'];
                }
            }
        }
        return array_values(array_unique($ids));
    }

    /** True when the institution has any published result (prerequisites then need a pass, not only a registration). */
    public function any_published()
    {
        return $this->CI->db->where('stage', 'published')->count_all_results('tx_course_results') > 0;
    }

    /** Everything a statement of result or transcript prints: the student, their programme, the school, the results. */
    public function document_data($student_id)
    {
        $db = $this->CI->db;
        $student = $db->select('id, firstname, middlename, lastname, admission_no, image, gender, dob')->where('id', (int) $student_id)->get('students')->row_array();
        if (!$student) {
            return null;
        }
        $rec = $db->select('sp.*, p.name AS programme, p.award, p.award_title, d.name AS department, f.name AS faculty, l.name AS level, es.session AS entry_session')
            ->from('tx_student_programmes sp')->join('tx_programmes p', 'p.id = sp.programme_id')->join('tx_departments d', 'd.id = p.department_id', 'left')
            ->join('tx_faculties f', 'f.id = d.faculty_id', 'left')->join('tx_levels l', 'l.id = sp.current_level_id', 'left')->join('sessions es', 'es.id = sp.entry_session_id', 'left')
            ->where('sp.student_id', (int) $student_id)->where('sp.status <>', 'changed')->order_by('sp.id', 'desc')->limit(1)->get()->row_array();
        return array('student' => $student, 'rec' => $rec, 'st' => $this->statement($student_id),
            'school' => $db->select('name, address, image, phone, email')->get('sch_settings')->row_array());
    }

    /**
     * A student's statement: sessions → semesters (courses with units, weighted point, grade) and the stored
     * semester results; the latest CGPA and its class of degree.
     */
    public function statement($student_id)
    {
        $db = $this->CI->db;
        $stored = array();
        foreach ($db->where('student_id', (int) $student_id)->get('tx_semester_results')->result_array() as $r) {
            $stored[(int) $r['semester_id']] = $r;
        }
        $sessions = array();
        $last = null;
        foreach ($this->published_history($student_id) as $sem) {
            $sem['result'] = isset($stored[$sem['semester_id']]) ? $stored[$sem['semester_id']] : null;
            $sessions[$sem['session']][] = $sem;
            $last = $sem;
        }
        $cgpa = $last && $last['result'] ? (float) $last['result']['cgpa'] : 0.0;
        $scale = $last ? $this->CI->tx_grading->scale_for_programme($last['programme_id']) : null;
        return array('sessions' => $sessions, 'cgpa' => $cgpa, 'class' => $scale && $last ? Tx_grading::class_for($scale, round($cgpa, 2)) : '',
            'last' => $last, 'scale' => $scale);
    }
}
