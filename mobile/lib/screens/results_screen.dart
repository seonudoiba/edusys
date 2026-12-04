import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:provider/provider.dart';

import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';
import '../widgets.dart';

/// Results (api/v1/results): the newest report card first and large, the earlier ones below (each opens
/// its PDF on the portal, signed in), then published CBT scores. At a higher institution: the CGPA and class
/// of degree, then each semester's courses with grades, GPA and CGPA.
class ResultsScreen extends StatelessWidget {
  const ResultsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    return FetchPage(
      title: 'Results',
      path: 'results',
      query: s.childQuery,
      trailing: const AccountButton(),
      builder: (context, data, reload) {
        final d = Map<String, dynamic>.from(data as Map);
        if (d['kind'] == 'higher') return higherResults(context, d);
        final cards = listOf(d['report_cards']);
        final cbt = listOf(d['cbt']);
        if (cards.isEmpty && cbt.isEmpty) {
          return const [
            SliverFillRemaining(
              hasScrollBody: false,
              child: Center(
                child: EmptyState(
                  icon: CupertinoIcons.doc_text,
                  title: 'No results yet',
                  message: 'Report cards and CBT scores appear here when the school publishes them.',
                ),
              ),
            ),
          ];
        }
        return [
          if (cards.isNotEmpty) SliverToBoxAdapter(child: _Latest(card: cards.first)),
          if (cards.length > 1) ...[
            const SliverToBoxAdapter(child: SectionHeader('Earlier Report Cards')),
            SliverToBoxAdapter(
              child: Rows(inset: 60, children: [
                for (final c in cards.skip(1))
                  Row2(
                    title: _title(c),
                    subtitle: '${c['session']} · ${c['class']} ${c['section']}',
                    leading: Glyph(CupertinoIcons.doc_text_fill, color: Palette.accent(context)),
                    onTap: () => openPortal(context, '${c['page']}'),
                  ),
              ]),
            ),
          ],
          if (cbt.isNotEmpty) ...[
            const SliverToBoxAdapter(child: SectionHeader('CBT Scores')),
            SliverToBoxAdapter(child: Rows(inset: 74, children: [for (final r in cbt) _CbtRow(r: r)])),
          ],
        ];
      },
    );
  }
}

String _title(Map<String, dynamic> c) => [c['term'], c['exam']].where((v) => '${v ?? ''}'.isNotEmpty).join(' · ');

class _Latest extends StatelessWidget {
  const _Latest({required this.card});

  final Map<String, dynamic> card;

  @override
  Widget build(BuildContext context) {
    final accent = Palette.accent(context);
    return Surface(
      padding: const EdgeInsets.all(20),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Glyph(CupertinoIcons.rosette, color: accent, size: 40),
          const Spacer(),
          Pill('Latest', color: accent),
        ]),
        const SizedBox(height: 16),
        Text(_title(card), style: TextStyles.title2.copyWith(color: Palette.label(context))),
        const SizedBox(height: 4),
        Text('${card['session']} · ${card['class']} ${card['section']}', style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
        const SizedBox(height: 18),
        WideButton(label: 'View Report Card', icon: CupertinoIcons.doc_richtext, onPressed: () => openPortal(context, '${card['page']}')),
      ]),
    );
  }
}

class _CbtRow extends StatelessWidget {
  const _CbtRow({required this.r});

  final Map<String, dynamic> r;

  @override
  Widget build(BuildContext context) {
    final pct = r['percentage'] == null ? null : toDouble(r['percentage']);
    final passed = r['passed'];
    final color = passed == true
        ? Palette.green(context)
        : passed == false
            ? Palette.red(context)
            : Palette.accent(context);
    final parts = <String>[
      niceDate(r['date']),
      if (r['score'] != null && r['total'] != null) '${_n(r['score'])} of ${_n(r['total'])}',
      if (r['rank'] != null) 'Position ${r['rank']}',
    ];
    return Row2(
      title: '${r['exam']}',
      subtitle: r['marking_pending'] == true ? '${parts.join(' · ')}\nSome answers are still being marked' : parts.join(' · '),
      subtitleLines: 2,
      leading: Ring(
        value: (pct ?? 0) / 100,
        color: color,
        size: 44,
        stroke: 4.5,
        child: Text(pct == null ? '–' : _n(pct.round()),
            style: TextStyles.footnote.merge(TextStyles.tabular).copyWith(fontWeight: FontWeight.w700, color: Palette.label(context))),
      ),
      trailing: passed == null ? null : Pill(passed == true ? 'Pass' : 'Fail', color: color),
    );
  }

  String _n(dynamic v) {
    final d = toDouble(v);
    return d == d.roundToDouble() ? d.toInt().toString() : d.toStringAsFixed(1);
  }
}

// ------------------------------------------------------------------ higher institutions

List<Widget> higherResults(BuildContext context, Map<String, dynamic> d) {
  final blocked = toDouble(d['blocked']);
  if (blocked > 0.004) {
    return [
      SliverFillRemaining(
        hasScrollBody: false,
        child: Center(
          child: EmptyState(
            icon: CupertinoIcons.lock_fill,
            title: 'Results Held',
            message: 'The school shows results once the fees that are due are paid (${money(blocked)} now).',
            action: CupertinoButton.filled(onPressed: () => openPortal(context, 'fees'), child: const Text('Pay Fees')),
          ),
        ),
      ),
    ];
  }
  final sems = listOf(d['semesters']);
  if (sems.isEmpty) {
    return const [
      SliverFillRemaining(
        hasScrollBody: false,
        child: Center(
          child: EmptyState(
            icon: CupertinoIcons.doc_text,
            title: 'No Results Yet',
            message: 'Your grades, GPA and CGPA show here once the school publishes each course\'s results.',
          ),
        ),
      ),
    ];
  }
  return [
    SliverToBoxAdapter(child: _CgpaCard(d: d)),
    for (final sem in sems) ...[
      SliverToBoxAdapter(child: SectionHeader('${sem['semester']} · ${sem['session']}')),
      SliverToBoxAdapter(
        child: Rows(inset: 62, children: [
          for (final c in listOf(sem['courses'])) _GradeRow(c: c),
          _SemesterTotals(sem: sem),
        ]),
      ),
    ],
    if (d['statement_page'] != null)
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(Metrics.gutter, 20, Metrics.gutter, 0),
          child: WideButton(
            label: 'Statement of Result',
            icon: CupertinoIcons.doc_richtext,
            filled: false,
            onPressed: () => openPortal(context, '${d['statement_page']}'),
          ),
        ),
      ),
  ];
}

class _CgpaCard extends StatelessWidget {
  const _CgpaCard({required this.d});

  final Map<String, dynamic> d;

  @override
  Widget build(BuildContext context) {
    final p = d['programme'] is Map ? d['programme'] as Map : const {};
    final standing = '${d['standing'] ?? ''}';
    final earned = toInt(d['earned']), needed = toInt(d['needed']);
    final (sColor, sLabel) = switch (standing) {
      'probation' => (Palette.orange(context), 'On probation'),
      'withdrawal' => (Palette.red(context), 'Advised to withdraw'),
      _ => (Palette.green(context), 'Good standing'),
    };
    return Surface(
      padding: const EdgeInsets.all(20),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        if (p.isNotEmpty) ...[
          Text('${p['name']}', style: TextStyles.headline.copyWith(color: Palette.label(context))),
          Text([p['level'], p['department']].where((v) => '${v ?? ''}'.isNotEmpty).join(' · '),
              style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
          const SizedBox(height: 16),
        ],
        const Eyebrow('CGPA'),
        const SizedBox(height: 4),
        Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
          Text(toDouble(d['cgpa']).toStringAsFixed(2), style: TextStyles.figure.copyWith(color: Palette.label(context))),
          const SizedBox(width: 12),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(bottom: 5),
              child: Text('${d['class'] ?? ''}', style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
            ),
          ),
        ]),
        const SizedBox(height: 12),
        Wrap(spacing: 8, runSpacing: 6, children: [
          if (standing.isNotEmpty) Pill(sLabel, color: sColor),
          if ('${d['carry_overs'] ?? ''}'.isNotEmpty) Pill('Carry-over: ${d['carry_overs']}', color: Palette.red(context)),
        ]),
        if (needed > 0) ...[
          const SizedBox(height: 16),
          Meter(value: (earned / needed).clamp(0.0, 1.0), color: Palette.accent(context)),
          const SizedBox(height: 6),
          Text('$earned of $needed units earned', style: TextStyles.footnote.merge(TextStyles.tabular).copyWith(color: Palette.secondary(context))),
        ],
      ]),
    );
  }
}

class _GradeRow extends StatelessWidget {
  const _GradeRow({required this.c});

  final Map<String, dynamic> c;

  @override
  Widget build(BuildContext context) {
    final status = '${c['status']}';
    final counted = status == 'normal' || status == 'absent' || status == 'malpractice';
    final color = !counted ? Palette.grey(context) : (c['passed'] == true ? Palette.green(context) : Palette.red(context));
    final note = switch (status) {
      'absent' => 'Absent',
      'malpractice' => 'Malpractice',
      'sick' => 'Sick (not counted)',
      'incomplete' => 'Incomplete (not counted)',
      _ => c['score'] == null ? '' : 'Score ${_n(c['score'])}',
    };
    return Row2(
      title: '${c['code']} · ${c['title']}',
      subtitle: ['${toInt(c['units'])} ${toInt(c['units']) == 1 ? 'unit' : 'units'}', if (note.isNotEmpty) note, if (c['carry_over'] == true) 'Carry-over']
          .join(' · '),
      leading: Container(
        width: 32,
        height: 32,
        alignment: Alignment.center,
        decoration: BoxDecoration(color: color.withValues(alpha: 0.15), borderRadius: BorderRadius.circular(8)),
        child: Text('${c['grade'] ?? ''}'.isEmpty ? '–' : '${c['grade']}',
            style: TextStyles.headline.copyWith(color: color, fontWeight: FontWeight.w700)),
      ),
    );
  }

  static String _n(dynamic v) {
    final d = toDouble(v);
    return d == d.roundToDouble() ? d.toInt().toString() : d.toStringAsFixed(1);
  }
}

class _SemesterTotals extends StatelessWidget {
  const _SemesterTotals({required this.sem});

  final Map<String, dynamic> sem;

  @override
  Widget build(BuildContext context) {
    Widget figure(String label, String value) => Expanded(
          child: Column(children: [
            Eyebrow(label),
            const SizedBox(height: 3),
            Text(value, style: TextStyles.headline.merge(TextStyles.tabular).copyWith(color: Palette.label(context))),
          ]),
        );
    String gp(dynamic v) => v == null ? '–' : toDouble(v).toStringAsFixed(2);
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 12),
      child: Row(children: [
        figure('Units', sem['units'] == null ? '–' : '${sem['units']}'),
        figure('GPA', gp(sem['gpa'])),
        figure('CGPA', gp(sem['cgpa'])),
      ]),
    );
  }
}
