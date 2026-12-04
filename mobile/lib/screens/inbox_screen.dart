import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';

/// The notifications inbox (api/v1/notifications): absent or late, payments, fees due, report cards, notices,
/// teachers' messages, newest first. Tapping one marks it read and opens what it is about.
class InboxScreen extends StatefulWidget {
  const InboxScreen({super.key, required this.onOpen, this.previous = 'Today'});

  /// Opens what a notification is about (its data: kind, notice_id, student_id...).
  final void Function(Map<String, dynamic> data) onOpen;
  final String previous;

  @override
  State<InboxScreen> createState() => _InboxScreenState();
}

class _InboxScreenState extends State<InboxScreen> {
  final Set<int> _read = {};
  final Set<int> _open = {}; // messages shown in full
  final List<Map<String, dynamic>> _older = [];
  bool _moreAfterOlder = true;
  bool _loadingOlder = false;
  bool _allRead = false;

  Future<void> _markRead(List<int> ids, {bool all = false}) async {
    final s = context.read<Session>();
    setState(() {
      _read.addAll(ids);
      if (all) _allRead = true;
    });
    try {
      final d = await s.api!.post('notifications/read', all ? {'all': true} : {'ids': ids}) as Map;
      s.setUnread(toInt(d['unread']));
    } on ApiException {
      // offline: it stays unread on the server and shows read here until the next refresh
    }
  }

  Future<void> _loadOlder(int before) async {
    setState(() => _loadingOlder = true);
    try {
      final d = await context.read<Session>().api!.get('notifications', {'before': '$before'}) as Map;
      setState(() {
        _older.addAll(listOf(d['notifications']));
        _moreAfterOlder = d['more'] == true;
      });
    } on ApiException catch (e) {
      if (mounted) await showNote(context, 'Couldn\'t Load More', e.message);
    }
    if (mounted) setState(() => _loadingOlder = false);
  }

  void _tap(Map<String, dynamic> n) {
    final id = toInt(n['id']);
    HapticFeedback.selectionClick();
    if (n['read'] != true && !_read.contains(id) && !_allRead) _markRead([id]);
    if (n['kind'] == 'message') {
      setState(() => _open.contains(id) ? _open.remove(id) : _open.add(id));
      return;
    }
    final data = Map<String, dynamic>.from(n['data'] is Map ? n['data'] as Map : const {});
    widget.onOpen({...data, 'kind': n['kind'], if (n['student_id'] != null) 'student_id': '${n['student_id']}'});
  }

  @override
  Widget build(BuildContext context) {
    return FetchPage(
      title: 'Notifications',
      path: 'notifications',
      previousPageTitle: widget.previous,
      trailing: CupertinoButton(
        padding: EdgeInsets.zero,
        onPressed: () => _markRead(const [], all: true),
        child: const Text('Read All'),
      ),
      builder: (context, data, reload) {
        final d = Map<String, dynamic>.from(data as Map);
        final list = [...listOf(d['notifications']), ..._older];
        if (list.isEmpty) {
          return const [
            SliverFillRemaining(
              hasScrollBody: false,
              child: Center(
                child: EmptyState(
                  icon: CupertinoIcons.bell,
                  title: 'No Notifications',
                  message: 'Absences, payments, report cards, notices and messages from teachers will show here.',
                ),
              ),
            ),
          ];
        }
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (mounted && !_allRead) context.read<Session>().setUnread(toInt(d['unread']));
        });
        final now = DateTime.now();
        bool sameDay(DateTime a, DateTime b) => a.year == b.year && a.month == b.month && a.day == b.day;
        final today = <Map<String, dynamic>>[], earlier = <Map<String, dynamic>>[];
        for (final n in list) {
          final at = DateTime.tryParse('${n['created_at']}'.replaceFirst(' ', 'T'));
          (at != null && sameDay(at, now) ? today : earlier).add(n);
        }
        final more = _older.isEmpty ? d['more'] == true : _moreAfterOlder;
        return [
          if (today.isNotEmpty) ...[
            const SliverToBoxAdapter(child: SectionHeader('Today')),
            SliverToBoxAdapter(child: Rows(inset: 62, children: [for (final n in today) _row(context, n)])),
          ],
          if (earlier.isNotEmpty) ...[
            const SliverToBoxAdapter(child: SectionHeader('Earlier')),
            SliverToBoxAdapter(child: Rows(inset: 62, children: [for (final n in earlier) _row(context, n)])),
          ],
          if (more)
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.only(top: 12),
                child: _loadingOlder
                    ? const CupertinoActivityIndicator()
                    : CupertinoButton(onPressed: () => _loadOlder(toInt(list.last['id'])), child: const Text('Show Older')),
              ),
            ),
        ];
      },
    );
  }

  Widget _row(BuildContext context, Map<String, dynamic> n) {
    final id = toInt(n['id']);
    final unread = n['read'] != true && !_read.contains(id) && !_allRead;
    final (icon, color) = _look(context, '${n['kind']}');
    final full = _open.contains(id);
    final row = Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Glyph(icon, color: color, size: 32),
        const SizedBox(width: 14),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Expanded(
                child: Text('${n['title']}',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: (unread ? TextStyles.headline : TextStyles.body).copyWith(color: Palette.label(context))),
              ),
              const SizedBox(width: 8),
              Text(_when('${n['created_at']}'), style: TextStyles.footnote.merge(TextStyles.tabular).copyWith(color: Palette.secondary(context))),
              if (unread) ...[
                const SizedBox(width: 6),
                Padding(
                  padding: const EdgeInsets.only(top: 5),
                  child: Container(width: 9, height: 9, decoration: BoxDecoration(color: Palette.accent(context), shape: BoxShape.circle)),
                ),
              ],
            ]),
            if ('${n['body'] ?? ''}'.isNotEmpty) ...[
              const SizedBox(height: 3),
              Text('${n['body']}',
                  maxLines: full ? null : 3,
                  overflow: full ? null : TextOverflow.ellipsis,
                  style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
            ],
          ]),
        ),
      ]),
    );
    return Semantics(
      button: true,
      label: '${unread ? 'Unread. ' : ''}${n['title']}. ${n['body'] ?? ''}',
      excludeSemantics: true,
      child: TapRow(onTap: () => _tap(n), child: row),
    );
  }

  static (IconData, Color) _look(BuildContext context, String kind) => switch (kind) {
        'attendance' => (CupertinoIcons.person_crop_circle_badge_exclam, Palette.red(context)),
        'payment' => (CupertinoIcons.checkmark_seal_fill, Palette.green(context)),
        'fees_due' => (CupertinoIcons.creditcard_fill, Palette.orange(context)),
        'results' => (CupertinoIcons.doc_text_fill, Palette.indigo(context)),
        'message' => (CupertinoIcons.chat_bubble_text_fill, Palette.teal(context)),
        _ => (CupertinoIcons.bell_fill, Palette.blue(context)),
      };

  /// "10:42" today, "Yesterday", "Mon" this week, else "4 Dec".
  static String _when(String at) {
    final t = DateTime.tryParse(at.replaceFirst(' ', 'T'));
    if (t == null) return '';
    final now = DateTime.now();
    final days = DateTime(now.year, now.month, now.day).difference(DateTime(t.year, t.month, t.day)).inDays;
    if (days == 0) return clock(t);
    if (days == 1) return 'Yesterday';
    if (days < 7) return const ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][t.weekday - 1];
    return '${t.day} ${monthNames[t.month - 1].substring(0, 3)}';
  }
}

/// The bell at the top of Today, with the number not read.
class InboxButton extends StatelessWidget {
  const InboxButton({super.key, required this.onPressed});

  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    final n = context.watch<Session>().unread;
    return Semantics(
      button: true,
      label: n > 0 ? 'Notifications, $n unread' : 'Notifications',
      excludeSemantics: true,
      child: CupertinoButton(
        padding: EdgeInsets.zero,
        minimumSize: const Size(44, 44),
        onPressed: onPressed,
        child: Stack(clipBehavior: Clip.none, children: [
          Icon(n > 0 ? CupertinoIcons.bell_fill : CupertinoIcons.bell, size: 25),
          if (n > 0)
            Positioned(
              right: -7,
              top: -5,
              child: Container(
                constraints: const BoxConstraints(minWidth: 18),
                height: 18,
                padding: const EdgeInsets.symmetric(horizontal: 5),
                alignment: Alignment.center,
                decoration: BoxDecoration(color: Palette.red(context), borderRadius: BorderRadius.circular(9)),
                child: Text(n > 99 ? '99+' : '$n',
                    style: const TextStyle(color: CupertinoColors.white, fontSize: 11, fontWeight: FontWeight.w700, fontFeatures: [FontFeature.tabularFigures()])),
              ),
            ),
        ]),
      ),
    );
  }
}
