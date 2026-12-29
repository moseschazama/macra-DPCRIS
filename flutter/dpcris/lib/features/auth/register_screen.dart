import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';

class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key, required this.session});

  final AppSession session;

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  late final ApiClient _api = ApiClient(widget.session);
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();

  bool _loading = false;
  bool _showPassword = false;
  String? _error;
  Map<String, String> _fieldErrors = const {};

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    _email.dispose();
    _password.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final name = _name.text.trim();
    final phone = _phone.text.trim();
    final email = _email.text.trim();
    final password = _password.text;

    final localErrors = <String, String>{};
    if (name.isEmpty) localErrors['name'] = 'Enter your full name.';
    if (phone.isEmpty) localErrors['phone'] = 'Enter your phone number.';
    if (!email.contains('@') || email.length < 5) localErrors['email'] = 'Enter a valid email address.';
    if (password.length < 8) localErrors['password'] = 'Use at least 8 characters.';
    if (password != _confirm.text) localErrors['password_confirmation'] = 'The passwords do not match.';

    if (localErrors.isNotEmpty) {
      setState(() {
        _fieldErrors = localErrors;
        _error = null;
      });
      return;
    }

    setState(() {
      _loading = true;
      _error = null;
      _fieldErrors = const {};
    });

    try {
      final data = await _api.register(
        name: name,
        phone: phone,
        email: email,
        password: password,
        passwordConfirmation: _confirm.text,
      );

      await widget.session.saveSession(
        role: AppRole.customer,
        token: data['token'] as String? ?? '',
        user: (data['user'] as Map?)?.cast<String, dynamic>(),
        agent: null,
      );

      if (!mounted) return;
      Navigator.of(context).popUntil((route) => route.isFirst);
    } on ApiException catch (exception) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = exception.message;
        _fieldErrors = {
          for (final entry in exception.errors.entries)
            if (entry.value.isNotEmpty) entry.key: entry.value.first,
        };
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Create customer account')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(16, 20, 16, 32),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Your parcel centre',
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.w700,
                color: Dp.navy,
                letterSpacing: -0.4,
              ),
            ),
            const SizedBox(height: 4),
            const Text(
              'One account for every parcel you send or receive with licensed couriers.',
              style: TextStyle(fontSize: 13, color: Dp.muted, height: 1.4),
            ),
            const SizedBox(height: 18),
            TextField(
              controller: _name,
              textCapitalization: TextCapitalization.words,
              decoration: InputDecoration(
                labelText: 'Full name',
                errorText: _fieldErrors['name'],
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _phone,
              keyboardType: TextInputType.phone,
              decoration: InputDecoration(
                labelText: 'Phone number',
                hintText: '+265…',
                errorText: _fieldErrors['phone'],
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _email,
              keyboardType: TextInputType.emailAddress,
              autocorrect: false,
              decoration: InputDecoration(
                labelText: 'Email',
                errorText: _fieldErrors['email'],
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _password,
              obscureText: !_showPassword,
              decoration: InputDecoration(
                labelText: 'Password',
                helperText: 'At least 8 characters with letters and numbers.',
                errorText: _fieldErrors['password'],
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
            const SizedBox(height: 12),
            TextField(
              controller: _confirm,
              obscureText: !_showPassword,
              onSubmitted: (_) => _submit(),
              decoration: InputDecoration(
                labelText: 'Confirm password',
                errorText: _fieldErrors['password_confirmation'],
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
                  : const Icon(Icons.person_add_alt_1_outlined, size: 18),
              label: Text(_loading ? 'Creating account…' : 'Create account'),
            ),
            const SizedBox(height: 12),
            const Text(
              'By creating an account you agree that DPCRIS stores your contact details to match you with parcels and to send delivery updates. You can change this later.',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 11.5, color: Dp.muted, height: 1.4),
            ),
          ],
        ),
      ),
    );
  }
}
