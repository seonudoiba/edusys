import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../models.dart';
import '../session.dart';
import '../ui/theme.dart';
import 'teacher_parts.dart';

/// Scanning students' ID cards at the gate or the classroom door (api/v1/classes/scan), as the website's QR
/// Code Attendance: each card read marks the student for today with the type chosen below (Present by
/// default), and says so with the student's photo. A card already marked today is left as it is.
class ScanScreen extends StatefulWidget {
  const ScanScreen({super.key, this.types = const [], this.lecture, this.camera});

  /// The attendance types for scanning (api/v1/classes qr_types).
  final List<Map<String, dynamic>> types;

  /// A lecture at a higher institution instead (api/v1/lectures/scan): course_id, code, held_on, start.
  /// The card's matric number marks the student present in that lecture.
  final Map<String, dynamic>? lecture;

  /// The camera, calling back with each code read (a stand-in in tests).
  final Widget Function(BuildContext context, void Function(String code) onCode)? camera;

  @override
  State<ScanScreen> createState() => _ScanScreenState();
}

enum _Outcome { marked, already, problem }

class _Result {
  _Result(this.outcome, this.title, this.detail, {this.student});

  final _Outcome outcome;
  final String title;
  final String detail;
  final Map<String, dynamic>? student;
}

class _ScanScreenState extends State<ScanScreen> {
  MobileScannerController? _controller;
  int? _type;
  bool _busy = false;
  bool _torch = false;
  _Result? _last;
  int _marked = 0;
  final Map<String, DateTime> _recent = {}; // a card held in front of the camera is read many times a second

  @override
  void initState() {
    super.initState();
    final present = widget.types.where((t) => t['kind'] == 'present');
    _type = toInt((present.isNotEmpty ? present.first : (widget.types.isNotEmpty ? widget.types.first : const {'id': 0}))['id']);
    if (widget.camera == null) {
      _controller = MobileScannerController(detectionSpeed: DetectionSpeed.noDuplicates, formats: const [BarcodeFormat.all]);
    }
  }

  @override
  void dispose() {
    _controller?.dispose();
    super.dispose();
  }

  Future<void> _onCode(String raw) async {
    final code = raw.trim();
    if (code.isEmpty || _busy) return;
    final seen = _recent[code];
    if (seen != null && DateTime.now().difference(seen) < const Duration(seconds: 4)) return;
    _recent[code] = DateTime.now();
    setState(() => _busy = true);
    final s = context.read<Session>();
    try {
      final l = widget.lecture;
      if (l != null) {
        final d = Map<String, dynamic>.from(await s.api!.post('lectures/scan', {
          'code': code,
          'course_id': l['course_id'],
          if (l['held_on'] != null) 'held_on': l['held_on'],
          if (l['start'] != null) 'start': l['start'],
        }) as Map);
        final st = Map<String, dynamic>.from(d['student'] as Map);
        final where = '${l['code']} · ${st['matric']}';
        if (d['again'] != true) {
          HapticFeedback.mediumImpact();
          _marked++;
          _last = _Result(_Outcome.marked, '${st['name']}', 'Present · $where', student: st);
        } else {
          HapticFeedback.selectionClick();
          _last = _Result(_Outcome.already, '${st['name']}', 'Already present · $where', student: st);
        }
        if (mounted) setState(() => _busy = false);
        return;
      }
      final d = Map<String, dynamic>.from(await s.api!.post('classes/scan', {'code': code, 'type_id': _type}) as Map);
      final st = Map<String, dynamic>.from(d['student'] as Map);
      final where = '${st['class']} ${st['section']} · No. ${st['admission_no']}';
      if (d['saved'] == true) {
        HapticFeedback.mediumImpact();
        _marked++;
        _last = _Result(_Outcome.marked, '${st['name']}', 'Marked ${d['marked_as']} · $where', student: st);
      } else {
        HapticFeedback.selectionClick();
        _last = _Result(_Outcome.already, '${st['name']}', 'Already marked ${d['marked_as']} today · $where', student: st);
      }
    } on ApiException catch (e) {
      HapticFeedback.heavyImpact();
      _last = _Result(_Outcome.problem, e.offline ? 'You\'re offline' : (e.code == 'unknown_card' ? 'Card not recognised' : 'Not marked'), e.message);
      _recent.remove(code); // let them try the same card again at once
    }
    if (mounted) setState(() => _busy = false);
  }

  Future<void> _typeNumber() async {
    final field = TextEditingController();
    final code = await showCupertinoDialog<String>(
      context: context,
      builder: (ctx) => CupertinoAlertDialog(
        title: Text(widget.lecture != null ? 'Matric Number' : 'Admission Number'),
        content: Padding(
          padding: const EdgeInsets.only(top: 12),
          child: CupertinoTextField(controller: field, autofocus: true, placeholder: 'From the card', textInputAction: TextInputAction.done),
        ),
        actions: [
          CupertinoDialogAction(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
          CupertinoDialogAction(isDefaultAction: true, onPressed: () => Navigator.pop(ctx, field.text), child: const Text('Mark')),
        ],
      ),
    );
    if (code != null && code.trim().isNotEmpty) {
      _recent.remove(code.trim());
      await _onCode(code);
    }
  }

  @override
  Widget build(BuildContext context) {
    final camera = widget.camera?.call(context, _onCode) ??
        MobileScanner(
          controller: _controller,
          onDetect: (capture) {
            for (final b in capture.barcodes) {
              final v = b.rawValue;
              if (v != null && v.isNotEmpty) {
                _onCode(v);
                break;
              }
            }
          },
          errorBuilder: (context, error) => _CameraProblem(error: error),
        );
    return CupertinoTheme(
      data: CupertinoTheme.of(context).copyWith(brightness: Brightness.dark),
      child: CupertinoPageScaffold(
        backgroundColor: const Color(0xFF000000),
        child: Stack(fit: StackFit.expand, children: [
          camera,
          const IgnorePointer(child: CustomPaint(painter: _Viewfinder())),
          // top: close, title, torch
          Positioned(
            top: 0,
            left: 0,
            right: 0,
            child: SafeArea(
              bottom: false,
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 8),
                child: Row(children: [
                  _RoundButton(icon: CupertinoIcons.xmark, label: 'Close', onTap: () => Navigator.of(context).pop()),
                  const Spacer(),
                  Column(children: [
                    Text(widget.lecture != null ? 'Scan · ${widget.lecture!['code']}' : 'Scan ID Cards', style: const TextStyle(color: CupertinoColors.white, fontSize: 17, fontWeight: FontWeight.w600)),
                    if (_marked > 0)
                      Text('$_marked marked', style: TextStyles.footnote.merge(TextStyles.tabular).copyWith(color: const Color(0xCCFFFFFF))),
                  ]),
                  const Spacer(),
                  if (_controller != null)
                    _RoundButton(
                      icon: _torch ? CupertinoIcons.bolt_fill : CupertinoIcons.bolt_slash_fill,
                      label: _torch ? 'Torch off' : 'Torch on',
                      onTap: () {
                        _controller!.toggleTorch();
                        setState(() => _torch = !_torch);
                      },
                    )
                  else
                    const SizedBox(width: 44),
                ]),
              ),
            ),
          ),
          // bottom: the last card, the type, typing a number
          Positioned(left: 0, right: 0, bottom: 0, child: _panel(context)),
        ]),
      ),
    );
  }

  Widget _panel(BuildContext context) {
    final bottom = MediaQuery.paddingOf(context).bottom;
    return Container(
      padding: EdgeInsets.fromLTRB(Metrics.gutter, 14, Metrics.gutter, 12 + bottom),
      decoration: const BoxDecoration(
        color: Color(0xF21C1C1E),
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        AnimatedSwitcher(
          duration: const Duration(milliseconds: 220),
          child: KeyedSubtree(key: ValueKey(_last), child: _resultCard(context)),
        ),
        const SizedBox(height: 14),
        if (widget.lecture == null && widget.types.length > 1) ...[
          Text('MARK AS', style: TextStyles.eyebrow.copyWith(color: const Color(0x99EBEBF5))),
          const SizedBox(height: 8),
          CupertinoSlidingSegmentedControl<int>(
            groupValue: _type,
            onValueChanged: (v) => setState(() => _type = v ?? _type),
            children: {
              for (final t in widget.types)
                toInt(t['id']): Padding(
                  padding: const EdgeInsets.symmetric(vertical: 6),
                  child: Text('${t['type']}', maxLines: 1, style: const TextStyle(color: CupertinoColors.white, fontSize: 15)),
                ),
            },
          ),
          const SizedBox(height: 10),
        ],
        CupertinoButton(
          onPressed: _typeNumber,
          child: Row(mainAxisSize: MainAxisSize.min, children: [
            const Icon(CupertinoIcons.keyboard, size: 20),
            const SizedBox(width: 8),
            Flexible(child: Text(widget.lecture != null ? 'Type a Matric Number' : 'Type an Admission Number', maxLines: 1, overflow: TextOverflow.ellipsis)),
          ]),
        ),
      ]),
    );
  }

  Widget _resultCard(BuildContext context) {
    final r = _last;
    if (_busy && r == null) {
      return const SizedBox(height: 64, child: Center(child: CupertinoActivityIndicator()));
    }
    if (r == null) {
      return SizedBox(
        height: 64,
        child: Center(
          child: Text('Hold a student\'s ID card inside the frame.',
              textAlign: TextAlign.center, style: TextStyles.subheadline.copyWith(color: const Color(0x99EBEBF5))),
        ),
      );
    }
    final color = switch (r.outcome) {
      _Outcome.marked => kindColor(context, 'present'),
      _Outcome.already => Palette.orange(context),
      _Outcome.problem => Palette.red(context),
    };
    final icon = switch (r.outcome) {
      _Outcome.marked => CupertinoIcons.checkmark_circle_fill,
      _Outcome.already => CupertinoIcons.exclamationmark_circle_fill,
      _Outcome.problem => CupertinoIcons.xmark_circle_fill,
    };
    return Semantics(
      liveRegion: true,
      label: '${r.title}. ${r.detail}',
      excludeSemantics: true,
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(color: const Color(0xFF2C2C2E), borderRadius: BorderRadius.circular(Metrics.radius)),
        child: Row(children: [
          Stack(clipBehavior: Clip.none, children: [
            r.student != null
                ? Avatar(url: r.student!['photo'] as String?, name: r.title, size: 52)
                : Container(
                    width: 52,
                    height: 52,
                    decoration: BoxDecoration(shape: BoxShape.circle, color: color.withValues(alpha: 0.2)),
                    child: Icon(CupertinoIcons.creditcard, color: color),
                  ),
            Positioned(
              right: -4,
              bottom: -4,
              child: Container(
                decoration: const BoxDecoration(color: Color(0xFF2C2C2E), shape: BoxShape.circle),
                child: Icon(icon, color: color, size: 22),
              ),
            ),
          ]),
          const SizedBox(width: 14),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(r.title, maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyles.headline.copyWith(color: CupertinoColors.white)),
              const SizedBox(height: 2),
              Text(r.detail, maxLines: 2, overflow: TextOverflow.ellipsis, style: TextStyles.footnote.copyWith(color: const Color(0xB3EBEBF5))),
            ]),
          ),
          if (_busy) ...[const SizedBox(width: 8), const CupertinoActivityIndicator()],
        ]),
      ),
    );
  }
}

class _RoundButton extends StatelessWidget {
  const _RoundButton({required this.icon, required this.label, required this.onTap});

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: label,
      child: CupertinoButton(
        padding: EdgeInsets.zero,
        minimumSize: const Size(44, 44),
        onPressed: onTap,
        child: Container(
          width: 36,
          height: 36,
          decoration: const BoxDecoration(color: Color(0x66000000), shape: BoxShape.circle),
          child: Icon(icon, color: CupertinoColors.white, size: 18),
        ),
      ),
    );
  }
}

/// The camera could not start: no permission, or no camera.
class _CameraProblem extends StatelessWidget {
  const _CameraProblem({required this.error});

  final MobileScannerException error;

  @override
  Widget build(BuildContext context) {
    final denied = error.errorCode == MobileScannerErrorCode.permissionDenied;
    return ColoredBox(
      color: const Color(0xFF000000),
      child: Center(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(32, 0, 32, 160),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            const Icon(CupertinoIcons.camera_fill, size: 44, color: Color(0x99EBEBF5)),
            const SizedBox(height: 14),
            Text(denied ? 'Camera Not Allowed' : 'Camera Unavailable', style: TextStyles.title3.copyWith(color: CupertinoColors.white)),
            const SizedBox(height: 6),
            Text(
              denied ? 'Allow EduSYS to use the camera in Settings, or type admission numbers below.' : 'Type admission numbers below instead.',
              textAlign: TextAlign.center,
              style: TextStyles.subheadline.copyWith(color: const Color(0x99EBEBF5)),
            ),
          ]),
        ),
      ),
    );
  }
}

/// A dimmed frame with the square to hold the card in, its corners drawn as in the Camera app.
class _Viewfinder extends CustomPainter {
  const _Viewfinder();

  @override
  void paint(Canvas canvas, Size size) {
    final side = (size.shortestSide * 0.64).clamp(180.0, 300.0);
    final center = Offset(size.width / 2, size.height * 0.4);
    final box = Rect.fromCenter(center: center, width: side, height: side);
    final hole = RRect.fromRectAndRadius(box, const Radius.circular(24));
    canvas.drawPath(
      Path.combine(PathOperation.difference, Path()..addRect(Offset.zero & size), Path()..addRRect(hole)),
      Paint()..color = const Color(0x73000000),
    );
    final p = Paint()
      ..color = const Color(0xFFFFFFFF)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 4
      ..strokeCap = StrokeCap.round;
    const r = 24.0, l = 34.0;
    for (final c in [
      (box.topLeft, 1.0, 1.0),
      (box.topRight, -1.0, 1.0),
      (box.bottomLeft, 1.0, -1.0),
      (box.bottomRight, -1.0, -1.0),
    ]) {
      final (o, dx, dy) = c;
      final path = Path()
        ..moveTo(o.dx, o.dy + dy * l)
        ..lineTo(o.dx, o.dy + dy * r)
        ..arcToPoint(Offset(o.dx + dx * r, o.dy), radius: const Radius.circular(r), clockwise: dx * dy > 0)
        ..lineTo(o.dx + dx * l, o.dy);
      canvas.drawPath(path, p);
    }
  }

  @override
  bool shouldRepaint(_Viewfinder old) => false;
}
