import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:lucide_icons/lucide_icons.dart';
import '../../core/api_client.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../core/validation.dart';
import '../../core/widgets.dart';

class SubjectsScreen extends StatefulWidget {
  const SubjectsScreen({
    super.key,
    required this.session,
    required this.onUnauthorized,
  });
  final Session session;
  final VoidCallback onUnauthorized;
  @override
  State<SubjectsScreen> createState() => _SubjectsScreenState();
}

class _SubjectsScreenState extends State<SubjectsScreen> {
  List<dynamic>? subjects;
  bool failed = false, showingMessage = false;
  final buttonKey = GlobalKey();
  double buttonHeight = 0;

  void measureButton() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final height = buttonKey.currentContext?.size?.height ?? 0;
      if (height != buttonHeight) setState(() => buttonHeight = height);
    });
  }

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    try {
      final data = await widget.session.request('GET', '/my-subjects');
      if (mounted) {
        setState(() {
          subjects = data['data'] as List;
          failed = false;
        });
      }
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.status == 401) {
        widget.onUnauthorized();
        return;
      }
      setState(() => failed = true);
    }
  }

  Future<void> join() async {
    final message = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (_) => JoinSheet(
        session: widget.session,
        onUnauthorized: widget.onUnauthorized,
      ),
    );
    if (!mounted || message == null) return;
    await load();
    if (mounted && widget.session.token != null) {
      setState(() => showingMessage = true);
      showTalaanMessage(context, message).closed.then((_) {
        if (mounted) setState(() => showingMessage = false);
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    measureButton();
    final buttonBottom = showingMessage ? 84.0 : 16.0;
    return Scaffold(
      body: SafeArea(
        child: Stack(
          children: [
            RefreshIndicator(
              onRefresh: load,
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: EdgeInsets.fromLTRB(
                  16,
                  0,
                  16,
                  buttonHeight + buttonBottom + 56,
                ),
                children: [
                  PlaywriteName(
                    widget.session.student?['name']?.toString() ?? '',
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'My subjects',
                    style: TextStyle(fontSize: 20, fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(height: 14),
                  if (failed)
                    StateCard(
                      icon: LucideIcons.wifiOff,
                      message: connectionMessage,
                      action: 'Try again',
                      onPressed: load,
                    )
                  else if (subjects == null)
                    ...List.generate(5, (_) => const SubjectSkeleton())
                  else if (subjects!.isEmpty)
                    StateCard(
                      icon: LucideIcons.bookOpen,
                      message: 'No subjects yet',
                      action: 'Join a subject',
                      actionIcon: LucideIcons.plus,
                      onPressed: join,
                    )
                  else
                    ...subjects!.map(
                      (s) => SubjectCard(Map<String, dynamic>.from(s as Map)),
                    ),
                ],
              ),
            ),
            if (!failed && (subjects == null || subjects!.isNotEmpty))
              Positioned(
                right: 16,
                bottom: buttonBottom,
                child: NotificationListener<SizeChangedLayoutNotification>(
                  onNotification: (_) {
                    measureButton();
                    return false;
                  },
                  child: SizeChangedLayoutNotifier(
                    child: SizedBox(
                      key: buttonKey,
                      child: TalaanButton(
                        label: 'Join a subject',
                        icon: LucideIcons.plus,
                        onPressed: join,
                      ),
                    ),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class JoinSheet extends StatefulWidget {
  const JoinSheet({
    super.key,
    required this.session,
    required this.onUnauthorized,
  });
  final Session session;
  final VoidCallback onUnauthorized;
  @override
  State<JoinSheet> createState() => _JoinSheetState();
}

class _JoinSheetState extends State<JoinSheet> {
  final code = TextEditingController();
  String? error, message;
  bool busy = false;
  @override
  void dispose() {
    code.dispose();
    super.dispose();
  }

  Future<void> submit() async {
    final value = normalizeJoinCode(code.text);
    setState(() {
      error = validateJoinCode(value);
      message = null;
    });
    if (error != null || busy || widget.session.joinLimited.value) return;
    setState(() => busy = true);
    try {
      final result = await widget.session.request(
        'POST',
        '/my-subjects',
        body: {'join_code': value},
      );
      if (mounted) Navigator.pop(context, result['message'] as String);
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.status == 401) {
        Navigator.pop(context);
        widget.onUnauthorized();
        return;
      }
      setState(() {
        error = e.errors['join_code'];
        message = error == null ? e.message : null;
      });
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Padding(
    padding: EdgeInsets.fromLTRB(
      24,
      12,
      24,
      MediaQuery.viewInsetsOf(context).bottom + 24,
    ),
    child: SingleChildScrollView(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Center(
            child: Container(
              width: 32,
              height: 4,
              decoration: BoxDecoration(
                color: rule,
                borderRadius: BorderRadius.circular(4),
              ),
            ),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              const IconTile(LucideIcons.plus),
              const SizedBox(width: 16),
              const Text(
                'Join a subject',
                style: TextStyle(fontSize: 20, fontWeight: FontWeight.w600),
              ),
            ],
          ),
          const SizedBox(height: 20),
          if (message != null)
            Text(message!, style: const TextStyle(color: red)),
          LabelledField(
            label: 'Join code',
            controller: code,
            error: error,
            maxLength: 6,
            capitalization: TextCapitalization.characters,
            autocorrect: false,
            autofocus: true,
            inputFormatters: [
              TextInputFormatter.withFunction((oldValue, newValue) {
                String normalize(String value) =>
                    value.replaceAll(RegExp(r'\s'), '').toUpperCase();
                final text = normalize(newValue.text);
                final offset = newValue.selection.extentOffset.clamp(
                  0,
                  newValue.text.length,
                );
                return TextEditingValue(
                  text: text,
                  selection: TextSelection.collapsed(
                    offset: normalize(
                      newValue.text.substring(0, offset),
                    ).length,
                  ),
                );
              }),
            ],
          ),
          const SizedBox(height: 16),
          ValueListenableBuilder<bool>(
            valueListenable: widget.session.joinLimited,
            builder: (context, limited, _) => TalaanButton(
              label: 'Join',
              onPressed: busy || limited ? null : submit,
            ),
          ),
        ],
      ),
    ),
  );
}

class SubjectCard extends StatelessWidget {
  const SubjectCard(this.subject, {super.key});
  final Map<String, dynamic> subject;
  @override
  Widget build(BuildContext context) => CardFrame(
    margin: const EdgeInsets.only(bottom: 8),
    child: IntrinsicHeight(
      child: Row(
        children: [
          Expanded(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Text(
                    '${subject['title']}',
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    '${subject['code']}, ${subject['teacher']}',
                    style: const TextStyle(color: softInk, fontSize: 14),
                  ),
                ],
              ),
            ),
          ),
          Container(width: 2, color: red.withValues(alpha: .4)),
          SizedBox(
            width: 76,
            child: Center(
              child: Text(
                subject['grade']?.toString() ?? 'Not yet',
                style: TextStyle(
                  color: subject['grade'] == null ? softInk : blue,
                  fontSize: subject['grade'] == null ? 14 : 18,
                  fontWeight: subject['grade'] == null
                      ? FontWeight.w400
                      : FontWeight.w600,
                ),
              ),
            ),
          ),
        ],
      ),
    ),
  );
}

class SubjectSkeleton extends StatelessWidget {
  const SubjectSkeleton({super.key});
  @override
  Widget build(BuildContext context) => CardFrame(
    height: 72,
    margin: const EdgeInsets.only(bottom: 8),
    padding: const EdgeInsets.symmetric(horizontal: 16),
    child: Row(
      children: [
        Expanded(
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              FractionallySizedBox(
                widthFactor: .8,
                child: Container(
                  height: 12,
                  decoration: BoxDecoration(
                    color: rule,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
              ),
              const SizedBox(height: 8),
              FractionallySizedBox(
                widthFactor: .5,
                child: Container(
                  height: 12,
                  decoration: BoxDecoration(
                    color: rule,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
              ),
            ],
          ),
        ),
        Container(
          width: 44,
          height: 20,
          decoration: BoxDecoration(
            color: rule,
            borderRadius: BorderRadius.circular(6),
          ),
        ),
      ],
    ),
  );
}
