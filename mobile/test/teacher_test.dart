import 'dart:convert';

import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:edusys/screens/scan_screen.dart';
import 'package:edusys/session.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:provider/provider.dart';

import 'fixtures.dart';

/// A K-12 teacher (api/v1/classes): Today with periods, Classes, the register (online and offline), scanning,
/// texting a class.
final Map<String, Object?> teacher = {
  'type': 'staff',
  'id': 12,
  'app_role': 'teacher',
  'name': 'Mr Tunde Bello',
  'photo': null,
  'must_change_password': false,
  'role': 'Teacher',
  'designation': 'Mathematics',
  'school': {'name': 'Jena Academy', 'kind': 'k12', 'session': '2026-27'},
};
final iso = today.toIso8601String().substring(0, 10);
final jss2a = {'class_id': 2, 'class': 'JSS 2', 'section_id': 1, 'section': 'A', 'class_teacher': true, 'mine': true, 'students': 3, 'marked': 0};
final jss3b = {'class_id': 3, 'class': 'JSS 3', 'section_id': 2, 'section': 'B', 'class_teacher': false, 'mine': true, 'students': 30, 'marked': 30};
final ss1c = {'class_id': 4, 'class': 'SS 1', 'section_id': 3, 'section': 'C', 'class_teacher': false, 'mine': false, 'students': 28, 'marked': 12};
final types = [
  {'id': 1, 'type': 'Present', 'key': 'P', 'kind': 'present', 'qr': true},
  {'id': 3, 'type': 'Late', 'key': 'L', 'kind': 'late', 'qr': true},
  {'id': 4, 'type': 'Absent', 'key': 'A', 'kind': 'absent', 'qr': false},
  {'id': 5, 'type': 'Holiday', 'key': 'H', 'kind': 'holiday', 'qr': false},
];
final periods = [
  {
    'time_from': '08:00',
    'time_to': '08:40',
    'class_id': 2,
    'class': 'JSS 2',
    'section_id': 1,
    'section': 'A',
    'subject': 'Mathematics',
    'subject_code': 'MTH',
    'room': '12'
  },
  {
    'time_from': '10:20',
    'time_to': '11:00',
    'class_id': 3,
    'class': 'JSS 3',
    'section_id': 2,
    'section': 'B',
    'subject': 'Further Mathematics',
    'subject_code': 'FMT',
    'room': 'Lab 2'
  },
];
final Map<String, Object> teacherAnswers = {
  'me': teacher,
  'me/home': {
    'date': iso,
    'currency_symbol': '₦',
    'notices': notices,
    'class_teacher_of': [jss2a],
    'periods': periods,
    'my_classes': [jss2a, jss3b],
  },
  'classes': {
    'date': iso,
    'day': 'Friday',
    'mode': 'day',
    'can': {'attendance': true, 'scan': true, 'message': true, 'sms': true},
    'periods': periods,
    'classes': [jss2a, jss3b, ss1c],
    'qr_types': types.where((t) => t['qr'] == true).toList(),
  },
  'classes/students': {
    'class': jss2a,
    'date': iso,
    'types': types,
    'students': [
      {'student_session_id': 70, 'id': 7, 'name': 'Ada Obi', 'admission_no': 'JA/0042', 'roll_no': '1', 'photo': null, 'type_id': null, 'remark': ''},
      {
        'student_session_id': 71,
        'id': 9,
        'name': 'Chidi Okafor',
        'admission_no': 'JA/0043',
        'roll_no': '2',
        'photo': null,
        'type_id': null,
        'remark': ''
      },
      {
        'student_session_id': 72,
        'id': 10,
        'name': 'Zainab Musa',
        'admission_no': 'JA/0044',
        'roll_no': '3',
        'photo': null,
        'type_id': null,
        'remark': ''
      },
    ],
    'marked': 0,
    'holiday': false,
  },
  'notices': {'page': 1, 'more': false, 'notices': notices},
};

http.Response ok(Object data) =>
    http.Response.bytes(utf8.encode(jsonEncode({'ok': true, 'data': data})), 200, headers: {'content-type': 'application/json; charset=utf-8'});

void main() {
  testWidgets('a teacher gets Today with periods, Classes and Notices', (tester) async {
    await signIn(tester, who: teacher, data: teacherAnswers);
    expect(find.text('Classes'), findsWidgets); // the tab
    expect(find.text('Fees'), findsNothing);
    expect(find.text('Your 2 Periods Today'), findsOneWidget);
    expect(find.text('Mathematics'), findsOneWidget);
    expect(find.text('JSS 2 A · Room 12'), findsOneWidget);
    expect(find.text('JSS 3 B · Lab 2'), findsOneWidget);
    await tester.scrollUntilVisible(find.text('Scan ID Cards'), 200);
    expect(find.text('Attendance'), findsOneWidget);
    expect(find.text('Not taken'), findsOneWidget);
    expect(find.text('Taken'), findsOneWidget);

    await tester.tap(find.text('Classes').last);
    await tester.pumpAndSettle();
    expect(find.text('My Classes'), findsOneWidget);
    expect(find.text('All Classes'), findsOneWidget);
    expect(find.text('12 of 28'), findsOneWidget);
    expect(find.bySemanticsLabel('Scan ID cards'), findsOneWidget);
  });

  testWidgets('taking a register: tap to change, save sends every mark', (tester) async {
    Map<String, dynamic>? sent;
    await signIn(tester, who: teacher, data: teacherAnswers, intercept: (req) async {
      if (req.url.path.endsWith('classes/attendance')) {
        sent = jsonDecode(req.body) as Map<String, dynamic>;
        return ok({'date': iso, 'added': 3, 'changed': 0, 'absent_alerts': 1});
      }
      return null;
    });
    await tester.tap(find.text('Classes').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('JSS 2 A'));
    await tester.pumpAndSettle();
    expect(find.text('Save Attendance · 3'), findsOneWidget);
    expect(find.text('3'), findsOneWidget); // 3 Present (the default) in the counts
    await tester.tap(find.text('Chidi Okafor')); // Present -> Absent
    await tester.pumpAndSettle();
    await tester.tap(find.text('Zainab Musa')); // Present -> Absent -> Late
    await tester.pumpAndSettle();
    await tester.tap(find.text('Zainab Musa'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Save Attendance · 3'));
    await tester.pumpAndSettle();
    expect(sent, isNotNull);
    expect(sent!['class_id'], 2);
    expect(sent!['date'], iso);
    expect([for (final m in sent!['marks'] as List) m['type_id']], [1, 4, 3]);
    expect(find.text('My Classes'), findsOneWidget); // back on the list
  });

  testWidgets('offline, the register waits on the phone and is sent later', (tester) async {
    var online = false;
    var posts = 0;
    final s = await signIn(tester, who: teacher, data: teacherAnswers, intercept: (req) async {
      if (req.url.path.endsWith('classes/attendance')) {
        if (!online) throw http.ClientException('no network');
        posts++;
        return ok({'date': iso, 'added': 3, 'changed': 0, 'absent_alerts': 0});
      }
      return null;
    });
    await tester.tap(find.text('Classes').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('JSS 2 A'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Save Attendance · 3'));
    await tester.pumpAndSettle();
    expect(find.text('Saved on This Phone'), findsOneWidget);
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();
    expect(s.pending.length, 1);
    expect(find.text('Waiting to send'), findsOneWidget);

    online = true;
    expect(await s.sendPending(), 1);
    await tester.pumpAndSettle();
    expect(posts, 1);
    expect(s.pending, isEmpty);
    expect(find.text('Waiting to send'), findsNothing);
  });

  testWidgets('scanning a card marks the student', (tester) async {
    Map<String, dynamic>? sent;
    final s = await signIn(tester, who: teacher, data: teacherAnswers, intercept: (req) async {
      if (req.url.path.endsWith('classes/scan')) {
        sent = jsonDecode(req.body) as Map<String, dynamic>;
        return ok({
          'student': {'student_session_id': 70, 'name': 'Ada Obi', 'admission_no': 'JA/0042', 'class': 'JSS 2', 'section': 'A', 'photo': null},
          'saved': true,
          'marked_as': 'Present',
        });
      }
      return null;
    });
    await tester.pumpWidget(ChangeNotifierProvider<Session>.value(
      value: s,
      child: CupertinoApp(
        home: ScanScreen(
          types: [
            for (final t in types)
              if (t['qr'] == true) t
          ],
          camera: (context, onCode) => Center(
            child: CupertinoButton(onPressed: () => onCode('JA/0042'), child: const Text('fake card')),
          ),
        ),
      ),
    ));
    await tester.pumpAndSettle();
    expect(find.text('Hold a student\'s ID card inside the frame.'), findsOneWidget);
    await tester.tap(find.text('Late'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('fake card'));
    await tester.pumpAndSettle();
    expect(sent, {'code': 'JA/0042', 'type_id': 3});
    expect(find.text('Ada Obi'), findsOneWidget);
    expect(find.text('Marked Present · JSS 2 A · No. JA/0042'), findsOneWidget);
    expect(find.text('1 marked'), findsOneWidget);
  });

  testWidgets('a class message goes in the app, and as a text when asked', (tester) async {
    final sent = <Map<String, dynamic>>[];
    await signIn(tester, who: teacher, data: teacherAnswers, intercept: (req) async {
      if (req.url.path.endsWith('classes/message')) {
        final body = jsonDecode(req.body) as Map<String, dynamic>;
        sent.add(body);
        return ok({'to': 'parents', 'in_app': 2, 'recipients': body['sms'] == true ? 3 : 0, 'sent': body['sms'] == true ? 3 : 0});
      }
      return null;
    });
    Future<void> open() async {
      await tester.tap(find.bySemanticsLabel('More'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Message Parents or Students…'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(CupertinoTextField), 'The class trip is on Friday.');
      await tester.pumpAndSettle();
    }

    await tester.tap(find.text('Classes').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('JSS 2 A'));
    await tester.pumpAndSettle();

    await open();
    await tester.tap(find.text('Send'));
    await tester.pumpAndSettle();
    expect(find.text('Send to the parents of JSS 2 A?'), findsOneWidget);
    await tester.tap(find.text('Send').last);
    await tester.pumpAndSettle();
    expect(sent.last, {'class_id': 2, 'section_id': 1, 'to': 'parents', 'message': 'The class trip is on Friday.'});
    expect(find.text('In the app: 2 parents.'), findsOneWidget);
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();

    await open();
    await tester.tap(find.byType(CupertinoSwitch));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Send'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Send').last);
    await tester.pumpAndSettle();
    expect(sent.last['sms'], true);
    expect(find.text('In the app: 2 parents.\nTexts: 3 phones.'), findsOneWidget);
  });

  testWidgets('the register fits a small phone with large text', (tester) async {
    await signIn(tester, who: teacher, data: teacherAnswers, size: const Size(320, 568));
    tester.platformDispatcher.textScaleFactorTestValue = 1.3;
    addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
    await tester.tap(find.text('Classes').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('JSS 2 A'));
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
    expect(find.text('Ada Obi'), findsOneWidget);
  });
}
