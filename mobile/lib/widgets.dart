import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import 'api.dart';
import 'screens/account_sheet.dart';
import 'session.dart';
import 'ui/theme.dart';

/// Opens a portal page signed in, in an in-app browser (api/v1/webpass): paying fees, report card PDFs.
Future<void> openPortal(BuildContext context, String to) async {
  final s = context.read<Session>();
  HapticFeedback.lightImpact();
  try {
    final d = await s.api!.post('webpass', {'to': to, ...s.childQuery}) as Map;
    final ok = await launchUrl(Uri.parse('${d['url']}'), mode: LaunchMode.inAppBrowserView);
    if (!ok && context.mounted) await showNote(context, 'Couldn\'t open the page', 'Try again in a moment.');
  } on ApiException catch (e) {
    if (context.mounted) await showNote(context, e.offline ? 'You\'re offline' : 'Couldn\'t open the page', e.message);
  }
}

/// Opens an address (an attachment, the school's website) outside the app.
Future<void> openLink(BuildContext context, String url) async {
  final ok = await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
  if (!ok && context.mounted) await showNote(context, 'Couldn\'t open the link');
}

/// The account button at the top right (as the App Store's): the person, or for a parent the chosen
/// child. Opens the account sheet: switch child, ID card, the school, sign out.
class AccountButton extends StatelessWidget {
  const AccountButton({super.key});

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    final child = s.isParent ? s.child : null;
    final name = child?.name ?? '${s.me?['name'] ?? ''}';
    final photo = child?.photo ?? s.me?['photo'] as String?;
    return Semantics(
      button: true,
      label: 'Account',
      child: CupertinoButton(
        padding: EdgeInsets.zero,
        minimumSize: const Size(44, 44),
        onPressed: () => showAccountSheet(context),
        child: Stack(clipBehavior: Clip.none, children: [
          Avatar(url: photo, name: name, size: 34),
          if (s.isParent && s.children.length > 1)
            Positioned(
              right: -3,
              bottom: -3,
              child: Container(
                padding: const EdgeInsets.all(2),
                decoration: BoxDecoration(color: Palette.background(context), shape: BoxShape.circle),
                child: Icon(CupertinoIcons.arrow_2_squarepath, size: 12, color: Palette.accent(context)),
              ),
            ),
        ]),
      ),
    );
  }
}
