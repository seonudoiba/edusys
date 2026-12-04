import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:provider/provider.dart';

import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';
import '../widgets.dart';
import 'account_sheet.dart';
import 'attendance_screen.dart';
import 'notices_screen.dart';

/// Today (api/v1/me/home). A student or parent: the student, what is owed, today's attendance, the
/// latest notices. Staff: their classes and the latest notices.
class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key, required this.onOpen});

  /// Switches tab by name: fees, results, attendance, notices.
  final void Function(String name) onOpen;

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    return FetchPage(
      title: 'Today',
      path: 'me/home',
      query: s.childQuery,
      trailing: const AccountButton(),
      builder: (context, data, reload) {
        final d = Map<String, dynamic>.from(data as Map);
        return [
          SliverToBoxAdapter(child: _DateLine(date: '${d['date'] ?? ''}')),
          if (s.isStaff) ..._staff(context, s, d) else ..._family(context, s, d),
          SliverToBoxAdapter(child: SectionHeader('Latest Notices', action: 'See All', onAction: () => onOpen('notices'))),
          SliverToBoxAdapter(child: _notices(context, d['notices'])),
        ];
      },
    );
  }

  // ---------------------------------------------------------------- parents and students

  List<Widget> _family(BuildContext context, Session s, Map<String, dynamic> d) {
    final st = d['student'];
    if (st is! Map) {
      return const [
        SliverToBoxAdapter(
          child: EmptyState(
            icon: CupertinoIcons.person_crop_circle_badge_xmark,
            title: 'No student linked',
            message: 'No student is linked to this account for the current session. Ask the school office.',
          ),
        ),
      ];
    }
    final student = Student(Map<String, dynamic>.from(st));
    final symbol = '${d['currency_symbol'] ?? ''}';
    final fees = Map<String, dynamic>.from((d['fees'] as Map?) ?? const {});
    final locked = d['locked'] == true;
    return [
      SliverToBoxAdapter(child: _StudentCard(student: student, switchable: s.isParent && s.children.length > 1)),
      if (locked)
        SliverToBoxAdapter(
          child: Surface(
            margin: const EdgeInsets.fromLTRB(Metrics.gutter, Metrics.gap, Metrics.gutter, 0),
            onTap: () => onOpen('fees'),
            child: Row(children: [
              Glyph(CupertinoIcons.lock_fill, color: Palette.red(context), size: 34),
              const SizedBox(width: 14),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text('Locked until fees are paid', style: TextStyles.headline.copyWith(color: Palette.label(context))),
                  const SizedBox(height: 2),
                  Text('The school has paused results and attendance. Fees stay open.',
                      style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
                ]),
              ),
              Icon(CupertinoIcons.chevron_right, size: 15, color: Palette.tertiary(context)),
            ]),
          ),
        ),
      SliverToBoxAdapter(child: _BalanceCard(fees: fees, symbol: symbol, onDetails: () => onOpen('fees'))),
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(Metrics.gutter, Metrics.gap, Metrics.gutter, 0),
          child: IntrinsicHeight(
            child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Expanded(child: _AttendanceTile(att: d['attendance_today'], onTap: locked ? null : () => onOpen('attendance'))),
              const SizedBox(width: Metrics.gap),
              Expanded(child: _DueTile(fees: fees, onTap: () => onOpen('fees'))),
            ]),
          ),
        ),
      ),
    ];
  }

  // ---------------------------------------------------------------- staff

  List<Widget> _staff(BuildContext context, Session s, Map<String, dynamic> d) {
    final me = s.me ?? const {};
    final classes = listOf(d['class_teacher_of']);
    final line = [me['role'], me['designation']].where((v) => v != null && '$v'.isNotEmpty).join(' · ');
    return [
      SliverToBoxAdapter(
        child: Surface(
          child: Row(children: [
            Avatar(url: me['photo'] as String?, name: '${me['name'] ?? ''}', size: 56),
            const SizedBox(width: 14),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text('${me['name'] ?? ''}', style: TextStyles.title3.copyWith(color: Palette.label(context))),
                if (line.isNotEmpty) Text(line, style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
              ]),
            ),
          ]),
        ),
      ),
      if (classes.isNotEmpty) ...[
        const SliverToBoxAdapter(child: SectionHeader('Your Classes')),
        SliverToBoxAdapter(
          child: Rows(inset: 60, children: [
            for (final c in classes)
              Row2(
                title: '${c['class']} ${c['section']}',
                subtitle: 'Class teacher',
                leading: Glyph(CupertinoIcons.person_2_fill, color: Palette.teal(context)),
              ),
          ]),
        ),
      ],
      SliverToBoxAdapter(
        child: Surface(
          margin: const EdgeInsets.fromLTRB(Metrics.gutter, 20, Metrics.gutter, 0),
          child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Icon(CupertinoIcons.sparkles, color: Palette.accent(context), size: 22),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                s.appRole == 'lecturer'
                    ? 'Your lectures, course lists and lecture attendance are coming to the app. Until then, use the school\'s website.'
                    : 'Taking attendance, scanning ID cards and messaging a class are coming to the app. Until then, use the school\'s website.',
                style: TextStyles.subheadline.copyWith(color: Palette.secondary(context)),
              ),
            ),
          ]),
        ),
      ),
    ];
  }

  Widget _notices(BuildContext context, dynamic list) {
    final rows = listOf(list);
    if (rows.isEmpty) {
      return Surface(
        child: Text('No notices yet.', style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
      );
    }
    return Rows(inset: 34, children: [
      for (final n in rows)
        NoticeRow(
          notice: n,
          showUnread: false,
          onTap: () => Navigator.of(context).push(CupertinoPageRoute<void>(
            builder: (_) => NoticeScreen(id: toInt(n['id']), title: '${n['title']}', previous: 'Today'),
          )),
        ),
    ]);
  }
}

/// "THURSDAY, 4 DECEMBER", under the large title.
class _DateLine extends StatelessWidget {
  const _DateLine({required this.date});

  final String date;

  @override
  Widget build(BuildContext context) {
    final d = DateTime.tryParse(date) ?? DateTime.now();
    const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    return Padding(
      padding: const EdgeInsets.fromLTRB(Metrics.gutter + 4, 0, Metrics.gutter, 14),
      child: Eyebrow('${days[d.weekday - 1]}, ${d.day} ${monthNames[d.month - 1]}'),
    );
  }
}

class _StudentCard extends StatelessWidget {
  const _StudentCard({required this.student, required this.switchable});

  final Student student;
  final bool switchable;

  @override
  Widget build(BuildContext context) {
    return Surface(
      onTap: switchable ? () => showAccountSheet(context) : null,
      child: Row(children: [
        Avatar(url: student.photo, name: student.name, size: 56),
        const SizedBox(width: 14),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(student.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyles.title3.copyWith(color: Palette.label(context))),
            const SizedBox(height: 2),
            Text(
              [student.classSection, student.admissionNo].where((v) => v.isNotEmpty).join(' · '),
              style: TextStyles.subheadline.copyWith(color: Palette.secondary(context)),
            ),
          ]),
        ),
        if (switchable)
          Padding(
            padding: const EdgeInsets.only(left: 8),
            child: Icon(CupertinoIcons.chevron_up_chevron_down, size: 17, color: Palette.tertiary(context)),
          ),
      ]),
    );
  }
}

/// What is owed, large, with Pay: the one action that matters most on this screen.
class _BalanceCard extends StatelessWidget {
  const _BalanceCard({required this.fees, required this.symbol, required this.onDetails});

  final Map<String, dynamic> fees;
  final String symbol;
  final VoidCallback onDetails;

  @override
  Widget build(BuildContext context) {
    final total = toDouble(fees['total']);
    final fine = toDouble(fees['fine']);
    final margin = const EdgeInsets.fromLTRB(Metrics.gutter, Metrics.gap, Metrics.gutter, 0);
    if (total <= 0.004) {
      return Surface(
        margin: margin,
        onTap: onDetails,
        child: Row(children: [
          Icon(CupertinoIcons.checkmark_seal_fill, size: 40, color: Palette.green(context)),
          const SizedBox(width: 14),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('All paid up', style: TextStyles.title3.copyWith(color: Palette.label(context))),
              Text('Nothing is owed right now.', style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
            ]),
          ),
          Icon(CupertinoIcons.chevron_right, size: 15, color: Palette.tertiary(context)),
        ]),
      );
    }
    return Surface(
      margin: margin,
      padding: const EdgeInsets.fromLTRB(20, 18, 20, 18),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        const Eyebrow('Balance due'),
        const SizedBox(height: 8),
        Amount(value: total, symbol: symbol),
        const SizedBox(height: 6),
        Text(
          [
            '${toInt(fees['items'])} ${toInt(fees['items']) == 1 ? 'fee' : 'fees'} open',
            if (fine > 0) 'includes ${money(fine, symbol)} fine',
          ].join(' · '),
          style: TextStyles.subheadline.copyWith(color: Palette.secondary(context)),
        ),
        const SizedBox(height: 18),
        Row(children: [
          Expanded(child: WideButton(label: 'Pay', icon: CupertinoIcons.creditcard_fill, onPressed: () => openPortal(context, 'fees'))),
          const SizedBox(width: 10),
          Expanded(child: WideButton(label: 'Details', filled: false, onPressed: onDetails)),
        ]),
      ]),
    );
  }
}

/// A large sum with its currency symbol set smaller, as Wallet shows a balance.
class Amount extends StatelessWidget {
  const Amount({super.key, required this.value, required this.symbol, this.style = TextStyles.figure, this.color});

  final double value;
  final String symbol;
  final TextStyle style;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    final c = color ?? Palette.label(context);
    final text = money(value);
    final dot = text.lastIndexOf('.');
    final whole = dot < 0 ? text : text.substring(0, dot);
    final cents = dot < 0 ? '' : text.substring(dot);
    final small = style.copyWith(fontSize: (style.fontSize ?? 40) * 0.55, color: c.withValues(alpha: 0.55));
    return Text.rich(
      TextSpan(children: [
        if (symbol.isNotEmpty) TextSpan(text: symbol, style: style.copyWith(fontSize: (style.fontSize ?? 40) * 0.6, color: c)),
        TextSpan(text: whole, style: style.copyWith(color: c)),
        if (cents != '.00') TextSpan(text: cents, style: small),
      ]),
    );
  }
}

class _AttendanceTile extends StatelessWidget {
  const _AttendanceTile({required this.att, this.onTap});

  final dynamic att;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final a = att is Map ? Map<String, dynamic>.from(att as Map) : null;
    final type = a == null ? '' : '${a['type']}';
    final color = a == null ? Palette.grey(context) : attendanceColor(context, '', type);
    final icon = a == null ? CupertinoIcons.minus : attendanceIcon('', type);
    return _Tile(
      glyph: Glyph(icon, color: color, size: 28),
      label: 'Attendance',
      value: a == null ? 'Not taken' : type,
      note: a == null ? 'Today' : ('${a['remark'] ?? ''}'.isNotEmpty ? '${a['remark']}' : 'Today'),
      onTap: onTap,
    );
  }
}

class _DueTile extends StatelessWidget {
  const _DueTile({required this.fees, required this.onTap});

  final Map<String, dynamic> fees;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final next = DateTime.tryParse('${fees['next_due'] ?? ''}');
    final owing = toDouble(fees['total']) > 0.004;
    final overdue = next != null && owing && next.isBefore(DateTime.now().subtract(const Duration(days: 1)));
    return _Tile(
      glyph: Glyph(CupertinoIcons.calendar, color: overdue ? Palette.red(context) : Palette.orange(context), size: 28),
      label: 'Next due',
      value: !owing || next == null ? 'Nothing due' : '${next.day} ${monthNames[next.month - 1].substring(0, 3)}',
      note: overdue ? 'Overdue' : (!owing || next == null ? 'All clear' : '${next.year}'),
      noteColor: overdue ? Palette.red(context) : null,
      onTap: onTap,
    );
  }
}

class _Tile extends StatelessWidget {
  const _Tile({required this.glyph, required this.label, required this.value, required this.note, this.noteColor, this.onTap});

  final Widget glyph;
  final String label;
  final String value;
  final String note;
  final Color? noteColor;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Surface(
      margin: EdgeInsets.zero,
      padding: const EdgeInsets.all(14),
      onTap: onTap,
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          glyph,
          const Spacer(),
          if (onTap != null) Icon(CupertinoIcons.chevron_right, size: 13, color: Palette.tertiary(context)),
        ]),
        const SizedBox(height: 12),
        Eyebrow(label),
        const SizedBox(height: 3),
        Text(value, maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyles.title3.copyWith(color: Palette.label(context))),
        const SizedBox(height: 1),
        Text(note, maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyles.footnote.copyWith(color: noteColor ?? Palette.secondary(context))),
      ]),
    );
  }
}
