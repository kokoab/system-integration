import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'api_client.dart';

class Session extends ChangeNotifier {
  Session({ApiClient? api, FlutterSecureStorage? storage})
    : api = api ?? ApiClient(),
      storage = storage ?? const FlutterSecureStorage();
  final ApiClient api;
  final FlutterSecureStorage storage;
  static const _recovery = MethodChannel('app.talaan.student/recovery');
  String? token;
  Map<String, dynamic>? student;
  bool revocationUnconfirmed = false;
  bool storageCleanupFailed = false;
  String? get recoveryMessage => storageCleanupFailed
      ? 'Could not remove sign-in from this device. Clear the app storage before signing in again.'
      : revocationUnconfirmed
      ? 'Signed out on this device. Server sign-out could not be confirmed.'
      : null;
  void updateStudent(Map<String, dynamic> value) {
    student = value;
    notifyListeners();
  }

  int _generation = 0;
  Future<void> _storageQueue = Future.value();
  Future<T> _store<T>(Future<T> Function() action) {
    final operation = _storageQueue.then((_) => action());
    _storageQueue = operation.then<void>(
      (_) {},
      onError: (Object _, StackTrace __) {},
    );
    return operation;
  }

  final signInLimited = ValueNotifier(false);
  final joinLimited = ValueNotifier(false);
  Timer? _signInTimer, _joinTimer;
  void _limit(ValueNotifier<bool> flag, int seconds, {required bool signIn}) {
    flag.value = true;
    final timer = Timer(Duration(seconds: seconds), () => flag.value = false);
    if (signIn) {
      _signInTimer?.cancel();
      _signInTimer = timer;
    } else {
      _joinTimer?.cancel();
      _joinTimer = timer;
    }
  }

  Future<void> restore() async {
    if (storageCleanupFailed) return;
    final generation = _generation;
    try {
      final pending = await _recovery.invokeMethod<bool>('pending') ?? true;
      if (generation != _generation) return;
      if (pending) {
        storageCleanupFailed = true;
        notifyListeners();
        return;
      }
      final saved = await _store(() => storage.read(key: 'token'));
      if (generation == _generation) token = saved;
    } on PlatformException {
      if (generation == _generation) await clear();
    } on MissingPluginException {
      if (generation == _generation) {
        storageCleanupFailed = true;
        notifyListeners();
      }
    } catch (_) {
      if (generation == _generation) {
        storageCleanupFailed = true;
        notifyListeners();
      }
    }
  }

  Future<Map<String, dynamic>> request(
    String method,
    String path, {
    Map<String, dynamic>? body,
  }) async {
    final generation = _generation;
    try {
      final result = await api.request(method, path, token: token, body: body);
      if (generation != _generation) throw ApiException(-1, 'Session changed.');
      return result;
    } on ApiException catch (e) {
      if (generation != _generation) throw ApiException(-1, 'Session changed.');
      if (e.status == 401) await clear();
      if (e.status == 429 && path == '/my-subjects' && method == 'POST') {
        _limit(joinLimited, e.retryAfter, signIn: false);
      }
      rethrow;
    }
  }

  Future<void> signIn(String id, String password) async {
    if (storageCleanupFailed) throw ApiException(0, recoveryMessage!);
    final generation = _generation;
    final Map<String, dynamic> result;
    try {
      result = await api.request(
        'POST',
        '/sign-in',
        body: {'id_number': id, 'password': password},
      );
    } on ApiException catch (e) {
      if (generation != _generation) throw ApiException(-1, 'Session changed.');
      if (e.status == 429) _limit(signInLimited, e.retryAfter, signIn: true);
      rethrow;
    }
    if (generation != _generation) throw ApiException(-1, 'Session changed.');
    _generation++;
    final current = _generation;
    final issuedToken = result['token'] as String;
    token = issuedToken;
    student = Map<String, dynamic>.from(result['student'] as Map);
    revocationUnconfirmed = false;
    try {
      await _store(() => storage.write(key: 'token', value: issuedToken));
    } catch (_) {
      if (current == _generation) await clear();
      throw ApiException(0, "Can't save sign-in. Try again.");
    }
    if (current != _generation) throw ApiException(-1, 'Session changed.');
    notifyListeners();
  }

  Future<void> clear() async {
    _generation++;
    token = null;
    student = null;
    notifyListeners();
    await _store(() async {
      bool marked = false;
      try {
        marked = await _recovery.invokeMethod<bool>('mark') ?? false;
      } catch (_) {
        marked = false;
      }
      bool deleted = false;
      try {
        await storage.delete(key: 'token');
        deleted = true;
      } catch (_) {
        try {
          await storage.deleteAll();
          deleted = true;
        } catch (_) {
          deleted = false;
        }
      }
      if (deleted && marked) {
        try {
          marked = !(await _recovery.invokeMethod<bool>('clear') ?? false);
        } catch (_) {
          marked = true;
        }
      }
      if (!deleted || marked) {
        storageCleanupFailed = true;
        notifyListeners();
      }
    });
  }

  Future<void> signOut() async {
    final oldToken = token;
    // Start revocation before cleanup; memory is cleared immediately either way.
    final revocation = api
        .request('POST', '/sign-out', token: oldToken)
        .then<ApiException?>(
          (_) => null,
          onError: (Object error) => error is ApiException
              ? error
              : ApiException(0, connectionMessage),
        );
    await clear();
    final failure = await revocation;
    if (failure != null) {
      revocationUnconfirmed = failure.status != 401;
      notifyListeners();
      throw failure;
    }
  }
}
