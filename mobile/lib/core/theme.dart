import 'package:flutter/material.dart';

const fieldEdge = Color(0xff7a859e);
const blue = Color(0xff2340b8),
    desk = Color(0xfff5f7fc),
    ink = Color(0xff1b2136),
    softInk = Color(0xff566079),
    rule = Color(0xffdce3f1),
    tint = Color(0xffe8edfb),
    red = Color(0xffb3261e);
final appTheme = ThemeData(
  useMaterial3: true,
  fontFamily: 'HankenGrotesk',
  scaffoldBackgroundColor: desk,
  colorScheme: ColorScheme.fromSeed(
    seedColor: blue,
    primary: blue,
    surface: Colors.white,
  ),
  navigationBarTheme: NavigationBarThemeData(
    backgroundColor: Colors.white,
    indicatorColor: tint,
    iconTheme: WidgetStateProperty.resolveWith(
      (states) => IconThemeData(
        color: states.contains(WidgetState.selected) ? blue : softInk,
        size: 24,
      ),
    ),
    labelTextStyle: WidgetStateProperty.resolveWith(
      (states) => TextStyle(
        color: states.contains(WidgetState.selected) ? ink : softInk,
        fontFamily: 'HankenGrotesk',
        fontSize: 14,
      ),
    ),
    indicatorShape: RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(8),
    ),
  ),
  textTheme: const TextTheme(bodyMedium: TextStyle(fontSize: 16, color: ink)),
);
