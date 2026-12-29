import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';
import '../support/complaint_screen.dart';

/// The tracking experience: the simplest part of DPCRIS.
///
/// Guests can track with a tracking number. Personal details stay masked until
/// the sender or receiver confirms a one-time code.
class TrackView extends StatefulWidget {
  const TrackView({super.key, required this.session, this.initialTracking});

  final AppSession session;
  final String? initialTracking;

  @override
  State<TrackView> createState() => _TrackViewState();
}

class _TrackViewState extends State<TrackView> {
  late final ApiClient _api = ApiClient(widget.session);
  late final TextEditingController _tracking =
      TextEditingController(text: widget.initialTracking ?? '');

  Map<String, dynamic>? _parcel;
  bool _loading = false;
  bool _verifying = false;
  String? _error;
  String? _verificationToken;
  String? _verificationSession;

  @override
  void initState() {
    super.initState();
    if ((widget.initialTracking ?? '').trim().isNotEmpty) {
      WidgetsBinding.instance.addPostFrameCallback((_) => _track());
    }
  }

  @override
  void dispose() {
    _tracking.dispose();
    super.dispose();
  }

  Future<void> _track() async {
    final tracking = _tracking.text.trim().toUpperCase();
    if (tracking.isEmpty) {
      setState(() => _error = 'Enter the tracking number shown on the parcel.');
      return;
    }

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final data = await _api.track(tracking, verificationToken: _verificationToken);
      if (!mounted) return;
      setState(() {
        _parcel = data;
        _loading = false;
      });
    } on ApiException catch (exception) {
      if (!mounted) return;
      setState(() {
        _parcel = null;
        _loading = false;
        _error = exception.statusCode == 404
            ? 'No parcel was found with that tracking number.'
            : exception.message;
      });
    }
  }

  Future<void> _startVerification() async {
    final tracking = _tracking.text.trim().toUpperCase();
    if (tracking.isEmpty) return;

    setState(() {
      _verifying = true;
      _error = null;
    });

    try {
      final data = await _api.startVerification(tracking);
      if (!mounted) return;
      _verificationSession = data['verification_session'] as String?;

      final masked = data['destination_masked'];
      final demoCode = data['demo_code'];
      final code = await _promptForCode(
        masked: masked is String ? masked : 'the registered phone number',
        demoCode: demoCode is String ? demoCode : null,
      );
      if (code == null) return;

      await _submitCode(code);
    } on ApiException catch (exception) {
      if (mounted) setState(() => _error = exception.message);
    } finally {
      if (mounted) setState(() => _verifying = false);
    }
  }

  Future<void> _submitCode(String code) async {
    final sessionId = _verificationSession;
    if (sessionId == null) return;

    try {
      final data = await _api.verifyCode(sessionId, code);
      _verificationToken = data['token'] as String?;
      await _track();
      if (mounted) {
        showDpSnack(context, 'Identity verified. Full details are visible for 30 minutes on this device.');
      }
    } on ApiException catch (exception) {
      if (mounted) setState(() => _error = exception.message);
    }
  }

  Future<String?> _promptForCode({required String masked, String? demoCode}) {
    final controller = TextEditingController();

    return showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (sheetContext) {
        String? error;
        return StatefulBuilder(
          builder: (context, setSheetState) => Padding(
            padding: EdgeInsets.fromLTRB(
              20,
              20,
              20,
              MediaQuery.of(context).viewInsets.bottom + 24,
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text(
                  'Verify your identity',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: Dp.navy),
                ),
                const SizedBox(height: 6),
                Text(
                  'We sent a 6-digit code by SMS to $masked.',
                  style: const TextStyle(fontSize: 13, color: Dp.muted, height: 1.4),
                ),
                if (demoCode != null) ...[
                  const SizedBox(height: 10),
                  NoticeBanner(
                    message: 'Demo server code: $demoCode',
                    tone: Tone.info,
                    icon: Icons.science_outlined,
                  ),
                ],
                const SizedBox(height: 14),
                TextField(
                  controller: controller,
                  keyboardType: TextInputType.number,
                  maxLength: 6,
                  autofocus: true,
                  decoration: InputDecoration(
                    labelText: '6-digit code',
                    counterText: '',
                    errorText: error,
                  ),
                ),
                const SizedBox(height: 12),
                FilledButton(
                  onPressed: () {
                    final code = controller.text.trim();
                    if (code.length != 6) {
                      setSheetState(() => error = 'Enter the 6 digits from the message.');
                      return;
                    }
                    Navigator.of(sheetContext).pop(code);
                  },
                  child: const Text('Verify'),
                ),
                TextButton(
                  onPressed: () => Navigator.of(sheetContext).pop(),
                  child: const Text('Cancel'),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final parcel = _parcel;

    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text(
            'Where is my parcel?',
            style: TextStyle(
              fontSize: 24,
              fontWeight: FontWeight.w700,
              color: Dp.navy,
              letterSpacing: -0.4,
            ),
          ),
          const SizedBox(height: 4),
          const Text(
            'Enter the tracking number printed on your receipt or label.',
            style: TextStyle(fontSize: 13, color: Dp.muted, height: 1.4),
          ),
          const SizedBox(height: 14),
          TextField(
            controller: _tracking,
            textCapitalization: TextCapitalization.characters,
            textInputAction: TextInputAction.search,
            onSubmitted: (_) => _track(),
            style: const TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w600,
              letterSpacing: 1.1,
              fontFeatures: [FontFeature.tabularFigures()],
            ),
            decoration: const InputDecoration(
              labelText: 'Tracking number',
              hintText: 'DP-2026-000001',
              prefixIcon: Icon(Icons.qr_code_2, color: Dp.muted),
            ),
          ),
          const SizedBox(height: 10),
          FilledButton.icon(
            onPressed: _loading ? null : _track,
            icon: _loading
                ? const SizedBox(
                    width: 16,
                    height: 16,
                    child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                  )
                : const Icon(Icons.search, size: 18),
            label: Text(_loading ? 'Looking up…' : 'Track parcel'),
          ),
          if (_error != null) ErrorNote(_error!),
          if (parcel != null) ...[
            const SizedBox(height: 20),
            _ParcelHeader(parcel: parcel),
            const SizedBox(height: 12),
            if (parcel['verified'] != true) ...[
              NoticeBanner(
                message: '${parcel['verification'] ?? 'Personal details are hidden until you verify.'}',
                tone: Tone.info,
                icon: Icons.lock_outline,
              ),
              const SizedBox(height: 10),
              OutlinedButton.icon(
                onPressed: _verifying ? null : _startVerification,
                icon: const Icon(Icons.verified_user_outlined, size: 18),
                label: Text(_verifying ? 'Sending code…' : 'Verify my identity'),
              ),
            ] else
              const NoticeBanner(
                message: 'Verified on this device. Full details stay visible for 30 minutes.',
                tone: Tone.success,
                icon: Icons.verified_outlined,
              ),
            const SizedBox(height: 16),
            _DetailsCard(parcel: parcel),
            const SizedBox(height: 16),
            _TimelineCard(
              events: (parcel['timeline'] as List? ?? const [])
                  .whereType<Map>()
                  .map((event) => event.cast<String, dynamic>())
                  .toList(),
            ),
            const SizedBox(height: 16),
            OutlinedButton.icon(
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute(
                  builder: (_) => ComplaintScreen(
                    session: widget.session,
                    trackingNo: '${parcel['tracking_no'] ?? _tracking.text.trim()}',
                  ),
                ),
              ),
              icon: const Icon(Icons.report_problem_outlined, size: 18),
              label: const Text('File a complaint about this parcel'),
            ),
          ],
        ],
      ),
    );
  }
}

class _ParcelHeader extends StatelessWidget {
  const _ParcelHeader({required this.parcel});

  final Map<String, dynamic> parcel;

  @override
  Widget build(BuildContext context) {
    final status = '${parcel['status'] ?? ''}';
    final serviceState = '${parcel['service_state'] ?? ''}';
    final origin = '${parcel['origin'] ?? '—'}';
    final destination = '${parcel['destination'] ?? '—'}';
    final operator = (parcel['operator'] as Map?)?['name'];

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Dp.navy,
        borderRadius: BorderRadius.circular(Dp.radius),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  '${parcel['tracking_no'] ?? ''}',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 1.2,
                    fontFeatures: [FontFeature.tabularFigures()],
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  statusLabel(parcel),
                  style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w600),
                ),
              ),
            ],
          ),
          if (operator != null) ...[
            const SizedBox(height: 4),
            Text(
              '$operator',
              style: TextStyle(color: Colors.white.withValues(alpha: 0.7), fontSize: 12),
            ),
          ],
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: Text(
                  origin,
                  style: const TextStyle(color: Colors.white, fontSize: 14, fontWeight: FontWeight.w600),
                ),
              ),
              const Padding(
                padding: EdgeInsets.symmetric(horizontal: 8),
                child: Icon(Icons.arrow_forward, color: Colors.white54, size: 16),
              ),
              Expanded(
                child: Text(
                  destination,
                  textAlign: TextAlign.right,
                  style: const TextStyle(color: Colors.white, fontSize: 14, fontWeight: FontWeight.w600),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          ClipRRect(
            borderRadius: BorderRadius.circular(999),
            child: LinearProgressIndicator(
              value: trackingProgress(status),
              minHeight: 6,
              backgroundColor: Colors.white.withValues(alpha: 0.16),
              valueColor: AlwaysStoppedAnimation<Color>(
                status == 'exception' ? Dp.danger : Dp.teal,
              ),
            ),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              for (final (index, label) in const [
                'Registered',
                'Dispatched',
                'In transit',
                'Arrived',
                'Collected',
              ].indexed)
                Expanded(
                  child: Text(
                    label,
                    textAlign: index == 0
                        ? TextAlign.left
                        : (index == 4 ? TextAlign.right : TextAlign.center),
                    style: TextStyle(
                      color: Colors.white.withValues(alpha: 0.62),
                      fontSize: 9,
                      letterSpacing: 0.1,
                    ),
                  ),
                ),
            ],
          ),
          if (serviceState.isNotEmpty) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                const Icon(Icons.schedule, color: Colors.white70, size: 14),
                const SizedBox(width: 6),
                Text(
                  '${parcel['service_state_label'] ?? humanize(serviceState)}',
                  style: const TextStyle(color: Colors.white70, fontSize: 12),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

class _DetailsCard extends StatelessWidget {
  const _DetailsCard({required this.parcel});

  final Map<String, dynamic> parcel;

  @override
  Widget build(BuildContext context) {
    final sender = (parcel['sender'] as Map?) ?? const {};
    final receiver = (parcel['receiver'] as Map?) ?? const {};

    return DpCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const SectionHeading('Parcel details'),
          InfoRow(label: 'Registered', value: formatDateTime(parcel['registered_at'])),
          InfoRow(label: 'Expected by', value: formatDateTime(parcel['commitment_due_at'])),
          if (parcel['delivered_at'] != null)
            InfoRow(label: 'Delivered', value: formatDateTime(parcel['delivered_at'])),
          InfoRow(label: 'Service', value: titleCase('${parcel['service_type'] ?? 'standard'}')),
          const Divider(),
          InfoRow(label: 'Sender', value: '${sender['name'] ?? '—'}'),
          InfoRow(label: 'Sender phone', value: '${sender['phone'] ?? '—'}'),
          InfoRow(label: 'Receiver', value: '${receiver['name'] ?? '—'}'),
          InfoRow(label: 'Receiver phone', value: '${receiver['phone'] ?? '—'}'),
        ],
      ),
    );
  }
}

class _TimelineCard extends StatelessWidget {
  const _TimelineCard({required this.events});

  final List<Map<String, dynamic>> events;

  @override
  Widget build(BuildContext context) {
    return DpCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const SectionHeading('Journey history', subtitle: 'Newest event first'),
          if (events.isEmpty)
            const Text(
              'No events have been recorded for this parcel yet.',
              style: TextStyle(fontSize: 13, color: Dp.muted),
            )
          else
            for (final (index, event) in events.indexed)
              _TimelineRow(
                event: event,
                isLast: index == events.length - 1,
                isLatest: index == 0,
              ),
        ],
      ),
    );
  }
}

class _TimelineRow extends StatelessWidget {
  const _TimelineRow({required this.event, required this.isLast, required this.isLatest});

  final Map<String, dynamic> event;
  final bool isLast;
  final bool isLatest;

  @override
  Widget build(BuildContext context) {
    final type = '${event['type'] ?? ''}';
    final negative = type == 'exception' || type == 'returned' || type == 'cancelled';
    final district = event['district'];
    final notes = event['notes'];

    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 18,
            child: Column(
              children: [
                Container(
                  width: isLatest ? 12 : 9,
                  height: isLatest ? 12 : 9,
                  margin: const EdgeInsets.only(top: 4),
                  decoration: BoxDecoration(
                    color: negative
                        ? Dp.danger
                        : (isLatest ? Dp.teal : Dp.line),
                    shape: BoxShape.circle,
                    border: isLatest
                        ? Border.all(color: Dp.teal.withValues(alpha: 0.25), width: 3)
                        : null,
                  ),
                ),
                if (!isLast)
                  Expanded(
                    child: Container(width: 1.5, color: Dp.line, margin: const EdgeInsets.symmetric(vertical: 2)),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Padding(
              padding: EdgeInsets.only(bottom: isLast ? 0 : 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    '${event['label'] ?? humanize(type)}',
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: isLatest ? FontWeight.w700 : FontWeight.w600,
                      color: negative ? Dp.danger : Dp.ink,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    [
                      if (district != null && '$district'.isNotEmpty) '$district',
                      formatDateTime(event['occurred_at']),
                    ].join(' · '),
                    style: const TextStyle(fontSize: 12, color: Dp.muted),
                  ),
                  if (notes != null && '$notes'.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      '$notes',
                      style: const TextStyle(fontSize: 12.5, color: Dp.ink, height: 1.4),
                    ),
                  ],
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
