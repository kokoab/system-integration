import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:student/core/api_client.dart';
import 'package:student/core/session.dart';
import 'package:student/features/profile/profile_screen.dart';
import 'package:student/features/subjects/subjects_screen.dart';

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
  setUp(
    () => TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(
          const MethodChannel('plugins.it_nomads.com/flutter_secure_storage'),
          (_) async => null,
        ),
  );
  test('sign in sends only credentials and saves only token', () async {
    final s = Session(
      api: ApiClient(
        client: MockClient((r) async {
          expect(jsonDecode(r.body), {
            'id_number': '2026-01458',
            'password': 'secret',
          });
          expect(r.headers.containsKey('authorization'), isFalse);
          return http.Response(
            '{"token":"token","student":{"name":"Lia","id_number":"2026-01458","course":"BSIT"}}',
            200,
          );
        }),
      ),
    );
    await s.signIn('2026-01458', 'secret');
    expect(s.token, 'token');
  });
  testWidgets('join sends only normalized code once on failure', (
    tester,
  ) async {
    var writes = 0;
    final s =
        Session(
            api: ApiClient(
              client: MockClient((r) async {
                if (r.method == 'GET') return http.Response('{"data":[]}', 200);
                writes++;
                expect(jsonDecode(r.body), {'join_code': 'ABC123'});
                return http.Response('{"message":"offline"}', 503);
              }),
            ),
          )
          ..token = 'token'
          ..student = {'name': 'Lia'};
    await tester.pumpWidget(
      MaterialApp(
        home: SubjectsScreen(session: s, onUnauthorized: () {}),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Join a subject'));
    await tester.pumpAndSettle();
    await tester.enterText(
      find.widgetWithText(TextField, 'Join code'),
      'abc123',
    );
    await tester.tap(find.text('Join'));
    await tester.pumpAndSettle();
    expect(writes, 1);
    expect(find.text("Can't connect. Check your connection."), findsOneWidget);
  });
  testWidgets('profile sends only tidied name once on failure', (tester) async {
    var writes = 0;
    final s =
        Session(
            api: ApiClient(
              client: MockClient((r) async {
                if (r.method == 'GET') {
                  return http.Response(
                    '{"data":{"name":"Lia","id_number":"2026-01458","course":"BSIT"}}',
                    200,
                  );
                }
                writes++;
                expect(jsonDecode(r.body), {'name': 'Lia Mercado'});
                return http.Response('{"message":"offline"}', 503);
              }),
            ),
          )
          ..token = 'token'
          ..student = {
            'name': 'Lia',
            'id_number': '2026-01458',
            'course': 'BSIT',
          };
    await tester.pumpWidget(
      MaterialApp(
        home: ProfileScreen(session: s, onSignedOut: () {}, onUpdated: () {}),
      ),
    );
    await tester.pumpAndSettle();
    await tester.enterText(
      find.widgetWithText(TextField, 'Full name'),
      '  Lia   Mercado  ',
    );
    await tester.tap(find.text('Save changes'));
    await tester.pump();
    expect(writes, 1);
  });
}
