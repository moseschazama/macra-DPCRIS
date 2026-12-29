import 'package:material_ui/material_ui.dart';

import 'core/session.dart';
import 'core/theme.dart';
import 'features/agent/agent_shell.dart';
import 'features/customer/customer_shell.dart';
import 'features/welcome/welcome_screen.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(DpcrisApp(session: AppSession()));
}

/// One application. The welcome screen lets a person choose the customer
/// experience or the courier agent experience. The server still decides what
/// each account may do, so choosing a role in the app grants no extra rights.
class DpcrisApp extends StatefulWidget {
  const DpcrisApp({super.key, required this.session});

  final AppSession session;

  @override
  State<DpcrisApp> createState() => _DpcrisAppState();
}

class _DpcrisAppState extends State<DpcrisApp> {
  @override
  void initState() {
    super.initState();
    widget.session.bootstrap();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: widget.session,
      builder: (context, _) {
        final session = widget.session;
        final signedIn = session.signedIn;

        return MaterialApp(
          key: ValueKey('${session.role?.name ?? 'guest'}-$signedIn'),
          title: 'DPCRIS',
          debugShowCheckedModeBanner: false,
          theme: Dp.theme(),
          home: !session.ready
              ? const _Splash()
              : !signedIn
                  ? WelcomeScreen(session: session)
                  : session.role == AppRole.agent
                      ? AgentShell(session: session)
                      : CustomerShell(session: session),
        );
      },
    );
  }
}

class _Splash extends StatelessWidget {
  const _Splash();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Dp.navy,
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 64,
              height: 64,
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(18),
                border: Border.all(color: Colors.white.withValues(alpha: 0.2)),
              ),
              child: const Icon(Icons.local_shipping_outlined, color: Colors.white, size: 32),
            ),
            const SizedBox(height: 16),
            const Text(
              'DPCRIS',
              style: TextStyle(
                color: Colors.white,
                fontSize: 22,
                fontWeight: FontWeight.w800,
                letterSpacing: 2,
              ),
            ),
            const SizedBox(height: 6),
            const Text(
              'National Postal & Courier Intelligence',
              style: TextStyle(color: Colors.white60, fontSize: 12),
            ),
            const SizedBox(height: 24),
            const SizedBox(
              width: 22,
              height: 22,
              child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white54),
            ),
          ],
        ),
      ),
    );
  }
}
