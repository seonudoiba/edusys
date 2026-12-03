<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Students in Programmes: who is in which programme and level, how they came in (UTME, direct entry...)
 * and their status (active, deferred, suspended, withdrawn, rusticated, graduated), with the reason.
 * A student's programme and level are their section and class (Add/Edit Student, Promote, import,
 * online admission keep them up to date); "Bring up to date" checks every student of the session.
 */
class Students extends Tx_Controller
{
    public function index()
    {
        $this->need('tx_students');
        $session = (int) $this->setting_model->getCurrentSession();
        $f = array('programme' => (int) $this->input->get('programme'), 'level' => (int) $this->input->get('level'),
            'status' => (string) $this->input->get('status'), 'q' => trim((string) $this->input->get('q')));
        $this->db->select("sp.*, st.firstname, st.middlename, st.lastname, st.admission_no, st.image, st.gender, p.name AS programme, p.code AS prog_code, l.name AS level", false)
            ->from('tx_student_programmes sp')->join('students st', 'st.id = sp.student_id')
            ->join('tx_programmes p', 'p.id = sp.programme_id', 'left')->join('tx_levels l', 'l.id = sp.current_level_id', 'left')
            ->where('sp.status <>', 'changed');
        if ($f['programme']) {
            $this->db->where('sp.programme_id', $f['programme']);
        }
        if ($f['level']) {
            $this->db->where('sp.current_level_id', $f['level']);
        }
        if (isset(Institution::STATUSES[$f['status']])) {
            $this->db->where('sp.status', $f['status']);
        }
        if ($f['q'] !== '') {
            $this->db->group_start()->like('st.firstname', $f['q'])->or_like('st.lastname', $f['q'])->or_like('st.admission_no', $f['q'])->group_end();
        }
        $rows = $this->db->order_by('p.name')->order_by('l.rank')->order_by('st.lastname')->limit(2000)->get()->result_array();
        // students of the session not yet in a programme (their class or section is not a level or programme)
        $unplaced = $this->db->select('COUNT(*) AS n', false)->from('student_session ss')->join('students st', 'st.id = ss.student_id')
            ->join('tx_student_programmes sp', "sp.student_id = ss.student_id AND sp.status IN ('active','deferred','suspended')", 'left')
            ->where('ss.session_id', $session)->where('st.is_active', 'yes')->where('sp.id IS NULL', null, false)->get()->row()->n;
        $this->page('tertiary/students/index', array(
            'title' => 'Students in Programmes',
            'rows' => $rows,
            'f' => $f,
            'unplaced' => (int) $unplaced,
            'programmes' => $this->db->select('id, name, code')->order_by('name')->get('tx_programmes')->result_array(),
            'levels' => $this->levels(),
            'statuses' => Institution::STATUSES,
            'modes' => Institution::ENTRY_MODES,
            'can_edit' => $this->can('tx_students', 'can_edit'),
        ), 'tertiary/students');
    }

    /** Status of a student's programme record: deferred, suspended, withdrawn, rusticated, graduated or active again. */
    public function status()
    {
        $this->need('tx_students', 'can_edit');
        $id = (int) $this->input->post('id');
        $status = (string) $this->input->post('status');
        $reason = $this->text('reason', 255);
        $row = $this->db->where('id', $id)->get('tx_student_programmes')->row_array();
        if (!$row || !isset(Institution::STATUSES[$status]) || $status === 'changed') {
            $this->done('tertiary/students', 'Choose a student and a status.', 'danger');
        }
        if ($status !== 'active' && $reason === '') {
            $this->done('tertiary/students', 'Give the reason (it is kept with the student\'s record).', 'danger');
        }
        $this->db->where('id', $id)->update('tx_student_programmes', array('status' => $status, 'status_reason' => $reason ?: null, 'updated_at' => date('Y-m-d H:i:s'),
            'graduated_session_id' => $status === 'graduated' ? (int) $this->setting_model->getCurrentSession() : null));
        $this->done('tertiary/students', 'Status changed to ' . strtolower(Institution::STATUSES[$status]) . '.');
    }

    /** Every student of the current session checked against their level and programme. */
    public function sync()
    {
        $this->need('tx_students', 'can_edit');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $n = $this->institution->sync_all_students();
        $this->done('tertiary/students', $n . ' student' . ($n === 1 ? '' : 's') . ' checked: each is in the programme and level of their class and section.');
    }
}
