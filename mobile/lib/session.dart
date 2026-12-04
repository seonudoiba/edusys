import 'dart:convert';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';
import 'config.dart';
import 'models.dart';
import 'push.dart';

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

  /// Notifications not read yet (api/v1/me/home unread_notifications, the inbox, pushes while open).
  int unread = 0;

  void setUnread(int n) {
    if (n == unread || n < 0) return;
    unread = n;
    notifyListeners();
  }

  /// Shown once on the sign-in screen after the server signed this phone out.
  String? signedOutMessage;

  bool get signedIn => api?.token != null && me != null;
  String get type => '${me?['type'] ?? ''}'; // staff | student | parent
  String get appRole => '${me?['app_role'] ?? ''}'; // teacher | lecturer | admin | staff | student | parent
  bool get isStaff => type == 'staff';
  bool get isParent => type == 'parent';
  bool get mustChangePassword => me?['must_change_password'] == true;

  /// A university, polytechnic or college (semesters, courses, GPA) rather than a primary or secondary school.
  bool get isHigher => (school?.higher ?? false) || (me?['school'] is Map && (me!['school'] as Map)['kind'] == 'higher');

  /// A K-12 member of staff (classes, attendance, scanning).
  bool get isTeacher => isStaff && !isHigher;

  /// Staff at a higher institution: lectures, course lists, lecture attendance.
  bool get isLecturer => isStaff && isHigher;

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
    await Push.forget();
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
    unread = 0;
    if (api != null) api!.token = null;
    await _prefs.remove('me');
    await _prefs.remove('child');
    for (final k in _prefs.getKeys().where((k) => k.startsWith('c:') || k.startsWith('o:')).toList()) {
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

  // ------------------------------------------------------------------ attendance taken offline

  /// Registers saved on this phone while offline, by class, section and day (the latest wins), sent by
  /// [sendPending] when the school's server answers again. Each: {body, at}.
  Map<String, Map<String, dynamic>> get pending {
    final s = _prefs.getString('o:$cacheScope');
    if (s == null) return {};
    try {
      return (jsonDecode(s) as Map).map((k, v) => MapEntry('$k', Map<String, dynamic>.from(v as Map)));
    } catch (_) {
      return {};
    }
  }

  static String registerKey(dynamic classId, dynamic sectionId, String date) => '$classId-$sectionId-$date';

  /// A lecture's attendance: by course, day and start time.
  static String lectureKey(dynamic courseId, String date, String? start) => 'lec-$courseId-$date-${start ?? ''}';

  /// A lecture's attendance saved offline (api/v1/lectures/attendance), sent with the registers.
  Future<void> queueLecture(Map<String, dynamic> body) async {
    final p = pending;
    p[lectureKey(body['course_id'], '${body['held_on']}', body['start'] as String?)] = {
      'path': 'lectures/attendance',
      'body': body,
      'at': DateTime.now().toIso8601String(),
    };
    await _prefs.setString('o:$cacheScope', jsonEncode(p));
    notifyListeners();
  }

  Future<void> queueAttendance(Map<String, dynamic> body) async {
    final p = pending;
    p[registerKey(body['class_id'], body['section_id'], '${body['date']}')] = {'body': body, 'at': DateTime.now().toIso8601String()};
    await _prefs.setString('o:$cacheScope', jsonEncode(p));
    notifyListeners();
  }

  Future<void> dropPending(String key) async {
    final p = pending..remove(key);
    if (p.isEmpty) {
      await _prefs.remove('o:$cacheScope');
    } else {
      await _prefs.setString('o:$cacheScope', jsonEncode(p));
    }
    notifyListeners();
  }

  bool _sending = false;

  /// Why a register saved offline was refused when it was sent, shown once by the Classes screen.
  String? pendingNote;

  /// Sends what was saved offline. Stops at the first offline answer; a register the server refuses (the
  /// class is no longer theirs, a student left) is dropped, as sending it again would fail the same way.
  /// Returns how many were sent.
  Future<int> sendPending() async {
    if (_sending || api == null || !signedIn) return 0;
    _sending = true;
    var sent = 0;
    try {
      for (final e in pending.entries) {
        try {
          await api!.post('${e.value['path'] ?? 'classes/attendance'}', Map<String, dynamic>.from(e.value['body'] as Map));
          sent++;
          await dropPending(e.key);
        } on ApiException catch (x) {
          if (x.offline || x.status >= 500 || x.status == 401) break;
          final b = e.value['body'] as Map;
          pendingNote =
              'The attendance for ${b['label'] ?? 'a class'} on ${niceDate(b['date'] ?? b['held_on'])}, saved on this phone, was not accepted: ${x.message}';
          await dropPending(e.key);
        }
      }
    } finally {
      _sending = false;
    }
    return sent;
  }
}
