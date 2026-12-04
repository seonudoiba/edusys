import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';
import 'message_sheet.dart';
import 'teacher_parts.dart';

/// A class's register for a day (api/v1/classes/students, saved with api/v1/classes/attendance).
///
/// Tap a student to go Present → Absent → Late; touch and hold (or tap the mark) for every type of the school
/// and a remark. Students not marked yet start as Present, drawn faint until saved. Saved offline, the register
/// waits on the phone (Session.pending) and is sent when the server answers again.
class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key, required this.classInfo, required this.previous, this.date});

  /// class_id, class, section_id, section (as api/v1/classes lists them).
  final Map<String, dynamic> classInfo;
  final String previous;

  /// YYYY-MM-DD, today by default.
  final String? date;

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  late String _date;
  List<Map<String, dynamic>> _types = [];
  List<Map<String, dynamic>> _students = [];
  final Map<int, int> _marks = {}; // student_session_id -> type id
  final Map<int, String> _remarks = {};
  final Map<int, int?> _saved = {}; // as the server has it (null: not marked)
  bool _loading = true;
  bool _saving = false;
  ApiException? _error;
  DateTime? _cachedAt; // shown offline: the register as it was then
  DateTime? _waitingSince; // saved on this phone, not sent yet

  String get _label => classLabel(widget.classInfo);
  String get _cacheKey => 'register:${Session.registerKey(widget.classInfo['class_id'], widget.classInfo['section_id'], _date)}';

  /// What api/v1/classes said this person may do (kept by the Shell): save, message.
  Map get _can {
    final c = context.read<Session>().cached('classes')?.data;
    return c is Map && c['can'] is Map ? c['can'] as Map : const {'attendance': true};
  }

  bool get _periodMode {
    final c = context.read<Session>().cached('classes')?.data;
    return c is Map && c['mode'] == 'period';
  }

  bool get _canSave => _can['attendance'] == true && !_periodMode;

  @override
  void initState() {
    super.initState();
    _date = widget.date ?? _iso(DateTime.now());
    _load();
  }

  static String _iso(DateTime d) => '${d.year}-${twoDigits(d.month)}-${twoDigits(d.day)}';

  Future<void> _load() async {
    final s = context.read<Session>();
    setState(() {
      _loading = true;
      _error = null;
    });
    final query = {'class_id': '${widget.classInfo['class_id']}', 'section_id': '${widget.classInfo['section_id']}', 'date': _date};
    dynamic data;
    try {
      data = await s.api!.get('classes/students', query);
      await s.remember(_cacheKey, data);
      _cachedAt = null;
    } on ApiException catch (e) {
      final c = e.offline ? s.cached(_cacheKey) : null;
      if (c == null) {
        if (mounted) {
          setState(() {
            _loading = false;
            _error = e;
          });
        }
        return;
      }
      data = c.data;
      _cachedAt = c.at;
    }
    if (!mounted) return;
    final d = Map<String, dynamic>.from(data as Map);
    _types = listOf(d['types']);
    _students = listOf(d['students']);
    _marks.clear();
    _remarks.clear();
    _saved.clear();
    final present = _typeOf('present');
    for (final st in _students) {
      final id = toInt(st['student_session_id']);
      final t = st['type_id'];
      _saved[id] = t == null ? null : toInt(t);
      if (t != null) {
        _marks[id] = toInt(t);
      } else if (present != null) {
        _marks[id] = present;
      }
      _remarks[id] = '${st['remark'] ?? ''}';
    }
    // a register saved on this phone and not sent yet wins over the server's
    final p = s.pending[Session.registerKey(widget.classInfo['class_id'], widget.classInfo['section_id'], _date)];
    _waitingSince = null;
    if (p != null) {
      _waitingSince = DateTime.tryParse('${p['at']}');
      for (final m in listOf((p['body'] as Map)['marks'])) {
        final id = toInt(m['student_session_id']);
        if (_saved.containsKey(id)) {
          _marks[id] = toInt(m['type_id']);
          _remarks[id] = '${m['remark'] ?? ''}';
        }
      }
    }
    setState(() => _loading = false);
  }

  int? _typeOf(String kind) {
    for (final t in _types) {
      if (t['kind'] == kind) return toInt(t['id']);
    }
    return null;
  }

  Map<String, dynamic>? _type(int? id) {
    for (final t in _types) {
      if (toInt(t['id']) == id) return t;
    }
    return null;
  }

  bool get _dirty {
    if (_waitingSince != null) return false;
    for (final st in _students) {
      final id = toInt(st['student_session_id']);
      if (_saved[id] != _marks[id] || (_saved[id] != null && '${st['remark'] ?? ''}' != (_remarks[id] ?? ''))) return true;
    }
    return false;
  }

  bool get _allSaved => _students.isNotEmpty && _students.every((st) => _saved[toInt(st['student_session_id'])] != null);

  // ---------------------------------------------------------------- marking

  /// Present → Absent → Late → Present (the kinds the school has).
  void _cycle(int id) {
    if (!_canSave) return;
    final order = [
      for (final k in const ['present', 'absent', 'late'])
        if (_typeOf(k) != null) _typeOf(k)!,
    ];
    if (order.isEmpty) return;
    final i = order.indexOf(_marks[id] ?? -1);
    HapticFeedback.selectionClick();
    setState(() => _marks[id] = order[(i + 1) % order.length]);
  }

  Future<void> _choose(Map<String, dynamic> st) async {
    if (!_canSave) return;
    final id = toInt(st['student_session_id']);
    HapticFeedback.mediumImpact();
    final picked = await showCupertinoModalPopup<Object>(
      context: context,
      builder: (ctx) => CupertinoActionSheet(
        title: Text('${st['name']}'),
        message: Text('Admission No. ${st['admission_no']}'),
        actions: [
          for (final t in _types)
            CupertinoActionSheetAction(
              isDefaultAction: toInt(t['id']) == _marks[id],
              onPressed: () => Navigator.pop(ctx, toInt(t['id'])),
              child: Text('${t['type']}'),
            ),
          CupertinoActionSheetAction(
            onPressed: () => Navigator.pop(ctx, 'remark'),
            child: Text((_remarks[id] ?? '').isEmpty ? 'Add Remark…' : 'Edit Remark…'),
          ),
        ],
        cancelButton: CupertinoActionSheetAction(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
      ),
    );
    if (!mounted || picked == null) return;
    if (picked is int) {
      setState(() => _marks[id] = picked);
    } else if (picked == 'remark') {
      final text = await _askRemark('${st['name']}', _remarks[id] ?? '');
      if (text != null && mounted) setState(() => _remarks[id] = text);
    }
  }

  Future<String?> _askRemark(String name, String current) {
    final field = TextEditingController(text: current);
    return showCupertinoDialog<String>(
      context: context,
      builder: (ctx) => CupertinoAlertDialog(
        title: const Text('Remark'),
        content: Padding(
          padding: const EdgeInsets.only(top: 10),
          child: Column(children: [
            Text(name),
            const SizedBox(height: 10),
            CupertinoTextField(controller: field, autofocus: true, maxLength: 200, placeholder: 'e.g. Sick, came with a note'),
          ]),
        ),
        actions: [
          CupertinoDialogAction(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
          CupertinoDialogAction(isDefaultAction: true, onPressed: () => Navigator.pop(ctx, field.text.trim()), child: const Text('Done')),
        ],
      ),
    );
  }

  void _markAll(int? type) {
    if (type == null) return;
    HapticFeedback.lightImpact();
    setState(() {
      for (final st in _students) {
        _marks[toInt(st['student_session_id'])] = type;
      }
    });
  }

  Future<void> _pickDate() async {
    var chosen = DateTime.parse(_date);
    final today = DateTime.now();
    final ok = await showCupertinoModalPopup<bool>(
      context: context,
      builder: (ctx) => Container(
        height: 320,
        color: Palette.of(ctx, CupertinoColors.systemBackground),
        child: SafeArea(
          top: false,
          child: Column(children: [
            Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
              CupertinoButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
              CupertinoButton(
                onPressed: () => Navigator.pop(ctx, true),
                child: const Text('Done', style: TextStyle(fontWeight: FontWeight.w600)),
              ),
            ]),
            Expanded(
              child: CupertinoDatePicker(
                mode: CupertinoDatePickerMode.date,
                initialDateTime: chosen,
                maximumDate: DateTime(today.year, today.month, today.day, 23, 59),
                onDateTimeChanged: (d) => chosen = d,
              ),
            ),
          ]),
        ),
      ),
    );
    if (ok == true && mounted && _iso(chosen) != _date) {
      if (_dirty && !await _confirmDiscard()) return;
      setState(() => _date = _iso(chosen));
      _load();
    }
  }

  Future<bool> _confirmDiscard() async {
    final r = await showCupertinoModalPopup<bool>(
      context: context,
      builder: (ctx) => CupertinoActionSheet(
        title: const Text('This register isn\'t saved.'),
        actions: [
          CupertinoActionSheetAction(isDestructiveAction: true, onPressed: () => Navigator.pop(ctx, true), child: const Text('Discard Changes')),
        ],
        cancelButton: CupertinoActionSheetAction(onPressed: () => Navigator.pop(ctx, false), child: const Text('Keep Editing')),
      ),
    );
    return r == true;
  }

  Future<void> _menu() async {
    final can = _can;
    final holiday = _typeOf('holiday');
    final present = _typeOf('present');
    final r = await showCupertinoModalPopup<String>(
      context: context,
      builder: (ctx) => CupertinoActionSheet(
        title: Text(_label),
        actions: [
          if (_canSave && present != null)
            CupertinoActionSheetAction(onPressed: () => Navigator.pop(ctx, 'present'), child: const Text('Mark Everyone Present')),
          if (_canSave && holiday != null)
            CupertinoActionSheetAction(onPressed: () => Navigator.pop(ctx, 'holiday'), child: const Text('Mark as Holiday')),
          CupertinoActionSheetAction(onPressed: () => Navigator.pop(ctx, 'date'), child: const Text('Another Day…')),
          if (can['message'] == true)
            CupertinoActionSheetAction(onPressed: () => Navigator.pop(ctx, 'message'), child: const Text('Message Parents or Students…')),
        ],
        cancelButton: CupertinoActionSheetAction(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
      ),
    );
    if (!mounted) return;
    switch (r) {
      case 'present':
        _markAll(present);
      case 'holiday':
        _markAll(holiday);
      case 'date':
        _pickDate();
      case 'message':
        showMessageSheet(context, widget.classInfo);
    }
  }

  // ---------------------------------------------------------------- saving

  Future<void> _save() async {
    final s = context.read<Session>();
    final body = <String, dynamic>{
      'class_id': widget.classInfo['class_id'],
      'section_id': widget.classInfo['section_id'],
      'date': _date,
      'label': _label,
      'marks': [
        for (final st in _students)
          if (_marks[toInt(st['student_session_id'])] != null)
            {
              'student_session_id': toInt(st['student_session_id']),
              'type_id': _marks[toInt(st['student_session_id'])],
              'remark': _remarks[toInt(st['student_session_id'])] ?? '',
            },
      ],
    };
    setState(() => _saving = true);
    try {
      await s.api!.post('classes/attendance', body);
      await s.dropPending(Session.registerKey(body['class_id'], body['section_id'], _date));
      HapticFeedback.mediumImpact();
      if (mounted) Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _saving = false);
      if (e.offline) {
        await s.queueAttendance(body);
        HapticFeedback.mediumImpact();
        if (!mounted) return;
        await showNote(context, 'Saved on This Phone', 'You\'re offline. The attendance will be sent to the school when you\'re back online.');
        if (mounted) Navigator.of(context).pop(true);
      } else {
        HapticFeedback.heavyImpact();
        await showNote(context, 'Couldn\'t Save', e.message);
      }
    }
  }

  // ---------------------------------------------------------------- drawing

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    return PopScope(
      canPop: !_dirty || _saving,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        if (await _confirmDiscard() && context.mounted) Navigator.of(context).pop();
      },
      child: CupertinoPageScaffold(
        backgroundColor: Palette.background(context),
        navigationBar: CupertinoNavigationBar(
          middle: Text(_label, overflow: TextOverflow.ellipsis),
          previousPageTitle: widget.previous,
          backgroundColor: Palette.background(context).withValues(alpha: 0.86),
          border: null,
          trailing: _loading || _error != null
              ? null
              : CupertinoButton(
                  padding: EdgeInsets.zero,
                  minimumSize: const Size(44, 44),
                  onPressed: _menu,
                  child: const Icon(CupertinoIcons.ellipsis_circle, size: 25, semanticLabel: 'More'),
                ),
        ),
        child: Builder(builder: (context) {
          final pad = MediaQuery.paddingOf(context);
          if (_loading) return const Center(child: CupertinoActivityIndicator(radius: 12));
          if (_error != null) {
            return Center(child: ErrorState(error: _error!, onRetry: _load));
          }
          return Column(children: [
            Expanded(
              child: CustomScrollView(
                physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
                slivers: [
                  SliverToBoxAdapter(child: SizedBox(height: pad.top)),
                  CupertinoSliverRefreshControl(onRefresh: _load),
                  SliverToBoxAdapter(child: _header(context, s)),
                  if (_students.isEmpty)
                    const SliverToBoxAdapter(
                      child: EmptyState(icon: CupertinoIcons.person_3, title: 'No students', message: 'No students are in this class this session.'),
                    )
                  else
                    SliverToBoxAdapter(
                      child: Rows(inset: 74, children: [for (final st in _students) _studentRow(context, st)]),
                    ),
                  SliverToBoxAdapter(
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(Metrics.gutter + 16, 10, Metrics.gutter + 16, 24),
                      child: Text(
                        _canSave
                            ? 'Tap a student to change Present, Absent or Late. Touch and hold for every type and a remark.'
                            : _periodMode
                                ? 'The school takes attendance per period. Take it on the website for now.'
                                : 'Your role can see this register but not change it.',
                        style: TextStyles.footnote.copyWith(color: Palette.secondary(context)),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            if (_canSave && _students.isNotEmpty) _saveBar(context, pad.bottom),
          ]);
        }),
      ),
    );
  }

  Widget _header(BuildContext context, Session s) {
    final counts = <int, int>{};
    for (final st in _students) {
      final m = _marks[toInt(st['student_session_id'])];
      if (m != null) counts[m] = (counts[m] ?? 0) + 1;
    }
    final d = DateTime.parse(_date);
    final now = DateTime.now();
    final isToday = d.year == now.year && d.month == now.month && d.day == now.day;
    const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    String? banner;
    Color? bannerColor;
    if (_waitingSince != null) {
      banner = 'Saved on this phone at ${clock(_waitingSince!)}, waiting to be sent.';
      bannerColor = Palette.orange(context);
    } else if (_cachedAt != null) {
      banner = 'Offline · as it was at ${clock(_cachedAt!)}';
      bannerColor = Palette.grey(context);
    } else if (_allSaved && !_dirty) {
      banner = 'Taken. Changes you save replace it.';
      bannerColor = Palette.green(context);
    }
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Surface(
        onTap: _pickDate,
        child: Row(children: [
          Glyph(CupertinoIcons.calendar, color: Palette.red(context), size: 34),
          const SizedBox(width: 14),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(isToday ? 'Today' : days[d.weekday - 1], style: TextStyles.headline.copyWith(color: Palette.label(context))),
              Text('${d.day} ${monthNames[d.month - 1]} ${d.year}', style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
            ]),
          ),
          Text('Change', style: TextStyles.body.copyWith(color: Palette.accent(context))),
        ]),
      ),
      if (banner != null)
        Padding(
          padding: const EdgeInsets.fromLTRB(Metrics.gutter + 4, 10, Metrics.gutter, 0),
          child: Row(children: [
            Container(width: 8, height: 8, decoration: BoxDecoration(color: bannerColor, shape: BoxShape.circle)),
            const SizedBox(width: 8),
            Expanded(child: Text(banner, style: TextStyles.footnote.copyWith(color: Palette.secondary(context)))),
          ]),
        ),
      if (_types.isNotEmpty && _students.isNotEmpty)
        Padding(
          padding: const EdgeInsets.fromLTRB(Metrics.gutter, 14, Metrics.gutter, 4),
          child: Wrap(spacing: 8, runSpacing: 8, children: [
            for (final t in _types)
              if ((counts[toInt(t['id'])] ?? 0) > 0 || t['kind'] == 'present' || t['kind'] == 'absent')
                _CountChip(type: t, count: counts[toInt(t['id'])] ?? 0),
          ]),
        ),
      const SizedBox(height: 10),
    ]);
  }

  Widget _studentRow(BuildContext context, Map<String, dynamic> st) {
    final id = toInt(st['student_session_id']);
    final t = _type(_marks[id]);
    final unsaved = _saved[id] == null && _waitingSince == null;
    final remark = _remarks[id] ?? '';
    final sub = [
      'No. ${st['admission_no']}',
      if (remark.isNotEmpty) remark,
    ].join(' · ');
    final row = Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 9),
      child: Row(children: [
        Avatar(url: st['photo'] as String?, name: '${st['name']}', size: 44),
        const SizedBox(width: 14),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('${st['name']}', maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyles.body.copyWith(color: Palette.label(context))),
            const SizedBox(height: 1),
            Text(sub, maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
          ]),
        ),
        const SizedBox(width: 10),
        GestureDetector(
          onTap: () => _choose(st),
          child: Padding(
            padding: const EdgeInsets.all(4),
            child:
                t == null ? MarkBadge(label: '–', kind: 'other', faint: true) : MarkBadge(label: '${t['key']}', kind: '${t['kind']}', faint: unsaved),
          ),
        ),
      ]),
    );
    return Semantics(
      button: _canSave,
      label: '${st['name']}, ${t?['type'] ?? 'not marked'}${unsaved ? ', not saved' : ''}',
      hint: _canSave ? 'Double tap to change' : null,
      excludeSemantics: true,
      child: GestureDetector(
        onLongPress: () => _choose(st),
        child: _canSave ? TapRow(onTap: () => _cycle(id), child: row) : row,
      ),
    );
  }

  Widget _saveBar(BuildContext context, double bottom) {
    final n = _students.length;
    return ClipRect(
      child: Container(
        decoration: BoxDecoration(
          color: Palette.of(context, CupertinoColors.systemBackground).withValues(alpha: 0.94),
          border: Border(top: BorderSide(color: Palette.separator(context), width: 0.33)),
        ),
        padding: EdgeInsets.fromLTRB(Metrics.gutter, 10, Metrics.gutter, 10 + bottom),
        child: WideButton(
          label: _waitingSince != null ? 'Send Again' : 'Save Attendance · $n',
          icon: CupertinoIcons.checkmark_alt,
          busy: _saving,
          onPressed: _save,
        ),
      ),
    );
  }
}

class _CountChip extends StatelessWidget {
  const _CountChip({required this.type, required this.count});

  final Map<String, dynamic> type;
  final int count;

  @override
  Widget build(BuildContext context) {
    final c = kindColor(context, '${type['kind']}');
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: ShapeDecoration(color: Palette.surface(context), shape: const StadiumBorder()),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        Container(width: 8, height: 8, decoration: BoxDecoration(color: c, shape: BoxShape.circle)),
        const SizedBox(width: 6),
        Text('$count', style: TextStyles.subheadline.merge(TextStyles.tabular).copyWith(fontWeight: FontWeight.w600, color: Palette.label(context))),
        const SizedBox(width: 4),
        Text('${type['type']}', style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
      ]),
    );
  }
}
