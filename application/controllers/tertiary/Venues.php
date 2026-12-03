<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Tx_Controller.php';

/** Venues: lecture halls, labs, workshops and exam halls with their capacity (and exam capacity, spaced seating). */
class Venues extends Tx_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('Tx_timetable');
    }

    public function index()
    {
        $this->need('tx_timetable');
        $rows = $this->db->order_by('active', 'desc')->order_by('name')->get('tx_venues')->result_array();
        $use = array();
        foreach ($this->db->select('venue_id, COUNT(*) AS n')->where('venue_id IS NOT NULL', null, false)->group_by('venue_id')->get('tx_timetable')->result_array() as $u) {
            $use[(int) $u['venue_id']] = (int) $u['n'];
        }
        $edit = (int) $this->input->get('edit');
        $this->page('tertiary/venues/index', array(
            'title' => 'Venues',
            'rows' => $rows,
            'use' => $use,
            'edit' => $edit ? $this->db->where('id', $edit)->get('tx_venues')->row_array() : null,
            'types' => Tx_timetable::VENUE_TYPES,
            'can_add' => $this->can('tx_timetable', 'can_add'),
            'can_edit' => $this->can('tx_timetable', 'can_edit'),
            'can_delete' => $this->can('tx_timetable', 'can_delete'),
        ), 'tertiary/venues');
    }

    public function save()
    {
        $id = (int) $this->input->post('id');
        $this->need('tx_timetable', $id ? 'can_edit' : 'can_add');
        $name = $this->text('name', 120);
        if ($name === '') {
            $this->done('tertiary/venues', 'Give the venue a name.', 'danger');
        }
        $type = (string) $this->input->post('type');
        $row = array('name' => $name, 'code' => strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string) $this->input->post('code'))),
            'type' => isset(Tx_timetable::VENUE_TYPES[$type]) ? $type : 'other', 'capacity' => max(0, (int) $this->input->post('capacity')),
            'exam_capacity' => max(0, (int) $this->input->post('exam_capacity')), 'active' => $this->input->post('active') === '0' ? 0 : 1);
        if ($id) {
            $this->db->where('id', $id)->update('tx_venues', $row);
        } else {
            $this->db->insert('tx_venues', $row + array('created_at' => date('Y-m-d H:i:s')));
        }
        $this->done('tertiary/venues', 'Venue saved.');
    }

    public function delete($id = 0)
    {
        $this->need('tx_timetable', 'can_delete');
        if ($this->input->method() !== 'post') {
            show_404();
        }
        if ($this->db->where('venue_id', (int) $id)->count_all_results('tx_timetable') || $this->db->where('venue_id', (int) $id)->count_all_results('tx_exam_seats')) {
            $this->done('tertiary/venues', 'The venue is on the timetable or has exam seats: set it inactive instead.', 'danger');
        }
        $this->db->where('id', (int) $id)->delete('tx_venues');
        $this->done('tertiary/venues', 'Venue deleted.');
    }
}
