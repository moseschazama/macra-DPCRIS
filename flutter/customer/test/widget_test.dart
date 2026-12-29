import 'package:flutter_test/flutter_test.dart';
import 'package:dpcris_customer/main.dart';

void main() {
  testWidgets('customer app builds', (tester) async {
    await tester.pumpWidget(const DpcrisCustomerApp());
    expect(find.text('Track your parcel'), findsOneWidget);
  });
}
