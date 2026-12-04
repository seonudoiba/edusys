import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../session.dart';
import '../ui/theme.dart';
import 'attendance_screen.dart';
import 'fees_screen.dart';
import 'home_screen.dart';
import 'notices_screen.dart';
import 'results_screen.dart';

/// The signed-in app: an iOS tab bar, each tab with its own navigation stack.
///   parents and students: Today, Fees, Results, Attendance, Notices
///   staff: Today, Notices (teacher and lecturer screens come in phases 4 and 6)
/// The account (switch child, ID card, sign out) is the avatar at the top right of every tab.
class Shell extends StatefulWidget {
  const Shell({super.key});

  @override
  State<Shell> createState() => _ShellState();
}

class _ShellState extends State<Shell> {
  final _tabs = CupertinoTabController();

  @override
  void dispose() {
    _tabs.dispose();
    super.dispose();
  }

  void _open(String name) {
    final staff = context.read<Session>().isStaff;
    final order = staff ? const ['today', 'notices'] : const ['today', 'fees', 'results', 'attendance', 'notices'];
    final i = order.indexOf(name);
    if (i >= 0) _tabs.index = i;
  }

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    final items = <(String, IconData, IconData, WidgetBuilder)>[
      ('Today', CupertinoIcons.sun_max, CupertinoIcons.sun_max_fill, (_) => HomeScreen(onOpen: _open)),
      if (!s.isStaff) ...[
        ('Fees', CupertinoIcons.creditcard, CupertinoIcons.creditcard_fill, (_) => const FeesScreen()),
        ('Results', CupertinoIcons.doc_text, CupertinoIcons.doc_text_fill, (_) => const ResultsScreen()),
        ('Attendance', CupertinoIcons.calendar, CupertinoIcons.calendar_today, (_) => const AttendanceScreen()),
      ],
      ('Notices', CupertinoIcons.bell, CupertinoIcons.bell_fill, (_) => const NoticesScreen()),
    ];
    return CupertinoTabScaffold(
      controller: _tabs,
      backgroundColor: Palette.background(context),
      tabBar: CupertinoTabBar(
        activeColor: Palette.accent(context),
        inactiveColor: Palette.grey(context),
        backgroundColor: Palette.of(context, CupertinoColors.systemBackground).withValues(alpha: 0.88),
        onTap: (_) => HapticFeedback.selectionClick(),
        items: [
          for (final t in items) BottomNavigationBarItem(icon: Icon(t.$2), activeIcon: Icon(t.$3), label: t.$1),
        ],
      ),
      tabBuilder: (context, i) => CupertinoTabView(builder: items[i].$4),
    );
  }
}
