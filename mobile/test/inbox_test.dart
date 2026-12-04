import 'dart:convert';

import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;

import 'fixtures.dart';

http.Response ok(Object data) => http.Response.bytes(utf8.encode(jsonEncode({'ok': true, 'data': data})), 200,
    headers: {'content-type': 'application/json; charset=utf-8'});

final now = DateTime.now();
String at(DateTime t) => t.toIso8601String().replaceFirst('T', ' ').substring(0, 19);

/// api/v1/notifications for the parent: today's absence and payment, an older notice, a teacher's message.
final inbox = {
  'notifications': [
    {
      'id': 14,
      'kind': 'payment',
      'title': 'Payment received: ₦15,000',
      'body': '₦15,000 paid towards Tolu\'s fees today. Thank you.',
      'student_id': 8,
      'data': {'date': '2026-12-04'},
      'created_at': at(now),
      'read': false
    },
    {
      'id': 13,
      'kind': 'attendance',
      'title': 'Ada was marked absent today',
      'body': 'JSS 2 A · no note. Contact the school if this is not right.',
      'student_id': 7,
      'data': {'date': '2026-12-04'},
      'created_at': at(now),
      'read': false
    },
    {
      'id': 9,
      'kind': 'message',
      'title': 'Mr Tunde Bello · JSS 2 A',
      'body': 'The class trip is on Friday. Bring the signed consent form and a packed lunch.',
      'student_id': null,
      'data': {'class': 'JSS 2 A'},
      'created_at': at(now.subtract(const Duration(days: 3))),
      'read': true
    },
  ],
  'unread': 2,
  'more': false,
};

void main() {
  testWidgets('the bell shows unread, the inbox lists and opens what a notification is about', (tester) async {
    final reads = <Object?>[];
    final data = <String, Object>{
      ...answers,
      'me/home': {...answers['me/home'] as Map<String, Object?>, 'unread_notifications': 2},
      'notifications': inbox,
    };
    final s = await signIn(tester, data: data, intercept: (req) async {
      if (req.url.path.endsWith('notifications/read')) {
        reads.add(jsonDecode(req.body));
        return ok({'unread': 1});
      }
      return null;
    });
    expect(s.unread, 2);
    expect(find.bySemanticsLabel('Notifications, 2 unread'), findsOneWidget);

    await tester.tap(find.bySemanticsLabel('Notifications, 2 unread'));
    await tester.pumpAndSettle();
    expect(find.text('Today'), findsWidgets);
    expect(find.text('Earlier'), findsOneWidget);
    expect(find.text('Ada was marked absent today'), findsOneWidget);
    expect(find.text('Mr Tunde Bello · JSS 2 A'), findsOneWidget);

    // the payment is Tolu's: the app switches child, marks it read and opens Fees
    await tester.tap(find.text('Payment received: ₦15,000'));
    await tester.pumpAndSettle();
    expect(reads, isNotEmpty);
    expect((reads.first as Map)['ids'], [14]);
    expect(s.child?.id, 8);
    expect(find.text('To Pay'), findsOneWidget);
  });

  testWidgets('the inbox in dark mode on a small phone with large text', (tester) async {
    tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
    tester.platformDispatcher.textScaleFactorTestValue = 1.3;
    addTearDown(tester.platformDispatcher.clearAllTestValues);
    final data = <String, Object>{...answers, 'notifications': inbox};
    await signIn(tester, data: data, size: const Size(320, 568));
    await tester.tap(find.bySemanticsLabel('Notifications'));
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
    expect(find.text('Ada was marked absent today'), findsOneWidget);
  });
}
