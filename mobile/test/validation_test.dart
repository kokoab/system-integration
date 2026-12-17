import 'package:flutter_test/flutter_test.dart';
import 'package:student/core/validation.dart';

void main() {
  test('names are tidied and validated', () {
    expect(tidyName('  Lia   Mercado '), 'Lia Mercado');
    expect(validateName(''), 'Enter your full name.');
    expect(validateName('A'), 'Use at least 2 characters.');
    expect(validateName('a' * 101), 'Use 100 characters or fewer.');
    expect(
      validateName('Lia 2'),
      'Use letters, spaces, hyphens, apostrophes and periods only.',
    );
    expect(validateName('Éva Santos'), isNull);
    expect(validateName('Jose\u0301 Santos'), isNull);
    expect(validateName('लिया'), isNull);
    expect(validateName('Ñuñez'), isNull);
    expect(validateName('Zoë'), isNull);
  });
  test('join codes are trimmed and uppercased and require six characters', () {
    expect(normalizeJoinCode(' ab12cd '), 'AB12CD');
    expect(validateJoinCode('ABC'), 'A join code has 6 characters.');
    expect(validateJoinCode('ABC123'), isNull);
  });
}
