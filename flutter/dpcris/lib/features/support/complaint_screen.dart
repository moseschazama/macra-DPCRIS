import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';

class ComplaintScreen extends StatefulWidget {
  const ComplaintScreen({super.key, required this.session, this.trackingNo});

  final AppSession session;
  final String? trackingNo;

  @override
  State<ComplaintScreen> createState() => _ComplaintScreenState();
}

class _ComplaintScreenState extends State<ComplaintScreen> {
  static const _categories = <String, String>{
    'delay': 'Delivery delay',
    'lost': 'Parcel lost',
    'damaged': 'Parcel damaged',
    'overcharge': 'Overcharged',
    'conduct': 'Staff conduct',
    'licence': 'Unlicensed operator',
    'other': 'Other',
  };

  late final ApiClient _api = ApiClient(widget.session);
  late final TextEditingController _tracking =
      TextEditingController(text: widget.trackingNo ?? '');
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _email = TextEditingController();
  final _description = TextEditingController();

  String _category = 'delay';
  bool _submitting = false;

  @override
  void dispose() {
    _tracking.dispose();
    _name.dispose();
    _phone.dispose();
    _email.dispose();
    _description.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_name.text.trim().isEmpty || _phone.text.trim().isEmpty || _description.text.trim().isEmpty) {
      showDpSnack(context, 'Add your name, phone number and what went wrong.');
      return;
    }

    setState(() => _submitting = true);

    try {
      final result = await _api.fileComplaint({
        if (_tracking.text.trim().isNotEmpty) 'tracking_no': _tracking.text.trim().toUpperCase(),
        'name': _name.text.trim(),
        'phone': _phone.text.trim(),
        if (_email.text.trim().isNotEmpty) 'email': _email.text.trim(),
        'category': _category,
        'description': _description.text.trim(),
      });

      if (!mounted) return;
      setState(() => _submitting = false);

      await showDialog<void>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: const Text('Complaint registered'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('${result['message'] ?? ''}'),
              const SizedBox(height: 12),
              SelectableText(
                '${result['reference'] ?? ''}',
                style: const TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 1.2,
                  color: Dp.navy,
                ),
              ),
              const SizedBox(height: 8),
              const Text(
                'Keep this reference. MACRA and the operator use it to follow up.',
                style: TextStyle(fontSize: 13, color: Dp.muted),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dialogContext).pop(),
              child: const Text('Done'),
            ),
          ],
        ),
      );

      if (mounted) Navigator.of(context).pop();
    } on ApiException catch (exception) {
      if (!mounted) return;
      setState(() => _submitting = false);
      showDpSnack(context, exception.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('File a complaint')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const DpCard(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(Icons.shield_outlined, color: Dp.teal, size: 20),
                  SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      'MACRA records every complaint. Operators must respond through the national platform.',
                      style: TextStyle(fontSize: 13, color: Dp.muted, height: 1.45),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),
            SectionHeading('Parcel', subtitle: 'Optional, but it speeds up the investigation'),
            TextField(
              controller: _tracking,
              textCapitalization: TextCapitalization.characters,
              decoration: const InputDecoration(
                labelText: 'Tracking number',
                hintText: 'DP-2026-000001',
              ),
            ),
            const SizedBox(height: 16),
            SectionHeading('What happened'),
            DropdownButtonFormField<String>(
              initialValue: _category,
              items: [
                for (final entry in _categories.entries)
                  DropdownMenuItem(value: entry.key, child: Text(entry.value)),
              ],
              onChanged: (value) => setState(() => _category = value ?? 'delay'),
              decoration: const InputDecoration(labelText: 'Category'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _description,
              minLines: 4,
              maxLines: 8,
              decoration: const InputDecoration(
                labelText: 'Describe the problem',
                alignLabelWithHint: true,
              ),
            ),
            const SizedBox(height: 16),
            SectionHeading('Your contact details'),
            TextField(
              controller: _name,
              textCapitalization: TextCapitalization.words,
              decoration: const InputDecoration(labelText: 'Full name'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _phone,
              keyboardType: TextInputType.phone,
              decoration: const InputDecoration(labelText: 'Phone number', hintText: '+265…'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _email,
              keyboardType: TextInputType.emailAddress,
              decoration: const InputDecoration(labelText: 'Email (optional)'),
            ),
            const SizedBox(height: 20),
            FilledButton.icon(
              onPressed: _submitting ? null : _submit,
              icon: _submitting
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.send_outlined, size: 18),
              label: Text(_submitting ? 'Sending…' : 'Submit complaint'),
            ),
          ],
        ),
      ),
    );
  }
}
