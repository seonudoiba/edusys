<?php

class Calendar extends Admin_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->helper('file');
        $this->load->library('customlib');
        $this->load->model("calendar_model");
        $this->load->model("calendar_event_model");
        $this->load->library('pagination');
    }

    public function index()
    {
        if (!$this->rbac->hasPrivilege('academic_calendar', 'can_view')) {
            access_denied();
        }
        $this->session->set_userdata('top_menu', 'Academic Calendar');
        $this->session->set_userdata('sub_menu', 'admin/calendar');

        $filters = $this->read_calendar_filters();
        $data    = array(
            'title'       => $this->lang->line('academic_calendar') ?: 'Academic Calendar',
            'events'      => $this->calendar_event_model->get(null, $filters),
            'filters'     => $filters,
            'types'       => $this->event_types(),
            'audiences'   => $this->event_audiences(),
            'type_colors' => $this->type_colors(),
        );

        $this->load->view('layout/header', $data);
        $this->load->view('admin/calendar/index', $data);
        $this->load->view('layout/footer', $data);
    }

    public function add()
    {
        if (!$this->rbac->hasPrivilege('academic_calendar', 'can_add')) {
            access_denied();
        }
        $this->session->set_userdata('top_menu', 'Academic Calendar');
        $this->session->set_userdata('sub_menu', 'admin/calendar');

        $data = array(
            'title'     => $this->lang->line('add_event') ?: 'Add Event',
            'types'     => $this->event_types(),
            'audiences' => $this->event_audiences(),
            'event'     => null,
        );

        if ($this->input->server('REQUEST_METHOD') === 'POST') {
            $payload = $this->validate_calendar_post();
            if ($payload !== false) {
                $staff_id              = (int) $this->customlib->getStaffID();
                $payload['created_by'] = $staff_id > 0 ? $staff_id : null;
                $payload['created_at'] = date('Y-m-d H:i:s');
                $this->calendar_event_model->add($payload);
                $this->session->set_flashdata('msg', '<div class="alert alert-success text-left">' . ($this->lang->line('success_message') ?: 'Record Saved Successfully') . '</div>');
                redirect('admin/calendar');
            }
        }

        $this->load->view('layout/header', $data);
        $this->load->view('admin/calendar/create', $data);
        $this->load->view('layout/footer', $data);
    }

    public function edit($id = null)
    {
        if (!$this->rbac->hasPrivilege('academic_calendar', 'can_edit')) {
            access_denied();
        }
        $this->session->set_userdata('top_menu', 'Academic Calendar');
        $this->session->set_userdata('sub_menu', 'admin/calendar');

        $event = $this->calendar_event_model->get((int) $id);
        if (empty($event)) {
            show_404();
        }

        $data = array(
            'title'     => $this->lang->line('edit_event') ?: 'Edit Event',
            'types'     => $this->event_types(),
            'audiences' => $this->event_audiences(),
            'event'     => $event,
        );

        if ($this->input->server('REQUEST_METHOD') === 'POST') {
            $payload = $this->validate_calendar_post();
            if ($payload !== false) {
                $payload['id'] = (int) $id;
                $this->calendar_event_model->add($payload);
                $this->session->set_flashdata('msg', '<div class="alert alert-success text-left">' . ($this->lang->line('update_message') ?: 'Record Updated Successfully') . '</div>');
                redirect('admin/calendar');
            }
        }

        $this->load->view('layout/header', $data);
        $this->load->view('admin/calendar/edit', $data);
        $this->load->view('layout/footer', $data);
    }

    public function delete($id = null)
    {
        if (!$this->rbac->hasPrivilege('academic_calendar', 'can_delete')) {
            access_denied();
        }
        $event = $this->calendar_event_model->get((int) $id);
        if (empty($event)) {
            show_404();
        }

        $this->calendar_event_model->remove((int) $id);
        $this->session->set_flashdata('msg', '<div class="alert alert-success text-left">' . ($this->lang->line('delete_message') ?: 'Record Deleted Successfully') . '</div>');
        redirect('admin/calendar');
    }

    public function events_json()
    {
        if (!$this->rbac->hasPrivilege('academic_calendar', 'can_view')) {
            access_denied();
        }

        $start   = $this->parse_date($this->input->get('start'));
        $end     = $this->parse_date($this->input->get('end'));
        $filters = $this->read_calendar_filters();
        $rows    = $this->calendar_event_model->get_by_range($start, $end, $filters);

        $colors   = $this->type_colors();
        $can_edit = $this->rbac->hasPrivilege('academic_calendar', 'can_edit');
        $out      = array();
        foreach ($rows as $row) {
            $color = isset($colors[$row['type']]) ? $colors[$row['type']] : '#3c8dbc';
            $item  = array(
                'id'              => (int) $row['id'],
                'title'           => $row['title'],
                'start'           => $row['start_date'],
                'end'             => date('Y-m-d', strtotime($row['end_date'] . ' +1 day')),
                'description'     => (string) $row['description'],
                'type'            => $row['type'],
                'audience'        => $row['audience'],
                'allDay'          => true,
                'backgroundColor' => $color,
                'borderColor'     => $color,
            );
            if ($can_edit) {
                $item['url'] = site_url('admin/calendar/edit/' . (int) $row['id']);
            }
            $out[] = $item;
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($out));
    }

    private function event_types()
    {
        return array(
            'event'   => $this->lang->line('event') ?: 'Event',
            'holiday' => $this->lang->line('holiday') ?: 'Holiday',
            'exam'    => $this->lang->line('exam') ?: 'Exam',
            'meeting' => $this->lang->line('meeting') ?: 'Meeting',
            'other'   => $this->lang->line('other') ?: 'Other',
        );
    }

    private function event_audiences()
    {
        return array(
            'all'      => $this->lang->line('all') ?: 'All',
            'students' => $this->lang->line('students') ?: 'Students',
            'staff'    => $this->lang->line('staff') ?: 'Staff',
            'parents'  => $this->lang->line('parents') ?: 'Parents',
        );
    }

    private function type_colors()
    {
        return array(
            'event'   => '#3c8dbc',
            'holiday' => '#00a65a',
            'exam'    => '#dd4b39',
            'meeting' => '#f39c12',
            'other'   => '#605ca8',
        );
    }

    private function read_calendar_filters()
    {
        $types     = $this->event_types();
        $audiences = $this->event_audiences();
        $type      = trim((string) $this->input->get('type'));
        $audience  = trim((string) $this->input->get('audience'));
        $from_raw  = trim((string) $this->input->get('from_date'));
        $to_raw    = trim((string) $this->input->get('to_date'));

        return array(
            'type'          => isset($types[$type]) ? $type : '',
            'audience'      => isset($audiences[$audience]) ? $audience : '',
            'from_date'     => $this->parse_date($from_raw),
            'to_date'       => $this->parse_date($to_raw),
            'from_date_raw' => $from_raw,
            'to_date_raw'   => $to_raw,
        );
    }

    private function validate_calendar_post()
    {
        $type_keys     = implode(',', array_keys($this->event_types()));
        $audience_keys = implode(',', array_keys($this->event_audiences()));

        $this->form_validation->set_rules('title', $this->lang->line('title') ?: 'Title', 'trim|required|max_length[200]|xss_clean');
        $this->form_validation->set_rules('description', $this->lang->line('description') ?: 'Description', 'trim|xss_clean');
        $this->form_validation->set_rules('start_date', $this->lang->line('start_date') ?: 'Start Date', 'trim|required|xss_clean|callback__valid_calendar_date');
        $this->form_validation->set_rules('end_date', $this->lang->line('end_date') ?: 'End Date', 'trim|xss_clean|callback__valid_calendar_date_range');
        $this->form_validation->set_rules('type', $this->lang->line('type') ?: 'Type', 'trim|required|in_list[' . $type_keys . ']');
        $this->form_validation->set_rules('audience', $this->lang->line('audience') ?: 'Audience', 'trim|required|in_list[' . $audience_keys . ']');

        if ($this->form_validation->run() === false) {
            return false;
        }

        $start = $this->parse_date($this->input->post('start_date'));
        $end   = $this->parse_date($this->input->post('end_date'));
        if ($end === null) {
            $end = $start;
        }

        return array(
            'title'       => $this->input->post('title'),
            'description' => $this->input->post('description'),
            'start_date'  => $start,
            'end_date'    => $end,
            'type'        => $this->input->post('type'),
            'audience'    => $this->input->post('audience'),
        );
    }

    public function _valid_calendar_date($val)
    {
        if (trim((string) $val) === '') {
            return true;
        }
        if ($this->parse_date($val) === null) {
            $this->form_validation->set_message('_valid_calendar_date', 'Please enter a valid date.');
            return false;
        }
        return true;
    }

    public function _valid_calendar_date_range($val)
    {
        $raw = trim((string) $val);
        if ($raw === '') {
            return true;
        }
        $end = $this->parse_date($raw);
        if ($end === null) {
            $this->form_validation->set_message('_valid_calendar_date_range', 'Please enter a valid end date.');
            return false;
        }
        $start = $this->parse_date($this->input->post('start_date'));
        if ($start !== null && $end < $start) {
            $this->form_validation->set_message('_valid_calendar_date_range', 'End date must be on or after the start date.');
            return false;
        }
        return true;
    }

    private function parse_date($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            $parts = explode('-', $raw);
            return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]) ? $raw : null;
        }
        if (preg_match('/^(\d{4}-\d{2}-\d{2})T/', $raw, $m)) {
            $parts = explode('-', $m[1]);
            return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]) ? $m[1] : null;
        }
        $format = $this->customlib->getSchoolDateFormat();
        $sep    = strpos($format, '/') !== false ? '/' : (strpos($format, '.') !== false ? '.' : '-');
        if (substr_count($raw, $sep) === 2) {
            $ts = $this->customlib->datetostrtotime($raw);
            if ($ts) {
                return date('Y-m-d', $ts);
            }
        }
        $ts = strtotime($raw);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    public function events()
    {

        if (!$this->rbac->hasPrivilege('calendar_to_do_list', 'can_view')) {
            access_denied();
        }
        $userdata                  = $this->customlib->getUserData();
        $data["role"]              = $userdata["user_type"];
        $event_colors              = array("#03a9f4", "#c53da9", "#757575", "#8e24aa", "#d81b60", "#7cb342", "#fb8c00", "#fb3b3b");
        $data["event_colors"]      = $event_colors;
        $config['base_url']        = base_url() . 'admin/calendar/events';
        $config['total_rows']      = $this->calendar_model->countrows($userdata["id"], $userdata["role_id"]);
        $config['per_page']        = 10;
        $config["full_tag_open"]   = '<ul class="pagination">';
        $config["full_tag_close"]  = '</ul>';
        $config["first_link"]      = "&laquo;";
        $config["first_tag_open"]  = "<li>";
        $config["first_tag_close"] = "</li>";
        $config["last_link"]       = "&raquo;";
        $config["last_tag_open"]   = "<li>";
        $config["last_tag_close"]  = "</li>";
        $config['next_link']       = '&gt;';
        $config['next_tag_open']   = '<li>';
        $config['next_tag_close']  = '<li>';
        $config['prev_link']       = '&lt;';
        $config['prev_tag_open']   = '<li>';
        $config['prev_tag_close']  = '<li>';
        $config['cur_tag_open']    = '<li class="active"><a href="#">';
        $config['cur_tag_close']   = '</a></li>';
        $config['num_tag_open']    = '<li>';
        $config['num_tag_close']   = '</li>';
        $this->pagination->initialize($config);

        $tasklist = $this->calendar_model->getTask($userdata["id"], $userdata["role_id"], 10, $this->uri->segment(4));

        $data["tasklist"] = $tasklist;
        $data["title"]    = $this->lang->line("event_calendar");
        $this->load->view("layout/header.php");
        $this->load->view("setting/eventcalendar", $data);
        $this->load->view("layout/footer.php");
    }

    public function addtodo()
    {
        if (!$this->rbac->hasPrivilege('calendar_to_do_list', 'can_add')) {
            access_denied();
        }

        $this->form_validation->set_rules('task_title', $this->lang->line('task_title'), 'trim|required|xss_clean');
        $this->form_validation->set_rules('task_date', $this->lang->line('date'), 'trim|required|xss_clean');

        if ($this->form_validation->run() == false) {

            $msg = array(
                'task_title' => form_error('task_title'),
                'task_date'  => form_error('task_date'),
            );
            $array = array('status' => 'fail', 'error' => $msg, 'message' => '');
        } else {

            $userdata          = $this->customlib->getUserData();
            $event_title       = $this->input->post("task_title");
            $event_description = '';
            $event_type        = 'task';
            $event_color       = '#000';
            $date              = $this->input->post('task_date');
            $start_date        = date('Y-m-d H:i:s', $this->customlib->datetostrtotime($this->input->post('task_date')));
            $eventid           = $this->input->post("eventid");
            if (!empty($eventid)) {

                $eventdata = array('event_title' => $event_title,
                    'event_description'              => $event_description,
                    'start_date'                     => $start_date,
                    'end_date'                       => $start_date,
                    'event_type'                     => $event_type,
                    'event_color'                    => $event_color,
                    'event_for'                      => $userdata["id"],
                    'id'                             => $eventid,
                );
                $msg = $this->lang->line('update_message');
            } else {
                $eventdata = array('event_title' => $event_title,
                    'event_description'              => $event_description,
                    'start_date'                     => $start_date,
                    'end_date'                       => $start_date,
                    'event_type'                     => $event_type,
                    'event_color'                    => $event_color,
                    'is_active'                      => "no",
                    'event_for'                      => $userdata["id"],
                    'role_id'                        => $userdata["role_id"],
                );
                $msg = $this->lang->line('success_message');
            }

            $this->calendar_model->saveEvent($eventdata);
            $array = array('status' => 'success', 'error' => '', 'message' => $msg);
        }

        echo json_encode($array);
    }

    public function saveevent()
    {
        $this->form_validation->set_rules('title', $this->lang->line('event_title'), 'trim|required|xss_clean');
        $this->form_validation->set_rules('event_from', $this->lang->line('event_from'), 'trim|required|xss_clean');
        $this->form_validation->set_rules('event_to', $this->lang->line('event_to'), 'trim|required|xss_clean');

        if ($this->form_validation->run() == false) {

            $msg = array(
                'title'      => form_error('title'),
                'event_from' => form_error('event_from'),
                'event_to'   => form_error('event_to'),
            );
            $array = array('status' => 'fail', 'error' => $msg, 'message' => '');
        } else {
            $event_title       = $this->input->post("title");
            $event_description = $this->input->post("description");
            $event_type        = $this->input->post("event_type");
            $event_color       = $this->input->post("eventcolor");
            if (empty($event_color)) {
                $event_color = '#337ab7';
            }

            $start_date = date('Y-m-d H:i:s', $this->customlib->dateTimeformatTwentyfourhour($this->input->post("event_from")));
            $end_date   = date('Y-m-d H:i:s', $this->customlib->dateTimeformatTwentyfourhour($this->input->post("event_to")));

            $userdata = $this->customlib->getUserData();
            if ($event_type == 'private') {

                $event_for = $userdata["id"];
            } else if ($event_type == 'sameforall') {

                $event_for = $userdata["role_id"];
            } else if ($event_type == 'public') {

                $event_for = "0";
            } else if ($event_type == 'protected') {

                $event_for = $userdata["role_id"];
            }
            $eventdata = array('event_title' => $event_title,
                'event_description'              => $event_description,
                'start_date'                     => $start_date,
                'end_date'                       => $end_date,
                'event_type'                     => $event_type,
                'event_color'                    => $event_color,
                'event_for'                      => $event_for,
            );

            $this->calendar_model->saveEvent($eventdata);

            $array = array('status' => 'success', 'error' => '', 'message' => $this->lang->line('success_message'));

        }
        echo json_encode($array);
    }

    public function updateevent()
    {
        if (!$this->rbac->hasPrivilege('calendar_to_do_list', 'can_edit')) {
            access_denied();
        }
        $this->form_validation->set_rules('title', $this->lang->line('event_title'), 'trim|required|xss_clean');
        $this->form_validation->set_rules('event_from', $this->lang->line('event_from'), 'trim|required|xss_clean');
        $this->form_validation->set_rules('event_to', $this->lang->line('event_to'), 'trim|required|xss_clean');

        if ($this->form_validation->run() == false) {

            $msg = array(
                'title'      => form_error('title'),
                'event_from' => form_error('event_from'),
                'event_to'   => form_error('event_to'),
            );
            $array = array('status' => 'fail', 'error' => $msg, 'message' => '');
        } else {
            $event_title       = $this->input->post("title");
            $event_description = $this->input->post("description");
            $event_type        = $this->input->post("eventtype");
            $event_color       = $this->input->post("eventcolor");
            $id                = $this->input->post("eventid");

            $event_for = "";
            $userdata  = $this->customlib->getUserData();
            if ($event_type == 'private') {

                $event_for = $userdata["id"];
            } else if ($event_type == 'sameforall') {

                $event_for = $userdata["role_id"];
            } else if ($event_type == 'public') {

                $event_for = "0";
            } else if ($event_type == 'protected') {

                $event_for = $userdata["role_id"];
            }

            $start_date = date('Y-m-d H:i:s', $this->customlib->dateTimeformatTwentyfourhour($this->input->post("event_from")));
            $end_date   = date('Y-m-d H:i:s', $this->customlib->dateTimeformatTwentyfourhour($this->input->post("event_to")));
            // $this->customlib->dateFormatToYYYYMMDD($this->input->post('event_to'));
            
            
            $eventdata = array('id' => $id,
                'event_title'           => $event_title,
                'event_description'     => $event_description,
                'start_date'            => $start_date,
                'end_date'              => $end_date,
                'event_type'            => $event_type,
                'event_color'           => $event_color,
                'event_for'             => $event_for,
            );

            $this->calendar_model->saveEvent($eventdata);
            $array = array('status' => 'success', 'error' => '', 'message' => $this->lang->line('success_message'));

        }
        echo json_encode($array);
    }

    public function getevents()
    {
        $userdata = $this->customlib->getUserData();
        $result   = $this->calendar_model->getEvents();
        if (!empty($result)) {

            foreach ($result as $key => $value) {

                $event_type = $value["event_type"];

                if ($event_type == 'private') {

                    $event_for = $userdata["id"];
                } else if ($event_type == 'sameforall') {

                    $event_for = $userdata["role_id"];
                } else if ($event_type == 'public') {

                    $event_for = "0";
                } else if ($event_type == 'task') {

                    $event_for = $userdata["id"];
                }

                if ($event_type == 'task') {

                    if (($event_for == $value["event_for"]) && ($value["role_id"] == $userdata["role_id"])) {
                        $eventdata[] = array('title' => $value["event_title"],
                            'start'                      => $value["start_date"],
                            'end'                        => $value["end_date"],
                            'description'                => $value["event_description"],
                            'id'                         => $value["id"],
                            'backgroundColor'            => $value["event_color"],
                            'borderColor'                => $value["event_color"],
                            'event_type'                 => $value["event_type"],
                        );
                    }
                } else {
                    if ($event_for == $value["event_for"]) {
                        $eventdata[] = array('title' => $value["event_title"],
                            'start'                      => $value["start_date"],
                            'end'                        => $value["end_date"],
                            'description'                => $value["event_description"],
                            'id'                         => $value["id"],
                            'backgroundColor'            => $value["event_color"],
                            'borderColor'                => $value["event_color"],
                            'event_type'                 => $value["event_type"],
                        );
                    } elseif ($event_type == 'protected') {
                        $eventdata[] = array('title' => $value["event_title"],
                            'start'                      => $value["start_date"],
                            'end'                        => $value["end_date"],
                            'description'                => $value["event_description"],
                            'id'                         => $value["id"],
                            'backgroundColor'            => $value["event_color"],
                            'borderColor'                => $value["event_color"],
                            'event_type'                 => $value["event_type"],
                        );
                    }

                }
            }

            echo json_encode($eventdata);
        }
    }

    public function view_event($id)
    {
        if (!$this->rbac->hasPrivilege('calendar_to_do_list', 'can_view')) {
            access_denied();
        }
        $result              = $this->calendar_model->getEvents($id);
        $start_date          = date($this->customlib->getSchoolDateFormat() . " H:i:s", strtotime($result["start_date"]));
        $end_date            = date($this->customlib->getSchoolDateFormat() . " H:i:s", strtotime($result["end_date"]));
        $colorid             = trim($result["event_color"], "#");
        $result["colorid"]   = $colorid;
        $result["startdate"] = $start_date;
        $result["enddate"]   = $end_date;

        echo json_encode($result);
    }

    public function delete_event($id)
    {
        if (!$this->rbac->hasPrivilege('calendar_to_do_list', 'can_delete')) {
            access_denied();
        }
        if (!empty($id)) {

            $result = $this->calendar_model->deleteEvent($id);
            $array  = array('status' => 'success', 'error' => '', 'message' => $this->lang->line('delete_message'));
        } else {

            $array = array('status' => 'fail', 'error' => '', 'message' => $this->lang->line('cannot_delete_this_event'));
        }
        echo json_encode($array);
    }

    public function gettaskbyid($id)
    {
        if (!$this->rbac->hasPrivilege('calendar_to_do_list', 'can_edit')) {
            access_denied();
        }

        $result = $this->calendar_model->getEvents($id);

        echo json_encode($result);
    }

    public function markcomplete($id)
    {
        $status = $this->input->post("active");

        $eventdata = array('is_active' => $status, 'id' => $id);
        if (!empty($id)) {

            $this->calendar_model->saveEvent($eventdata);
            $array = array('status' => 'success', 'error' => '', 'message' => $this->lang->line('mark_completed_successfully'));
        } else {

            $array = array('status' => 'fail', 'error' => '', 'message' => $this->lang->line('cannot_mark_complete_this_event'));
        }
        echo json_encode($array);
    }

}
