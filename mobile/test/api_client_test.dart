import 'dart:convert';
import 'dart:async';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:student/core/api_client.dart';

void main() {
  test('sends JSON and bearer token to the requested endpoint', () async {
    final api = ApiClient(
      client: MockClient((request) async {
        expect(request.url.toString(), 'http://10.0.2.2:8088/api/my-subjects');
        expect(request.headers['accept'], 'application/json');
        expect(request.headers['content-type'], 'application/json');
        expect(request.headers.containsKey('cookie'), isFalse);
        expect(request.headers['authorization'], 'Bearer token');
        expect(jsonDecode(request.body), {'join_code': 'ABC123'});
        return http.Response('{"message":"Joined"}', 201);
      }),
      baseUrl: 'http://10.0.2.2:8088/api',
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
      baseUrl: 'http://10.0.2.2:8088/api',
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
  test(
    'rejects unsupported origins and paths but permits local port override',
    () {
      for (final url in [
        'https://10.0.2.2:8088/api',
        'http://10.0.2.2:8088/other',
        'http://10.0.2.2:8088/api/x',
        'http://localhost:8088/api',
        'http://10.0.2.2/api',
        'http://10.0.2.2:8088/api?x=1',
      ]) {
        expect(() => ApiClient(baseUrl: url), throwsArgumentError, reason: url);
      }
      expect(
        ApiClient(baseUrl: 'http://10.0.2.2:8099/api').baseUrl,
        endsWith(':8099/api'),
      );
    },
  );
  test('preserves non JSON 401 and malformed error status', () async {
    for (final result in [
      http.Response('<html>', 401),
      http.Response('[]', 503),
    ]) {
      final api = ApiClient(client: MockClient((_) async => result));
      await expectLater(
        api.request('GET', '/profile'),
        throwsA(
          isA<ApiException>().having(
            (e) => e.status,
            'status',
            result.statusCode,
          ),
        ),
      );
    }
  });
  test('malformed success payload becomes handled error', () async {
    for (final body in ['[]', 'broken', '{}', '{"data":[]}']) {
      final api = ApiClient(
        client: MockClient((_) async => http.Response(body, 200)),
      );
      await expectLater(
        api.request('GET', '/profile'),
        throwsA(isA<ApiException>()),
      );
    }
  });
  test('timeout covers a stalled response body', () async {
    final body = StreamController<List<int>>();
    final api = ApiClient(
      timeout: const Duration(milliseconds: 20),
      client: MockClient.streaming(
        (_, _) async => http.StreamedResponse(body.stream, 200),
      ),
    );
    final stopwatch = Stopwatch()..start();
    await expectLater(
      api.request('GET', '/profile'),
      throwsA(
        isA<ApiException>().having(
          (e) => e.message,
          'message',
          connectionMessage,
        ),
      ),
    );
    expect(stopwatch.elapsed, lessThan(const Duration(seconds: 1)));
    await body.close();
  });
  test(
    'a 401 with a stalled body still clears authentication status',
    () async {
      final body = StreamController<List<int>>();
      final api = ApiClient(
        timeout: const Duration(milliseconds: 20),
        client: MockClient.streaming(
          (_, _) async => http.StreamedResponse(body.stream, 401),
        ),
      );
      await expectLater(
        api.request('GET', '/profile'),
        throwsA(isA<ApiException>().having((e) => e.status, 'status', 401)),
      );
      await body.close();
    },
  );
  test('a 401 survives malformed response stream', () async {
    final api = ApiClient(
      client: MockClient.streaming(
        (_, _) async => http.StreamedResponse(
          Stream<List<int>>.error(const FormatException()),
          401,
        ),
      ),
    );
    await expectLater(
      api.request('GET', '/profile'),
      throwsA(isA<ApiException>().having((e) => e.status, 'status', 401)),
    );
  });
  test('a broken response stream keeps 401 or reports a safe error', () async {
    for (final status in [401, 503]) {
      final api = ApiClient(
        client: MockClient.streaming(
          (_, _) async => http.StreamedResponse(
            Stream<List<int>>.error(StateError('bad stream')),
            status,
          ),
        ),
      );
      await expectLater(
        api.request('GET', '/profile'),
        throwsA(
          isA<ApiException>().having(
            (e) => e.status,
            'status',
            status == 401 ? 401 : 0,
          ),
        ),
      );
    }
  });
}
