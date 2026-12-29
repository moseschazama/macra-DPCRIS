import 'package:flutter_test/flutter_test.dart';
import 'package:dpcris_agent/main.dart';

void main() {
  testWidgets('agent app builds', (tester) async {
    await tester.pumpWidget(const DpcrisAgentApp());
    expect(find.text('Field agent sign-in'), findsOneWidget);
  });
}
