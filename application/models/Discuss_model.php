<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Discuss_model extends MY_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function get_topics($limit = null, $offset = null)
    {
        $this->db->select("t.*, (SELECT COUNT(*) FROM discuss_posts p WHERE p.topic_id = t.id) AS post_count")
            ->from('discuss_topics t')
            ->order_by('t.is_pinned', 'desc')
            ->order_by('t.created_at', 'desc');
        if ($limit !== null) {
            $this->db->limit((int) $limit, (int) ($offset ?: 0));
        }
        return $this->db->get()->result_array();
    }

    public function count_topics()
    {
        return $this->db->count_all_results('discuss_topics');
    }

    public function get_topic($id)
    {
        $this->db->select()->from('discuss_topics')->where('id', (int) $id)->limit(1);
        return $this->db->get()->row_array();
    }

    public function increment_views($id)
    {
        $this->db->set('views', 'views + 1', false)
            ->where('id', (int) $id)
            ->update('discuss_topics');
    }

    public function get_posts($topic_id)
    {
        $this->db->select()->from('discuss_posts')
            ->where('topic_id', (int) $topic_id)
            ->order_by('created_at', 'asc');
        return $this->db->get()->result_array();
    }

    public function add_topic($data)
    {
        $now = date('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->trans_strict(false);
        $data['created_at'] = $now;
        $data['updated_at'] = $now;
        $this->db->insert('discuss_topics', $data);
        $id = (int) $this->db->insert_id();
        $this->log(INSERT_RECORD_CONSTANT . ' On discuss_topic id ' . $id, $id, 'Insert');
        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }
        return $id;
    }

    public function update_topic($id, $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->where('id', (int) $id)->update('discuss_topics', $data);
        $this->log(UPDATE_RECORD_CONSTANT . ' On discuss_topic id ' . (int) $id, (int) $id, 'Update');
        return $this->db->affected_rows() > 0;
    }

    public function delete_topic($id)
    {
        $this->db->trans_start();
        $this->db->trans_strict(false);
        $this->db->where('topic_id', (int) $id)->delete('discuss_posts');
        $this->db->where('id', (int) $id)->delete('discuss_topics');
        $this->log(DELETE_RECORD_CONSTANT . ' On discuss_topic id ' . (int) $id, (int) $id, 'Delete');
        $this->db->trans_complete();
        return $this->db->trans_status() !== false;
    }

    public function add_post($data)
    {
        $now = date('Y-m-d H:i:s');
        $this->db->trans_start();
        $this->db->trans_strict(false);
        $data['created_at'] = $now;
        $data['updated_at'] = $now;
        $this->db->insert('discuss_posts', $data);
        $id = (int) $this->db->insert_id();
        $this->db->where('id', (int) $data['topic_id'])->update('discuss_topics', array('updated_at' => $now));
        $this->log(INSERT_RECORD_CONSTANT . ' On discuss_post id ' . $id, $id, 'Insert');
        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }
        return $id;
    }

    public function delete_post($id)
    {
        $this->db->where('id', (int) $id)->delete('discuss_posts');
        $this->log(DELETE_RECORD_CONSTANT . ' On discuss_post id ' . (int) $id, (int) $id, 'Delete');
        return $this->db->affected_rows() > 0;
    }
}