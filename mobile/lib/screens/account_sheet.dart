import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../config.dart';
import '../session.dart';
import '../ui/theme.dart';
import '../widgets.dart';
import 'idcard_screen.dart';

/// The account sheet (from the avatar at the top right), laid out like iOS Settings: who is signed in,
/// a parent's children (tap one to switch), the ID card, the school, signing out.
Future<void> showAccountSheet(BuildContext context) {
  return showCupertinoSheet<void>(
    context: context,
    useNestedNavigation: true,
    scrollableBuilder: (context, controller) => _AccountSheet(controller: controller),
  );
}

class _AccountSheet extends StatelessWidget {
  const _AccountSheet({required this.controller});

  final ScrollController controller;

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    if (!s.signedIn) return const SizedBox.shrink();
    final me = s.me ?? const {};
    final school = s.school!;
    final role = switch (s.appRole) {
      'parent' => 'Parent',
      'student' => 'Student',
      'teacher' => 'Teacher',
      'lecturer' => 'Lecturer',
      'admin' => 'Administrator',
      _ => '${me['role'] ?? 'Staff'}',
    };
    final kids = s.children;
    final chosen = s.child;
    return CupertinoPageScaffold(
      backgroundColor: Palette.background(context),
      navigationBar: CupertinoNavigationBar(
        middle: const Text('Account'),
        automaticallyImplyLeading: false,
        backgroundColor: Palette.background(context), // opaque: the content starts below the bar
        border: null,
        trailing: CupertinoButton(
          padding: EdgeInsets.zero,
          onPressed: () => Navigator.of(context, rootNavigator: true).pop(),
          child: const Text('Done', style: TextStyle(fontWeight: FontWeight.w600)),
        ),
      ),
      child: ListView(
        controller: controller,
        padding: const EdgeInsets.only(top: 16, bottom: 40),
        children: [
          // who
          Column(children: [
            Avatar(url: me['photo'] as String?, name: '${me['name'] ?? ''}', size: 84),
            const SizedBox(height: 12),
            Text('${me['name'] ?? ''}', textAlign: TextAlign.center, style: TextStyles.title2.copyWith(color: Palette.label(context))),
            const SizedBox(height: 2),
            Text('$role · ${school.name}', textAlign: TextAlign.center, style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
          ]),
          if (s.isParent && kids.isNotEmpty) ...[
            const _Header('Children'),
            Rows(inset: 74, children: [
              for (final k in kids)
                Row2(
                  title: k.name,
                  subtitle: '${k.classSection} · ${k.admissionNo}',
                  leading: Avatar(url: k.photo, name: k.name, size: 44),
                  chevron: false,
                  trailing: k.id == chosen?.id ? Icon(CupertinoIcons.checkmark_alt, color: Palette.accent(context), size: 22) : null,
                  onTap: () {
                    HapticFeedback.selectionClick();
                    s.chooseChild(k.id);
                  },
                ),
            ]),
            if (kids.length > 1) const _Footer('The app shows the fees, results and attendance of the child ticked.'),
          ],
          const _Header(''),
          Rows(inset: 60, children: [
            if (!s.isStaff)
              Row2(
                title: 'ID Card',
                leading: Glyph(CupertinoIcons.qrcode, color: Palette.indigo(context)),
                onTap: () => Navigator.of(context).push(CupertinoPageRoute<void>(builder: (_) => const IdcardScreen(previous: 'Account'))),
              ),
            Row2(
              title: 'School Website',
              subtitle: Uri.parse(school.website).host,
              leading: Glyph(CupertinoIcons.globe, color: Palette.blue(context)),
              trailing: Icon(CupertinoIcons.arrow_up_right, size: 15, color: Palette.tertiary(context)),
              chevron: false,
              onTap: () => openLink(context, school.website),
            ),
            if (s.mustChangePassword)
              Row2(
                title: 'Change Password',
                subtitle: 'The school asks you to choose a new one',
                leading: Glyph(CupertinoIcons.lock_fill, color: Palette.orange(context)),
                onTap: () => openLink(context, '${school.website}site/login'),
              ),
            Row2(
              title: 'Privacy Policy',
              leading: Glyph(CupertinoIcons.hand_raised_fill, color: Palette.grey(context)),
              trailing: Icon(CupertinoIcons.arrow_up_right, size: 15, color: Palette.tertiary(context)),
              chevron: false,
              onTap: () => openLink(context, privacyUrl),
            ),
            Row2(
              title: 'Delete My Account',
              subtitle: 'How the school deletes it',
              leading: Glyph(CupertinoIcons.person_crop_circle_badge_xmark, color: Palette.grey(context)),
              trailing: Icon(CupertinoIcons.arrow_up_right, size: 15, color: Palette.tertiary(context)),
              chevron: false,
              onTap: () => openLink(context, deleteAccountUrl),
            ),
          ]),
          const _Header(''),
          Rows(children: [
            _Destructive('Sign Out', onTap: () => _signOut(context, false)),
            _Destructive('Sign Out of All Phones', onTap: () => _signOut(context, true)),
          ]),
          const _Footer('Signing out of all phones also signs out any phone you may have lost.'),
          const SizedBox(height: 24),
          Text('EduSYS $appVersion', textAlign: TextAlign.center, style: TextStyles.footnote.copyWith(color: Palette.tertiary(context))),
        ],
      ),
    );
  }

  Future<void> _signOut(BuildContext context, bool everywhere) async {
    final s = context.read<Session>();
    final ok = await showCupertinoModalPopup<bool>(
      context: context,
      builder: (ctx) => CupertinoActionSheet(
        title: Text(everywhere
            ? 'Every phone signed in to this account, this one included, will need to sign in again.'
            : 'You\'ll need your username and password to sign in again.'),
        message: s.pending.isEmpty
            ? null
            : Text('Attendance for ${s.pending.length == 1 ? 'one class' : '${s.pending.length} classes'} is saved on this phone and not sent yet. '
                'Signing out deletes it. Go online first to send it.'),
        actions: [
          CupertinoActionSheetAction(
            isDestructiveAction: true,
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(everywhere ? 'Sign Out of All Phones' : 'Sign Out'),
          ),
        ],
        cancelButton: CupertinoActionSheetAction(isDefaultAction: true, onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
      ),
    );
    if (ok != true) return;
    try {
      await s.signOut(everywhere: everywhere);
    } on ApiException catch (e) {
      if (context.mounted) await showNote(context, 'Couldn\'t sign out of all phones', e.message);
    }
  }
}

class _Header extends StatelessWidget {
  const _Header(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(32, 28, 32, 7),
      child: text.isEmpty ? const SizedBox.shrink() : Eyebrow(text),
    );
  }
}

class _Footer extends StatelessWidget {
  const _Footer(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(32, 8, 32, 0),
      child: Text(text, style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
    );
  }
}

class _Destructive extends StatelessWidget {
  const _Destructive(this.label, {required this.onTap});

  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return CupertinoButton(
      padding: const EdgeInsets.symmetric(vertical: 13),
      minimumSize: const Size(double.infinity, 44),
      onPressed: onTap,
      child: Text(label, style: TextStyles.body.copyWith(color: Palette.red(context))),
    );
  }
}
