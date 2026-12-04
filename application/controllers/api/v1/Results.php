<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';
require_once APPPATH . 'libraries/Institution.php';

/**
 * A student's report cards (students and parents): the published ones, newest first.
 *
 *   GET api/v1/results[?student_id=]
 *     -> report_cards: [id, exam, term, session, class, section, page] (page: for api/v1/webpass {to: page}
 *        to open the report card's PDF), cbt: [exam, date, score, total, percentage] (published CBT results)
 *
 * Higher institutions (as My Results in the portal):
 *     -> kind: higher, programme {name, department, faculty, level, award}, cgpa, class (of degree so far),
 *        standing (good|probation|withdrawal), carry_overs, earned, needed (units), semesters (newest first):
 *        [semester, session, level, courses [code, title, units, score, grade, point, passed, status, carry_over],
 *        units, earned, gpa, cgpa, standing, carry_overs], statement_page;
 *        or, when the school holds results until fees are paid: blocked (the amount due) and no semesters.
 */
class Results extends Api_Controller
{
    public function index()
    {
        $this->need_user(array('student', 'parent'));
        $student = $this->student_unlocked();
        if (Institution::is_tertiary()) {
            $this->load->library('Api_campus');
            $owing = $this->api_campus->results_blocked((int) $student['id']);
            $this->ok(array('student' => $student, 'kind' => 'higher', 'blocked' => $owing)
                + ($owing ? array('semesters' => array()) : $this->api_campus->student_results((int) $student['id'])));
            return;
        }
        $cards = array();
        foreach ($this->db->select('es.id AS es, e.name, t.name AS term_name, se.session, c.class, s.section')
            ->from('cbse_exam_students es')->join('cbse_exams e', 'e.id = es.cbse_exam_id')->join('student_session ss', 'ss.id = es.student_session_id')
            ->join('classes c', 'c.id = ss.class_id')->join('sections s', 's.id = ss.section_id')->join('cbse_terms t', 't.id = e.cbse_term_id', 'left')
            ->join('sessions se', 'se.id = e.session_id', 'left')->where(array('ss.student_id' => $student['id'], 'e.is_publish' => 1))
            ->order_by('e.session_id', 'desc')->order_by('e.cbse_term_id', 'desc')->get()->result_array() as $r) {
            $cards[] = array('id' => (int) $r['es'], 'exam' => (string) $r['name'], 'term' => (string) $r['term_name'], 'session' => (string) $r['session'],
                'class' => (string) $r['class'], 'section' => (string) $r['section'], 'page' => 'user/cbse/exam/reportcard/' . (int) $r['es'] . '?pdf=1');
        }
        $this->ok(array('student' => $student, 'report_cards' => $cards, 'cbt' => $this->cbt((int) $student['student_session_id'])));
    }

    /** Published CBT results of the student's session, as scored (Cbt_scoring keeps them on onlineexam_students). */
    private function cbt($student_session_id)
    {
        $rows = $this->db->select('onlineexam.exam, onlineexam.exam_from, onlineexam_students.score, onlineexam_students.max_score, onlineexam_students.percentage,
            onlineexam_students.passed, onlineexam_students.rank, onlineexam_students.pending_count')
            ->from('onlineexam_students')->join('onlineexam', 'onlineexam.id = onlineexam_students.onlineexam_id')
            ->where('onlineexam_students.student_session_id', $student_session_id)->where('onlineexam.publish_result', 1)
            ->where('onlineexam_students.is_attempted', 1)->order_by('onlineexam.exam_from', 'desc')->limit(30)->get()->result_array();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array('exam' => (string) $r['exam'], 'date' => substr((string) $r['exam_from'], 0, 10),
                'score' => $r['score'] !== null ? round((float) $r['score'], 2) : null, 'total' => $r['max_score'] !== null ? round((float) $r['max_score'], 2) : null,
                'percentage' => $r['percentage'] !== null ? round((float) $r['percentage'], 1) : null,
                'passed' => $r['passed'] === null ? null : (bool) $r['passed'], 'rank' => $r['rank'] ? (int) $r['rank'] : null,
                'marking_pending' => (int) $r['pending_count'] > 0);
        }
        return $out;
    }
}
