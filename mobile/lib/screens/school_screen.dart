import 'dart:async';

import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../models.dart';
import '../session.dart';
import '../ui/page.dart';
import '../ui/theme.dart';

/// The first run: a welcome that says what the app is for (as Apple's own welcome screens do), then
/// Find Your School: its code (the subdomain, e.g. "jena") or a search by name (api/v1/schools/lookup).
class SchoolScreen extends StatelessWidget {
  const SchoolScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bottom = MediaQuery.paddingOf(context).bottom;
    return CupertinoPageScaffold(
      backgroundColor: Palette.of(context, CupertinoColors.systemBackground),
      child: SafeArea(
        bottom: false,
        child: Column(children: [
          Expanded(
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 460),
                child: ListView(
                  shrinkWrap: true,
                  padding: const EdgeInsets.symmetric(horizontal: 36, vertical: 24),
                  children: [
                    const Center(child: AppMark(size: 92)),
                    const SizedBox(height: 26),
                    Text('Welcome to EduSYS', textAlign: TextAlign.center, style: TextStyles.largeTitle.copyWith(color: Palette.label(context))),
                    const SizedBox(height: 10),
                    Text('Your school, in your pocket.',
                        textAlign: TextAlign.center, style: TextStyles.body.copyWith(color: Palette.secondary(context))),
                    const SizedBox(height: 40),
                    const _Feature(
                      icon: CupertinoIcons.creditcard_fill,
                      title: 'Fees',
                      text: 'See what is owed and pay securely, with receipts kept for you.',
                    ),
                    const _Feature(
                      icon: CupertinoIcons.doc_text_fill,
                      title: 'Results',
                      text: 'Report cards and test scores as soon as the school publishes them.',
                    ),
                    const _Feature(
                      icon: CupertinoIcons.calendar,
                      title: 'Attendance',
                      text: 'Every school day at a glance, month by month.',
                    ),
                    const _Feature(
                      icon: CupertinoIcons.bell_fill,
                      title: 'Notices',
                      text: 'Messages from the school, wherever you are.',
                    ),
                  ],
                ),
              ),
            ),
          ),
          Padding(
            padding: EdgeInsets.fromLTRB(24, 8, 24, bottom + 20),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: WideButton(
                label: 'Continue',
                onPressed: () => Navigator.of(context).push(CupertinoPageRoute<void>(builder: (_) => const FindSchoolScreen())),
              ),
            ),
          ),
        ]),
      ),
    );
  }
}

/// The EduSYS mark: a rounded tile in the brand colours with an open book.
class AppMark extends StatelessWidget {
  const AppMark({super.key, this.size = 80});

  final double size;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: ShapeDecoration(
        shape: continuous(size * 0.24),
        gradient: const LinearGradient(begin: Alignment.topLeft, end: Alignment.bottomRight, colors: [Color(0xFF2F6FD6), Color(0xFF1B3F86)]),
        shadows: [BoxShadow(color: const Color(0xFF1E4F8C).withValues(alpha: 0.30), blurRadius: 24, offset: const Offset(0, 10))],
      ),
      child: SizedBox(width: size, height: size, child: Icon(CupertinoIcons.book_fill, color: CupertinoColors.white, size: size * 0.5)),
    );
  }
}

class _Feature extends StatelessWidget {
  const _Feature({required this.icon, required this.title, required this.text});

  final IconData icon;
  final String title;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 24),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        SizedBox(width: 44, child: Icon(icon, size: 30, color: Palette.accent(context))),
        const SizedBox(width: 14),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(title, style: TextStyles.headline.copyWith(color: Palette.label(context))),
            const SizedBox(height: 2),
            Text(text, style: TextStyles.subheadline.copyWith(color: Palette.secondary(context))),
          ]),
        ),
      ]),
    );
  }
}

/// Find Your School: by code, or by searching the name.
class FindSchoolScreen extends StatefulWidget {
  const FindSchoolScreen({super.key});

  @override
  State<FindSchoolScreen> createState() => _FindSchoolScreenState();
}

class _FindSchoolScreenState extends State<FindSchoolScreen> {
  final _code = TextEditingController();
  final _search = TextEditingController();
  final _api = Api.platform();
  bool _busy = false;
  bool _searching = false;
  String? _error;
  List<School> _found = [];
  Timer? _debounce;
  bool _byName = false;

  @override
  void dispose() {
    _code.dispose();
    _search.dispose();
    _debounce?.cancel();
    super.dispose();
  }

  Future<void> _byCode() async {
    final code = _code.text.trim().toLowerCase();
    if (code.isEmpty) {
      setState(() => _error = 'Type the school\'s code.');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final d = await _api.get('schools/lookup', {'code': code});
      if (!mounted) return;
      HapticFeedback.lightImpact();
      await context.read<Session>().chooseSchool(School.fromJson(Map<String, dynamic>.from(d as Map)));
    } on ApiException catch (e) {
      HapticFeedback.heavyImpact();
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _searchChanged(String q) {
    _debounce?.cancel();
    if (q.trim().length < 3) {
      setState(() {
        _found = [];
        _error = null;
        _searching = false;
      });
      return;
    }
    setState(() => _searching = true);
    _debounce = Timer(const Duration(milliseconds: 350), () async {
      try {
        final d = await _api.get('schools/lookup', {'q': q.trim()});
        if (!mounted || _search.text.trim() != q.trim()) return;
        setState(() {
          _found = listOf(d).map(School.fromJson).toList();
          _error = null;
        });
      } on ApiException catch (e) {
        if (mounted) setState(() => _error = e.message);
      } finally {
        if (mounted) setState(() => _searching = false);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return AppPage(
      title: 'Find Your School',
      previousPageTitle: 'Welcome',
      slivers: [
        SliverToBoxAdapter(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(Metrics.gutter, 4, Metrics.gutter, 20),
            child: CupertinoSlidingSegmentedControl<bool>(
              groupValue: _byName,
              onValueChanged: (v) {
                HapticFeedback.selectionClick();
                setState(() {
                  _byName = v ?? false;
                  _error = null;
                });
              },
              children: const {
                false: Padding(padding: EdgeInsets.symmetric(vertical: 6), child: Text('School Code')),
                true: Padding(padding: EdgeInsets.symmetric(vertical: 6), child: Text('Search by Name')),
              },
            ),
          ),
        ),
        if (!_byName) ..._codeSlivers(context) else ..._nameSlivers(context),
      ],
    );
  }

  List<Widget> _codeSlivers(BuildContext context) {
    return [
      SliverToBoxAdapter(
        child: Surface(
          padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
          child: CupertinoTextField(
            controller: _code,
            autofocus: true,
            autocorrect: false,
            enableSuggestions: false,
            keyboardType: TextInputType.url,
            textInputAction: TextInputAction.go,
            onSubmitted: (_) => _byCode(),
            placeholder: 'school code',
            decoration: null,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
            style: TextStyles.title3.copyWith(color: Palette.label(context), fontWeight: FontWeight.w500),
            placeholderStyle: TextStyles.title3.copyWith(color: Palette.tertiary(context), fontWeight: FontWeight.w400),
            suffix: Padding(
              padding: const EdgeInsets.only(right: 12),
              child: Text('.edusys.ng', style: TextStyles.title3.copyWith(color: Palette.tertiary(context), fontWeight: FontWeight.w400)),
            ),
          ),
        ),
      ),
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(32, 8, 32, 0),
          child: _error != null
              ? ErrorLine(_error!)
              : Text('The first part of your school\'s web address. For jena.edusys.ng, type jena.',
                  style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
        ),
      ),
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(Metrics.gutter, 28, Metrics.gutter, 0),
          child: WideButton(label: 'Continue', busy: _busy, onPressed: _byCode),
        ),
      ),
    ];
  }

  List<Widget> _nameSlivers(BuildContext context) {
    final q = _search.text.trim();
    return [
      SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: Metrics.gutter),
          child: CupertinoSearchTextField(
            controller: _search,
            autofocus: true,
            placeholder: 'School name',
            onChanged: _searchChanged,
            backgroundColor: Palette.surface(context),
          ),
        ),
      ),
      const SliverToBoxAdapter(child: SizedBox(height: 16)),
      if (_searching)
        const SliverToBoxAdapter(child: Padding(padding: EdgeInsets.all(24), child: CupertinoActivityIndicator()))
      else if (_error != null)
        SliverToBoxAdapter(child: Padding(padding: const EdgeInsets.symmetric(horizontal: 32), child: ErrorLine(_error!)))
      else if (q.length >= 3 && _found.isEmpty)
        const SliverToBoxAdapter(
          child: EmptyState(
            icon: CupertinoIcons.search,
            title: 'No schools found',
            message: 'Try another part of the name, or ask the school for its code.',
          ),
        )
      else if (_found.isNotEmpty)
        SliverToBoxAdapter(
          child: Rows(inset: 68, children: [
            for (final s in _found)
              Row2(
                title: s.name,
                subtitle: Uri.parse(s.website).host,
                leading: SchoolLogo(school: s, size: 38),
                onTap: () {
                  HapticFeedback.lightImpact();
                  context.read<Session>().chooseSchool(s);
                },
              ),
          ]),
        )
      else
        SliverToBoxAdapter(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 32),
            child: Text('Type at least three letters of the school\'s name.', style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
          ),
        ),
    ];
  }
}

/// A form's error under its field: a red symbol and the message.
class ErrorLine extends StatelessWidget {
  const ErrorLine(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Padding(
        padding: const EdgeInsets.only(top: 1),
        child: Icon(CupertinoIcons.exclamationmark_circle_fill, size: 15, color: Palette.red(context)),
      ),
      const SizedBox(width: 6),
      Expanded(child: Text(text, style: TextStyles.footnote.copyWith(color: Palette.red(context)))),
    ]);
  }
}

/// A school's logo on a white rounded tile (logos are drawn for white), or its initials in its colour.
class SchoolLogo extends StatelessWidget {
  const SchoolLogo({super.key, required this.school, this.size = 40});

  final School school;
  final double size;

  @override
  Widget build(BuildContext context) {
    final initials = school.name.split(RegExp(r'\s+')).where((w) => w.isNotEmpty).take(2).map((w) => w[0].toUpperCase()).join();
    final fallback = Center(
      child: Text(initials, style: TextStyle(color: CupertinoColors.white, fontWeight: FontWeight.w700, fontSize: size * 0.36)),
    );
    return DecoratedBox(
      decoration: ShapeDecoration(
        color: school.logo != null ? CupertinoColors.white : school.seed,
        shape: continuous(size * 0.24),
        shadows: [BoxShadow(color: const Color(0xFF000000).withValues(alpha: 0.08), blurRadius: size * 0.2, offset: Offset(0, size * 0.06))],
      ),
      child: SizedBox(
        width: size,
        height: size,
        child: school.logo == null
            ? fallback
            : Padding(
                padding: EdgeInsets.all(size * 0.1),
                child: Image.network(school.logo!,
                    fit: BoxFit.contain, errorBuilder: (_, __, ___) => Icon(CupertinoIcons.building_2_fill, color: school.seed, size: size * 0.5)),
              ),
      ),
    );
  }
}
