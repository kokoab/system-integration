import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:student/core/api_client.dart';
import 'package:student/core/session.dart';
import 'package:student/core/widgets.dart';
import 'package:student/features/auth/sign_in_screen.dart';
import 'package:student/features/subjects/subjects_screen.dart';
import 'package:student/features/profile/profile_screen.dart';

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

  Session session(http.Response Function(http.Request) reply) {
    final s = Session(
      api: ApiClient(client: MockClient((r) async => reply(r))),
    );
    s.token = 'token';
    s.student = {
      'name': 'Lia Mercado',
      'id_number': '2026-01458',
      'course': 'BS Information Technology',
    };
    return s;
  }

  testWidgets('sign in shows server staff message', (tester) async {
    final s = session(
      (_) => http.Response(
        '{"message":"Teachers and administrators sign in on the website."}',
        403,
      ),
    );
    await tester.pumpWidget(
      MaterialApp(
        home: SignInScreen(session: s, onSignedIn: () {}),
      ),
    );
    await tester.enterText(
      find.widgetWithText(TextField, 'ID number'),
      'T-1001',
    );
    await tester.enterText(
      find.widgetWithText(TextField, 'Password'),
      'password',
    );
    await tester.tap(find.text('Sign in').last);
    await tester.pumpAndSettle();
    expect(
      find.text('Teachers and administrators sign in on the website.'),
      findsOneWidget,
    );
  });
  testWidgets('subjects show empty state and join sheet', (tester) async {
    final s = session((_) => http.Response('{"data":[]}', 200));
    await tester.pumpWidget(
      MaterialApp(
        home: SubjectsScreen(session: s, onUnauthorized: () {}),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('No subjects yet'), findsOneWidget);
    await tester.tap(find.text('Join a subject'));
    await tester.pumpAndSettle();
    expect(find.text('Join code'), findsWidgets);
  });
  testWidgets('join code normalizes typing and paste before length limit', (
    tester,
  ) async {
    final s = session((_) => http.Response('{"data":[]}', 200));
    await tester.pumpWidget(
      MaterialApp(
        home: SubjectsScreen(session: s, onUnauthorized: () {}),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Join a subject'));
    await tester.pumpAndSettle();
    final field = find.widgetWithText(TextField, 'Join code');
    for (final value in [' ', ' n', 'n3', 'n3t', 'n3tw', 'n3tw4', 'n3tw4k']) {
      await tester.enterText(field, value);
      await tester.pump();
      expect(
        tester.widget<TextField>(field).controller!.text,
        value.replaceAll(' ', '').toUpperCase(),
      );
    }
    expect(tester.widget<TextField>(field).controller!.text, 'N3TW4K');
    await tester.enterText(field, '');
    await tester.enterText(field, ' n3tw4k ');
    await tester.pump();
    expect(tester.widget<TextField>(field).controller!.text, 'N3TW4K');
  });
  testWidgets('last grade clears join button at text scale 2', (tester) async {
    final font = FontLoader('HankenGrotesk')
      ..addFont(rootBundle.load('assets/fonts/HankenGrotesk.ttf'));
    await font.load();
    tester.view.physicalSize = const Size(375, 600);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    final s = session(
      (r) => r.method == 'GET'
          ? http.Response(
              '{"data":[{"title":"A subject","code":"A","teacher":"Teacher","grade":"1.25"},{"title":"Last subject","code":"B","teacher":"Teacher","grade":"2.75"}]}',
              200,
            )
          : http.Response('{"message":"X"}', 201),
    );
    await tester.pumpWidget(
      MaterialApp(
        theme: ThemeData(fontFamily: 'HankenGrotesk'),
        builder: (context, child) => MediaQuery(
          data: MediaQuery.of(
            context,
          ).copyWith(textScaler: const TextScaler.linear(2)),
          child: child!,
        ),
        home: SubjectsScreen(session: s, onUnauthorized: () {}),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Join a subject'));
    await tester.pumpAndSettle();
    await tester.enterText(
      find.widgetWithText(TextField, 'Join code'),
      'ABC123',
    );
    await tester.tap(find.text('Join'));
    await tester.pump(const Duration(milliseconds: 400));
    await tester.drag(find.byType(ListView).first, const Offset(0, -2000));
    await tester.pump(const Duration(milliseconds: 400));
    final grade = tester.getRect(find.text('2.75'));
    final button = tester.getRect(
      find.widgetWithText(TalaanButton, 'Join a subject'),
    );
    expect(grade.overlaps(button), isFalse);
    final lastCard = tester.getRect(
      find.ancestor(of: find.text('2.75'), matching: find.byType(SubjectCard)),
    );
    expect(lastCard.bottom, lessThanOrEqualTo(button.top - 56));
  });
  testWidgets('profile retries failed load and failed save', (tester) async {
    var offline = true;
    final s = session((r) {
      if (offline) return http.Response('{}', 503);
      return r.method == 'GET'
          ? http.Response(
              '{"data":{"name":"Lia","id_number":"1","course":"BSIT"}}',
              200,
            )
          : http.Response(
              '{"message":"Profile saved.","student":{"name":"Lia","id_number":"1","course":"BSIT"}}',
              200,
            );
    });
    await tester.pumpWidget(
      MaterialApp(
        home: ProfileScreen(session: s, onSignedOut: () {}, onUpdated: () {}),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text(connectionMessage), findsOneWidget);
    expect(find.byType(StateCard), findsOneWidget);
    offline = false;
    await tester.tap(find.text('Try again'));
    await tester.pumpAndSettle();
    expect(find.text('Save changes'), findsOneWidget);
    await tester.enterText(
      find.widgetWithText(TextField, 'Full name'),
      'Lia Draft',
    );
    offline = true;
    await tester.tap(find.text('Save changes'));
    await tester.pumpAndSettle();
    expect(find.text(connectionMessage), findsOneWidget);
    expect(find.byType(StateCard), findsOneWidget);
    offline = false;
    await tester.tap(find.text('Try again'));
    await tester.pumpAndSettle();
    expect(find.text('Save changes'), findsOneWidget);
    expect(
      tester
          .widget<TextField>(find.widgetWithText(TextField, 'Full name'))
          .controller!
          .text,
      'Lia Draft',
    );
  });
  testWidgets('profile rejects invalid names', (tester) async {
    final s = session(
      (_) => http.Response(
        '{"data":{"name":"Lia","id_number":"1","course":"BSIT"}}',
        200,
      ),
    );
    await tester.pumpWidget(
      MaterialApp(
        home: ProfileScreen(session: s, onSignedOut: () {}, onUpdated: () {}),
      ),
    );
    await tester.pumpAndSettle();
    await tester.enterText(
      find.widgetWithText(TextField, 'Full name'),
      'Lia 2',
    );
    await tester.tap(find.text('Save changes'));
    await tester.pumpAndSettle();
    expect(
      find.text('Use letters, spaces, hyphens, apostrophes and periods only.'),
      findsOneWidget,
    );
  });
  for (final scenario in [
    (
      'Wrong ID number or password.',
      422,
      '{"message":"Invalid","errors":{"id_number":["Wrong ID number or password."]}}',
    ),
    (
      'Too many attempts. Wait a minute, then try again.',
      429,
      '{"message":"Too many attempts. Wait a minute, then try again."}',
    ),
    ("Can't connect. Check your connection.", 503, '{"message":"ignored"}'),
  ]) {
    testWidgets('sign in displays ${scenario.$2}', (tester) async {
      final s = session((_) => http.Response(scenario.$3, scenario.$2));
      await tester.pumpWidget(
        MaterialApp(
          home: SignInScreen(session: s, onSignedIn: () {}),
        ),
      );
      await tester.enterText(
        find.widgetWithText(TextField, 'ID number'),
        '2026-01458',
      );
      await tester.enterText(
        find.widgetWithText(TextField, 'Password'),
        'wrong',
      );
      await tester.tap(find.text('Sign in').last);
      await tester.pumpAndSettle();
      expect(find.text(scenario.$1), findsOneWidget);
      if (scenario.$2 == 429) await tester.pump(const Duration(seconds: 60));
    });
  }
  testWidgets('subjects show grades and no-connection recovery', (
    tester,
  ) async {
    var fail = false;
    final s = session(
      (_) => fail
          ? http.Response('{"message":"offline"}', 503)
          : http.Response(
              '{"data":[{"code":"IT 101","title":"Computing","teacher":"Teacher","grade":"1.50"},{"code":"IT 102","title":"Other","teacher":"Teacher","grade":null}]}',
              200,
            ),
    );
    await tester.pumpWidget(
      MaterialApp(
        home: SubjectsScreen(session: s, onUnauthorized: () {}),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('1.50'), findsOneWidget);
    expect(find.text('Not yet'), findsOneWidget);
    fail = true;
    await tester.drag(find.byType(ListView).first, const Offset(0, 400));
    await tester.pumpAndSettle();
    expect(find.text("Can't connect. Check your connection."), findsOneWidget);
    fail = false;
    await tester.tap(find.text('Try again'));
    await tester.pumpAndSettle();
    expect(find.text('1.50'), findsOneWidget);
  });
  for (final message in [
    'No subject has this join code.',
    'You already joined this subject.',
  ]) {
    testWidgets('join displays $message', (tester) async {
      final s = session(
        (r) => r.method == 'GET'
            ? http.Response('{"data":[]}', 200)
            : http.Response(
                '{"message":"Invalid","errors":{"join_code":["$message"]}}',
                422,
              ),
      );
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
        'ABC123',
      );
      await tester.tap(find.text('Join'));
      await tester.pumpAndSettle();
      expect(find.text(message), findsOneWidget);
    });
  }
  testWidgets('profile shows server validation and success', (tester) async {
    var invalid = true;
    final s = session(
      (r) => r.method == 'GET'
          ? http.Response(
              '{"data":{"name":"Lia","id_number":"1","course":"BSIT"}}',
              200,
            )
          : invalid
          ? http.Response(
              '{"message":"Invalid","errors":{"name":["Server rejected this name."]}}',
              422,
            )
          : http.Response(
              '{"message":"Profile saved.","student":{"name":"Lia Mercado","id_number":"2026-01458","course":"BS Information Technology"}}',
              200,
            ),
    );
    await tester.pumpWidget(
      MaterialApp(
        home: ProfileScreen(session: s, onSignedOut: () {}, onUpdated: () {}),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Save changes'));
    await tester.pumpAndSettle();
    expect(find.text('Server rejected this name.'), findsOneWidget);
    invalid = false;
    await tester.tap(find.text('Save changes'));
    await tester.pump();
    expect(find.text('Profile saved.'), findsOneWidget);
  });
  testWidgets('loading state precedes the subject list', (tester) async {
    final response = Completer<http.Response>();
    final s =
        Session(api: ApiClient(client: MockClient((_) => response.future)))
          ..token = 'token'
          ..student = {'name': 'Lia'};
    await tester.pumpWidget(
      MaterialApp(
        home: SubjectsScreen(session: s, onUnauthorized: () {}),
      ),
    );
    expect(find.byType(SubjectSkeleton), findsNWidgets(5));
    response.complete(http.Response('{"data":[]}', 200));
    await tester.pumpAndSettle();
    expect(find.text('No subjects yet'), findsOneWidget);
  });
  testWidgets('joined message is shown after refreshing subjects', (
    tester,
  ) async {
    final s = session(
      (r) => r.method == 'GET'
          ? http.Response(
              '{"data":[{"title":"Ethics","code":"GE 108","teacher":"Teacher","grade":null}]}',
              200,
            )
          : http.Response('{"message":"Joined IT 221 Networking 1"}', 201),
    );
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
      'ABC123',
    );
    await tester.tap(find.text('Join'));
    await tester.pump();
    await tester.pump(const Duration(seconds: 1));
    expect(find.text('Joined IT 221 Networking 1'), findsOneWidget);
    expect(
      tester.getBottomRight(find.byType(TalaanButton).last).dy,
      lessThan(tester.getTopLeft(find.byType(SnackBar)).dy),
    );
  });
  testWidgets('sign in waits for Retry-After before another attempt', (
    tester,
  ) async {
    var calls = 0;
    final s = session((_) {
      calls++;
      return http.Response(
        '{"message":"Too many attempts. Wait a minute, then try again."}',
        429,
        headers: {'retry-after': '2'},
      );
    });
    await tester.pumpWidget(
      MaterialApp(
        home: SignInScreen(session: s, onSignedIn: () {}),
      ),
    );
    await tester.tap(find.text('Sign in').last);
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 50));
    expect(
      tester
          .widget<OutlinedButton>(
            find.ancestor(
              of: find.text('Sign in').last,
              matching: find.byType(OutlinedButton),
            ),
          )
          .onPressed,
      isNull,
    );
    await tester.tap(find.text('Sign in').last);
    await tester.pump();
    expect(calls, 1);
    await tester.pump(const Duration(seconds: 2));
    await tester.tap(find.text('Sign in').last);
    await tester.pump();
    expect(calls, 2);
    await tester.pump(const Duration(seconds: 2));
  });
  testWidgets('join waits for Retry-After before another attempt', (
    tester,
  ) async {
    var calls = 0;
    final s = session((r) {
      if (r.method == 'GET') return http.Response('{"data":[]}', 200);
      calls++;
      return http.Response(
        '{"message":"Too many attempts. Wait a minute, then try again."}',
        429,
        headers: {'retry-after': '2'},
      );
    });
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
      'ABC123',
    );
    await tester.tap(find.text('Join'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 50));
    expect(
      tester
          .widget<OutlinedButton>(
            find.ancestor(
              of: find.text('Join'),
              matching: find.byType(OutlinedButton),
            ),
          )
          .onPressed,
      isNull,
    );
    await tester.tap(find.text('Join'));
    await tester.pump();
    expect(calls, 1);
    await tester.pump(const Duration(seconds: 2));
    await tester.tap(find.text('Join'));
    await tester.pump();
    expect(calls, 2);
    await tester.pump(const Duration(seconds: 2));
  });
  testWidgets('screens remain usable at large text sizes', (tester) async {
    tester.view.physicalSize = const Size(375, 812);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    final s = session((_) => http.Response('{"data":[]}', 200));
    Widget wrap(Widget child) => MaterialApp(
      builder: (context, child) => MediaQuery(
        data: MediaQuery.of(
          context,
        ).copyWith(textScaler: const TextScaler.linear(2)),
        child: child!,
      ),
      home: child,
    );
    await tester.pumpWidget(wrap(SignInScreen(session: s, onSignedIn: () {})));
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
    await tester.pumpWidget(
      wrap(SubjectsScreen(session: s, onUnauthorized: () {})),
    );
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
    s.student!['name'] = 'Maria Cristina Evangelista-Villanueva';
    await tester.pumpWidget(
      wrap(ProfileScreen(session: s, onSignedOut: () {}, onUpdated: () {})),
    );
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
  });
  testWidgets('registration link reports missing browser', (tester) async {
    const channel = MethodChannel('app.talaan.student/links');
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(
          channel,
          (_) async => throw PlatformException(code: 'no_browser'),
        );
    addTearDown(
      () => TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
          .setMockMethodCallHandler(channel, null),
    );
    final s = session((_) => http.Response('{}', 200));
    await tester.pumpWidget(
      MaterialApp(
        home: SignInScreen(session: s, onSignedIn: () {}),
      ),
    );
    await tester.tap(
      find.text('New student? Create an account on the website'),
    );
    await tester.pump();
    expect(
      find.text('Could not open the website. Open a browser and try again.'),
      findsOneWidget,
    );
  });
  testWidgets('sign in fields stop at documented limits', (tester) async {
    final s = session((_) => http.Response('{}', 200));
    await tester.pumpWidget(
      MaterialApp(
        home: SignInScreen(session: s, onSignedIn: () {}),
      ),
    );
    expect(
      tester
          .widget<TextField>(find.widgetWithText(TextField, 'ID number'))
          .maxLength,
      20,
    );
    expect(
      tester
          .widget<TextField>(find.widgetWithText(TextField, 'Password'))
          .maxLength,
      72,
    );
  });
  testWidgets('subject and profile reuse card frame and join icon tile', (
    tester,
  ) async {
    final s = session((_) => http.Response('{"data":[]}', 200));
    await tester.pumpWidget(
      MaterialApp(
        home: SubjectsScreen(session: s, onUnauthorized: () {}),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.byType(CardFrame), findsOneWidget);
    expect(find.byType(IconTile), findsOneWidget);
    await tester.tap(find.text('Join a subject'));
    await tester.pumpAndSettle();
    expect(find.byType(IconTile), findsNWidgets(2));
    await tester.pumpWidget(
      MaterialApp(
        home: ProfileScreen(session: s, onSignedOut: () {}, onUpdated: () {}),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.byType(CardFrame), findsOneWidget);
  });
}
