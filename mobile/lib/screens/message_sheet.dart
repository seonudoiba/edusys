import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../models.dart';
import '../session.dart';
import '../ui/theme.dart';
import 'teacher_parts.dart';

/// A message to a class's parents or students (api/v1/classes/message): in the EduSYS app (free, a notification
/// on their phones), and when the school has SMS, also as a text to every number on record. Sending asks once
/// more with the class named, and says what texts cost.
Future<void> showMessageSheet(BuildContext context, Map<String, dynamic> classInfo) {
  return showCupertinoSheet<void>(
    context: context,
    scrollableBuilder: (context, controller) => _MessageSheet(classInfo: classInfo, controller: controller),
  );
}

class _MessageSheet extends StatefulWidget {
  const _MessageSheet({required this.classInfo, required this.controller});

  final Map<String, dynamic> classInfo;
  final ScrollController controller;

  @override
  State<_MessageSheet> createState() => _MessageSheetState();
}

class _MessageSheetState extends State<_MessageSheet> {
  final _text = TextEditingController();
  String _to = 'parents';
  bool _sending = false;
  bool _sms = false;

  static const _max = 480;

  /// The school has SMS and this person may text (api/v1/classes can.sms, kept by the Shell).
  bool get _canText {
    final c = context.read<Session>().cached('classes')?.data;
    return c is Map && c['can'] is Map && (c['can'] as Map)['sms'] == true;
  }

  @override
  void initState() {
    super.initState();
    _text.addListener(() => setState(() {}));
  }

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  int get _texts => _text.text.isEmpty ? 0 : (_text.text.length / 160).ceil();

  Future<void> _send() async {
    final label = classLabel(widget.classInfo);
    final who = _to == 'parents' ? 'parent' : 'student';
    final sure = await showCupertinoDialog<bool>(
      context: context,
      builder: (ctx) => CupertinoAlertDialog(
        title: Text('Send to the $_to of $label?'),
        content: Text(_sms
            ? 'Every $who who uses the EduSYS app gets it there, and every $who with a phone number on record gets a text '
                '(${_texts == 1 ? 'one text' : '$_texts texts'} each) from the school\'s SMS account.'
            : 'Every $who who uses the EduSYS app gets it as a notification.'),
        actions: [
          CupertinoDialogAction(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          CupertinoDialogAction(isDefaultAction: true, onPressed: () => Navigator.pop(ctx, true), child: const Text('Send')),
        ],
      ),
    );
    if (sure != true || !mounted) return;
    final s = context.read<Session>();
    setState(() => _sending = true);
    try {
      final d = await s.api!.post('classes/message', {
        'class_id': widget.classInfo['class_id'],
        'section_id': widget.classInfo['section_id'],
        'to': _to,
        'message': _text.text.trim(),
        if (_sms) 'sms': true,
      }) as Map;
      HapticFeedback.mediumImpact();
      if (!mounted) return;
      setState(() => _sending = false);
      final inApp = toInt(d['in_app']);
      final sent = toInt(d['sent']);
      final all = toInt(d['recipients']);
      final who = _to == 'parents' ? 'parent' : 'student';
      final lines = [
        inApp == 0 ? 'No ${who}s of this class use the app yet.' : 'In the app: $inApp ${inApp == 1 ? who : '${who}s'}.',
        if (_sms) sent == all ? 'Texts: $all ${all == 1 ? 'phone' : 'phones'}.' : 'Texts: $sent of $all phones (the SMS account refused the others).',
      ];
      await showNote(context, 'Sent', lines.join('\n'));
      if (mounted) Navigator.of(context).pop();
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _sending = false);
      HapticFeedback.heavyImpact();
      await showNote(context, e.offline ? 'You\'re Offline' : 'Not Sent', e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final ready = _text.text.trim().isNotEmpty && _text.text.length <= _max && !_sending;
    final count = _text.text.length;
    return CupertinoPageScaffold(
      backgroundColor: Palette.background(context),
      navigationBar: CupertinoNavigationBar(
        automaticallyImplyLeading: false,
        backgroundColor: Palette.background(context),
        border: null,
        leading: CupertinoButton(padding: EdgeInsets.zero, onPressed: () => Navigator.of(context).pop(), child: const Text('Cancel')),
        middle: Text(classLabel(widget.classInfo)),
        trailing: _sending
            ? const CupertinoActivityIndicator()
            : CupertinoButton(
                padding: EdgeInsets.zero,
                onPressed: ready ? _send : null,
                child: const Text('Send', style: TextStyle(fontWeight: FontWeight.w600)),
              ),
      ),
      child: SafeArea(
        child: ListView(controller: widget.controller, padding: const EdgeInsets.fromLTRB(Metrics.gutter, 12, Metrics.gutter, 24), children: [
          SizedBox(
            width: double.infinity,
            child: CupertinoSlidingSegmentedControl<String>(
              groupValue: _to,
              onValueChanged: (v) => setState(() => _to = v ?? _to),
              children: const {
                'parents': Padding(padding: EdgeInsets.symmetric(vertical: 6), child: Text('Parents')),
                'students': Padding(padding: EdgeInsets.symmetric(vertical: 6), child: Text('Students')),
              },
            ),
          ),
          const SizedBox(height: 16),
          CupertinoTextField(
            controller: _text,
            autofocus: true,
            minLines: 6,
            maxLines: 12,
            maxLength: _max,
            textCapitalization: TextCapitalization.sentences,
            placeholder: _to == 'parents' ? 'e.g. Parents of ${classLabel(widget.classInfo)}: the class trip is on Friday…' : 'Message',
            padding: const EdgeInsets.all(14),
            style: TextStyles.body.copyWith(color: Palette.label(context)),
            decoration: BoxDecoration(color: Palette.surface(context), borderRadius: BorderRadius.circular(Metrics.radius)),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
            child: Row(children: [
              Expanded(
                child: Text(
                  _sms ? 'In the app, and as a text from the school\'s number.' : 'In the EduSYS app, free.',
                  style: TextStyles.footnote.copyWith(color: Palette.secondary(context)),
                ),
              ),
              Text(
                count == 0 ? '' : (_sms ? '$count / $_max · ${_texts == 1 ? '1 text' : '$_texts texts'}' : '$count / $_max'),
                style: TextStyles.footnote.merge(TextStyles.tabular).copyWith(color: Palette.secondary(context)),
              ),
            ]),
          ),
          if (_canText) ...[
            const SizedBox(height: 20),
            Rows(children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 12, 8),
                child: Row(children: [
                  Expanded(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Text('Also Send as a Text', style: TextStyles.body.copyWith(color: Palette.label(context))),
                      Text('Reaches those without the app. Costs the school per text.',
                          style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
                    ]),
                  ),
                  CupertinoSwitch(value: _sms, onChanged: (v) => setState(() => _sms = v)),
                ]),
              ),
            ]),
          ],
        ]),
      ),
    );
  }
}
