<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Course evaluation: while the school has it open, a student rates each course they registered for this semester
 * (the school's questions, 1 to 5) with an optional comment, once per course. The answers are stored without the
 * student (tx_eval_responses); who has answered is kept apart (tx_eval_done) only to stop a second answer. Reports
 * show averages per course and lecturer, and the comments, only from a minimum number of answers so no one is singled
 * out. Lecturers see their courses, HODs their department, Deans their faculty, the exams office everything.
 */
class Tx_evaluation
{
    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->library('Course_registration');
    }

    public function is_open()
    {
        return $this->CI->course_registration->setting('eval_open') === '1';
    }

    public function min_responses()
    {
        return max(1, (int) $this->CI->course_registration->setting('eval_min_responses'));
    }

    public function questions($all = false)
    {
        $db = $this->CI->db;
        if (!$all) {
            $db->where('active', 1);
        }
        return $db->order_by('sort')->order_by('id')->get('tx_eval_questions')->result_array();
    }

    /** Replaces the active questions from lines, keeping the ids (and past answers) of those whose text stays. */
    public function save_questions($text)
    {
        $db = $this->CI->db;
        $want = array_values(array_unique(array_filter(array_map(function ($l) { return mb_substr(trim(strip_tags($l)), 0, 255); }, preg_split('/\r\n|\r|\n/', (string) $text)), 'strlen')));
        $have = array();
        foreach ($this->questions(true) as $q) {
            $have[$q['text']] = (int) $q['id'];
        }
        foreach ($have as $t => $id) {
            if (!in_array($t, $want, true)) {
                $db->where('id', $id)->update('tx_eval_questions', array('active' => 0));
            }
        }
        foreach ($want as $i => $t) {
            if (isset($have[$t])) {
                $db->where('id', $have[$t])->update('tx_eval_questions', array('active' => 1, 'sort' => $i));
            } else {
                $db->insert('tx_eval_questions', array('text' => $t, 'sort' => $i, 'active' => 1));
            }
        }
        return count($want);
    }

    /** A student's courses this semester with whether they evaluated each. */
    public function student_courses($student_id, $semester_id)
    {
        $db = $this->CI->db;
        $rows = $db->select('c.id, c.code, c.title')->from('tx_registration_courses rc')->join('tx_registrations r', 'r.id = rc.registration_id')->join('tx_courses c', 'c.id = rc.course_id')
            ->where(array('r.student_id' => (int) $student_id, 'r.semester_id' => (int) $semester_id))->where('r.status <>', 'draft')->where('rc.dropped_at IS NULL', null, false)
            ->group_by(array('c.id', 'c.code', 'c.title'))->order_by('c.code')->get()->result_array();
        $done = array_flip(array_map('intval', array_column($db->select('course_id')->where(array('student_id' => (int) $student_id, 'semester_id' => (int) $semester_id))->get('tx_eval_done')->result_array(), 'course_id')));
        foreach ($rows as &$r) {
            $r['done'] = isset($done[(int) $r['id']]);
        }
        unset($r);
        return $rows;
    }

    /** Saves a student's answers for a course. @return string|null an error */
    public function submit($student_id, array $sem, $course_id, array $answers, $comment)
    {
        $db = $this->CI->db;
        if (!$this->is_open()) {
            return 'Course evaluation is closed.';
        }
        $course = null;
        foreach ($this->student_courses((int) $student_id, (int) $sem['id']) as $c) {
            if ((int) $c['id'] === (int) $course_id) {
                $course = $c;
            }
        }
        if (!$course) {
            return 'You are not registered for this course this semester.';
        }
        if ($course['done']) {
            return 'You have evaluated ' . $course['code'] . ' already.';
        }
        $out = array();
        foreach ($this->questions() as $q) {
            $v = (int) ($answers[$q['id']] ?? 0);
            if ($v < 1 || $v > 5) {
                return 'Answer every question (1 to 5).';
            }
            $out[(int) $q['id']] = $v;
        }
        $lead = $db->select('staff_id')->where(array('semester_id' => (int) $sem['id'], 'course_id' => (int) $course_id))->order_by("role = 'lead'", 'desc', false)->get('tx_course_allocations')->row('staff_id');
        // only the date: no time that could be matched with a sign-in
        $db->insert('tx_eval_responses', array('semester_id' => (int) $sem['id'], 'course_id' => (int) $course_id, 'staff_id' => $lead ? (int) $lead : null,
            'answers' => json_encode($out), 'comment' => mb_substr(trim(strip_tags((string) $comment)), 0, 2000) ?: null, 'created_at' => date('Y-m-d')));
        $db->insert('tx_eval_done', array('semester_id' => (int) $sem['id'], 'course_id' => (int) $course_id, 'student_id' => (int) $student_id));
        return null;
    }

    /**
     * Courses of a semester with answers and averages. $scope: null = every course; otherwise [departments, faculties,
     * staff id] the viewer may see (their department's or faculty's courses, or those allocated to them).
     */
    public function report($semester_id, $scope = null)
    {
        $db = $this->CI->db;
        $rows = $db->select('r.course_id, r.answers, c.code, c.title, c.department_id, d.faculty_id')->from('tx_eval_responses r')->join('tx_courses c', 'c.id = r.course_id')
            ->join('tx_departments d', 'd.id = c.department_id', 'left')->where('r.semester_id', (int) $semester_id)->get()->result_array();
        $mine = array();
        if ($scope !== null && $scope[2]) {
            $mine = array_flip(array_map('intval', array_column($db->select('course_id')->where(array('semester_id' => (int) $semester_id, 'staff_id' => (int) $scope[2]))->get('tx_course_allocations')->result_array(), 'course_id')));
        }
        $out = array();
        foreach ($rows as $r) {
            if ($scope !== null && !in_array((int) $r['department_id'], $scope[0], true) && !in_array((int) $r['faculty_id'], $scope[1], true) && !isset($mine[(int) $r['course_id']])) {
                continue;
            }
            $k = (int) $r['course_id'];
            $out[$k] = $out[$k] ?? array('course_id' => $k, 'code' => $r['code'], 'title' => $r['title'], 'n' => 0, 'sum' => 0, 'count' => 0);
            $out[$k]['n']++;
            foreach (json_decode((string) $r['answers'], true) ?: array() as $v) {
                $out[$k]['sum'] += (int) $v;
                $out[$k]['count']++;
            }
        }
        foreach ($out as &$o) {
            $o['average'] = $o['count'] ? round($o['sum'] / $o['count'], 2) : null;
        }
        unset($o);
        usort($out, function ($a, $b) { return strcmp($a['code'], $b['code']); });
        return $out;
    }

    /** One course's answers: per question average and spread (1–5), comments, the lecturers rated. */
    public function course_detail($semester_id, $course_id)
    {
        $db = $this->CI->db;
        $rows = $db->select('r.answers, r.comment, s.name, s.surname')->from('tx_eval_responses r')->join('staff s', 's.id = r.staff_id', 'left')
            ->where(array('r.semester_id' => (int) $semester_id, 'r.course_id' => (int) $course_id))->get()->result_array();
        $questions = array();
        foreach ($this->questions(true) as $q) {
            $questions[(int) $q['id']] = array('text' => $q['text'], 'spread' => array(1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0), 'sum' => 0, 'n' => 0);
        }
        $comments = $lecturers = array();
        foreach ($rows as $r) {
            foreach (json_decode((string) $r['answers'], true) ?: array() as $qid => $v) {
                if (isset($questions[(int) $qid])) {
                    $questions[(int) $qid]['spread'][(int) $v]++;
                    $questions[(int) $qid]['sum'] += (int) $v;
                    $questions[(int) $qid]['n']++;
                }
            }
            if ($r['comment']) {
                $comments[] = $r['comment'];
            }
            if ($r['name']) {
                $lecturers[trim($r['name'] . ' ' . $r['surname'])] = true;
            }
        }
        shuffle($comments); // no order that follows when they were given
        return array('n' => count($rows), 'questions' => array_filter($questions, function ($q) { return $q['n'] > 0; }), 'comments' => $comments, 'lecturers' => array_keys($lecturers));
    }

    /** Registered students of a course this semester (for the response rate). */
    public function registered($semester_id, $course_id)
    {
        return (int) $this->CI->db->from('tx_registration_courses rc')->join('tx_registrations r', 'r.id = rc.registration_id')
            ->where(array('rc.course_id' => (int) $course_id, 'r.semester_id' => (int) $semester_id))->where('r.status <>', 'draft')->where('rc.dropped_at IS NULL', null, false)->count_all_results();
    }
}
