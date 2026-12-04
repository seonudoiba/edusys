import 'package:barcode_widget/barcode_widget.dart';
import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';
import '../widgets.dart';

/// The student's ID card (api/v1/idcard) as a Wallet pass: the school's colour and logo, the photo, the
/// fields the school's design shows, and the code QR Code Attendance scans on a white strip.
/// Printing or a PDF: the portal's My ID Card, signed in.
class IdcardScreen extends StatelessWidget {
  const IdcardScreen({super.key, this.previous});

  final String? previous;

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    return FetchPage(
      title: 'ID Card',
      large: false,
      previousPageTitle: previous,
      path: 'idcard',
      query: s.childQuery,
      trailing: CupertinoButton(
        padding: EdgeInsets.zero,
        onPressed: () => openPortal(context, 'idcard'),
        child: const Icon(CupertinoIcons.printer),
      ),
      builder: (context, data, reload) => [
        SliverToBoxAdapter(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 0),
            child: Center(
              child: ConstrainedBox(constraints: const BoxConstraints(maxWidth: 380), child: _Pass(d: Map<String, dynamic>.from(data as Map))),
            ),
          ),
        ),
        SliverToBoxAdapter(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(40, 20, 40, 0),
            child: Text(
              'Show this card at the gate, in class or in the exam hall. Turn up the brightness if the scanner can\'t read it.',
              textAlign: TextAlign.center,
              style: TextStyles.footnote.copyWith(color: Palette.secondary(context)),
            ),
          ),
        ),
        SliverToBoxAdapter(
          child: Center(
            child: CupertinoButton(
              onPressed: () => openPortal(context, 'idcard'),
              child: const Text('Print or Save as PDF'),
            ),
          ),
        ),
      ],
    );
  }
}

class _Pass extends StatelessWidget {
  const _Pass({required this.d});

  final Map<String, dynamic> d;

  @override
  Widget build(BuildContext context) {
    final design = Map<String, dynamic>.from((d['design'] as Map?) ?? const {});
    final school = Map<String, dynamic>.from((d['school'] as Map?) ?? const {});
    final student = Map<String, dynamic>.from((d['student'] as Map?) ?? const {});
    final rows = (d['rows'] is List ? d['rows'] as List : const []).whereType<List>().where((r) => r.length >= 2).toList();
    final code = d['code'] is Map ? Map<String, dynamic>.from(d['code'] as Map) : null;
    final base = parseColor('${design['color']}') ?? const Color(0xFF1E3A8A);
    final ink = base.computeLuminance() > 0.45 ? const Color(0xFF111111) : CupertinoColors.white;
    final soft = ink.withValues(alpha: 0.72);

    Widget field(String label, String value) => Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(label.toUpperCase(), style: TextStyles.caption2.copyWith(color: soft, fontWeight: FontWeight.w600, letterSpacing: 0.6)),
          const SizedBox(height: 2),
          Text(value, maxLines: 2, overflow: TextOverflow.ellipsis, style: TextStyles.subheadline.copyWith(color: ink, fontWeight: FontWeight.w600)),
        ]);

    final top = Padding(
      padding: const EdgeInsets.fromLTRB(18, 16, 18, 0),
      child: Row(children: [
        if (design['logo'] != null)
          Padding(
            padding: const EdgeInsets.only(right: 10),
            child: Image.network('${design['logo']}', height: 34, errorBuilder: (_, __, ___) => const SizedBox.shrink()),
          ),
        Expanded(
          child: Text('${school['name'] ?? ''}',
              maxLines: 2, overflow: TextOverflow.ellipsis, style: TextStyles.subheadline.copyWith(color: ink, fontWeight: FontWeight.w700)),
        ),
        const SizedBox(width: 8),
        Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
          Text('SESSION', style: TextStyles.caption2.copyWith(color: soft, fontWeight: FontWeight.w600, letterSpacing: 0.6)),
          Text('${d['session'] ?? ''}', style: TextStyles.subheadline.copyWith(color: ink, fontWeight: FontWeight.w600)),
        ]),
      ]),
    );

    final photo = ClipRSuperellipse(
      borderRadius: BorderRadius.circular(14),
      child: Container(
        width: 92,
        height: 110,
        color: ink.withValues(alpha: 0.12),
        child: student['photo'] != null
            ? Image.network('${student['photo']}',
                fit: BoxFit.cover, errorBuilder: (_, __, ___) => Icon(CupertinoIcons.person_fill, size: 48, color: soft))
            : Icon(CupertinoIcons.person_fill, size: 48, color: soft),
      ),
    );

    final middle = Padding(
      padding: const EdgeInsets.fromLTRB(18, 18, 18, 18),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        photo,
        const SizedBox(width: 16),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('${design['title'] ?? 'Student Identity Card'}'.toUpperCase(),
                style: TextStyles.caption2.copyWith(color: soft, fontWeight: FontWeight.w600, letterSpacing: 0.6)),
            const SizedBox(height: 4),
            Text('${student['name'] ?? ''}', style: TextStyles.title3.copyWith(color: ink, fontWeight: FontWeight.w700, height: 1.15)),
          ]),
        ),
      ]),
    );

    final grid = rows.isEmpty
        ? const SizedBox.shrink()
        : Padding(
            padding: const EdgeInsets.fromLTRB(18, 0, 18, 18),
            child: LayoutBuilder(
              builder: (context, c) => Wrap(
                spacing: 16,
                runSpacing: 12,
                children: [
                  for (final r in rows) SizedBox(width: (c.maxWidth - 16) / 2, child: field('${r[0]}', '${r[1]}')),
                ],
              ),
            ),
          );

    Widget? strip;
    if (code != null && '${code['value'] ?? ''}'.isNotEmpty) {
      final qr = code['type'] != 'barcode';
      strip = Container(
        color: CupertinoColors.white,
        padding: const EdgeInsets.fromLTRB(18, 18, 18, 14),
        child: Column(children: [
          BarcodeWidget(
            barcode: qr ? Barcode.qrCode() : Barcode.code128(),
            data: '${code['value']}',
            width: qr ? 150 : 260,
            height: qr ? 150 : 70,
            drawText: false,
            color: const Color(0xFF000000),
            errorBuilder: (context, error) => Text('${code['value']}'),
          ),
          const SizedBox(height: 8),
          Text('${code['value']}',
              style: const TextStyle(fontSize: 13, letterSpacing: 1.2, color: Color(0xFF3C3C43), fontFeatures: [FontFeature.tabularFigures()])),
        ]),
      );
    }

    return GestureDetector(
      onLongPress: code == null
          ? null
          : () {
              Clipboard.setData(ClipboardData(text: '${code['value']}'));
              HapticFeedback.mediumImpact();
            },
      child: DecoratedBox(
        decoration: ShapeDecoration(
          shape: continuous(22),
          shadows: [BoxShadow(color: base.withValues(alpha: 0.35), blurRadius: 30, offset: const Offset(0, 14))],
        ),
        child: ClipRSuperellipse(
          borderRadius: BorderRadius.circular(22),
          child: DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(begin: Alignment.topLeft, end: Alignment.bottomRight, colors: [base, deepen(base, 0.12)]),
            ),
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [top, middle, grid, if (strip != null) strip]),
          ),
        ),
      ),
    );
  }
}
