<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Admissions of a higher institution (TERTIARY_PLAN.md phase 4), on top of the online admission form:
 * the applicant's UTME and O'Level details (tx_applications) → screening (post-UTME score, aggregate =
 * UTME × weight + post-UTME × weight, O'Level check: credits at most two sittings, required subjects) →
 * merit list by programme against its cut-off and places → offer (first or second choice) → acceptance fee
 * → clearance checklist → enrolment through the existing online admission enrolment (student record, logins,
 * matric number), into the programme and its entry level → matriculation list.
 */
class Tx_admissions
{
    const STATUSES = array('applied' => 'Applied', 'offered' => 'Offered admission', 'accepted' => 'Accepted (fee paid)', 'cleared' => 'Cleared',
        'enrolled' => 'Enrolled', 'rejected' => 'Not offered', 'declined' => 'Declined the offer');
    const EXAMS = array('WAEC' => 'WAEC (WASSCE)', 'NECO' => 'NECO (SSCE)', 'NABTEB' => 'NABTEB', 'GCE' => 'WAEC GCE', 'NBAIS' => 'NBAIS');
    const GRADES = array('A1', 'B2', 'B3', 'C4', 'C5', 'C6', 'D7', 'E8', 'F9');
    const CREDITS = array('A1', 'B2', 'B3', 'C4', 'C5', 'C6');
    const DE_TYPES = array('A-Level' => 'A-Level / IJMB / JUPEB', 'ND' => 'National Diploma (ND)', 'NCE' => 'NCE', 'Degree' => 'A first degree', 'Other' => 'Other');
    const SUBJECTS = array('English Language', 'Mathematics', 'Physics', 'Chemistry', 'Biology', 'Agricultural Science', 'Further Mathematics', 'Economics',
        'Geography', 'Government', 'Literature in English', 'Christian Religious Studies', 'Islamic Religious Studies', 'Civic Education', 'Commerce',
        'Financial Accounting', 'Technical Drawing', 'Computer Studies', 'Data Processing', 'Yoruba', 'Igbo', 'Hausa', 'French', 'History', 'Fine Art', 'Food and Nutrition');

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->library('Course_registration');
    }

    private function setting($name)
    {
        return (string) $this->CI->course_registration->setting($name);
    }

    // ------------------------------------------------------------------ the application

    /** Reads the tertiary part of the admission form from POST: [data, errors]. */
    public function from_post(array $post)
    {
        $errors = array();
        $mode = isset($post['entry_mode']) && $post['entry_mode'] === 'direct_entry' ? 'direct_entry' : 'utme';
        $jamb = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($post['jamb_no'] ?? '')));
        $score = trim((string) ($post['utme_score'] ?? ''));
        if ($jamb === '') {
            $errors['jamb_no'] = 'Enter your JAMB registration number.';
        } elseif (strlen($jamb) < 8 || strlen($jamb) > 14) {
            $errors['jamb_no'] = 'A JAMB registration number has 8 to 14 letters and digits.';
        }
        if ($mode === 'utme' && ($score === '' || !ctype_digit($score) || (int) $score > 400)) {
            $errors['utme_score'] = 'Enter your UTME score (0 to 400).';
        }
        $subjects = array();
        foreach ((array) ($post['utme_subject'] ?? array()) as $i => $s) {
            $s = trim(strip_tags((string) $s));
            $sc = trim((string) ($post['utme_subject_score'][$i] ?? ''));
            if ($s !== '') {
                $subjects[] = array('subject' => mb_substr($s, 0, 60), 'score' => ctype_digit($sc) ? min(100, (int) $sc) : null);
            }
        }
        $olevel = array();
        foreach ((array) ($post['olevel'] ?? array()) as $sit) {
            if (!is_array($sit) || empty($sit['exam'])) {
                continue;
            }
            $rows = array();
            foreach ((array) ($sit['subject'] ?? array()) as $i => $s) {
                $s = trim(strip_tags((string) $s));
                $g = strtoupper(trim((string) ($sit['grade'][$i] ?? '')));
                if ($s !== '' && in_array($g, self::GRADES, true)) {
                    $rows[] = array('subject' => mb_substr($s, 0, 60), 'grade' => $g);
                }
            }
            $olevel[] = array('exam' => isset(self::EXAMS[$sit['exam']]) ? $sit['exam'] : 'WAEC', 'year' => (int) ($sit['year'] ?? 0),
                'number' => mb_substr(preg_replace('/[^A-Za-z0-9\/-]/', '', (string) ($sit['number'] ?? '')), 0, 30), 'results' => $rows);
            if (count($olevel) === 2) {
                break;
            }
        }
        if (!$olevel || !$olevel[0]['results']) {
            $errors['olevel'] = 'Enter your O\'Level results (exam, year, number and at least your subjects and grades).';
        }
        $de = null;
        if ($mode === 'direct_entry') {
            $de = array('type' => isset(self::DE_TYPES[$post['de_type'] ?? '']) ? $post['de_type'] : 'Other',
                'institution' => mb_substr(trim(strip_tags((string) ($post['de_institution'] ?? ''))), 0, 120),
                'grade' => mb_substr(trim(strip_tags((string) ($post['de_grade'] ?? ''))), 0, 60), 'year' => (int) ($post['de_year'] ?? 0));
            if ($de['institution'] === '' || $de['grade'] === '') {
                $errors['de'] = 'Enter your direct entry qualification: where you got it and the grade or class.';
            }
        }
        $second = (int) ($post['second_choice_id'] ?? 0);
        return array(array('entry_mode' => $mode, 'jamb_no' => $jamb, 'utme_score' => $mode === 'utme' ? (int) $score : ($score !== '' && ctype_digit($score) ? (int) $score : null),
            'utme_subjects' => json_encode($subjects), 'olevel' => json_encode($olevel), 'de_qualification' => $de ? json_encode($de) : null,
            'second_choice_id' => $second ?: null), $errors);
    }

    /** Saves the tertiary part of an application (online_admissions id), its first choice from the section chosen. */
    public function save_application($online_admission_id, array $data)
    {
        $db = $this->CI->db;
        $oa = $db->select('class_section_id')->where('id', (int) $online_admission_id)->get('online_admissions')->row_array();
        $section = $oa ? (int) $db->select('section_id')->where('id', (int) $oa['class_section_id'])->get('class_sections')->row('section_id') : 0;
        $first = $section ? (int) $db->select('id')->where('section_id', $section)->get('tx_programmes')->row('id') : 0;
        $row = $data + array('first_choice_id' => $first ?: null, 'session_id' => (int) $this->CI->setting_model->getCurrentSession(), 'updated_at' => date('Y-m-d H:i:s'));
        list($row['olevel_ok'], $row['olevel_note']) = $this->olevel_check(json_decode((string) $data['olevel'], true) ?: array());
        $have = $db->select('id')->where('online_admission_id', (int) $online_admission_id)->get('tx_applications')->row_array();
        if ($have) {
            $db->where('id', (int) $have['id'])->update('tx_applications', $row);
            return (int) $have['id'];
        }
        $db->insert('tx_applications', $row + array('online_admission_id' => (int) $online_admission_id, 'status' => 'applied', 'created_at' => date('Y-m-d H:i:s')));
        return (int) $db->insert_id();
    }

    /**
     * The O'Level check: the best grade per subject over at most two sittings; enough credits (C6 or better)
     * and a credit in each required subject. @return array [1|0, words]
     */
    public function olevel_check(array $olevel)
    {
        $best = array();
        foreach (array_slice($olevel, 0, 2) as $sit) {
            foreach ((array) ($sit['results'] ?? array()) as $r) {
                $k = strtolower(trim($r['subject']));
                $rank = array_search($r['grade'], self::GRADES, true);
                if ($rank !== false && (!isset($best[$k]) || $rank < $best[$k][1])) {
                    $best[$k] = array($r['subject'], $rank, $r['grade']);
                }
            }
        }
        $credits = array_filter($best, function ($b) { return in_array($b[2], self::CREDITS, true); });
        $need = max(0, (int) $this->setting('adm_min_credits'));
        $missing = array();
        foreach (array_filter(array_map('trim', explode('|', $this->setting('adm_required_subjects'))), 'strlen') as $req) {
            if (!isset($credits[strtolower($req)])) {
                $missing[] = $req;
            }
        }
        $ok = count($credits) >= $need && !$missing;
        $note = count($credits) . ' credit' . (count($credits) === 1 ? '' : 's') . ' in ' . count(array_slice($olevel, 0, 2)) . ' sitting' . (count($olevel) > 1 ? 's' : '')
            . ($missing ? '; no credit in ' . implode(', ', $missing) : '') . (count($credits) < $need ? '; needs ' . $need : '');
        return array($ok ? 1 : 0, $note);
    }

    /** UTME × weight + post-UTME × weight (null until the post-UTME score is in; direct entry: the post-UTME score only). */
    public function aggregate(array $app)
    {
        if ($app['post_utme_score'] === null || $app['post_utme_score'] === '') {
            return null;
        }
        if ($app['entry_mode'] === 'direct_entry') {
            return round((float) $app['post_utme_score'], 2);
        }
        return round((int) $app['utme_score'] * (float) $this->setting('adm_utme_weight') + (float) $app['post_utme_score'] * (float) $this->setting('adm_post_weight'), 2);
    }

    /** Sets a post-UTME score (0–100) by application id or JAMB number and works out the aggregate. */
    public function set_post_utme($app_id, $score)
    {
        $db = $this->CI->db;
        $app = $db->where('id', (int) $app_id)->get('tx_applications')->row_array();
        if (!$app) {
            return false;
        }
        $app['post_utme_score'] = $score === null || $score === '' ? null : max(0, min(100, round((float) $score, 2)));
        $row = array('post_utme_score' => $app['post_utme_score'], 'aggregate' => $this->aggregate($app), 'updated_at' => date('Y-m-d H:i:s'));
        $db->where('id', (int) $app['id'])->update('tx_applications', $row);
        return true;
    }

    /** Applicants of a session with the application form's details (name, reference, the choices' names). */
    public function applicants(array $f)
    {
        $db = $this->CI->db;
        $db->select('a.*, oa.firstname, oa.middlename, oa.lastname, oa.reference_no, oa.gender, oa.mobileno, oa.email, oa.state, oa.form_status, oa.paid_status,
                p1.name AS first_choice, p1.code AS first_code, p2.name AS second_choice, po.name AS offered_programme', false)
            ->from('tx_applications a')->join('online_admissions oa', 'oa.id = a.online_admission_id')
            ->join('tx_programmes p1', 'p1.id = a.first_choice_id', 'left')->join('tx_programmes p2', 'p2.id = a.second_choice_id', 'left')
            ->join('tx_programmes po', 'po.id = a.offered_programme_id', 'left');
        if (!empty($f['session'])) {
            $db->where('a.session_id', (int) $f['session']);
        }
        if (!empty($f['programme'])) {
            $db->group_start()->where('a.first_choice_id', (int) $f['programme'])->or_where('a.second_choice_id', (int) $f['programme'])->or_where('a.offered_programme_id', (int) $f['programme'])->group_end();
        }
        if (!empty($f['status']) && isset(self::STATUSES[$f['status']])) {
            $db->where('a.status', $f['status']);
        }
        if (!empty($f['q'])) {
            $db->group_start()->like('a.jamb_no', $f['q'])->or_like('oa.firstname', $f['q'])->or_like('oa.lastname', $f['q'])->or_like('oa.reference_no', $f['q'])->group_end();
        }
        return $db->order_by('a.aggregate IS NULL', '', false)->order_by('a.aggregate', 'desc')->order_by('a.utme_score', 'desc')->limit(3000)->get()->result_array();
    }

    // ------------------------------------------------------------------ offer, acceptance, clearance

    /** The level a programme admits into for this entry mode: the first level, or the next one for direct entry. */
    public function entry_level(array $programme, $entry_mode)
    {
        $this->CI->load->library('Institution');
        $levels = $this->CI->institution->programme_levels($programme);
        if (!$levels) {
            return null;
        }
        return (int) ($entry_mode === 'direct_entry' && count($levels) > 1 ? $levels[1]['id'] : $levels[0]['id']);
    }

    public function offer(array $app, $programme_id, $staff_id, $note = '')
    {
        $p = $this->CI->db->where('id', (int) $programme_id)->get('tx_programmes')->row_array();
        if (!$p) {
            return 'Choose a programme.';
        }
        if (!in_array($app['status'], array('applied', 'rejected', 'offered', 'declined'), true)) {
            return 'This applicant is already ' . strtolower(self::STATUSES[$app['status']]) . '.';
        }
        $level = $this->entry_level($p, $app['entry_mode']); // its own queries: worked out before the update's where clause
        $this->CI->db->where('id', (int) $app['id'])->update('tx_applications', array('status' => 'offered', 'offered_programme_id' => (int) $p['id'],
            'offered_level_id' => $level, 'offered_at' => date('Y-m-d H:i:s'), 'offered_by' => (int) $staff_id,
            'decision_note' => mb_substr($note, 0, 255) ?: null, 'updated_at' => date('Y-m-d H:i:s')));
        return null;
    }

    public function set_status(array $app, $status, $note = '')
    {
        $this->CI->db->where('id', (int) $app['id'])->update('tx_applications', array('status' => $status, 'decision_note' => mb_substr($note, 0, 255) ?: null, 'updated_at' => date('Y-m-d H:i:s')));
    }

    public function record_acceptance(array $app, $amount, $ref)
    {
        if ($app['status'] !== 'offered') {
            return 'Only an applicant who was offered admission can accept it.';
        }
        $this->CI->db->where('id', (int) $app['id'])->update('tx_applications', array('status' => 'accepted', 'acceptance_paid_at' => date('Y-m-d H:i:s'),
            'acceptance_amount' => max(0, (float) $amount), 'acceptance_ref' => mb_substr(trim($ref), 0, 60), 'updated_at' => date('Y-m-d H:i:s')));
        return null;
    }

    public function clearance_items()
    {
        return array_values(array_filter(array_map('trim', explode('|', $this->setting('adm_clearance_items'))), 'strlen'));
    }

    /** Ticks (or unticks) clearance items; when every item is ticked the applicant is cleared. */
    public function clear(array $app, array $ticked, $staff_id)
    {
        if (!in_array($app['status'], array('accepted', 'cleared'), true)) {
            return 'Clearance comes after the acceptance fee.';
        }
        $have = json_decode((string) $app['clearance'], true) ?: array();
        $items = $this->clearance_items();
        $now = date('Y-m-d H:i:s');
        $out = array();
        foreach ($items as $item) {
            $on = in_array($item, $ticked, true);
            $out[$item] = $on ? (isset($have[$item]) ? $have[$item] : array('by' => (int) $staff_id, 'at' => $now)) : null;
        }
        $out = array_filter($out);
        $all = count($out) === count($items);
        $this->CI->db->where('id', (int) $app['id'])->update('tx_applications', array('clearance' => json_encode($out), 'status' => $all ? 'cleared' : 'accepted',
            'cleared_at' => $all ? $now : null, 'cleared_by' => $all ? (int) $staff_id : null, 'updated_at' => $now));
        return null;
    }

    /**
     * Enrols a cleared applicant: the application's class/section becomes the offered programme at its entry level,
     * then the online admission enrolment makes the student (record, logins, matric number from the programme).
     * @return array [student id, error]
     */
    public function enrol(array $app, $staff_id)
    {
        $db = $this->CI->db;
        if ($app['status'] !== 'cleared') {
            return array(null, 'Only a cleared applicant can be enrolled.');
        }
        $p = $db->where('id', (int) $app['offered_programme_id'])->get('tx_programmes')->row_array();
        $level = $db->where('id', (int) $app['offered_level_id'])->get('tx_levels')->row_array();
        if (!$p || !$level) {
            return array(null, 'The offered programme or level is missing.');
        }
        $this->CI->load->library('Institution');
        $this->CI->institution->sync_programme((int) $p['id']);
        $p = $db->where('id', (int) $p['id'])->get('tx_programmes')->row_array();
        $class_id = (int) $level['class_id'] ?: (int) $this->CI->institution->sync_level((int) $level['id']);
        $cs = $db->select('id')->where(array('class_id' => $class_id, 'section_id' => (int) $p['section_id']))->get('class_sections')->row_array();
        if (!$cs) {
            return array(null, 'The programme does not run in ' . $level['name'] . ': check its first level and duration.');
        }
        $oa = $db->where('id', (int) $app['online_admission_id'])->get('online_admissions')->row_array();
        $fields = array('roll_no', 'firstname', 'middlename', 'lastname', 'rte', 'mobileno', 'email', 'state', 'city', 'previous_school', 'pincode', 'religion', 'dob',
            'current_address', 'permanent_address', 'category_id', 'adhar_no', 'samagra_id', 'bank_account_no', 'bank_name', 'ifsc_code', 'cast', 'father_name',
            'father_phone', 'father_occupation', 'mother_name', 'mother_phone', 'mother_occupation', 'guardian_email', 'gender', 'guardian_name', 'guardian_relation',
            'guardian_phone', 'guardian_address', 'guardian_is', 'guardian_occupation', 'note', 'image', 'blood_group', 'school_house_id');
        $data = array('id' => (int) $oa['id'], 'class_section_id' => (int) $cs['id'], 'route_pickup_point_id' => null, 'vehroute_id' => null,
            'hostel_room_id' => null, 'admission_date' => date('Y-m-d'));
        foreach ($fields as $f) {
            if (array_key_exists($f, $oa)) {
                $data[$f] = $oa[$f];
            }
        }
        $this->CI->load->model('onlinestudent_model');
        $res = json_decode($this->CI->onlinestudent_model->update($data, array(), array(), 'enroll'), true);
        if (empty($res['record_update_status']) || empty($res['student_id'])) {
            return array(null, 'The student record could not be made (the matric number may already exist).');
        }
        $sid = (int) $res['student_id'];
        $db->where('student_id', $sid)->where('status', 'active')->update('tx_student_programmes', array('entry_mode' => $app['entry_mode']));
        $db->where('id', (int) $app['id'])->update('tx_applications', array('status' => 'enrolled', 'student_id' => $sid, 'enrolled_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
        if ($db->table_exists('tx_onboarding_units')) {
            $this->CI->load->library('Tx_onboarding');
            $this->CI->tx_onboarding->ensure_defaults((int) $app['school_id']);
        }
        return array($sid, null);
    }
}
