String tidyName(String value) => value.trim().replaceAll(RegExp(r'\s+'), ' ');
String? validateName(String value) {
  final name = tidyName(value);
  if (name.isEmpty) return 'Enter your full name.';
  if (name.runes.length < 2) return 'Use at least 2 characters.';
  if (name.runes.length > 100) return 'Use 100 characters or fewer.';
  if (!RegExp(r"^\p{L}[\p{L}\p{M} '\-.]*$", unicode: true).hasMatch(name)) {
    return 'Use letters, spaces, hyphens, apostrophes and periods only.';
  }
  return null;
}

String normalizeJoinCode(String value) => value.trim().toUpperCase();
String? validateJoinCode(String value) => normalizeJoinCode(value).length == 6
    ? null
    : 'A join code has 6 characters.';
