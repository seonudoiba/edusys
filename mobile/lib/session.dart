import 'dart:convert';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';
import 'config.dart';
import 'models.dart';

/// Who is signed in at which school: the school (remembered), the token (in the phone's secure
/// storage), the person (api/v1/me) and, for parents, the child chosen with the switcher.
class Session extends ChangeNotifier {
  Session({this.client});

  /// The HTTP client of every request (a fake one in tests).
  final http.Client? client;
  static const _secure = FlutterSecureStorage(); // Keystore-backed encryption on Android, Keychain on iPhone

  late SharedPreferences _prefs;
  bool ready = false;

  School? school;
  Api? api;
  Map<String, dynamic>? me;
  int? childId;

  /// Shown once on the sign-in screen after the server signed this phone out.
  String? signedOutMessage;

  bool get signedIn => api?.token != null && me != null;
  String get type => '${me?['type'] ?? ''}'; // staff | student | parent
  String get appRole => '${me?['app_role'] ?? ''}'; // teacher | lecturer | admin | staff | student | parent
  bool get isStaff => type == 'staff';
  bool get isParent => type == 'parent';
  bool get mustChangePassword => me?['must_change_password'] == true;

  List<Student> get children {
    if (type == 'parent') return listOf(me?['children']).map(Student.new).toList();
    final s = me?['student'];
    return s is Map ? [Student(Map<String, dynamic>.from(s))] : [];
  }

  Student? get child {
    final kids = children;
    if (kids.isEmpty) return null;
    return kids.firstWhere((k) => k.id == childId, orElse: () => kids.first);
  }

  /// ?student_id= for a parent's answers about one child.
  Map<String, String> get childQuery {
    final c = child;
    return isParent && c != null ? {'student_id': '${c.id}'} : {};
  }

  /// A key for cached answers, so another person or school never sees them.
  String get cacheScope => '${school?.code}:$type:${me?['id']}';

  Future<void> load() async {
    _prefs = await SharedPreferences.getInstance();
    final s = _prefs.getString('school');
    if (s != null) {
      try {
        school = School.fromJson(Map<String, dynamic>.from(jsonDecode(s) as Map));
      } catch (_) {
        school = null;
      }
    }
    if (school != null) {
      String? token;
      try {
        token = await _secure.read(key: 'token');
      } catch (_) {
        token = null; // storage reset (app reinstalled from a backup): sign in again
      }
      final m = _prefs.getString('me');
      if (token != null && m != null) {
        _connect(token);
        me = Map<String, dynamic>.from(jsonDecode(m) as Map);
        childId = _prefs.getInt('child');
      }
    }
    ready = true;
    notifyListeners();
    if (signedIn) refreshMe();
  }

  void _connect(String? token) {
    api = Api(base: school!.api, token: token, onSignedOut: _expired, client: client);
  }

  Future<void> chooseSchool(School s) async {
    school = s;
    await _prefs.setString('school', jsonEncode(s.toJson()));
    _connect(null);
    notifyListeners();
  }

  Future<void> forgetSchool() async {
    school = null;
    api = null;
    await _prefs.remove('school');
    notifyListeners();
  }

  /// as: "staff" or "user" (student or parent). code: the authenticator code, when asked for.
  Future<void> signIn(String as, String username, String password, {String? code}) async {
    _connect(null);
    final data = await api!.post('auth/login', {
      'as': as,
      'username': username,
      'password': password,
      if (code != null && code.isNotEmpty) 'code': code,
      'device': _deviceName(),
      'platform': kIsWeb ? 'web' : Platform.operatingSystem,
      'app_version': appVersion,
    }) as Map;
    final token = '${data['token']}';
    await _secure.write(key: 'token', value: token);
    api!.token = token;
    await _setMe(Map<String, dynamic>.from(data['user'] as Map));
    signedOutMessage = null;
    notifyListeners();
  }

  Future<void> refreshMe() async {
    try {
      final m = await api!.get('me');
      await _setMe(Map<String, dynamic>.from(m as Map));
      notifyListeners();
    } on ApiException {
      // offline: keep what we have; signed out: _expired has run
    }
  }

  Future<void> _setMe(Map<String, dynamic> m) async {
    me = m;
    await _prefs.setString('me', jsonEncode(m));
  }

  Future<void> chooseChild(int id) async {
    childId = id;
    await _prefs.setInt('child', id);
    notifyListeners();
  }

  /// Signs out this phone (or every phone of this person) on the server, then here.
  Future<void> signOut({bool everywhere = false}) async {
    try {
      await api?.post(everywhere ? 'auth/logout_all' : 'auth/logout');
    } on ApiException {
      if (everywhere) rethrow; // must reach the server; this phone alone can go offline
    }
    await _clear();
    notifyListeners();
  }

  void _expired() {
    if (!signedIn) return;
    signedOutMessage = 'You were signed out (the password was changed, or the account was switched off). Sign in again.';
    _clear().then((_) => notifyListeners());
  }

  Future<void> _clear() async {
    try {
      await _secure.delete(key: 'token');
    } catch (_) {}
    me = null;
    childId = null;
    if (api != null) api!.token = null;
    await _prefs.remove('me');
    await _prefs.remove('child');
    for (final k in _prefs.getKeys().where((k) => k.startsWith('c:')).toList()) {
      await _prefs.remove(k);
    }
  }

  String _deviceName() {
    if (kIsWeb) return 'Browser';
    final os = Platform.operatingSystem;
    return os.isEmpty ? 'Phone' : '${os[0].toUpperCase()}${os.substring(1)} phone';
  }

  // ------------------------------------------------------------------ cached answers

  /// The last answer to a request and when it came: shown when offline (MOBILE_APP_PLAN.md principle 4).
  ({dynamic data, DateTime at})? cached(String key) {
    final s = _prefs.getString('c:$cacheScope:$key');
    if (s == null) return null;
    try {
      final j = jsonDecode(s) as Map;
      return (data: j['data'], at: DateTime.parse('${j['at']}'));
    } catch (_) {
      return null;
    }
  }

  Future<void> remember(String key, dynamic data) {
    return _prefs.setString('c:$cacheScope:$key', jsonEncode({'at': DateTime.now().toIso8601String(), 'data': data}));
  }
}
