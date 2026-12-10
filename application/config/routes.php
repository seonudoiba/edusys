<?php
defined('BASEPATH') OR exit('No direct script access allowed');

function my_autoloader($class)
{

    if (substr($class, 0, 9) == "MY_Addon_") {
   
       if (file_exists($file = APPPATH . 'core/' . $class . '.php')) {
            include $file;
        }
    }
}
spl_autoload_register('my_autoloader');

$route['default_controller'] = 'welcome/index';
$route['user/resetpassword/([a-z]+)/(:any)'] = 'site/resetpassword/$1/$2';
$route['admin/resetpassword/(:any)'] = 'site/admin_resetpassword/$1';
$route['admin/unauthorized'] = 'admin/admin/unauthorized';
$route['parent/unauthorized'] = 'parent/parents/unauthorized';
$route['student/unauthorized'] = 'user/user/unauthorized';
$route['teacher/unauthorized'] = 'teacher/teacher/unauthorized';
$route['accountant/unauthorized'] = 'accountant/accountant/unauthorized';
$route['librarian/unauthorized'] = 'librarian/librarian/unauthorized';

// $route['404_override'] = '';
$route['404_override'] = 'welcome/show_404';
// The mobile app API (controllers/api/v1). Signing in is api/v1/auth/*, served by Signin.php: a controller
// class named Auth would clash with the website's auth library.
$route['api/v1/auth/(:any)'] = 'api/v1/signin/$1';
// The app stores' pages about the app: its privacy policy and how to delete an account (Appinfo.php)
$route['app/privacy'] = 'appinfo/privacy';
$route['app/delete-account'] = 'appinfo/delete_account';

$route['translate_uri_dashes'] = FALSE;
$route['cron/(:any)'] = 'cron/index/$1';

//======= front url rewriting==========
$route['page/(:any)'] = 'welcome/page/$1';
$route['read/(:any)'] = 'welcome/read/$1';
$route['online_admission'] = 'welcome/admission';
$route['dashboard'] = 'admin/admin/dashboard'; // staff dashboard (school portal)
$route['cbt/(:num)'] = 'cbt/index/$1'; // a CBT exam link shared by a teacher: sign in, then the exam opens
$route['pay'] = 'user/user/getfees'; // parents: pay school fees online (link in fee reminder SMS); signs in first
$route['product'] = 'plans/product';
$route['features'] = 'plans/features';
$route['account'] = 'plans/account';
$route['find-school'] = 'plans/find';
$route['examresult'] = 'welcome/examresult';
$route['frontend'] = 'welcome';
$route['cbseexam'] = 'welcome/cbseexam';
$route['online_course'] = 'course';
$route['newsletters/unsubscribe/(:any)'] = 'newsletters_public/unsubscribe/$1';
$route['user/addresses'] = 'admin/staff/addresses';
$route['user/addresses/edit/(:num)'] = 'admin/staff/addresses/$1';
$route['user/addresses/save'] = 'admin/staff/save_address';
$route['user/addresses/delete/(:num)'] = 'admin/staff/delete_address/$1';
$route['user/addresses/default/(:num)'] = 'admin/staff/set_default_address/$1';

 
 
