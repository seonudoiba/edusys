<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class User_address_model extends MY_Model
{
    private $table = 'user_addresses';

    /**
     * Fetch all addresses belonging to a single owner, default first.
     *
     * @param string $user_type 'student'|'parent'|'staff'
     * @param int    $user_id
     * @return array
     */
    public function get_for($user_type, $user_id)
    {
        return $this->db->select('*')
            ->from($this->table)
            ->where(array(
                'user_type' => $user_type,
                'user_id'   => (int) $user_id,
            ))
            ->order_by('is_default', 'desc')
            ->order_by('id', 'asc')
            ->get()
            ->result_array();
    }

    /**
     * Fetch one address only if it belongs to the given owner.
     *
     * @param int    $id
     * @param string $user_type
     * @param int    $user_id
     * @return array|null
     */
    public function get_owned($id, $user_type, $user_id)
    {
        return $this->db->select('*')
            ->from($this->table)
            ->where(array(
                'id'        => (int) $id,
                'user_type' => $user_type,
                'user_id'   => (int) $user_id,
            ))
            ->get()
            ->row_array();
    }

    /**
     * Insert or update (upsert by unique (user_type, user_id, label)) with ownership check.
     *
     * @param array $data
     * @return int|false
     */
    public function add($data)
    {
        $user_type = isset($data['user_type']) ? (string) $data['user_type'] : '';
        $user_id   = isset($data['user_id']) ? (int) $data['user_id'] : 0;
        $label     = isset($data['label']) ? trim((string) $data['label']) : '';
        $id        = isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : 0;

        if ($user_type === '' || $user_id <= 0 || $label === '') {
            return false;
        }

        if ($id > 0) {
            $owned = $this->get_owned($id, $user_type, $user_id);
            if (empty($owned)) {
                return false;
            }
            $collision = $this->db->select('id')
                ->from($this->table)
                ->where(array(
                    'user_type' => $user_type,
                    'user_id'   => $user_id,
                    'label'     => $label,
                    'id !='     => $id,
                ))
                ->get()
                ->row_array();
            if (!empty($collision)) {
                return false;
            }
        } else {
            $existing = $this->db->select('id')
                ->from($this->table)
                ->where(array(
                    'user_type' => $user_type,
                    'user_id'   => $user_id,
                    'label'     => $label,
                ))
                ->get()
                ->row_array();
            if (!empty($existing)) {
                $id = (int) $existing['id'];
            }
        }

        unset($data['id']);
        $now                = date('Y-m-d H:i:s');
        $data['updated_at'] = $now;

        $this->db->trans_start();
        $this->db->trans_strict(false);

        if (!empty($data['is_default'])) {
            $this->db->where(array('user_type' => $user_type, 'user_id' => $user_id))
                ->update($this->table, array('is_default' => 0));
        }

        if ($id > 0) {
            $this->db->where(array('id' => $id, 'user_type' => $user_type, 'user_id' => $user_id))
                ->update($this->table, $data);
            $record_id = $id;
            $message   = UPDATE_RECORD_CONSTANT . ' On User Address id ' . $record_id;
            $action    = 'Update';
        } else {
            $data['created_at'] = $now;
            $this->db->insert($this->table, $data);
            $record_id = $this->db->insert_id();
            $message   = INSERT_RECORD_CONSTANT . ' On User Address id ' . $record_id;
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
     * Delete an address only if owned by ($user_type, $user_id).
     *
     * @param int    $id
     * @param string $user_type
     * @param int    $user_id
     * @return bool
     */
    public function remove($id, $user_type, $user_id)
    {
        $id      = (int) $id;
        $user_id = (int) $user_id;
        if (empty($this->get_owned($id, $user_type, $user_id))) {
            return false;
        }

        $this->db->trans_start();
        $this->db->trans_strict(false);

        $this->db->where(array('id' => $id, 'user_type' => $user_type, 'user_id' => $user_id))
            ->delete($this->table);
        $this->log(DELETE_RECORD_CONSTANT . ' On User Address id ' . $id, $id, 'Delete');

        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        return true;
    }

    /**
     * Mark one owned address as default and clear the flag on all others for this owner.
     *
     * @param int    $id
     * @param string $user_type
     * @param int    $user_id
     * @return bool
     */
    public function set_default($id, $user_type, $user_id)
    {
        $id      = (int) $id;
        $user_id = (int) $user_id;
        if (empty($this->get_owned($id, $user_type, $user_id))) {
            return false;
        }

        $this->db->trans_start();
        $this->db->trans_strict(false);

        $this->db->where(array('user_type' => $user_type, 'user_id' => $user_id))
            ->update($this->table, array('is_default' => 0));
        $this->db->where(array('id' => $id, 'user_type' => $user_type, 'user_id' => $user_id))
            ->update($this->table, array('is_default' => 1, 'updated_at' => date('Y-m-d H:i:s')));

        $this->log(UPDATE_RECORD_CONSTANT . ' On User Address Default id ' . $id, $id, 'Update');
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        return true;
    }

    /**
     * Apply form validation rules and build a clean address payload from CI input.
     *
     * @param CI_Controller $ci
     * @param string        $user_type
     * @param int           $user_id
     * @return array|false
     */
    public function validate_and_build($ci, $user_type, $user_id)
    {
        $ci->form_validation->set_rules('label', $ci->lang->line('address_label') ?: 'Label', 'trim|required|max_length[50]|xss_clean');
        $ci->form_validation->set_rules('line1', $ci->lang->line('address_line_1') ?: 'Address Line 1', 'trim|required|max_length[255]|xss_clean');
        $ci->form_validation->set_rules('line2', $ci->lang->line('address_line_2') ?: 'Address Line 2', 'trim|max_length[255]|xss_clean');
        $ci->form_validation->set_rules('city', $ci->lang->line('city') ?: 'City', 'trim|required|max_length[100]|xss_clean');
        $ci->form_validation->set_rules('state', $ci->lang->line('state') ?: 'State', 'trim|max_length[100]|xss_clean');
        $ci->form_validation->set_rules('postal_code', $ci->lang->line('postal_code') ?: 'Postal Code', 'trim|max_length[30]|xss_clean');
        $ci->form_validation->set_rules('country', $ci->lang->line('country') ?: 'Country', 'trim|required|alpha|exact_length[2]');
        $ci->form_validation->set_rules('phone', $ci->lang->line('phone') ?: 'Phone', 'trim|max_length[30]|xss_clean');

        if ($ci->form_validation->run() === false) {
            return false;
        }

        return array(
            'id'          => $ci->input->post('id') ? (int) $ci->input->post('id') : '',
            'user_type'   => $user_type,
            'user_id'     => (int) $user_id,
            'label'       => $ci->input->post('label'),
            'line1'       => $ci->input->post('line1'),
            'line2'       => $ci->input->post('line2'),
            'city'        => $ci->input->post('city'),
            'state'       => $ci->input->post('state'),
            'postal_code' => $ci->input->post('postal_code'),
            'country'     => strtoupper((string) $ci->input->post('country')),
            'phone'       => $ci->input->post('phone'),
            'is_default'  => $ci->input->post('is_default') ? 1 : 0,
        );
    }
}
