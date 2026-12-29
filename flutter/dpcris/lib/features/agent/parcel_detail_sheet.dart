import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';

Future<void> showParcelDetailSheet(
  BuildContext context, {
  required ApiClient api,
  required Map<String, dynamic> parcel,
  required VoidCallback onRecordEvent,
}) {
  final events = (parcel['events'] as List? ?? const [])
      .whereType<Map>()
      .map((event) => event.cast<String, dynamic>())
      .toList()
      .reversed
      .toList();

  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
    ),
    builder: (sheetContext) => DraggableScrollableSheet(
      expand: false,
      initialChildSize: 0.75,
      maxChildSize: 0.92,
      minChildSize: 0.4,
      builder: (context, scrollController) => ListView(
        controller: scrollController,
        padding: const EdgeInsets.fromLTRB(20, 18, 20, 28),
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  '${parcel['tracking_no'] ?? ''}',
                  style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: Dp.navy,
                    letterSpacing: 0.8,
                    fontFeatures: [FontFeature.tabularFigures()],
                  ),
                ),
              ),
              StatusPill(
                label: statusLabel(parcel),
                tone: toneForStatus('${parcel['status'] ?? ''}'),
              ),
            ],
          ),
          const SizedBox(height: 10),
          InfoRow(label: 'Route', value: '${parcel['origin'] ?? '—'} → ${parcel['destination'] ?? '—'}'),
          InfoRow(label: 'Service', value: titleCase('${parcel['service_type'] ?? ''}')),
          InfoRow(label: 'Weight', value: '${parcel['weight_kg'] ?? '—'} kg'),
          InfoRow(
            label: 'Registered',
            value: formatDateTime(parcel['registered_at']),
          ),
          if (parcel['applied_tariff_mwk'] != null)
            InfoRow(
              label: 'Charge',
              value: 'MWK ${parcel['applied_tariff_mwk']}',
              valueStyle: const TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: Dp.ink,
                fontFeatures: [FontFeature.tabularFigures()],
              ),
            ),
          if (parcel['tariff_mismatch'] == true)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: NoticeBanner(
                message: 'Tariff check flagged a difference between the applied charge and the approved tariff. MACRA will review it.',
                tone: Tone.warning,
                icon: Icons.rule_outlined,
              ),
            ),
          const SizedBox(height: 16),
          const SectionHeading('Events on this parcel', subtitle: 'Newest first'),
          if (events.isEmpty)
            const Text(
              'No events recorded yet.',
              style: TextStyle(fontSize: 13, color: Dp.muted),
            )
          else
            for (final event in events)
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Padding(
                      padding: EdgeInsets.only(top: 4),
                      child: Icon(Icons.circle, size: 8, color: Dp.teal),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            humanize('${event['type'] ?? ''}'),
                            style: const TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w600,
                              color: Dp.ink,
                            ),
                          ),
                          Text(
                            formatDateTime(event['occurred_at']),
                            style: const TextStyle(fontSize: 12, color: Dp.muted),
                          ),
                          if (event['notes'] != null && '${event['notes']}'.isNotEmpty)
                            Text(
                              '${event['notes']}',
                              style: const TextStyle(fontSize: 12, color: Dp.ink, height: 1.4),
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
          const SizedBox(height: 8),
          ParcelQrLabel(
            api: api,
            trackingNo: '${parcel['tracking_no'] ?? ''}',
          ),
          const SizedBox(height: 8),
          FilledButton.icon(
            onPressed: () {
              Navigator.of(sheetContext).pop();
              onRecordEvent();
            },
            icon: const Icon(Icons.add_task, size: 18),
            label: const Text('Record event for this parcel'),
          ),
        ],
      ),
    ),
  );
}

/// Fetches the parcel label from the server and draws its QR code.
/// The code holds only a public tracking link, so it is safe to show.
class ParcelQrLabel extends StatefulWidget {
  const ParcelQrLabel({super.key, required this.api, required this.trackingNo});

  final ApiClient api;
  final String trackingNo;

  @override
  State<ParcelQrLabel> createState() => _ParcelQrLabelState();
}

class _ParcelQrLabelState extends State<ParcelQrLabel> {
  bool _loading = false;
  String? _error;
  List<String>? _rows;
  String? _charge;

  Future<void> _load() async {
    if (_loading || widget.trackingNo.isEmpty) return;
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final response = await widget.api.agentParcelLabel(widget.trackingNo);
      final label = (response['label'] as Map?)?.cast<String, dynamic>() ?? const <String, dynamic>{};
      final matrix = (label['matrix'] as List? ?? const []).map((row) => '$row').toList();
      if (matrix.isEmpty) {
        throw ApiException('The server did not return a QR code. Try again.');
      }
      if (!mounted) return;
      setState(() {
        _rows = matrix;
        _charge = label['charge_mwk'] as String?;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() => _error = error.message);
    } catch (_) {
      if (!mounted) return;
      setState(() => _error = 'Could not load the label. Check the connection and try again.');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final rows = _rows;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        OutlinedButton.icon(
          onPressed: _loading ? null : _load,
          icon: _loading
              ? const SizedBox(
                  width: 16,
                  height: 16,
                  child: CircularProgressIndicator(strokeWidth: 2),
                )
              : const Icon(Icons.qr_code_2, size: 18),
          label: Text(rows == null ? 'Show parcel QR label' : 'Reload QR label'),
        ),
        if (_error != null)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: NoticeBanner(
              message: _error!,
              tone: Tone.danger,
              icon: Icons.error_outline,
            ),
          ),
        if (rows != null)
          Padding(
            padding: const EdgeInsets.only(top: 12),
            child: Column(
              children: [
                Container(
                  color: Colors.white,
                  padding: const EdgeInsets.all(12),
                  child: SizedBox(
                    width: 220,
                    height: 220,
                    child: CustomPaint(
                      painter: _QrPainter(rows),
                      child: const SizedBox.expand(),
                    ),
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  widget.trackingNo,
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: Dp.navy,
                    letterSpacing: 0.8,
                    fontFeatures: [FontFeature.tabularFigures()],
                  ),
                ),
                if (_charge != null)
                  Text(
                    _charge!,
                    style: const TextStyle(fontSize: 12, color: Dp.muted),
                  ),
                const SizedBox(height: 4),
                const Text(
                  'A scanner opens the public tracking page. No personal data is in the code.',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 11.5, color: Dp.muted, height: 1.4),
                ),
              ],
            ),
          ),
      ],
    );
  }
}

class _QrPainter extends CustomPainter {
  _QrPainter(this.rows);

  final List<String> rows;

  @override
  void paint(Canvas canvas, Size size) {
    if (rows.isEmpty) return;
    final modules = rows.length;
    final module = size.width / modules;
    final paint = Paint()..color = const Color(0xFF000000);

    canvas.drawRect(Offset.zero & size, Paint()..color = Colors.white);

    for (var row = 0; row < modules; row++) {
      final line = rows[row];
      for (var col = 0; col < line.length; col++) {
        if (line[col] == '1') {
          canvas.drawRect(
            Rect.fromLTWH(col * module, row * module, module + 0.4, module + 0.4),
            paint,
          );
        }
      }
    }
  }

  @override
  bool shouldRepaint(covariant _QrPainter oldDelegate) => oldDelegate.rows != rows;
}
