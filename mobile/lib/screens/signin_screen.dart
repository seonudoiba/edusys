import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../session.dart';
import '../ui/theme.dart';
import 'school_screen.dart' show SchoolLogo;

/// Sign in at the chosen school with the website's username and password (api/v1/auth/login), and the
/// authenticator code when the account has two-factor sign-in. The school's logo and colour from here on.
class SigninScreen extends StatefulWidget {
  const SigninScreen({super.key});

  @override
  State<SigninScreen> createState() => _SigninScreenState();
}

class _SigninScreenState extends State<SigninScreen> {
  final _username = TextEditingController();
  final _password = TextEditingController();
  final _code = TextEditingController();
  final _passwordFocus = FocusNode();
  String _as = 'user';
  bool _hide = true;
  bool _needCode = false;
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    final s = context.read<Session>();
    if (!(s.school?.students ?? false)) _as = 'staff';
    _error = s.signedOutMessage;
  }

  @override
  void dispose() {
    _username.dispose();
    _password.dispose();
    _code.dispose();
    _passwordFocus.dispose();
    super.dispose();
  }

  Future<void> _signIn() async {
    if (_username.text.trim().isEmpty || _password.text.isEmpty) {
      setState(() => _error = 'Type your username and password.');
      return;
    }
    FocusScope.of(context).unfocus();
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await context.read<Session>().signIn(_as, _username.text.trim(), _password.text, code: _needCode ? _code.text.trim() : null);
      HapticFeedback.lightImpact();
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        if (e.code == 'code_required') {
          _needCode = true;
          _error = null;
        } else {
          HapticFeedback.heavyImpact();
          _error = e.message;
        }
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = context.watch<Session>();
    final school = s.school!;
    final bottom = MediaQuery.paddingOf(context).bottom;
    final who = school.parents ? 'Parent or Student' : 'Student';
    final fieldStyle = TextStyles.body.copyWith(color: Palette.label(context));
    final placeholder = TextStyles.body.copyWith(color: Palette.tertiary(context));

    Widget field({
      required TextEditingController controller,
      required String label,
      FocusNode? focus,
      bool obscure = false,
      bool autofocus = false,
      Iterable<String>? hints,
      TextInputType? keyboard,
      TextInputAction? action,
      ValueChanged<String>? onSubmitted,
      Widget? suffix,
      int? maxLength,
    }) {
      return CupertinoTextField(
        controller: controller,
        focusNode: focus,
        obscureText: obscure,
        autofocus: autofocus,
        autocorrect: false,
        enableSuggestions: false,
        autofillHints: hints,
        keyboardType: keyboard,
        textInputAction: action,
        onSubmitted: onSubmitted,
        maxLength: maxLength,
        placeholder: label,
        decoration: null,
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        style: fieldStyle,
        placeholderStyle: placeholder,
        suffix: suffix,
      );
    }

    return CupertinoPageScaffold(
      backgroundColor: Palette.background(context),
      child: SafeArea(
        bottom: false,
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 460),
            child: AutofillGroup(
              child: ListView(
                padding: EdgeInsets.fromLTRB(0, 36, 0, bottom + 24),
                children: [
                  Center(child: SchoolLogo(school: school, size: 84)),
                  const SizedBox(height: 18),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 32),
                    child: Text(school.name, textAlign: TextAlign.center, style: TextStyles.title1.copyWith(color: Palette.label(context))),
                  ),
                  const SizedBox(height: 4),
                  Center(
                    child: CupertinoButton(
                      sizeStyle: CupertinoButtonSize.small,
                      onPressed: _busy ? null : () => s.forgetSchool(),
                      child: const Text('Not your school?'),
                    ),
                  ),
                  const SizedBox(height: 18),
                  if (school.students)
                    Padding(
                      padding: const EdgeInsets.fromLTRB(Metrics.gutter, 0, Metrics.gutter, 16),
                      child: CupertinoSlidingSegmentedControl<String>(
                        groupValue: _as,
                        onValueChanged: (v) {
                          HapticFeedback.selectionClick();
                          setState(() {
                            _as = v ?? 'user';
                            _needCode = false;
                            _error = null;
                          });
                        },
                        children: {
                          'user': Padding(padding: const EdgeInsets.symmetric(vertical: 6), child: Text(who)),
                          'staff': const Padding(padding: EdgeInsets.symmetric(vertical: 6), child: Text('Staff')),
                        },
                      ),
                    ),
                  Rows(children: [
                    field(
                      controller: _username,
                      label: _as == 'staff' ? 'Email or username' : 'Username',
                      hints: const [AutofillHints.username],
                      action: TextInputAction.next,
                      onSubmitted: (_) => _passwordFocus.requestFocus(),
                    ),
                    field(
                      controller: _password,
                      label: 'Password',
                      focus: _passwordFocus,
                      obscure: _hide,
                      hints: const [AutofillHints.password],
                      action: _needCode ? TextInputAction.next : TextInputAction.go,
                      onSubmitted: (_) => _needCode ? null : _signIn(),
                      suffix: CupertinoButton(
                        padding: const EdgeInsets.only(right: 12),
                        minimumSize: const Size(44, 44),
                        onPressed: () => setState(() => _hide = !_hide),
                        child: Icon(_hide ? CupertinoIcons.eye : CupertinoIcons.eye_slash, size: 20, color: Palette.secondary(context)),
                      ),
                    ),
                  ]),
                  AnimatedSize(
                    duration: const Duration(milliseconds: 250),
                    curve: Curves.easeOutCubic,
                    child: !_needCode
                        ? const SizedBox(width: double.infinity)
                        : Padding(
                            padding: const EdgeInsets.only(top: 24),
                            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                              const Padding(padding: EdgeInsets.fromLTRB(32, 0, 32, 7), child: Eyebrow('Two-factor sign-in')),
                              Rows(children: [
                                field(
                                  controller: _code,
                                  label: '6-digit code',
                                  autofocus: true,
                                  keyboard: TextInputType.number,
                                  hints: const [AutofillHints.oneTimeCode],
                                  maxLength: 6,
                                  action: TextInputAction.go,
                                  onSubmitted: (_) => _signIn(),
                                ),
                              ]),
                              Padding(
                                padding: const EdgeInsets.fromLTRB(32, 8, 32, 0),
                                child: Text('Open your authenticator app and type the code shown for this school.',
                                    style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
                              ),
                            ]),
                          ),
                  ),
                  if (_error != null)
                    Padding(
                      padding: const EdgeInsets.fromLTRB(32, 12, 32, 0),
                      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        Padding(
                          padding: const EdgeInsets.only(top: 1),
                          child: Icon(CupertinoIcons.exclamationmark_circle_fill, size: 15, color: Palette.red(context)),
                        ),
                        const SizedBox(width: 6),
                        Expanded(child: Text(_error!, style: TextStyles.footnote.copyWith(color: Palette.red(context)))),
                      ]),
                    ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(Metrics.gutter, 28, Metrics.gutter, 0),
                    child: WideButton(label: 'Sign In', busy: _busy, onPressed: _signIn),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(40, 18, 40, 0),
                    child: Text(
                      'Use the same username and password as the school\'s website. Forgotten it? The school office can reset it.',
                      textAlign: TextAlign.center,
                      style: TextStyles.footnote.copyWith(color: Palette.secondary(context)),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
