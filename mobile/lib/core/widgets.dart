import 'package:flutter/material.dart';
import 'package:lucide_icons/lucide_icons.dart';
import 'theme.dart';

class TalaanButton extends StatelessWidget {
  const TalaanButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.icon,
    this.secondary = false,
  });
  final String label;
  final VoidCallback? onPressed;
  final IconData? icon;
  final bool secondary;
  @override
  Widget build(BuildContext context) => SizedBox(
    height: 48,
    child: OutlinedButton(
      onPressed: onPressed,
      style: OutlinedButton.styleFrom(
        backgroundColor: secondary ? Colors.white : blue,
        foregroundColor: secondary ? ink : Colors.white,
        side: BorderSide(color: secondary ? const Color(0xff7a859e) : blue),
        shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.horizontal(
            left: Radius.circular(8),
            right: Radius.circular(28),
          ),
        ),
        padding: const EdgeInsets.symmetric(horizontal: 20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 20),
            const SizedBox(width: 12),
          ],
          Flexible(
            child: Text(
              label,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
            ),
          ),
        ],
      ),
    ),
  );
}

class LabelledField extends StatelessWidget {
  const LabelledField({
    super.key,
    required this.label,
    required this.controller,
    this.error,
    this.obscure = false,
    this.suffix,
    this.maxLength,
    this.capitalization = TextCapitalization.none,
    this.autocorrect = true,
    this.onChanged,
    this.autofocus = false,
  });
  final String label;
  final TextEditingController controller;
  final String? error;
  final bool obscure;
  final Widget? suffix;
  final int? maxLength;
  final TextCapitalization capitalization;
  final bool autocorrect;
  final ValueChanged<String>? onChanged;
  final bool autofocus;
  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(
        label,
        style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w500),
      ),
      const SizedBox(height: 8),
      TextField(
        controller: controller,
        obscureText: obscure,
        style: TextStyle(
          fontSize: 16,
          fontFamily: obscure ? 'Inter' : 'HankenGrotesk',
        ),
        maxLength: maxLength,
        textCapitalization: capitalization,
        autocorrect: autocorrect,
        onChanged: onChanged,
        autofocus: autofocus,
        decoration: InputDecoration(
          labelText: label,
          counterText: '',
          floatingLabelBehavior: FloatingLabelBehavior.never,
          labelStyle: const TextStyle(color: Colors.transparent, fontSize: 0),
          suffixIcon: suffix,
          contentPadding: const EdgeInsets.symmetric(
            horizontal: 12,
            vertical: 14,
          ),
          border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(8),
            borderSide: BorderSide(
              color: error == null ? const Color(0xff7a859e) : red,
            ),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(8),
            borderSide: BorderSide(color: error == null ? blue : red, width: 2),
          ),
        ),
      ),
      if (error != null)
        Padding(
          padding: const EdgeInsets.only(top: 6),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(LucideIcons.alertCircle, color: red, size: 18),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  error!,
                  style: const TextStyle(color: red, fontSize: 14),
                ),
              ),
            ],
          ),
        ),
    ],
  );
}

class PlaywriteName extends StatelessWidget {
  const PlaywriteName(this.name, {super.key});
  final String name;
  @override
  Widget build(BuildContext context) => Text(
    name,
    style: const TextStyle(
      fontFamily: 'Playwrite',
      fontSize: 29,
      color: ink,
      height: 1.5,
    ),
  );
}

class SubjectCard extends StatelessWidget {
  const SubjectCard(this.subject, {super.key});
  final Map<String, dynamic> subject;
  @override
  Widget build(BuildContext context) => Container(
    margin: const EdgeInsets.only(bottom: 8),
    decoration: BoxDecoration(
      color: Colors.white,
      border: Border.all(color: rule),
      borderRadius: BorderRadius.circular(12),
    ),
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

class StateCard extends StatelessWidget {
  const StateCard({
    super.key,
    required this.icon,
    required this.message,
    required this.action,
    required this.onPressed,
    this.actionIcon,
  });
  final IconData icon;
  final IconData? actionIcon;
  final String message, action;
  final VoidCallback onPressed;
  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.all(32),
    decoration: BoxDecoration(
      color: Colors.white,
      border: Border.all(color: rule),
      borderRadius: BorderRadius.circular(12),
    ),
    child: Column(
      children: [
        Container(
          width: 48,
          height: 48,
          decoration: BoxDecoration(
            color: tint,
            borderRadius: BorderRadius.circular(8),
          ),
          child: Icon(icon, color: blue),
        ),
        const SizedBox(height: 16),
        Text(
          message,
          textAlign: TextAlign.center,
          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
        ),
        const SizedBox(height: 16),
        TalaanButton(label: action, onPressed: onPressed, icon: actionIcon),
      ],
    ),
  );
}

ScaffoldFeatureController<SnackBar, SnackBarClosedReason> showTalaanMessage(
  BuildContext context,
  String message,
) {
  final messenger = ScaffoldMessenger.of(context);
  messenger.hideCurrentSnackBar();
  return messenger.showSnackBar(
    SnackBar(
      content: Text(message),
      behavior: SnackBarBehavior.floating,
      backgroundColor: ink,
    ),
  );
}

class TalaanMark extends StatelessWidget {
  const TalaanMark({super.key});
  @override
  Widget build(BuildContext context) => SizedBox(
    width: 32,
    height: 32,
    child: CustomPaint(painter: _MarkPainter()),
  );
}

class _MarkPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final white = Paint()..color = Colors.white;
    final cutout = Paint()..color = blue;
    canvas.drawRRect(
      RRect.fromRectAndRadius(Offset.zero & size, const Radius.circular(6)),
      white,
    );
    canvas.drawRRect(
      RRect.fromRectAndCorners(
        const Rect.fromLTWH(0, 7, 26, 9),
        topRight: const Radius.circular(5),
        bottomRight: const Radius.circular(5),
      ),
      cutout,
    );
    canvas.drawRRect(
      RRect.fromRectAndCorners(
        const Rect.fromLTWH(9, 14, 9, 12),
        bottomLeft: const Radius.circular(5),
        bottomRight: const Radius.circular(5),
      ),
      cutout,
    );
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

class SubjectSkeleton extends StatelessWidget {
  const SubjectSkeleton({super.key});
  @override
  Widget build(BuildContext context) => Container(
    height: 72,
    margin: const EdgeInsets.only(bottom: 8),
    padding: const EdgeInsets.symmetric(horizontal: 16),
    decoration: BoxDecoration(
      color: Colors.white,
      border: Border.all(color: rule),
      borderRadius: BorderRadius.circular(12),
    ),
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
