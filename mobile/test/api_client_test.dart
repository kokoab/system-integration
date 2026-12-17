import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:student/core/api_client.dart';

void main() {
  test('sends JSON and bearer token to the requested endpoint', () async {
    final api = ApiClient(
      client: MockClient((request) async {
        expect(request.url.toString(), 'https://localhost/api/my-subjects');
        expect(request.headers['accept'], 'application/json');
        expect(request.headers['content-type'], 'application/json');
        expect(request.headers.containsKey('cookie'), isFalse);
        expect(request.headers['authorization'], 'Bearer token');
        expect(jsonDecode(request.body), {'join_code': 'ABC123'});
        return http.Response('{"message":"Joined"}', 201);
      }),
      baseUrl: 'https://localhost/api',
    );
    expect(
      (await api.request(
        'POST',
        '/my-subjects',
        token: 'token',
        body: {'join_code': 'ABC123'},
      ))['message'],
      'Joined',
    );
  });
  for (final status in [401, 403, 422, 429, 503]) {
    test('preserves status $status and field errors', () async {
      final api = ApiClient(
        client: MockClient(
          (_) async => http.Response(
            '{"message":"problem","errors":{"name":["Invalid"]}}',
            status,
          ),
        ),
      );
      await expectLater(
        api.request('GET', '/profile'),
        throwsA(
          isA<ApiException>()
              .having((e) => e.status, 'status', status)
              .having((e) => e.errors['name'], 'field', 'Invalid'),
        ),
      );
    });
  }
  test('network failure is actionable', () async {
    final api = ApiClient(
      client: MockClient((_) async => throw http.ClientException('offline')),
    );
    await expectLater(
      api.request('GET', '/profile'),
      throwsA(
        isA<ApiException>().having(
          (e) => e.message,
          'message',
          "Can't connect. Check your connection.",
        ),
      ),
    );
  });
  test('rejects an unapproved API host', () {
    expect(
      () => ApiClient(baseUrl: 'https://example.com/api'),
      throwsArgumentError,
    );
    expect(
      () => ApiClient(baseUrl: 'http://example.com/api'),
      throwsArgumentError,
    );
  });
  test('rejects cleartext loopback hosts other than the emulator address', () {
    expect(
      () => ApiClient(baseUrl: 'http://localhost/api'),
      throwsArgumentError,
    );
    expect(
      () => ApiClient(baseUrl: 'http://127.0.0.1/api'),
      throwsArgumentError,
    );
  });
  test('rejects requests outside the configured origin', () async {
    final api = ApiClient(
      baseUrl: 'https://localhost:8088/api',
      client: MockClient((_) async => fail('must not send')),
    );
    await expectLater(
      api.request('GET', 'http://evil.test/steal', token: 'secret'),
      throwsArgumentError,
    );
    await expectLater(
      api.request('GET', '//evil.test/steal', token: 'secret'),
      throwsArgumentError,
    );
    await expectLater(
      api.request('GET', '/../admin', token: 'secret'),
      throwsArgumentError,
    );
  });
  test('does not follow redirects with a token', () async {
    final api = ApiClient(
      client: MockClient((request) async {
        expect(request.followRedirects, isFalse);
        return http.Response(
          '',
          302,
          headers: {'location': 'http://evil.test/steal'},
        );
      }),
    );
    await expectLater(
      api.request('GET', '/profile', token: 'secret'),
      throwsA(isA<ApiException>()),
    );
  });
  test('204 returns empty response', () async {
    final api = ApiClient(
      client: MockClient((_) async => http.Response('', 204)),
    );
    expect(await api.request('POST', '/sign-out'), isEmpty);
  });
}
