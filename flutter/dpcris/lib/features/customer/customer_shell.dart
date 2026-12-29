import 'package:material_ui/material_ui.dart';

import '../../core/api.dart';
import '../../core/format.dart';
import '../../core/session.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';
import '../settings/api_settings_sheet.dart';
import '../support/complaint_screen.dart';
import '../tracking/track_screen.dart';

/// The customer experience: a personal parcel centre.
class CustomerShell extends StatefulWidget {
  const CustomerShell({super.key, required this.session});

  final AppSession session;

  @override
  State<CustomerShell> createState() => _CustomerShellState();
}

class _CustomerShellState extends State<CustomerShell> {
  late final ApiClient _api = ApiClient(widget.session);
  final _tracking = TextEditingController();

  int _tab = 0;
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _parcels = const [];
  List<Map<String, dynamic>> _complaints = const [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _tracking.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final results = await Future.wait([
        _api.customerParcels(),
        _api.customerComplaints(),
      ]);

      if (!mounted) return;
      setState(() {
        _parcels = _asList(results[0]['parcels']);
        _complaints = _asList(results[1]['complaints']);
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

  static List<Map<String, dynamic>> _asList(Object? value) {
    if (value is! List) return const [];
    return [
      for (final item in value)
        if (item is Map) item.cast<String, dynamic>(),
    ];
  }

  void _openTracking([String? trackingNo]) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => TrackScreen(session: widget.session, initialTracking: trackingNo),
      ),
    );
  }

  void _trackFromField() {
    final value = _tracking.text.trim();
    _tracking.clear();
    _openTracking(value.isEmpty ? null : value);
  }

  @override
  Widget build(BuildContext context) {
    const titles = ['DPCRIS', 'My parcels', 'Account'];

    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            const BrandMark(size: 30),
            const SizedBox(width: 8),
            Text(titles[_tab]),
          ],
        ),
        actions: [
          IconButton(
            onPressed: _loading ? null : _load,
            tooltip: 'Refresh',
            icon: const Icon(Icons.refresh),
          ),
          IconButton(
            onPressed: () => showApiSettingsSheet(context, widget.session),
            tooltip: 'Settings',
            icon: const Icon(Icons.settings_outlined),
          ),
        ],
      ),
      body: IndexedStack(
        index: _tab,
        children: [
          _HomeTab(
            session: widget.session,
            trackingController: _tracking,
            parcels: _parcels,
            complaints: _complaints,
            loading: _loading,
            error: _error,
            onTrack: _trackFromField,
            onOpenParcel: _openTracking,
            onOpenAll: () => setState(() => _tab = 1),
            onComplaint: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => ComplaintScreen(session: widget.session)),
            ),
            onRetry: _load,
          ),
          _ParcelsTab(
            parcels: _parcels,
            complaints: _complaints,
            loading: _loading,
            error: _error,
            onRetry: _load,
            onOpenParcel: _openTracking,
            onComplaint: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => ComplaintScreen(session: widget.session)),
            ),
          ),
          _AccountTab(session: widget.session),
        ],
      ),
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: _tab,
        onTap: (index) => setState(() => _tab = index),
        items: const [
          BottomNavigationBarItem(icon: Icon(Icons.home_outlined), label: 'Home'),
          BottomNavigationBarItem(icon: Icon(Icons.inventory_2_outlined), label: 'Parcels'),
          BottomNavigationBarItem(icon: Icon(Icons.person_outline), label: 'Account'),
        ],
      ),
    );
  }
}

class _HomeTab extends StatelessWidget {
  const _HomeTab({
    required this.session,
    required this.trackingController,
    required this.parcels,
    required this.complaints,
    required this.loading,
    required this.error,
    required this.onTrack,
    required this.onOpenParcel,
    required this.onOpenAll,
    required this.onComplaint,
    required this.onRetry,
  });

  final AppSession session;
  final TextEditingController trackingController;
  final List<Map<String, dynamic>> parcels;
  final List<Map<String, dynamic>> complaints;
  final bool loading;
  final String? error;
  final VoidCallback onTrack;
  final void Function(String trackingNo) onOpenParcel;
  final VoidCallback onOpenAll;
  final VoidCallback onComplaint;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final firstName = (session.displayName.isNotEmpty ? session.displayName.split(' ').first : 'there');
    final openComplaints =
        complaints.where((item) => item['resolved_at'] == null).length;

    return RefreshIndicator(
      onRefresh: () async => onRetry(),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: [
          Row(
            children: [
              InitialsAvatar(name: session.displayName.isEmpty ? 'DP' : session.displayName, size: 46),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Hello, $firstName',
                      style: const TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.w700,
                        color: Dp.navy,
                        letterSpacing: -0.3,
                      ),
                    ),
                    const Text(
                      'Your parcels, in one place.',
                      style: TextStyle(fontSize: 12.5, color: Dp.muted),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Dp.navy,
              borderRadius: BorderRadius.circular(Dp.radius),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Track your package',
                  style: TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Any licensed courier. One national tracking service.',
                  style: TextStyle(color: Colors.white70, fontSize: 12),
                ),
                const SizedBox(height: 12),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.qr_code_2, color: Dp.muted, size: 20),
                      const SizedBox(width: 6),
                      Expanded(
                        child: TextField(
                          controller: trackingController,
                          textCapitalization: TextCapitalization.characters,
                          textInputAction: TextInputAction.search,
                          onSubmitted: (_) => onTrack(),
                          style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w600,
                            letterSpacing: 1,
                            fontFeatures: [FontFeature.tabularFigures()],
                          ),
                          decoration: const InputDecoration(
                            hintText: 'DP-2026-000001',
                            filled: false,
                            border: InputBorder.none,
                            enabledBorder: InputBorder.none,
                            focusedBorder: InputBorder.none,
                            contentPadding: EdgeInsets.symmetric(vertical: 14),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 10),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    style: FilledButton.styleFrom(backgroundColor: Dp.teal),
                    onPressed: onTrack,
                    child: const Text('Track parcel'),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: _QuickAction(
                  icon: Icons.inventory_2_outlined,
                  label: 'My parcels',
                  badge: '${parcels.length}',
                  onTap: onOpenAll,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _QuickAction(
                  icon: Icons.report_problem_outlined,
                  label: 'Complaints',
                  badge: openComplaints > 0 ? '$openComplaints open' : null,
                  onTap: onComplaint,
                ),
              ),
            ],
          ),
          const SizedBox(height: 22),
          SectionHeading(
            'Recent shipments',
            subtitle: 'Parcels linked to your phone or email',
            action: parcels.length > 3
                ? TextButton(onPressed: onOpenAll, child: const Text('View all'))
                : null,
          ),
          if (loading)
            const LoadingBlock(label: 'Loading your parcels')
          else if (error != null)
            DpCard(
              child: Column(
                children: [
                  ErrorNote(error!),
                  const SizedBox(height: 10),
                  OutlinedButton(onPressed: onRetry, child: const Text('Try again')),
                ],
              ),
            )
          else if (parcels.isEmpty)
            const EmptyState(
              icon: Icons.inbox_outlined,
              title: 'No parcels yet',
              message:
                  'When a licensed courier registers a parcel with your phone number or email, it will appear here.',
            )
          else
            for (final parcel in parcels.take(3))
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: ParcelTile(
                  parcel: parcel,
                  onTap: () => onOpenParcel('${parcel['tracking_no']}'),
                ),
              ),
        ],
      ),
    );
  }
}

class _QuickAction extends StatelessWidget {
  const _QuickAction({
    required this.icon,
    required this.label,
    required this.onTap,
    this.badge,
  });

  final IconData icon;
  final String label;
  final String? badge;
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
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(Dp.radius),
            border: Border.all(color: Dp.line),
          ),
          child: Row(
            children: [
              Container(
                width: 34,
                height: 34,
                decoration: BoxDecoration(
                  color: Dp.tealSoft,
                  borderRadius: BorderRadius.circular(9),
                ),
                child: Icon(icon, size: 18, color: Dp.teal),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      label,
                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: Dp.navy),
                    ),
                    if (badge != null)
                      Text(badge!, style: const TextStyle(fontSize: 11, color: Dp.muted)),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ParcelsTab extends StatefulWidget {
  const _ParcelsTab({
    required this.parcels,
    required this.complaints,
    required this.loading,
    required this.error,
    required this.onRetry,
    required this.onOpenParcel,
    required this.onComplaint,
  });

  final List<Map<String, dynamic>> parcels;
  final List<Map<String, dynamic>> complaints;
  final bool loading;
  final String? error;
  final VoidCallback onRetry;
  final void Function(String trackingNo) onOpenParcel;
  final VoidCallback onComplaint;

  @override
  State<_ParcelsTab> createState() => _ParcelsTabState();
}

class _ParcelsTabState extends State<_ParcelsTab> {
  bool _showComplaints = false;

  @override
  Widget build(BuildContext context) {
    final items = _showComplaints ? widget.complaints : widget.parcels;

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
          child: Row(
            children: [
              Expanded(
                child: _Segment(
                  label: 'Parcels (${widget.parcels.length})',
                  selected: !_showComplaints,
                  onTap: () => setState(() => _showComplaints = false),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _Segment(
                  label: 'Complaints (${widget.complaints.length})',
                  selected: _showComplaints,
                  onTap: () => setState(() => _showComplaints = true),
                ),
              ),
            ],
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: () async => widget.onRetry(),
            child: ListView(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
              children: [
                if (widget.loading)
                  const LoadingBlock()
                else if (widget.error != null)
                  DpCard(
                    child: Column(
                      children: [
                        ErrorNote(widget.error!),
                        const SizedBox(height: 10),
                        OutlinedButton(onPressed: widget.onRetry, child: const Text('Try again')),
                      ],
                    ),
                  )
                else if (items.isEmpty)
                  EmptyState(
                    icon: _showComplaints ? Icons.task_alt : Icons.inbox_outlined,
                    title: _showComplaints ? 'No complaints filed' : 'No parcels yet',
                    message: _showComplaints
                        ? 'Report a delivery problem and MACRA will record it.'
                        : 'Parcels that use your phone number or email will appear here.',
                    action: _showComplaints
                        ? OutlinedButton(onPressed: widget.onComplaint, child: const Text('File a complaint'))
                        : null,
                  )
                else if (_showComplaints)
                  for (final complaint in items)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: ComplaintTile(complaint: complaint),
                    )
                else
                  for (final parcel in items)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: ParcelTile(
                        parcel: parcel,
                        onTap: () => widget.onOpenParcel('${parcel['tracking_no']}'),
                      ),
                    ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}

class _Segment extends StatelessWidget {
  const _Segment({required this.label, required this.selected, required this.onTap});

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected ? Dp.navy : Colors.white,
      borderRadius: BorderRadius.circular(9),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(9),
        child: Container(
          height: 38,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(9),
            border: Border.all(color: selected ? Dp.navy : Dp.line),
          ),
          child: Text(
            label,
            style: TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.w600,
              color: selected ? Colors.white : Dp.muted,
            ),
          ),
        ),
      ),
    );
  }
}

class _AccountTab extends StatelessWidget {
  const _AccountTab({required this.session});

  final AppSession session;

  @override
  Widget build(BuildContext context) {
    final user = session.user ?? const <String, dynamic>{};

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 20, 16, 28),
      children: [
        DpCard(
          child: Row(
            children: [
              InitialsAvatar(name: session.displayName.isEmpty ? 'DP' : session.displayName),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${user['name'] ?? 'Customer'}',
                      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Dp.navy),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${user['email'] ?? ''}',
                      style: const TextStyle(fontSize: 13, color: Dp.muted),
                    ),
                    if (user['phone'] != null)
                      Text(
                        '${user['phone']}',
                        style: const TextStyle(fontSize: 13, color: Dp.muted),
                      ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        DpCard(
          child: Column(
            children: [
              const SectionHeading('Connection'),
              InfoRow(label: 'Server', value: session.baseUrl),
              InfoRow(label: 'This device', value: session.deviceUuid.substring(0, 8)),
              const SizedBox(height: 8),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  onPressed: () => showApiSettingsSheet(context, session),
                  icon: const Icon(Icons.dns_outlined, size: 18),
                  label: const Text('Change server address'),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        DpCard(
          child: Column(
            children: [
              const SectionHeading('Support'),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  onPressed: () => Navigator.of(context).push(
                    MaterialPageRoute(builder: (_) => ComplaintScreen(session: session)),
                  ),
                  icon: const Icon(Icons.report_problem_outlined, size: 18),
                  label: const Text('File a complaint'),
                ),
              ),
              const SizedBox(height: 8),
              const Text(
                'Complaints are recorded by MACRA and sent to the operator for a response.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 11.5, color: Dp.muted, height: 1.4),
              ),
            ],
          ),
        ),
        const SizedBox(height: 18),
        OutlinedButton.icon(
          style: OutlinedButton.styleFrom(foregroundColor: Dp.danger),
          onPressed: () => _confirmSignOut(context, session),
          icon: const Icon(Icons.logout, size: 18),
          label: const Text('Sign out'),
        ),
        const SizedBox(height: 14),
        const Text(
          'DPCRIS · National Postal and Courier Intelligence\nMalawi Communications Regulatory Authority',
          textAlign: TextAlign.center,
          style: TextStyle(fontSize: 11, color: Dp.muted, height: 1.5),
        ),
      ],
    );
  }

  Future<void> _confirmSignOut(BuildContext context, AppSession session) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Sign out?'),
        content: const Text('Your saved parcels stay safe. You can sign in again at any time.'),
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
      await session.signOut();
    }
  }
}

class ParcelTile extends StatelessWidget {
  const ParcelTile({super.key, required this.parcel, required this.onTap});

  final Map<String, dynamic> parcel;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final lastEvent = parcel['last_event'];
    final lastLabel = lastEvent is Map ? '${lastEvent['label'] ?? ''}' : '';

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
                '${parcel['origin'] ?? '—'} → ${parcel['destination'] ?? '—'}',
                style: const TextStyle(fontSize: 13, color: Dp.ink, fontWeight: FontWeight.w500),
              ),
              const SizedBox(height: 4),
              Text(
                [
                  if (lastLabel.isNotEmpty) lastLabel,
                  if (lastEvent is Map) formatRelative(lastEvent['occurred_at']),
                ].join(' · '),
                style: const TextStyle(fontSize: 12, color: Dp.muted),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class ComplaintTile extends StatelessWidget {
  const ComplaintTile({super.key, required this.complaint});

  final Map<String, dynamic> complaint;

  @override
  Widget build(BuildContext context) {
    final resolved = complaint['resolved_at'] != null;

    return DpCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  '${complaint['reference'] ?? ''}',
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: Dp.navy,
                    letterSpacing: 0.6,
                  ),
                ),
              ),
              StatusPill(
                label: '${complaint['status_label'] ?? ''}',
                tone: resolved ? Tone.success : Tone.warning,
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            titleCase('${complaint['category'] ?? ''}'),
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: Dp.ink),
          ),
          const SizedBox(height: 2),
          Text(
            [
              if (complaint['tracking_no'] != null) '${complaint['tracking_no']}',
              formatDay(complaint['created_at']),
            ].join(' · '),
            style: const TextStyle(fontSize: 12, color: Dp.muted),
          ),
          if (complaint['resolution_summary'] != null) ...[
            const SizedBox(height: 6),
            Text(
              '${complaint['resolution_summary']}',
              style: const TextStyle(fontSize: 12.5, color: Dp.ink, height: 1.4),
            ),
          ],
        ],
      ),
    );
  }
}
