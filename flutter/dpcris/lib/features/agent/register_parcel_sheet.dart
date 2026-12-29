import 'package:material_ui/material_ui.dart';

import '../../core/format.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';

/// Captures a parcel on the device. Nothing is sent from here; the shell saves
/// the payload in the outbox so it works without a network.
Future<Map<String, dynamic>?> showRegisterParcelSheet(
  BuildContext context, {
  required List<Map<String, dynamic>> districts,
  required List<String> serviceTypes,
  String? scannedTrackingNo,
}) {
  return showModalBottomSheet<Map<String, dynamic>>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
    ),
    builder: (_) => _RegisterParcelForm(
      districts: districts,
      serviceTypes: serviceTypes,
      scannedTrackingNo: scannedTrackingNo,
    ),
  );
}

class _RegisterParcelForm extends StatefulWidget {
  const _RegisterParcelForm({
    required this.districts,
    required this.serviceTypes,
    this.scannedTrackingNo,
  });

  final List<Map<String, dynamic>> districts;
  final List<String> serviceTypes;
  final String? scannedTrackingNo;

  @override
  State<_RegisterParcelForm> createState() => _RegisterParcelFormState();
}

class _RegisterParcelFormState extends State<_RegisterParcelForm> {
  final _senderName = TextEditingController();
  final _senderPhone = TextEditingController();
  final _senderEmail = TextEditingController();
  final _receiverName = TextEditingController();
  final _receiverPhone = TextEditingController();
  final _receiverEmail = TextEditingController();
  final _weight = TextEditingController(text: '1');
  final _description = TextEditingController();

  String? _originId;
  String? _destinationId;
  late String _serviceType = widget.serviceTypes.isEmpty ? 'standard' : widget.serviceTypes.first;

  bool _senderSms = true;
  bool _receiverSms = true;
  Map<String, String> _errors = const {};

  @override
  void dispose() {
    _senderName.dispose();
    _senderPhone.dispose();
    _senderEmail.dispose();
    _receiverName.dispose();
    _receiverPhone.dispose();
    _receiverEmail.dispose();
    _weight.dispose();
    _description.dispose();
    super.dispose();
  }

  void _submit() {
    final weight = double.tryParse(_weight.text.trim());
    final errors = <String, String>{};

    if (_senderName.text.trim().isEmpty) errors['sender'] = 'Sender name is required.';
    if (_senderPhone.text.trim().isEmpty) errors['sender_phone'] = 'Sender phone is required.';
    if (_receiverName.text.trim().isEmpty) errors['receiver'] = 'Receiver name is required.';
    if (_receiverPhone.text.trim().isEmpty) errors['receiver_phone'] = 'Receiver phone is required.';
    if (_originId == null) errors['origin'] = 'Choose the origin district.';
    if (_destinationId == null) errors['destination'] = 'Choose the destination district.';
    if (_originId != null && _originId == _destinationId) {
      errors['destination'] = 'Origin and destination must differ.';
    }
    if (weight == null || weight <= 0 || weight > 1000) {
      errors['weight'] = 'Enter a weight between 0.001 and 1000 kg.';
    }

    if (errors.isNotEmpty) {
      setState(() => _errors = errors);
      return;
    }

    final payload = <String, dynamic>{
      'client_parcel_uuid': AppSession.newUuid(),
      'sender_name': _senderName.text.trim(),
      'sender_phone': _senderPhone.text.trim(),
      if (_senderEmail.text.trim().isNotEmpty) 'sender_email': _senderEmail.text.trim(),
      'receiver_name': _receiverName.text.trim(),
      'receiver_phone': _receiverPhone.text.trim(),
      if (_receiverEmail.text.trim().isNotEmpty) 'receiver_email': _receiverEmail.text.trim(),
      'origin_district_id': int.parse(_originId!),
      'destination_district_id': int.parse(_destinationId!),
      'service_type': _serviceType,
      'weight_kg': weight,
      if (_description.text.trim().isNotEmpty) 'description': _description.text.trim(),
      'registered_at': DateTime.now().toUtc().toIso8601String(),
      'consents': {
        'sender.sms': _senderSms,
        'receiver.sms': _receiverSms,
        if (_senderEmail.text.trim().isNotEmpty) 'sender.email': _senderSms,
        if (_receiverEmail.text.trim().isNotEmpty) 'receiver.email': _receiverSms,
      },
    };

    Navigator.of(context).pop(payload);
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.9,
        maxChildSize: 0.95,
        minChildSize: 0.5,
        builder: (context, scrollController) => ListView(
          controller: scrollController,
          padding: const EdgeInsets.fromLTRB(20, 18, 20, 28),
          children: [
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Register parcel',
                    style: TextStyle(fontSize: 19, fontWeight: FontWeight.w700, color: Dp.navy),
                  ),
                ),
                IconButton(
                  onPressed: () => Navigator.of(context).pop(),
                  icon: const Icon(Icons.close),
                ),
              ],
            ),
            if (widget.scannedTrackingNo != null) ...[
              NoticeBanner(
                message: 'Scanned label: ${widget.scannedTrackingNo}. Enter the parcel details to link the label.',
                icon: Icons.qr_code_scanner,
              ),
              const SizedBox(height: 12),
            ],
            const SectionHeading('Sender'),
            TextField(
              controller: _senderName,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.next,
              decoration: InputDecoration(
                labelText: 'Sender full name',
                errorText: _errors['sender'],
              ),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _senderPhone,
              keyboardType: TextInputType.phone,
              decoration: InputDecoration(
                labelText: 'Sender phone',
                hintText: '+265…',
                errorText: _errors['sender_phone'],
              ),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _senderEmail,
              keyboardType: TextInputType.emailAddress,
              decoration: const InputDecoration(labelText: 'Sender email (optional)'),
            ),
            const SizedBox(height: 16),
            const SectionHeading('Receiver'),
            TextField(
              controller: _receiverName,
              textCapitalization: TextCapitalization.words,
              decoration: InputDecoration(
                labelText: 'Receiver full name',
                errorText: _errors['receiver'],
              ),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _receiverPhone,
              keyboardType: TextInputType.phone,
              decoration: InputDecoration(
                labelText: 'Receiver phone',
                hintText: '+265…',
                errorText: _errors['receiver_phone'],
              ),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _receiverEmail,
              keyboardType: TextInputType.emailAddress,
              decoration: const InputDecoration(labelText: 'Receiver email (optional)'),
            ),
            const SizedBox(height: 16),
            const SectionHeading('Journey'),
            DropdownButtonFormField<String>(
              initialValue: _originId,
              isExpanded: true,
              decoration: InputDecoration(
                labelText: 'Origin district',
                errorText: _errors['origin'],
              ),
              items: [
                for (final district in widget.districts)
                  DropdownMenuItem(
                    value: '${district['id']}',
                    child: Text('${district['name']}'),
                  ),
              ],
              onChanged: (value) => setState(() => _originId = value),
            ),
            const SizedBox(height: 10),
            DropdownButtonFormField<String>(
              initialValue: _destinationId,
              isExpanded: true,
              decoration: InputDecoration(
                labelText: 'Destination district',
                errorText: _errors['destination'],
              ),
              items: [
                for (final district in widget.districts)
                  DropdownMenuItem(
                    value: '${district['id']}',
                    child: Text('${district['name']}'),
                  ),
              ],
              onChanged: (value) => setState(() => _destinationId = value),
            ),
            const SizedBox(height: 16),
            const SectionHeading('Parcel'),
            DropdownButtonFormField<String>(
              initialValue: _serviceType,
              decoration: const InputDecoration(labelText: 'Service type'),
              items: [
                for (final type in widget.serviceTypes)
                  DropdownMenuItem(value: type, child: Text(titleCase(type))),
              ],
              onChanged: (value) => setState(() => _serviceType = value ?? _serviceType),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _weight,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText: 'Weight (kg)',
                errorText: _errors['weight'],
              ),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _description,
              maxLength: 120,
              decoration: const InputDecoration(
                labelText: 'Parcel description (optional)',
                counterText: '',
              ),
            ),
            const SizedBox(height: 8),
            const SectionHeading('Notification consent', subtitle: 'Ask the sender and receiver'),
            CheckboxListTile(
              contentPadding: EdgeInsets.zero,
              value: _senderSms,
              onChanged: (value) => setState(() => _senderSms = value ?? false),
              title: const Text('Sender accepts SMS updates', style: TextStyle(fontSize: 13.5)),
              controlAffinity: ListTileControlAffinity.leading,
            ),
            CheckboxListTile(
              contentPadding: EdgeInsets.zero,
              value: _receiverSms,
              onChanged: (value) => setState(() => _receiverSms = value ?? false),
              title: const Text('Receiver accepts SMS updates', style: TextStyle(fontSize: 13.5)),
              controlAffinity: ListTileControlAffinity.leading,
            ),
            const SizedBox(height: 10),
            NoticeBanner(
              message: 'Saved on this device first. It is registered nationally only after a successful sync.',
              tone: Tone.warning,
              icon: Icons.cloud_off_outlined,
            ),
            const SizedBox(height: 14),
            FilledButton.icon(
              onPressed: _submit,
              icon: const Icon(Icons.save_outlined, size: 18),
              label: const Text('Save to outbox'),
            ),
          ],
        ),
      ),
    );
  }
}
