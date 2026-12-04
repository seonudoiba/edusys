import 'dart:math' as math;

import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';

/// The app's design language, after Apple's Human Interface Guidelines: system colours that follow light
/// and dark mode, the iOS type scale, inset grouped surfaces with continuous (superellipse) corners, and
/// the school's colour used sparingly, as the tint of what can be tapped.

// ------------------------------------------------------------------ colour

/// Colours resolved for the current brightness.
class Palette {
  Palette._();

  static Color of(BuildContext c, Color color) => CupertinoDynamicColor.resolve(color, c);

  static Color background(BuildContext c) => of(c, CupertinoColors.systemGroupedBackground);
  static Color surface(BuildContext c) => of(c, CupertinoColors.secondarySystemGroupedBackground);
  static Color raised(BuildContext c) => of(c, CupertinoColors.tertiarySystemGroupedBackground);
  static Color label(BuildContext c) => of(c, CupertinoColors.label);
  static Color secondary(BuildContext c) => of(c, CupertinoColors.secondaryLabel);
  static Color tertiary(BuildContext c) => of(c, CupertinoColors.tertiaryLabel);
  static Color separator(BuildContext c) => of(c, CupertinoColors.separator);
  static Color fill(BuildContext c) => of(c, CupertinoColors.tertiarySystemFill);
  static Color accent(BuildContext c) => of(c, CupertinoTheme.of(c).primaryColor);

  static Color green(BuildContext c) => of(c, CupertinoColors.systemGreen);
  static Color red(BuildContext c) => of(c, CupertinoColors.systemRed);
  static Color orange(BuildContext c) => of(c, CupertinoColors.systemOrange);
  static Color yellow(BuildContext c) => of(c, CupertinoColors.systemYellow);
  static Color blue(BuildContext c) => of(c, CupertinoColors.systemBlue);
  static Color indigo(BuildContext c) => of(c, CupertinoColors.systemIndigo);
  static Color teal(BuildContext c) => of(c, CupertinoColors.systemTeal);
  static Color purple(BuildContext c) => of(c, CupertinoColors.systemPurple);
  static Color grey(BuildContext c) => of(c, CupertinoColors.systemGrey);
}

/// The school's colour as a tint that reads on white (light) and on black (dark): a pale colour is
/// deepened, a near-black one lifted, so buttons and links always have contrast.
CupertinoDynamicColor accentFrom(Color seed) {
  final hsl = HSLColor.fromColor(seed);
  var light = hsl;
  if (seed.computeLuminance() > 0.32) light = hsl.withLightness(math.min(hsl.lightness, 0.40));
  if (hsl.lightness < 0.18) light = hsl.withLightness(0.30);
  // dark mode: a step lighter to stand out on black, yet deep enough for white text on filled buttons
  final dark = light.withLightness((light.lightness + 0.10).clamp(0.40, 0.50).toDouble());
  return CupertinoDynamicColor.withBrightness(color: light.toColor(), darkColor: dark.toColor());
}

/// A darker shade, for gradients.
Color deepen(Color c, [double by = 0.14]) {
  final h = HSLColor.fromColor(c);
  return h.withLightness(math.max(0, h.lightness - by)).toColor();
}

// ------------------------------------------------------------------ type (the iOS text styles)

class TextStyles {
  TextStyles._();

  static const _tab = [FontFeature.tabularFigures()];

  static const largeTitle = TextStyle(fontSize: 34, fontWeight: FontWeight.w700, letterSpacing: 0.37, height: 1.2);
  static const title1 = TextStyle(fontSize: 28, fontWeight: FontWeight.w700, letterSpacing: 0.36, height: 1.2);
  static const title2 = TextStyle(fontSize: 22, fontWeight: FontWeight.w700, letterSpacing: 0.35, height: 1.25);
  static const title3 = TextStyle(fontSize: 20, fontWeight: FontWeight.w600, letterSpacing: 0.38, height: 1.25);
  static const headline = TextStyle(fontSize: 17, fontWeight: FontWeight.w600, letterSpacing: -0.41, height: 1.3);
  static const body = TextStyle(fontSize: 17, fontWeight: FontWeight.w400, letterSpacing: -0.41, height: 1.3);
  static const callout = TextStyle(fontSize: 16, fontWeight: FontWeight.w400, letterSpacing: -0.32, height: 1.3);
  static const subheadline = TextStyle(fontSize: 15, fontWeight: FontWeight.w400, letterSpacing: -0.24, height: 1.33);
  static const footnote = TextStyle(fontSize: 13, fontWeight: FontWeight.w400, letterSpacing: -0.08, height: 1.38);
  static const caption = TextStyle(fontSize: 12, fontWeight: FontWeight.w400, letterSpacing: 0, height: 1.33);
  static const caption2 = TextStyle(fontSize: 11, fontWeight: FontWeight.w400, letterSpacing: 0.07, height: 1.2);

  /// Small capitals over a group ("BALANCE DUE").
  static const eyebrow = TextStyle(fontSize: 12, fontWeight: FontWeight.w600, letterSpacing: 0.6, height: 1.2);

  /// Money and counts: figures that line up.
  static const figure = TextStyle(fontSize: 40, fontWeight: FontWeight.w700, letterSpacing: -0.6, height: 1.1, fontFeatures: _tab);
  static const figureSmall = TextStyle(fontSize: 22, fontWeight: FontWeight.w700, letterSpacing: -0.2, height: 1.1, fontFeatures: _tab);
  static const tabular = TextStyle(fontFeatures: _tab);
}

// ------------------------------------------------------------------ shape and spacing

class Metrics {
  Metrics._();

  /// The margin of inset grouped content.
  static const gutter = 16.0;
  static const radius = 14.0;
  static const gap = 12.0;
}

ShapeBorder continuous(double radius) => RoundedSuperellipseBorder(borderRadius: BorderRadius.all(Radius.circular(radius)));

// ------------------------------------------------------------------ components

/// An inset grouped surface (a card on the grouped background), optionally tappable.
class Surface extends StatelessWidget {
  const Surface({super.key, required this.child, this.padding = const EdgeInsets.all(16), this.onTap, this.color, this.margin});

  final Widget child;
  final EdgeInsetsGeometry padding;
  final EdgeInsetsGeometry? margin;
  final VoidCallback? onTap;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    final box = DecoratedBox(
      decoration: ShapeDecoration(color: color ?? Palette.surface(context), shape: continuous(Metrics.radius)),
      child: Padding(padding: padding, child: child),
    );
    return Padding(
      padding: margin ?? const EdgeInsets.symmetric(horizontal: Metrics.gutter),
      child: onTap == null ? box : Pressable(onTap: onTap!, child: box),
    );
  }
}

/// Gives a tap the gentle press of iOS controls: a little smaller and dimmer while held, a tick of haptics.
class Pressable extends StatefulWidget {
  const Pressable({super.key, required this.child, required this.onTap});

  final Widget child;
  final VoidCallback onTap;

  @override
  State<Pressable> createState() => _PressableState();
}

class _PressableState extends State<Pressable> {
  bool _down = false;

  void _set(bool v) {
    if (_down != v) setState(() => _down = v);
  }

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTapDown: (_) => _set(true),
      onTapCancel: () => _set(false),
      onTapUp: (_) => _set(false),
      onTap: () {
        HapticFeedback.selectionClick();
        widget.onTap();
      },
      child: AnimatedScale(
        scale: _down ? 0.98 : 1,
        duration: const Duration(milliseconds: 120),
        curve: Curves.easeOut,
        child: AnimatedOpacity(opacity: _down ? 0.75 : 1, duration: const Duration(milliseconds: 120), child: widget.child),
      ),
    );
  }
}

/// The coloured rounded square of an iOS Settings row.
class Glyph extends StatelessWidget {
  const Glyph(this.icon, {super.key, required this.color, this.size = 30});

  final IconData icon;
  final Color color;
  final double size;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: ShapeDecoration(color: color, shape: continuous(size * 0.24)),
      child: SizedBox(width: size, height: size, child: Icon(icon, size: size * 0.6, color: CupertinoColors.white)),
    );
  }
}

/// A small capsule: a status ("Paid", "Overdue").
class Pill extends StatelessWidget {
  const Pill(this.text, {super.key, required this.color});

  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: ShapeDecoration(color: color.withValues(alpha: 0.14), shape: const StadiumBorder()),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
        child: Text(text, style: TextStyles.caption.copyWith(color: color, fontWeight: FontWeight.w600)),
      ),
    );
  }
}

/// A progress ring, as in Activity: a faint track and a round-capped arc.
class Ring extends StatelessWidget {
  const Ring({super.key, required this.value, required this.color, this.size = 44, this.stroke = 5, this.child});

  final double value; // 0..1
  final Color color;
  final double size;
  final double stroke;
  final Widget? child;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: size,
      height: size,
      child: TweenAnimationBuilder<double>(
        tween: Tween(begin: 0, end: value.clamp(0, 1).toDouble()),
        duration: const Duration(milliseconds: 700),
        curve: Curves.easeOutCubic,
        builder: (context, v, _) => CustomPaint(
          painter: _RingPainter(v, color, stroke),
          child: Center(child: child),
        ),
      ),
    );
  }
}

class _RingPainter extends CustomPainter {
  _RingPainter(this.value, this.color, this.stroke);

  final double value;
  final Color color;
  final double stroke;

  @override
  void paint(Canvas canvas, Size size) {
    final rect = Offset.zero & size;
    final r = rect.deflate(stroke / 2);
    final track = Paint()
      ..color = color.withValues(alpha: 0.18)
      ..style = PaintingStyle.stroke
      ..strokeWidth = stroke;
    canvas.drawArc(r, 0, math.pi * 2, false, track);
    if (value <= 0) return;
    final arc = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeCap = StrokeCap.round
      ..strokeWidth = stroke;
    canvas.drawArc(r, -math.pi / 2, math.pi * 2 * value, false, arc);
  }

  @override
  bool shouldRepaint(_RingPainter old) => old.value != value || old.color != color || old.stroke != stroke;
}

/// A thin capsule progress bar.
class Meter extends StatelessWidget {
  const Meter({super.key, required this.value, required this.color, this.height = 6});

  final double value;
  final Color color;
  final double height;

  @override
  Widget build(BuildContext context) {
    return ClipRSuperellipse(
      borderRadius: BorderRadius.circular(height),
      child: SizedBox(
        height: height,
        width: double.infinity,
        child: ColoredBox(
          color: color.withValues(alpha: 0.16),
          child: TweenAnimationBuilder<double>(
            tween: Tween(begin: 0, end: value.clamp(0, 1).toDouble()),
            duration: const Duration(milliseconds: 700),
            curve: Curves.easeOutCubic,
            builder: (context, v, _) => Align(
              alignment: AlignmentDirectional.centerStart,
              child: FractionallySizedBox(widthFactor: v, heightFactor: 1, child: ColoredBox(color: color)),
            ),
          ),
        ),
      ),
    );
  }
}

/// Nothing to show (iOS's content-unavailable view): a symbol, a title, a line of help.
class EmptyState extends StatelessWidget {
  const EmptyState({super.key, required this.icon, required this.title, this.message, this.action});

  final IconData icon;
  final String title;
  final String? message;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 40, vertical: 32),
      child: Column(mainAxisSize: MainAxisSize.min, children: [
        Icon(icon, size: 48, color: Palette.tertiary(context)),
        const SizedBox(height: 14),
        Text(title, textAlign: TextAlign.center, style: TextStyles.title3.copyWith(color: Palette.label(context))),
        if (message != null) ...[
          const SizedBox(height: 6),
          Text(message!, textAlign: TextAlign.center, style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
        ],
        if (action != null) ...[const SizedBox(height: 18), action!],
      ]),
    );
  }
}

/// A section's title above its content, with an optional link ("See All").
class SectionHeader extends StatelessWidget {
  const SectionHeader(this.title, {super.key, this.action, this.onAction});

  final String title;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(Metrics.gutter + 4, 28, Metrics.gutter, 8),
      child: Row(crossAxisAlignment: CrossAxisAlignment.baseline, textBaseline: TextBaseline.alphabetic, children: [
        Expanded(child: Text(title, style: TextStyles.title3.copyWith(color: Palette.label(context), fontWeight: FontWeight.w700))),
        if (action != null)
          CupertinoButton(
            padding: EdgeInsets.zero,
            minimumSize: const Size(44, 30),
            onPressed: onAction,
            child: Text(action!, style: TextStyles.body.copyWith(color: Palette.accent(context))),
          ),
      ]),
    );
  }
}

/// Small capitals ("BALANCE DUE") in the secondary colour.
class Eyebrow extends StatelessWidget {
  const Eyebrow(this.text, {super.key, this.color});

  final String text;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    return Text(text.toUpperCase(), style: TextStyles.eyebrow.copyWith(color: color ?? Palette.secondary(context)));
  }
}

/// Rows inside one surface, divided by hairlines inset past the leading content (as iOS lists).
class Rows extends StatelessWidget {
  const Rows({super.key, required this.children, this.inset = 16});

  final List<Widget> children;
  final double inset;

  @override
  Widget build(BuildContext context) {
    final out = <Widget>[];
    for (var i = 0; i < children.length; i++) {
      if (i > 0) {
        out.add(Padding(
          padding: EdgeInsets.only(left: inset),
          child: Container(height: 1 / MediaQuery.devicePixelRatioOf(context), color: Palette.separator(context)),
        ));
      }
      out.add(children[i]);
    }
    return Surface(padding: EdgeInsets.zero, child: Column(children: out));
  }
}

/// A row of a list: optional leading, title and subtitle, optional trailing, chevron when tappable.
class Row2 extends StatelessWidget {
  const Row2({
    super.key,
    required this.title,
    this.subtitle,
    this.leading,
    this.trailing,
    this.onTap,
    this.chevron = true,
    this.titleStyle,
    this.subtitleLines = 1,
  });

  final String title;
  final String? subtitle;
  final Widget? leading;
  final Widget? trailing;
  final VoidCallback? onTap;
  final bool chevron;
  final TextStyle? titleStyle;
  final int subtitleLines;

  @override
  Widget build(BuildContext context) {
    final row = Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 11),
      child: Row(children: [
        if (leading != null) ...[leading!, const SizedBox(width: 14)],
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(title,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: titleStyle?.color != null ? titleStyle : (titleStyle ?? TextStyles.body).copyWith(color: Palette.label(context))),
            if (subtitle != null && subtitle!.isNotEmpty) ...[
              const SizedBox(height: 2),
              Text(subtitle!,
                  maxLines: subtitleLines,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
            ],
          ]),
        ),
        if (trailing != null) ...[const SizedBox(width: 10), trailing!],
        if (onTap != null && chevron) ...[
          const SizedBox(width: 8),
          Icon(CupertinoIcons.chevron_right, size: 15, color: Palette.tertiary(context)),
        ],
      ]),
    );
    if (onTap == null) return row;
    return TapRow(onTap: onTap!, child: row);
  }
}

/// A list row's highlight while pressed (the grey of iOS table cells).
class TapRow extends StatefulWidget {
  const TapRow({super.key, required this.child, required this.onTap});

  final Widget child;
  final VoidCallback onTap;

  @override
  State<TapRow> createState() => TapRowState();
}

class TapRowState extends State<TapRow> {
  bool _down = false;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTapDown: (_) => setState(() => _down = true),
      onTapCancel: () => setState(() => _down = false),
      onTapUp: (_) => setState(() => _down = false),
      onTap: widget.onTap,
      child: ColoredBox(
        color: _down ? Palette.of(context, CupertinoColors.systemFill) : const Color(0x00000000),
        child: widget.child,
      ),
    );
  }
}

/// A full-width capsule button: filled (the main action) or tinted (the secondary one).
class WideButton extends StatelessWidget {
  const WideButton({super.key, required this.label, required this.onPressed, this.filled = true, this.icon, this.busy = false});

  final String label;
  final VoidCallback? onPressed;
  final bool filled;
  final IconData? icon;
  final bool busy;

  @override
  Widget build(BuildContext context) {
    final content = busy
        ? CupertinoActivityIndicator(color: filled ? CupertinoColors.white : null)
        : Row(mainAxisSize: MainAxisSize.min, children: [
            if (icon != null) ...[Icon(icon, size: 19), const SizedBox(width: 7)],
            Flexible(child: Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: TextStyles.headline)),
          ]);
    final shape = BorderRadius.circular(14);
    return SizedBox(
      width: double.infinity,
      child: filled
          ? CupertinoButton.filled(
              borderRadius: shape, padding: const EdgeInsets.symmetric(vertical: 15), onPressed: busy ? null : onPressed, child: content)
          : CupertinoButton.tinted(
              borderRadius: shape, padding: const EdgeInsets.symmetric(vertical: 15), onPressed: busy ? null : onPressed, child: content),
    );
  }
}

/// A round picture from the school's server, or initials on a soft tint.
class Avatar extends StatelessWidget {
  const Avatar({super.key, required this.url, required this.name, this.size = 44});

  final String? url;
  final String name;
  final double size;

  @override
  Widget build(BuildContext context) {
    final initials = name.trim().split(RegExp(r'\s+')).where((w) => w.isNotEmpty).take(2).map((w) => w[0].toUpperCase()).join();
    final accent = Palette.accent(context);
    final fallback = Container(
      width: size,
      height: size,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        gradient: LinearGradient(begin: Alignment.topLeft, end: Alignment.bottomRight, colors: [accent.withValues(alpha: 0.75), accent]),
      ),
      child: Text(initials, style: TextStyle(color: CupertinoColors.white, fontSize: size * 0.38, fontWeight: FontWeight.w600)),
    );
    if (url == null || url!.isEmpty) return fallback;
    return ClipOval(
      child: Image.network(url!, width: size, height: size, fit: BoxFit.cover, errorBuilder: (_, __, ___) => fallback),
    );
  }
}

/// An alert with one button (errors, notes).
Future<void> showNote(BuildContext context, String title, [String? message]) {
  return showCupertinoDialog<void>(
    context: context,
    builder: (ctx) => CupertinoAlertDialog(
      title: Text(title),
      content: message == null ? null : Text(message),
      actions: [CupertinoDialogAction(isDefaultAction: true, onPressed: () => Navigator.pop(ctx), child: const Text('OK'))],
    ),
  );
}
