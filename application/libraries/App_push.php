<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * The app's notifications (MOBILE_APP_PLAN.md section 5): the inbox (api_notifications) and push to phones
 * through Firebase Cloud Messaging. For one school (the tenant of the request or the cron process).
 *
 * Events are found by looking at what changed (sweep(), from `php index.php cron_all run apppush` every few
 * minutes), so the website's attendance, payment and publishing code stays as it is:
 *   attendance   a student marked absent or late (by hand, in the app or by QR)        -> parents
 *   payment      a fee payment recorded (cash at the office, a gateway, the app)        -> parents, the student
 *   fees_due     fees falling due in 3 days or today (once a day, after 7:00)           -> parents, the student
 *   results      a report card's exam published                                         -> parents, the student
 *   notice       a notice board notice published for parents, students or staff roles   -> those people
 *   message      a teacher's message to a class (api/v1/classes/message)                -> parents or students
 * Each kind can be switched off by the school (System Settings > App Notifications). Only people who have
 * signed in to the app (a live api_tokens row) get rows; nothing from before the school's first sweep is
 * announced. send() then pushes waiting rows (at most a day old) to each phone of the person
 * (api_devices), deleting tokens Firebase no longer knows.
 *
 * Firebase: EDUSYS_FCM_KEY_FILE, the path of the EduSYS Firebase project's service account key (JSON, kept
 * outside the website's folder). Without it the inbox works and nothing is pushed. EDUSYS_FCM_DRYRUN=1 logs
 * the pushes instead of sending them (testing).
 */
class App_push
{
    const KINDS = array(
        'attendance' => 'A child marked absent or late',
        'payment' => 'Payment received',
        'fees_due' => 'Fees due in 3 days and on the day',
        'results' => 'Report card published',
        'notice' => 'New notice',
        'message' => 'Message from a teacher to a class',
    );

    /** How far back a sweep looks, at most (a cron that stopped for a week does not wake everyone). */
    const WINDOW_HOURS = 48;

    private $CI;
    private $setting;
    private $since;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->setting = $this->CI->db->select('id, session_id, app_push_off')->get('sch_settings')->row();
        if ($this->setting) {
            $this->setting->cs = (string) $this->CI->setting_model->getSetting()->currency_symbol;
        }
    }

    // ------------------------------------------------------------------ the school's switches

    public function enabled($kind)
    {
        if (!isset(self::KINDS[$kind]) || !$this->setting) {
            return false;
        }
        $off = array_filter(explode(',', (string) $this->setting->app_push_off));
        return !in_array($kind, $off, true);
    }

    // ------------------------------------------------------------------ adding to inboxes

    /**
     * Adds a notification for each of these people who use the app (once per ref and person).
     * @param string $type staff|student|parent
     * @param int[] $ids users.id (students, parents) or staff.id
     * @return int rows added
     */
    public function notify($type, array $ids, $kind, $ref, $title, $body, $student_id = null, array $data = array())
    {
        if (!$this->enabled($kind)) {
            return 0;
        }
        $ids = $this->app_users($type, $ids);
        if ($ids) { // once per person and ref
            $have = array_column($this->CI->db->select('user_id')->where('user_type', $type)->where('ref', mb_substr($ref, 0, 80))
                ->where_in('user_id', $ids)->get('api_notifications')->result_array(), 'user_id');
            $ids = array_diff($ids, array_map('intval', $have));
        }
        $n = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($ids as $id) {
            $row = array('user_type' => $type, 'user_id' => (int) $id, 'kind' => $kind, 'ref' => mb_substr($ref, 0, 80),
                'title' => mb_substr($title, 0, 150), 'body' => mb_substr($body, 0, 500), 'student_id' => $student_id ? (int) $student_id : null,
                'data' => $data ? json_encode($data) : null, 'created_at' => $now);
            $this->CI->db->insert('api_notifications', $row);
            $n++;
        }
        return $n;
    }

    /** Of these people, those signed in to the app on some phone. */
    private function app_users($type, array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return array();
        }
        return array_map('intval', array_column($this->CI->db->distinct()->select('user_id')->where('user_type', $type)->where_in('user_id', $ids)
            ->where('expires_at >', date('Y-m-d H:i:s'))->get('api_tokens')->result_array(), 'user_id'));
    }

    /** Adds for the parents and the student user of a student (students.id). */
    public function notify_family($student_id, $kind, $ref, $title, $body, $with_student = true, array $data = array())
    {
        $s = $this->CI->db->select('students.parent_id')->where('id', (int) $student_id)->get('students')->row();
        if (!$s) {
            return 0;
        }
        $n = $s->parent_id ? $this->notify('parent', array((int) $s->parent_id), $kind, $ref, $title, $body, $student_id, $data) : 0;
        if ($with_student) {
            $u = $this->CI->db->select('id')->where('user_id', (int) $student_id)->where('role', 'student')->get('users')->row();
            if ($u) {
                $n += $this->notify('student', array((int) $u->id), $kind, $ref, $title, $body, $student_id, $data);
            }
        }
        return $n;
    }

    // ------------------------------------------------------------------ finding events

    /** Looks for new events and adds their notifications. @return array counts per kind */
    public function sweep()
    {
        $out = array();
        if (!$this->setting) {
            return $out;
        }
        if (!$this->start()) {
            return array('started' => 1); // the first sweep only notes where things stand
        }
        foreach (array('attendance', 'payment', 'results', 'notice', 'fees_due') as $kind) {
            if ($this->enabled($kind)) {
                try {
                    $out[$kind] = $this->{'sweep_' . $kind}();
                } catch (Throwable $e) {
                    log_message('error', 'App_push sweep ' . $kind . ': ' . $e->getMessage());
                    $out[$kind] = 'error';
                }
            }
        }
        return $out;
    }

    /** The school's first sweep: remember the time and the exams already published. @return bool already started */
    private function start()
    {
        $row = $this->CI->db->select('created_at')->where('mark', 'since')->get('api_push_marks')->row();
        if ($row) {
            $this->since = max($row->created_at, date('Y-m-d H:i:s', time() - self::WINDOW_HOURS * 3600));
            return true;
        }
        $now = date('Y-m-d H:i:s');
        $this->mark('since');
        foreach ($this->CI->db->select('id')->where('is_publish', 1)->get('cbse_exams')->result_array() as $e) {
            $this->mark('exam:' . $e['id']);
        }
        $this->since = $now;
        return false;
    }

    private function marked($mark)
    {
        return (bool) $this->CI->db->where('mark', $mark)->count_all_results('api_push_marks');
    }

    private function mark($mark)
    {
        if (!$this->marked($mark)) {
            $this->CI->db->insert('api_push_marks', array('mark' => $mark, 'created_at' => date('Y-m-d H:i:s')));
        }
    }

    private function sweep_attendance()
    {
        $types = array();
        foreach ($this->CI->db->select('id, type')->get('attendence_type')->result_array() as $t) {
            $name = strtolower($t['type']);
            if (strpos($name, 'absent') !== false) {
                $types[(int) $t['id']] = 'absent';
            } elseif (strpos($name, 'late') !== false && strpos($name, 'excuse') === false) {
                $types[(int) $t['id']] = 'late';
            }
        }
        if (!$types) {
            return 0;
        }
        $rows = $this->CI->db->select('student_attendences.id, student_attendences.date, student_attendences.attendence_type_id, student_attendences.remark,
                students.id AS student_id, students.firstname, classes.class, sections.section')
            ->from('student_attendences')->join('student_session', 'student_session.id = student_attendences.student_session_id')
            ->join('students', 'students.id = student_session.student_id')->join('classes', 'classes.id = student_session.class_id')
            ->join('sections', 'sections.id = student_session.section_id')
            ->where('student_attendences.created_at >=', $this->since)->where('student_attendences.date >=', date('Y-m-d', strtotime('-1 day')))
            ->where_in('student_attendences.attendence_type_id', array_keys($types))->get()->result_array();
        $n = 0;
        foreach ($rows as $r) {
            $what = $types[(int) $r['attendence_type_id']];
            $day = $r['date'] === date('Y-m-d') ? 'today' : 'on ' . date('l j F', strtotime($r['date']));
            $title = $r['firstname'] . ($what === 'absent' ? ' was marked absent ' : ' came late ') . $day;
            $body = $r['class'] . ' ' . $r['section'] . (trim((string) $r['remark']) !== '' ? ' · ' . trim($r['remark']) : '') . '. Contact the school if this is not right.';
            $n += $this->notify_family((int) $r['student_id'], 'attendance', 'att:' . $r['id'] . ':' . $r['attendence_type_id'], $title, $body, false,
                array('date' => $r['date']));
        }
        return $n;
    }

    private function sweep_payment()
    {
        $rows = $this->CI->db->select('student_fees_deposite.id, student_fees_deposite.amount_detail, student_fees_master.student_session_id AS ss_fee,
                student_transport_fees.student_session_id AS ss_bus', false)
            ->from('student_fees_deposite')
            ->join('student_fees_master', 'student_fees_master.id = student_fees_deposite.student_fees_master_id', 'left')
            ->join('student_transport_fees', 'student_transport_fees.id = student_fees_deposite.student_transport_fee_id', 'left')
            ->where('student_fees_deposite.created_at >=', $this->since)->get()->result_array();
        $since_day = substr($this->since, 0, 10);
        $per_student = array(); // one notification per student and payment day, however many fees it paid
        foreach ($rows as $r) {
            $ss = (int) ($r['ss_fee'] ?: $r['ss_bus']);
            $detail = json_decode((string) $r['amount_detail'], true);
            if (!$ss || !is_array($detail)) {
                continue;
            }
            foreach ($detail as $inv => $d) {
                $date = isset($d['date']) ? date('Y-m-d', strtotime($d['date'])) : '';
                $paid = (float) (isset($d['amount']) ? $d['amount'] : 0) + (float) (isset($d['amount_fine']) ? $d['amount_fine'] : 0);
                if ($date < $since_day || $paid <= 0) {
                    continue;
                }
                $k = $ss . '|' . $date;
                if (!isset($per_student[$k])) {
                    $per_student[$k] = array('ss' => $ss, 'date' => $date, 'amount' => 0, 'refs' => array());
                }
                $per_student[$k]['amount'] += $paid;
                $per_student[$k]['refs'][] = $r['id'] . '.' . $inv;
            }
        }
        $n = 0;
        foreach ($per_student as $p) {
            sort($p['refs']);
            $ref = 'pay:' . substr(md5(implode(',', $p['refs'])), 0, 20);
            $s = $this->CI->db->select('students.id, students.firstname')->from('student_session')->join('students', 'students.id = student_session.student_id')
                ->where('student_session.id', $p['ss'])->get()->row();
            if (!$s) {
                continue;
            }
            $money = $this->money($p['amount']);
            $n += $this->notify_family((int) $s->id, 'payment', $ref, 'Payment received: ' . $money,
                $money . ' paid towards ' . $s->firstname . '\'s fees' . ($p['date'] === date('Y-m-d') ? ' today' : ' on ' . date('j F', strtotime($p['date']))) . '. Thank you.',
                true, array('date' => $p['date']));
        }
        return $n;
    }

    private function sweep_results()
    {
        $n = 0;
        require_once APPPATH . 'libraries/Institution.php';
        if (Institution::is_tertiary()) {
            // a course's results published since the last sweep: its students (and their parents) hear of it once
            foreach ($this->CI->db->select('cr.course_id, cr.semester_id, c.code, c.title')->from('tx_course_results cr')->join('tx_courses c', 'c.id = cr.course_id')
                ->where('cr.stage', 'published')->where('cr.published_at >=', $this->since)->get()->result_array() as $r) {
                $ref = 'txres:' . $r['course_id'] . ':' . $r['semester_id'];
                foreach ($this->CI->db->select('st.id, st.firstname')->from('tx_registration_courses rc')->join('tx_registrations rg', 'rg.id = rc.registration_id')
                    ->join('students st', 'st.id = rg.student_id')->where(array('rc.course_id' => (int) $r['course_id'], 'rg.semester_id' => (int) $r['semester_id']))
                    ->where('rg.status <>', 'draft')->where('rc.dropped_at IS NULL', null, false)->get()->result_array() as $st) {
                    $n += $this->notify_family((int) $st['id'], 'results', $ref, $r['code'] . ' results are out',
                        $st['firstname'] . '\'s result in ' . $r['code'] . ' (' . $r['title'] . ') is published. Open Results to see it.', true,
                        array('course_id' => (int) $r['course_id']));
                }
            }
        }
        foreach ($this->CI->db->select('cbse_exams.id, cbse_exams.name, cbse_terms.name AS term')->from('cbse_exams')
            ->join('cbse_terms', 'cbse_terms.id = cbse_exams.cbse_term_id', 'left')->where('cbse_exams.is_publish', 1)->get()->result_array() as $e) {
            if ($this->marked('exam:' . $e['id'])) {
                continue;
            }
            $this->mark('exam:' . $e['id']);
            $label = trim(($e['term'] ? $e['term'] . ' ' : '') . $e['name']);
            foreach ($this->CI->db->select('students.id, students.firstname')->from('cbse_exam_students')
                ->join('student_session', 'student_session.id = cbse_exam_students.student_session_id')
                ->join('students', 'students.id = student_session.student_id')->where('cbse_exam_students.cbse_exam_id', (int) $e['id'])
                ->where('students.is_active', 'yes')->get()->result_array() as $s) {
                $n += $this->notify_family((int) $s['id'], 'results', 'exam:' . $e['id'], $s['firstname'] . '\'s report card is ready',
                    $label . '. Open Results to see it.', true, array('exam_id' => (int) $e['id']));
            }
        }
        return $n;
    }

    private function sweep_notice()
    {
        $n = 0;
        $today = date('Y-m-d');
        $rows = $this->CI->db->select('id, title, message, visible_student, visible_parent, visible_staff')
            ->where('publish_date <=', $today)->where('publish_date >=', max(substr($this->since, 0, 10), date('Y-m-d', strtotime('-2 days'))))
            ->get('send_notification')->result_array();
        foreach ($rows as $r) {
            if ($this->marked('notice:' . $r['id'])) {
                continue;
            }
            $this->mark('notice:' . $r['id']);
            $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $r['message']), ENT_QUOTES, 'UTF-8')));
            $body = mb_strlen($text) > 160 ? rtrim(mb_substr($text, 0, 157)) . '…' : $text;
            $data = array('notice_id' => (int) $r['id']);
            $ref = 'notice:' . $r['id'];
            if ($r['visible_parent'] === 'Yes') {
                $n += $this->notify('parent', $this->everyone('parent'), 'notice', $ref, $r['title'], $body, null, $data);
            }
            if ($r['visible_student'] === 'Yes') {
                $n += $this->notify('student', $this->everyone('student'), 'notice', $ref, $r['title'], $body, null, $data);
            }
            if ($r['visible_staff'] === 'Yes') {
                $roles = array_column($this->CI->db->select('role_id')->where('send_notification_id', (int) $r['id'])->get('notification_roles')->result_array(), 'role_id');
                $this->CI->db->select('staff_roles.staff_id')->from('staff_roles')->join('roles', 'roles.id = staff_roles.role_id');
                if ($roles) {
                    $this->CI->db->group_start()->where_in('staff_roles.role_id', $roles)->or_where('roles.is_superadmin', 1)->group_end();
                } else {
                    $this->CI->db->where('roles.is_superadmin', 1);
                }
                $n += $this->notify('staff', array_column($this->CI->db->get()->result_array(), 'staff_id'), 'notice', $ref, $r['title'], $body, null, $data);
            }
        }
        return $n;
    }

    /** Everyone of a kind who uses the app (the notice board's parents or students are the whole school). */
    private function everyone($type)
    {
        return array_column($this->CI->db->distinct()->select('user_id')->where('user_type', $type)->where('expires_at >', date('Y-m-d H:i:s'))
            ->get('api_tokens')->result_array(), 'user_id');
    }

    /** Once a day after 7:00: fees due in 3 days or today, per student of a family that uses the app. */
    private function sweep_fees_due()
    {
        $today = date('Y-m-d');
        if ((int) date('G') < 7 || $this->marked('due:' . $today)) {
            return 0;
        }
        $this->mark('due:' . $today);
        $parents = $this->everyone('parent');
        $student_users = $this->everyone('student');
        $students = array();
        if ($parents) {
            foreach ($this->CI->db->select('id')->where_in('parent_id', $parents)->where('is_active', 'yes')->get('students')->result_array() as $s) {
                $students[(int) $s['id']] = true;
            }
        }
        if ($student_users) {
            foreach ($this->CI->db->select('user_id')->where_in('id', $student_users)->where('role', 'student')->get('users')->result_array() as $u) {
                $students[(int) $u['user_id']] = true;
            }
        }
        if (!$students) {
            return 0;
        }
        $this->CI->load->library('Portal_dues');
        $soon = date('Y-m-d', strtotime('+3 days'));
        $n = 0;
        foreach ($this->CI->db->select('student_session.id AS ss, student_session.route_pickup_point_id, students.id, students.firstname')
            ->from('student_session')->join('students', 'students.id = student_session.student_id')
            ->where('student_session.session_id', (int) $this->setting->session_id)->where_in('students.id', array_keys($students))->get()->result_array() as $s) {
            $due = array('today' => 0, 'soon' => 0);
            foreach ($this->CI->portal_dues->owing((int) $s['ss'], $s['route_pickup_point_id']) as $f) {
                if ($f['due_date'] === $today) {
                    $due['today'] += $f['amount_balance'];
                } elseif ($f['due_date'] === $soon) {
                    $due['soon'] += $f['amount_balance'];
                }
            }
            foreach ($due as $when => $amount) {
                if ($amount > 0.004) {
                    $title = $when === 'today' ? 'Fees due today: ' . $this->money($amount) : 'Fees due in 3 days: ' . $this->money($amount);
                    $n += $this->notify_family((int) $s['id'], 'fees_due', 'due:' . $s['ss'] . ':' . ($when === 'today' ? $today : $soon), $title,
                        'For ' . $s['firstname'] . ($when === 'today' ? '' : ', due on ' . date('j F', strtotime($soon))) . '. Open Fees to pay.', true);
                }
            }
        }
        return $n;
    }

    private function money($amount)
    {
        $symbol = $this->setting && $this->setting->cs ? $this->setting->cs : '';
        $n = (float) $amount;
        return $symbol . number_format($n, abs($n - round($n)) < 0.005 ? 0 : 2);
    }

    // ------------------------------------------------------------------ pushing

    /** Pushes the waiting notifications (at most a day old) to the people's phones. @return array counts */
    public function send($limit = 500)
    {
        $out = array('sent' => 0, 'no_phone' => 0, 'failed' => 0, 'tokens_removed' => 0);
        $rows = $this->CI->db->where('push_state', 0)->where('created_at >', date('Y-m-d H:i:s', time() - 86400))
            ->order_by('id')->limit($limit)->get('api_notifications')->result_array();
        if (!$rows) {
            return $out;
        }
        $fcm = $this->fcm();
        if (!$fcm) {
            return $out + array('note' => 'EDUSYS_FCM_KEY_FILE is not set: nothing pushed');
        }
        foreach ($rows as $r) {
            $tokens = $this->CI->db->select('id, push_token')->where('user_type', $r['user_type'])->where('user_id', (int) $r['user_id'])->get('api_devices')->result_array();
            if (!$tokens) {
                $this->CI->db->where('id', (int) $r['id'])->update('api_notifications', array('push_state' => 2));
                $out['no_phone']++;
                continue;
            }
            $ok = false;
            $retry = false;
            foreach ($tokens as $t) {
                $res = $this->push($fcm, $t['push_token'], $r);
                if ($res === 'ok') {
                    $ok = true;
                } elseif ($res === 'gone') {
                    $this->CI->db->where('id', (int) $t['id'])->delete('api_devices');
                    $out['tokens_removed']++;
                } else {
                    $retry = true;
                }
            }
            $tries = (int) $r['push_tries'] + 1;
            if ($ok) {
                $state = 1;
                $out['sent']++;
            } elseif (!$retry) {
                $state = 2; // every token was gone
                $out['no_phone']++;
            } elseif ($tries < 3) {
                $state = 0; // again on the next run
            } else {
                $state = 3;
                $out['failed']++;
            }
            $this->CI->db->where('id', (int) $r['id'])->update('api_notifications', array('push_state' => $state, 'push_tries' => $tries,
                'pushed_at' => $ok ? date('Y-m-d H:i:s') : null));
        }
        return $out;
    }

    /** ['project', 'token'] for Firebase, or null when not set up. The access token is kept for 50 minutes. */
    private function fcm()
    {
        $file = getenv('EDUSYS_FCM_KEY_FILE');
        if (!$file || !is_readable($file)) {
            return null;
        }
        $key = json_decode((string) file_get_contents($file), true);
        if (!is_array($key) || empty($key['project_id']) || empty($key['private_key'])) {
            log_message('error', 'App_push: EDUSYS_FCM_KEY_FILE is not a service account key');
            return null;
        }
        if (getenv('EDUSYS_FCM_DRYRUN')) {
            return array('project' => $key['project_id'], 'token' => 'dry-run');
        }
        $cache = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'edusys_fcm_' . substr(md5($file), 0, 10) . '.json';
        $have = is_readable($cache) ? json_decode((string) file_get_contents($cache), true) : null;
        if (is_array($have) && !empty($have['token']) && $have['until'] > time()) {
            return array('project' => $key['project_id'], 'token' => $have['token']);
        }
        require_once APPPATH . 'third_party/omnipay/vendor/autoload.php';
        try {
            $creds = new Google\Auth\Credentials\ServiceAccountCredentials('https://www.googleapis.com/auth/firebase.messaging', $key);
            $t = $creds->fetchAuthToken(Google\Auth\HttpHandler\HttpHandlerFactory::build());
        } catch (Throwable $e) {
            log_message('error', 'App_push: Firebase sign-in failed: ' . $e->getMessage());
            return null;
        }
        if (empty($t['access_token'])) {
            return null;
        }
        @file_put_contents($cache, json_encode(array('token' => $t['access_token'], 'until' => time() + 3000)), LOCK_EX);
        @chmod($cache, 0600);
        return array('project' => $key['project_id'], 'token' => $t['access_token']);
    }

    /** One push. @return string ok | gone (the phone's token is no longer valid) | retry */
    private function push(array $fcm, $token, array $n)
    {
        $data = array('kind' => (string) $n['kind'], 'id' => (string) $n['id'], 'student_id' => (string) (int) $n['student_id']);
        foreach ((array) json_decode((string) $n['data'], true) as $k => $v) {
            $data[(string) $k] = (string) $v; // FCM data values are strings
        }
        $message = array('message' => array(
            'token' => $token,
            'notification' => array('title' => $n['title'], 'body' => $n['body']),
            'data' => $data,
            'android' => array('priority' => 'high', 'notification' => array('sound' => 'default', 'tag' => (string) $n['ref'])),
            'apns' => array('payload' => array('aps' => array('sound' => 'default', 'thread-id' => (string) $n['kind']))),
        ));
        if ($fcm['token'] === 'dry-run') {
            log_message('error', 'App_push dry run: ' . json_encode($message));
            return 'ok';
        }
        $ch = curl_init('https://fcm.googleapis.com/v1/projects/' . rawurlencode($fcm['project']) . '/messages:send');
        curl_setopt_array($ch, array(CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => array('Authorization: Bearer ' . $fcm['token'], 'Content-Type: application/json'),
            CURLOPT_POSTFIELDS => json_encode($message)));
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($status === 200) {
            return 'ok';
        }
        $err = json_decode((string) $body, true);
        $code = '';
        foreach ((array) (isset($err['error']['details']) ? $err['error']['details'] : array()) as $d) {
            if (isset($d['errorCode'])) {
                $code = $d['errorCode'];
            }
        }
        if ($status === 404 || $code === 'UNREGISTERED' || ($status === 400 && $code === 'INVALID_ARGUMENT' && stripos((string) $body, 'token') !== false)) {
            return 'gone';
        }
        log_message('error', 'App_push: FCM ' . $status . ' ' . substr((string) $body, 0, 300));
        return 'retry';
    }
}
