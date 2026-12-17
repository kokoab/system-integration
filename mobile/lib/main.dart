import 'package:flutter/material.dart';
import 'core/session.dart';
import 'core/api_client.dart';
import 'core/theme.dart';
import 'core/widgets.dart';
import 'features/auth/sign_in_screen.dart';
import 'features/subjects/subjects_screen.dart';
import 'features/profile/profile_screen.dart';
import 'package:lucide_icons/lucide_icons.dart';

void main() => runApp(const TalaanApp());

class TalaanApp extends StatefulWidget {
  const TalaanApp({super.key});
  @override
  State<TalaanApp> createState() => _TalaanAppState();
}

class _TalaanAppState extends State<TalaanApp> {
  final session = Session();
  bool loading = true;
  String? error;
  int page = 0;
  @override
  void initState() {
    super.initState();
    restore();
  }

  Future<void> restore() async {
    await session.restore();
    if (session.token != null) {
      try {
        final data = await session.request('GET', '/profile');
        session.student = Map<String, dynamic>.from(data['data'] as Map);
      } on ApiException catch (e) {
        if (e.status != 401) error = e.message;
      }
    }
    if (mounted) setState(() => loading = false);
  }

  void signedOut() {
    setState(() {
      page = 0;
      error = null;
    });
  }

  @override
  Widget build(BuildContext context) => MaterialApp(
    title: 'Talaan',
    debugShowCheckedModeBanner: false,
    theme: appTheme,
    home: loading
        ? const Scaffold(body: Center(child: CircularProgressIndicator()))
        : error != null
        ? Scaffold(
            body: Center(
              child: StateCard(
                icon: LucideIcons.wifiOff,
                message: error!,
                action: 'Try again',
                onPressed: () {
                  setState(() {
                    loading = true;
                    error = null;
                  });
                  restore();
                },
              ),
            ),
          )
        : session.token == null
        ? SignInScreen(session: session, onSignedIn: () => setState(() {}))
        : Scaffold(
            body: page == 0
                ? SubjectsScreen(session: session, onUnauthorized: signedOut)
                : ProfileScreen(
                    session: session,
                    onSignedOut: signedOut,
                    onUpdated: () => setState(() {}),
                  ),
            bottomNavigationBar: NavigationBar(
              selectedIndex: page,
              onDestinationSelected: (value) => setState(() => page = value),
              destinations: const [
                NavigationDestination(
                  icon: Icon(LucideIcons.bookOpen),
                  label: 'My subjects',
                ),
                NavigationDestination(
                  icon: Icon(LucideIcons.userCircle),
                  label: 'Profile',
                ),
              ],
            ),
          ),
  );
}
