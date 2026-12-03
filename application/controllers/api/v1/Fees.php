<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';

/**
 * A student's fees (students and parents).
 *
 *   GET api/v1/fees[?student_id=]
 *     -> currency_symbol, owing, fine, total, online_payment (the school takes payments online),
 *        offline_payment (bank transfer instructions are shown), locked (the portal is locked over fees),
 *        items: [name, group, type, category (fees|transport), amount, paid, discount, balance, fine,
 *                due_date, overdue, status (paid|partial|unpaid), payments: [date, amount, discount, fine, mode, receipt]]
 *
 * Paying: api/v1/webpass {to: "fees"} opens the portal's fees page with "Pay all dues" (full or part),
 * the gateways and receipts, signed in.
 */
class Fees extends Api_Controller
{
    public function index()
    {
        $this->need_user(array('student', 'parent'));
        $student = $this->student();
        if (!$student) {
            $this->fail(404, 'no_student', 'No student is linked to this account for the current session.');
        }
        $setting = $this->setting_model->getSetting();
        $route = $this->db->select('route_pickup_point_id')->where('id', (int) $student['student_session_id'])->get('student_session')->row('route_pickup_point_id');
        $this->load->library('Portal_dues');
        $today = date('Y-m-d');
        $items = array();
        $owing = $fine = 0.0;
        foreach ($this->portal_dues->all((int) $student['student_session_id'], $route) as $f) {
            $group = (string) $f['fee_group_name'];
            $type = (string) $f['fee_type_code'];
            $items[] = array(
                'name' => trim($group . ($type !== '' && $type !== $group ? ' · ' . $type : '')), 'group' => $group, 'type' => $type,
                'category' => $f['fee_category'], 'amount' => $f['amount'], 'paid' => $f['paid'], 'discount' => $f['discount'],
                'balance' => $f['amount_balance'], 'fine' => $f['fine_balance'], 'due_date' => $f['due_date'],
                'overdue' => $f['due_date'] !== null && $f['due_date'] < $today && $f['amount_balance'] > 0.004,
                'status' => $f['status'], 'payments' => $f['payments'],
            );
            $owing += $f['amount_balance'];
            $fine += $f['fine_balance'];
        }
        $gateway = $this->paymentsetting_model->getActiveMethod();
        $this->ok(array(
            'student' => $student,
            'currency_symbol' => (string) $setting->currency_symbol,
            'owing' => round($owing, 2), 'fine' => round($fine, 2), 'total' => round($owing + $fine, 2),
            'online_payment' => !empty($gateway),
            'offline_payment' => !empty($setting->is_offline_fee_payment),
            'locked' => $this->fees_locked($student),
            'items' => $items,
        ));
    }
}
