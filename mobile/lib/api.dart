import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import 'config.dart';

/// An answer the server refused, or no answer at all (no network: status 0).
class ApiException implements Exception {
  ApiException(this.status, this.code, this.message);

  final int status;
  final String code;
  final String message;

  bool get offline => status == 0;
  bool get signedOut => status == 401 && (code == 'signed_out' || code == 'disabled');

  @override
  String toString() => message;
}

/// The EduSYS API (MOBILE_APP_PLAN.md section 4): JSON answers of the form
/// {"ok": true, "data": ...} or {"ok": false, "error": "code", "message": "text"}.
class Api {
  Api({required this.base, this.token, this.onSignedOut, http.Client? client}) : _client = client ?? _shared;

  /// The platform host, for the school lookup.
  factory Api.platform() => Api(base: platformApi);

  /// e.g. https://jena.edusys.ng/api/v1/
  final String base;
  String? token;

  /// Called when the server says the token is no good any more.
  void Function()? onSignedOut;

  static const Duration _timeout = Duration(seconds: 25);
  static final http.Client _shared = http.Client();
  final http.Client _client;

  Uri _uri(String path, [Map<String, String>? query]) {
    final uri = Uri.parse(base).resolve(path);
    if (query == null || query.isEmpty) return uri;
    return uri.replace(queryParameters: {...uri.queryParameters, ...query});
  }

  Map<String, String> get _headers => {
        'Accept': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      };

  Future<dynamic> get(String path, [Map<String, String>? query]) {
    return _send(() => _client.get(_uri(path, query), headers: _headers));
  }

  Future<dynamic> post(String path, [Map<String, dynamic>? body]) {
    return _send(() => _client.post(
          _uri(path),
          headers: {..._headers, 'Content-Type': 'application/json'},
          body: jsonEncode(body ?? const {}),
        ));
  }

  Future<dynamic> _send(Future<http.Response> Function() request) async {
    http.Response res;
    try {
      res = await request().timeout(_timeout);
    } on TimeoutException {
      throw ApiException(0, 'offline', 'The school\'s server is taking too long. Check your connection and try again.');
    } on SocketException {
      throw ApiException(0, 'offline', 'No connection. Check your internet and try again.');
    } on http.ClientException {
      throw ApiException(0, 'offline', 'No connection. Check your internet and try again.');
    } on HandshakeException {
      throw ApiException(0, 'offline', 'Could not connect securely to the school\'s server.');
    }
    dynamic json;
    try {
      json = jsonDecode(utf8.decode(res.bodyBytes));
    } catch (_) {
      json = null;
    }
    if (json is Map && json['ok'] == true) {
      return json['data'];
    }
    if (json is Map && json['ok'] == false) {
      final e = ApiException(res.statusCode, '${json['error']}', '${json['message']}');
      if (e.signedOut) onSignedOut?.call();
      throw e;
    }
    throw ApiException(res.statusCode, 'server', 'The school\'s server did not answer properly (${res.statusCode}). Try again later.');
  }
}
