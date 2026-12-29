import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';
import '../settings/api_settings_sheet.dart';

class SignInScreen extends StatefulWidget {
  const SignInScreen({super.key, required this.session, required this.role});

  final AppSession session;
  final AppRole role;

  @override
  State<SignInScreen> createState() => _SignInScreenState();
}

class _SignInScreenState extends State<SignInScreen> {
  late final ApiClient _api = ApiClient(widget.session);
  final _email = TextEditingController();
  final _password = TextEditingController();

  late AppRole _role = widget.role;
  bool _loading = false;
  bool _showPassword = false;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_email.text.trim().isEmpty || _password.text.isEmpty) {
      setState(() => _error = 'Enter your email and password.');
      return;
    }

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final data = await _api.login(
        email: _email.text.trim(),
        password: _password.text,
        agent: _role == AppRole.agent,
      );

      final abilities = (data['abilities'] as List? ?? const []).map((e) => '$e').toList();
      final token = data['token'] as String? ?? '';
      final expected = _role == AppRole.agent ? 'agent' : 'consumer';

      if (!abilities.contains(expected)) {
        await _api.revokeToken(token);
        if (!mounted) return;
        setState(() {
          _loading = false;
          _error = _role == AppRole.agent
              ? 'This account is not an active field agent account. Ask your operator to check it.'
              : 'This account is not a customer account. Choose "Courier agent" to sign in.';
        });
        return;
      }

      await widget.session.saveSession(
        role: _role,
        token: token,
        user: (data['user'] as Map?)?.cast<String, dynamic>(),
        agent: (data['agent'] as Map?)?.cast<String, dynamic>(),
      );

      if (!mounted) return;
      Navigator.of(context).popUntil((route) => route.isFirst);
    } on ApiException catch (exception) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = exception.fieldError('email') ?? exception.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final isAgent = _role == AppRole.agent;

    return Scaffold(
      appBar: AppBar(
        title: Text(isAgent ? 'Agent sign in' : 'Customer sign in'),
        actions: [
          IconButton(
            onPressed: () => showApiSettingsSheet(context, widget.session),
            tooltip: 'Server address',
            icon: const Icon(Icons.settings_outlined),
          ),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(16, 20, 16, 32),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(
                  child: _RoleTab(
                    label: 'Customer',
                    selected: !isAgent,
                    onTap: () => setState(() => _role = AppRole.customer),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _RoleTab(
                    label: 'Courier agent',
                    selected: isAgent,
                    onTap: () => setState(() => _role = AppRole.agent),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),
            const Text(
              'Welcome back',
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.w700,
                color: Dp.navy,
                letterSpacing: -0.4,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              isAgent
                  ? 'Use the account issued by your courier operator.'
                  : 'Sign in to see all your parcels in one place.',
              style: const TextStyle(fontSize: 13, color: Dp.muted, height: 1.4),
            ),
            const SizedBox(height: 18),
            TextField(
              controller: _email,
              keyboardType: TextInputType.emailAddress,
              autocorrect: false,
              textInputAction: TextInputAction.next,
              decoration: const InputDecoration(
                labelText: 'Email',
                prefixIcon: Icon(Icons.alternate_email, size: 18, color: Dp.muted),
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _password,
              obscureText: !_showPassword,
              textInputAction: TextInputAction.done,
              onSubmitted: (_) => _submit(),
              decoration: InputDecoration(
                labelText: 'Password',
                prefixIcon: const Icon(Icons.lock_outline, size: 18, color: Dp.muted),
                suffixIcon: IconButton(
                  onPressed: () => setState(() => _showPassword = !_showPassword),
                  icon: Icon(
                    _showPassword ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                    size: 18,
                    color: Dp.muted,
                  ),
                ),
              ),
            ),
            if (_error != null) ErrorNote(_error!),
            const SizedBox(height: 18),
            FilledButton.icon(
              onPressed: _loading ? null : _submit,
              icon: _loading
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.login, size: 18),
              label: Text(_loading ? 'Signing in…' : 'Sign in'),
            ),
            const SizedBox(height: 12),
            if (isAgent)
              const NoticeBanner(
                message: 'Agent accounts are created by your operator. DPCRIS does not allow agent self-registration.',
                tone: Tone.warning,
                icon: Icons.verified_user_outlined,
              )
            else
              TextButton(
                onPressed: () => Navigator.of(context).pop(),
                child: const Text('New to DPCRIS? Create a customer account on the welcome screen.'),
              ),
          ],
        ),
      ),
    );
  }
}

class _RoleTab extends StatelessWidget {
  const _RoleTab({required this.label, required this.selected, required this.onTap});

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected ? Dp.navy : Colors.white,
      borderRadius: BorderRadius.circular(10),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(10),
        child: Container(
          height: 44,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: selected ? Dp.navy : Dp.line),
          ),
          child: Text(
            label,
            style: TextStyle(
              fontSize: 13.5,
              fontWeight: FontWeight.w600,
              color: selected ? Colors.white : Dp.muted,
            ),
          ),
        ),
      ),
    );
  }
}
