import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:provider/provider.dart';

import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';
import '../widgets.dart';

/// A student's semester at a higher institution (api/v1/semester): course registration, the week's lectures,
/// exams with venue and seat, and attendance in each course against the minimum for the exam.
class CampusScreen extends StatefulWidget {
  const CampusScreen({super.key});

  @override
  State<CampusScreen> createState() => _CampusScreenState();
}

class _CampusScreenState extends State<CampusScreen> {
  String _view = 'week';

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    return FetchPage(
      title: 'Courses',
      path: 'semester',
      query: s.childQuery,
      trailing: const AccountButton(),
      builder: (context, data, reload) {
        final d = Map<String, dynamic>.from(data as Map);
        final sem = d['semester'];
        if (sem is! Map) {
          return const [
            SliverFillRemaining(
              hasScrollBody: false,
              child: Center(
                child: EmptyState(
                  icon: CupertinoIcons.calendar,
                  title: 'No Semester Yet',
                  message: 'Your courses, lectures and exams show here once the school opens the semester.',
                ),
              ),
            ),
          ];
        }
        final min = toDouble(d['min_percent']);
        return [
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(Metrics.gutter + 4, 0, Metrics.gutter, 12),
              child: Eyebrow('${sem['name']} · ${sem['session']}'),
            ),
          ),
          if (d['registration'] is Map) SliverToBoxAdapter(child: RegistrationCard(reg: Map<String, dynamic>.from(d['registration'] as Map))),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(Metrics.gutter, 20, Metrics.gutter, 0),
              child: SizedBox(
                width: double.infinity,
                child: CupertinoSlidingSegmentedControl<String>(
                  groupValue: _view,
                  onValueChanged: (v) => setState(() => _view = v ?? _view),
                  children: const {
                    'week': Padding(padding: EdgeInsets.symmetric(vertical: 6), child: Text('Timetable')),
                    'exams': Padding(padding: EdgeInsets.symmetric(vertical: 6), child: Text('Exams')),
                    'attendance': Padding(padding: EdgeInsets.symmetric(vertical: 6), child: Text('Attendance')),
                  },
                ),
              ),
            ),
          ),
          ...switch (_view) {
            'exams' => _exams(context, listOf(d['exams'])),
            'attendance' => _attendance(context, listOf(d['courses']), min),
            _ => _week(context, listOf(d['week'])),
          },
        ];
      },
    );
  }

  List<Widget> _week(BuildContext context, List<Map<String, dynamic>> week) {
    if (week.isEmpty) {
      return [
        const SliverToBoxAdapter(
          child: EmptyState(
            icon: CupertinoIcons.clock,
            title: 'No Lectures Yet',
            message: 'Lectures of the courses you registered show here once the timetable is out.',
          ),
        ),
      ];
    }
    // today first, then the rest of the week in order
    final today = DateTime.now().weekday;
    final days = week.map((l) => toInt(l['day'])).toSet().toList()..sort((a, b) => ((a - today + 7) % 7).compareTo((b - today + 7) % 7));
    return [
      for (final day in days) ...[
        SliverToBoxAdapter(child: SectionHeader(day == today ? 'Today' : (day == today % 7 + 1 ? 'Tomorrow' : dayNames[day - 1]))),
        SliverToBoxAdapter(
          child: Rows(inset: 82, children: [for (final l in week.where((l) => toInt(l['day']) == day)) LectureSlotRow(l: l, live: day == today)]),
        ),
      ],
    ];
  }

  List<Widget> _exams(BuildContext context, List<Map<String, dynamic>> exams) {
    if (exams.isEmpty) {
      return [
        const SliverToBoxAdapter(
          child: EmptyState(icon: CupertinoIcons.pencil_outline, title: 'No Exams Yet', message: 'The exam timetable shows here with your venue and seat.'),
        ),
      ];
    }
    final today = DateTime.now();
    return [
      const SliverToBoxAdapter(child: SizedBox(height: 12)),
      SliverToBoxAdapter(
        child: Rows(inset: 76, children: [
          for (final e in exams)
            Builder(builder: (context) {
              final date = DateTime.tryParse('${e['date']}');
              final past = date != null && DateTime(date.year, date.month, date.day).isBefore(DateTime(today.year, today.month, today.day));
              final seat = e['seat'] == null ? 'Seat not given yet' : 'Seat ${e['seat']}';
              return Row2(
                title: '${e['code']} · ${e['title']}',
                titleStyle: past ? TextStyles.body.copyWith(color: Palette.secondary(context)) : null,
                subtitle: '${e['start']}–${e['end']} · ${'${e['venue']}'.isEmpty ? 'Venue to come' : e['venue']} · $seat',
                subtitleLines: 2,
                leading: DateBadge(date: date, faded: past),
              );
            }),
        ]),
      ),
    ];
  }

  List<Widget> _attendance(BuildContext context, List<Map<String, dynamic>> courses, double min) {
    if (courses.isEmpty) {
      return [
        const SliverToBoxAdapter(
          child: EmptyState(icon: CupertinoIcons.person_crop_circle_badge_checkmark, title: 'No Courses Yet', message: 'Register your courses first.'),
        ),
      ];
    }
    return [
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(Metrics.gutter + 4, 16, Metrics.gutter, 8),
          child: Text('You need ${min.round()}% in a course to sit its exam.',
              style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
        ),
      ),
      SliverToBoxAdapter(child: Rows(inset: 74, children: [for (final c in courses) CourseAttendanceRow(c: c)])),
    ];
  }
}

const dayNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

/// Course registration this semester: its status, units and what to do (registering stays on the website).
class RegistrationCard extends StatelessWidget {
  const RegistrationCard({super.key, required this.reg, this.margin});

  final Map<String, dynamic> reg;
  final EdgeInsets? margin;

  @override
  Widget build(BuildContext context) {
    final status = '${reg['status']}';
    final window = reg['window'] is Map ? reg['window'] as Map : const {};
    final open = window['state'] == 'open' || window['state'] == 'late';
    final (color, icon) = switch (status) {
      'approved' => (Palette.green(context), CupertinoIcons.checkmark_seal_fill),
      'returned' => (Palette.red(context), CupertinoIcons.arrow_uturn_left_circle_fill),
      'submitted' || 'adviser_approved' => (Palette.orange(context), CupertinoIcons.hourglass),
      _ => (Palette.grey(context), CupertinoIcons.square_list),
    };
    final courses = listOf(reg['courses']);
    final act = status == 'none' || status == 'draft' || status == 'returned';
    return Surface(
      margin: margin,
      padding: const EdgeInsets.all(18),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Glyph(icon, color: color, size: 36),
          const SizedBox(width: 14),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              const Eyebrow('Course Registration'),
              const SizedBox(height: 2),
              Text('${reg['label']}', style: TextStyles.title3.copyWith(color: Palette.label(context))),
            ]),
          ),
          if (courses.isNotEmpty) Pill('${toInt(reg['total_units'])} units', color: Palette.accent(context)),
        ]),
        if ('${reg['return_reason'] ?? ''}'.isNotEmpty && status == 'returned') ...[
          const SizedBox(height: 12),
          Text('${reg['return_reason']}', style: TextStyles.subheadline.copyWith(color: Palette.red(context))),
        ],
        if (courses.isNotEmpty) ...[
          const SizedBox(height: 12),
          Text(courses.map((c) => c['code']).join(' · '), style: TextStyles.subheadline.merge(TextStyles.tabular).copyWith(color: Palette.secondary(context))),
        ],
        if ('${window['words'] ?? ''}'.isNotEmpty) ...[
          const SizedBox(height: 8),
          Text('${window['words']}', style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
        ],
        if ((act && open) || reg['form_page'] != null) ...[
          const SizedBox(height: 16),
          if (act && open)
            WideButton(
              label: status == 'returned' ? 'Change Registration' : 'Register Courses',
              icon: CupertinoIcons.square_pencil,
              onPressed: () => openPortal(context, '${reg['page']}'),
            )
          else
            WideButton(label: 'Course Form', icon: CupertinoIcons.doc_text, filled: false, onPressed: () => openPortal(context, '${reg['form_page']}')),
        ],
      ]),
    );
  }
}

/// A lecture in the week: the time, the course, the venue and lecturer; "Now" while it runs today.
class LectureSlotRow extends StatelessWidget {
  const LectureSlotRow({super.key, required this.l, this.live = false, this.onTap, this.showLecturer = true});

  final Map<String, dynamic> l;
  final bool live;
  final VoidCallback? onTap;
  final bool showLecturer;

  static int _minutes(String hhmm) {
    final p = hhmm.split(':');
    return p.length >= 2 ? (int.tryParse(p[0]) ?? 0) * 60 + (int.tryParse(p[1]) ?? 0) : 0;
  }

  @override
  Widget build(BuildContext context) {
    final now = DateTime.now();
    final m = now.hour * 60 + now.minute;
    final from = _minutes('${l['start']}'), to = _minutes('${l['end']}');
    final running = live && m >= from && m < to;
    final over = live && m >= to && to > 0;
    final where = [
      if ('${l['kind']}' != 'lecture' && '${l['kind_label'] ?? ''}'.isNotEmpty) '${l['kind_label']}',
      if ('${l['venue'] ?? ''}'.isNotEmpty) '${l['venue']}',
      if (showLecturer && '${l['lecturer'] ?? ''}'.isNotEmpty) '${l['lecturer']}',
    ].join(' · ');
    return Row2(
      title: '${l['code']} · ${l['title']}',
      titleStyle: over ? TextStyles.body.copyWith(color: Palette.secondary(context)) : null,
      subtitle: where,
      leading: Row(mainAxisSize: MainAxisSize.min, children: [
        SizedBox(
          width: 52,
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('${l['start']}',
                style: TextStyles.subheadline.merge(TextStyles.tabular).copyWith(
                      fontWeight: FontWeight.w600,
                      color: running ? Palette.accent(context) : (over ? Palette.secondary(context) : Palette.label(context)),
                    )),
            Text('${l['end']}', style: TextStyles.footnote.merge(TextStyles.tabular).copyWith(color: Palette.secondary(context))),
          ]),
        ),
        Container(
          width: 3,
          height: 34,
          decoration: BoxDecoration(
            color: running ? Palette.accent(context) : Palette.of(context, CupertinoColors.systemFill),
            borderRadius: BorderRadius.circular(2),
          ),
        ),
      ]),
      trailing: running ? Pill('Now', color: Palette.accent(context)) : null,
      onTap: onTap,
    );
  }
}

/// A course's attendance: a ring of the percentage, red under the minimum, with lectures attended of held.
class CourseAttendanceRow extends StatelessWidget {
  const CourseAttendanceRow({super.key, required this.c, this.onTap, this.title, this.note});

  final Map<String, dynamic> c;
  final VoidCallback? onTap;

  /// Instead of "CODE · Title" (a student in a lecturer's class list), and a line before the lectures.
  final String? title;
  final String? note;

  @override
  Widget build(BuildContext context) {
    final pct = c['percent'] == null ? null : toDouble(c['percent']);
    final barred = c['barred'] == true;
    final maySit = c['may_sit'] != false;
    final color = pct == null ? Palette.grey(context) : (barred ? Palette.red(context) : Palette.green(context));
    final held = toInt(c['held']);
    return Row2(
      title: title ?? '${c['code']} · ${c['title']}',
      subtitle: [if (note != null) note!, held == 0 ? 'No lectures recorded yet' : '${toInt(c['attended'])} of $held lectures'].join(' · '),
      leading: Ring(
        value: (pct ?? 0) / 100,
        color: color,
        size: 44,
        stroke: 4.5,
        child: Text(pct == null ? '–' : '${pct.round()}',
            style: TextStyles.footnote.merge(TextStyles.tabular).copyWith(fontWeight: FontWeight.w700, color: Palette.label(context))),
      ),
      trailing: barred ? Pill(maySit ? 'Allowed' : 'Below', color: maySit ? Palette.orange(context) : Palette.red(context)) : null,
      onTap: onTap,
    );
  }
}

/// A day as a small calendar leaf: "DEC" over "14".
class DateBadge extends StatelessWidget {
  const DateBadge({super.key, required this.date, this.faded = false});

  final DateTime? date;
  final bool faded;

  @override
  Widget build(BuildContext context) {
    final c = faded ? Palette.secondary(context) : Palette.red(context);
    return Container(
      width: 46,
      padding: const EdgeInsets.symmetric(vertical: 5),
      decoration: BoxDecoration(color: Palette.fill(context), borderRadius: BorderRadius.circular(10)),
      child: Column(children: [
        Text(date == null ? '' : monthNames[date!.month - 1].substring(0, 3).toUpperCase(),
            style: TextStyles.caption.copyWith(color: c, fontWeight: FontWeight.w700)),
        Text(date == null ? '–' : '${date!.day}',
            style: TextStyles.title3.merge(TextStyles.tabular).copyWith(color: faded ? Palette.secondary(context) : Palette.label(context))),
      ]),
    );
  }
}
