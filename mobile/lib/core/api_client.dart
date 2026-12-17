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
  ApiClient({http.Client? client, String? baseUrl})
    : _client = client ?? http.Client(),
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
        !{'http', 'https'}.contains(uri.scheme) ||
        !{'10.0.2.2', 'localhost', '127.0.0.1'}.contains(uri.host) ||
        (uri.scheme == 'http' && uri.host != '10.0.2.2') ||
        uri.userInfo.isNotEmpty ||
        uri.hasQuery ||
        uri.hasFragment) {
      throw ArgumentError(
        'API_URL must use 10.0.2.2, localhost, or 127.0.0.1; cleartext is allowed only for 10.0.2.2.',
      );
    }
    return value.endsWith('/') ? value.substring(0, value.length - 1) : value;
  }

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
    try {
      final request = http.Request(method, target)..followRedirects = false;
      request.headers.addAll({
        'Accept': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
      });
      if (body != null) request.body = jsonEncode(body);
      final response = await http.Response.fromStream(
        await _client.send(request).timeout(const Duration(seconds: 15)),
      );
      final Map<String, dynamic> data = response.body.isEmpty
          ? {}
          : jsonDecode(response.body) as Map<String, dynamic>;
      if (response.statusCode >= 200 && response.statusCode < 300) return data;
      final raw = data['errors'];
      final errors = <String, String>{};
      if (raw is Map) {
        for (final entry in raw.entries) {
          if (entry.value is List && (entry.value as List).isNotEmpty) {
            errors[entry.key.toString()] = (entry.value as List).first
                .toString();
          }
        }
      }
      throw ApiException(
        response.statusCode,
        response.statusCode == 503
            ? connectionMessage
            : (data['message']?.toString() ?? connectionMessage),
        errors,
        response.statusCode == 429
            ? (int.tryParse(response.headers['retry-after'] ?? '') ?? 60).clamp(
                0,
                2147483647,
              )
            : 0,
      );
    } on SocketException {
      throw ApiException(0, connectionMessage);
    } on http.ClientException {
      throw ApiException(0, connectionMessage);
    } on TimeoutException {
      throw ApiException(0, connectionMessage);
    } on FormatException {
      throw ApiException(0, connectionMessage);
    }
  }
}
