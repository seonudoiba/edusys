<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Newsletters — issues (newsletters) and the opt-in list (newsletter_subscriptions).
 * Same shape as Alumni_model: get/add/remove with a transaction + audit log.
 */
class Newsletter_model extends MY_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    /** @return array|null row when $id given, otherwise all rows (newest first) */
    public function get($id = null)
    {
        $this->db->select()->from('newsletters');
        if ($id !== null) {
            $this->db->where('newsletters.id', (int) $id);
            return $this->db->get()->row_array();
        }
        $this->db->order_by('newsletters.created_at', 'desc');
        return $this->db->get()->result_array();
    }

    public function get_pending()
    {
        $this->db->select()->from('newsletters')->where('sent_at IS NULL', null, false)
            ->order_by('newsletters.created_at', 'desc');
        return $this->db->get()->result_array();
    }

    public function add($data)
    {
        $now = date('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->trans_strict(false);
        if (isset($data['id']) && (int) $data['id'] > 0) {
            $data['updated_at'] = $now;
            $this->db->where('id', (int) $data['id'])->update('newsletters', $data);
            $message = UPDATE_RECORD_CONSTANT . ' On newsletter id ' . (int) $data['id'];
            $this->log($message, (int) $data['id'], 'Update');
        } else {
            $data['created_at'] = $now;
            $data['updated_at'] = $now;
            $this->db->insert('newsletters', $data);
            $id = (int) $this->db->insert_id();
            $message = INSERT_RECORD_CONSTANT . ' On newsletter id ' . $id;
            $this->log($message, $id, 'Insert');
        }
        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }
        return isset($id) ? $id : true;
    }

    public function remove($id)
    {
        $this->db->trans_start();
        $this->db->trans_strict(false);
        $this->db->where('id', (int) $id)->delete('newsletters');
        $message = DELETE_RECORD_CONSTANT . ' On newsletter id ' . (int) $id;
        $this->log($message, (int) $id, 'Delete');
        $this->db->trans_complete();
        return $this->db->trans_status() !== false;
    }

    public function mark_sent($id)
    {
        $this->db->where('id', (int) $id)->update('newsletters', array(
            'sent_at' => date('Y-m-d H:i:s'),
        ));
        return $this->db->affected_rows() > 0;
    }

    // ---------------------------------------------------------------- subscribers

    public function subscribers($active_only = true)
    {
        $this->db->select()->from('newsletter_subscriptions');
        if ($active_only) {
            $this->db->where('subscribed', 1);
        }
        $this->db->order_by('email', 'asc');
        return $this->db->get()->result_array();
    }

    public function get_subscriber_by_email($email)
    {
        $this->db->select()->from('newsletter_subscriptions')->where('email', (string) $email)->limit(1);
        return $this->db->get()->row_array();
    }

    public function subscribe($email, $user_type = 'guest', $user_id = null)
    {
        $email = trim((string) $email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $existing = $this->get_subscriber_by_email($email);
        if ($existing) {
            $this->db->where('id', (int) $existing['id'])->update('newsletter_subscriptions', array(
                'subscribed'       => 1,
                'unsubscribed_at'  => null,
                'user_type'        => (string) $user_type,
                'user_id'          => $user_id !== null ? (int) $user_id : null,
            ));
            return (int) $existing['id'];
        }
        $this->db->insert('newsletter_subscriptions', array(
            'user_type'  => (string) $user_type,
            'user_id'    => $user_id !== null ? (int) $user_id : null,
            'email'      => $email,
            'subscribed' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return (int) $this->db->insert_id();
    }

    public function unsubscribe($email)
    {
        $email = trim((string) $email);
        if ($email === '') {
            return false;
        }
        $this->db->where('email', $email)->update('newsletter_subscriptions', array(
            'subscribed'      => 0,
            'unsubscribed_at' => date('Y-m-d H:i:s'),
        ));
        return $this->db->affected_rows() > 0;
    }

    public function toggle_subscription($id)
    {
        $row = $this->db->select('id, subscribed')->where('id', (int) $id)->get('newsletter_subscriptions')->row_array();
        if (!$row) {
            return false;
        }
        $now_active = ((int) $row['subscribed'] === 1) ? 0 : 1;
        $this->db->where('id', (int) $id)->update('newsletter_subscriptions', array(
            'subscribed'      => $now_active,
            'unsubscribed_at' => $now_active ? null : date('Y-m-d H:i:s'),
        ));
        return $now_active === 1;
    }

    public function remove_subscriber($id)
    {
        $this->db->where('id', (int) $id)->delete('newsletter_subscriptions');
        return $this->db->affected_rows() > 0;
    }
}