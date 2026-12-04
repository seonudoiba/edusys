<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'core/Api_Controller.php';

/**
 * The person's notifications in the app (App_push): absent or late, payments, fees due, report cards,
 * notices, teachers' messages. A parent sees those of all their children.
 *
 *   GET  api/v1/notifications[?before=<id>]   newest first, 30 at a time: notifications [id, kind, title, body,
 *        student_id, data, created_at, read], unread (all of them), more
 *   POST api/v1/notifications/read {ids: [..]} or {all: true}   marks them read
 */
class Notifications extends Api_Controller
{
    const PAGE = 30;

    public function index()
    {
        $this->need_user();
        $before = (int) $this->input('before', 0);
        $this->mine();
        if ($before > 0) {
            $this->db->where('id <', $before);
        }
        $rows = $this->db->select('id, kind, title, body, student_id, data, created_at, read_at')->order_by('id', 'desc')->limit(self::PAGE + 1)
            ->get('api_notifications')->result_array();
        $more = count($rows) > self::PAGE;
        $out = array();
        foreach (array_slice($rows, 0, self::PAGE) as $r) {
            $out[] = array('id' => (int) $r['id'], 'kind' => $r['kind'], 'title' => $r['title'], 'body' => $r['body'],
                'student_id' => $r['student_id'] !== null ? (int) $r['student_id'] : null,
                'data' => $r['data'] ? json_decode($r['data'], true) : (object) array(), 'created_at' => $r['created_at'], 'read' => $r['read_at'] !== null);
        }
        $this->ok(array('notifications' => $out, 'unread' => $this->unread(), 'more' => $more));
    }

    public function read()
    {
        $this->need_method('POST');
        $this->need_user();
        $this->mine();
        if (!filter_var($this->input('all', false), FILTER_VALIDATE_BOOLEAN)) {
            $ids = array_filter(array_map('intval', (array) $this->input('ids', array())));
            if (!$ids) {
                $this->fail(400, 'ids', 'Send the notifications to mark read, or all.');
            }
            $this->db->where_in('id', array_slice($ids, 0, 200));
        }
        $this->db->where('read_at IS NULL', null, false)->update('api_notifications', array('read_at' => date('Y-m-d H:i:s')));
        $this->ok(array('unread' => $this->unread()));
    }

    private function mine()
    {
        $this->db->where('user_type', $this->who['type'])->where('user_id', $this->who['id']);
    }

    private function unread()
    {
        $this->mine();
        return (int) $this->db->where('read_at IS NULL', null, false)->count_all_results('api_notifications');
    }
}
