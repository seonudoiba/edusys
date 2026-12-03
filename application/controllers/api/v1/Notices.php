<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';

/**
 * The notice board (Messages > Notice Board) for the signed-in person: students, parents or staff.
 *
 *   GET  api/v1/notices[?page=1]      20 a page, newest first: id, title, publish_date, summary, read, attachment
 *   GET  api/v1/notices/view?id=      one notice: the message as plain text and as basic HTML; marks it read
 *   POST api/v1/notices/read {id}     marks it read
 * A notice shows from its publish date, to the people it was sent to (staff: their role).
 */
class Notices extends Api_Controller
{
    const PER_PAGE = 20;

    public function index()
    {
        $this->need_user();
        $page = max(1, (int) $this->input('page', 1));
        $rows = $this->visible()->order_by('send_notification.publish_date', 'desc')->order_by('send_notification.id', 'desc')
            ->limit(self::PER_PAGE + 1, ($page - 1) * self::PER_PAGE)->get()->result_array();
        $more = count($rows) > self::PER_PAGE;
        $rows = array_slice($rows, 0, self::PER_PAGE);
        $read = $this->read_ids(array_column($rows, 'id'));
        $out = array();
        foreach ($rows as $r) {
            $text = $this->text($r['message']);
            $out[] = array('id' => (int) $r['id'], 'title' => $r['title'], 'publish_date' => $r['publish_date'],
                'summary' => mb_strlen($text) > 160 ? rtrim(mb_substr($text, 0, 157)) . '…' : $text,
                'read' => isset($read[(int) $r['id']]), 'attachment' => $this->attachment($r['attachment']));
        }
        $this->ok(array('page' => $page, 'more' => $more, 'notices' => $out));
    }

    public function view()
    {
        $this->need_user();
        $id = (int) $this->input('id', 0);
        $r = $this->visible()->where('send_notification.id', $id)->get()->row_array();
        if (!$r) {
            $this->fail(404, 'not_found', 'That notice is not there.');
        }
        $this->mark($id);
        $this->load->library('Page_widgets');
        $this->ok(array('id' => (int) $r['id'], 'title' => $r['title'], 'publish_date' => $r['publish_date'],
            'text' => $this->text($r['message']), 'html' => Page_widgets::clean_html((string) $r['message']),
            'attachment' => $this->attachment($r['attachment'])));
    }

    public function read()
    {
        $this->need_method('POST');
        $this->need_user();
        $id = (int) $this->input('id', 0);
        if (!$this->visible()->where('send_notification.id', $id)->count_all_results()) {
            $this->fail(404, 'not_found', 'That notice is not there.');
        }
        $this->mark($id);
        $this->ok(array('read' => 1));
    }

    /** The notices this person may see, as a query to finish. */
    private function visible()
    {
        $role = null;
        if ($this->who['type'] === 'staff') { // first: the notice query is built in one go
            $role = $this->db->select('staff_roles.role_id, roles.is_superadmin')->from('staff_roles')->join('roles', 'roles.id = staff_roles.role_id')
                ->where('staff_roles.staff_id', $this->who['id'])->get()->row_array();
        }
        $this->db->select('send_notification.id, send_notification.title, send_notification.publish_date, send_notification.message, send_notification.attachment')
            ->from('send_notification')->where('send_notification.publish_date <=', date('Y-m-d'));
        if ($this->who['type'] === 'staff') {
            $this->db->where('send_notification.visible_staff', 'Yes');
            if (!$role || empty($role['is_superadmin'])) {
                $this->db->where('send_notification.id IN (SELECT send_notification_id FROM notification_roles WHERE ' . $this->db->school_filter('notification_roles')
                    . ' AND role_id = ' . (int) ($role ? $role['role_id'] : 0) . ')', null, false);
            }
        } else {
            $this->db->where($this->who['type'] === 'parent' ? 'send_notification.visible_parent' : 'send_notification.visible_student', 'Yes');
        }
        return $this->db;
    }

    /** Who a read is recorded for: [column, id] as the website records it. */
    private function reader()
    {
        if ($this->who['type'] === 'staff') {
            return array('staff_id', $this->who['id']);
        }
        if ($this->who['type'] === 'parent') {
            return array('parent_id', $this->who['id']);
        }
        return array('student_id', (int) $this->db->select('user_id')->where('id', $this->who['id'])->get('users')->row('user_id'));
    }

    private function read_ids(array $ids)
    {
        if (!$ids) {
            return array();
        }
        list($col, $id) = $this->reader();
        $out = array();
        foreach ($this->db->select('notification_id')->where($col, $id)->where_in('notification_id', array_map('intval', $ids))->get('read_notification')->result_array() as $r) {
            $out[(int) $r['notification_id']] = true;
        }
        return $out;
    }

    private function mark($notification_id)
    {
        list($col, $id) = $this->reader();
        if (!$this->db->where(array('notification_id' => (int) $notification_id, $col => $id))->count_all_results('read_notification')) {
            $this->db->insert('read_notification', array('notification_id' => (int) $notification_id, $col => $id));
        }
    }

    private function text($html)
    {
        $html = preg_replace('~<(br|/p|/div|/li|/h[1-6])\s*/?>~i', "\n", (string) $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        return trim(preg_replace("/[ \t]+/", ' ', preg_replace("/\n\s*\n+/", "\n\n", $text)));
    }

    private function attachment($file)
    {
        $file = trim((string) $file);
        return $file === '' ? null : base_url('uploads/notice_board_images/' . rawurlencode($file));
    }
}
