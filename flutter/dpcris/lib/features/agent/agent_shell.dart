import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';
import '../settings/api_settings_sheet.dart';
import 'event_sheet.dart';
import 'parcel_detail_sheet.dart';
import 'register_parcel_sheet.dart';
import 'scan_screen.dart';

/// The field agent experience. Built for speed, offline work and clear sync
/// status. Nothing here claims a parcel is registered nationally until the
/// server confirms the sync.
class AgentShell extends StatefulWidget {
  const AgentShell({super.key, required this.session});

  final AppSession session;

  @override
  State<AgentShell> createState() => _AgentShellState();
}

class _AgentShellState extends State<AgentShell> {
  late final ApiClient _api = ApiClient(widget.session);
  StreamSubscription<List<ConnectivityResult>>? _connectivitySub;

  bool _loading = true;
  bool _syncing = false;
  bool _online = true;
  String? _error;
  Map<String, dynamic>? _agentProfile;
  List<Map<String, dynamic>> _districts = const [];
  List<String> _eventTypes = const [];
  List<String> _serviceTypes = const ['standard', 'express', 'freight', 'cross_border'];
  List<Map<String, dynamic>> _parcels = const [];
  String? _lastSync;

  @override
  void initState() {
    super.initState();
    _watchConnectivity();
    _load();
  }

  @override
  void dispose() {
    _connectivitySub?.cancel();
    super.dispose();
  }

  Future<void> _watchConnectivity() async {
    final connectivity = Connectivity();
    try {
      final initial = await connectivity.checkConnectivity();
      if (mounted) setState(() => _online = !initial.contains(ConnectivityResult.none));
      _connectivitySub = connectivity.onConnectivityChanged.listen((results) {
        final online = !results.contains(ConnectivityResult.none);
        if (!mounted) return;
        final reconnected = online && !_online;
        setState(() => _online = online);

        // Automatic sync: the outbox uploads as soon as the network returns.
        if (reconnected && widget.session.pendingCount > 0 && !_syncing) {
          _sync();
        }
      });
    } catch (_) {
      // Connectivity status is a convenience; failures never block capture.
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final data = await _api.agentBootstrap();
      if (!mounted) return;

      if (_online && widget.session.pendingCount > 0 && !_syncing) {
        // Finish work captured before the app was last closed.
        Future<void>.microtask(_sync);
      }

      setState(() {
        _agentProfile = (data['agent'] as Map?)?.cast<String, dynamic>();
        _districts = _list(data['districts']);
        _eventTypes = _strings(data['event_types']);
        final services = _strings(data['service_types']);
        if (services.isNotEmpty) _serviceTypes = services;
        _parcels = _list(data['parcels']);
        _lastSync = formatDateTime(DateTime.now().toIso8601String());
        _loading = false;
      });
    } on ApiException catch (exception) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = exception.message;
      });
    }
  }

  static List<Map<String, dynamic>> _list(Object? value) {
    if (value is! List) return const [];
    return [
      for (final item in value)
        if (item is Map) item.cast<String, dynamic>(),
    ];
  }

  static List<String> _strings(Object? value) {
    if (value is! List) return const [];
    return [for (final item in value) '$item'];
  }

  Future<void> _registerParcel() async {
    final payload = await showRegisterParcelSheet(
      context,
      districts: _districts,
      serviceTypes: _serviceTypes,
    );
    if (payload == null) return;

    await widget.session.addOutboxItem(
      'parcel',
      payload,
      'Parcel for ${payload['receiver_name']}',
    );

    if (mounted) {
      showDpSnack(context, 'Parcel saved on this device. Sync when you have a network.');
    }
  }

  Future<void> _recordEvent({String? trackingNo}) async {
    final payload = await showEventSheet(
      context,
      eventTypes: _eventTypes,
      trackingNo: trackingNo,
    );
    if (payload == null) return;

    await widget.session.addOutboxItem(
      'event',
      payload,
      '${humanize('${payload['type']}')} · ${payload['tracking_no'] ?? ''}',
    );

    if (mounted) {
      showDpSnack(context, 'Event saved on this device. Sync when you have a network.');
    }
  }

  Future<void> _scan() async {
    final code = await Navigator.of(context).push<String>(
      MaterialPageRoute(builder: (_) => const ScanScreen()),
    );
    if (code == null || !mounted) return;

    final known = _parcels.where((parcel) => '${parcel['tracking_no']}' == code).toList();
    if (known.isNotEmpty) {
      await _openParcel(known.first);
    } else {
      await _recordEvent(trackingNo: code);
    }
  }

  Future<void> _openParcel(Map<String, dynamic> parcel) {
    return showParcelDetailSheet(
      context,
      api: _api,
      parcel: parcel,
      onRecordEvent: () => _recordEvent(trackingNo: '${parcel['tracking_no']}'),
    );
  }

  Future<void> _sync() async {
    final pending = List<Map<String, dynamic>>.of(widget.session.outbox);

    if (pending.isEmpty) {
      showDpSnack(context, 'The outbox is empty. Everything is already synced.');
      return;
    }

    if (!_online) {
      showDpSnack(context, 'No network. ${pending.length} item(s) stay safely on this device.');
      return;
    }

    setState(() => _syncing = true);

    final parcels = [
      for (final item in pending)
        if (item['kind'] == 'parcel') item['payload'],
    ];
    final events = [
      for (final item in pending)
        if (item['kind'] == 'event') item['payload'],
    ];
    final parcelIds = [
      for (final item in pending)
        if (item['kind'] == 'parcel') '${item['id']}',
    ];
    final eventIds = [
      for (final item in pending)
        if (item['kind'] == 'event') '${item['id']}',
    ];

    try {
      final result = await _api.agentSync({
        'batch_id': AppSession.newUuid(),
        'device_uuid': widget.session.deviceUuid,
        'parcels': parcels,
        'events': events,
      });

      final done = <String>{};
      var rejected = 0;

      void collect(Object? results, List<String> ids) {
        if (results is! List) return;
        for (final entry in results) {
          if (entry is! Map) continue;
          final index = entry['index'];
          if (index is! int || index < 0 || index >= ids.length) continue;
          final status = '${entry['status']}';
          if (status == 'accepted' || status == 'duplicate') {
            done.add(ids[index]);
          } else {
            rejected++;
          }
        }
      }

      collect(result['parcels'], parcelIds);
      collect(result['events'], eventIds);

      await widget.session.removeOutboxItems(done);

      if (!mounted) return;
      setState(() {
        _syncing = false;
        _lastSync = formatDateTime(DateTime.now().toIso8601String());
      });

      final summary = result['summary'];
      final accepted = summary is Map ? '${summary['accepted'] ?? done.length}' : '${done.length}';
      showDpSnack(
        context,
        rejected == 0
            ? 'Sync complete. $accepted item(s) accepted by DPCRIS.'
            : 'Sync complete. $accepted accepted, $rejected rejected. Check the outbox notes.',
      );

      await _load();
    } on ApiException catch (exception) {
      if (!mounted) return;
      setState(() => _syncing = false);
      showDpSnack(context, 'Sync failed: ${exception.message}. Items remain on this device.');
    }
  }

  Future<void> _removeOutboxItem(String id) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Remove this capture?'),
        content: const Text('The item is deleted from this device and will not be sent to DPCRIS.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Keep'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: const Text('Remove'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      await widget.session.removeOutboxItems({id});
    }
  }

  Future<void> _signOut() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Sign out?'),
        content: Text(
          widget.session.pendingCount == 0
              ? 'Your work is synced. You can sign in again at any time.'
              : '${widget.session.pendingCount} item(s) are still on this device and will sync next time you sign in.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: const Text('Sign out'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      final token = widget.session.token;
      await widget.session.signOut();
      if (token != null) await _api.revokeToken(token);
    }
  }

  @override
  Widget build(BuildContext context) {
    final operatorName = (_agentProfile?['operator'] as Map?)?['name'];
    final pending = widget.session.pendingCount;

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('DPCRIS field agent'),
            if (operatorName != null)
              Text(
                '$operatorName · ${(_agentProfile?['branch'] as Map?)?['name'] ?? 'Field team'}',
                style: const TextStyle(fontSize: 11.5, color: Dp.muted, fontWeight: FontWeight.w500),
              ),
          ],
        ),
        actions: [
          IconButton(
            onPressed: _syncing ? null : _sync,
            tooltip: 'Sync outbox',
            icon: _syncing
                ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2, color: Dp.teal),
                  )
                : Badge(
                    isLabelVisible: pending > 0,
                    label: Text('$pending'),
                    backgroundColor: Dp.danger,
                    child: const Icon(Icons.cloud_upload_outlined),
                  ),
          ),
          PopupMenuButton<String>(
            onSelected: (value) {
              if (value == 'settings') {
                showApiSettingsSheet(context, widget.session);
              } else if (value == 'signout') {
                _signOut();
              }
            },
            itemBuilder: (_) => const [
              PopupMenuItem(value: 'settings', child: Text('Server address')),
              PopupMenuItem(value: 'signout', child: Text('Sign out')),
            ],
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
          children: [
            DpCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        width: 10,
                        height: 10,
                        decoration: BoxDecoration(
                          color: _online ? Dp.success : Dp.warning,
                          shape: BoxShape.circle,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Text(
                        _online ? 'Online' : 'Offline',
                        style: const TextStyle(fontWeight: FontWeight.w700, color: Dp.navy),
                      ),
                      const Spacer(),
                      Text(
                        _lastSync == null ? 'Not synced yet' : 'Last sync $_lastSync',
                        style: const TextStyle(fontSize: 11.5, color: Dp.muted),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    pending == 0
                        ? 'All captures are synced with DPCRIS.'
                        : '$pending item(s) waiting on this device. They sync when you are online.',
                    style: const TextStyle(fontSize: 12.5, color: Dp.muted, height: 1.4),
                  ),
                  if (pending > 0) ...[
                    const SizedBox(height: 10),
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton.icon(
                        onPressed: _syncing ? null : _sync,
                        icon: const Icon(Icons.sync, size: 18),
                        label: Text(_syncing ? 'Syncing…' : 'Sync $pending item(s) now'),
                      ),
                    ),
                  ],
                ],
              ),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: _ActionTile(
                    icon: Icons.add_box_outlined,
                    title: 'Register parcel',
                    subtitle: 'Capture a new parcel',
                    highlighted: true,
                    onTap: _registerParcel,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: _ActionTile(
                    icon: Icons.qr_code_scanner,
                    title: 'Scan label',
                    subtitle: 'Open a parcel or add event',
                    onTap: _scan,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: _ActionTile(
                    icon: Icons.add_task,
                    title: 'Record event',
                    subtitle: 'Dispatch, transit, delivery',
                    onTap: () => _recordEvent(),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: _ActionTile(
                    icon: Icons.cloud_upload_outlined,
                    title: 'Sync outbox',
                    subtitle: pending == 0 ? 'Nothing waiting' : '$pending waiting',
                    onTap: _sync,
                  ),
                ),
              ],
            ),
            if (widget.session.outbox.isNotEmpty) ...[
              const SizedBox(height: 22),
              const SectionHeading(
                'Outbox',
                subtitle: 'Saved on this device, not yet on the national platform',
              ),
              for (final item in widget.session.outbox)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: DpCard(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    child: Row(
                      children: [
                        Icon(
                          item['kind'] == 'parcel' ? Icons.inventory_2_outlined : Icons.route,
                          size: 18,
                          color: Dp.warning,
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                '${item['label'] ?? ''}',
                                style: const TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: Dp.ink,
                                ),
                              ),
                              Text(
                                'Saved ${formatRelative(item['queued_at'])}',
                                style: const TextStyle(fontSize: 11.5, color: Dp.muted),
                              ),
                              if (item['last_error'] != null)
                                Text(
                                  '${item['last_error']}',
                                  style: const TextStyle(fontSize: 11.5, color: Dp.danger),
                                ),
                            ],
                          ),
                        ),
                        IconButton(
                          onPressed: () => _removeOutboxItem('${item['id']}'),
                          tooltip: 'Remove',
                          icon: const Icon(Icons.delete_outline, size: 18, color: Dp.muted),
                        ),
                      ],
                    ),
                  ),
                ),
            ],
            const SizedBox(height: 22),
            SectionHeading(
              'My recent parcels',
              subtitle: 'Latest 40 parcels you registered',
              action: TextButton(onPressed: _loading ? null : _load, child: const Text('Refresh')),
            ),
            if (_loading)
              const LoadingBlock(label: 'Loading parcels')
            else if (_error != null)
              DpCard(
                child: Column(
                  children: [
                    ErrorNote(_error!),
                    const SizedBox(height: 10),
                    OutlinedButton(onPressed: _load, child: const Text('Try again')),
                  ],
                ),
              )
            else if (_parcels.isEmpty)
              const EmptyState(
                icon: Icons.inventory_2_outlined,
                title: 'No parcels yet',
                message: 'Register a parcel on this device. It appears here after a successful sync.',
              )
            else
              for (final parcel in _parcels)
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: _AgentParcelTile(
                    parcel: parcel,
                    onTap: () => _openParcel(parcel),
                  ),
                ),
          ],
        ),
      ),
    );
  }
}

class _ActionTile extends StatelessWidget {
  const _ActionTile({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
    this.highlighted = false,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;
  final bool highlighted;

  @override
  Widget build(BuildContext context) {
    final background = highlighted ? Dp.navy : Colors.white;
    final foreground = highlighted ? Colors.white : Dp.navy;
    final subForemground = highlighted ? Colors.white70 : Dp.muted;

    return Material(
      color: background,
      borderRadius: BorderRadius.circular(Dp.radius),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(Dp.radius),
        child: Container(
          padding: const EdgeInsets.all(14),
          height: 104,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(Dp.radius),
            border: Border.all(color: highlighted ? Dp.navy : Dp.line),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(icon, size: 22, color: highlighted ? Dp.teal : Dp.teal),
              const Spacer(),
              Text(
                title,
                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: foreground),
              ),
              const SizedBox(height: 2),
              Text(subtitle, style: TextStyle(fontSize: 11.5, color: subForemground)),
            ],
          ),
        ),
      ),
    );
  }
}

class _AgentParcelTile extends StatelessWidget {
  const _AgentParcelTile({required this.parcel, required this.onTap});

  final Map<String, dynamic> parcel;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final riskBand = '${parcel['risk_band'] ?? ''}';

    return DpCard(
      padding: EdgeInsets.zero,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(Dp.radius),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(
                      '${parcel['tracking_no'] ?? ''}',
                      style: const TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w700,
                        color: Dp.navy,
                        letterSpacing: 0.6,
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
              const SizedBox(height: 6),
              Text(
                '${parcel['origin'] ?? '—'} → ${parcel['destination'] ?? '—'} · ${parcel['weight_kg'] ?? '—'} kg',
                style: const TextStyle(fontSize: 13, color: Dp.ink),
              ),
              const SizedBox(height: 4),
              Row(
                children: [
                  Text(
                    formatRelative(parcel['registered_at']),
                    style: const TextStyle(fontSize: 12, color: Dp.muted),
                  ),
                  if (parcel['tariff_mismatch'] == true) ...[
                    const SizedBox(width: 8),
                    const StatusPill(label: 'Tariff check', tone: Tone.warning),
                  ] else if (riskBand.isNotEmpty) ...[
                    const SizedBox(width: 8),
                    StatusPill(label: 'Risk: $riskBand', tone: Tone.neutral),
                  ],
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
