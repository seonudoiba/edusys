<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/**
 * Sessions & Semesters: the semesters of a session (first, second, and a summer or third one if the
 * institution has it) with their dates: lectures, course registration, add/drop, exams, results.
 * One semester is current. The current session stays in System Settings, as for every school.
 */
class Semesters extends Tx_Controller
{
    const DATES = array('starts' => 'Lectures start', 'ends' => 'Semester ends', 'registration_opens' => 'Registration opens',
        'registration_closes' => 'Registration closes', 'add_drop_closes' => 'Add/drop closes', 'exams_start' => 'Exams start', 'results_release' => 'Results out');

    public function index()
    {
        $this->need('tx_semesters');
        $current = (int) $this->setting_model->getCurrentSession();
        $session_id = (int) $this->input->get('session') ?: $current;
        $sessions = $this->db->select('id, session')->order_by('session', 'desc')->get('sessions')->result_array();
        $this->page('tertiary/semesters/index', array(
            'title' => 'Sessions & Semesters',
            'sessions' => $sessions,
            'session_id' => $session_id,
            'current_session' => $current,
            'semesters' => $this->db->where('session_id', $session_id)->order_by('number')->get('tx_semesters')->result_array(),
            'current_semester' => $this->db->select('s.*, ss.session')->from('tx_semesters s')->join('sessions ss', 'ss.id = s.session_id', 'left')->where('s.is_current', 1)->get()->row_array(),
            'can_edit' => $this->can('tx_semesters', 'can_edit'),
            'dates' => self::DATES,
        ), 'tertiary/semesters');
    }

    public function save()
    {
        $this->need('tx_semesters', 'can_edit');
        $id = (int) $this->input->post('id');
        $session_id = (int) $this->input->post('session_id');
        $number = max(1, min(3, (int) $this->input->post('number')));
        $back = 'tertiary/semesters?session=' . $session_id;
        if (!$this->db->where('id', $session_id)->count_all_results('sessions')) {
            $this->done('tertiary/semesters', 'Choose a session.', 'danger');
        }
        $this->db->where(array('session_id' => $session_id, 'number' => $number));
        if ($id) {
            $this->db->where('id <>', $id);
        }
        if ($this->db->count_all_results('tx_semesters')) {
            $this->done($back, 'This session already has semester ' . $number . '.', 'danger');
        }
        $row = array('session_id' => $session_id, 'number' => $number, 'name' => $this->text('name', 60) ?: array(1 => 'First Semester', 2 => 'Second Semester', 3 => 'Third Semester')[$number]);
        foreach (array_keys(self::DATES) as $d) {
            $v = (string) $this->input->post($d);
            $row[$d] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        }
        foreach (array(array('starts', 'ends'), array('registration_opens', 'registration_closes')) as $pair) {
            if ($row[$pair[0]] && $row[$pair[1]] && $row[$pair[1]] < $row[$pair[0]]) {
                $this->done($back, self::DATES[$pair[1]] . ' can\'t be before ' . strtolower(self::DATES[$pair[0]]) . '.', 'danger');
            }
        }
        if ($id) {
            $this->db->where('id', $id)->update('tx_semesters', $row);
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $row['is_current'] = $this->db->where('is_current', 1)->count_all_results('tx_semesters') ? 0 : 1;
            $this->db->insert('tx_semesters', $row);
        }
        $this->done($back, $row['name'] . ' saved.');
    }

    /** One semester is current: the one course registration and results work on. */
    public function make_current($id = 0)
    {
        $this->need('tx_semesters', 'can_edit');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $sem = $this->db->where('id', (int) $id)->get('tx_semesters')->row_array();
        if (!$sem) {
            $this->done('tertiary/semesters', 'That semester is not there any more.', 'warning');
        }
        $this->db->where('is_current', 1)->update('tx_semesters', array('is_current' => 0));
        $this->db->where('id', (int) $sem['id'])->update('tx_semesters', array('is_current' => 1));
        $msg = $sem['name'] . ' is now the current semester.';
        if ((int) $sem['session_id'] !== (int) $this->setting_model->getCurrentSession()) {
            $msg .= ' It is not in the current session: change the session in System Settings > General Setting if the new session has started.';
        }
        $this->done('tertiary/semesters?session=' . (int) $sem['session_id'], $msg, (int) $sem['session_id'] === (int) $this->setting_model->getCurrentSession() ? 'success' : 'warning');
    }
}
