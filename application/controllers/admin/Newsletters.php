<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Newsletters extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('newsletter_model');
        $this->load->library(array('mailsmsconf', 'form_validation'));
        // CI lazy-loads Mailer when the property is first accessed; its constructor
        // sets $CI->mail_config (the school's email config). Same pattern as Mailsms.
        $this->mailer;
    }

    public function index()
    {
        if (!$this->rbac->hasPrivilege('newsletters', 'can_view')) {
            access_denied();
        }
        $data['title'] = 'Newsletters';
        $data['list']  = $this->newsletter_model->get();
        $this->session->set_userdata('top_menu', 'Communicate');
        $this->session->set_userdata('sub_menu', 'admin/newsletters');
        $this->load->view('layout/header');
        $this->load->view('admin/newsletters/index', $data);
        $this->load->view('layout/footer');
    }

    public function compose($id = null)
    {
        if (!$this->rbac->hasPrivilege('newsletters', 'can_add') && !$this->rbac->hasPrivilege('newsletters', 'can_edit')) {
            access_denied();
        }
        $data['title']      = 'Compose Newsletter';
        $data['newsletter'] = $id ? $this->newsletter_model->get((int) $id) : null;
        if ($id && !$data['newsletter']) {
            show_404();
        }

        $this->form_validation->set_rules('subject', 'Subject', 'required|max_length[200]');
        $this->form_validation->set_rules('body', 'Body', 'required');

        if ($this->form_validation->run() === false) {
            $this->session->set_userdata('top_menu', 'Communicate');
            $this->session->set_userdata('sub_menu', 'admin/newsletters');
            $this->load->view('layout/header');
            $this->load->view('admin/newsletters/compose', $data);
            $this->load->view('layout/footer');
            return;
        }

        $payload = array(
            'subject' => $this->input->post('subject', true),
            'body'    => $this->input->post('body', false),
            'sent_by' => (int) $this->customlib->getStaffID(),
        );
        if ($id) {
            $payload['id'] = (int) $id;
            $this->newsletter_model->add($payload);
            $this->session->set_flashdata('msg', '<div class="alert alert-success">Newsletter updated.</div>');
            redirect('admin/newsletters');
        }

        $send_now = $this->input->post('send_now') === '1';
        $id = $this->newsletter_model->add($payload);
        if ($id && $send_now) {
            $sent = $this->send_to_subscribers((int) $id, $payload['subject'], $payload['body']);
            $this->session->set_flashdata('msg', '<div class="alert alert-success">Newsletter saved and sent to ' . (int) $sent . ' subscriber(s).</div>');
        } else {
            $this->session->set_flashdata('msg', '<div class="alert alert-success">Newsletter saved as draft.</div>');
        }
        redirect('admin/newsletters');
    }

    public function send($id)
    {
        if (!$this->rbac->hasPrivilege('newsletters', 'can_edit')) {
            access_denied();
        }
        $row = $this->newsletter_model->get((int) $id);
        if (!$row) {
            show_404();
        }
        $sent = $this->send_to_subscribers((int) $id, $row['subject'], $row['body']);
        $this->session->set_flashdata('msg', '<div class="alert alert-success">Sent to ' . (int) $sent . ' subscriber(s).</div>');
        redirect('admin/newsletters');
    }

    public function delete($id)
    {
        if (!$this->rbac->hasPrivilege('newsletters', 'can_delete')) {
            access_denied();
        }
        $this->newsletter_model->remove((int) $id);
        $this->session->set_flashdata('msg', '<div class="alert alert-success">Newsletter deleted.</div>');
        redirect('admin/newsletters');
    }

    public function subscriptions()
    {
        if (!$this->rbac->hasPrivilege('newsletters', 'can_view')) {
            access_denied();
        }
        $data['title'] = 'Newsletter Subscriptions';
        $data['list']  = $this->newsletter_model->subscribers(false);
        $this->session->set_userdata('top_menu', 'Communicate');
        $this->session->set_userdata('sub_menu', 'admin/newsletters');
        $this->load->view('layout/header');
        $this->load->view('admin/newsletters/subscriptions', $data);
        $this->load->view('layout/footer');
    }

    public function toggle_subscription($id)
    {
        if (!$this->rbac->hasPrivilege('newsletters', 'can_edit')) {
            access_denied();
        }
        $this->newsletter_model->toggle_subscription((int) $id);
        redirect('admin/newsletters/subscriptions');
    }

    public function add_subscriber()
    {
        if (!$this->rbac->hasPrivilege('newsletters', 'can_add')) {
            access_denied();
        }
        $email = $this->input->post('email', true);
        if ($this->newsletter_model->subscribe($email)) {
            $this->session->set_flashdata('msg', '<div class="alert alert-success">Subscriber added.</div>');
        } else {
            $this->session->set_flashdata('msg', '<div class="alert alert-danger">A valid email is required.</div>');
        }
        redirect('admin/newsletters/subscriptions');
    }

    public function delete_subscriber($id)
    {
        if (!$this->rbac->hasPrivilege('newsletters', 'can_delete')) {
            access_denied();
        }
        $this->newsletter_model->remove_subscriber((int) $id);
        redirect('admin/newsletters/subscriptions');
    }

    /** @return int number of emails successfully queued/sent */
    private function send_to_subscribers($newsletter_id, $subject, $body)
    {
        $school = $this->setting_model->getSchoolDetail();
        $school_name = $school ? $school->name : '';
        $sent = 0;
        foreach ($this->newsletter_model->subscribers(true) as $sub) {
            if (empty($sub['email'])) {
                continue;
            }
            $unsubscribe_url = site_url('newsletters/unsubscribe/' . md5(strtolower(trim($sub['email']))));
            $html_body = $body . '<hr><p style="font-size:12px;color:#888;">'
                . 'You received this because you subscribed to ' . html_escape($school_name) . '. '
                . '<a href="' . $unsubscribe_url . '">Unsubscribe</a></p>';
            try {
                if (!empty($this->mail_config)) {
                    $this->mailer->compose_mail(
                        $sub['email'],
                        '[' . $school_name . '] ' . $subject,
                        $html_body
                    );
                    $sent++;
                }
            } catch (Throwable $e) {
                log_message('error', 'Newsletter send failed for ' . $sub['email'] . ': ' . $e->getMessage());
            }
        }
        if ($sent > 0) {
            $this->newsletter_model->mark_sent((int) $newsletter_id);
        }
        return $sent;
    }
}