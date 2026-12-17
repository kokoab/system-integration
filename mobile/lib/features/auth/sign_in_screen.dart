import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:lucide_icons/lucide_icons.dart';
import '../../core/api_client.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../core/widgets.dart';

class SignInScreen extends StatefulWidget {
  const SignInScreen({
    super.key,
    required this.session,
    required this.onSignedIn,
  });
  final Session session;
  final VoidCallback onSignedIn;
  @override
  State<SignInScreen> createState() => _SignInScreenState();
}

class _SignInScreenState extends State<SignInScreen> {
  final id = TextEditingController(), password = TextEditingController();
  String? message, idError, passwordError;
  bool busy = false, hidden = true;
  @override
  void initState() {
    super.initState();
    message = widget.session.recoveryMessage;
  }

  @override
  void dispose() {
    id.dispose();
    password.dispose();
    super.dispose();
  }

  Future<void> signIn() async {
    if (busy || widget.session.signInLimited.value) return;
    setState(() {
      busy = true;
      message = idError = passwordError = null;
    });
    try {
      await widget.session.signIn(id.text.trim(), password.text);
      if (mounted) {
        password.clear();
        widget.onSignedIn();
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          idError = e.errors['id_number'];
          passwordError = e.errors['password'];
          if (idError == null && passwordError == null) message = e.message;
        });
      }
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> openRegistration() async {
    try {
      await const MethodChannel(
        'app.talaan.student/links',
      ).invokeMethod<void>('register');
    } on PlatformException {
      if (mounted) {
        showTalaanMessage(
          context,
          'Could not open the website. Open a browser and try again.',
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) => AnnotatedRegion<SystemUiOverlayStyle>(
    value: SystemUiOverlayStyle.light,
    child: Scaffold(
      backgroundColor: blue,
      body: SafeArea(
        child: LayoutBuilder(
          builder: (context, constraints) => SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 24),
            child: ConstrainedBox(
              constraints: BoxConstraints(minHeight: constraints.maxHeight),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SizedBox(height: 16),
                  const Row(
                    children: [
                      TalaanMark(),
                      SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          'Talaan',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 26,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ],
                  ),
                  SizedBox(height: constraints.maxHeight * .12),
                  Container(
                    padding: const EdgeInsets.all(24),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        const Text(
                          'Sign in',
                          style: TextStyle(
                            fontSize: 22,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 20),
                        if ((message ?? widget.session.recoveryMessage) !=
                            null) ...[
                          Container(
                            padding: const EdgeInsets.all(16),
                            decoration: BoxDecoration(
                              color: const Color(0xfffaeae9),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Row(
                              children: [
                                const Icon(LucideIcons.alertCircle, color: red),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Text(
                                    message ?? widget.session.recoveryMessage!,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: 20),
                        ],
                        LabelledField(
                          label: 'ID number',
                          maxLength: 20,
                          controller: id,
                          error: idError,
                        ),
                        const SizedBox(height: 16),
                        LabelledField(
                          label: 'Password',
                          maxLength: 72,
                          controller: password,
                          error: passwordError,
                          obscure: hidden,
                          suffix: IconButton(
                            tooltip: hidden ? 'Show password' : 'Hide password',
                            onPressed: () => setState(() => hidden = !hidden),
                            icon: Icon(
                              hidden ? LucideIcons.eye : LucideIcons.eyeOff,
                            ),
                          ),
                        ),
                        const SizedBox(height: 16),
                        ValueListenableBuilder<bool>(
                          valueListenable: widget.session.signInLimited,
                          builder: (context, limited, _) => TalaanButton(
                            label: message == connectionMessage
                                ? 'Try again'
                                : 'Sign in',
                            onPressed: busy || limited ? null : signIn,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),
                  TextButton(
                    onPressed: openRegistration,
                    child: const Text(
                      'New student? Create an account on the website',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: Colors.white,
                        decoration: TextDecoration.underline,
                        decorationColor: Colors.white,
                        fontSize: 15,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    ),
  );
}
