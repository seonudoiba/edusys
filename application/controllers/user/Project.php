<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * My Project in the portal of a higher institution: propose the topic, see the supervisor, upload each stage
 * (proposal, chapters, seminars and defence for postgraduates, final copy) and see whether it was approved or
 * returned with the supervisor's comment. Parents see it. K-12: not found.
 */
class Project extends Student_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!Institution::is_tertiary()) {
            show_404();
        }
        $this->load->library('Tx_training');
    }

    private function student_id()
    {
        return (int) $this->customlib->getStudentSessionUserID();
    }

    private function mine()
    {
        $id = (int) $this->db->select('id')->where('student_id', $this->student_id())->order_by('id', 'desc')->get('tx_projects')->row('id');
        return $id ? $this->tx_training->project($id) : null;
    }

    private function parent()
    {
        return $this->customlib->getUserRole() === 'parent';
    }

    private function back($text, $kind = 'success')
    {
        $this->session->set_flashdata('tx_msg', array($kind, $text));
        redirect('user/project');
    }

    public function index()
    {
        $this->session->set_userdata('top_menu', 'user/project');
        $pr = $this->mine();
        $data = array('pr' => $pr, 'stages' => $pr ? $this->tx_training->project_stages((int) $pr['id']) : array(), 'is_parent' => $this->parent(),
            'msg' => $this->session->flashdata('tx_msg'));
        $this->load->view('layout/student/header', $data);
        $this->load->view('user/project/index', $data);
        $this->load->view('layout/student/footer', $data);
    }

    /** Proposes (or changes, before approval) the title and abstract. */
    public function propose()
    {
        if ($this->parent() || $this->input->method() !== 'post') {
            show_404();
        }
        $title = mb_substr(trim(strip_tags((string) $this->input->post('title'))), 0, 255);
        $abstract = mb_substr(trim(strip_tags((string) $this->input->post('abstract'))), 0, 5000);
        if ($title === '') {
            $this->back('Give your project\'s title.', 'danger');
        }
        $pr = $this->mine();
        if ($pr && $pr['status'] !== 'proposed') {
            $this->back('Your topic is approved: ask your supervisor to change it.', 'warning');
        }
        if ($pr) {
            $this->db->where('id', (int) $pr['id'])->update('tx_projects', array('title' => $title, 'abstract' => $abstract ?: null, 'updated_at' => date('Y-m-d H:i:s')));
        } else {
            $this->db->insert('tx_projects', array('student_id' => $this->student_id(), 'session_id' => (int) $this->setting_model->getCurrentSession(), 'kind' => 'ug',
                'title' => $title, 'abstract' => $abstract ?: null, 'status' => 'proposed', 'created_at' => date('Y-m-d H:i:s')));
        }
        $this->back('Topic saved. Upload your proposal; the school names your supervisor.');
    }

    public function upload()
    {
        if ($this->parent() || $this->input->method() !== 'post') {
            show_404();
        }
        $pr = $this->mine();
        $error = $pr ? $this->tx_training->submit_stage($pr, (string) $this->input->post('stage'), (string) $this->input->post('note')) : 'Propose your topic first.';
        $this->back($error ?: 'Uploaded: your supervisor will review it.', $error ? 'danger' : 'success');
    }

    public function download($stage_id = 0)
    {
        $pr = $this->mine() ?: show_404();
        $s = $this->db->where(array('id' => (int) $stage_id, 'project_id' => (int) $pr['id']))->get('tx_project_stages')->row_array() ?: show_404();
        $this->load->library('media_storage');
        $this->media_storage->filedownload($s['file'], Tx_training::upload_dir());
    }
}
