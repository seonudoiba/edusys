import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';
import '../widgets.dart';
import 'campus_screen.dart';
import 'scan_screen.dart';
import 'teacher_parts.dart';

/// A lecturer's courses this semester (api/v1/lectures): today's lectures first, then every course with its
/// students, lectures held and average attendance.
class LecturerCoursesScreen extends StatelessWidget {
  const LecturerCoursesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    final note = s.pendingNote;
    if (note != null) {
      WidgetsBinding.instance.addPostFrameCallback((_) async {
        s.pendingNote = null;
        if (context.mounted) await showNote(context, 'Attendance Not Sent', note);
      });
    }
    return FetchPage(
      title: 'Courses',
      path: 'lectures',
      trailing: const AccountButton(),
      builder: (context, data, reload) {
        final d = Map<String, dynamic>.from(data as Map);
        s.remember('lectures', d);
        final sem = d['semester'];
        final courses = listOf(d['courses']);
        final today = listOf(d['today']);
        if (sem is! Map || courses.isEmpty) {
          return [
            SliverFillRemaining(
              hasScrollBody: false,
              child: Center(
                child: EmptyState(
                  icon: CupertinoIcons.book,
                  title: 'No Courses This Semester',
                  message: sem is! Map
                      ? 'The school has not opened the semester yet.'
                      : 'Courses allocated to you this semester show here, with their class lists and attendance.',
                ),
              ),
            ),
          ];
        }
        return [
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(Metrics.gutter + 4, 0, Metrics.gutter, 4),
              child: Eyebrow('${sem['name']} · ${sem['session']}'),
            ),
          ),
          if (today.isNotEmpty) ...[
            const SliverToBoxAdapter(child: SectionHeader('Today')),
            SliverToBoxAdapter(child: Rows(inset: 82, children: [for (final l in today) LecturerSlotRow(l: l, onSaved: reload)])),
          ],
          const SliverToBoxAdapter(child: SectionHeader('My Courses')),
          SliverToBoxAdapter(child: Rows(inset: 60, children: [for (final c in courses) LecturerCourseRow(c: c, onChanged: reload)])),
        ];
      },
    );
  }
}

/// Today's lecture of a lecturer: opens its attendance for today at that time.
class LecturerSlotRow extends StatelessWidget {
  const LecturerSlotRow({super.key, required this.l, this.onSaved});

  final Map<String, dynamic> l;
  final Future<void> Function()? onSaved;

  @override
  Widget build(BuildContext context) {
    return LectureSlotRow(
      l: l,
      live: true,
      showLecturer: false,
      onTap: () async {
        final saved = await Navigator.of(context).push<bool>(CupertinoPageRoute(
          builder: (_) => LectureScreen(
            course: {'id': l['course_id'], 'code': l['code'], 'title': l['title']},
            start: '${l['start']}',
            previous: 'Back',
          ),
        ));
        if (saved == true && onSaved != null) await onSaved!();
      },
    );
  }
}

/// A course in the lecturer's list: students, lectures held, average attendance and how many are below.
class LecturerCourseRow extends StatelessWidget {
  const LecturerCourseRow({super.key, required this.c, this.onChanged});

  final Map<String, dynamic> c;
  final Future<void> Function()? onChanged;

  @override
  Widget build(BuildContext context) {
    final below = toInt(c['below']);
    final avg = c['average'] == null ? null : toDouble(c['average']);
    return Row2(
      title: '${c['code']} · ${c['title']}',
      subtitle: [
        '${toInt(c['students'])} ${toInt(c['students']) == 1 ? 'student' : 'students'}',
        '${toInt(c['lectures'])} ${toInt(c['lectures']) == 1 ? 'lecture' : 'lectures'}',
        if (avg != null) '${avg.round()}% average',
      ].join(' · '),
      leading: Glyph(CupertinoIcons.book_fill, color: Palette.indigo(context), size: 30),
      trailing: below > 0 ? Pill('$below below', color: Palette.red(context)) : null,
      onTap: () async {
        await Navigator.of(context).push<void>(CupertinoPageRoute(builder: (_) => CourseScreen(course: c)));
        if (onChanged != null) await onChanged!();
      },
    );
  }
}

/// A course (api/v1/lectures/course): take attendance, scan ID cards, message the students; the class list with
/// each student's attendance; the lectures held; where the course's results are.
class CourseScreen extends StatefulWidget {
  const CourseScreen({super.key, required this.course});

  final Map<String, dynamic> course;

  @override
  State<CourseScreen> createState() => _CourseScreenState();
}

class _CourseScreenState extends State<CourseScreen> {
  String _view = 'students';
  int _round = 0;

  Map get _can {
    final c = context.read<Session>().cached('lectures')?.data;
    return c is Map && c['can'] is Map ? c['can'] as Map : const {'attendance': true, 'message': true};
  }

  Future<void> _take({String? date, String? start, int? lectureId}) async {
    final saved = await Navigator.of(context).push<bool>(CupertinoPageRoute(
      builder: (_) => LectureScreen(course: widget.course, date: date, start: start, lectureId: lectureId, previous: '${widget.course['code']}'),
    ));
    if (saved == true && mounted) setState(() => _round++);
  }

  @override
  Widget build(BuildContext context) {
    final c = widget.course;
    return FetchPage(
      key: ValueKey(_round),
      title: '${c['code']}',
      path: 'lectures/course',
      query: {'course_id': '${c['id']}'},
      previousPageTitle: 'Courses',
      builder: (context, data, reload) {
        final d = Map<String, dynamic>.from(data as Map);
        final course = d['course'] is Map ? Map<String, dynamic>.from(d['course'] as Map) : c;
        final students = listOf(d['students']);
        final lectures = listOf(d['lectures']);
        final results = d['results'] is Map ? d['results'] as Map : const {};
        final min = toDouble(d['min_percent']);
        final can = _can;
        return [
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(Metrics.gutter + 4, 0, Metrics.gutter, 12),
              child: Text('${course['title']} · ${toInt(course['units'])} units',
                  style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
            ),
          ),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: Metrics.gutter),
              child: Row(children: [
                if (can['attendance'] == true) ...[
                  Expanded(child: _Action(icon: CupertinoIcons.checkmark_square_fill, label: 'Attendance', onTap: () => _take())),
                  const SizedBox(width: Metrics.gap),
                  Expanded(
                    child: _Action(
                      icon: CupertinoIcons.qrcode_viewfinder,
                      label: 'Scan Cards',
                      onTap: () async {
                        await Navigator.of(context, rootNavigator: true).push(CupertinoPageRoute<void>(
                          fullscreenDialog: true,
                          builder: (_) => ScanScreen(lecture: {'course_id': course['id'], 'code': course['code']}),
                        ));
                        if (mounted) setState(() => _round++);
                      },
                    ),
                  ),
                  const SizedBox(width: Metrics.gap),
                ],
                if (can['message'] == true)
                  Expanded(
                    child: _Action(icon: CupertinoIcons.chat_bubble_text_fill, label: 'Message', onTap: () => showCourseMessage(context, course)),
                  ),
              ]),
            ),
          ),
          SliverToBoxAdapter(
            child: Surface(
              margin: const EdgeInsets.fromLTRB(Metrics.gutter, Metrics.gap, Metrics.gutter, 0),
              child: Row(children: [
                Glyph(CupertinoIcons.chart_bar_alt_fill, color: Palette.purple(context), size: 30),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    const Eyebrow('Results'),
                    Text('${results['label'] ?? ''}', style: TextStyles.body.copyWith(color: Palette.label(context))),
                  ]),
                ),
              ]),
            ),
          ),
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(Metrics.gutter, 24, Metrics.gutter, 0),
              child: SizedBox(
                width: double.infinity,
                child: CupertinoSlidingSegmentedControl<String>(
                  groupValue: _view,
                  onValueChanged: (v) => setState(() => _view = v ?? _view),
                  children: {
                    'students': Padding(padding: const EdgeInsets.symmetric(vertical: 6), child: Text('Students (${students.length})')),
                    'lectures': Padding(padding: const EdgeInsets.symmetric(vertical: 6), child: Text('Lectures (${lectures.length})')),
                  },
                ),
              ),
            ),
          ),
          if (_view == 'students') ...[
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(Metrics.gutter + 4, 14, Metrics.gutter, 8),
                child: Text('${min.round()}% attendance is needed to sit the exam.', style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
              ),
            ),
            if (students.isEmpty)
              const SliverToBoxAdapter(child: EmptyState(icon: CupertinoIcons.person_3, title: 'No Students Yet', message: 'Students show here once they register the course.'))
            else
              SliverToBoxAdapter(
                child: Rows(inset: 74, children: [
                  for (final st in students)
                    CourseAttendanceRow(c: st, title: '${st['name']}', note: '${st['matric']}'),
                ]),
              ),
          ] else ...[
            const SliverToBoxAdapter(child: SizedBox(height: 12)),
            if (lectures.isEmpty)
              const SliverToBoxAdapter(child: EmptyState(icon: CupertinoIcons.clock, title: 'No Lectures Recorded', message: 'Take attendance to record a lecture.'))
            else
              SliverToBoxAdapter(
                child: Rows(inset: 76, children: [
                  for (final l in lectures)
                    Row2(
                      title: '${l['topic']}'.isEmpty ? 'Lecture' : '${l['topic']}',
                      subtitle: ['${l['start'] ?? ''}', '${toInt(l['present'])} of ${students.length} present', '${l['by'] ?? ''}']
                          .where((v) => v.isNotEmpty)
                          .join(' · '),
                      leading: DateBadge(date: DateTime.tryParse('${l['held_on']}')),
                      onTap: can['attendance'] == true ? () => _take(date: '${l['held_on']}', start: l['start'] as String?, lectureId: toInt(l['id'])) : null,
                    ),
                ]),
              ),
          ],
        ];
      },
    );
  }
}

class _Action extends StatelessWidget {
  const _Action({required this.icon, required this.label, required this.onTap});

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: label,
      excludeSemantics: true,
      child: Surface(
        margin: EdgeInsets.zero,
        padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 8),
        onTap: onTap,
        child: Column(children: [
          Icon(icon, color: Palette.accent(context), size: 26),
          const SizedBox(height: 6),
          Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyles.footnote.copyWith(color: Palette.label(context))),
        ]),
      ),
    );
  }
}

// ------------------------------------------------------------------ taking a lecture's attendance

const _marks = ['present', 'absent', 'late', 'excused'];
const _markLabels = {'present': 'Present', 'absent': 'Absent', 'late': 'Late', 'excused': 'Excused'};

/// A lecture's attendance (api/v1/lectures/course, lectures/lecture, saved with lectures/attendance): tap a
/// student for Present → Absent → Late, touch and hold for Excused. Unmarked students start as Present, faint.
/// Saved offline, it waits on the phone (Session.queueLecture) and is sent when the server answers again.
class LectureScreen extends StatefulWidget {
  const LectureScreen({super.key, required this.course, required this.previous, this.date, this.start, this.lectureId});

  /// id, code, title.
  final Map<String, dynamic> course;
  final String previous;
  final String? date; // YYYY-MM-DD, today by default
  final String? start; // HH:MM
  final int? lectureId;

  @override
  State<LectureScreen> createState() => _LectureScreenState();
}

class _LectureScreenState extends State<LectureScreen> {
  late final String _date = widget.date ?? _iso(DateTime.now());
  final _topic = TextEditingController();
  List<Map<String, dynamic>> _students = [];
  final Map<int, String> _mark = {};
  final Map<int, String> _saved = {};
  bool _loading = true;
  bool _saving = false;
  ApiException? _error;

  static String _iso(DateTime d) => '${d.year}-${twoDigits(d.month)}-${twoDigits(d.day)}';
  String get _cacheKey => 'lecture:${widget.course['id']}';
  String get _key => Session.lectureKey(widget.course['id'], _date, widget.start);

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _topic.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final s = context.read<Session>();
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      List<Map<String, dynamic>> students;
      try {
        final d = await s.api!.get('lectures/course', {'course_id': '${widget.course['id']}'}) as Map;
        await s.remember(_cacheKey, d);
        students = listOf(d['students']);
        if (widget.lectureId == null) {
          // a lecture already recorded today at this time: open it as it is
          final same = listOf(d['lectures']).where((l) => l['held_on'] == _date && (widget.start == null || l['start'] == widget.start));
          if (same.isNotEmpty) await _loadMarks(toInt(same.first['id']));
        } else {
          await _loadMarks(widget.lectureId!);
        }
      } on ApiException catch (e) {
        final c = e.offline ? s.cached(_cacheKey) : null;
        if (c == null) rethrow;
        students = listOf((c.data as Map)['students']);
      }
      _students = students;
      for (final st in _students) {
        _mark.putIfAbsent(toInt(st['id']), () => 'present');
      }
      final p = s.pending[_key];
      if (p != null) {
        for (final m in listOf((p['body'] as Map)['marks'])) {
          _mark[toInt(m['student_id'])] = '${m['status']}';
        }
        _topic.text = '${(p['body'] as Map)['topic'] ?? _topic.text}';
      }
    } on ApiException catch (e) {
      _error = e;
    }
    if (mounted) setState(() => _loading = false);
  }

  Future<void> _loadMarks(int id) async {
    final d = await context.read<Session>().api!.get('lectures/lecture', {'id': '$id'}) as Map;
    final marks = d['marks'] is Map ? d['marks'] as Map : const {};
    marks.forEach((k, v) {
      _mark[int.parse('$k')] = '$v';
      _saved[int.parse('$k')] = '$v';
    });
    final l = d['lecture'] is Map ? d['lecture'] as Map : const {};
    _topic.text = '${l['topic'] ?? ''}';
  }

  void _cycle(int id) {
    HapticFeedback.selectionClick();
    setState(() => _mark[id] = switch (_mark[id]) { 'present' => 'absent', 'absent' => 'late', _ => 'present' });
  }

  Future<void> _choose(int id, String name) async {
    final r = await showCupertinoModalPopup<String>(
      context: context,
      builder: (ctx) => CupertinoActionSheet(
        title: Text(name),
        actions: [for (final m in _marks) CupertinoActionSheetAction(onPressed: () => Navigator.pop(ctx, m), child: Text(_markLabels[m]!))],
        cancelButton: CupertinoActionSheetAction(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
      ),
    );
    if (r != null) setState(() => _mark[id] = r);
  }

  Future<void> _save() async {
    final s = context.read<Session>();
    final body = <String, dynamic>{
      'course_id': widget.course['id'],
      'held_on': _date,
      if (widget.start != null) 'start': widget.start,
      if (_topic.text.trim().isNotEmpty) 'topic': _topic.text.trim(),
      'label': '${widget.course['code']}',
      'marks': [for (final e in _mark.entries) {'student_id': e.key, 'status': e.value}],
    };
    setState(() => _saving = true);
    try {
      await s.api!.post('lectures/attendance', body);
      await s.dropPending(_key);
      HapticFeedback.mediumImpact();
      if (mounted) Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _saving = false);
      if (e.offline) {
        await s.queueLecture(body);
        if (!mounted) return;
        await showNote(context, 'Saved on This Phone', 'You\'re offline. The attendance is sent when you\'re back online.');
        if (mounted) Navigator.of(context).pop(true);
      } else {
        HapticFeedback.heavyImpact();
        await showNote(context, 'Not Saved', e.message);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final date = DateTime.tryParse(_date) ?? DateTime.now();
    final present = _mark.values.where((m) => m == 'present' || m == 'late').length;
    return CupertinoPageScaffold(
      backgroundColor: Palette.background(context),
      navigationBar: CupertinoNavigationBar(
        previousPageTitle: widget.previous,
        middle: Text('${widget.course['code']} · ${date.day} ${monthNames[date.month - 1].substring(0, 3)}${widget.start != null ? ', ${widget.start}' : ''}'),
        trailing: _students.isEmpty
            ? null
            : CupertinoButton(
                padding: EdgeInsets.zero,
                onPressed: () => setState(() {
                  for (final st in _students) {
                    _mark[toInt(st['id'])] = 'present';
                  }
                }),
                child: const Text('All Present'),
              ),
      ),
      child: SafeArea(
        bottom: false,
        child: _loading
            ? const Center(child: CupertinoActivityIndicator())
            : _error != null
                ? ErrorState(error: _error!, onRetry: _load)
                : Column(children: [
                    Expanded(
                      child: ListView(padding: const EdgeInsets.only(bottom: 24), children: [
                        Padding(
                          padding: const EdgeInsets.fromLTRB(Metrics.gutter, 12, Metrics.gutter, 0),
                          child: CupertinoTextField(
                            controller: _topic,
                            placeholder: 'Topic (optional)',
                            padding: const EdgeInsets.all(14),
                            style: TextStyles.body.copyWith(color: Palette.label(context)),
                            decoration: BoxDecoration(color: Palette.surface(context), borderRadius: BorderRadius.circular(Metrics.radius)),
                          ),
                        ),
                        Padding(
                          padding: const EdgeInsets.fromLTRB(Metrics.gutter + 4, 16, Metrics.gutter, 8),
                          child: Text('Tap to change · touch and hold for Excused',
                              style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
                        ),
                        if (_students.isEmpty)
                          const EmptyState(icon: CupertinoIcons.person_3, title: 'No Students', message: 'No one has registered this course yet.')
                        else
                          Rows(inset: 70, children: [
                            for (final st in _students)
                              Builder(builder: (context) {
                                final id = toInt(st['id']);
                                final m = _mark[id] ?? 'present';
                                return Semantics(
                                  button: true,
                                  label: '${st['name']}, ${_markLabels[m]}',
                                  excludeSemantics: true,
                                  child: GestureDetector(
                                    onLongPress: () => _choose(id, '${st['name']}'),
                                    child: Row2(
                                      title: '${st['name']}',
                                      subtitle: '${st['matric']}',
                                      leading: Avatar(url: st['photo'] as String?, name: '${st['name']}', size: 40),
                                      trailing: MarkBadge(label: _markLabels[m]!, kind: m, faint: _saved[id] == null),
                                      chevron: false,
                                      onTap: () => _cycle(id),
                                    ),
                                  ),
                                );
                              }),
                          ]),
                      ]),
                    ),
                    if (_students.isNotEmpty)
                      Container(
                        padding: EdgeInsets.fromLTRB(Metrics.gutter, 10, Metrics.gutter, 10 + MediaQuery.paddingOf(context).bottom),
                        color: Palette.of(context, CupertinoColors.systemBackground).withValues(alpha: 0.94),
                        child: WideButton(label: 'Save Attendance · $present of ${_students.length} present', busy: _saving, onPressed: _saving ? null : _save),
                      ),
                  ]),
      ),
    );
  }
}

// ------------------------------------------------------------------ messaging a course

/// A message to a course's students (api/v1/lectures/message): in the app, and as a text when asked.
Future<void> showCourseMessage(BuildContext context, Map<String, dynamic> course) async {
  final s = context.read<Session>();
  final can = s.cached('lectures')?.data;
  final canText = can is Map && can['can'] is Map && (can['can'] as Map)['sms'] == true;
  final text = TextEditingController();
  var sms = false;
  final sent = await showCupertinoDialog<bool>(
    context: context,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, set) => CupertinoAlertDialog(
        title: Text('Message ${course['code']} Students'),
        content: Column(children: [
          const SizedBox(height: 12),
          CupertinoTextField(controller: text, autofocus: true, minLines: 3, maxLines: 6, maxLength: 480, placeholder: 'Message'),
          if (canText)
            Padding(
              padding: const EdgeInsets.only(top: 10),
              child: Row(children: [
                const Expanded(child: Text('Also as a text (SMS)', textAlign: TextAlign.left)),
                CupertinoSwitch(value: sms, onChanged: (v) => set(() => sms = v)),
              ]),
            ),
        ]),
        actions: [
          CupertinoDialogAction(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          CupertinoDialogAction(isDefaultAction: true, onPressed: () => Navigator.pop(ctx, true), child: const Text('Send')),
        ],
      ),
    ),
  );
  final message = text.text.trim();
  text.dispose();
  if (sent != true || message.isEmpty || !context.mounted) return;
  try {
    final d = await s.api!.post('lectures/message', {'course_id': course['id'], 'message': message, if (sms) 'sms': true}) as Map;
    HapticFeedback.mediumImpact();
    if (!context.mounted) return;
    final inApp = toInt(d['in_app']);
    await showNote(context, 'Sent', [
      'In the app: $inApp ${inApp == 1 ? 'student' : 'students'}.',
      if (sms) 'Texts: ${toInt(d['sent'])} of ${toInt(d['recipients'])} phones.',
    ].join('\n'));
  } on ApiException catch (e) {
    if (context.mounted) await showNote(context, e.offline ? 'You\'re Offline' : 'Not Sent', e.message);
  }
}
