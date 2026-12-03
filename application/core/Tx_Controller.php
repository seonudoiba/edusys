<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Base of the higher-institution screens (controllers/tertiary/*): only a school whose type is not
 * secondary may open them (a primary or secondary school gets "not found", even by address), and each
 * action checks its permission (Faculties & Courses permissions in Roles).
 */
abstract class Tx_Controller extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('Institution');
        if (!Institution::is_tertiary()) {
            show_404();
        }
    }

    /** access_denied() unless the role may do this. */
    protected function need($category, $permission = 'can_view')
    {
        if (!$this->rbac->hasPrivilege($category, $permission)) {
            access_denied();
        }
    }

    protected function can($category, $permission)
    {
        return (bool) $this->rbac->hasPrivilege($category, $permission);
    }

    /** Menu highlight, then the page in the admin layout. */
    protected function page($view, array $data, $sub_menu)
    {
        $this->session->set_userdata('top_menu', Institution::GROUP);
        $this->session->set_userdata('sub_menu', $sub_menu);
        if (!isset($data['tx_msg'])) {
            $data['tx_msg'] = $this->session->flashdata('tx_msg');
        }
        $this->load->view('layout/header', $data);
        $this->load->view($view, $data);
        $this->load->view('layout/footer', $data);
    }

    /** Back to a page with a message: $kind success|danger|warning. */
    protected function done($url, $text, $kind = 'success')
    {
        $this->session->set_flashdata('tx_msg', array($kind, $text));
        redirect($url);
    }

    /** Trimmed text from the form, at most $max characters. */
    protected function text($name, $max = 150)
    {
        return mb_substr(trim(strip_tags((string) $this->input->post($name))), 0, $max);
    }

    /** Teaching and non-teaching staff for Dean / HOD pickers: id => name (employee id). */
    protected function staff_options()
    {
        $out = array();
        foreach ($this->db->select('id, name, surname, employee_id')->where('is_active', 1)->order_by('name')->get('staff')->result_array() as $s) {
            $out[(int) $s['id']] = trim($s['name'] . ' ' . $s['surname']) . ($s['employee_id'] !== '' ? ' (' . $s['employee_id'] . ')' : '');
        }
        return $out;
    }

    protected function levels()
    {
        return $this->db->order_by('rank')->get('tx_levels')->result_array();
    }

    /** Departments with their faculty, for selects: id => "Faculty › Department". */
    protected function department_options()
    {
        $out = array();
        foreach ($this->db->select('d.id, d.name, d.code, f.name AS faculty')->from('tx_departments d')->join('tx_faculties f', 'f.id = d.faculty_id', 'left')
            ->order_by('f.sort')->order_by('f.name')->order_by('d.sort')->order_by('d.name')->get()->result_array() as $d) {
            $out[(int) $d['id']] = ($d['faculty'] ? $d['faculty'] . ' › ' : '') . $d['name'] . ' (' . $d['code'] . ')';
        }
        return $out;
    }
}
