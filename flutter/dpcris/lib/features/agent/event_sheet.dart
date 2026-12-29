import 'package:material_ui/material_ui.dart';

import '../../core/format.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';

/// Records a custody or status event for an existing parcel.
Future<Map<String, dynamic>?> showEventSheet(
  BuildContext context, {
  required List<String> eventTypes,
  String? trackingNo,
}) {
  return showModalBottomSheet<Map<String, dynamic>>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
    ),
    builder: (_) => _EventForm(eventTypes: eventTypes, trackingNo: trackingNo),
  );
}

class _EventForm extends StatefulWidget {
  const _EventForm({required this.eventTypes, this.trackingNo});

  final List<String> eventTypes;
  final String? trackingNo;

  @override
  State<_EventForm> createState() => _EventFormState();
}

class _EventFormState extends State<_EventForm> {
  late final TextEditingController _tracking =
      TextEditingController(text: widget.trackingNo ?? '');
  final _notes = TextEditingController();

  late String _type = widget.eventTypes.contains('dispatched')
      ? 'dispatched'
      : (widget.eventTypes.isEmpty ? 'in_transit' : widget.eventTypes.first);

  String? _error;

  @override
  void dispose() {
    _tracking.dispose();
    _notes.dispose();
    super.dispose();
  }

  void _submit() {
    final tracking = _tracking.text.trim().toUpperCase();
    if (tracking.isEmpty) {
      setState(() => _error = 'Enter the tracking number of the parcel.');
      return;
    }

    Navigator.of(context).pop({
      'client_event_id': AppSession.newUuid(),
      'type': _type,
      'occurred_at': DateTime.now().toUtc().toIso8601String(),
      'tracking_no': tracking,
      if (_notes.text.trim().isNotEmpty) 'notes': _notes.text.trim(),
    });
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 18, 20, 28),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Record event',
                    style: TextStyle(fontSize: 19, fontWeight: FontWeight.w700, color: Dp.navy),
                  ),
                ),
                IconButton(
                  onPressed: () => Navigator.of(context).pop(),
                  icon: const Icon(Icons.close),
                ),
              ],
            ),
            TextField(
              controller: _tracking,
              textCapitalization: TextCapitalization.characters,
              decoration: InputDecoration(
                labelText: 'Tracking number',
                hintText: 'DP-2026-000001',
                errorText: _error,
                suffixIcon: const Icon(Icons.qr_code_2, size: 18, color: Dp.muted),
              ),
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _type,
              decoration: const InputDecoration(labelText: 'Event'),
              items: [
                for (final type in widget.eventTypes)
                  DropdownMenuItem(value: type, child: Text(humanize(type))),
              ],
              onChanged: (value) => setState(() => _type = value ?? _type),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _notes,
              minLines: 2,
              maxLines: 4,
              decoration: const InputDecoration(
                labelText: 'Notes (optional)',
                alignLabelWithHint: true,
              ),
            ),
            const SizedBox(height: 14),
            const NoticeBanner(
              message: 'The event is stored on this device until the next successful sync.',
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
