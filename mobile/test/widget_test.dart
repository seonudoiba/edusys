import 'dart:convert';

import 'package:edusys/api.dart';
import 'package:edusys/main.dart';
import 'package:edusys/models.dart';
import 'package:edusys/session.dart';

import 'fixtures.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:edusys/screens/fees_screen.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  group('formatting', () {
    test('money', () {
      expect(money(12500.5, '₦'), '₦12,500.50');
      expect(money(0), '0');
      expect(money('1234567'), '1,234,567');
      expect(money(-950), '-950');
    });

    test('dates and colours', () {
      expect(niceDate('2026-12-04'), '4 Dec 2026');
      expect(niceDate(null), '');
      expect(parseColor('#1e4f8c'), const Color(0xFF1E4F8C));
      expect(parseColor('#fff'), const Color(0xFFFFFFFF));
      expect(parseColor('blue'), isNull);
    });

    test('a school from the lookup', () {
      final s = School.fromJson({
        'name': 'Jena Academy',
        'code': 'jena',
        'api': 'https://jena.edusys.ng/api/v1/',
        'website': 'https://jena.edusys.ng/',
        'logo': null,
        'color': '#aa0000',
        'kind': 'higher',
        'institution_type': 'university',
        'sign_in': {'staff': true, 'students': true, 'parents': false},
      });
      expect(s.higher, isTrue);
      expect(s.students, isTrue);
      expect(s.parents, isFalse);
      expect(School.fromJson(s.toJson()).api, s.api);
    });
  });

  group('api answers', () {
    Api api(int status, Object body, {void Function()? onSignedOut}) => Api(
          base: 'https://jena.edusys.ng/api/v1/',
          token: 't',
          onSignedOut: onSignedOut,
          client: MockClient((req) async {
            expect(req.headers['Authorization'], 'Bearer t');
            return http.Response(jsonEncode(body), status, headers: {'content-type': 'application/json'});
          }),
        );

    test('data of a good answer', () async {
      expect(
          await api(200, {
            'ok': true,
            'data': {'a': 1}
          }).get('me'),
          {'a': 1});
    });

    test('a refusal becomes ApiException', () async {
      await expectLater(
        api(403, {'ok': false, 'error': 'fees_locked', 'message': 'Locked'}).get('results'),
        throwsA(isA<ApiException>().having((e) => e.code, 'code', 'fees_locked').having((e) => e.offline, 'offline', false)),
      );
    });

    test('a dead token signs the phone out', () async {
      var out = false;
      await expectLater(
        api(401, {'ok': false, 'error': 'signed_out', 'message': 'Sign in again.'}, onSignedOut: () => out = true).get('me'),
        throwsA(isA<ApiException>()),
      );
      expect(out, isTrue);
    });

    test('a page that is not JSON', () async {
      final a = Api(base: 'https://x/', client: MockClient((_) async => http.Response('<html>', 502)));
      await expectLater(a.get('me'), throwsA(isA<ApiException>().having((e) => e.code, 'code', 'server')));
    });
  });

  testWidgets('a new install welcomes, then asks for the school', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final session = Session();
    await tester.pumpWidget(ChangeNotifierProvider<Session>.value(value: session, child: const EdusysApp()));
    await session.load();
    await tester.pumpAndSettle();
    expect(find.text('Welcome to EduSYS'), findsOneWidget);
    await tester.tap(find.text('Continue'));
    await tester.pumpAndSettle();
    expect(find.text('Find Your School'), findsWidgets);
    expect(find.text('.edusys.ng'), findsOneWidget);
  });

  group('a signed-in parent', () {
    testWidgets('every tab draws its data', (tester) async {
      await signIn(tester);
      expect(find.text('Today'), findsWidgets);
      expect(find.text('Ada Obi'), findsOneWidget);
      expect(find.text('Balance due'.toUpperCase()), findsOneWidget);
      expect(find.text('Present'), findsOneWidget);

      await tester.tap(find.text('Fees').last);
      await tester.pumpAndSettle();
      expect(find.text('To Pay'), findsOneWidget);
      expect(find.text('Overdue · Due 30 Nov 2026'), findsOneWidget);
      expect(find.text('Pay Now'), findsOneWidget);

      await tester.tap(find.text('Results').last);
      await tester.pumpAndSettle();
      expect(find.text('View Report Card'), findsOneWidget);
      expect(find.text('Fail'), findsOneWidget);

      await tester.tap(find.text('Attendance').last);
      await tester.pumpAndSettle();
      expect(find.text('67%'), findsOneWidget); // present and late of three marked days
      expect(find.text('This Session'), findsOneWidget);

      await tester.tap(find.text('Notices').last);
      await tester.pumpAndSettle();
      expect(find.text('Show Older Notices'), findsOneWidget);
      await tester.tap(find.text('Inter-house sports on Friday'));
      await tester.pumpAndSettle();
      expect(find.textContaining('Parents are welcome'), findsOneWidget);
    });

    testWidgets('a fee opens its sheet', (tester) async {
      await signIn(tester);
      await tester.tap(find.text('Fees').last);
      await tester.pumpAndSettle();
      await tester.dragUntilVisible(find.text('First Term · Tuition'), find.byType(CustomScrollView).first, const Offset(0, -200));
      await tester.pumpAndSettle();
      await tester.tap(find.text('First Term · Tuition'));
      await tester.pumpAndSettle();
      expect(find.text('Payments'), findsOneWidget);
      expect(find.text('#512/1'), findsOneWidget);
      expect(find.byType(FeesScreen), findsOneWidget);
    });

    testWidgets('the account sheet switches child and shows the ID card', (tester) async {
      final session = await signIn(tester);
      await tester.tap(find.bySemanticsLabel('Account').first);
      await tester.pumpAndSettle();
      expect(find.text('Mrs Ngozi Obi'), findsOneWidget);
      await tester.tap(find.text('Tolu Obi'));
      await tester.pumpAndSettle();
      expect(session.child!.id, 8);
      await tester.tap(find.text('ID Card'));
      await tester.pumpAndSettle();
      expect(find.text('Blood group'.toUpperCase()), findsOneWidget);
    });

    testWidgets('a small phone and large text still fit', (tester) async {
      tester.platformDispatcher.textScaleFactorTestValue = 1.3;
      addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
      await signIn(tester, size: const Size(320, 568));
      for (final tab in ['Fees', 'Results', 'Attendance', 'Notices']) {
        await tester.tap(find.text(tab).last);
        await tester.pumpAndSettle();
      }
    });

    testWidgets('dark mode', (tester) async {
      tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
      addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
      await signIn(tester);
      await tester.tap(find.text('Fees').last);
      await tester.pumpAndSettle();
    });
  });
}
