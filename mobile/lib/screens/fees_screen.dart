import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:provider/provider.dart';

import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';
import '../widgets.dart';
import 'home_screen.dart' show Amount;

/// Fees (api/v1/fees): what is owed and how much of the session's fees is paid, each fee with its
/// payments. Paying opens the portal's fees page signed in (Pay all dues, the school's gateways, receipts).
class FeesScreen extends StatelessWidget {
  const FeesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    return FetchPage(
      title: 'Fees',
      path: 'fees',
      query: s.childQuery,
      trailing: const AccountButton(),
      builder: (context, data, reload) {
        final d = Map<String, dynamic>.from(data as Map);
        final symbol = '${d['currency_symbol'] ?? ''}';
        final items = listOf(d['items']);
        final open = items.where((f) => f['status'] != 'paid').toList();
        final paid = items.where((f) => f['status'] == 'paid').toList();
        return [
          SliverToBoxAdapter(child: _Summary(d: d, items: items, symbol: symbol)),
          if (items.isEmpty)
            const SliverToBoxAdapter(
              child: EmptyState(icon: CupertinoIcons.creditcard, title: 'No fees', message: 'No fees have been set for this session.'),
            ),
          if (open.isNotEmpty) ...[
            const SliverToBoxAdapter(child: SectionHeader('To Pay')),
            SliverToBoxAdapter(child: Rows(inset: 62, children: [for (final f in open) _FeeRow(fee: f, symbol: symbol)])),
          ],
          if (paid.isNotEmpty) ...[
            const SliverToBoxAdapter(child: SectionHeader('Paid')),
            SliverToBoxAdapter(child: Rows(inset: 62, children: [for (final f in paid) _FeeRow(fee: f, symbol: symbol)])),
          ],
        ];
      },
    );
  }
}

class _Summary extends StatelessWidget {
  const _Summary({required this.d, required this.items, required this.symbol});

  final Map<String, dynamic> d;
  final List<Map<String, dynamic>> items;
  final String symbol;

  @override
  Widget build(BuildContext context) {
    final total = toDouble(d['total']);
    final online = d['online_payment'] == true;
    final offline = d['offline_payment'] == true;
    var due = 0.0, paid = 0.0;
    for (final f in items) {
      due += toDouble(f['amount']) - toDouble(f['discount']);
      paid += toDouble(f['paid']);
    }
    final share = due > 0 ? paid / due : 1.0;
    final accent = Palette.accent(context);
    return Surface(
      padding: const EdgeInsets.fromLTRB(20, 22, 20, 20),
      child: Column(children: [
        const Eyebrow('Balance due'),
        const SizedBox(height: 8),
        Amount(value: total, symbol: symbol, color: total > 0.004 ? null : Palette.green(context)),
        if (toDouble(d['fine']) > 0) ...[
          const SizedBox(height: 4),
          Text('${money(d['owing'], symbol)} fees and ${money(d['fine'], symbol)} fine',
              style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
        ],
        if (due > 0) ...[
          const SizedBox(height: 18),
          Meter(value: share, color: total > 0.004 ? accent : Palette.green(context)),
          const SizedBox(height: 8),
          Text(
            '${money(paid, symbol)} paid of ${money(due, symbol)}',
            textAlign: TextAlign.center,
            style: TextStyles.footnote.merge(TextStyles.tabular).copyWith(color: Palette.secondary(context)),
          ),
        ],
        if (d['locked'] == true) ...[
          const SizedBox(height: 14),
          Row(children: [
            Icon(CupertinoIcons.lock_fill, size: 15, color: Palette.red(context)),
            const SizedBox(width: 6),
            Expanded(
              child: Text('The rest of the app is locked until overdue fees are paid.',
                  style: TextStyles.footnote.copyWith(color: Palette.red(context))),
            ),
          ]),
        ],
        const SizedBox(height: 20),
        if (total > 0.004 && (online || offline))
          WideButton(
            label: online ? 'Pay Now' : 'Pay by Bank Transfer',
            icon: CupertinoIcons.creditcard_fill,
            onPressed: () => openPortal(context, 'fees'),
          ),
        if (total > 0.004 && (online || offline)) const SizedBox(height: 10),
        WideButton(label: 'Receipts', filled: false, icon: CupertinoIcons.doc_plaintext, onPressed: () => openPortal(context, 'fees')),
        const SizedBox(height: 12),
        Text(
          total <= 0.004
              ? 'Thank you. Every fee for this session is paid.'
              : online
                  ? 'Pay all of it or part, on the school\'s secure payment page.'
                  : offline
                      ? 'The school\'s bank details are on the payment page.'
                      : 'Pay at the school\'s office.',
          textAlign: TextAlign.center,
          style: TextStyles.footnote.copyWith(color: Palette.secondary(context)),
        ),
      ]),
    );
  }
}

/// A fee's state, in words and colour.
(String, Color) feeStatus(BuildContext context, Map<String, dynamic> f) {
  final status = '${f['status']}';
  if (status == 'paid') return ('Paid', Palette.green(context));
  if (f['overdue'] == true) return ('Overdue', Palette.red(context));
  if (status == 'partial') return ('Part paid', Palette.orange(context));
  return ('Unpaid', Palette.grey(context));
}

class _FeeRow extends StatelessWidget {
  const _FeeRow({required this.fee, required this.symbol});

  final Map<String, dynamic> fee;
  final String symbol;

  @override
  Widget build(BuildContext context) {
    final (label, color) = feeStatus(context, fee);
    final net = toDouble(fee['amount']) - toDouble(fee['discount']);
    final share = net > 0 ? toDouble(fee['paid']) / net : 1.0;
    final isPaid = fee['status'] == 'paid';
    final balance = toDouble(fee['balance']) + toDouble(fee['fine']);
    final due = fee['due_date'] != null ? 'Due ${niceDate(fee['due_date'])}' : null;
    return Row2(
      title: '${fee['name']}',
      subtitle: isPaid ? label : [label, if (due != null) due].join(' · '),
      leading: Ring(
        value: share,
        color: color,
        size: 32,
        stroke: 3.5,
        child: isPaid ? Icon(CupertinoIcons.checkmark, size: 14, color: color) : null,
      ),
      trailing: Text(
        money(isPaid ? fee['amount'] : balance, symbol),
        style: TextStyles.headline.merge(TextStyles.tabular).copyWith(color: isPaid ? Palette.secondary(context) : Palette.label(context)),
      ),
      onTap: () => _showFee(context, fee, symbol),
    );
  }
}

void _showFee(BuildContext context, Map<String, dynamic> fee, String symbol) {
  showCupertinoSheet<void>(
    context: context,
    scrollableBuilder: (context, controller) => _FeeSheet(fee: fee, symbol: symbol, controller: controller),
  );
}

class _FeeSheet extends StatelessWidget {
  const _FeeSheet({required this.fee, required this.symbol, required this.controller});

  final Map<String, dynamic> fee;
  final String symbol;
  final ScrollController controller;

  @override
  Widget build(BuildContext context) {
    final (label, color) = feeStatus(context, fee);
    final payments = listOf(fee['payments']);
    final balance = toDouble(fee['balance']) + toDouble(fee['fine']);
    return CupertinoPageScaffold(
      backgroundColor: Palette.background(context),
      navigationBar: CupertinoNavigationBar(
        middle: const Text('Fee'),
        automaticallyImplyLeading: false,
        border: null,
        backgroundColor: Palette.background(context), // opaque: the content starts below the bar
        trailing: CupertinoButton(
          padding: EdgeInsets.zero,
          onPressed: () => Navigator.pop(context),
          child: const Text('Done', style: TextStyle(fontWeight: FontWeight.w600)),
        ),
      ),
      child: ListView(
        controller: controller,
        padding: const EdgeInsets.only(top: 12, bottom: 40),
        children: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 24),
            child: Column(children: [
              Text('${fee['name']}', textAlign: TextAlign.center, style: TextStyles.title2.copyWith(color: Palette.label(context))),
              const SizedBox(height: 8),
              Pill(label, color: color),
              const SizedBox(height: 18),
              Eyebrow(balance > 0.004 ? 'Left to pay' : 'Amount'),
              const SizedBox(height: 6),
              Amount(value: balance > 0.004 ? balance : toDouble(fee['amount']), symbol: symbol),
              if (fee['due_date'] != null) ...[
                const SizedBox(height: 4),
                Text('Due ${niceDate(fee['due_date'])}', style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
              ],
            ]),
          ),
          const SizedBox(height: 24),
          Rows(children: [
            _KV('Amount', money(fee['amount'], symbol)),
            if (toDouble(fee['discount']) > 0) _KV('Discount', '− ${money(fee['discount'], symbol)}'),
            _KV('Paid', money(fee['paid'], symbol)),
            if (toDouble(fee['fine']) > 0) _KV('Fine', money(fee['fine'], symbol)),
            _KV('Balance', money(fee['balance'], symbol), strong: true),
          ]),
          if (payments.isNotEmpty) ...[
            const SectionHeader('Payments'),
            Rows(inset: 60, children: [
              for (final p in payments)
                Row2(
                  title: money(p['amount'], symbol),
                  titleStyle: TextStyles.headline.merge(TextStyles.tabular),
                  subtitle: [niceDate(p['date']), if ('${p['mode'] ?? ''}'.isNotEmpty) '${p['mode']}'].join(' · '),
                  leading: Glyph(CupertinoIcons.checkmark_alt, color: Palette.green(context)),
                  trailing: '${p['receipt'] ?? ''}'.isNotEmpty
                      ? Text('#${p['receipt']}', style: TextStyles.footnote.copyWith(color: Palette.tertiary(context)))
                      : null,
                ),
            ]),
          ],
          if (balance > 0.004) ...[
            const SizedBox(height: 28),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: Metrics.gutter),
              child: WideButton(label: 'Pay', icon: CupertinoIcons.creditcard_fill, onPressed: () => openPortal(context, 'fees')),
            ),
          ],
        ],
      ),
    );
  }
}

/// A label and its value, as in iOS Settings' detail rows.
class _KV extends StatelessWidget {
  const _KV(this.label, this.value, {this.strong = false});

  final String label;
  final String value;
  final bool strong;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Row(children: [
        Expanded(child: Text(label, style: (strong ? TextStyles.headline : TextStyles.body).copyWith(color: Palette.label(context)))),
        Text(value,
            style: (strong ? TextStyles.headline : TextStyles.body)
                .merge(TextStyles.tabular)
                .copyWith(color: strong ? Palette.label(context) : Palette.secondary(context))),
      ]),
    );
  }
}
