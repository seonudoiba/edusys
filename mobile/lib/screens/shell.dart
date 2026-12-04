import 'dart:async';

import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../models.dart';
import '../push.dart';
import '../session.dart';
import '../ui/theme.dart';
import 'attendance_screen.dart';
import 'campus_screen.dart';
import 'classes_screen.dart';
import 'fees_screen.dart';
import 'home_screen.dart';
import 'inbox_screen.dart';
import 'lecturer_screens.dart';
import 'notices_screen.dart';
import 'results_screen.dart';

/// The signed-in app: an iOS tab bar, each tab with its own navigation stack.
///   parents and students: Today, Fees, Results, Attendance, Notices
///   staff at a primary or secondary school: Today, Classes, Notices
///   students and parents at a higher institution: Today, Courses, Results, Fees, Notices
///   staff at a higher institution: Today, Courses, Notices
/// The account (switch child, ID card, sign out) is the avatar at the top right of every tab.
class Shell extends StatefulWidget {
  const Shell({super.key});

  @override
  State<Shell> createState() => _ShellState();
}

class _ShellState extends State<Shell> with WidgetsBindingObserver {
  final _tabs = CupertinoTabController();
  final List<StreamSubscription<dynamic>> _subs = [];
  OverlayEntry? _banner;
  Timer? _bannerTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _teacherStart();
      Push.register(context.read<Session>());
    });
    _subs.add(Push.opened.stream.listen(_openNotification));
    _subs.add(Push.arrived.stream.listen((m) {
      if (!mounted) return;
      final s = context.read<Session>();
      s.setUnread(s.unread + 1);
      _showBanner(m.title, m.body, m.data);
    }));
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    for (final sub in _subs) {
      sub.cancel();
    }
    _bannerTimer?.cancel();
    _banner?.remove();
    _tabs.dispose();
    super.dispose();
  }

  /// Opens what a notification is about: the child's attendance, fees or results, a notice, or the inbox.
  Future<void> _openNotification(Map<String, dynamic> data) async {
    if (!mounted) return;
    final s = context.read<Session>();
    if (!s.signedIn) return;
    final id = int.tryParse('${data['id'] ?? ''}');
    if (id != null && id > 0) {
      s.api!.post('notifications/read', {'ids': [id]}).then((d) => s.setUnread(toInt((d as Map)['unread']))).catchError((_) => null);
    }
    final student = int.tryParse('${data['student_id'] ?? ''}') ?? 0;
    if (s.isParent && student > 0 && s.children.any((c) => c.id == student) && s.child?.id != student) {
      await s.chooseChild(student);
    }
    if (!mounted) return;
    final root = Navigator.of(context, rootNavigator: true);
    root.popUntil((r) => r.isFirst);
    switch ('${data['kind']}') {
      case 'attendance':
        _open(s.isStaff ? 'today' : (s.isHigher ? 'courses' : 'attendance'));
      case 'payment' || 'fees_due':
        _open('fees');
      case 'results':
        _open('results');
      case 'notice' when int.tryParse('${data['notice_id']}') != null:
        _open('notices');
        root.push(CupertinoPageRoute<void>(
          builder: (_) => NoticeScreen(id: int.parse('${data['notice_id']}'), title: 'Notice', previous: 'Back'),
        ));
      default:
        _open('today');
        root.push(CupertinoPageRoute<void>(builder: (_) => InboxScreen(onOpen: _openNotification, previous: 'Back')));
    }
  }

  /// A notification that came while the app was open: a banner at the top, as iOS shows them.
  void _showBanner(String title, String body, Map<String, dynamic> data) {
    if (title.isEmpty && body.isEmpty) return;
    _bannerTimer?.cancel();
    _banner?.remove();
    final overlay = Overlay.of(context, rootOverlay: true);
    _banner = OverlayEntry(
      builder: (context) => _Banner(
        title: title,
        body: body,
        onTap: () {
          _hideBanner();
          _openNotification(data);
        },
        onDismiss: _hideBanner,
      ),
    );
    overlay.insert(_banner!);
    HapticFeedback.lightImpact();
    _bannerTimer = Timer(const Duration(seconds: 5), _hideBanner);
  }

  void _hideBanner() {
    _bannerTimer?.cancel();
    _banner?.remove();
    _banner = null;
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && mounted) _teacherStart();
  }

  /// A teacher: send attendance saved offline, and learn what they may do (save, scan, message) for the
  /// screens that ask (api/v1/classes, kept with the other answers).
  Future<void> _teacherStart() async {
    final s = context.read<Session>();
    if (!s.isTeacher && !s.isLecturer) return;
    await s.sendPending();
    try {
      if (s.isLecturer) {
        await s.remember('lectures', await s.api!.get('lectures'));
      } else {
        await s.remember('classes', await s.api!.get('classes'));
      }
    } catch (_) {}
  }

  /// The tabs' names in order, for this person.
  List<String> _order(Session s) => s.isTeacher
      ? const ['today', 'classes', 'notices']
      : s.isLecturer
          ? const ['today', 'courses', 'notices']
          : s.isStaff
              ? const ['today', 'notices']
              : s.isHigher
                  ? const ['today', 'courses', 'results', 'fees', 'notices']
                  : const ['today', 'fees', 'results', 'attendance', 'notices'];

  void _open(String name) {
    final i = _order(context.read<Session>()).indexOf(name);
    if (i >= 0) _tabs.index = i;
  }

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    final all = <String, (String, IconData, IconData, WidgetBuilder)>{
      'today': ('Today', CupertinoIcons.sun_max, CupertinoIcons.sun_max_fill, (_) => HomeScreen(onOpen: _open, onNotification: _openNotification)),
      'fees': ('Fees', CupertinoIcons.creditcard, CupertinoIcons.creditcard_fill, (_) => const FeesScreen()),
      'results': ('Results', CupertinoIcons.doc_text, CupertinoIcons.doc_text_fill, (_) => const ResultsScreen()),
      'attendance': ('Attendance', CupertinoIcons.calendar, CupertinoIcons.calendar_today, (_) => const AttendanceScreen()),
      'classes': ('Classes', CupertinoIcons.person_3, CupertinoIcons.person_3_fill, (_) => const ClassesScreen()),
      'courses': (
        'Courses',
        CupertinoIcons.book,
        CupertinoIcons.book_fill,
        (_) => s.isLecturer ? const LecturerCoursesScreen() : const CampusScreen(),
      ),
      'notices': ('Notices', CupertinoIcons.bell, CupertinoIcons.bell_fill, (_) => const NoticesScreen()),
    };
    final items = [for (final k in _order(s)) all[k]!];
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

class _Banner extends StatelessWidget {
  const _Banner({required this.title, required this.body, required this.onTap, required this.onDismiss});

  final String title;
  final String body;
  final VoidCallback onTap;
  final VoidCallback onDismiss;

  @override
  Widget build(BuildContext context) {
    final top = MediaQuery.paddingOf(context).top;
    return Positioned(
      top: top + 6,
      left: 10,
      right: 10,
      child: TweenAnimationBuilder<double>(
        tween: Tween(begin: -1, end: 0),
        duration: const Duration(milliseconds: 280),
        curve: Curves.easeOutCubic,
        builder: (context, v, child) => Transform.translate(offset: Offset(0, v * 120), child: child),
        child: GestureDetector(
          onTap: onTap,
          onVerticalDragEnd: (d) => (d.primaryVelocity ?? 0) < 0 ? onDismiss() : null,
          child: Semantics(
            liveRegion: true,
            button: true,
            label: '$title. $body',
            excludeSemantics: true,
            child: Container(
              padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
              decoration: BoxDecoration(
                color: Palette.of(context, CupertinoColors.secondarySystemBackground).withValues(alpha: 0.97),
                borderRadius: BorderRadius.circular(22),
                boxShadow: const [BoxShadow(color: Color(0x33000000), blurRadius: 24, offset: Offset(0, 8))],
              ),
              child: Row(children: [
                Glyph(CupertinoIcons.book_fill, color: Palette.accent(context), size: 36),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisSize: MainAxisSize.min, children: [
                    Text(title, maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyles.headline.copyWith(color: Palette.label(context))),
                    if (body.isNotEmpty)
                      Text(body, maxLines: 2, overflow: TextOverflow.ellipsis, style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
                  ]),
                ),
              ]),
            ),
          ),
        ),
      ),
    );
  }
}
