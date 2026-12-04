<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Public pages about the EduSYS mobile app that the app stores ask for (MOBILE_APP_PLAN.md section 8):
 *   app/privacy          what the app collects and why (Google Play's privacy policy, Apple's privacy URL)
 *   app/delete-account   how a person has their account and data deleted (Google Play's data deletion URL)
 * Served on the platform's address and every school's, with no sign-in.
 */
class Appinfo extends CI_Controller
{
    public function privacy()
    {
        $this->show('appinfo/privacy', 'EduSYS app: privacy policy');
    }

    public function delete_account()
    {
        $this->show('appinfo/delete_account', 'EduSYS app: deleting your account and data');
    }

    private function show($view, $title)
    {
        $this->load->library('Platform_settings');
        $data = array(
            'title' => $title,
            'platform' => (string) $this->platform_settings->get('platform_name'),
            'email' => (string) $this->platform_settings->get('support_email'),
            'phone' => (string) $this->platform_settings->get('support_phone'),
            'updated' => '4 December 2026',
        );
        $data['body'] = $this->load->view($view, $data, true);
        $this->output->set_header('Cache-Control: public, max-age=3600');
        $this->load->view('appinfo/layout', $data);
    }
}
