import 'dart:async';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:student/core/api_client.dart';
import 'package:student/core/session.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  var recoveryPending = false;
  setUp(() {
    recoveryPending = false;
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(
          const MethodChannel('app.talaan.student/recovery'),
          (call) async {
            if (call.method == 'mark') {
              recoveryPending = true;
              return true;
            }
            if (call.method == 'clear') {
              recoveryPending = false;
              return true;
            }
            return recoveryPending;
          },
        );
  });

  TestWidgetsFlutterBinding.ensureInitialized();
  const channel = MethodChannel('plugins.it_nomads.com/flutter_secure_storage');
  final values = <String, String>{};
  setUp(() {
    values.clear();
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(channel, (call) async {
          final args = Map<dynamic, dynamic>.from(call.arguments as Map);
          switch (call.method) {
            case 'read':
              return values[args['key']];
            case 'write':
              values[args['key'] as String] = args['value'] as String;
              return null;
            case 'delete':
              values.remove(args['key']);
              return null;
          }
          return null;
        });
  });
  test('401 deletes the saved token', () async {
    final s = Session(
      api: ApiClient(
        client: MockClient(
          (_) async => http.Response('{"message":"Sign in again."}', 401),
        ),
      ),
    );
    s.token = 'secret';
    s.student = {'name': 'Lia'};
    values['token'] = 'secret';
    await expectLater(
      s.request('GET', '/profile'),
      throwsA(isA<ApiException>()),
    );
    expect(s.token, isNull);
    expect(s.student, isNull);
    expect(values, isEmpty);
  });
  test('sign out deletes the token even when offline', () async {
    final s = Session(
      api: ApiClient(
        client: MockClient((_) async => throw http.ClientException('offline')),
      ),
    );
    s.token = 'secret';
    values['token'] = 'secret';
    await expectLater(s.signOut(), throwsA(isA<ApiException>()));
    expect(s.token, isNull);
    expect(values, isEmpty);
  });
  test(
    'late responses cannot return a previous account after sign out',
    () async {
      final response = Completer<http.Response>();
      final s = Session(
        api: ApiClient(client: MockClient((_) => response.future)),
      );
      s.token = 'old';
      s.student = {'name': 'Old'};
      values['token'] = 'old';
      final pending = s.request('GET', '/profile');
      await s.clear();
      s.token = 'new';
      s.student = {'name': 'New'};
      response.complete(http.Response('{"data":{"name":"Old"}}', 200));
      await expectLater(pending, throwsA(isA<ApiException>()));
      expect(s.student!['name'], 'New');
    },
  );
  test('late 401 cannot clear a newer account', () async {
    final response = Completer<http.Response>();
    final s = Session(
      api: ApiClient(client: MockClient((_) => response.future)),
    );
    s.token = 'old';
    final pending = s.request('GET', '/profile');
    await s.clear();
    s.token = 'new';
    s.student = {'name': 'New'};
    values['token'] = 'new';
    response.complete(http.Response('{"message":"Sign in again."}', 401));
    await expectLater(pending, throwsA(isA<ApiException>()));
    expect(s.token, 'new');
    expect(values['token'], 'new');
  });
  test('unavailable keystore clears authentication on restore', () async {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(channel, (call) async {
          if (call.method == 'read') {
            throw PlatformException(code: 'invalid_key');
          }
          return null;
        });
    final s = Session();
    await s.restore();
    expect(s.token, isNull);
    expect(s.student, isNull);
  });
  test('late sign in cannot restore an earlier session', () async {
    final response = Completer<http.Response>();
    final s = Session(
      api: ApiClient(client: MockClient((_) => response.future)),
    );
    final pending = s.signIn('old', 'password');
    await s.clear();
    response.complete(
      http.Response('{"token":"old","student":{"name":"Old"}}', 200),
    );
    await expectLater(pending, throwsA(isA<ApiException>()));
    expect(s.token, isNull);
    expect(s.student, isNull);
    expect(values, isEmpty);
  });
  test('a delayed token write cannot survive sign out', () async {
    final started = Completer<void>();
    final finish = Completer<void>();
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(channel, (call) async {
          final args = Map<dynamic, dynamic>.from(call.arguments as Map);
          if (call.method == 'write') {
            started.complete();
            await finish.future;
            values[args['key'] as String] = args['value'] as String;
          }
          if (call.method == 'delete') values.remove(args['key']);
          return null;
        });
    final s = Session(
      api: ApiClient(
        client: MockClient(
          (_) async =>
              http.Response('{"token":"old","student":{"name":"Old"}}', 200),
        ),
      ),
    );
    final pending = s.signIn('old', 'password');
    final rejected = expectLater(pending, throwsA(isA<ApiException>()));
    await started.future;
    final clearing = s.clear();
    finish.complete();
    await rejected;
    await clearing;
    expect(values, isEmpty);
    expect(s.token, isNull);
    expect(s.student, isNull);
  });
  test('a delayed token read cannot restore a cleared session', () async {
    final started = Completer<void>();
    final finish = Completer<void>();
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(channel, (call) async {
          if (call.method == 'read') {
            started.complete();
            await finish.future;
            return 'old';
          }
          return null;
        });
    final s = Session();
    final pending = s.restore();
    await started.future;
    final clearing = s.clear();
    finish.complete();
    await pending;
    await clearing;
    expect(s.token, isNull);
    expect(s.student, isNull);
  });
  test('a failed secure write leaves no authenticated session', () async {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(channel, (call) async {
          if (call.method == 'write') {
            throw PlatformException(code: 'invalid_key');
          }
          return null;
        });
    final s = Session(
      api: ApiClient(
        client: MockClient(
          (_) async =>
              http.Response('{"token":"old","student":{"name":"Old"}}', 200),
        ),
      ),
    );
    await expectLater(
      s.signIn('old', 'password'),
      throwsA(isA<ApiException>()),
    );
    expect(s.token, isNull);
    expect(s.student, isNull);
  });
  test('sign out sends the bearer once and clears token and student', () async {
    var calls = 0;
    final s =
        Session(
            api: ApiClient(
              client: MockClient((r) async {
                calls++;
                expect(r.method, 'POST');
                expect(r.url.path, '/api/sign-out');
                expect(r.headers['authorization'], 'Bearer secret');
                return http.Response('', 204);
              }),
            ),
          )
          ..token = 'secret'
          ..student = {'name': 'Lia'};
    values['token'] = 'secret';
    await s.signOut();
    expect(calls, 1);
    expect(s.token, isNull);
    expect(s.student, isNull);
    expect(values, isEmpty);
  });
  test('sign in persists only the bearer token', () async {
    final s = Session(
      api: ApiClient(
        client: MockClient(
          (_) async =>
              http.Response('{"token":"secret","student":{"name":"Lia"}}', 200),
        ),
      ),
    );
    await s.signIn('id', 'password');
    expect(values, {'token': 'secret'});
  });
  test(
    'double storage deletion failure still attempts server revocation',
    () async {
      var calls = 0;
      TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
          .setMockMethodCallHandler(channel, (call) async {
            if (call.method == 'delete' || call.method == 'deleteAll') {
              throw PlatformException(code: 'bad_key');
            }
            return 'old';
          });
      final s =
          Session(
              api: ApiClient(
                client: MockClient((_) async {
                  calls++;
                  return http.Response('', 204);
                }),
              ),
            )
            ..token = 'old'
            ..student = {'name': 'Old'};
      await s.signOut();
      expect(calls, 1);
      expect(s.token, isNull);
      expect(s.student, isNull);
      expect(s.storageCleanupFailed, isTrue);
      await s.restore();
      expect(s.token, isNull);
    },
  );
  test('non JSON 401 clears state despite failed storage cleanup', () async {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(channel, (call) async {
          throw PlatformException(code: 'bad_key');
        });
    final s =
        Session(
            api: ApiClient(
              client: MockClient((_) async => http.Response('<html>', 401)),
            ),
          )
          ..token = 'old'
          ..student = {'name': 'Old'};
    await expectLater(
      s.request('GET', '/profile'),
      throwsA(isA<ApiException>().having((e) => e.status, 'status', 401)),
    );
    expect(s.token, isNull);
    expect(s.student, isNull);
    expect(s.storageCleanupFailed, isTrue);
  });
  test('startup storage and cleanup failures remain recoverable', () async {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(channel, (_) async {
          throw PlatformException(code: 'bad_key');
        });
    final s = Session();
    await s.restore();
    expect(s.token, isNull);
    expect(s.storageCleanupFailed, isTrue);
  });
}
