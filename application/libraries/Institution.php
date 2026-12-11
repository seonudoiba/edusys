<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * The kind of institution a school is (school.institution_type) and what follows from it
 * (TERTIARY_PLAN.md section 3.1):
 *
 *   secondary   primary and secondary schools: everything as before. Nothing below runs for them.
 *   university, polytechnic, college_education, monotechnic, vocational, pre_degree: higher institutions.
 *
 * install($school_id) gives a higher institution its menus (Faculties & Courses), permissions, default
 * levels and semesters, and hides the screens that only make sense in a primary or secondary school
 * (Report Cards, classes and sections by hand, subject groups, promotion). uninstall() undoes the menus
 * only: the data stays. Both run inside without_tenant (or with that school as the tenant), and running
 * them again changes nothing.
 *
 * Levels are mirrored as classes and programmes as sections (sync_level, sync_programme), so a student's
 * class/section is their level/programme and every feature that works by class keeps working.
 */
class Institution
{
    const TYPES = array(
        'secondary' => 'Primary / secondary school',
        'university' => 'University',
        'polytechnic' => 'Polytechnic',
        'college_education' => 'College of education',
        'monotechnic' => 'Monotechnic / specialised college',
        'vocational' => 'Vocational / technical school',
        'pre_degree' => 'Pre-degree / JUPEB / IJMB / A-Level college',
    );

    /** Default levels per type: [name, rank]. */
    const LEVELS = array(
        'university' => array('100 Level', '200 Level', '300 Level', '400 Level', '500 Level', '600 Level'),
        'polytechnic' => array('ND I', 'ND II', 'HND I', 'HND II'),
        'college_education' => array('NCE I', 'NCE II', 'NCE III'),
        'monotechnic' => array('ND I', 'ND II', 'HND I', 'HND II'),
        'vocational' => array('Stage 1', 'Stage 2', 'Stage 3'),
        'pre_degree' => array('Pre-degree'),
    );

    /** Words that change with the type: key => [university/college, polytechnic, vocational, pre-degree]. */
    const WORDS = array(
        'faculty' => array('Faculty', 'School', 'Department', 'Faculty'),
        'faculties' => array('Faculties', 'Schools', 'Departments', 'Faculties'),
        'programme' => array('Programme', 'Programme', 'Trade', 'Subject combination'),
        'programmes' => array('Programmes', 'Programmes', 'Trades', 'Subject combinations'),
        'level' => array('Level', 'Level', 'Stage', 'Level'),
        'course' => array('Course', 'Course', 'Unit', 'Subject'),
        'courses' => array('Courses', 'Courses', 'Units', 'Subjects'),
        'semester' => array('Semester', 'Semester', 'Period', 'Semester'),
        'lecturer' => array('Lecturer', 'Lecturer', 'Instructor', 'Lecturer'),
        'matric_no' => array('Matric No', 'Matric No', 'Registration No', 'Registration No'),
        'head' => array('Vice-Chancellor', 'Rector', 'Director', 'Director'),
    );

    /** Screens for primary and secondary schools only, hidden for a higher institution: sub-menu addresses. */
    const K12_SUBMENUS = array(
        'classes', 'sections', 'admin/subjectgroup', 'admin/subject', 'admin/teacher/assign_class_teacher',
        'admin/teacher/subject_teachers', 'admin/timetable/classreport', 'admin/timetable/mytimetable', 'admin/stdtransfer',
        'student/multiclass', 'admin/schoolhouse', 'admin/staff/rating',
        'attendencereports/attendance', 'report/lesson_plan', 'homework/homeworkordailyassignmentreport',
    );
    /** ...and whole menus (lang_key) hidden for higher institutions and restored if switched back to secondary. */
    const K12_MENUS = array(
        'cbse_exam', 'academics', 'attendance', 'qr_code_attendance', 'lesson_plan', 'homework', 'behaviour_records',
    );

    /**
     * Higher-institution top-level menus (all under the tertiary_academics permission group):
     * lang_key => [label, icon, level, access_permissions].
     */
    const MENUS = array(
        self::GROUP => array(
            'Faculties & Courses', 'fa fa-university', 10,
            "('tx_structure', 'can_view') || ('tx_semesters', 'can_view') || ('tx_courses', 'can_view') || ('tx_allocation', 'can_view') || ('tx_registration', 'can_view') || ('tx_my_courses', 'can_view') || ('tx_cohorts', 'can_view')",
        ),
        'tertiary_timetables' => array(
            'Timetables & Lectures', 'fa fa-calendar', 11,
            "('tx_timetable', 'can_view') || ('tx_exams', 'can_view') || ('tx_attendance', 'can_view') || ('tx_placements', 'can_view') || ('tx_projects', 'can_view')",
        ),
        'tertiary_results' => array(
            'Results & Graduation', 'fa fa-graduation-cap', 12,
            "('tx_results', 'can_view') || ('tx_grading', 'can_view') || ('tx_complaints', 'can_view') || ('tx_evaluation', 'can_view') || ('tx_transcripts', 'can_view') || ('tx_graduation', 'can_view') || ('tx_returns', 'can_view')",
        ),
    );

    /** url => [label, permission, controller, methods, types|null, menu_lang_key] */
    const SUBMENUS = array(
        // Students (placed inside the shared Students menu)
        'tertiary/admissions' => array('Admissions (Screening)', "('tx_admissions', 'can_view')", 'admissions', 'index,view,matriculation', null, 'student_information'),
        'tertiary/onboarding' => array('Freshers Registration', "('tx_onboarding', 'can_view')", 'onboarding', 'index,view,units', null, 'student_information'),
        'tertiary/students' => array('Students in Programmes', "('tx_students', 'can_view')", 'students', 'index', null, 'student_information'),
        'tertiary/predegree' => array('Pre-degree & Direct Entry', "('tx_predegree', 'can_view')", 'predegree', 'index,candidate', array('pre_degree', 'university', 'polytechnic'), 'student_information'),
        // Fees (placed inside the shared Fees menu)
        'tertiary/feerules' => array('Fees by Programme', "('tx_fees', 'can_view')", 'feerules', 'index', null, 'fees_collection'),
        // Faculties & Courses
        'tertiary/structure' => array('Faculties & Departments', "('tx_structure', 'can_view')", 'structure', 'index', null, self::GROUP),
        'tertiary/programmes' => array('Programmes', "('tx_structure', 'can_view')", 'programmes', 'index,edit', null, self::GROUP),
        'tertiary/levels' => array('Levels', "('tx_structure', 'can_view')", 'levels', 'index', null, self::GROUP),
        'tertiary/semesters' => array('Sessions & Semesters', "('tx_semesters', 'can_view')", 'semesters', 'index', null, self::GROUP),
        'tertiary/courses' => array('Courses', "('tx_courses', 'can_view')", 'courses', 'index,edit', null, self::GROUP),
        'tertiary/curriculum' => array('Curriculum', "('tx_courses', 'can_view')", 'curriculum', 'index', null, self::GROUP),
        'tertiary/allocation' => array('Course Allocation', "('tx_allocation', 'can_view')", 'allocation', 'index,advisers', null, self::GROUP),
        'tertiary/registrations' => array('Course Registrations', "('tx_registration', 'can_view')", 'registrations', 'index,view,unregistered,settings', null, self::GROUP),
        'tertiary/mycourses' => array('My Courses', "('tx_my_courses', 'can_view')", 'mycourses', 'index,classlist', null, self::GROUP),
        'tertiary/cohorts' => array('Cohorts & Competence', "('tx_cohorts', 'can_view')", 'cohorts', 'index,view,units,assess', array('vocational'), self::GROUP),
        // Timetables & Lectures
        'tertiary/venues' => array('Venues', "('tx_timetable', 'can_view')", 'venues', 'index', null, 'tertiary_timetables'),
        'tertiary/timetable' => array('Lecture Timetable', "('tx_timetable', 'can_view')", 'timetable', 'index,printable', null, 'tertiary_timetables'),
        'tertiary/exams' => array('Exam Timetable', "('tx_exams', 'can_view')", 'exams', 'index,sheet,eligibility', null, 'tertiary_timetables'),
        'tertiary/lectures' => array('Lecture Attendance', "('tx_attendance', 'can_view')", 'lectures', 'index,course,mark', null, 'tertiary_timetables'),
        'tertiary/placements' => array('Industrial Training', "('tx_placements', 'can_view')", 'placements', 'index,view', null, 'tertiary_timetables'),
        'tertiary/projects' => array('Projects', "('tx_projects', 'can_view')", 'projects', 'index,view', null, 'tertiary_timetables'),
        // Results & Graduation
        'tertiary/results' => array('Results', "('tx_results', 'can_view')", 'results', 'index,scores,sheet', null, 'tertiary_results'),
        'tertiary/grading' => array('Grading Scales', "('tx_grading', 'can_view')", 'grading', 'index', null, 'tertiary_results'),
        'tertiary/complaints' => array('Result Complaints', "('tx_complaints', 'can_view')", 'complaints', 'index,view', array('university', 'polytechnic', 'college_education', 'monotechnic', 'pre_degree'), 'tertiary_results'),
        'tertiary/evaluation' => array('Course Evaluation', "('tx_evaluation', 'can_view')", 'evaluation', 'index,course', array('university', 'polytechnic', 'college_education', 'monotechnic', 'pre_degree'), 'tertiary_results'),
        'tertiary/transcripts' => array('Transcripts', "('tx_transcripts', 'can_view')", 'transcripts', 'index,statement,transcript', null, 'tertiary_results'),
        'tertiary/graduation' => array('Graduation', "('tx_graduation', 'can_view')", 'graduation', 'index', null, 'tertiary_results'),
        'tertiary/returns' => array('Accreditation & Returns', "('tx_returns', 'can_view')", 'returns', 'index', null, 'tertiary_results'),
    );
    /** permission_category short_code => [name, view, add, edit, delete] */
    const CATEGORIES = array(
        'tx_structure' => array('Faculties, departments, programmes and levels', 1, 1, 1, 1),
        'tx_semesters' => array('Sessions and semesters', 1, 0, 1, 0),
        'tx_courses' => array('Courses and curriculum', 1, 1, 1, 1),
        'tx_students' => array('Students in programmes: status (suspend, withdraw, graduate...)', 1, 0, 1, 0),
        'tx_fees' => array('Fees by programme, level and study mode', 1, 1, 1, 1),
        'tx_registration' => array('Course registrations: see, approve or return (advisers and HODs see their own students)', 1, 0, 1, 0),
        'tx_allocation' => array('Course allocation to lecturers, level advisers', 1, 1, 1, 1),
        'tx_my_courses' => array('My courses (lecturers): class lists, entering scores', 1, 0, 0, 0),
        'tx_results' => array('Results: see; edit = enter the scores of any course', 1, 0, 1, 0),
        'tx_results_approve' => array('Results: Senate / Academic Board approval, publishing and unlocking (exams office)', 1, 0, 1, 0),
        'tx_grading' => array('Grading scales and classes of degree', 1, 1, 1, 1),
        'tx_transcripts' => array('Statements of result and transcripts', 1, 1, 0, 1),
        'tx_admissions' => array('Admissions: screening, offers, acceptance, clearance, enrolment', 1, 1, 1, 1),
        'tx_onboarding' => array('Freshers registrations & clearance (medicals, library, faculty, department…)', 1, 1, 1, 1),
        'tx_timetable' => array('Lecture timetable and venues', 1, 1, 1, 1),
        'tx_exams' => array('Exam timetable, seating, attendance sheets; edit = allow a student below the attendance minimum', 1, 1, 1, 1),
        'tx_attendance' => array('Lecture attendance: own courses (add = take attendance); edit = any course', 1, 1, 1, 0),
        'tx_placements' => array('Industrial training (SIWES): supervisors see their students; edit = every placement, approval', 1, 1, 1, 0),
        'tx_projects' => array('Projects: supervisors see theirs; edit = every project, naming supervisors', 1, 1, 1, 0),
        'tx_graduation' => array('Graduation: final-year check, clearance, approval, notifications of result', 1, 1, 1, 0),
        'tx_returns' => array('Accreditation and returns (NUC, NBTE, NCCE)', 1, 0, 0, 0),
        'tx_cohorts' => array('Cohorts and competence (vocational): instructors assess their cohorts (edit); add = every cohort, members, certificates', 1, 1, 1, 0),
        'tx_predegree' => array('Pre-degree and direct entry: board results, direct entry list, registering combinations (add), moving into a degree (edit)', 1, 1, 1, 0),
        'tx_evaluation' => array('Course evaluation: lecturers their courses, HODs and Deans theirs; edit = every course, questions, opening it', 1, 0, 1, 0),
        'tx_complaints' => array('Result complaints: HODs their department; edit = confirm payment, remark, close (a changed score needs Senate approval rights)', 1, 0, 1, 0),
    );
    /** What the Teacher role (lecturers) gets: [view, add, edit, delete]. */
    const TEACHER_GRANTS = array('tx_my_courses' => array(1, 0, 0, 0), 'tx_registration' => array(1, 0, 1, 0), 'tx_results' => array(1, 0, 0, 0),
        'tx_timetable' => array(1, 0, 0, 0), 'tx_exams' => array(1, 0, 0, 0), 'tx_attendance' => array(1, 1, 0, 0),
        'tx_placements' => array(1, 0, 0, 0), 'tx_projects' => array(1, 0, 0, 0), 'tx_cohorts' => array(1, 0, 1, 0), 'tx_evaluation' => array(1, 0, 0, 0));

    /**
     * Ready-made roles for a higher institution (the school's own roles; it may change them in Roles): slug => [name,
     * the permissions: category => [view, add, edit, delete]]. Categories the school does not have are skipped.
     */
    const ROLES = array(
        'tx-lecturer' => array('Lecturer', array('tx_my_courses' => array(1, 0, 0, 0), 'tx_registration' => array(1, 0, 1, 0), 'tx_results' => array(1, 0, 0, 0),
            'tx_timetable' => array(1, 0, 0, 0), 'tx_exams' => array(1, 0, 0, 0), 'tx_attendance' => array(1, 1, 0, 0), 'tx_placements' => array(1, 0, 0, 0),
            'tx_projects' => array(1, 0, 0, 0), 'tx_cohorts' => array(1, 0, 1, 0), 'tx_evaluation' => array(1, 0, 0, 0))),
        'tx-hod' => array('HOD', array('tx_my_courses' => array(1, 0, 0, 0), 'tx_registration' => array(1, 0, 1, 0), 'tx_results' => array(1, 0, 0, 0),
            'tx_structure' => array(1, 0, 0, 0), 'tx_courses' => array(1, 1, 1, 0), 'tx_students' => array(1, 0, 0, 0), 'tx_allocation' => array(1, 1, 1, 1),
            'tx_timetable' => array(1, 1, 1, 0), 'tx_exams' => array(1, 0, 0, 0), 'tx_attendance' => array(1, 1, 0, 0), 'tx_placements' => array(1, 1, 1, 0),
            'tx_projects' => array(1, 1, 1, 0), 'tx_evaluation' => array(1, 0, 0, 0), 'tx_complaints' => array(1, 0, 0, 0), 'tx_onboarding' => array(1, 0, 1, 0))),
        'tx-dean' => array('Dean', array('tx_structure' => array(1, 0, 0, 0), 'tx_courses' => array(1, 0, 0, 0), 'tx_students' => array(1, 0, 0, 0),
            'tx_registration' => array(1, 0, 0, 0), 'tx_results' => array(1, 0, 0, 0), 'tx_allocation' => array(1, 0, 0, 0), 'tx_timetable' => array(1, 0, 0, 0),
            'tx_exams' => array(1, 0, 0, 0), 'tx_evaluation' => array(1, 0, 0, 0), 'tx_complaints' => array(1, 0, 0, 0), 'tx_returns' => array(1, 0, 0, 0), 'tx_onboarding' => array(1, 0, 1, 0))),
        'tx-exams-officer' => array('Exams Officer', array('tx_results' => array(1, 0, 1, 0), 'tx_results_approve' => array(1, 0, 1, 0), 'tx_grading' => array(1, 0, 0, 0),
            'tx_exams' => array(1, 1, 1, 1), 'tx_timetable' => array(1, 1, 1, 1), 'tx_attendance' => array(1, 1, 1, 0), 'tx_transcripts' => array(1, 1, 0, 1),
            'tx_complaints' => array(1, 0, 1, 0), 'tx_evaluation' => array(1, 0, 1, 0), 'tx_registration' => array(1, 0, 0, 0), 'tx_students' => array(1, 0, 0, 0))),
        'tx-registrar' => array('Registrar', array('tx_structure' => array(1, 1, 1, 1), 'tx_semesters' => array(1, 0, 1, 0), 'tx_courses' => array(1, 1, 1, 1),
            'tx_students' => array(1, 0, 1, 0), 'tx_registration' => array(1, 0, 1, 0), 'tx_admissions' => array(1, 1, 1, 1), 'tx_onboarding' => array(1, 1, 1, 1), 'tx_graduation' => array(1, 1, 1, 0),
            'tx_transcripts' => array(1, 1, 0, 1), 'tx_returns' => array(1, 0, 0, 0), 'tx_predegree' => array(1, 1, 1, 0), 'tx_cohorts' => array(1, 1, 1, 0),
            'tx_complaints' => array(1, 0, 1, 0), 'tx_results' => array(1, 0, 0, 0), 'student' => array(1, 1, 1, 0), 'import_student' => array(1, 0, 0, 0),
            'disable_student' => array(1, 0, 0, 0), 'student_timeline' => array(1, 1, 0, 0))),
        'tx-bursar' => array('Bursar', array('tx_fees' => array(1, 1, 1, 1), 'collect_fees' => array(1, 1, 0, 1), 'search_fees_payment' => array(1, 0, 0, 0),
            'search_due_fees' => array(1, 0, 0, 0), 'fees_master' => array(1, 1, 1, 1), 'fees_group' => array(1, 1, 1, 1), 'fees_type' => array(1, 1, 1, 1),
            'fees_group_assign' => array(1, 1, 1, 1), 'fees_discount' => array(1, 1, 1, 1), 'fees_discount_assign' => array(1, 1, 1, 1),
            'offline_bank_payments' => array(1, 0, 1, 0), 'fees_reminder' => array(1, 0, 1, 0), 'income' => array(1, 1, 1, 1), 'search_income' => array(1, 0, 0, 0),
            'income_head' => array(1, 1, 1, 1), 'expense' => array(1, 1, 1, 1), 'search_expense' => array(1, 0, 0, 0), 'expense_head' => array(1, 1, 1, 1),
            'tx_admissions' => array(1, 0, 1, 0), 'tx_onboarding' => array(1, 0, 1, 0), 'tx_transcripts' => array(1, 0, 0, 0), 'tx_complaints' => array(1, 0, 1, 0))),
    );

    /** Ready-made evaluation questions (ratings 1–5). */
    const EVAL_QUESTIONS = array('The course outline was given and followed.', 'The lecturer came to class regularly and on time.',
        'The lecturer explained the topics clearly.', 'The lecturer encouraged questions and answered them well.',
        'Assignments and tests were marked and returned with feedback.', 'The materials and references were useful.',
        'The workload was reasonable for the units of the course.', 'Overall, I would rate this course highly.');
    const TEACHER_ROLE = 2;
    const GROUP = 'tertiary_academics';
    const ADMIN_ROLE = 1;

    /** @var CI_Controller */
    private $CI;
    private static $types = array();

    public function __construct()
    {
        $this->CI = &get_instance();
    }

    /** The type of a school (default: the school being served). */
    /**
     * The ready-made roles (ROLES) of a higher institution, made once: a role the school renamed or changed is left as it is,
     * and a permission the school removed is not given back. Vocational schools get the Lecturer (Instructor), Registrar
     * and Bursar roles only.
     */
    private function install_roles($sid, $type)
    {
        $db = $this->CI->db;
        $cats = array();
        foreach ($db->select('id, short_code')->where('school_id', $sid)->get('permission_category')->result_array() as $c) {
            $cats[$c['short_code']] = (int) $c['id'];
        }
        foreach (self::ROLES as $slug => $r) {
            if ($type === 'vocational' && !in_array($slug, array('tx-lecturer', 'tx-registrar', 'tx-bursar'), true)) {
                continue;
            }
            if ($db->where(array('school_id' => $sid, 'slug' => $slug))->count_all_results('roles')) {
                continue;
            }
            $name = $slug === 'tx-lecturer' && $type === 'vocational' ? 'Instructor' : $r[0];
            $db->insert('roles', array('school_id' => $sid, 'name' => $name, 'slug' => $slug, 'is_active' => 1, 'is_system' => 0, 'is_superadmin' => 0));
            $role = (int) $db->insert_id();
            foreach ($r[1] as $code => $g) {
                if (isset($cats[$code])) {
                    $db->insert('roles_permissions', array('school_id' => $sid, 'role_id' => $role, 'perm_cat_id' => $cats[$code],
                        'can_view' => $g[0], 'can_add' => $g[1], 'can_edit' => $g[2], 'can_delete' => $g[3]));
                }
            }
        }
    }

    /** The Faculties & Departments menu label: "Schools & Departments" (polytechnic), just "Departments" (vocational). */
    public static function structure_label()
    {
        $top = self::term('faculties');
        return $top === 'Departments' ? $top : $top . ' & Departments';
    }

    public static function type($school_id = null)
    {
        if ($school_id === null) {
            if (!class_exists('Tenant', false) || !Tenant::has()) {
                return 'secondary';
            }
            $school = Tenant::school();
            if (isset($school['institution_type'])) {
                return isset(self::TYPES[$school['institution_type']]) ? $school['institution_type'] : 'secondary';
            }
            $school_id = Tenant::id();
        }
        $school_id = (int) $school_id;
        if (!isset(self::$types[$school_id])) {
            // the whole row: before migration 324 the column is not there, and naming it would fail every page
            $row = get_instance()->db->where('id', $school_id)->get('school')->row_array();
            $t = $row && isset($row['institution_type'], self::TYPES[$row['institution_type']]) ? $row['institution_type'] : 'secondary';
            self::$types[$school_id] = $t;
        }
        return self::$types[$school_id];
    }

    public static function is_tertiary($school_id = null)
    {
        return self::type($school_id) !== 'secondary';
    }

    /** A word for this kind of institution ("faculty" is "School" in a polytechnic). */
    public static function term($key, $school_id = null)
    {
        if (!isset(self::WORDS[$key])) {
            return ucfirst(str_replace('_', ' ', $key));
        }
        $t = self::type($school_id);
        $col = in_array($t, array('polytechnic', 'monotechnic'), true) ? 1 : ($t === 'vocational' ? 2 : ($t === 'pre_degree' ? 3 : 0));
        return self::WORDS[$key][$col];
    }

    /**
     * Sets a school's type and installs or removes the higher-institution setup.
     * @return string|null an error, or null when done
     */
    public function set_type($school_id, $type)
    {
        $school_id = (int) $school_id;
        if (!isset(self::TYPES[$type])) {
            return 'Unknown institution type.';
        }
        $db = $this->CI->db;
        $old = self::type($school_id);
        if ($old === $type) {
            return null;
        }
        if ($type === 'secondary' && $this->has_tertiary_records($school_id)) {
            return 'This school already has students in programmes, so it can\'t go back to a primary/secondary school.';
        }
        $db->where('id', $school_id)->update('school', array('institution_type' => $type));
        self::$types[$school_id] = $type;
        $set_up = $db->where('school_id', $school_id)->count_all_results('sch_settings') > 0;
        if ($set_up) {
            if ($type === 'secondary') {
                $this->uninstall($school_id);
            } else {
                $this->install($school_id);
            }
        }
        return null;
    }

    public function has_tertiary_records($school_id)
    {
        return $this->CI->db->where('school_id', (int) $school_id)->count_all_results('tx_student_programmes') > 0;
    }

    /** Menus, permissions, default levels and semesters for a higher institution. */
    public function install($school_id)
    {
        $sid = (int) $school_id;
        $type = self::type($sid);
        if ($type === 'secondary') {
            return false;
        }
        $db = $this->CI->db;
        // the permission group (a module that plans and Modules On/Off can switch) and its categories
        $group = $db->where(array('school_id' => $sid, 'short_code' => self::GROUP))->get('permission_group')->row_array();
        if (!$group) {
            $db->insert('permission_group', array('school_id' => $sid, 'name' => 'Faculties & Courses', 'short_code' => self::GROUP, 'is_active' => 1, 'system' => 0));
            $group_id = (int) $db->insert_id();
        } else {
            $group_id = (int) $group['id'];
            $db->where('id', $group_id)->update('permission_group', array('is_active' => 1));
        }
        foreach (self::CATEGORIES as $code => $c) {
            $cat = $db->where(array('school_id' => $sid, 'short_code' => $code))->get('permission_category')->row_array();
            if (!$cat) {
                $db->insert('permission_category', array('school_id' => $sid, 'perm_group_id' => $group_id, 'name' => $c[0], 'short_code' => $code,
                    'enable_view' => $c[1], 'enable_add' => $c[2], 'enable_edit' => $c[3], 'enable_delete' => $c[4]));
                $cat_id = (int) $db->insert_id();
                // the school's Admin role may do everything here (Super Admin always can)
                if (!$db->where(array('school_id' => $sid, 'role_id' => self::ADMIN_ROLE, 'perm_cat_id' => $cat_id))->count_all_results('roles_permissions')) {
                    $db->insert('roles_permissions', array('school_id' => $sid, 'role_id' => self::ADMIN_ROLE, 'perm_cat_id' => $cat_id,
                        'can_view' => $c[1], 'can_add' => $c[2], 'can_edit' => $c[3], 'can_delete' => $c[4]));
                }
                // lecturers: their courses, and the registrations of the students they advise or head
                if (isset(self::TEACHER_GRANTS[$code]) && !$db->where(array('school_id' => $sid, 'role_id' => self::TEACHER_ROLE, 'perm_cat_id' => $cat_id))->count_all_results('roles_permissions')) {
                    $g = self::TEACHER_GRANTS[$code];
                    $db->insert('roles_permissions', array('school_id' => $sid, 'role_id' => self::TEACHER_ROLE, 'perm_cat_id' => $cat_id,
                        'can_view' => $g[0], 'can_add' => $g[1], 'can_edit' => $g[2], 'can_delete' => $g[3]));
                }
            }
        }
        $this->install_roles($sid, $type);
        if ($db->table_exists('tx_eval_questions') && !$db->where('school_id', $sid)->count_all_results('tx_eval_questions')) {
            foreach (self::EVAL_QUESTIONS as $i => $q) {
                $db->insert('tx_eval_questions', array('school_id' => $sid, 'text' => $q, 'sort' => $i, 'active' => 1));
            }
        }
        // the tertiary top-level menus + shared Students & Fees menu targets
        $menu_ids = array();
        $next_level = array();
        foreach (self::MENUS as $lang_key => $m) {
            $row = $db->where(array('school_id' => $sid, 'lang_key' => $lang_key))->get('sidebar_menus')->row_array();
            $menu_data = array('permission_group_id' => $group_id, 'icon' => $m[1], 'menu' => $m[0], 'activate_menu' => $lang_key,
                'lang_key' => $lang_key, 'level' => $m[2], 'sidebar_display' => 1, 'access_permissions' => $m[3], 'is_active' => 1);
            if (!$row) {
                $db->insert('sidebar_menus', $menu_data + array('school_id' => $sid, 'system_level' => 0));
                $menu_ids[$lang_key] = (int) $db->insert_id();
            } else {
                $menu_ids[$lang_key] = (int) $row['id'];
                $db->where('id', $menu_ids[$lang_key])->update('sidebar_menus', $menu_data);
            }
            $next_level[$lang_key] = 1;
        }
        $tx_urls = array_keys(self::SUBMENUS);
        foreach (array('student_information', 'fees_collection') as $shared_key) {
            $shared = $db->select('id')->where(array('school_id' => $sid, 'lang_key' => $shared_key))->get('sidebar_menus')->row_array();
            if ($shared) {
                $menu_ids[$shared_key] = (int) $shared['id'];
                $max = $db->select_max('level')->where(array('school_id' => $sid, 'sidebar_menu_id' => $menu_ids[$shared_key], 'is_active' => 1))
                    ->where_not_in('url', $tx_urls)->get('sidebar_sub_menus')->row_array();
                $next_level[$shared_key] = ($max && $max['level'] !== null ? (int) $max['level'] : 0) + 1;
            }
        }
        foreach (self::SUBMENUS as $url => $s) {
            $target_key = isset($s[5]) && isset($menu_ids[$s[5]]) ? $s[5] : self::GROUP;
            $existing = $db->select('id')->where(array('school_id' => $sid, 'url' => $url))->get('sidebar_sub_menus')->row_array();
            if (isset($s[4]) && !in_array($type, $s[4], true)) { // a screen for other kinds of institution
                if ($existing) {
                    $db->where('id', (int) $existing['id'])->update('sidebar_sub_menus', array('is_active' => 0));
                }
                continue;
            }
            $key = 'tx_' . str_replace('tertiary/', '', $url);
            $sub_data = array('sidebar_menu_id' => $menu_ids[$target_key], 'menu' => $s[0], 'key' => $key, 'lang_key' => $key,
                'level' => $next_level[$target_key]++, 'access_permissions' => $s[1], 'permission_group_id' => $group_id,
                'activate_controller' => $s[2], 'activate_methods' => $s[3], 'addon_permission' => '', 'is_active' => 1);
            if ($existing) {
                $db->where('id', (int) $existing['id'])->update('sidebar_sub_menus', $sub_data);
            } else {
                $db->insert('sidebar_sub_menus', $sub_data + array('school_id' => $sid, 'url' => $url));
            }
        }
        // primary/secondary-only screens are hidden (their pages and data stay)
        $db->where('school_id', $sid)->where_in('url', self::K12_SUBMENUS)->update('sidebar_sub_menus', array('is_active' => 0));
        $db->where('school_id', $sid)->where_in('lang_key', self::K12_MENUS)->update('sidebar_menus', array('sidebar_display' => 0));
        $db->where(array('school_id' => $sid, 'lang_key' => 'examinations'))->update('sidebar_menus', array('sidebar_display' => 0));
        // the usual grading scale for this kind of institution
        if ($db->table_exists('tx_grading_scales')) {
            $this->CI->load->library('Tx_grading');
            $this->CI->tx_grading->ensure_defaults($sid, $type);
        }
        // default freshers onboarding units (medicals, registry, bursary, faculty, department, library...)
        if ($db->table_exists('tx_onboarding_units')) {
            $this->CI->load->library('Tx_onboarding');
            $this->CI->tx_onboarding->ensure_defaults($sid);
        }
        // ready-made levels and this session's semesters
        if (!$db->where('school_id', $sid)->count_all_results('tx_levels')) {
            foreach (self::LEVELS[$type] as $i => $name) {
                $db->insert('tx_levels', array('school_id' => $sid, 'name' => $name, 'rank' => $i + 1, 'created_at' => date('Y-m-d H:i:s')));
                $this->sync_level((int) $db->insert_id(), $sid);
            }
        }
        $setting = $db->select('session_id')->where('school_id', $sid)->get('sch_settings')->row_array();
        if ($setting && !$db->where(array('school_id' => $sid, 'session_id' => (int) $setting['session_id']))->count_all_results('tx_semesters')) {
            foreach (array(1 => 'First Semester', 2 => 'Second Semester') as $n => $name) {
                $db->insert('tx_semesters', array('school_id' => $sid, 'session_id' => (int) $setting['session_id'], 'name' => $name, 'number' => $n,
                    'is_current' => $n === 1 ? 1 : 0, 'created_at' => date('Y-m-d H:i:s')));
            }
        }
        return true;
    }

    /** Back to a primary/secondary school's menus. Faculties, programmes and courses stay in the database. */
    public function uninstall($school_id)
    {
        $sid = (int) $school_id;
        $db = $this->CI->db;
        $db->where(array('school_id' => $sid, 'short_code' => self::GROUP))->update('permission_group', array('is_active' => 0));
        $db->where('school_id', $sid)->where_in('lang_key', array_keys(self::MENUS))->update('sidebar_menus', array('sidebar_display' => 0));
        $db->where('school_id', $sid)->where_in('url', array_keys(self::SUBMENUS))->update('sidebar_sub_menus', array('is_active' => 0));
        $db->where('school_id', $sid)->where_in('url', self::K12_SUBMENUS)->update('sidebar_sub_menus', array('is_active' => 1));
        $db->where('school_id', $sid)->where_in('lang_key', self::K12_MENUS)->update('sidebar_menus', array('sidebar_display' => 1));
        return true;
    }

    // ------------------------------------------------------------------ wording

    /**
     * For a higher institution, the system's words become its own (Class → Level, Section → Programme,
     * Admission No → Matric No, Subject → Course...) on every screen, by changing the loaded language
     * lines after they are read (MY_Controller). Primary and secondary schools keep every word.
     */
    public static function apply_wording($lang)
    {
        if (!class_exists('Tenant', false) || !Tenant::has() || Tenant::is_platform() || !self::is_tertiary()) {
            return;
        }
        $level = self::term('level');
        $words = array(
            'class' => $level, 'classes' => $level . 's', 'section' => self::term('programme'), 'sections' => self::term('programmes'),
            'admission_no' => self::term('matric_no'), 'subject' => self::term('course'), 'subjects' => self::term('courses'),
            'teacher' => self::term('lecturer'), 'class_teacher' => 'Level Adviser', 'class_timetable' => 'Lecture Timetable',
            'promote_students' => 'Move Students to the Next Level', 'select_class' => 'Select ' . $level, 'class_section' => $level . ' & ' . self::term('programme'),
        );
        foreach ($words as $key => $word) {
            if (isset($lang->language[$key])) {
                $lang->language[$key] = $word;
            }
        }
        // this institution's own menus have language lines too (the quick menu and Sidebar Menu read them)
        foreach (self::MENUS as $lang_key => $m) {
            $lang->language[$lang_key] = $m[0];
        }
        foreach (self::SUBMENUS as $url => $s) {
            $lang->language['tx_' . str_replace('tertiary/', '', $url)] = $url === 'tertiary/structure' ? self::structure_label() : $s[0];
        }
    }

    /** Sidebar names for a higher institution: [menus by lang_key, entries by address]. */
    const NAV = array(
        'menu' => array(
            'student_information' => 'Students',
            'tertiary_academics' => 'Faculties & Courses',
            'tertiary_timetables' => 'Timetables & Lectures',
            'tertiary_results' => 'Results & Graduation',
        ),
        'entry' => array('admin/stdtransfer' => 'Move Students to the Next Level', 'admin/timetable/classreport' => 'Lecture Timetable',
            'tertiary/structure' => null, 'tertiary/programmes' => null, 'tertiary/levels' => null, 'tertiary/semesters' => null,
            'tertiary/courses' => null, 'tertiary/curriculum' => null, 'tertiary/students' => null, 'tertiary/feerules' => null,
            'tertiary/registrations' => null, 'tertiary/allocation' => null, 'tertiary/mycourses' => null,
            'tertiary/results' => null, 'tertiary/grading' => null, 'tertiary/transcripts' => null, 'tertiary/admissions' => null, 'tertiary/onboarding' => null,
            'tertiary/venues' => null, 'tertiary/timetable' => null, 'tertiary/exams' => null, 'tertiary/lectures' => null,
            'tertiary/placements' => null, 'tertiary/projects' => null, 'tertiary/graduation' => null, 'tertiary/returns' => null, 'tertiary/cohorts' => null, 'tertiary/predegree' => null, 'tertiary/evaluation' => null, 'tertiary/complaints' => null,
            'admin/teacher/subject_teachers' => 'Assign Course Lecturers', 'admin/timetable/mytimetable' => 'Lecturer Timetables'),
    );

    /** A sidebar name for this kind of institution, or null to keep the usual one. */
    public static function nav_label($kind, $key)
    {
        if (!array_key_exists($key, self::NAV[$kind]) || !class_exists('Tenant', false) || !Tenant::has() || Tenant::is_platform() || !self::is_tertiary()) {
            return null;
        }
        // this institution's own menu entries are named in SUBMENUS (no language line to look up)
        if (self::NAV[$kind][$key] === null) {
            $word = isset(self::SUBMENUS[$key]) ? self::SUBMENUS[$key][0] : null;
            return $key === 'tertiary/structure' && $word ? self::structure_label() : $word;
        }
        return self::NAV[$kind][$key];
    }

    // ------------------------------------------------------------------ students in programmes

    const STATUSES = array('active' => 'Active', 'deferred' => 'Deferred (on leave)', 'suspended' => 'Suspended', 'withdrawn' => 'Withdrawn',
        'rusticated' => 'Rusticated', 'graduated' => 'Graduated', 'changed' => 'Changed programme');
    const ENTRY_MODES = array('utme' => 'UTME', 'direct_entry' => 'Direct entry', 'transfer' => 'Transfer', 'pre_degree' => 'Pre-degree / foundation', 'other' => 'Other');

    /**
     * A student's programme and level from their class and section in a session (level = class,
     * programme = section). The active record is created, its level kept up to date, and a change of
     * programme closes the old record ("changed") and opens a new one, so the history stays.
     * Students in a class or section that is not a level or programme are left alone.
     */
    public function sync_student($student_id, $session_id = null, $entry_mode = null)
    {
        $db = $this->CI->db;
        $session_id = $session_id ?: (int) $this->CI->setting_model->getCurrentSession();
        $ss = $db->select('class_id, section_id')->where(array('student_id' => (int) $student_id, 'session_id' => (int) $session_id))->get('student_session')->row_array();
        if (!$ss) {
            return null;
        }
        $level = $db->select('id')->where('class_id', (int) $ss['class_id'])->get('tx_levels')->row_array();
        $prog = $db->select('id, curriculum_version')->where('section_id', (int) $ss['section_id'])->get('tx_programmes')->row_array();
        if (!$level || !$prog) {
            return null;
        }
        $now = date('Y-m-d H:i:s');
        $current = $db->where('student_id', (int) $student_id)->where_in('status', array('active', 'deferred', 'suspended'))->order_by('id', 'desc')->get('tx_student_programmes')->row_array();
        if ($current && (int) $current['programme_id'] === (int) $prog['id']) {
            if ((int) $current['current_level_id'] !== (int) $level['id']) {
                $db->where('id', (int) $current['id'])->update('tx_student_programmes', array('current_level_id' => (int) $level['id'], 'updated_at' => $now));
            }
            return (int) $current['id'];
        }
        if ($current) {
            $db->where('id', (int) $current['id'])->update('tx_student_programmes', array('status' => 'changed', 'status_reason' => 'Moved to another programme', 'updated_at' => $now));
        }
        $db->insert('tx_student_programmes', array(
            'student_id' => (int) $student_id, 'programme_id' => (int) $prog['id'], 'curriculum_version' => (string) $prog['curriculum_version'],
            'entry_session_id' => (int) $session_id, 'entry_mode' => isset(self::ENTRY_MODES[$entry_mode]) ? $entry_mode : ($current ? 'transfer' : 'utme'),
            'entry_level_id' => (int) $level['id'], 'current_level_id' => (int) $level['id'], 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ));
        return (int) $db->insert_id();
    }

    /** Every student of a session (default: the current one) brought up to date. @return int records touched */
    public function sync_all_students($session_id = null)
    {
        $session_id = $session_id ?: (int) $this->CI->setting_model->getCurrentSession();
        $n = 0;
        foreach ($this->CI->db->select('student_id')->where('session_id', (int) $session_id)->get('student_session')->result_array() as $r) {
            $n += $this->sync_student((int) $r['student_id'], $session_id) ? 1 : 0;
        }
        return $n;
    }

    /** Called where a student's class and section are saved: does nothing for a primary or secondary school. */
    public static function student_saved($student_id, $session_id = null)
    {
        if (!$student_id || !self::is_tertiary()) {
            return;
        }
        $CI = &get_instance();
        $CI->load->library('Institution');
        $mode = $CI->input->post('entry_mode');
        $CI->institution->sync_student((int) $student_id, $session_id, is_string($mode) ? $mode : null);
    }

    /** {DEPT} and {PROG} of matric numbers: the department and programme codes of a section (programme). */
    public static function number_context($section_id)
    {
        if (!$section_id || !self::is_tertiary()) {
            return array();
        }
        $p = get_instance()->db->select('p.code AS prog, d.code AS dept')->from('tx_programmes p')->join('tx_departments d', 'd.id = p.department_id', 'left')
            ->where('p.section_id', (int) $section_id)->get()->row_array();
        return $p ? array('dept' => (string) $p['dept'], 'prog' => (string) $p['prog']) : array();
    }

    // ------------------------------------------------------------------ fees by programme

    /**
     * The students a fee rule covers this session: active in a programme (any, or the rule's), at a level,
     * study mode and entry mode (each NULL = any). @return int[] student_session ids
     */
    public function fee_rule_students(array $rule, $session_id)
    {
        $db = $this->CI->db;
        $db->select('ss.id')->from('tx_student_programmes sp')->join('tx_programmes p', 'p.id = sp.programme_id')
            ->join('student_session ss', 'ss.student_id = sp.student_id AND ss.session_id = ' . (int) $session_id)
            ->where('sp.status', 'active');
        if (!empty($rule['programme_id'])) {
            $db->where('sp.programme_id', (int) $rule['programme_id']);
        }
        if (!empty($rule['level_id'])) {
            $db->where('sp.current_level_id', (int) $rule['level_id']);
        }
        if (!empty($rule['study_mode'])) {
            $db->where('p.study_mode', (string) $rule['study_mode']);
        }
        if (!empty($rule['entry_mode'])) {
            $db->where('sp.entry_mode', (string) $rule['entry_mode']);
        }
        return array_map('intval', array_column($db->get()->result_array(), 'id'));
    }

    /** Gives a fee group to the students a rule covers (those who have it already are skipped). @return int students given it */
    public function apply_fee_rule(array $rule, $session_id)
    {
        $db = $this->CI->db;
        $group = (int) $rule['fee_session_group_id'];
        $have = array_map('intval', array_column($db->select('student_session_id')->where('fee_session_group_id', $group)->get('student_fees_master')->result_array(), 'student_session_id'));
        $add = array_diff($this->fee_rule_students($rule, $session_id), $have);
        foreach ($add as $ssid) {
            $db->insert('student_fees_master', array('is_system' => 0, 'student_session_id' => $ssid, 'fee_session_group_id' => $group));
        }
        return count($add);
    }

    // ------------------------------------------------------------------ classes and sections mirrored

    /** A level is a class of the same name. */
    public function sync_level($level_id, $school_id = null)
    {
        $db = $this->CI->db;
        $where = array('id' => (int) $level_id);
        if ($school_id !== null) {
            $where['school_id'] = (int) $school_id;
        }
        $level = $db->where($where)->get('tx_levels')->row_array();
        if (!$level) {
            return null;
        }
        $class_id = (int) $level['class_id'];
        if ($class_id && $db->where(array('id' => $class_id, 'school_id' => (int) $level['school_id']))->count_all_results('classes')) {
            $db->where('id', $class_id)->update('classes', array('class' => mb_substr($level['name'], 0, 60)));
        } else {
            $db->insert('classes', array('school_id' => (int) $level['school_id'], 'class' => mb_substr($level['name'], 0, 60), 'is_active' => 'no'));
            $class_id = (int) $db->insert_id();
            $db->where('id', (int) $level['id'])->update('tx_levels', array('class_id' => $class_id));
        }
        return $class_id;
    }

    /** A programme is a section (its name), offered in the classes of the levels it runs through. */
    public function sync_programme($programme_id, $school_id = null)
    {
        $db = $this->CI->db;
        $where = array('id' => (int) $programme_id);
        if ($school_id !== null) {
            $where['school_id'] = (int) $school_id;
        }
        $p = $db->where($where)->get('tx_programmes')->row_array();
        if (!$p) {
            return null;
        }
        $sid = (int) $p['school_id'];
        $section_id = (int) $p['section_id'];
        if ($section_id && $db->where(array('id' => $section_id, 'school_id' => $sid))->count_all_results('sections')) {
            $db->where('id', $section_id)->update('sections', array('section' => mb_substr($p['name'], 0, 60)));
        } else {
            $db->insert('sections', array('school_id' => $sid, 'section' => mb_substr($p['name'], 0, 60), 'is_active' => 'no'));
            $section_id = (int) $db->insert_id();
            $db->where('id', (int) $p['id'])->update('tx_programmes', array('section_id' => $section_id));
        }
        foreach ($this->programme_levels($p) as $level) {
            $class_id = (int) $level['class_id'] ?: (int) $this->sync_level((int) $level['id'], $sid);
            if (!$db->where(array('school_id' => $sid, 'class_id' => $class_id, 'section_id' => $section_id))->count_all_results('class_sections')) {
                $db->insert('class_sections', array('school_id' => $sid, 'class_id' => $class_id, 'section_id' => $section_id, 'is_active' => 'no'));
            }
        }
        return $section_id;
    }

    /** The levels a programme runs through: from its first level, as many as its duration in years. */
    public function programme_levels(array $p)
    {
        $db = $this->CI->db;
        $levels = $db->where('school_id', (int) $p['school_id'])->order_by('rank')->get('tx_levels')->result_array();
        $first = null;
        foreach ($levels as $l) {
            if ((int) $l['id'] === (int) $p['first_level_id']) {
                $first = (int) $l['rank'];
            }
        }
        if ($first === null) {
            $first = $levels ? (int) $levels[0]['rank'] : 1;
        }
        $last = $first + max(1, (int) $p['duration_years']) - 1;
        return array_values(array_filter($levels, function ($l) use ($first, $last) { return (int) $l['rank'] >= $first && (int) $l['rank'] <= $last; }));
    }
}
