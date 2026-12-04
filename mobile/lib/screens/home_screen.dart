import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:provider/provider.dart';

import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';
import '../widgets.dart';
import 'account_sheet.dart';
import 'attendance_screen.dart';
import 'campus_screen.dart';
import 'inbox_screen.dart';
import 'lecturer_screens.dart';
import 'notices_screen.dart';
import 'register_screen.dart';
import 'scan_screen.dart';
import 'teacher_parts.dart';

/// Today (api/v1/me/home). A student or parent: the student, what is owed, today's attendance, the
/// latest notices. Staff: their classes and the latest notices.
class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key, required this.onOpen, required this.onNotification});

  /// Switches tab by name: fees, results, attendance, courses, classes, notices.
  final void Function(String name) onOpen;

  /// Opens what a notification is about (Shell).
  final void Function(Map<String, dynamic> data) onNotification;

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    return FetchPage(
      title: 'Today',
      path: 'me/home',
      query: s.childQuery,
      trailing: Row(mainAxisSize: MainAxisSize.min, children: [
        InboxButton(
          onPressed: () => Navigator.of(context).push(CupertinoPageRoute<void>(builder: (_) => InboxScreen(onOpen: onNotification))),
        ),
        const SizedBox(width: 4),
        const AccountButton(),
      ]),
      builder: (context, data, reload) {
        final d = Map<String, dynamic>.from(data as Map);
        if (d.containsKey('unread_notifications')) {
          WidgetsBinding.instance.addPostFrameCallback((_) => s.setUnread(toInt(d['unread_notifications'])));
        }
        return [
          SliverToBoxAdapter(child: _DateLine(date: '${d['date'] ?? ''}')),
          if (s.isStaff) ..._staff(context, s, d, reload) else ..._family(context, s, d),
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
      if (d['campus'] is Map) ..._campus(context, Map<String, dynamic>.from(d['campus'] as Map), fees)
      else SliverToBoxAdapter(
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

  // ---------------------------------------------------------------- a student at a higher institution

  List<Widget> _campus(BuildContext context, Map<String, dynamic> c, Map<String, dynamic> fees) {
    final lectures = listOf(c['lectures_today']);
    final reg = c['registration'] is Map ? Map<String, dynamic>.from(c['registration'] as Map) : null;
    final below = [for (final v in (c['below_minimum'] as List?) ?? const []) '$v'];
    final status = '${reg?['status'] ?? ''}';
    final exam = c['next_exam'] is Map ? c['next_exam'] as Map : null;
    final examDate = DateTime.tryParse('${exam?['date'] ?? ''}');
    return [
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(Metrics.gutter, Metrics.gap, Metrics.gutter, 0),
          child: IntrinsicHeight(
            child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Expanded(
                child: _Tile(
                  glyph: Glyph(CupertinoIcons.pencil_outline, color: Palette.red(context), size: 28),
                  label: 'Next exam',
                  value: exam == null ? 'None yet' : '${exam['code']}',
                  note: exam == null || examDate == null
                      ? 'Timetable to come'
                      : '${examDate.day} ${monthNames[examDate.month - 1].substring(0, 3)} · ${exam['start']}${exam['seat'] != null ? ' · Seat ${exam['seat']}' : ''}',
                  onTap: () => onOpen('courses'),
                ),
              ),
              const SizedBox(width: Metrics.gap),
              Expanded(child: _DueTile(fees: fees, onTap: () => onOpen('fees'))),
            ]),
          ),
        ),
      ),
      if (below.isNotEmpty)
        SliverToBoxAdapter(
          child: Surface(
            margin: const EdgeInsets.fromLTRB(Metrics.gutter, Metrics.gap, Metrics.gutter, 0),
            onTap: () => onOpen('courses'),
            child: Row(children: [
              Glyph(CupertinoIcons.exclamationmark_triangle_fill, color: Palette.orange(context), size: 30),
              const SizedBox(width: 14),
              Expanded(
                child: Text(
                  'Attendance below ${toDouble(c['min_percent']).round()}% in ${below.join(', ')}: you may not sit the exam.',
                  style: TextStyles.subheadline.copyWith(color: Palette.label(context)),
                ),
              ),
            ]),
          ),
        ),
      if (reg != null && status != 'approved')
        SliverToBoxAdapter(child: RegistrationCard(reg: reg, margin: const EdgeInsets.fromLTRB(Metrics.gutter, Metrics.gap, Metrics.gutter, 0))),
      SliverToBoxAdapter(child: SectionHeader('Lectures Today', action: 'Timetable', onAction: () => onOpen('courses'))),
      SliverToBoxAdapter(
        child: lectures.isEmpty
            ? Surface(child: Text('No lectures today.', style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))))
            : Rows(inset: 82, children: [for (final l in lectures) LectureSlotRow(l: l, live: true)]),
      ),
    ];
  }

  // ---------------------------------------------------------------- staff

  List<Widget> _staff(BuildContext context, Session s, Map<String, dynamic> d, Future<void> Function() reload) {
    final me = s.me ?? const {};
    final line = [me['role'], me['designation']].where((v) => v != null && '$v'.isNotEmpty).join(' · ');
    final periods = listOf(d['periods']);
    final mine = listOf(d['my_classes']);
    final known = s.cached('classes')?.data;
    final canScan = s.isTeacher && known is Map && known['can'] is Map && (known['can'] as Map)['scan'] == true;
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
      if (s.isLecturer) ...[
        if (listOf(d['lectures_today']).isNotEmpty) ...[
          const SliverToBoxAdapter(child: SectionHeader('Lectures Today')),
          SliverToBoxAdapter(
            child: Rows(inset: 82, children: [for (final l in listOf(d['lectures_today'])) LecturerSlotRow(l: l, onSaved: reload)]),
          ),
        ],
        if (listOf(d['my_courses']).isNotEmpty) ...[
          SliverToBoxAdapter(child: SectionHeader('My Courses', action: 'All', onAction: () => onOpen('courses'))),
          SliverToBoxAdapter(
            child: Rows(inset: 60, children: [for (final c in listOf(d['my_courses'])) LecturerCourseRow(c: c, onChanged: reload)]),
          ),
        ],
      ],
      if (periods.isNotEmpty) ...[
        SliverToBoxAdapter(child: SectionHeader(periods.length == 1 ? 'Your Period Today' : 'Your ${periods.length} Periods Today')),
        SliverToBoxAdapter(
          child: Rows(inset: 82, children: [
            for (final p in periods) _PeriodRow(p: p, canOpen: mine.isNotEmpty, onSaved: reload),
          ]),
        ),
      ],
      if (mine.isNotEmpty) ...[
        SliverToBoxAdapter(child: SectionHeader('Attendance', action: 'All Classes', onAction: () => onOpen('classes'))),
        SliverToBoxAdapter(
          child: Rows(inset: 60, children: [for (final c in mine) ClassRow(c: c, previous: 'Today', onSaved: reload)]),
        ),
      ] else if (s.isTeacher)
        SliverToBoxAdapter(
          child: Surface(
            margin: const EdgeInsets.fromLTRB(Metrics.gutter, 20, Metrics.gutter, 0),
            onTap: () => onOpen('classes'),
            child: Row(children: [
              Glyph(CupertinoIcons.person_3_fill, color: Palette.teal(context), size: 34),
              const SizedBox(width: 14),
              Expanded(child: Text('Classes and Attendance', style: TextStyles.body.copyWith(color: Palette.label(context)))),
              Icon(CupertinoIcons.chevron_right, size: 15, color: Palette.tertiary(context)),
            ]),
          ),
        ),
      if (canScan)
        SliverToBoxAdapter(
          child: Surface(
            margin: const EdgeInsets.fromLTRB(Metrics.gutter, Metrics.gap, Metrics.gutter, 0),
            onTap: () => Navigator.of(context, rootNavigator: true).push(CupertinoPageRoute<void>(
              fullscreenDialog: true,
              builder: (_) => ScanScreen(types: listOf(known['qr_types'])),
            )),
            child: Row(children: [
              Glyph(CupertinoIcons.qrcode_viewfinder, color: Palette.indigo(context), size: 34),
              const SizedBox(width: 14),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text('Scan ID Cards', style: TextStyles.body.copyWith(color: Palette.label(context))),
                  Text('Mark students present at the gate or the door', style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
                ]),
              ),
              Icon(CupertinoIcons.chevron_right, size: 15, color: Palette.tertiary(context)),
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

/// A period of the teacher's day: the time, the subject, the class and room; "Now" while it runs.
class _PeriodRow extends StatelessWidget {
  const _PeriodRow({required this.p, required this.canOpen, required this.onSaved});

  final Map<String, dynamic> p;
  final bool canOpen;
  final Future<void> Function() onSaved;

  static int _minutes(String hhmm) {
    final parts = hhmm.split(':');
    return parts.length == 2 ? (int.tryParse(parts[0]) ?? 0) * 60 + (int.tryParse(parts[1]) ?? 0) : 0;
  }

  @override
  Widget build(BuildContext context) {
    final now = DateTime.now();
    final m = now.hour * 60 + now.minute;
    final from = _minutes('${p['time_from']}'), to = _minutes('${p['time_to']}');
    final running = m >= from && m < to;
    final over = m >= to && to > 0;
    final subject = '${p['subject'] ?? ''}'.isEmpty ? 'Period' : '${p['subject']}';
    final room = '${p['room'] ?? ''}'.trim();
    // "Room 12", but "Lab 2" and "Hall B" as they are
    final where = [classLabel(p), if (room.isNotEmpty) RegExp(r'^\d').hasMatch(room) ? 'Room $room' : room].join(' · ');
    final time = SizedBox(
      width: 52,
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text('${p['time_from']}',
            style: TextStyles.subheadline.merge(TextStyles.tabular).copyWith(
                  fontWeight: FontWeight.w600,
                  color: running ? Palette.accent(context) : (over ? Palette.secondary(context) : Palette.label(context)),
                )),
        Text('${p['time_to']}', style: TextStyles.footnote.merge(TextStyles.tabular).copyWith(color: Palette.secondary(context))),
      ]),
    );
    return Row2(
      title: subject,
      titleStyle: over ? TextStyles.body.copyWith(color: Palette.secondary(context)) : null,
      subtitle: where,
      leading: Row(mainAxisSize: MainAxisSize.min, children: [
        time,
        Container(
            width: 3,
            height: 34,
            decoration: BoxDecoration(
              color: running ? Palette.accent(context) : Palette.of(context, CupertinoColors.systemFill),
              borderRadius: BorderRadius.circular(2),
            )),
      ]),
      trailing: running ? Pill('Now', color: Palette.accent(context)) : null,
      onTap: canOpen
          ? () async {
              final saved = await Navigator.of(context).push<bool>(CupertinoPageRoute(
                builder: (_) => RegisterScreen(classInfo: Map<String, dynamic>.from(p), previous: 'Today'),
              ));
              if (saved == true) await onSaved();
            }
          : null,
    );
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
