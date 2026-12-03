<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * The industry supervisor's page (no account): the private link the school or the student sends them,
 * siwes/logbook/<token>, shows the student's logbook and lets them sign each week with a comment.
 * Only a higher institution's placements; an unknown or old link shows nothing.
 */
class Siwes extends Public_Controller
{
    public function logbook($token = '')
    {
        $token = strtolower(preg_replace('/[^a-fA-F0-9]/', '', (string) $token));
        $pl = null;
        if (strlen($token) === 32 && $this->db->table_exists('tx_placements')) {
            $this->load->library('Tx_training');
            $id = (int) $this->db->select('id')->where('token', $token)->where_in('status', array('active', 'completed'))->get('tx_placements')->row('id');
            $pl = $id ? $this->tx_training->placement($id) : null;
        }
        $school = $this->db->select('name, address, image')->get('sch_settings')->row_array();
        if (!$pl) {
            $this->output->set_status_header(404);
            $this->load->view('siwes_logbook', array('pl' => null, 'school' => $school));
            return;
        }
        $msg = null;
        if ($this->input->method() === 'post') {
            $msg = $pl['status'] === 'active' ? ($this->tx_training->sign_week($pl, (int) $this->input->post('week_id'), 'industry', (string) $this->input->post('comment')) ?: 'Week signed. Thank you.')
                : 'This placement is completed: the logbook is closed.';
        }
        $this->load->view('siwes_logbook', array('pl' => $pl, 'weeks' => $this->tx_training->logbook((int) $pl['id']), 'school' => $school, 'msg' => $msg, 'token' => $token));
    }
}
