<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * The payments ledger (FEES_PLAN.md phase 2): one row per payment received (fee_payments) with a numbered receipt,
 * and one line per fee it paid (fee_payment_lines). It is written next to the old JSON entries
 * (student_fees_deposite.amount_detail), which every screen still reads for now: each writer hands the entries it just
 * wrote (deposit row id, entry number) to record_deposits(), which reads them back and records one payment. Removing an
 * entry (Studentfee_model::remove) reverses its line here; nothing is deleted. Old entries were copied in by
 * migration 337 (backfill()), with the totals checked per fee.
 *
 * Receipt numbers follow the school's format (Fees > Settings): {YEAR}, {SESSION}, {COLLECTOR}, {SEQ:n} (n digits),
 * with one sequence per school, per session or per collector.
 */
class Fee_ledger
{
    const SCOPES = array('school' => 'One sequence for the school', 'session' => 'A new sequence each session', 'collector' => 'One sequence per collector');
    const DEFAULT_FORMAT = 'RCT/{YEAR}/{SEQ:6}';

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    public static function ready()
    {
        return get_instance()->db->table_exists('fee_payments');
    }

    /** The school's receipt settings: [format, scope]. */
    public function receipt_settings($school_id = null)
    {
        $db = $this->CI->db;
        if (!$db->field_exists('fees_receipt_format', 'sch_settings')) {
            return array(self::DEFAULT_FORMAT, 'school');
        }
        if ($school_id !== null) {
            $db->where('school_id', (int) $school_id);
        }
        $r = $db->select('fees_receipt_format, fees_receipt_scope')->order_by('id')->limit(1)->get('sch_settings')->row_array();
        $format = $r && trim((string) $r['fees_receipt_format']) !== '' ? $r['fees_receipt_format'] : self::DEFAULT_FORMAT;
        $scope = $r && isset(self::SCOPES[$r['fees_receipt_scope']]) ? $r['fees_receipt_scope'] : 'school';
        return array($format, $scope);
    }

    /** Checks a format for a scope. @return string|null an error */
    public static function check_format($format, $scope)
    {
        if (!preg_match('/\{SEQ(:\d)?\}/', $format)) {
            return 'The format needs {SEQ} (the running number), e.g. RCT/{YEAR}/{SEQ:6}.';
        }
        if (strlen($format) > 60 || preg_match('/[^A-Za-z0-9\/\-_.{}:# ]/', $format)) {
            return 'Use letters, digits, / - _ . and the {…} parts only (at most 60 characters).';
        }
        if ($scope === 'session' && strpos($format, '{SESSION}') === false && strpos($format, '{YEAR}') === false) {
            return 'A new sequence each session needs {SESSION} (or {YEAR}) in the format, or numbers would repeat.';
        }
        if ($scope === 'collector' && strpos($format, '{COLLECTOR}') === false) {
            return 'One sequence per collector needs {COLLECTOR} in the format, or numbers would repeat.';
        }
        return null;
    }

    /** A receipt number for a payment of this school, taking the next number of its sequence (row locked). */
    public function next_receipt_no($school_id, $paid_on, $session_id, $staff_id, $staff_code = null)
    {
        $db = $this->CI->db;
        list($format, $scope) = $this->receipt_settings($school_id);
        $key = $scope === 'session' ? 'session:' . (int) $session_id : ($scope === 'collector' ? 'collector:' . (int) $staff_id : 'school');
        $row = $db->query('SELECT id, last_no FROM fee_receipt_counters WHERE school_id = ? AND scope_key = ? FOR UPDATE', array((int) $school_id, $key))->row_array(); // tenancy-lint: ok explicit school_id, row lock
        if ($row) {
            $no = (int) $row['last_no'] + 1;
            $db->query('UPDATE fee_receipt_counters SET last_no = ? WHERE id = ?', array($no, (int) $row['id'])); // tenancy-lint: ok by primary key of the row read above
        } else {
            $no = 1;
            $db->query('INSERT INTO fee_receipt_counters (school_id, scope_key, last_no) VALUES (?, ?, 1)', array((int) $school_id, $key)); // tenancy-lint: ok explicit school_id
        }
        $session = $session_id ? (string) $db->query('SELECT session FROM sessions WHERE id = ?', array((int) $session_id))->row('session') : ''; // tenancy-lint: ok sessions by id
        $out = strtr($format, array('{YEAR}' => date('Y', strtotime($paid_on ?: 'now')), '{SESSION}' => str_replace('/', '-', $session),
            '{COLLECTOR}' => $staff_code !== null && $staff_code !== '' ? preg_replace('/[^A-Za-z0-9]/', '', (string) $staff_code) : ($staff_id ? 'S' . (int) $staff_id : 'ONLINE')));
        return preg_replace_callback('/\{SEQ(?::(\d))?\}/', function ($m) use ($no) { return str_pad((string) $no, isset($m[1]) ? (int) $m[1] : 1, '0', STR_PAD_LEFT); }, $out);
    }

    /** The student session of a deposit row (class fee or transport). */
    private function deposit_session(array $row)
    {
        $db = $this->CI->db;
        if (!empty($row['student_fees_master_id'])) {
            return (int) $db->query('SELECT student_session_id FROM student_fees_master WHERE id = ?', array((int) $row['student_fees_master_id']))->row('student_session_id'); // tenancy-lint: ok by id of this school's row
        }
        if (!empty($row['student_transport_fee_id'])) {
            return (int) $db->query('SELECT student_session_id FROM student_transport_fees WHERE id = ?', array((int) $row['student_transport_fee_id']))->row('student_session_id'); // tenancy-lint: ok by id of this school's row
        }
        return 0;
    }

    /** The lines of deposit entries [[deposit id, entry no]] as they are stored now. */
    private function lines_for(array $refs)
    {
        $db = $this->CI->db;
        $rows = array();
        $lines = array();
        foreach ($refs as $ref) {
            list($deposit_id, $inv) = array((int) $ref[0], (int) $ref[1]);
            if (!isset($rows[$deposit_id])) {
                $rows[$deposit_id] = $db->query('SELECT * FROM student_fees_deposite WHERE id = ?', array($deposit_id))->row_array(); // tenancy-lint: ok by id just written
            }
            $row = $rows[$deposit_id];
            $entries = $row ? (json_decode((string) $row['amount_detail'], true) ?: array()) : array();
            if (!isset($entries[$inv])) {
                continue;
            }
            $e = $entries[$inv];
            $lines[] = array('school_id' => (int) $row['school_id'], 'deposit_id' => $deposit_id, 'inv_no' => $inv, 'student_session_id' => $this->deposit_session($row),
                'student_fees_master_id' => $row['student_fees_master_id'] ?: null, 'fee_groups_feetype_id' => $row['fee_groups_feetype_id'] ?: null,
                'student_transport_fee_id' => $row['student_transport_fee_id'] ?: null, 'amount' => round((float) ($e['amount'] ?? 0), 2),
                'fine' => round((float) ($e['amount_fine'] ?? 0), 2), 'discount' => round((float) ($e['amount_discount'] ?? 0), 2), 'entry' => $e);
        }
        return $lines;
    }

    /**
     * Records one payment for the entries a writer just added. @param array $refs [[deposit id, entry no], …]
     * @return int|null the payment id
     */
    public function record_deposits(array $refs, $online_payment_id = null)
    {
        if (!$refs || !self::ready()) {
            return null;
        }
        $lines = $this->lines_for($refs);
        if (!$lines) {
            return null;
        }
        return $this->write_payment($lines, $online_payment_id);
    }

    /** Writes a payment with its lines (all from one student and one payment). */
    private function write_payment(array $lines, $online_payment_id = null, $receipt_no = null)
    {
        $db = $this->CI->db;
        $first = $lines[0];
        $e = $first['entry'];
        $school = (int) $first['school_id'];
        $staff = (int) ($e['received_by'] ?? 0) ?: null;
        $mode = substr((string) ($e['payment_mode'] ?? ''), 0, 40);
        $source = $staff ? 'office' : ($online_payment_id || !in_array(strtolower($mode), array('bank_transfer', 'cash', 'cheque', 'dd', ''), true) ? 'online' : 'transfer');
        $paid_on = !empty($e['date']) && strtotime($e['date']) ? date('Y-m-d', strtotime($e['date'])) : date('Y-m-d');
        $session_id = $first['student_session_id'] ? (int) $db->query('SELECT session_id FROM student_session WHERE id = ?', array($first['student_session_id']))->row('session_id') : 0; // tenancy-lint: ok by id
        $staff_code = $staff ? (string) $db->query('SELECT employee_id FROM staff WHERE id = ?', array($staff))->row('employee_id') : null; // tenancy-lint: ok by id
        if ($receipt_no === null) {
            $receipt_no = $this->next_receipt_no($school, $paid_on, $session_id, $staff, $staff_code);
        }
        $db->insert('fee_payments', array('school_id' => $school, 'receipt_no' => $receipt_no, 'student_session_id' => $first['student_session_id'] ?: null,
            'amount' => round(array_sum(array_column($lines, 'amount')), 2), 'fine' => round(array_sum(array_column($lines, 'fine')), 2),
            'discount' => round(array_sum(array_column($lines, 'discount')), 2), 'method' => $mode, 'note' => mb_substr((string) ($e['description'] ?? ''), 0, 255) ?: null,
            'paid_on' => $paid_on, 'source' => $source, 'collected_by' => $staff, 'collected_name' => mb_substr((string) ($e['collected_by'] ?? ''), 0, 120) ?: null,
            'online_payment_id' => $online_payment_id ?: null, 'status' => 'valid', 'created_at' => date('Y-m-d H:i:s')));
        $pid = (int) $db->insert_id();
        foreach ($lines as $l) {
            unset($l['entry'], $l['student_session_id']);
            $db->insert('fee_payment_lines', $l + array('payment_id' => $pid, 'status' => 'valid'));
        }
        return $pid;
    }

    /** An entry removed on the fees screens: its line is reversed (the payment too once all its lines are). */
    public function reverse_entry($deposit_id, $inv_no, $staff_id, $reason)
    {
        if (!self::ready()) {
            return;
        }
        $db = $this->CI->db;
        $line = $db->where(array('deposit_id' => (int) $deposit_id, 'inv_no' => (int) $inv_no, 'status' => 'valid'))->get('fee_payment_lines')->row_array();
        if (!$line) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $db->where('id', (int) $line['id'])->update('fee_payment_lines', array('status' => 'reversed'));
        $left = $db->where(array('payment_id' => (int) $line['payment_id'], 'status' => 'valid'))->count_all_results('fee_payment_lines');
        $db->where('id', (int) $line['payment_id'])->update('fee_payments', array('status' => $left ? 'part_reversed' : 'reversed', 'reversed_by' => (int) $staff_id ?: null,
            'reversed_at' => $now, 'reason' => mb_substr((string) $reason, 0, 255)));
    }

    /** The receipt numbers of deposit entries: "deposit/entry" => receipt no. */
    public function receipts_for(array $refs)
    {
        if (!$refs || !self::ready()) {
            return array();
        }
        $db = $this->CI->db;
        $db->select('l.deposit_id, l.inv_no, p.receipt_no')->from('fee_payment_lines l')->join('fee_payments p', 'p.id = l.payment_id')->group_start();
        foreach ($refs as $r) {
            $db->or_group_start()->where('l.deposit_id', (int) $r[0])->where('l.inv_no', (int) $r[1])->group_end();
        }
        $out = array();
        foreach ($db->group_end()->get()->result_array() as $r) {
            $out[$r['deposit_id'] . '/' . $r['inv_no']] = $r['receipt_no'];
        }
        return $out;
    }

    // ------------------------------------------------------------------ the copy of old entries (migration 337)

    /**
     * Copies every old entry of a school into the ledger: entries of one student on the same date, by the same method,
     * collector and note are one payment (as "Collect all" wrote them); receipts are numbered in date order. Then
     * checks, for every deposit row, that the ledger's total equals the JSON's. @return array [payments, lines, mismatches]
     */
    public function backfill($school_id)
    {
        $db = $this->CI->db;
        $groups = array();
        $count_lines = 0;
        foreach ($db->query('SELECT * FROM student_fees_deposite WHERE school_id = ? ORDER BY id', array((int) $school_id))->result_array() as $row) { // tenancy-lint: ok explicit school_id
            $entries = json_decode((string) $row['amount_detail'], true) ?: array();
            $session = $this->deposit_session($row);
            foreach ($entries as $inv => $e) {
                if (!is_array($e)) {
                    continue;
                }
                if ($db->query('SELECT 1 FROM fee_payment_lines WHERE deposit_id = ? AND inv_no = ?', array((int) $row['id'], (int) $inv))->row()) { // tenancy-lint: ok deposit ids are this school's
                    continue; // copied already (the migration was run before)
                }
                $date = !empty($e['date']) && strtotime($e['date']) ? date('Y-m-d', strtotime($e['date'])) : '0000-00-00';
                $key = implode('|', array($session, $date, $e['payment_mode'] ?? '', $e['received_by'] ?? '', $e['collected_by'] ?? '', $e['description'] ?? ''));
                $groups[$key]['date'] = $date;
                $groups[$key]['order'] = min($groups[$key]['order'] ?? PHP_INT_MAX, (int) $row['id'] * 1000 + (int) $inv);
                $groups[$key]['lines'][] = array('school_id' => (int) $school_id, 'deposit_id' => (int) $row['id'], 'inv_no' => (int) $inv, 'student_session_id' => $session,
                    'student_fees_master_id' => $row['student_fees_master_id'] ?: null, 'fee_groups_feetype_id' => $row['fee_groups_feetype_id'] ?: null,
                    'student_transport_fee_id' => $row['student_transport_fee_id'] ?: null, 'amount' => round((float) ($e['amount'] ?? 0), 2),
                    'fine' => round((float) ($e['amount_fine'] ?? 0), 2), 'discount' => round((float) ($e['amount_discount'] ?? 0), 2), 'entry' => $e);
                $count_lines++;
            }
        }
        uasort($groups, function ($a, $b) { return strcmp($a['date'], $b['date']) ?: $a['order'] - $b['order']; });
        foreach ($groups as $g) {
            $this->write_payment($g['lines']);
        }
        return array(count($groups), $count_lines, $this->check($school_id));
    }

    /** Deposit rows whose JSON total and ledger total (valid lines) differ: [deposit id => [json, ledger]]. */
    public function check($school_id)
    {
        $db = $this->CI->db;
        $ledger = array();
        foreach ($db->query("SELECT deposit_id, SUM(amount) AS a, SUM(fine) AS f, SUM(discount) AS d FROM fee_payment_lines WHERE school_id = ? AND status = 'valid' GROUP BY deposit_id", array((int) $school_id))->result_array() as $r) { // tenancy-lint: ok explicit school_id
            $ledger[(int) $r['deposit_id']] = array(round((float) $r['a'], 2), round((float) $r['f'], 2), round((float) $r['d'], 2));
        }
        $bad = array();
        foreach ($db->query('SELECT id, amount_detail FROM student_fees_deposite WHERE school_id = ?', array((int) $school_id))->result_array() as $row) { // tenancy-lint: ok explicit school_id
            $json = array(0.0, 0.0, 0.0);
            foreach (json_decode((string) $row['amount_detail'], true) ?: array() as $e) {
                if (is_array($e)) {
                    $json[0] += round((float) ($e['amount'] ?? 0), 2);
                    $json[1] += round((float) ($e['amount_fine'] ?? 0), 2);
                    $json[2] += round((float) ($e['amount_discount'] ?? 0), 2);
                }
            }
            $json = array_map(function ($v) { return round($v, 2); }, $json);
            $have = $ledger[(int) $row['id']] ?? array(0.0, 0.0, 0.0);
            if (abs($json[0] - $have[0]) > 0.004 || abs($json[1] - $have[1]) > 0.004 || abs($json[2] - $have[2]) > 0.004) {
                $bad[(int) $row['id']] = array($json, $have);
            }
        }
        return $bad;
    }
}
