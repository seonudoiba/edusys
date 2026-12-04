import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';
import '../widgets.dart';

/// Attendance (api/v1/attendance?month=): a ring for the share of days attended, the month as a
/// calendar with a dot under each marked day, the session's totals, by the school's own attendance types.
class AttendanceScreen extends StatefulWidget {
  const AttendanceScreen({super.key});

  @override
  State<AttendanceScreen> createState() => _AttendanceScreenState();
}

class _AttendanceScreenState extends State<AttendanceScreen> {
  late DateTime _month;

  @override
  void initState() {
    super.initState();
    final now = DateTime.now();
    _month = DateTime(now.year, now.month);
  }

  void _shift(int by) {
    HapticFeedback.selectionClick();
    setState(() => _month = DateTime(_month.year, _month.month + by));
  }

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    final now = DateTime.now();
    final isThisMonth = _month.year == now.year && _month.month == now.month;
    return FetchPage(
      title: 'Attendance',
      path: 'attendance',
      query: {'month': '${_month.year}-${twoDigits(_month.month)}', ...s.childQuery},
      trailing: const AccountButton(),
      header: [
        SliverToBoxAdapter(
          child: _MonthSwitcher(
            month: _month,
            onPrevious: () => _shift(-1),
            onNext: isThisMonth ? null : () => _shift(1),
          ),
        ),
      ],
      builder: (context, data, reload) {
        final d = Map<String, dynamic>.from(data as Map);
        final days = <int, Map<String, dynamic>>{};
        for (final r in listOf(d['days'])) {
          final dt = DateTime.tryParse('${r['date']}');
          if (dt != null) days[dt.day] = r;
        }
        final monthTotals = listOf(d['month_totals']);
        final sessionTotals = listOf(d['session_totals']);
        final remarks = days.values.where((r) => '${r['remark'] ?? ''}'.isNotEmpty).toList();
        return [
          SliverToBoxAdapter(child: _Summary(totals: monthTotals, marked: days.length)),
          SliverToBoxAdapter(child: _Calendar(month: _month, days: days)),
          const SliverToBoxAdapter(child: SectionHeader('This Session')),
          SliverToBoxAdapter(
            child: Rows(inset: 46, children: [
              for (final t in sessionTotals)
                Row2(
                  title: '${t['type']}',
                  leading: _Dot(color: attendanceColor(context, '${t['key']}', '${t['type']}'), size: 14),
                  trailing: Text('${t['count']}', style: TextStyles.headline.merge(TextStyles.tabular).copyWith(color: Palette.secondary(context))),
                ),
            ]),
          ),
          if (remarks.isNotEmpty) ...[
            const SliverToBoxAdapter(child: SectionHeader('Remarks')),
            SliverToBoxAdapter(
              child: Rows(children: [
                for (final r in remarks) Row2(title: '${r['remark']}', subtitle: '${niceDate(r['date'])} · ${r['type']}', subtitleLines: 1),
              ]),
            ),
          ],
        ];
      },
    );
  }
}

/// The colour of a school's attendance type, by its key or name (P present, A absent, L late, H holiday...).
Color attendanceColor(BuildContext context, String key, String type) {
  final k = key.toUpperCase();
  final t = type.toLowerCase();
  if (k == 'P' || t.contains('present')) return Palette.green(context);
  if (k == 'A' || t.contains('absent')) return Palette.red(context);
  if (k == 'L' || t.contains('late')) return Palette.orange(context);
  if (k == 'H' || t.contains('holiday')) return Palette.teal(context);
  if (k == 'F' || t.contains('half')) return Palette.yellow(context);
  if (t.contains('excuse') || t.contains('leave')) return Palette.purple(context);
  return Palette.indigo(context);
}

/// The symbol of an attendance type.
IconData attendanceIcon(String key, String type) {
  final k = key.toUpperCase();
  final t = type.toLowerCase();
  if (k == 'P' || t.contains('present')) return CupertinoIcons.checkmark_alt;
  if (k == 'A' || t.contains('absent')) return CupertinoIcons.xmark;
  if (k == 'L' || t.contains('late')) return CupertinoIcons.clock_fill;
  if (k == 'H' || t.contains('holiday')) return CupertinoIcons.sun_max_fill;
  return CupertinoIcons.circle_fill;
}

bool _attended(String key, String type) {
  final k = key.toUpperCase();
  final t = type.toLowerCase();
  return k == 'P' || k == 'L' || k == 'F' || t.contains('present') || t.contains('late') || t.contains('half');
}

bool _counts(String key, String type) => !(key.toUpperCase() == 'H' || type.toLowerCase().contains('holiday'));

class _MonthSwitcher extends StatelessWidget {
  const _MonthSwitcher({required this.month, required this.onPrevious, required this.onNext});

  final DateTime month;
  final VoidCallback onPrevious;
  final VoidCallback? onNext;

  @override
  Widget build(BuildContext context) {
    Widget arrow(IconData icon, VoidCallback? onPressed, String label) => Semantics(
          label: label,
          button: true,
          child: CupertinoButton.tinted(
            sizeStyle: CupertinoButtonSize.small,
            padding: EdgeInsets.zero,
            minimumSize: const Size(36, 36),
            borderRadius: BorderRadius.circular(18),
            onPressed: onPressed,
            child: Icon(icon, size: 16),
          ),
        );
    return Padding(
      padding: const EdgeInsets.fromLTRB(Metrics.gutter, 0, Metrics.gutter, 14),
      child: Row(children: [
        arrow(CupertinoIcons.chevron_left, onPrevious, 'Previous month'),
        Expanded(
          child: AnimatedSwitcher(
            duration: const Duration(milliseconds: 200),
            child: Text(
              '${monthNames[month.month - 1]} ${month.year}',
              key: ValueKey(month),
              textAlign: TextAlign.center,
              style: TextStyles.headline.copyWith(color: Palette.label(context)),
            ),
          ),
        ),
        arrow(CupertinoIcons.chevron_right, onNext, 'Next month'),
      ]),
    );
  }
}

class _Summary extends StatelessWidget {
  const _Summary({required this.totals, required this.marked});

  final List<Map<String, dynamic>> totals;
  final int marked;

  @override
  Widget build(BuildContext context) {
    var attended = 0, counted = 0;
    for (final t in totals) {
      final key = '${t['key']}', type = '${t['type']}';
      final n = toInt(t['count']);
      if (_counts(key, type)) counted += n;
      if (_attended(key, type)) attended += n;
    }
    final share = counted == 0 ? 0.0 : attended / counted;
    final shown = totals.where((t) => toInt(t['count']) > 0).toList();
    return Surface(
      padding: const EdgeInsets.all(18),
      child: Row(children: [
        Ring(
          value: share,
          color: counted == 0
              ? Palette.grey(context)
              : (share >= 0.9
                  ? Palette.green(context)
                  : share >= 0.75
                      ? Palette.orange(context)
                      : Palette.red(context)),
          size: 104,
          stroke: 11,
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Text(counted == 0 ? '–' : '${(share * 100).round()}%',
                style: TextStyles.title2.merge(TextStyles.tabular).copyWith(color: Palette.label(context))),
            Text('attended', style: TextStyles.caption2.copyWith(color: Palette.secondary(context))),
          ]),
        ),
        const SizedBox(width: 20),
        Expanded(
          child: marked == 0
              ? Text('Nothing marked this month yet.', style: TextStyles.subheadline.copyWith(color: Palette.secondary(context)))
              : Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  for (final t in shown)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 3),
                      child: Row(children: [
                        _Dot(color: attendanceColor(context, '${t['key']}', '${t['type']}')),
                        const SizedBox(width: 8),
                        Expanded(child: Text('${t['type']}', style: TextStyles.subheadline.copyWith(color: Palette.label(context)))),
                        Text('${t['count']}', style: TextStyles.headline.merge(TextStyles.tabular).copyWith(color: Palette.label(context))),
                      ]),
                    ),
                ]),
        ),
      ]),
    );
  }
}

class _Dot extends StatelessWidget {
  const _Dot({required this.color, this.size = 8});

  final Color color;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(width: size, height: size, decoration: BoxDecoration(color: color, shape: BoxShape.circle));
  }
}

class _Calendar extends StatelessWidget {
  const _Calendar({required this.month, required this.days});

  final DateTime month;
  final Map<int, Map<String, dynamic>> days;

  @override
  Widget build(BuildContext context) {
    final first = DateTime(month.year, month.month, 1);
    final count = DateTime(month.year, month.month + 1, 0).day;
    final lead = first.weekday - 1; // Monday first
    final today = DateTime.now();
    final cells = <Widget>[
      for (var i = 0; i < lead; i++) const SizedBox.shrink(),
      for (var day = 1; day <= count; day++) _cell(context, day, today),
    ];
    final used = <String, Color>{};
    for (final r in days.values) {
      used['${r['type']}'] = attendanceColor(context, '${r['key']}', '${r['type']}');
    }
    return Surface(
      margin: const EdgeInsets.fromLTRB(Metrics.gutter, Metrics.gap, Metrics.gutter, 0),
      padding: const EdgeInsets.fromLTRB(10, 14, 10, 12),
      child: Column(children: [
        Row(children: [
          for (final w in const ['M', 'T', 'W', 'T', 'F', 'S', 'S'])
            Expanded(
                child: Center(child: Text(w, style: TextStyles.caption.copyWith(color: Palette.tertiary(context), fontWeight: FontWeight.w600)))),
        ]),
        const SizedBox(height: 6),
        GridView.count(
          crossAxisCount: 7,
          shrinkWrap: true,
          padding: EdgeInsets.zero,
          physics: const NeverScrollableScrollPhysics(),
          childAspectRatio: 0.92,
          children: cells,
        ),
        if (used.isNotEmpty) ...[
          const SizedBox(height: 8),
          Wrap(spacing: 14, runSpacing: 6, alignment: WrapAlignment.center, children: [
            for (final e in used.entries)
              Row(mainAxisSize: MainAxisSize.min, children: [
                _Dot(color: e.value, size: 7),
                const SizedBox(width: 5),
                Text(e.key, style: TextStyles.caption.copyWith(color: Palette.secondary(context))),
              ]),
          ]),
        ],
      ]),
    );
  }

  Widget _cell(BuildContext context, int day, DateTime today) {
    final r = days[day];
    final date = DateTime(month.year, month.month, day);
    final isToday = today.year == month.year && today.month == month.month && today.day == day;
    final weekend = date.weekday >= 6;
    final future = date.isAfter(today);
    final color = r == null ? null : attendanceColor(context, '${r['key']}', '${r['type']}');
    final numberColor = isToday
        ? CupertinoColors.white
        : (future || (weekend && r == null))
            ? Palette.tertiary(context)
            : Palette.label(context);
    return Semantics(
      label: '$day ${monthNames[month.month - 1]}${r == null ? '' : ', ${r['type']}'}',
      child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
        Container(
          width: 32,
          height: 32,
          alignment: Alignment.center,
          decoration: isToday ? BoxDecoration(color: Palette.accent(context), shape: BoxShape.circle) : null,
          child: Text('$day',
              style:
                  TextStyles.callout.merge(TextStyles.tabular).copyWith(color: numberColor, fontWeight: isToday ? FontWeight.w600 : FontWeight.w400)),
        ),
        const SizedBox(height: 3),
        color == null ? const SizedBox(height: 6) : _Dot(color: color, size: 6),
      ]),
    );
  }
}
