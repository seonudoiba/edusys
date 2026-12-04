import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:provider/provider.dart';

import '../models.dart';
import '../session.dart';
import '../ui/theme.dart';
import 'register_screen.dart';

/// The colour of an attendance kind (api/v1/classes/students types[].kind), as the parents' calendar shows them.
Color kindColor(BuildContext context, String kind) {
  switch (kind) {
    case 'present':
      return Palette.green(context);
    case 'absent':
      return Palette.red(context);
    case 'late':
      return Palette.orange(context);
    case 'excused':
      return Palette.yellow(context);
    case 'half':
      return Palette.purple(context);
    case 'holiday':
      return Palette.blue(context);
    default:
      return Palette.grey(context);
  }
}

/// A mark in the register: the type's key (P, A, L) in a filled circle of its colour.
class MarkBadge extends StatelessWidget {
  const MarkBadge({super.key, required this.label, required this.kind, this.size = 32, this.faint = false});

  final String label;
  final String kind;
  final double size;

  /// Not saved yet (the default Present of an unmarked student): drawn tinted, not filled.
  final bool faint;

  @override
  Widget build(BuildContext context) {
    final c = kindColor(context, kind);
    return AnimatedContainer(
      duration: const Duration(milliseconds: 180),
      curve: Curves.easeOut,
      width: size,
      height: size,
      alignment: Alignment.center,
      decoration: BoxDecoration(shape: BoxShape.circle, color: faint ? c.withValues(alpha: 0.16) : c),
      child: Text(
        label.isEmpty ? '?' : label.characters.first.toUpperCase(),
        style: TextStyle(fontSize: size * 0.44, fontWeight: FontWeight.w700, color: faint ? c : CupertinoColors.white),
      ),
    );
  }
}

/// "Class 4 A".
String classLabel(Map c) => '${c['class']} ${c['section']}'.trim();

/// A class in a list: how far today's register is, and a tap to open it.
class ClassRow extends StatelessWidget {
  const ClassRow({super.key, required this.c, required this.previous, this.onSaved});

  final Map c;
  final String previous;

  /// After the register was saved (the list refreshes its counts).
  final VoidCallback? onSaved;

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    final today = DateTime.now();
    final date = '${today.year}-${twoDigits(today.month)}-${twoDigits(today.day)}';
    final waiting = s.pending.containsKey(Session.registerKey(c['class_id'], c['section_id'], date));
    final students = toInt(c['students']);
    final marked = toInt(c['marked']);
    final parts = [
      if (c['class_teacher'] == true) 'Class teacher',
      '$students ${students == 1 ? 'student' : 'students'}',
    ];
    Widget status;
    if (waiting) {
      status = Pill('Waiting to send', color: Palette.orange(context));
    } else if (students > 0 && marked >= students) {
      status = Row(mainAxisSize: MainAxisSize.min, children: [
        Icon(CupertinoIcons.checkmark_circle_fill, size: 18, color: Palette.green(context)),
        const SizedBox(width: 5),
        Text('Taken', style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
      ]);
    } else if (marked > 0) {
      status = Text('$marked of $students', style: TextStyles.subheadline.merge(TextStyles.tabular).copyWith(color: Palette.secondary(context)));
    } else {
      status = Text(students == 0 ? '' : 'Not taken', style: TextStyles.subheadline.copyWith(color: Palette.tertiary(context)));
    }
    return Row2(
      title: classLabel(c),
      subtitle: parts.join(' · '),
      leading: Glyph(
        c['class_teacher'] == true ? CupertinoIcons.person_2_fill : CupertinoIcons.book_fill,
        color: c['class_teacher'] == true ? Palette.teal(context) : Palette.indigo(context),
      ),
      trailing: status,
      onTap: () async {
        final saved = await Navigator.of(context).push<bool>(CupertinoPageRoute(
          builder: (_) => RegisterScreen(classInfo: Map<String, dynamic>.from(c), previous: previous),
        ));
        if (saved == true) onSaved?.call();
      },
    );
  }
}
