// Pictures of every screen, with real fonts, to look at the design (not a regression check).
// Run:  SHOTS=1 flutter test test/screens_test.dart --update-goldens   -> test/shots/*.png
@Tags(['shots'])
library;

import 'dart:io';
import 'dart:typed_data';

import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:edusys/main.dart';
import 'package:edusys/session.dart';
import 'package:flutter/services.dart' show FontLoader;
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:edusys/screens/scan_screen.dart';

import 'fixtures.dart';
import 'teacher_test.dart' show teacher, teacherAnswers, types;
import 'higher_test.dart' show student, studentAnswers, lecturer, lecturerAnswers;

final _skip = !Platform.environment.containsKey('SHOTS');

Future<void> _fonts() async {
  final sdk = Platform.environment['FLUTTER_ROOT'] ?? 'C:/Users/Starr/Links/flutter';
  final dir = '$sdk/bin/cache/artifacts/material_fonts';
  for (final family in ['CupertinoSystemText', 'CupertinoSystemDisplay', 'Roboto']) {
    final loader = FontLoader(family);
    for (final f in ['roboto-regular', 'roboto-medium', 'roboto-bold']) {
      loader.addFont(Future.value(ByteData.sublistView(File('$dir/$f.ttf').readAsBytesSync())));
    }
    await loader.load();
  }
  final pub = Platform.environment['PUB_CACHE'] ?? '${Platform.environment['LOCALAPPDATA']}/Pub/Cache';
  final icons = Directory('$pub/hosted/pub.dev').listSync().firstWhere((d) => d.path.contains('cupertino_icons'));
  final loader = FontLoader('packages/cupertino_icons/CupertinoIcons')
    ..addFont(Future.value(ByteData.sublistView(File('${icons.path}/assets/CupertinoIcons.ttf').readAsBytesSync())));
  await loader.load();
}

Future<void> _shot(WidgetTester tester, String name) async {
  await tester.pumpAndSettle();
  await expectLater(find.byType(CupertinoApp), matchesGoldenFile('shots/$name.png'));
}

Future<void> _tab(WidgetTester tester, String label) async {
  await tester.tap(find.text(label).last);
  await tester.pumpAndSettle();
}

void main() {
  setUpAll(() async {
    if (!_skip) await _fonts();
  });

  for (final dark in [false, true]) {
    final mode = dark ? 'dark' : 'light';
    testWidgets('screens $mode', (tester) async {
      if (dark) {
        tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
        addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
      }
      await signIn(tester);
      await _shot(tester, '$mode-1-today');
      await _tab(tester, 'Fees');
      await _shot(tester, '$mode-2-fees');
      await tester.dragUntilVisible(find.text('First Term · Tuition'), find.byType(CustomScrollView).first, const Offset(0, -200));
      await tester.pumpAndSettle();
      await _shot(tester, '$mode-2b-fees-scrolled');
      await tester.tap(find.text('Second Term · Tuition with a rather long name for the row'));
      await _shot(tester, '$mode-3-fee-sheet');
      await tester.tap(find.text('Done'));
      await tester.pumpAndSettle();
      await _tab(tester, 'Results');
      await _shot(tester, '$mode-4-results');
      await _tab(tester, 'Attendance');
      await _shot(tester, '$mode-5-attendance');
      await _tab(tester, 'Notices');
      await _shot(tester, '$mode-6-notices');
      await tester.tap(find.text('Inter-house sports on Friday'));
      await _shot(tester, '$mode-7-notice');
      await tester.tap(find.byType(CupertinoNavigationBarBackButton));
      await tester.pumpAndSettle();
      await tester.tap(find.bySemanticsLabel('Account').first);
      await _shot(tester, '$mode-8-account');
      await tester.tap(find.text('ID Card'));
      await _shot(tester, '$mode-9-idcard');
    }, skip: _skip);
  }

  for (final dark in [false, true]) {
    final mode = dark ? 'dark' : 'light';
    testWidgets('teacher $mode', (tester) async {
      if (dark) {
        tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
        addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
      }
      final s = await signIn(tester, who: teacher, data: teacherAnswers);
      await _shot(tester, '$mode-t1-today');
      await _tab(tester, 'Classes');
      await _shot(tester, '$mode-t2-classes');
      await tester.tap(find.text('JSS 2 A'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Chidi Okafor'));
      await tester.pumpAndSettle();
      await _shot(tester, '$mode-t3-register');
      await tester.tap(find.bySemanticsLabel('More'));
      await _shot(tester, '$mode-t4-register-menu');
      await tester.tap(find.text('Text Parents or Students…'));
      await tester.pumpAndSettle();
      await tester.enterText(
          find.byType(CupertinoTextField), 'Parents of JSS 2 A: the class trip to the museum is on Friday. Please send the consent form.');
      await _shot(tester, '$mode-t5-message');
      await tester.pumpWidget(ChangeNotifierProvider<Session>.value(
        value: s,
        child: CupertinoApp(
          debugShowCheckedModeBanner: false,
          home: ScanScreen(
            types: [
              for (final t in types)
                if (t['qr'] == true) t
            ],
            camera: (context, onCode) => GestureDetector(
              onTap: () => onCode('JA/0042'),
              child: const DecoratedBox(
                decoration: BoxDecoration(
                    gradient:
                        LinearGradient(begin: Alignment.topCenter, end: Alignment.bottomCenter, colors: [Color(0xFF4A5560), Color(0xFF1E2328)])),
              ),
            ),
          ),
        ),
      ));
      await _shot(tester, '$mode-t6-scan');
    }, skip: _skip);
  }

  for (final dark in [false, true]) {
    final mode = dark ? 'dark' : 'light';
    testWidgets('university $mode', (tester) async {
      if (dark) {
        tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
        addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
      }
      await signIn(tester, who: student, data: studentAnswers);
      await _shot(tester, '$mode-u1-today');
      await _tab(tester, 'Courses');
      await _shot(tester, '$mode-u2-courses');
      await tester.tap(find.text('Exams'));
      await _shot(tester, '$mode-u3-exams');
      await tester.tap(find.text('Attendance'));
      await _shot(tester, '$mode-u4-attendance');
      await _tab(tester, 'Results');
      await _shot(tester, '$mode-u5-results');
    }, skip: _skip);

    testWidgets('lecturer $mode', (tester) async {
      if (dark) {
        tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
        addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
      }
      await signIn(tester, who: lecturer, data: lecturerAnswers);
      await _shot(tester, '$mode-l1-today');
      await _tab(tester, 'Courses');
      await _shot(tester, '$mode-l2-courses');
      await tester.tap(find.text('CSC101 · Introduction to Computer Science').last);
      await _shot(tester, '$mode-l3-course');
      await tester.tap(find.bySemanticsLabel('Attendance'));
      await _shot(tester, '$mode-l4-lecture');
    }, skip: _skip);
  }

  testWidgets('first run', (tester) async {
    tester.view.physicalSize = const Size(390, 844) * 3;
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);
    SharedPreferences.setMockInitialValues({});
    final session = Session();
    await tester.pumpWidget(ChangeNotifierProvider<Session>.value(value: session, child: const EdusysApp()));
    await session.load();
    await _shot(tester, 'light-0a-welcome');
    await tester.tap(find.text('Continue'));
    await _shot(tester, 'light-0b-find-school');
  }, skip: _skip);

  testWidgets('sign in', (tester) async {
    tester.view.physicalSize = const Size(390, 844) * 3;
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);
    SharedPreferences.setMockInitialValues({
      'school': '{"name":"Jena Academy","code":"jena","api":"https://jena.edusys.ng/api/v1/",'
          '"website":"https://jena.edusys.ng/","logo":null,"color":"#0a7d4f","kind":"k12","institution_type":"secondary",'
          '"sign_in":{"staff":true,"students":true,"parents":true}}'
    });
    final session = Session();
    await tester.pumpWidget(ChangeNotifierProvider<Session>.value(value: session, child: const EdusysApp()));
    await session.load();
    await _shot(tester, 'light-0c-sign-in');
  }, skip: _skip);
}
