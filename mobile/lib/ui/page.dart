import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:provider/provider.dart';

import '../api.dart';
import '../models.dart';
import '../session.dart';
import 'theme.dart';

/// A screen as iOS draws one: a large title that collapses into the bar as you scroll, pull to refresh,
/// the content on the grouped background, room for the tab bar at the bottom.
class AppPage extends StatelessWidget {
  const AppPage({
    super.key,
    required this.title,
    required this.slivers,
    this.trailing,
    this.onRefresh,
    this.previousPageTitle,
    this.large = true,
  });

  final String title;
  final List<Widget> slivers;
  final Widget? trailing;
  final Future<void> Function()? onRefresh;
  final String? previousPageTitle;
  final bool large;

  @override
  Widget build(BuildContext context) {
    final bar = Palette.background(context).withValues(alpha: 0.86);
    Widget scroll(List<Widget> top) => Builder(
          // below the scaffold: its padding (a translucent bar, the tab bar) is in this MediaQuery
          builder: (context) => CustomScrollView(
            physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
            slivers: [
              ...top,
              if (onRefresh != null) CupertinoSliverRefreshControl(onRefresh: onRefresh),
              ...slivers,
              SliverToBoxAdapter(child: SizedBox(height: MediaQuery.paddingOf(context).bottom + 32)),
            ],
          ),
        );
    if (!large) {
      return CupertinoPageScaffold(
        backgroundColor: Palette.background(context),
        navigationBar: CupertinoNavigationBar(
          middle: Text(title, overflow: TextOverflow.ellipsis),
          trailing: trailing,
          previousPageTitle: previousPageTitle,
          backgroundColor: bar,
          border: null,
        ),
        child: scroll([
          Builder(builder: (context) => SliverToBoxAdapter(child: SizedBox(height: MediaQuery.paddingOf(context).top))),
        ]),
      );
    }
    return CupertinoPageScaffold(
      backgroundColor: Palette.background(context),
      child: scroll([
        CupertinoSliverNavigationBar(
          largeTitle: Text(title),
          trailing: trailing,
          previousPageTitle: previousPageTitle,
          backgroundColor: bar,
          border: null,
        ),
      ]),
    );
  }
}

/// A screen fed by one API answer: the last saved answer at once, then the fresh one; offline, the saved
/// one with "Offline · Updated 10:42" (MOBILE_APP_PLAN.md principle 4).
class FetchPage extends StatefulWidget {
  const FetchPage({
    super.key,
    required this.title,
    required this.path,
    this.query = const {},
    required this.builder,
    this.trailing,
    this.previousPageTitle,
    this.large = true,
    this.cache = true,
    this.header = const [],
  });

  final String title;
  final String path;
  final Map<String, String> query;
  final Widget? trailing;
  final String? previousPageTitle;
  final bool large;
  final bool cache;

  /// Slivers shown above the content whatever its state (a month switcher, so a failed month can be left).
  final List<Widget> header;

  /// The content as slivers.
  final List<Widget> Function(BuildContext context, dynamic data, Future<void> Function() reload) builder;

  @override
  State<FetchPage> createState() => _FetchPageState();
}

class _FetchPageState extends State<FetchPage> {
  dynamic _data;
  bool _has = false;
  DateTime? _at;
  ApiException? _error;

  String _keyOf(FetchPage w) {
    final q = w.query.entries.map((e) => '${e.key}=${e.value}').join('&');
    return q.isEmpty ? w.path : '${w.path}?$q';
  }

  String get _key => _keyOf(widget);

  @override
  void initState() {
    super.initState();
    _start();
  }

  @override
  void didUpdateWidget(FetchPage old) {
    super.didUpdateWidget(old);
    if (_keyOf(old) != _key) _start();
  }

  void _start() {
    final s = context.read<Session>();
    final c = widget.cache ? s.cached(_key) : null;
    _data = c?.data;
    _has = c != null;
    _at = c?.at;
    _error = null;
    _fetch();
  }

  Future<void> _fetch() async {
    final s = context.read<Session>();
    final api = s.api;
    if (api == null) return;
    final key = _key;
    try {
      final d = await api.get(widget.path, widget.query);
      if (widget.cache) await s.remember(key, d);
      if (!mounted || key != _key) return;
      setState(() {
        _data = d;
        _has = true;
        _at = DateTime.now();
        _error = null;
      });
    } on ApiException catch (e) {
      if (!mounted || key != _key) return;
      setState(() {
        _error = e;
        if (!e.offline) {
          _has = false; // refused (locked, not allowed): never show old data as if it still stood
          _data = null;
        }
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    List<Widget> slivers;
    if (_has) {
      slivers = [
        if (_error != null && _error!.offline && _at != null) SliverToBoxAdapter(child: _OfflinePill(at: _at!, onTap: _fetch)),
        ...widget.builder(context, _data, _fetch),
      ];
    } else if (_error != null) {
      slivers = [SliverFillRemaining(hasScrollBody: false, child: Center(child: ErrorState(error: _error!, onRetry: _fetch)))];
    } else {
      slivers = const [SliverFillRemaining(hasScrollBody: false, child: Center(child: CupertinoActivityIndicator(radius: 12)))];
    }
    return AppPage(
      title: widget.title,
      trailing: widget.trailing,
      previousPageTitle: widget.previousPageTitle,
      large: widget.large,
      onRefresh: _fetch,
      slivers: [...widget.header, ...slivers],
    );
  }
}

class _OfflinePill extends StatelessWidget {
  const _OfflinePill({required this.at, required this.onTap});

  final DateTime at;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final now = DateTime.now();
    final today = at.year == now.year && at.month == now.month && at.day == now.day;
    final when = today ? clock(at) : '${niceDate(at.toIso8601String())}, ${clock(at)}';
    return Padding(
      padding: const EdgeInsets.only(top: 4, bottom: 8),
      child: Center(
        child: Pressable(
          onTap: onTap,
          child: DecoratedBox(
            decoration: ShapeDecoration(color: Palette.fill(context), shape: const StadiumBorder()),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              child: Row(mainAxisSize: MainAxisSize.min, children: [
                Icon(CupertinoIcons.wifi_slash, size: 14, color: Palette.secondary(context)),
                const SizedBox(width: 6),
                Text('Offline · Updated $when', style: TextStyles.footnote.copyWith(color: Palette.secondary(context))),
              ]),
            ),
          ),
        ),
      ),
    );
  }
}

/// A refused or failed answer, said plainly, with a way forward.
class ErrorState extends StatelessWidget {
  const ErrorState({super.key, required this.error, this.onRetry});

  final ApiException error;
  final Future<void> Function()? onRetry;

  @override
  Widget build(BuildContext context) {
    final (icon, title) = switch (error.code) {
      'offline' => (CupertinoIcons.wifi_slash, 'You\'re offline'),
      'fees_locked' => (CupertinoIcons.lock_fill, 'Locked for now'),
      'no_design' => (CupertinoIcons.person_crop_rectangle, 'No ID card yet'),
      'no_student' || 'no_child' => (CupertinoIcons.person_crop_circle_badge_xmark, 'No student'),
      'maintenance' => (CupertinoIcons.hammer, 'Back soon'),
      _ => (CupertinoIcons.exclamationmark_circle, 'Something went wrong'),
    };
    return EmptyState(
      icon: icon,
      title: title,
      message: error.message,
      action: onRetry == null || error.code == 'fees_locked' || error.code == 'no_design'
          ? null
          : CupertinoButton.tinted(
              sizeStyle: CupertinoButtonSize.medium,
              onPressed: onRetry,
              child: const Text('Try Again'),
            ),
    );
  }
}
