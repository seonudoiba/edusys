import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';
import '../widgets.dart';

/// The notice board (api/v1/notices), as Mail lists messages: unread marked with a dot, the date at the
/// right, two lines of the message. 20 a page, older ones on request.
class NoticesScreen extends StatelessWidget {
  const NoticesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return FetchPage(
      title: 'Notices',
      path: 'notices',
      trailing: const AccountButton(),
      builder: (context, data, reload) => [
        SliverToBoxAdapter(child: _NoticeList(first: Map<String, dynamic>.from(data as Map))),
      ],
    );
  }
}

class _NoticeList extends StatefulWidget {
  const _NoticeList({required this.first});

  final Map<String, dynamic> first;

  @override
  State<_NoticeList> createState() => _NoticeListState();
}

class _NoticeListState extends State<_NoticeList> {
  final List<Map<String, dynamic>> _later = [];
  int _page = 1;
  bool _more = false;
  bool _busy = false;
  final Set<int> _readHere = {};

  @override
  void initState() {
    super.initState();
    _more = widget.first['more'] == true;
  }

  @override
  void didUpdateWidget(_NoticeList old) {
    super.didUpdateWidget(old);
    if (!identical(old.first, widget.first)) {
      _later.clear();
      _page = 1;
      _more = widget.first['more'] == true;
    }
  }

  Future<void> _loadMore() async {
    setState(() => _busy = true);
    try {
      final d = await context.read<Session>().api!.get('notices', {'page': '${_page + 1}'}) as Map;
      if (!mounted) return;
      setState(() {
        _page++;
        _later.addAll(listOf(d['notices']));
        _more = d['more'] == true;
      });
    } on ApiException catch (e) {
      if (mounted) await showNote(context, 'Couldn\'t load older notices', e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final rows = [...listOf(widget.first['notices']), ..._later];
    if (rows.isEmpty) {
      return const Padding(
        padding: EdgeInsets.only(top: 60),
        child: EmptyState(icon: CupertinoIcons.bell, title: 'No notices', message: 'Notices from the school will appear here.'),
      );
    }
    return Column(children: [
      Rows(inset: 34, children: [
        for (final n in rows)
          NoticeRow(
            notice: {...n, if (_readHere.contains(toInt(n['id']))) 'read': true},
            onTap: () {
              final id = toInt(n['id']);
              setState(() => _readHere.add(id));
              Navigator.of(context).push(CupertinoPageRoute<void>(
                builder: (_) => NoticeScreen(id: id, title: '${n['title']}', previous: 'Notices'),
              ));
            },
          ),
      ]),
      if (_more)
        Padding(
          padding: const EdgeInsets.only(top: 16),
          child: _busy ? const CupertinoActivityIndicator() : CupertinoButton(onPressed: _loadMore, child: const Text('Show Older Notices')),
        ),
    ]);
  }
}

/// A notice in a list: unread dot, title, date at the right, two lines of the message.
class NoticeRow extends StatelessWidget {
  const NoticeRow({super.key, required this.notice, required this.onTap, this.showUnread = true});

  final Map<String, dynamic> notice;
  final VoidCallback onTap;
  final bool showUnread;

  @override
  Widget build(BuildContext context) {
    final unread = showUnread && notice['read'] != true;
    return TapRow(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          SizedBox(
            width: 18,
            child: Padding(
              padding: const EdgeInsets.only(top: 7),
              child: unread
                  ? Container(width: 10, height: 10, decoration: BoxDecoration(color: Palette.accent(context), shape: BoxShape.circle))
                  : const SizedBox.shrink(),
            ),
          ),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(crossAxisAlignment: CrossAxisAlignment.baseline, textBaseline: TextBaseline.alphabetic, children: [
                Expanded(
                  child: Text('${notice['title']}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: (unread ? TextStyles.headline : TextStyles.body).copyWith(color: Palette.label(context))),
                ),
                const SizedBox(width: 8),
                Text(relativeDate(notice['publish_date']), style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
                const SizedBox(width: 4),
                Icon(CupertinoIcons.chevron_right, size: 13, color: Palette.tertiary(context)),
              ]),
              const SizedBox(height: 3),
              Text('${notice['summary'] ?? ''}',
                  maxLines: 2, overflow: TextOverflow.ellipsis, style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
              if (notice['attachment'] != null) ...[
                const SizedBox(height: 5),
                Row(children: [
                  Icon(CupertinoIcons.paperclip, size: 13, color: Palette.secondary(context)),
                  const SizedBox(width: 3),
                  Text('Attachment', style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
                ]),
              ],
            ]),
          ),
        ]),
      ),
    );
  }
}

/// One notice (api/v1/notices/view, which marks it read), set for reading: a measure of about 70
/// characters, generous leading.
class NoticeScreen extends StatelessWidget {
  const NoticeScreen({super.key, required this.id, required this.title, this.previous});

  final int id;
  final String title;
  final String? previous;

  @override
  Widget build(BuildContext context) {
    return FetchPage(
      title: '',
      large: false,
      previousPageTitle: previous,
      path: 'notices/view',
      query: {'id': '$id'},
      builder: (context, data, reload) {
        final d = Map<String, dynamic>.from(data as Map);
        return [
          SliverToBoxAdapter(
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 640),
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(20, 12, 20, 0),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Eyebrow(niceDate(d['publish_date'])),
                    const SizedBox(height: 8),
                    Text('${d['title']}', style: TextStyles.title1.copyWith(color: Palette.label(context))),
                    const SizedBox(height: 18),
                    Container(height: 1 / MediaQuery.devicePixelRatioOf(context), color: Palette.separator(context)),
                    const SizedBox(height: 18),
                    Text('${d['text'] ?? ''}', style: TextStyles.body.copyWith(height: 1.5, color: Palette.label(context))),
                  ]),
                ),
              ),
            ),
          ),
          if (d['attachment'] != null)
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.only(top: 28),
                child: Rows(inset: 60, children: [
                  Row2(
                    title: 'Attachment',
                    subtitle: Uri.tryParse('${d['attachment']}')?.pathSegments.lastOrNull ?? '',
                    leading: Glyph(CupertinoIcons.paperclip, color: Palette.grey(context)),
                    trailing: Icon(CupertinoIcons.arrow_up_right, size: 15, color: Palette.tertiary(context)),
                    chevron: false,
                    onTap: () => openLink(context, '${d['attachment']}'),
                  ),
                ]),
              ),
            ),
        ];
      },
    );
  }
}

/// "Today", "Yesterday", the weekday within a week, else "4 Dec 2026" (as Mail dates messages).
String relativeDate(dynamic v) {
  final d = DateTime.tryParse('${v ?? ''}');
  if (d == null) return '${v ?? ''}';
  final now = DateTime.now();
  final today = DateTime(now.year, now.month, now.day);
  final day = DateTime(d.year, d.month, d.day);
  final diff = today.difference(day).inDays;
  if (diff == 0) return 'Today';
  if (diff == 1) return 'Yesterday';
  if (diff > 1 && diff < 7) return const ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][d.weekday - 1];
  return niceDate(v);
}
