<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Discuss extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('discuss_model');
        $this->load->library('form_validation');
    }

    public function index()
    {
        if (!$this->rbac->hasPrivilege('discuss', 'can_view')) {
            access_denied();
        }
        $page = max(1, (int) $this->input->get('page'));
        $per  = 20;
        $data['title']  = 'Discuss';
        $data['topics'] = $this->discuss_model->get_topics($per, ($page - 1) * $per);
        $data['total']  = $this->discuss_model->count_topics();
        $data['page']   = $page;
        $data['per']    = $per;
        $this->session->set_userdata('top_menu', 'Communicate');
        $this->session->set_userdata('sub_menu', 'admin/discuss');
        $this->load->view('layout/header');
        $this->load->view('admin/discuss/index', $data);
        $this->load->view('layout/footer');
    }

    public function create()
    {
        if (!$this->rbac->hasPrivilege('discuss', 'can_add')) {
            access_denied();
        }
        $data['title'] = 'New discussion';
        $this->session->set_userdata('top_menu', 'Communicate');
        $this->session->set_userdata('sub_menu', 'admin/discuss');

        $this->form_validation->set_rules('title', 'Title', 'required|max_length[200]');
        $this->form_validation->set_rules('body', 'Body', 'required');

        if ($this->form_validation->run() === false) {
            $this->load->view('layout/header');
            $this->load->view('admin/discuss/create', $data);
            $this->load->view('layout/footer');
            return;
        }

        $staff = $this->session->userdata('admin');
        $name = trim(($staff['name'] ?? '') . ' ' . ($staff['surname'] ?? ''));
        $id = $this->discuss_model->add_topic(array(
            'title'           => $this->input->post('title', true),
            'body'            => $this->input->post('body', false),
            'created_by'      => (int) $this->customlib->getStaffID(),
            'created_by_name' => $name !== '' ? $name : 'Staff',
        ));
        if ($id) {
            $this->session->set_flashdata('msg', '<div class="alert alert-success">Discussion started.</div>');
            redirect('admin/discuss/view/' . (int) $id);
        }
        $this->session->set_flashdata('msg', '<div class="alert alert-danger">Could not create the discussion.</div>');
        redirect('admin/discuss');
    }

    public function view($id)
    {
        if (!$this->rbac->hasPrivilege('discuss', 'can_view')) {
            access_denied();
        }
        $topic = $this->discuss_model->get_topic((int) $id);
        if (!$topic) {
            show_404();
        }
        $this->discuss_model->increment_views((int) $id);

        $data['title'] = 'Discuss: ' . $topic['title'];
        $data['topic'] = $topic;
        $data['posts'] = $this->discuss_model->get_posts((int) $id);
        $this->session->set_userdata('top_menu', 'Communicate');
        $this->session->set_userdata('sub_menu', 'admin/discuss');
        $this->load->view('layout/header');
        $this->load->view('admin/discuss/view', $data);
        $this->load->view('layout/footer');
    }

    public function post($topic_id)
    {
        if (!$this->rbac->hasPrivilege('discuss', 'can_add')) {
            access_denied();
        }
        $topic = $this->discuss_model->get_topic((int) $topic_id);
        if (!$topic) {
            show_404();
        }
        if (!empty($topic['is_closed'])) {
            $this->session->set_flashdata('msg', '<div class="alert alert-warning">This discussion is closed.</div>');
            redirect('admin/discuss/view/' . (int) $topic_id);
        }
        $this->form_validation->set_rules('body', 'Reply', 'required');
        if ($this->form_validation->run() === false) {
            redirect('admin/discuss/view/' . (int) $topic_id);
        }
        $staff = $this->session->userdata('admin');
        $name = trim(($staff['name'] ?? '') . ' ' . ($staff['surname'] ?? ''));
        $this->discuss_model->add_post(array(
            'topic_id'        => (int) $topic_id,
            'body'            => $this->input->post('body', false),
            'posted_by'       => (int) $this->customlib->getStaffID(),
            'posted_by_name'  => $name !== '' ? $name : 'Staff',
        ));
        $this->session->set_flashdata('msg', '<div class="alert alert-success">Reply posted.</div>');
        redirect('admin/discuss/view/' . (int) $topic_id);
    }

    public function close($id)
    {
        if (!$this->rbac->hasPrivilege('discuss', 'can_edit')) {
            access_denied();
        }
        $this->discuss_model->update_topic((int) $id, array('is_closed' => 1));
        redirect('admin/discuss/view/' . (int) $id);
    }

    public function reopen($id)
    {
        if (!$this->rbac->hasPrivilege('discuss', 'can_edit')) {
            access_denied();
        }
        $this->discuss_model->update_topic((int) $id, array('is_closed' => 0));
        redirect('admin/discuss/view/' . (int) $id);
    }

    public function pin($id)
    {
        if (!$this->rbac->hasPrivilege('discuss', 'can_edit')) {
            access_denied();
        }
        $topic = $this->discuss_model->get_topic((int) $id);
        if ($topic) {
            $this->discuss_model->update_topic((int) $id, array('is_pinned' => empty($topic['is_pinned']) ? 1 : 0));
        }
        redirect('admin/discuss');
    }

    public function delete_topic($id)
    {
        if (!$this->rbac->hasPrivilege('discuss', 'can_delete')) {
            access_denied();
        }
        $this->discuss_model->delete_topic((int) $id);
        $this->session->set_flashdata('msg', '<div class="alert alert-success">Discussion deleted.</div>');
        redirect('admin/discuss');
    }

    public function delete_post($id)
    {
        if (!$this->rbac->hasPrivilege('discuss', 'can_delete')) {
            access_denied();
        }
        $post = $this->db->select('topic_id')->where('id', (int) $id)->get('discuss_posts')->row_array();
        $this->discuss_model->delete_post((int) $id);
        redirect('admin/discuss/view/' . (int) ($post['topic_id'] ?? 0));
    }
}