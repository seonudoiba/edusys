import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:provider/provider.dart';

import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';
import '../widgets.dart';

/// Results (api/v1/results): the newest report card first and large, the earlier ones below (each opens
/// its PDF on the portal, signed in), then published CBT scores.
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
