import 'package:flutter/widgets.dart';

/// A school from api/v1/schools/lookup.
class School {
  School({
    required this.name,
    required this.code,
    required this.api,
    required this.website,
    required this.logo,
    required this.color,
    required this.kind,
    required this.institutionType,
    required this.students,
    required this.parents,
  });

  final String name;
  final String code;
  final String api;
  final String website;
  final String? logo;
  final String color;
  final String kind; // k12 | higher
  final String institutionType;
  final bool students;
  final bool parents;

  bool get higher => kind == 'higher';

  Color get seed => parseColor(color) ?? const Color(0xFF1E4F8C);

  factory School.fromJson(Map<String, dynamic> j) {
    final signIn = (j['sign_in'] as Map?) ?? const {};
    return School(
      name: '${j['name'] ?? ''}',
      code: '${j['code'] ?? ''}',
      api: '${j['api'] ?? ''}',
      website: '${j['website'] ?? ''}',
      logo: j['logo'] as String?,
      color: '${j['color'] ?? '#1e4f8c'}',
      kind: '${j['kind'] ?? 'k12'}',
      institutionType: '${j['institution_type'] ?? ''}',
      students: signIn['students'] == true,
      parents: signIn['parents'] == true,
    );
  }

  Map<String, dynamic> toJson() => {
        'name': name,
        'code': code,
        'api': api,
        'website': website,
        'logo': logo,
        'color': color,
        'kind': kind,
        'institution_type': institutionType,
        'sign_in': {'staff': true, 'students': students, 'parents': parents},
      };
}

/// A student as the API describes one (Api_people::children).
class Student {
  Student(this.j);

  final Map<String, dynamic> j;

  int get id => toInt(j['id']);
  String get name => '${j['name'] ?? ''}';
  String get admissionNo => '${j['admission_no'] ?? ''}';
  String get classSection => '${j['class'] ?? ''} ${j['section'] ?? ''}'.trim();
  String? get photo => j['photo'] as String?;
}

Color? parseColor(String? hex) {
  if (hex == null) return null;
  var h = hex.trim().replaceFirst('#', '');
  if (h.length == 3) h = h.split('').map((c) => '$c$c').join();
  if (h.length == 6) h = 'FF$h';
  if (h.length != 8) return null;
  final v = int.tryParse(h, radix: 16);
  return v == null ? null : Color(v);
}

int toInt(dynamic v) => v is int ? v : (v is num ? v.toInt() : int.tryParse('$v') ?? 0);

double toDouble(dynamic v) => v is num ? v.toDouble() : double.tryParse('$v') ?? 0;

List<Map<String, dynamic>> listOf(dynamic v) =>
    v is List ? v.whereType<Map>().map((m) => Map<String, dynamic>.from(m)).toList() : <Map<String, dynamic>>[];

/// 12500.5 -> "12,500.50", 12500 -> "12,500" (whole sums without .00, as Wallet shows them)
String money(dynamic v, [String symbol = '']) {
  final d = toDouble(v);
  final neg = d < 0;
  final parts = d.abs().toStringAsFixed(2).split('.');
  final whole = parts[0];
  final b = StringBuffer();
  for (var i = 0; i < whole.length; i++) {
    if (i > 0 && (whole.length - i) % 3 == 0) b.write(',');
    b.write(whole[i]);
  }
  final cents = parts[1] == '00' ? '' : '.${parts[1]}';
  return '${neg ? '-' : ''}$symbol$b$cents';
}

const _months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

/// "2026-12-04" -> "4 Dec 2026" (anything else as given).
String niceDate(dynamic v) {
  final d = DateTime.tryParse('${v ?? ''}');
  if (d == null) return '${v ?? ''}';
  return '${d.day} ${_months[d.month - 1]} ${d.year}';
}

String twoDigits(int n) => n.toString().padLeft(2, '0');

String clock(DateTime t) => '${twoDigits(t.hour)}:${twoDigits(t.minute)}';
