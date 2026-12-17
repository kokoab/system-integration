import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:student/core/api_client.dart';
import 'package:student/core/session.dart';
import 'package:student/main.dart';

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
  setUp(
    () => TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(
          channel,
          (call) async => call.method == 'read' ? 'token' : null,
        ),
  );
  testWidgets('late 401 switches to sign in even after opening profile', (
    tester,
  ) async {
    final pending = Completer<http.Response>();
    final s = Session(
      api: ApiClient(
        client: MockClient(
          (r) async => r.url.path.endsWith('/profile')
              ? http.Response(
                  '{"data":{"name":"Lia","id_number":"1","course":"BSIT"}}',
                  200,
                )
              : pending.future,
        ),
      ),
    );
    await tester.pumpWidget(TalaanApp(session: s));
    await tester.pump();
    await tester.pump();
    await tester.tap(find.text('Profile'));
    await tester.pump();
    pending.complete(http.Response('<html>', 401));
    await tester.pump();
    await tester.pump();
    expect(find.text('Sign in'), findsWidgets);
    expect(find.text('Profile'), findsNothing);
  });
  testWidgets('401 closes an open join sheet', (tester) async {
    final pending = Completer<http.Response>();
    final s = Session(
      api: ApiClient(
        client: MockClient((r) async {
          if (r.url.path.endsWith('/profile')) {
            return http.Response(
              '{"data":{"name":"Lia","id_number":"1","course":"BSIT"}}',
              200,
            );
          }
          if (r.method == 'GET') return http.Response('{"data":[]}', 200);
          return pending.future;
        }),
      ),
    );
    await tester.pumpWidget(TalaanApp(session: s));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Join a subject'));
    await tester.pumpAndSettle();
    await tester.enterText(
      find.widgetWithText(TextField, 'Join code'),
      'ABC123',
    );
    await tester.tap(find.text('Join'));
    await tester.pump();
    pending.complete(http.Response('', 401));
    await tester.pump();
    await tester.pump();
    expect(find.text('Sign in'), findsWidgets);
    expect(find.text('Join code'), findsNothing);
  });
  testWidgets(
    'offline sign out warning survives navigation during revocation',
    (tester) async {
      final pending = Completer<http.Response>();
      final s = Session(
        api: ApiClient(
          client: MockClient((r) async {
            if (r.url.path.endsWith('/sign-out')) return pending.future;
            if (r.url.path.endsWith('/profile')) {
              return http.Response(
                '{"data":{"name":"Lia","id_number":"1","course":"BSIT"}}',
                200,
              );
            }
            return http.Response('{"data":[]}', 200);
          }),
        ),
      );
      await tester.pumpWidget(TalaanApp(session: s));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Profile'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Sign out'));
      await tester.pump();
      await tester.pump();
      pending.completeError(http.ClientException('offline'));
      await tester.pump();
      await tester.pump();
      expect(
        find.text(
          'Signed out on this device. Server sign-out could not be confirmed.',
        ),
        findsOneWidget,
      );
    },
  );
  testWidgets('profile save can finish after tab change', (tester) async {
    final pending = Completer<http.Response>();
    final s = Session(
      api: ApiClient(
        client: MockClient((r) async {
          if (r.method == 'PUT') return pending.future;
          if (r.url.path.endsWith('/profile')) {
            return http.Response(
              '{"data":{"name":"Lia","id_number":"1","course":"BSIT"}}',
              200,
            );
          }
          return http.Response('{"data":[]}', 200);
        }),
      ),
    );
    await tester.pumpWidget(TalaanApp(session: s));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Profile'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Save changes'));
    await tester.pump();
    await tester.tap(find.text('My subjects'));
    await tester.pump();
    pending.complete(
      http.Response(
        '{"message":"Profile saved.","student":{"name":"Lia Changed","id_number":"1","course":"BSIT"}}',
        200,
      ),
    );
    await tester.pump();
    await tester.pump();
    expect(tester.takeException(), isNull);
  });
  testWidgets(
    'unrecoverable storage failure leaves startup and shows recovery',
    (tester) async {
      TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
          .setMockMethodCallHandler(
            channel,
            (_) async => throw PlatformException(code: 'bad_key'),
          );
      final s = Session();
      await tester.pumpWidget(TalaanApp(session: s));
      await tester.pumpAndSettle();
      expect(find.text('Sign in'), findsWidgets);
      expect(find.textContaining('Clear the app storage'), findsOneWidget);
    },
  );
}
