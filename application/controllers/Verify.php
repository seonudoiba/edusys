<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Public check of a transcript (the QR code on it opens verify/transcript/<code> on the school's address):
 * valid or not, with only the name, matric number, programme, final CGPA, class and date of issue, so an
 * employer or another university can confirm a paper copy without signing in.
 */
class Verify extends Public_Controller
{
    public function transcript($code = '')
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
        $t = null;
        if ($code !== '' && $this->db->table_exists('tx_transcripts')) {
            $t = $this->db->select('t.*, st.firstname, st.middlename, st.lastname, st.admission_no, p.name AS programme, p.award_title')
                ->from('tx_transcripts t')->join('students st', 'st.id = t.student_id')
                ->join('tx_student_programmes sp', "sp.student_id = t.student_id AND sp.status <> 'changed'", 'left')
                ->join('tx_programmes p', 'p.id = sp.programme_id', 'left')->where('t.code', $code)->order_by('sp.id', 'desc')->limit(1)->get()->row_array();
        }
        $school = $this->db->select('name, address, image')->get('sch_settings')->row_array();
        $this->load->view('verify_transcript', array('t' => $t, 'code' => $code, 'school' => $school));
    }

    /** Public check of a vocational certificate of competence (verify/competence/<code>). */
    public function competence($code = '')
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
        $m = null;
        if ($code !== '' && $this->db->table_exists('tx_cohort_members')) {
            $m = $this->db->select('m.*, st.firstname, st.middlename, st.lastname, st.admission_no, p.name AS programme, p.award_title')
                ->from('tx_cohort_members m')->join('students st', 'st.id = m.student_id')->join('tx_cohorts co', 'co.id = m.cohort_id')
                ->join('tx_programmes p', 'p.id = co.programme_id', 'left')->where('m.code', $code)->get()->row_array();
        }
        $school = $this->db->select('name, address, image')->get('sch_settings')->row_array();
        $this->load->view('verify_competence', array('m' => $m, 'code' => $code, 'school' => $school));
    }

    /** Public check of a notification of result (its QR code opens verify/result/<code>). */
    public function result($code = '')
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
        $g = null;
        if ($code !== '' && $this->db->table_exists('tx_graduands')) {
            $g = $this->db->select('g.*, st.firstname, st.middlename, st.lastname, st.admission_no, p.name AS programme, p.award_title')
                ->from('tx_graduands g')->join('students st', 'st.id = g.student_id')->join('tx_programmes p', 'p.id = g.programme_id', 'left')
                ->where('g.code', $code)->get()->row_array();
        }
        $school = $this->db->select('name, address, image')->get('sch_settings')->row_array();
        $this->load->view('verify_result', array('g' => $g, 'code' => $code, 'school' => $school));
    }
}
