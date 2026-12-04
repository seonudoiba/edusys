<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Pre-degree, JUPEB, IJMB and A-Level (TERTIARY_PLAN.md section 7b). Programmes are subject combinations (grouped
 * into streams); subjects are courses. Internal results use the ordinary results (a pre-degree scale: A 5 … F 0) and
 * give internal direct entry points (the best three subjects). The board's final grades (tx_external_results) give the
 * external points, which decide direct entry: the direct entry list is everyone at or above the minimum. A university
 * running its own pre-degree moves a successful student into a degree programme (the history is kept).
 */
class Tx_predegree
{
    const BOARDS = array('JUPEB' => 'JUPEB', 'IJMB' => 'IJMB', 'A-Level' => 'A-Level (WAEC GCE / Cambridge)', 'NABTEB' => 'NABTEB A-Level', 'Internal' => 'The school\'s own');
    const POINTS = array('A' => 5, 'B' => 4, 'C' => 3, 'D' => 2, 'E' => 1, 'F' => 0);
    const AWARDS = array('Pre-degree', 'JUPEB', 'IJMB', 'A-Level', 'Pre-ND', 'Foundation');
    const STREAMS = array('Science', 'Arts', 'Social Sciences', 'Management', 'Engineering', 'Health Sciences');

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->library(array('Institution', 'Course_registration'));
    }

    /** The school's pre-degree programmes: all of them at a pre-degree college, otherwise those with a pre-degree award. */
    public function programmes()
    {
        $college = Institution::type() === 'pre_degree'; // may query: before the query below is built
        $db = $this->CI->db->select('id, name, code, award, stream, section_id, curriculum_version, first_level_id, school_id, duration_years')->where('active', 1);
        if (!$college) {
            $db->where_in('award', self::AWARDS);
        }
        return $db->order_by('stream')->order_by('name')->get('tx_programmes')->result_array();
    }

    /** Degree programmes a student can move into (not pre-degree ones). */
    public function degree_programmes()
    {
        return $this->CI->db->select('id, name, code, section_id, school_id, first_level_id, duration_years')->where('active', 1)->where_not_in('award', self::AWARDS)
            ->order_by('name')->get('tx_programmes')->result_array();
    }

    public static function points($grade)
    {
        $g = strtoupper(substr(trim((string) $grade), 0, 1));
        return self::POINTS[$g] ?? null;
    }

    /** Students of the pre-degree programmes with internal points, board entry, grades and external points. */
    public function students(array $f)
    {
        $db = $this->CI->db;
        $ids = array_map('intval', array_column($this->programmes(), 'id'));
        if (!$ids) {
            return array();
        }
        if (!empty($f['programme'])) {
            $ids = array_intersect($ids, array((int) $f['programme'])) ?: array(0);
        }
        $db->select('sp.student_id, sp.programme_id, sp.status, st.admission_no, st.firstname, st.middlename, st.lastname, st.gender, st.dob, st.state, st.email, st.mobileno,
                p.name AS programme, p.stream')
            ->from('tx_student_programmes sp')->join('students st', 'st.id = sp.student_id')->join('tx_programmes p', 'p.id = sp.programme_id')
            ->where_in('sp.programme_id', $ids)->where_in('sp.status', array('active', 'completed', 'changed'));
        if (!empty($f['stream'])) {
            $db->where('p.stream', $f['stream']);
        }
        $rows = $db->order_by('p.stream')->order_by('p.name')->order_by('st.admission_no')->get()->result_array();
        // one row per student (the latest pre-degree record)
        $seen = array();
        $rows = array_values(array_filter($rows, function ($r) use (&$seen) { if (isset($seen[$r['student_id']])) { return false; } return $seen[$r['student_id']] = true; }));
        $cands = $grades = array();
        if ($rows) {
            $sids = array_map('intval', array_column($rows, 'student_id'));
            foreach ($db->where_in('student_id', $sids)->order_by('year', 'desc')->get('tx_external_candidates')->result_array() as $c) {
                $cands[(int) $c['student_id']] = $cands[(int) $c['student_id']] ?? $c;
            }
            $cids = array_map(function ($c) { return (int) $c['id']; }, $cands);
            if ($cids) {
                foreach ($db->select('er.*, c.code')->from('tx_external_results er')->join('tx_courses c', 'c.id = er.course_id')->where_in('er.candidate_id', $cids)->order_by('c.code')->get()->result_array() as $g) {
                    $grades[(int) $g['candidate_id']][] = $g;
                }
            }
        }
        $min = (float) $this->CI->course_registration->setting('pd_min_points');
        foreach ($rows as &$r) {
            $c = $cands[(int) $r['student_id']] ?? null;
            $r['candidate'] = $c;
            $r['grades'] = $c ? ($grades[(int) $c['id']] ?? array()) : array();
            $r['external_points'] = $r['grades'] ? self::best3(array_column($r['grades'], 'points')) : null;
            $r['internal_points'] = $this->internal_points((int) $r['student_id']);
            $r['qualifies'] = $r['external_points'] !== null && $r['external_points'] >= $min;
        }
        unset($r);
        return $rows;
    }

    public static function best3(array $points)
    {
        $points = array_map('floatval', $points);
        rsort($points);
        return array_sum(array_slice($points, 0, 3));
    }

    /** The best three subjects' grade points in the published internal results (best attempt per subject). */
    public function internal_points($student_id)
    {
        $best = array();
        $this->CI->load->library('Tertiary_results');
        foreach ($this->CI->tertiary_results->published_history((int) $student_id) as $sem) {
            foreach ((array) ($sem['courses'] ?? array()) as $c) {
                if (!isset($c['course_id'])) {
                    continue;
                }
                $best[(int) $c['course_id']] = max($best[(int) $c['course_id']] ?? 0, (float) ($c['point'] ?? 0));
            }
        }
        return $best ? self::best3($best) : null;
    }

    /** Saves a student's board entry and grades: grades[course id] = letter. @return string|null an error */
    public function save_candidate($student_id, array $p)
    {
        $db = $this->CI->db;
        $board = isset(self::BOARDS[$p['board'] ?? '']) ? $p['board'] : 'JUPEB';
        $year = (int) ($p['year'] ?? 0);
        if ($year < 2000 || $year > (int) date('Y') + 1) {
            return 'Give the examination year.';
        }
        $row = array('candidate_no' => mb_substr(preg_replace('/[^A-Za-z0-9\/-]/', '', (string) ($p['candidate_no'] ?? '')), 0, 30),
            'de_choice' => mb_substr(trim(strip_tags((string) ($p['de_choice'] ?? ''))), 0, 150) ?: null,
            'de_institution' => mb_substr(trim(strip_tags((string) ($p['de_institution'] ?? ''))), 0, 150) ?: null, 'updated_at' => date('Y-m-d H:i:s'));
        $key = array('student_id' => (int) $student_id, 'board' => $board, 'year' => $year);
        $have = $db->where($key)->get('tx_external_candidates')->row_array();
        if ($have) {
            $db->where('id', (int) $have['id'])->update('tx_external_candidates', $row);
            $cid = (int) $have['id'];
        } else {
            $db->insert('tx_external_candidates', $key + $row + array('created_at' => date('Y-m-d H:i:s')));
            $cid = (int) $db->insert_id();
        }
        foreach ((array) ($p['grades'] ?? array()) as $course_id => $grade) {
            $this->put_grade($cid, (int) $course_id, (string) $grade);
        }
        return null;
    }

    /** Sets (or clears, when empty) a board grade. */
    public function put_grade($candidate_id, $course_id, $grade)
    {
        $db = $this->CI->db;
        $grade = strtoupper(trim($grade));
        $key = array('candidate_id' => (int) $candidate_id, 'course_id' => (int) $course_id);
        if ($grade === '') {
            $db->where($key)->delete('tx_external_results');
            return true;
        }
        $points = self::points($grade);
        if ($points === null) {
            return false;
        }
        if ($db->where($key)->count_all_results('tx_external_results')) {
            $db->where($key)->update('tx_external_results', array('grade' => substr($grade, 0, 4), 'points' => $points));
        } else {
            $db->insert('tx_external_results', $key + array('grade' => substr($grade, 0, 4), 'points' => $points, 'created_at' => date('Y-m-d H:i:s')));
        }
        return true;
    }

    /** The subjects of a combination (its curriculum). */
    public function subjects($programme_id)
    {
        $version = (string) $this->CI->db->select('curriculum_version')->where('id', (int) $programme_id)->get('tx_programmes')->row('curriculum_version');
        return $this->CI->db->select('c.id, c.code, c.title')->from('tx_programme_courses pc')->join('tx_courses c', 'c.id = pc.course_id')
            ->where(array('pc.programme_id' => (int) $programme_id, 'pc.curriculum_version' => $version))->group_by(array('c.id', 'c.code', 'c.title'))->order_by('c.code')->get()->result_array();
    }

    /**
     * Registers every active student of the pre-degree programmes for their combination's subjects in the current
     * semester (approved), skipping those registered already. @return array [registered, skipped, error]
     */
    public function register_all()
    {
        $db = $this->CI->db;
        $sem = $this->CI->course_registration->current_semester();
        if (!$sem) {
            return array(0, 0, 'Set the current semester first.');
        }
        $done = $skipped = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($this->programmes() as $p) {
            $version = (string) $p['curriculum_version'];
            foreach ($db->select('student_id, current_level_id')->where(array('programme_id' => (int) $p['id'], 'status' => 'active'))->get('tx_student_programmes')->result_array() as $sp) {
                if ($db->where(array('student_id' => (int) $sp['student_id'], 'semester_id' => (int) $sem['id']))->count_all_results('tx_registrations')) {
                    $skipped++;
                    continue;
                }
                $courses = $db->select('c.id, c.credit_units, pc.kind')->from('tx_programme_courses pc')->join('tx_courses c', 'c.id = pc.course_id')
                    ->where(array('pc.programme_id' => (int) $p['id'], 'pc.curriculum_version' => $version, 'pc.level_id' => (int) $sp['current_level_id'], 'pc.semester_number' => (int) $sem['number']))
                    ->get()->result_array();
                if (!$courses) {
                    $skipped++;
                    continue;
                }
                $db->insert('tx_registrations', array('student_id' => (int) $sp['student_id'], 'semester_id' => (int) $sem['id'], 'programme_id' => (int) $p['id'],
                    'level_id' => (int) $sp['current_level_id'], 'status' => 'approved', 'total_units' => array_sum(array_column($courses, 'credit_units')), 'is_late' => 0,
                    'submitted_at' => $now, 'approved_at' => $now, 'approved_by' => (int) $this->CI->customlib->getStaffID() ?: null, 'updated_at' => $now, 'created_at' => $now));
                $rid = (int) $db->insert_id();
                foreach ($courses as $c) {
                    $db->insert('tx_registration_courses', array('registration_id' => $rid, 'course_id' => (int) $c['id'], 'kind' => $c['kind'] === 'elective' ? 'elective' : 'compulsory',
                        'units' => (int) $c['credit_units'], 'added_at' => $now, 'created_at' => $now));
                }
                $done++;
            }
        }
        return array($done, $skipped, null);
    }

    /**
     * Moves a student who finished pre-degree into a degree programme at a level: their class and section this
     * session become the programme's, and the programme record changes (the pre-degree record is kept, marked).
     * @return string|null an error
     */
    public function progress($student_id, $programme_id, $level_id)
    {
        $db = $this->CI->db;
        $p = $db->where('id', (int) $programme_id)->get('tx_programmes')->row_array();
        $level = $db->where('id', (int) $level_id)->get('tx_levels')->row_array();
        if (!$p || !$level || in_array($p['award'], self::AWARDS, true)) {
            return 'Choose a degree programme and its level.';
        }
        $this->CI->institution->sync_programme((int) $p['id']);
        $p = $db->where('id', (int) $p['id'])->get('tx_programmes')->row_array();
        $class_id = (int) $level['class_id'] ?: (int) $this->CI->institution->sync_level((int) $level['id']);
        if (!$db->where(array('class_id' => $class_id, 'section_id' => (int) $p['section_id']))->count_all_results('class_sections')) {
            return $p['name'] . ' does not run in ' . $level['name'] . '.';
        }
        $session = (int) $this->CI->setting_model->getCurrentSession();
        $old = $db->where(array('student_id' => (int) $student_id, 'status' => 'active'))->order_by('id', 'desc')->get('tx_student_programmes')->row_array();
        if (!$db->where(array('student_id' => (int) $student_id, 'session_id' => $session))->count_all_results('student_session')) {
            return 'The student is not in this session.';
        }
        $db->where(array('student_id' => (int) $student_id, 'session_id' => $session))->update('student_session', array('class_id' => $class_id, 'section_id' => (int) $p['section_id']));
        $this->CI->institution->sync_student((int) $student_id, $session, 'pre_degree');
        if ($old) {
            $db->where('id', (int) $old['id'])->update('tx_student_programmes', array('status_reason' => 'Completed pre-degree; moved to ' . $p['name'], 'updated_at' => date('Y-m-d H:i:s')));
        }
        return null;
    }
}
