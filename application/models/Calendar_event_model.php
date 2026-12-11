<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Calendar_event_model extends MY_Model
{
    private $table = 'calendar_events';

    /**
     * Fetch one academic calendar event by id, or a filtered list.
     *
     * @param int|null $id
     * @param array    $filters Optional keys: type, audience, from_date, to_date
     * @return array|null
     */
    public function get($id = null, $filters = array())
    {
        if ($id !== null) {
            return $this->db->select('*')
                ->from($this->table)
                ->where('id', (int) $id)
                ->get()
                ->row_array();
        }

        $this->db->select('*')->from($this->table);
        $this->apply_filters($filters);
        $this->db->order_by('start_date', 'asc');
        $this->db->order_by('id', 'desc');
        return $this->db->get()->result_array();
    }

    /**
     * Insert or update an academic calendar event with audit logging.
     *
     * @param array $data
     * @return int|false
     */
    public function add($data)
    {
        $this->db->trans_start();
        $this->db->trans_strict(false);

        if (isset($data['id']) && $data['id'] !== '') {
            $id = (int) $data['id'];
            unset($data['id']);
            $this->db->where('id', $id)->update($this->table, $data);
            $message   = UPDATE_RECORD_CONSTANT . ' On Academic Calendar Event id ' . $id;
            $action    = 'Update';
            $record_id = $id;
        } else {
            unset($data['id']);
            $this->db->insert($this->table, $data);
            $record_id = $this->db->insert_id();
            $message   = INSERT_RECORD_CONSTANT . ' On Academic Calendar Event id ' . $record_id;
            $action    = 'Insert';
        }

        $this->log($message, $record_id, $action);
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        return $record_id;
    }

    /**
     * Delete an academic calendar event by id with audit logging.
     *
     * @param int $id
     * @return int|false
     */
    public function remove($id)
    {
        $id = (int) $id;
        $this->db->trans_start();
        $this->db->trans_strict(false);

        $this->db->where('id', $id)->delete($this->table);
        $message = DELETE_RECORD_CONSTANT . ' On Academic Calendar Event id ' . $id;
        $this->log($message, $id, 'Delete');

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        return $id;
    }

    /**
     * Fetch events overlapping [$start, $end] for calendar feed/range views.
     *
     * @param string|null $start   YYYY-MM-DD
     * @param string|null $end     YYYY-MM-DD
     * @param array       $filters Optional keys: type, audience
     * @return array
     */
    public function get_by_range($start, $end, $filters = array())
    {
        $this->db->select('*')->from($this->table);
        if (!empty($start)) {
            $this->db->where('end_date >=', $start);
        }
        if (!empty($end)) {
            $this->db->where('start_date <=', $end);
        }
        $this->apply_filters($filters);
        $this->db->order_by('start_date', 'asc');
        $this->db->order_by('id', 'asc');
        return $this->db->get()->result_array();
    }

    private function apply_filters($filters)
    {
        if (!empty($filters['type'])) {
            $this->db->where('type', $filters['type']);
        }
        if (!empty($filters['audience'])) {
            $this->db->where('audience', $filters['audience']);
        }
        if (!empty($filters['from_date'])) {
            $this->db->where('end_date >=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $this->db->where('start_date <=', $filters['to_date']);
        }
    }
}
