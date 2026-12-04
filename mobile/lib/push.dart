import 'dart:async';
import 'dart:io';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import 'api.dart';
import 'session.dart';

/// Push notifications through the EduSYS Firebase project (MOBILE_APP_PLAN.md section 5).
///
/// The project's settings come with the build (no google-services files in the repository):
///   --dart-define=FIREBASE_PROJECT_ID=... FIREBASE_SENDER_ID=... FIREBASE_API_KEY=...
///   FIREBASE_ANDROID_APP_ID=... FIREBASE_IOS_APP_ID=...
/// Without them the app runs without push; the inbox still works. The phone's token goes to the school
/// (api/v1/devices) after signing in and whenever Firebase changes it; signing out forgets it on the server.
class Push {
  Push._();

  static const _project = String.fromEnvironment('FIREBASE_PROJECT_ID');
  static const _sender = String.fromEnvironment('FIREBASE_SENDER_ID');
  static const _apiKey = String.fromEnvironment('FIREBASE_API_KEY');
  static const _androidApp = String.fromEnvironment('FIREBASE_ANDROID_APP_ID');
  static const _iosApp = String.fromEnvironment('FIREBASE_IOS_APP_ID');

  static bool get configured {
    if (kIsWeb || _project.isEmpty || _sender.isEmpty || _apiKey.isEmpty) return false;
    if (Platform.isAndroid) return _androidApp.isNotEmpty;
    if (Platform.isIOS) return _iosApp.isNotEmpty;
    return false;
  }

  static bool _ready = false;
  static StreamSubscription<String>? _refresh;

  /// Notifications tapped while the app was in the background or closed: their data (kind, id, student_id...).
  static final opened = StreamController<Map<String, dynamic>>.broadcast();

  /// Notifications that came while the app was open: title, body and data.
  static final arrived = StreamController<({String title, String body, Map<String, dynamic> data})>.broadcast();

  static Future<bool> _init() async {
    if (_ready) return true;
    if (!configured) return false;
    try {
      await Firebase.initializeApp(
        options: FirebaseOptions(
          apiKey: _apiKey,
          appId: Platform.isIOS ? _iosApp : _androidApp,
          messagingSenderId: _sender,
          projectId: _project,
          iosBundleId: 'ng.edusys.app',
        ),
      );
      FirebaseMessaging.onMessageOpenedApp.listen((m) => opened.add(Map<String, dynamic>.from(m.data)));
      FirebaseMessaging.onMessage.listen((m) {
        arrived.add((title: m.notification?.title ?? '', body: m.notification?.body ?? '', data: Map<String, dynamic>.from(m.data)));
      });
      final first = await FirebaseMessaging.instance.getInitialMessage();
      if (first != null) {
        // the app was opened by tapping it: hand it over once the screens are up
        Timer(const Duration(milliseconds: 600), () => opened.add(Map<String, dynamic>.from(first.data)));
      }
      _ready = true;
    } catch (e) {
      debugPrint('push: $e');
    }
    return _ready;
  }

  /// After signing in (and at each start while signed in): asks once for permission, sends the token.
  static Future<void> register(Session s) async {
    if (!await _init() || !s.signedIn) return;
    try {
      final m = FirebaseMessaging.instance;
      final p = await m.requestPermission(alert: true, badge: true, sound: true);
      if (p.authorizationStatus == AuthorizationStatus.denied) return;
      // The registration token (FCM HTTP v1 `token`), not yet the newer installation ID of register(): the
      // server's sender (App_push) addresses tokens.
      // ignore: deprecated_member_use
      final token = await m.getToken();
      if (token != null) await _send(s, token);
      await _refresh?.cancel();
      // ignore: deprecated_member_use
      _refresh = m.onTokenRefresh.listen((t) => _send(s, t));
    } catch (e) {
      debugPrint('push: $e'); // iPhone without the push setting (a sideloaded build): no push, the rest works
    }
  }

  static Future<void> _send(Session s, String token) async {
    if (!s.signedIn) return;
    try {
      await s.api!.post('devices', {'push_token': token, 'platform': Platform.isIOS ? 'ios' : 'android'});
    } on ApiException {
      // offline: sent again at the next start
    }
  }

  /// Before signing out: this phone's token is no longer anyone's (the server forgets it too).
  static Future<void> forget() async {
    await _refresh?.cancel();
    _refresh = null;
    if (!_ready) return;
    try {
      // ignore: deprecated_member_use
      await FirebaseMessaging.instance.deleteToken();
    } catch (_) {}
  }
}
