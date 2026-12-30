import 'package:flutter_test/flutter_test.dart';
import 'package:ybc_mobile/main.dart';

void main() {
  testWidgets('YBC app shows a loading shell', (tester) async {
    await tester.pumpWidget(const YbcApp());
    expect(find.text('YBC Church Platform'), findsNothing);
  });
}
