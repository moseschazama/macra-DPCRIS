import 'package:dpcris_app/core/format.dart';
import 'package:dpcris_app/core/session.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('turns status codes into readable text and colours', () {
    expect(humanize('in_transit'), 'In transit');
    expect(titleCase('cross_border'), 'Cross Border');
    expect(toneForStatus('collected'), Tone.success);
    expect(toneForStatus('exception'), Tone.danger);
    expect(toneForStatus('in_transit'), Tone.info);
  });

  test('formats dates and survives missing values', () {
    expect(formatDateTime(null), '—');
    expect(formatDay('2026-12-29T09:30:00Z'), isNot('—'));
    expect(formatRelative('2026-12-29T09:30:00Z'), isNot(''));
  });

  test('generates unique parcel and event identifiers', () {
    final first = AppSession.newUuid();
    final second = AppSession.newUuid();

    expect(first, isNot(second));
    expect(first.split('-').length, 5);
    expect(first.substring(14, 15), '4');
    expect(first.length, 36);
  });

  test('tracks progress from registered to collected', () {
    expect(trackingProgress('registered'), lessThan(trackingProgress('in_transit')));
    expect(trackingProgress('collected'), 1);
  });
}
