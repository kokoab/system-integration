import 'package:flutter/material.dart';
import 'package:lucide_icons/lucide_icons.dart';
import '../../core/api_client.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../core/validation.dart';
import '../../core/widgets.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({
    super.key,
    required this.session,
    required this.onSignedOut,
    required this.onUpdated,
  });
  final Session session;
  final VoidCallback onSignedOut, onUpdated;
  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  late final TextEditingController name;
  String? error;
  bool busy = false, failed = false, loading = true, failedSave = false;
  @override
  void initState() {
    super.initState();
    name = TextEditingController(
      text: widget.session.student?['name']?.toString() ?? '',
    );
    load();
  }

  @override
  void dispose() {
    name.dispose();
    super.dispose();
  }

  Future<void> load() async {
    setState(() => loading = true);
    try {
      final data = await widget.session.request('GET', '/profile');
      if (!mounted) return;
      widget.session.updateStudent(
        Map<String, dynamic>.from(data['data'] as Map),
      );
      if (!mounted) return;
      if (!failedSave) {
        name.text = widget.session.student?['name']?.toString() ?? '';
      }
      setState(() {
        failed = false;
        failedSave = false;
        loading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.status == 401) {
        widget.onSignedOut();
      } else {
        setState(() {
          failed = true;
          loading = false;
        });
      }
    }
  }

  Future<void> save() async {
    final value = tidyName(name.text);
    setState(() => error = validateName(value));
    if (error != null || busy) return;
    setState(() => busy = true);
    try {
      final data = await widget.session.request(
        'PUT',
        '/profile',
        body: {'name': value},
      );
      widget.session.updateStudent(
        Map<String, dynamic>.from(data['student'] as Map),
      );
      if (!mounted) return;
      name.text = widget.session.student!['name'].toString();
      widget.onUpdated();
      if (mounted) showTalaanMessage(context, data['message'].toString());
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.status == 401) {
        widget.onSignedOut();
        return;
      }
      if (e.status == 0 || e.status == 503) {
        setState(() {
          failed = true;
          failedSave = true;
        });
      } else if (e.errors['name'] != null) {
        setState(() => error = e.errors['name']);
      } else {
        showTalaanMessage(context, e.message);
      }
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> signOut() async {
    if (busy) return;
    setState(() => busy = true);
    try {
      await widget.session.signOut();
    } on ApiException catch (_) {
      if (mounted) widget.onSignedOut();
      return;
    }
    if (mounted) widget.onSignedOut();
  }

  @override
  Widget build(BuildContext context) {
    final student = widget.session.student ?? {};
    final parts = (student['name']?.toString() ?? '')
        .split(' ')
        .where((s) => s.isNotEmpty);
    final initials = parts
        .take(2)
        .map((s) => s.characters.first)
        .join()
        .toUpperCase();
    return Scaffold(
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
          children: [
            const Text(
              'Profile',
              style: TextStyle(fontSize: 28, fontWeight: FontWeight.w600),
            ),
            const SizedBox(height: 16),
            if (loading)
              const Center(child: CircularProgressIndicator())
            else if (failed)
              StateCard(
                icon: LucideIcons.wifiOff,
                message: connectionMessage,
                action: 'Try again',
                onPressed: load,
              )
            else
              CardFrame(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.center,
                      children: [
                        Container(
                          width: 64,
                          height: 64,
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: tint,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            initials,
                            style: const TextStyle(
                              color: blue,
                              fontSize: 22,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                        const SizedBox(width: 16),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              PlaywriteName(student['name']?.toString() ?? ''),
                              Row(
                                children: [
                                  const Icon(
                                    LucideIcons.contact,
                                    color: softInk,
                                    size: 18,
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      student['id_number']?.toString() ?? '',
                                      style: const TextStyle(color: softInk),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 4),
                              Row(
                                children: [
                                  const Icon(
                                    LucideIcons.graduationCap,
                                    color: softInk,
                                    size: 18,
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      student['course']?.toString() ?? '',
                                      style: const TextStyle(color: softInk),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 24),
                    LabelledField(
                      label: 'Full name',
                      controller: name,
                      error: error,
                      maxLength: 100,
                      onChanged: (_) {
                        if (error != null) setState(() => error = null);
                      },
                    ),
                    const SizedBox(height: 20),
                    TalaanButton(
                      label: 'Save changes',
                      onPressed: busy ? null : save,
                    ),
                  ],
                ),
              ),
            const SizedBox(height: 16),
            TalaanButton(
              label: 'Sign out',
              icon: LucideIcons.logOut,
              secondary: true,
              onPressed: busy ? null : signOut,
            ),
          ],
        ),
      ),
    );
  }
}
