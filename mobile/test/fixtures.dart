import 'dart:convert';

import 'package:edusys/main.dart';
import 'package:edusys/session.dart';
import 'package:flutter/widgets.dart' show Size;
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// A parent of two at a K-12 school, and the API's answers for them (the shapes of controllers/api/v1).
final school = {
  'name': 'Jena Academy',
  'code': 'jena',
  'api': 'https://jena.edusys.ng/api/v1/',
  'website': 'https://jena.edusys.ng/',
  'logo': null,
  'color': '#0a7d4f',
  'kind': 'k12',
  'institution_type': 'secondary',
  'sign_in': {'staff': true, 'students': true, 'parents': true},
};
final ada = {
  'id': 7,
  'name': 'Ada Obi',
  'admission_no': 'JA/0042',
  'class': 'JSS 2',
  'section': 'A',
  'class_id': 2,
  'section_id': 1,
  'student_session_id': 70,
  'photo': null
};
final tolu = {...ada, 'id': 8, 'name': 'Tolu Obi', 'admission_no': 'JA/0051', 'class': 'Primary 4', 'student_session_id': 80};
final Map<String, Object?> me = {
  'type': 'parent',
  'id': 3,
  'app_role': 'parent',
  'name': 'Mrs Ngozi Obi',
  'photo': null,
  'must_change_password': false,
  'school': {'name': 'Jena Academy', 'kind': 'k12', 'session': '2026-27'},
  'children': [ada, tolu]
};
final today = DateTime.now();
final ym = '${today.year}-${today.month.toString().padLeft(2, '0')}';
final notices = [
  {
    'id': 1,
    'title': 'Inter-house sports on Friday',
    'publish_date': today.toIso8601String().substring(0, 10),
    'summary': 'Pupils should come in their house colours. Parents are welcome from 9am.',
    'read': false,
    'attachment': null
  },
  {
    'id': 2,
    'title': 'Second term fees schedule',
    'publish_date': '2026-11-20',
    'summary': 'The schedule is attached.',
    'read': true,
    'attachment': 'https://jena.edusys.ng/uploads/notice_board_images/fees.pdf'
  },
];
final answers = <String, Object>{
  'me': me,
  'me/home': {
    'date': today.toIso8601String().substring(0, 10),
    'currency_symbol': '₦',
    'student': ada,
    'notices': notices,
    'attendance_today': {'type': 'Present', 'remark': ''},
    'fees': {'owing': 85000, 'fine': 2000, 'total': 87000, 'items': 2, 'next_due': '2026-12-15'},
    'locked': false
  },
  'fees': {
    'student': ada,
    'currency_symbol': '₦',
    'owing': 85000,
    'fine': 2000,
    'total': 87000,
    'online_payment': true,
    'offline_payment': true,
    'locked': false,
    'items': [
      {
        'name': 'First Term · Tuition',
        'group': 'First Term',
        'type': 'Tuition',
        'category': 'fees',
        'amount': 120000,
        'paid': 120000,
        'discount': 0,
        'balance': 0,
        'fine': 0,
        'due_date': '2026-09-30',
        'overdue': false,
        'status': 'paid',
        'payments': [
          {'date': '2026-09-12', 'amount': 120000, 'discount': 0, 'fine': 0, 'mode': 'Paystack', 'receipt': '512/1'}
        ]
      },
      {
        'name': 'Second Term · Tuition with a rather long name for the row',
        'group': 'Second Term',
        'type': 'Tuition',
        'category': 'fees',
        'amount': 120000,
        'paid': 40000,
        'discount': 5000,
        'balance': 75000,
        'fine': 2000,
        'due_date': '2026-11-30',
        'overdue': true,
        'status': 'partial',
        'payments': []
      },
      {
        'name': 'Bus',
        'group': 'Transport',
        'type': '',
        'category': 'transport',
        'amount': 10000,
        'paid': 0,
        'discount': 0,
        'balance': 10000,
        'fine': 0,
        'due_date': null,
        'overdue': false,
        'status': 'unpaid',
        'payments': []
      },
    ]
  },
  'results': {
    'student': ada,
    'report_cards': [
      {
        'id': 5,
        'exam': 'Terminal Examination',
        'term': 'First Term',
        'session': '2026-27',
        'class': 'JSS 2',
        'section': 'A',
        'page': 'user/cbse/exam/reportcard/5?pdf=1'
      },
      {
        'id': 4,
        'exam': 'Terminal Examination',
        'term': 'Third Term',
        'session': '2025-26',
        'class': 'JSS 1',
        'section': 'A',
        'page': 'user/cbse/exam/reportcard/4?pdf=1'
      },
    ],
    'cbt': [
      {
        'exam': 'Mathematics Test 1',
        'date': '2026-10-02',
        'score': 18,
        'total': 20,
        'percentage': 90,
        'passed': true,
        'rank': 2,
        'marking_pending': false
      },
      {
        'exam': 'English Essay',
        'date': '2026-10-09',
        'score': 7,
        'total': 20,
        'percentage': 35,
        'passed': false,
        'rank': null,
        'marking_pending': true
      },
    ]
  },
  'attendance': {
    'student': ada,
    'month': ym,
    'days': [
      {'date': '$ym-01', 'type': 'Present', 'key': 'P', 'remark': ''},
      {'date': '$ym-02', 'type': 'Late', 'key': 'L', 'remark': 'Came at 8:20'},
      {'date': '$ym-03', 'type': 'Absent', 'key': 'A', 'remark': ''},
    ],
    'month_totals': [
      {'type': 'Present', 'key': 'P', 'count': 1},
      {'type': 'Late', 'key': 'L', 'count': 1},
      {'type': 'Absent', 'key': 'A', 'count': 1},
      {'type': 'Holiday', 'key': 'H', 'count': 0}
    ],
    'session_totals': [
      {'type': 'Present', 'key': 'P', 'count': 51},
      {'type': 'Late', 'key': 'L', 'count': 4},
      {'type': 'Absent', 'key': 'A', 'count': 2},
      {'type': 'Holiday', 'key': 'H', 'count': 3}
    ]
  },
  'notices': {'page': 1, 'more': true, 'notices': notices},
  'notices/view': {
    'id': 1,
    'title': 'Inter-house sports on Friday',
    'publish_date': '2026-12-04',
    'text': 'Pupils should come in their house colours.\n\nParents are welcome from 9am.',
    'html': '',
    'attachment': null
  },
  'idcard': {
    'design': {'id': 1, 'title': 'Student Identity Card', 'vertical': false, 'color': '#0a7d4f', 'logo': null, 'background': null, 'signature': null},
    'designs': [
      {'id': 1, 'title': 'Student Identity Card'}
    ],
    'school': {'name': 'Jena Academy', 'address': '12 School Road, Abeokuta'},
    'session': '2026-27',
    'student': {'name': 'Ada Obi', 'photo': null, 'admission_no': 'JA/0042'},
    'rows': [
      ['Admission No', 'JA/0042'],
      ['Class', 'JSS 2 A'],
      ['Blood group', 'O+'],
      ['Phone', '0803 000 0000']
    ],
    'code': {'type': 'qrcode', 'value': 'JA/0042'}
  },
};

/// Signs in [who] (the parent by default) with the API answering from [data]. [intercept] sees every request
/// first and may answer it (a POST, no network); returning null leaves it to [data].
Future<Session> signIn(
  WidgetTester tester, {
  Size size = const Size(390, 844),
  Map<String, Object>? data,
  Map<String, Object?>? who,
  Future<http.Response?> Function(http.Request req)? intercept,
}) async {
  tester.view.physicalSize = size * 3;
  tester.view.devicePixelRatio = 3;
  addTearDown(tester.view.reset);
  SharedPreferences.setMockInitialValues({'school': jsonEncode(school), 'me': jsonEncode(who ?? me)});
  FlutterSecureStorage.setMockInitialValues({'token': 't'});
  final session = Session(client: MockClient((req) async {
    final caught = intercept == null ? null : await intercept(req);
    if (caught != null) return caught;
    final path = req.url.path.replaceFirst('/api/v1/', '');
    final body = (data ?? answers)[path];
    if (body == null) return http.Response(jsonEncode({'ok': false, 'error': 'not_found', 'message': 'Not here.'}), 404);
    return http.Response.bytes(utf8.encode(jsonEncode({'ok': true, 'data': body})), 200,
        headers: {'content-type': 'application/json; charset=utf-8'});
  }));
  await tester.pumpWidget(ChangeNotifierProvider<Session>.value(value: session, child: const EdusysApp()));
  await session.load();
  await tester.pumpAndSettle();
  return session;
}
