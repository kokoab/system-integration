import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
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
        side: BorderSide(color: secondary ? fieldEdge : blue),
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
    this.inputFormatters,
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
  final List<TextInputFormatter>? inputFormatters;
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
        inputFormatters: inputFormatters,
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
            borderSide: BorderSide(color: error == null ? fieldEdge : red),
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

class CardFrame extends StatelessWidget {
  const CardFrame({
    super.key,
    required this.child,
    this.padding,
    this.margin,
    this.width,
    this.height,
  });
  final Widget child;
  final EdgeInsetsGeometry? padding, margin;
  final double? width, height;
  @override
  Widget build(BuildContext context) => Container(
    width: width,
    height: height,
    padding: padding,
    margin: margin,
    decoration: BoxDecoration(
      color: Colors.white,
      border: Border.all(color: rule),
      borderRadius: BorderRadius.circular(12),
    ),
    child: child,
  );
}

class IconTile extends StatelessWidget {
  const IconTile(this.icon, {super.key});
  final IconData icon;
  @override
  Widget build(BuildContext context) => Container(
    width: 48,
    height: 48,
    decoration: BoxDecoration(
      color: tint,
      borderRadius: BorderRadius.circular(8),
    ),
    child: Icon(icon, color: blue),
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
  Widget build(BuildContext context) => CardFrame(
    width: double.infinity,
    padding: const EdgeInsets.all(32),
    child: Column(
      children: [
        IconTile(icon),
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
