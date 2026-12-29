import 'package:material_ui/material_ui.dart';

import '../../core/session.dart';
import 'track_view.dart';

/// Standalone tracking screen used by guests and by "open parcel" shortcuts.
class TrackScreen extends StatelessWidget {
  const TrackScreen({super.key, required this.session, this.initialTracking});

  final AppSession session;
  final String? initialTracking;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Track a parcel')),
      body: TrackView(session: session, initialTracking: initialTracking),
    );
  }
}
