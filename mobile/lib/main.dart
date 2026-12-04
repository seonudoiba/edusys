import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:provider/provider.dart';

import 'screens/school_screen.dart';
import 'screens/shell.dart';
import 'screens/signin_screen.dart';
import 'session.dart';
import 'ui/theme.dart';

/// EduSYS: one app for every school on edusys.ng (MOBILE_APP_PLAN.md), drawn after Apple's Human
/// Interface Guidelines: system colours in light and dark, the iOS type scale, the school's colour as the tint.
/// Welcome -> Find Your School -> Sign In -> the tabs for who signed in.
void main() {
  WidgetsFlutterBinding.ensureInitialized();
  final session = Session()..load();
  runApp(ChangeNotifierProvider<Session>.value(value: session, child: const EdusysApp()));
}

class EdusysApp extends StatelessWidget {
  const EdusysApp({super.key});

  static const _edusysBlue = Color(0xFF1E4F8C);
  static final navigatorKey = GlobalKey<NavigatorState>();

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    final accent = accentFrom(s.school?.seed ?? _edusysBlue);
    final Widget home;
    if (!s.ready) {
      home = const CupertinoPageScaffold(child: Center(child: CupertinoActivityIndicator(radius: 14)));
    } else if (s.school == null) {
      home = const SchoolScreen();
    } else if (!s.signedIn) {
      home = const SigninScreen();
    } else {
      // a new key per person: nothing of the last person's screens is kept
      home = Shell(key: ValueKey(s.cacheScope));
    }
    if (s.ready && !s.signedIn) {
      // a school chosen from a page on top, or signed out from a sheet (or by the server): back to the first page
      WidgetsBinding.instance.addPostFrameCallback((_) => navigatorKey.currentState?.popUntil((r) => r.isFirst));
    }
    return CupertinoApp(
      title: 'EduSYS',
      navigatorKey: navigatorKey,
      debugShowCheckedModeBanner: false,
      theme: CupertinoThemeData(
        primaryColor: accent,
        scaffoldBackgroundColor: CupertinoColors.systemGroupedBackground,
        barBackgroundColor: CupertinoColors.systemGroupedBackground,
      ),
      home: home,
    );
  }
}
