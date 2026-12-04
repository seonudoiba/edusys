import 'dart:convert';

import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;

import 'fixtures.dart';

/// A university: a student (Today, Courses, Results) and a lecturer (courses, a lecture's attendance), with
/// the answers of api/v1/semester, results, lectures.
http.Response ok(Object data) => http.Response.bytes(utf8.encode(jsonEncode({'ok': true, 'data': data})), 200,
    headers: {'content-type': 'application/json; charset=utf-8'});

final iso = today.toIso8601String().substring(0, 10);
final inTen = today.add(const Duration(days: 10)).toIso8601String().substring(0, 10);
final uni = {'name': 'Jena University', 'kind': 'higher', 'session': '2026-27'};
final chidi = {...ada, 'id': 21, 'name': 'Chidi Eze', 'admission_no': 'JU/CSC/26/001', 'class': '100 Level', 'section': 'Computer Science'};
final Map<String, Object?> student = {
  'type': 'student',
  'id': 40,
  'app_role': 'student',
  'name': 'Chidi Eze',
  'photo': null,
  'must_change_password': false,
  'school': uni,
  'student': chidi,
};
final sem = {'id': 1, 'name': 'First Semester', 'session': '2026-27', 'number': 1, 'starts': '2026-10-01', 'ends': '2027-02-01', 'exams_start': inTen};
final csc = {
  'day': today.weekday,
  'start': '08:00',
  'end': '10:00',
  'course_id': 1,
  'code': 'CSC101',
  'title': 'Introduction to Computer Science',
  'kind': 'lecture',
  'kind_label': 'Lecture',
  'venue': 'Lecture Theatre 1',
  'lecturer': 'Dr Ngozi Okafor',
  'note': ''
};
final exam = {
  'course_id': 1,
  'code': 'CSC101',
  'title': 'Introduction to Computer Science',
  'date': inTen,
  'start': '09:00',
  'end': '11:00',
  'minutes': 120,
  'venue': 'Exam Hall A',
  'seat': 14,
  'note': ''
};
final registration = {
  'status': 'approved',
  'label': 'Approved',
  'return_reason': '',
  'total_units': 8,
  'courses': [
    {'id': 1, 'code': 'CSC101', 'title': 'Introduction to Computer Science', 'units': 3, 'kind': 'core'},
    {'id': 2, 'code': 'MTH101', 'title': 'Elementary Mathematics I', 'units': 3, 'kind': 'core'},
    {'id': 3, 'code': 'GST101', 'title': 'Use of English I', 'units': 2, 'kind': 'general'},
  ],
  'window': {'state': 'open', 'words': 'Registration is open until 9 Dec 2026.'},
  'programme': {'name': 'B.Sc. Computer Science', 'department': 'Computer Science', 'level': '100 Level'},
  'page': 'user/courseregistration',
  'form_page': 'user/courseregistration/form',
};
final studentAnswers = <String, Object>{
  'me': student,
  'me/home': {
    'date': iso,
    'currency_symbol': '₦',
    'student': chidi,
    'notices': notices,
    'attendance_today': null,
    'fees': {'owing': 0, 'fine': 0, 'total': 0, 'items': 0, 'next_due': null},
    'campus': {
      'semester': sem,
      'lectures_today': [csc],
      'next_exam': exam,
      'registration': registration,
      'below_minimum': ['MTH101'],
      'min_percent': 75
    },
  },
  'semester': {
    'student': chidi,
    'semester': sem,
    'min_percent': 75,
    'registration': registration,
    'week': [csc],
    'exams': [exam],
    'courses': [
      {'id': 1, 'code': 'CSC101', 'title': 'Introduction to Computer Science', 'units': 3, 'attended': 9, 'held': 10, 'percent': 90, 'barred': false, 'may_sit': true},
      {'id': 2, 'code': 'MTH101', 'title': 'Elementary Mathematics I', 'units': 3, 'attended': 5, 'held': 10, 'percent': 50, 'barred': true, 'may_sit': false},
    ],
  },
  'results': {
    'student': chidi,
    'kind': 'higher',
    'blocked': 0,
    'programme': {'name': 'B.Sc. Computer Science', 'department': 'Computer Science', 'faculty': 'Science', 'level': '100 Level', 'award': 'B.Sc.'},
    'cgpa': 4.25,
    'class': 'Second Class Upper Division',
    'standing': 'good',
    'carry_overs': 'CHM101',
    'earned': 20,
    'needed': 150,
    'semesters': [
      {
        'semester_id': 1,
        'semester': 'First Semester',
        'session': '2026-27',
        'level': '100 Level',
        'courses': [
          {'code': 'GST101', 'title': 'Use of English I', 'units': 2, 'score': 72, 'grade': 'A', 'point': 5, 'passed': true, 'status': 'normal', 'carry_over': false},
          {'code': 'CHM101', 'title': 'General Chemistry I', 'units': 3, 'score': 38, 'grade': 'F', 'point': 0, 'passed': false, 'status': 'normal', 'carry_over': false},
        ],
        'units': 5,
        'earned': 2,
        'gpa': 2.0,
        'cgpa': 4.25,
        'standing': 'good',
        'carry_overs': 'CHM101'
      },
    ],
    'statement_page': 'user/results/statement',
  },
  'fees': {'student': chidi, 'currency_symbol': '₦', 'to_pay': [], 'paid': [], 'totals': {'due': 0, 'paid': 0, 'balance': 0}},
  'notices': {'notices': notices},
};

final Map<String, Object?> lecturer = {
  'type': 'staff',
  'id': 9,
  'app_role': 'lecturer',
  'name': 'Dr Ngozi Okafor',
  'photo': null,
  'must_change_password': false,
  'role': 'Lecturer',
  'designation': 'Senior Lecturer',
  'school': uni,
};
final courses = [
  {'id': 1, 'code': 'CSC101', 'title': 'Introduction to Computer Science', 'units': 3, 'role': 'lead', 'students': 2, 'lectures': 2, 'average': 75, 'below': 1},
];
final classList = [
  {'id': 21, 'name': 'EZE, Chidi', 'matric': 'JU/CSC/26/001', 'programme': 'B.Sc. Computer Science', 'level': '100 Level', 'registration': 'approved', 'photo': null,
    'attended': 2, 'held': 2, 'percent': 100, 'barred': false, 'may_sit': true},
  {'id': 22, 'name': 'BELLO, Amina', 'matric': 'JU/CSC/26/002', 'programme': 'B.Sc. Computer Science', 'level': '100 Level', 'registration': 'approved', 'photo': null,
    'attended': 1, 'held': 2, 'percent': 50, 'barred': true, 'may_sit': false},
];
final lecturerAnswers = <String, Object>{
  'me': lecturer,
  'me/home': {'date': iso, 'currency_symbol': '₦', 'notices': notices, 'class_teacher_of': [], 'semester': sem, 'lectures_today': [csc], 'my_courses': courses},
  'lectures': {'semester': sem, 'min_percent': 75, 'today': [csc], 'courses': courses, 'can': {'attendance': true, 'message': true, 'sms': false}},
  'lectures/course': {
    'course': {'id': 1, 'code': 'CSC101', 'title': 'Introduction to Computer Science', 'units': 3},
    'min_percent': 75,
    'students': classList,
    'lectures': [
      {'id': 2, 'held_on': '2026-12-02', 'start': '08:00', 'topic': 'Number systems', 'present': 1, 'by': 'Dr Ngozi Okafor'},
    ],
    'results': {'stage': 'none', 'label': 'No scores entered yet'},
  },
  'notices': {'notices': notices},
};

void main() {
  testWidgets('a university student: Today, Courses and Results', (tester) async {
    await signIn(tester, who: student, data: studentAnswers);
    expect(find.text('Lectures Today'), findsOneWidget);
    expect(find.text('CSC101 · Introduction to Computer Science'), findsOneWidget);
    expect(find.text('CSC101'), findsOneWidget); // the next exam
    expect(find.textContaining('Attendance below 75% in MTH101'), findsOneWidget);
    expect(find.text('Approved'), findsNothing); // an approved registration is not repeated on Today

    for (final tab in ['Courses', 'Results', 'Fees']) {
      expect(find.text(tab), findsWidgets);
    }
    expect(find.text('Attendance'), findsNothing); // no daily register tab at a university

    await tester.tap(find.text('Courses').last);
    await tester.pumpAndSettle();
    expect(find.text('Approved'), findsOneWidget);
    expect(find.text('8 units'), findsOneWidget);
    expect(find.text('Today'), findsWidgets);
    await tester.tap(find.text('Exams'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Exam Hall A · Seat 14'), findsOneWidget);
    await tester.tap(find.text('Attendance'));
    await tester.pumpAndSettle();
    expect(find.text('Below'), findsOneWidget);
    expect(find.text('5 of 10 lectures'), findsOneWidget);

    await tester.tap(find.text('Results').last);
    await tester.pumpAndSettle();
    expect(find.text('4.25'), findsWidgets);
    expect(find.text('Second Class Upper Division'), findsOneWidget);
    expect(find.text('Carry-over: CHM101'), findsOneWidget);
    expect(find.text('20 of 150 units earned'), findsOneWidget);
    expect(find.text('F'), findsOneWidget);
    expect(find.text('2.00'), findsOneWidget);
  });

  testWidgets('a lecturer takes a lecture\'s attendance', (tester) async {
    Map<String, dynamic>? saved;
    await signIn(tester, who: lecturer, data: lecturerAnswers, intercept: (req) async {
      if (req.url.path.endsWith('lectures/attendance')) {
        saved = jsonDecode(req.body) as Map<String, dynamic>;
        return ok({'lecture_id': 5, 'saved': 2});
      }
      return null;
    });
    expect(find.text('Lectures Today'), findsOneWidget);
    expect(find.text('My Courses'), findsOneWidget);
    expect(find.text('1 below'), findsOneWidget);

    await tester.tap(find.text('Courses').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('CSC101 · Introduction to Computer Science').last);
    await tester.pumpAndSettle();
    expect(find.text('No scores entered yet'), findsOneWidget);
    expect(find.text('EZE, Chidi'), findsOneWidget);

    await tester.tap(find.bySemanticsLabel('Attendance'));
    await tester.pumpAndSettle();
    expect(find.text('Save Attendance · 2 of 2 present'), findsOneWidget);
    await tester.tap(find.bySemanticsLabel('BELLO, Amina, Present'));
    await tester.pumpAndSettle();
    expect(find.text('Save Attendance · 1 of 2 present'), findsOneWidget);
    await tester.enterText(find.byType(CupertinoTextField), 'Logic gates');
    await tester.tap(find.text('Save Attendance · 1 of 2 present'));
    await tester.pumpAndSettle();
    expect(saved?['course_id'], 1);
    expect(saved?['topic'], 'Logic gates');
    expect(saved?['marks'], containsAll([
      {'student_id': 21, 'status': 'present'},
      {'student_id': 22, 'status': 'absent'},
    ]));
    expect(find.text('EZE, Chidi'), findsOneWidget); // back on the course
  });

  testWidgets('offline, a lecture\'s attendance waits on the phone', (tester) async {
    final s = await signIn(tester, who: lecturer, data: lecturerAnswers, intercept: (req) async {
      if (req.url.path.endsWith('lectures/attendance')) throw http.ClientException('no network');
      return null;
    });
    await tester.tap(find.text('CSC101 · Introduction to Computer Science').first); // today's lecture
    await tester.pumpAndSettle();
    await tester.tap(find.text('Save Attendance · 2 of 2 present'));
    await tester.pumpAndSettle();
    expect(find.text('Saved on This Phone'), findsOneWidget);
    expect(s.pending.keys.single, startsWith('lec-1-'));
    expect(s.pending.values.single['path'], 'lectures/attendance');
  });

  testWidgets('a university student on a small phone with large text, dark', (tester) async {
    tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
    tester.platformDispatcher.textScaleFactorTestValue = 1.3;
    addTearDown(tester.platformDispatcher.clearAllTestValues);
    await signIn(tester, who: student, data: studentAnswers, size: const Size(320, 568));
    expect(tester.takeException(), isNull);
    await tester.tap(find.text('Courses').last);
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
    await tester.tap(find.text('Results').last);
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
  });
}
