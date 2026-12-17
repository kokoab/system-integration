import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:http/http.dart' as http;

const connectionMessage = "Can't connect. Check your connection.";

class ApiException implements Exception {
  ApiException(
    this.status,
    this.message, [
    this.errors = const {},
    this.retryAfter = 0,
  ]);
  final int status;
  final int retryAfter;
  final String message;
  final Map<String, String> errors;
}

class ApiClient {
  ApiClient({
    http.Client? client,
    String? baseUrl,
    this.timeout = const Duration(seconds: 15),
  }) : _client = client ?? http.Client(),
       baseUrl = _validateBaseUrl(
         baseUrl ??
             const String.fromEnvironment(
               'API_URL',
               defaultValue: 'http://10.0.2.2:8088/api',
             ),
       );
  static String _validateBaseUrl(String value) {
    final uri = Uri.tryParse(value);
    if (uri == null ||
        uri.scheme != 'http' ||
        uri.host != '10.0.2.2' ||
        !uri.hasPort ||
        uri.port < 1 ||
        uri.port > 65535 ||
        (uri.path != '/api' && uri.path != '/api/') ||
        uri.userInfo.isNotEmpty ||
        uri.hasQuery ||
        uri.hasFragment) {
      throw ArgumentError('API_URL must be http://10.0.2.2:<port>/api.');
    }
    return value.endsWith('/') ? value.substring(0, value.length - 1) : value;
  }

  final Duration timeout;
  final http.Client _client;
  final String baseUrl;
  Future<Map<String, dynamic>> request(
    String method,
    String path, {
    String? token,
    Map<String, dynamic>? body,
  }) async {
    if (!{'/sign-in', '/sign-out', '/my-subjects', '/profile'}.contains(path)) {
      throw ArgumentError('API request must stay on the configured origin.');
    }
    final origin = Uri.parse(baseUrl);
    final target = Uri.parse('$baseUrl$path');
    if (target.scheme != origin.scheme ||
        target.host != origin.host ||
        target.port != origin.port) {
      throw ArgumentError('API request must stay on the configured origin.');
    }
    int? status;
    try {
      final request = http.Request(method, target)..followRedirects = false;
      request.headers.addAll({
        'Accept': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
      });
      if (body != null) request.body = jsonEncode(body);
      final response = await (() async {
        final stream = await _client.send(request);
        status = stream.statusCode;
        try {
          return await http.Response.fromStream(stream);
        } catch (_) {
          if (status == 401) throw ApiException(401, 'Sign in again.');
          throw ApiException(0, connectionMessage);
        }
      })().timeout(timeout);
      Map<String, dynamic> data = {};
      try {
        final decoded = response.body.isEmpty
            ? <String, dynamic>{}
            : jsonDecode(response.body);
        if (decoded is Map<String, dynamic>) data = decoded;
      } on FormatException {
        /* Status is authoritative even for invalid JSON. */
      }
      if (response.statusCode >= 200 && response.statusCode < 300) {
        bool student(dynamic value) => value is Map && value['name'] is String;
        final valid =
            (response.statusCode == 204 &&
                path == '/sign-out' &&
                method == 'POST') ||
            (path == '/sign-in' &&
                data['token'] is String &&
                student(data['student'])) ||
            (path == '/profile' && method == 'GET' && student(data['data'])) ||
            (path == '/profile' &&
                method == 'PUT' &&
                student(data['student']) &&
                data['message'] is String) ||
            (path == '/my-subjects' &&
                method == 'GET' &&
                data['data'] is List &&
                (data['data'] as List).every(
                  (s) =>
                      s is Map &&
                      s['title'] is String &&
                      s['code'] is String &&
                      s['teacher'] is String &&
                      (s['grade'] == null || s['grade'] is String),
                )) ||
            (path == '/my-subjects' &&
                method == 'POST' &&
                data['message'] is String);
        if (!valid) throw ApiException(0, connectionMessage);
        return data;
      }
      final raw = data['errors'];
      final errors = <String, String>{};
      if (raw is Map) {
        for (final entry in raw.entries) {
          if (entry.key is String &&
              entry.value is List &&
              (entry.value as List).isNotEmpty &&
              (entry.value as List).first is String) {
            errors[entry.key.toString()] = (entry.value as List).first
                .toString();
          }
        }
      }
      throw ApiException(
        response.statusCode,
        response.statusCode == 503
            ? connectionMessage
            : (data['message'] is String
                  ? data['message'] as String
                  : connectionMessage),
        errors,
        response.statusCode == 429
            ? (int.tryParse(response.headers['retry-after'] ?? '') ?? 60).clamp(
                0,
                2147483647,
              )
            : 0,
      );
    } on SocketException {
      throw status == 401
          ? ApiException(401, 'Sign in again.')
          : ApiException(0, connectionMessage);
    } on http.ClientException {
      throw status == 401
          ? ApiException(401, 'Sign in again.')
          : ApiException(0, connectionMessage);
    } on TimeoutException {
      if (status == 401) throw ApiException(401, 'Sign in again.');
      throw ApiException(0, connectionMessage);
    } on FormatException {
      if (status == 401) throw ApiException(401, 'Sign in again.');
      throw ApiException(0, connectionMessage);
    }
  }
}
