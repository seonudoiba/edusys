import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:provider/provider.dart';

import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';
import '../widgets.dart';
import 'scan_screen.dart';
import 'teacher_parts.dart';

/// Classes (api/v1/classes): the classes a teacher takes attendance for, theirs first, with today's progress;
/// the scanner for ID cards at the top. Registers saved offline are sent when this screen opens.
class ClassesScreen extends StatefulWidget {
  const ClassesScreen({super.key});

  @override
  State<ClassesScreen> createState() => _ClassesScreenState();
}

class _ClassesScreenState extends State<ClassesScreen> {
  int _round = 0; // a new round fetches again (after saving, scanning, sending what waited)
  String _query = '';

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _flush());
  }

  void _again() => setState(() => _round++);

  Future<void> _flush() async {
    final s = context.read<Session>();
    if (s.pending.isEmpty) return;
    final sent = await s.sendPending();
    if (!mounted) return;
    if (sent > 0) _again();
    final note = s.pendingNote;
    if (note != null) {
      s.pendingNote = null;
      await showNote(context, 'Attendance Not Sent', note);
    }
  }

  Future<void> _scan(List<Map<String, dynamic>> types) async {
    await Navigator.of(context, rootNavigator: true).push(CupertinoPageRoute<void>(
      fullscreenDialog: true,
      builder: (_) => ScanScreen(types: types),
    ));
    if (mounted) _again();
  }

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    final known = s.cached('classes')?.data;
    final canScan = known is Map && known['can'] is Map && (known['can'] as Map)['scan'] == true;
    return FetchPage(
      key: ValueKey(_round),
      title: 'Classes',
      path: 'classes',
      trailing: Row(mainAxisSize: MainAxisSize.min, children: [
        if (canScan)
          CupertinoButton(
            padding: EdgeInsets.zero,
            minimumSize: const Size(44, 44),
            onPressed: () => _scan(listOf((known)['qr_types'])),
            child: const Icon(CupertinoIcons.qrcode_viewfinder, size: 26, semanticLabel: 'Scan ID cards'),
          ),
        const AccountButton(),
      ]),
      builder: (context, data, reload) {
        final d = Map<String, dynamic>.from(data as Map);
        final all = listOf(d['classes']);
        final q = _query.trim().toLowerCase();
        final shown = q.isEmpty ? all : all.where((c) => classLabel(c).toLowerCase().contains(q)).toList();
        final mine = shown.where((c) => c['mine'] == true).toList();
        final others = shown.where((c) => c['mine'] != true).toList();
        return [
          if (d['mode'] == 'period')
            SliverToBoxAdapter(
              child: Surface(
                margin: const EdgeInsets.fromLTRB(Metrics.gutter, Metrics.gap, Metrics.gutter, 0),
                child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Icon(CupertinoIcons.info_circle_fill, color: Palette.blue(context), size: 22),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      'The school takes attendance per period. You can see registers here; take attendance on the website for now.',
                      style: TextStyles.subheadline.copyWith(color: Palette.secondary(context)),
                    ),
                  ),
                ]),
              ),
            ),
          if (all.isEmpty)
            SliverFillRemaining(
              hasScrollBody: false,
              child: Center(
                child: EmptyState(
                  icon: CupertinoIcons.person_3,
                  title: 'No Classes',
                  message: (d['can'] is Map && (d['can'] as Map)['attendance'] == true)
                      ? 'No classes are set up for this session yet.'
                      : 'Your role doesn\'t include student attendance. Ask the school\'s admin if it should.',
                ),
              ),
            )
          else ...[
            if (all.length > 8)
              SliverToBoxAdapter(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(Metrics.gutter, 4, Metrics.gutter, 0),
                  child: CupertinoSearchTextField(
                    placeholder: 'Find a class',
                    onChanged: (v) => setState(() => _query = v),
                  ),
                ),
              ),
            if (mine.isNotEmpty) ...[
              const SliverToBoxAdapter(child: SectionHeader('My Classes')),
              SliverToBoxAdapter(
                child: Rows(inset: 60, children: [for (final c in mine) ClassRow(c: c, previous: 'Classes', onSaved: _again)]),
              ),
            ],
            if (others.isNotEmpty) ...[
              SliverToBoxAdapter(child: SectionHeader(mine.isEmpty && q.isEmpty ? 'Classes' : 'All Classes')),
              SliverToBoxAdapter(
                child: Rows(inset: 60, children: [for (final c in others) ClassRow(c: c, previous: 'Classes', onSaved: _again)]),
              ),
            ],
            if (shown.isEmpty)
              SliverToBoxAdapter(
                child: Padding(
                  padding: const EdgeInsets.all(32),
                  child: Text('No class matches “$_query”.',
                      textAlign: TextAlign.center, style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
                ),
              ),
          ],
        ];
      },
    );
  }
}
