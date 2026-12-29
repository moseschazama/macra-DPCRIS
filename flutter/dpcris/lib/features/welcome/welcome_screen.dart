import 'package:material_ui/material_ui.dart';

import '../../core/format.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';
import '../auth/register_screen.dart';
import '../auth/sign_in_screen.dart';
import '../settings/api_settings_sheet.dart';
import '../tracking/track_screen.dart';

/// One app, two experiences. A person chooses how they will use DPCRIS here.
class WelcomeScreen extends StatefulWidget {
  const WelcomeScreen({super.key, required this.session});

  final AppSession session;

  @override
  State<WelcomeScreen> createState() => _WelcomeScreenState();
}

class _WelcomeScreenState extends State<WelcomeScreen> {
  AppRole? _role;
  final _tracking = TextEditingController();

  @override
  void dispose() {
    _tracking.dispose();
    super.dispose();
  }

  void _openTracking() {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => TrackScreen(
          session: widget.session,
          initialTracking: _tracking.text.trim().isEmpty ? null : _tracking.text.trim(),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          Container(
            padding: EdgeInsets.fromLTRB(
              20,
              MediaQuery.of(context).padding.top + 16,
              20,
              24,
            ),
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [Dp.navy, Dp.navyDeep],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const BrandMark(onDark: true),
                    const SizedBox(width: 10),
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'DPCRIS',
                            style: TextStyle(
                              color: Colors.white,
                              fontSize: 18,
                              fontWeight: FontWeight.w800,
                              letterSpacing: 0.6,
                            ),
                          ),
                          Text(
                            'National Postal & Courier Intelligence',
                            style: TextStyle(color: Colors.white70, fontSize: 11),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      onPressed: () => showApiSettingsSheet(context, widget.session),
                      tooltip: 'Server address',
                      icon: const Icon(Icons.settings_outlined, color: Colors.white70),
                    ),
                  ],
                ),
                const SizedBox(height: 26),
                const Text(
                  'Connecting Malawi.\nDelivering trust.',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 28,
                    height: 1.15,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.6,
                  ),
                ),
                const SizedBox(height: 8),
                const Text(
                  'Track any parcel, send with licensed couriers, and record field operations — in one national app.',
                  style: TextStyle(color: Colors.white70, fontSize: 13.5, height: 1.45),
                ),
                const SizedBox(height: 20),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(Dp.radius),
                  ),
                  child: Column(
                    children: [
                      TextField(
                        controller: _tracking,
                        textCapitalization: TextCapitalization.characters,
                        textInputAction: TextInputAction.search,
                        onSubmitted: (_) => _openTracking(),
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                          letterSpacing: 1.1,
                          fontFeatures: [FontFeature.tabularFigures()],
                        ),
                        decoration: const InputDecoration(
                          hoverColor: Colors.transparent,
                          labelText: 'Tracking number',
                          hintText: 'DP-2026-000001',
                          prefixIcon: Icon(Icons.qr_code_2, color: Dp.muted),
                          filled: false,
                          border: InputBorder.none,
                          enabledBorder: InputBorder.none,
                          focusedBorder: InputBorder.none,
                        ),
                      ),
                      const SizedBox(height: 4),
                      SizedBox(
                        width: double.infinity,
                        child: FilledButton.icon(
                          onPressed: _openTracking,
                          icon: const Icon(Icons.search, size: 18),
                          label: const Text('Track parcel'),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 20, 16, 32),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const SectionHeading(
                  'How will you use DPCRIS?',
                  subtitle: 'Pick your role. You can switch later from the sign-in screen.',
                ),
                _RoleCard(
                  selected: _role == AppRole.customer,
                  icon: Icons.person_outline,
                  title: 'Customer',
                  description:
                      'Track parcels, verify delivery, keep your shipments in one place and file a complaint.',
                  onTap: () => setState(() => _role = AppRole.customer),
                ),
                const SizedBox(height: 10),
                _RoleCard(
                  selected: _role == AppRole.agent,
                  icon: Icons.badge_outlined,
                  title: 'Courier agent',
                  description:
                      'Register parcels, record custody events and sync field work when the network returns.',
                  onTap: () => setState(() => _role = AppRole.agent),
                ),
                const SizedBox(height: 18),
                if (_role == null)
                  const NoticeBanner(
                    message: 'Select a role to continue. Tracking without an account is always available above.',
                    icon: Icons.touch_app_outlined,
                  )
                else if (_role == AppRole.customer) ...[
                  FilledButton(
                    onPressed: () => Navigator.of(context).push(
                      MaterialPageRoute(
                        builder: (_) => RegisterScreen(session: widget.session),
                      ),
                    ),
                    child: const Text('Create a free customer account'),
                  ),
                  const SizedBox(height: 8),
                  OutlinedButton(
                    onPressed: () => Navigator.of(context).push(
                      MaterialPageRoute(
                        builder: (_) => SignInScreen(
                          session: widget.session,
                          role: AppRole.customer,
                        ),
                      ),
                    ),
                    child: const Text('I already have an account'),
                  ),
                ] else ...[
                  FilledButton(
                    onPressed: () => Navigator.of(context).push(
                      MaterialPageRoute(
                        builder: (_) => SignInScreen(
                          session: widget.session,
                          role: AppRole.agent,
                        ),
                      ),
                    ),
                    child: const Text('Agent sign in'),
                  ),
                  const SizedBox(height: 10),
                  const NoticeBanner(
                    message:
                        'Agent accounts are issued by your courier operator. DPCRIS never lets anyone self-register as an agent.',
                    tone: Tone.warning,
                    icon: Icons.verified_user_outlined,
                  ),
                ],
                const SizedBox(height: 22),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(Icons.public, size: 14, color: Dp.muted),
                    const SizedBox(width: 6),
                    Flexible(
                      child: Text(
                        'A Malawi Communications Regulatory Authority platform',
                        textAlign: TextAlign.center,
                        style: TextStyle(fontSize: 11.5, color: Dp.muted.withValues(alpha: 0.9)),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _RoleCard extends StatelessWidget {
  const _RoleCard({
    required this.selected,
    required this.icon,
    required this.title,
    required this.description,
    required this.onTap,
  });

  final bool selected;
  final IconData icon;
  final String title;
  final String description;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(Dp.radius),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(Dp.radius),
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(Dp.radius),
            border: Border.all(
              color: selected ? Dp.teal : Dp.line,
              width: selected ? 1.8 : 1,
            ),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 42,
                height: 42,
                decoration: BoxDecoration(
                  color: selected ? Dp.tealSoft : Dp.surface,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(icon, color: selected ? Dp.teal : Dp.muted, size: 22),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                        color: Dp.navy,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      description,
                      style: const TextStyle(fontSize: 12.5, color: Dp.muted, height: 1.4),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Icon(
                selected ? Icons.check_circle : Icons.radio_button_unchecked,
                color: selected ? Dp.teal : Dp.line,
                size: 20,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
