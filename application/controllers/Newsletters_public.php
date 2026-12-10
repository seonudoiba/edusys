<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Public unsubscribe endpoint for newsletter emails.
 * The link in the email is site_url('newsletters/unsubscribe/<md5(email)>').
 * Only md5 hashes are accepted; the lookup maps hash -> email via the model.
 */
class Newsletters_public extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->model('newsletter_model');
    }

    public function unsubscribe($hash)
    {
        $hash = preg_replace('/[^a-f0-9]/i', '', (string) $hash);
        if (strlen($hash) !== 32) {
            show_404();
        }
        // Find the subscriber whose md5(email) matches (small lists; acceptable).
        $matched = null;
        foreach ($this->newsletter_model->subscribers(false) as $sub) {
            if (md5(strtolower(trim($sub['email']))) === strtolower($hash)) {
                $matched = $sub;
                break;
            }
        }
        if (!$matched) {
            show_404();
        }
        $this->newsletter_model->unsubscribe($matched['email']);
        $this->load->view('newsletters/unsubscribed', array('email' => $matched['email']));
    }
}