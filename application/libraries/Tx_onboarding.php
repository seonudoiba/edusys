<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Newly admitted / fresh students' onboarding registrations (medical screening, registry verification,
 * bursary, faculty, department, library, ICT/ID card, student affairs, etc.) in higher institutions.
 *
 * Schools configure the registration units they require (tx_onboarding_units). Newly enrolled students
 * submit details and documents from the student portal (user/Onboarding); unit staff review, record a
 * reference number, and clear or return each step (tertiary/Onboarding); once all active units are
 * cleared, a printable Freshers' Clearance Certificate is available.
 */
class Tx_onboarding
{
    const STATUSES = array(
        'pending' => 'Not submitted',
        'submitted' => 'Submitted (pending review)',
        'returned' => 'Returned for correction',
        'cleared' => 'Cleared',
    );

    const KINDS = array(
        'general' => 'Standard unit / document clearance',
        'medical' => 'Medical screening form',
    );

    const BLOOD_GROUPS = array('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-');
    const GENOTYPES = array('AA', 'AS', 'AC', 'SS', 'SC', 'CC');
    const FILE_TYPES = array('pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx');
    const MAX_MB = 10;

    const DEFAULT_UNITS = array(
        array(
            'code' => 'medical',
            'name' => 'Medical Screening & Clinic',
            'kind' => 'medical',
            'requires_upload' => 0,
            'description' => 'Fill in your blood group, genotype, medical history and emergency contact; upload your medical fitness / lab slip if issued.',
        ),
        array(
            'code' => 'registry',
            'name' => 'Registry (Document Verification)',
            'kind' => 'general',
            'requires_upload' => 1,
            'description' => 'Upload your JAMB admission letter, O\'Level result(s) and birth certificate / age declaration for verification.',
        ),
        array(
            'code' => 'bursary',
            'name' => 'Bursary (Fees Clearance)',
            'kind' => 'general',
            'requires_upload' => 0,
            'description' => 'Provide your acceptance / school fees payment reference or upload your bursary receipt for clearance.',
        ),
        array(
            'code' => 'faculty',
            'name' => 'Faculty Registration',
            'kind' => 'general',
            'requires_upload' => 0,
            'description' => 'Submit your faculty registration / faculty dues receipt details for Faculty Officer sign-off.',
        ),
        array(
            'code' => 'department',
            'name' => 'Departmental Registration',
            'kind' => 'general',
            'requires_upload' => 0,
            'description' => 'Submit your departmental dues / student file details for HOD or Departmental Officer clearance.',
        ),
        array(
            'code' => 'library',
            'name' => 'Library Registration',
            'kind' => 'general',
            'requires_upload' => 0,
            'description' => 'Complete your library registration for your student library card and orientation clearance.',
        ),
        array(
            'code' => 'ict',
            'name' => 'ICT, Portal & ID Card Capture',
            'kind' => 'general',
            'requires_upload' => 0,
            'description' => 'Complete biometrics / ID card capture and institutional portal verification.',
        ),
        array(
            'code' => 'student_affairs',
            'name' => 'Student Affairs & Matriculation Oath',
            'kind' => 'general',
            'requires_upload' => 0,
            'description' => 'Submit your signed student attestation / matriculation oath details.',
        ),
    );

    /** @var CI_Controller */
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    public static function upload_dir()
    {
        $dir = upload_root() . 'tertiary/onboarding/';
        $fs = upload_fs_path($dir);
        if (!is_dir($fs)) {
            @mkdir($fs, 0755, true);
        }
        return $dir;
    }

    /** Seeds the default onboarding units for a higher institution if it has none yet. */
    public function ensure_defaults($school_id)
    {
        $db = $this->CI->db;
        $sid = (int) $school_id;
        if (!$db->table_exists('tx_onboarding_units')) {
            return;
        }
        if ($db->where('school_id', $sid)->count_all_results('tx_onboarding_units')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        foreach (self::DEFAULT_UNITS as $i => $u) {
            $db->insert('tx_onboarding_units', array(
                'school_id' => $sid,
                'code' => $u['code'],
                'name' => $u['name'],
                'kind' => $u['kind'],
                'description' => $u['description'],
                'requires_upload' => (int) $u['requires_upload'],
                'sort' => ($i + 1) * 10,
                'active' => 1,
                'created_at' => $now,
            ));
        }
    }

    public function units($only_active = true)
    {
        $db = $this->CI->db;
        if (!$db->table_exists('tx_onboarding_units')) {
            return array();
        }
        if ($only_active) {
            $db->where('active', 1);
        }
        return $db->order_by('sort')->order_by('id')->get('tx_onboarding_units')->result_array();
    }

    /** Whether the student should see Freshers Registration in the student portal. */
    public function is_fresher_eligible($student_id)
    {
        $db = $this->CI->db;
        $sid = (int) $student_id;
        if (!$sid || !$db->table_exists('tx_onboarding_units') || !$db->table_exists('tx_onboarding_records')) {
            return false;
        }
        if ($db->where('student_id', $sid)->count_all_results('tx_onboarding_records')) {
            return true;
        }
        if (!$db->where('active', 1)->count_all_results('tx_onboarding_units')) {
            return false;
        }
        $curSession = (int) $this->CI->setting_model->getCurrentSession();
        $sp = $db->select('entry_session_id, entry_level_id, current_level_id')
            ->where(array('student_id' => $sid, 'status' => 'active'))
            ->order_by('id', 'desc')
            ->get('tx_student_programmes')
            ->row_array();
        if ($sp) {
            if ((int) $sp['entry_session_id'] === $curSession) {
                return true;
            }
            if ($sp['entry_level_id'] && (int) $sp['current_level_id'] === (int) $sp['entry_level_id']) {
                return true;
            }
        }
        if ($db->table_exists('tx_applications') && $db->where(array('student_id' => $sid, 'session_id' => $curSession, 'status' => 'enrolled'))->count_all_results('tx_applications')) {
            return true;
        }
        return false;
    }

    /** Student identity, active programme, department, faculty, level, and admission info. */
    public function student_info($student_id)
    {
        $db = $this->CI->db;
        $row = $db->select('st.id, st.admission_no, st.firstname, st.middlename, st.lastname, st.gender, st.dob, st.mobileno, st.email, st.image, st.blood_group,
                sp.programme_id, sp.entry_session_id, sp.entry_mode, sp.entry_level_id, sp.current_level_id,
                p.name AS programme, p.code AS programme_code, d.name AS department, f.name AS faculty,
                l.name AS level, es.session AS entry_session, a.jamb_no, a.session_id AS app_session_id', false)
            ->from('students st')
            ->join('tx_student_programmes sp', "sp.student_id = st.id AND sp.status <> 'changed'", 'left')
            ->join('tx_programmes p', 'p.id = sp.programme_id', 'left')
            ->join('tx_departments d', 'd.id = p.department_id', 'left')
            ->join('tx_faculties f', 'f.id = d.faculty_id', 'left')
            ->join('tx_levels l', 'l.id = sp.current_level_id', 'left')
            ->join('sessions es', 'es.id = sp.entry_session_id', 'left')
            ->join('tx_applications a', 'a.student_id = st.id', 'left')
            ->where('st.id', (int) $student_id)
            ->order_by('sp.id', 'desc')
            ->get()
            ->row_array();
        return $row ?: null;
    }

    /** Student's onboarding records keyed by unit_id. */
    public function student_records($student_id)
    {
        $db = $this->CI->db;
        if (!$db->table_exists('tx_onboarding_records')) {
            return array();
        }
        $rows = $db->select('r.*, s.name AS staff_name, s.surname AS staff_surname')
            ->from('tx_onboarding_records r')
            ->join('staff s', 's.id = r.reviewed_by', 'left')
            ->where('r.student_id', (int) $student_id)
            ->get()
            ->result_array();
        $out = array();
        foreach ($rows as $r) {
            $r['data'] = json_decode((string) $r['form_data'], true) ?: array();
            $out[(int) $r['unit_id']] = $r;
        }
        return $out;
    }

    /** Summary counts across active units for one student. */
    public static function summary(array $units, array $records)
    {
        $counts = array('total' => count($units), 'cleared' => 0, 'submitted' => 0, 'returned' => 0, 'pending' => 0);
        foreach ($units as $u) {
            $uid = (int) $u['id'];
            $st = isset($records[$uid]) ? $records[$uid]['status'] : 'pending';
            if (!isset($counts[$st])) {
                $st = 'pending';
            }
            $counts[$st]++;
        }
        $counts['complete'] = $counts['total'] > 0 && $counts['cleared'] === $counts['total'];
        return $counts;
    }

    /**
     * Newly admitted / fresh students for a session, with per-unit summary and status filtering.
     * Includes: students with entry_session_id = session, enrolled tx_applications of session, or
     * any student with an onboarding record in that session.
     */
    public function freshers(array $f)
    {
        $db = $this->CI->db;
        $session = (int) ($f['session'] ?? 0);
        $units = $this->units(true);
        $unitIds = array_map('intval', array_column($units, 'id'));

        $db->select('st.id AS student_id, st.admission_no, st.firstname, st.middlename, st.lastname, st.gender, st.image,
                MAX(sp.programme_id) AS programme_id, MAX(sp.entry_mode) AS entry_mode, MAX(sp.entry_session_id) AS entry_session_id,
                MAX(p.name) AS programme, MAX(p.code) AS programme_code, MAX(l.name) AS level, MAX(a.jamb_no) AS jamb_no', false)
            ->from('students st')
            ->join('tx_student_programmes sp', "sp.student_id = st.id AND sp.status = 'active'", 'left')
            ->join('tx_programmes p', 'p.id = sp.programme_id', 'left')
            ->join('tx_levels l', 'l.id = sp.current_level_id', 'left')
            ->join('tx_applications a', 'a.student_id = st.id', 'left')
            ->where('st.is_active', 'yes');

        if ($session) {
            $schoolId = (int) Tenant::id();
            $db->group_start()
                ->where('sp.entry_session_id', $session)
                ->or_where('a.session_id', $session)
                ->or_where('EXISTS (SELECT 1 FROM tx_onboarding_records r WHERE r.school_id = ' . $schoolId . ' AND r.student_id = st.id AND r.session_id = ' . $session . ')', null, false) // tenancy-lint: ok school_id given
                ->group_end();
        }
        if (!empty($f['programme'])) {
            $db->where('sp.programme_id', (int) $f['programme']);
        }
        if (!empty($f['q'])) {
            $db->group_start()
                ->like('st.admission_no', $f['q'])
                ->or_like('st.firstname', $f['q'])
                ->or_like('st.lastname', $f['q'])
                ->or_like('a.jamb_no', $f['q'])
                ->group_end();
        }

        $students = $db->group_by('st.id')->order_by('st.lastname')->order_by('st.firstname')->limit(2000)->get()->result_array();
        if (!$students) {
            return array();
        }

        $sids = array_map('intval', array_column($students, 'student_id'));
        $recMap = array();
        if ($unitIds && $db->table_exists('tx_onboarding_records')) {
            $recs = $db->select('student_id, unit_id, status, submitted_at, reviewed_at')
                ->where_in('student_id', $sids)
                ->where_in('unit_id', $unitIds)
                ->get('tx_onboarding_records')
                ->result_array();
            foreach ($recs as $r) {
                $recMap[(int) $r['student_id']][(int) $r['unit_id']] = $r;
            }
        }

        $unitFilter = !empty($f['unit']) ? (int) $f['unit'] : 0;
        $statusFilter = (string) ($f['status'] ?? '');
        $out = array();
        foreach ($students as $s) {
            $sid = (int) $s['student_id'];
            $recs = $recMap[$sid] ?? array();
            $sum = self::summary($units, $recs);

            if ($unitFilter) {
                $uStatus = isset($recs[$unitFilter]) ? $recs[$unitFilter]['status'] : 'pending';
                if ($statusFilter !== '' && $statusFilter !== 'all_cleared' && $uStatus !== $statusFilter) {
                    continue;
                }
                if ($statusFilter === 'all_cleared' && !$sum['complete']) {
                    continue;
                }
            } elseif ($statusFilter === 'all_cleared') {
                if (!$sum['complete']) {
                    continue;
                }
            } elseif ($statusFilter !== '' && isset(self::STATUSES[$statusFilter])) {
                if (empty($sum[$statusFilter])) {
                    continue;
                }
            }

            $s['records'] = $recs;
            $s['summary'] = $sum;
            $out[] = $s;
        }
        return $out;
    }

    /** Student submits or updates a registration unit from the student portal. @return string|null error */
    public function submit_unit($student_id, array $unit, array $post, $file_field = 'file')
    {
        $db = $this->CI->db;
        $sid = (int) $student_id;
        $uid = (int) $unit['id'];
        if (empty($unit['active'])) {
            return 'This registration unit is not active.';
        }
        $existing = $db->where(array('student_id' => $sid, 'unit_id' => $uid))->get('tx_onboarding_records')->row_array();
        if ($existing && $existing['status'] === 'cleared') {
            return $unit['name'] . ' has already been cleared.';
        }

        $data = array();
        if ($unit['kind'] === 'medical') {
            $bg = strtoupper(trim((string) ($post['blood_group'] ?? '')));
            $gt = strtoupper(trim((string) ($post['genotype'] ?? '')));
            $emName = mb_substr(trim(strip_tags((string) ($post['emergency_name'] ?? ''))), 0, 120);
            $emPhone = mb_substr(trim(strip_tags((string) ($post['emergency_phone'] ?? ''))), 0, 30);
            if (!in_array($bg, self::BLOOD_GROUPS, true) || !in_array($gt, self::GENOTYPES, true)) {
                return 'Choose your blood group and genotype.';
            }
            if ($emName === '' || $emPhone === '') {
                return 'Enter an emergency contact name and phone number.';
            }
            $data = array(
                'blood_group' => $bg,
                'genotype' => $gt,
                'allergies' => mb_substr(trim(strip_tags((string) ($post['allergies'] ?? ''))), 0, 255),
                'conditions' => mb_substr(trim(strip_tags((string) ($post['conditions'] ?? ''))), 0, 255),
                'emergency_name' => $emName,
                'emergency_phone' => $emPhone,
                'student_note' => mb_substr(trim(strip_tags((string) ($post['student_note'] ?? ''))), 0, 500),
            );
        } else {
            $ref = mb_substr(trim(strip_tags((string) ($post['ref_no'] ?? ''))), 0, 80);
            $note = mb_substr(trim(strip_tags((string) ($post['student_note'] ?? ''))), 0, 500);
            $data = array(
                'ref_no' => $ref,
                'student_note' => $note,
            );
        }

        $attachment = $existing ? $existing['attachment'] : null;
        if (!empty($_FILES[$file_field]['name'])) {
            $err = isset($_FILES[$file_field]['error']) ? (int) $_FILES[$file_field]['error'] : UPLOAD_ERR_NO_FILE;
            if ($err !== UPLOAD_ERR_OK && $err !== UPLOAD_ERR_NO_FILE) {
                return 'Could not upload the file (it may exceed the server upload limit).';
            }
        }
        if (!empty($_FILES[$file_field]['name']) && is_uploaded_file($_FILES[$file_field]['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES[$file_field]['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, self::FILE_TYPES, true)) {
                return 'Upload a PDF, image (JPG, PNG) or Word document.';
            }
            if ($_FILES[$file_field]['size'] > self::MAX_MB * 1048576) {
                return 'The file must not exceed ' . self::MAX_MB . ' MB.';
            }
            $this->CI->load->library('media_storage');
            $saved = $this->CI->media_storage->fileupload($file_field, self::upload_dir());
            if (!$saved) {
                return 'Could not save the uploaded file; please try again.';
            }
            if ($attachment) {
                $this->CI->media_storage->filedelete($attachment, self::upload_dir());
            }
            $attachment = $saved;
        }

        if (!empty($unit['requires_upload']) && !$attachment) {
            return 'Please attach the supporting document for ' . $unit['name'] . '.';
        }
        if ($unit['kind'] !== 'medical' && empty($unit['requires_upload']) && $data['ref_no'] === '' && $data['student_note'] === '' && !$attachment) {
            return 'Provide a reference number, details, or an attachment before submitting.';
        }

        $info = $this->student_info($sid);
        $sessionId = ($info && !empty($info['entry_session_id']))
            ? (int) $info['entry_session_id']
            : (int) $this->CI->setting_model->getCurrentSession();

        if ($unit['kind'] === 'medical' && !empty($data['blood_group']) && $info && empty($info['blood_group'])) {
            $db->where('id', $sid)->update('students', array('blood_group' => $data['blood_group']));
        }

        $now = date('Y-m-d H:i:s');
        $row = array(
            'session_id' => $sessionId,
            'status' => 'submitted',
            'form_data' => json_encode($data),
            'attachment' => $attachment,
            'submitted_at' => $now,
            'updated_at' => $now,
        );
        if ($existing) {
            $db->where('id', (int) $existing['id'])->update('tx_onboarding_records', $row);
        } else {
            $db->insert('tx_onboarding_records', $row + array(
                'student_id' => $sid,
                'unit_id' => $uid,
                'created_at' => $now,
            ));
        }
        return null;
    }

    /** Staff reviews (clears, returns or resets) one unit for a student. @return string|null error */
    public function review_unit($student_id, array $unit, $decision, $staff_id, $staff_ref = '', $staff_note = '')
    {
        $db = $this->CI->db;
        $sid = (int) $student_id;
        $uid = (int) $unit['id'];
        if (!in_array($decision, array('cleared', 'returned', 'pending'), true)) {
            return 'Unknown review action.';
        }
        $staffRef = mb_substr(trim(strip_tags((string) $staff_ref)), 0, 80);
        $staffNote = mb_substr(trim(strip_tags((string) $staff_note)), 0, 255);
        if ($decision === 'returned' && $staffNote === '') {
            return 'Give a reason when returning a registration for correction.';
        }

        $existing = $db->where(array('student_id' => $sid, 'unit_id' => $uid))->get('tx_onboarding_records')->row_array();
        $info = $this->student_info($sid);
        $sessionId = ($existing && !empty($existing['session_id']))
            ? (int) $existing['session_id']
            : (($info && !empty($info['entry_session_id'])) ? (int) $info['entry_session_id'] : (int) $this->CI->setting_model->getCurrentSession());

        $now = date('Y-m-d H:i:s');
        $row = array(
            'session_id' => $sessionId,
            'status' => $decision,
            'staff_ref' => $staffRef !== '' ? $staffRef : null,
            'staff_note' => $staffNote !== '' ? $staffNote : null,
            'reviewed_by' => $decision === 'pending' ? null : (int) $staff_id,
            'reviewed_at' => $decision === 'pending' ? null : $now,
            'updated_at' => $now,
        );
        if ($existing) {
            $db->where('id', (int) $existing['id'])->update('tx_onboarding_records', $row);
        } else {
            $db->insert('tx_onboarding_records', $row + array(
                'student_id' => $sid,
                'unit_id' => $uid,
                'form_data' => '{}',
                'created_at' => $now,
            ));
        }
        return null;
    }

    /** Data for the printable Freshers' Clearance Certificate / Slip. */
    public function document_data($student_id)
    {
        $student = $this->student_info($student_id);
        if (!$student) {
            return null;
        }
        $units = $this->units(true);
        $records = $this->student_records($student_id);
        $summary = self::summary($units, $records);
        $school = $this->CI->db->select('name, address, image, phone, email')->get('sch_settings')->row_array();
        $medical = array();
        foreach ($units as $u) {
            if ($u['kind'] === 'medical' && isset($records[(int) $u['id']])) {
                $medical = $records[(int) $u['id']]['data'] ?? array();
                $medical['staff_ref'] = $records[(int) $u['id']]['staff_ref'] ?? '';
                break;
            }
        }
        return array(
            'student' => $student,
            'units' => $units,
            'records' => $records,
            'summary' => $summary,
            'medical' => $medical,
            'school' => $school,
        );
    }
}
