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

import 'fixtures.dart';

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
