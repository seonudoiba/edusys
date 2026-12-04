<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Transcript requests: the student asks in the portal for a student copy or an official transcript sent to an
 * institution, pays the fee (per copy, a setting) and gives the payment reference; the registry confirms the payment,
 * processes the request, issues the transcript (tx_transcripts, with its QR check) and marks it sent or collected, or
 * rejects it with a reason. The student follows the status and opens a student copy once it is ready.
 */
class Tx_transcript_requests
{
    const STATUSES = array('awaiting_payment' => 'Awaiting payment', 'submitted' => 'Submitted', 'processing' => 'Being processed', 'ready' => 'Ready',
        'sent' => 'Sent', 'collected' => 'Collected', 'rejected' => 'Not processed');
    const KINDS = array('official' => 'Official transcript (to an institution)', 'student_copy' => 'Student copy');
    const DELIVERY = array('pickup' => 'Pick up at the registry', 'courier' => 'Courier / post', 'email' => 'Email to the institution');
    const OPEN = array('awaiting_payment', 'submitted', 'processing', 'ready');

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->library(array('Course_registration', 'Tertiary_results'));
    }

    public function fee_per_copy()
    {
        return max(0, (float) $this->CI->course_registration->setting('tr_fee'));
    }

    /** A request from the portal form: [row, error]. */
    public function from_post($student_id, array $p)
    {
        $t = function ($k, $max) use ($p) { return mb_substr(trim(strip_tags((string) ($p[$k] ?? ''))), 0, $max); };
        $kind = isset(self::KINDS[$p['kind'] ?? '']) ? $p['kind'] : 'official';
        $delivery = isset(self::DELIVERY[$p['delivery'] ?? '']) ? $p['delivery'] : 'pickup';
        $copies = max(1, min(10, (int) ($p['copies'] ?? 1)));
        $row = array('student_id' => (int) $student_id, 'kind' => $kind, 'delivery' => $kind === 'student_copy' ? 'pickup' : $delivery, 'copies' => $copies,
            'recipient' => $t('recipient', 150) ?: null, 'address' => $t('address', 255) ?: null, 'email' => $t('email', 120) ?: null, 'purpose' => $t('purpose', 150) ?: null);
        if (!$this->CI->tertiary_results->published_history((int) $student_id)) {
            return array($row, 'You have no published results yet, so there is nothing to put on a transcript.');
        }
        if ($kind === 'official') {
            if (!$row['recipient']) {
                return array($row, 'Give the institution or organisation the transcript is for.');
            }
            if ($delivery === 'courier' && !$row['address']) {
                return array($row, 'Give the address to send it to.');
            }
            if ($delivery === 'email' && (!$row['email'] || !filter_var($row['email'], FILTER_VALIDATE_EMAIL))) {
                return array($row, 'Give the institution\'s email address.');
            }
        }
        $row['fee'] = round($this->fee_per_copy() * $copies, 2);
        $row['status'] = $row['fee'] > 0 ? 'awaiting_payment' : 'submitted';
        return array($row, null);
    }

    public function create(array $row)
    {
        $this->CI->db->insert('tx_transcript_requests', $row + array('created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
        return (int) $this->CI->db->insert_id();
    }

    public function get($id)
    {
        return $this->CI->db->select('r.*, st.admission_no, st.firstname, st.middlename, st.lastname, t.code AS transcript_code, t.revoked AS transcript_revoked')
            ->from('tx_transcript_requests r')->join('students st', 'st.id = r.student_id')->join('tx_transcripts t', 't.id = r.transcript_id', 'left')
            ->where('r.id', (int) $id)->get()->row_array();
    }

    public function for_student($student_id)
    {
        return $this->CI->db->select('r.*, t.code AS transcript_code, t.revoked AS transcript_revoked')->from('tx_transcript_requests r')
            ->join('tx_transcripts t', 't.id = r.transcript_id', 'left')->where('r.student_id', (int) $student_id)->order_by('r.id', 'desc')->get()->result_array();
    }

    public function listing($status)
    {
        $this->CI->db->select('r.*, st.admission_no, st.firstname, st.middlename, st.lastname, t.code AS transcript_code')->from('tx_transcript_requests r')
            ->join('students st', 'st.id = r.student_id')->join('tx_transcripts t', 't.id = r.transcript_id', 'left');
        if ($status === 'open') {
            $this->CI->db->where_in('r.status', self::OPEN);
        } elseif (isset(self::STATUSES[$status])) {
            $this->CI->db->where('r.status', $status);
        }
        return $this->CI->db->order_by("FIELD(r.status, 'submitted', 'awaiting_payment', 'processing', 'ready')", '', false)->order_by('r.id', 'desc')->limit(300)->get()->result_array();
    }

    /** The student gives the payment reference (receipt, teller or transfer reference) while it awaits payment. */
    public function give_reference(array $r, $ref)
    {
        if ($r['status'] !== 'awaiting_payment') {
            return 'This request is not waiting for payment.';
        }
        $ref = mb_substr(trim(strip_tags((string) $ref)), 0, 60);
        if ($ref === '') {
            return 'Give the payment reference.';
        }
        $this->CI->db->where('id', (int) $r['id'])->update('tx_transcript_requests', array('payment_ref' => $ref, 'updated_at' => date('Y-m-d H:i:s')));
        return null;
    }

    /**
     * The registry moves a request on: paid (confirm the payment), processing, issue (a transcript is issued for it and
     * it is ready), sent, collected, reject (a reason). @return string|null an error
     */
    public function act(array $r, $action, $note, $staff_id)
    {
        $db = $this->CI->db;
        $note = mb_substr(trim(strip_tags((string) $note)), 0, 255);
        $now = date('Y-m-d H:i:s');
        $set = array('updated_at' => $now, 'staff_id' => (int) $staff_id ?: null);
        switch ($action) {
            case 'paid':
                if ($r['status'] !== 'awaiting_payment') {
                    return 'Payment is confirmed only while the request awaits it.';
                }
                $set += array('status' => 'submitted', 'paid_at' => $now, 'payment_ref' => $note !== '' ? $note : $r['payment_ref']);
                break;
            case 'processing':
                if ($r['status'] !== 'submitted') {
                    return 'Only a submitted request can be taken up.';
                }
                $set['status'] = 'processing';
                break;
            case 'issue':
                if (!in_array($r['status'], array('submitted', 'processing'), true)) {
                    return 'Confirm the payment first.';
                }
                $d = $this->CI->tertiary_results->document_data((int) $r['student_id']);
                if (!$d || !$d['st']['sessions']) {
                    return 'The student has no published results.';
                }
                do {
                    $code = strtoupper(substr(bin2hex(random_bytes(8)), 0, 12));
                } while ($db->where('code', $code)->count_all_results('tx_transcripts'));
                $db->insert('tx_transcripts', array('student_id' => (int) $r['student_id'], 'code' => $code, 'cgpa' => $d['st']['cgpa'], 'class_name' => (string) $d['st']['class'],
                    'issued_by' => (int) $staff_id, 'purpose' => mb_substr(trim(($r['recipient'] ?: 'Student copy') . ($r['purpose'] ? ': ' . $r['purpose'] : '')), 0, 150), 'created_at' => $now));
                $set += array('status' => 'ready', 'transcript_id' => (int) $db->insert_id());
                break;
            case 'sent':
            case 'collected':
                if ($r['status'] !== 'ready') {
                    return 'Issue the transcript first.';
                }
                $set['status'] = $action;
                if ($note !== '') {
                    $set['note'] = $note;
                }
                break;
            case 'reject':
                if (!in_array($r['status'], self::OPEN, true)) {
                    return 'This request is closed.';
                }
                if ($note === '') {
                    return 'Give the reason.';
                }
                $set += array('status' => 'rejected', 'note' => $note);
                break;
            default:
                return 'Unknown action.';
        }
        $db->where('id', (int) $r['id'])->update('tx_transcript_requests', $set);
        return null;
    }
}
