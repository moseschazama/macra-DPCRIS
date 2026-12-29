import 'package:material_ui/material_ui.dart';

import 'theme.dart';

enum Tone { neutral, info, success, warning, danger }

Tone toneForStatus(String? status) {
  switch (status) {
    case 'dispatched':
    case 'in_transit':
      return Tone.info;
    case 'arrived':
      return Tone.info;
    case 'collected':
      return Tone.success;
    case 'exception':
      return Tone.danger;
    case 'cancelled':
    case 'returned':
      return Tone.warning;
    default:
      return Tone.neutral;
  }
}

Tone toneForServiceState(String? state) {
  switch (state) {
    case 'on_time':
      return Tone.success;
    case 'at_risk':
      return Tone.warning;
    case 'delayed':
      return Tone.danger;
    default:
      return Tone.neutral;
  }
}

Tone toneForChannel(bool online) => online ? Tone.success : Tone.warning;

const _months = [
  'Jan',
  'Feb',
  'Mar',
  'Apr',
  'May',
  'Jun',
  'Jul',
  'Aug',
  'Sep',
  'Oct',
  'Nov',
  'Dec',
];

String _two(int value) => value.toString().padLeft(2, '0');

DateTime? parseDate(Object? value) {
  if (value is! String || value.isEmpty) return null;
  return DateTime.tryParse(value)?.toLocal();
}

String formatDay(Object? value) {
  final date = parseDate(value);
  if (date == null) return '—';
  return '${date.day} ${_months[date.month - 1]} ${date.year}';
}

String formatDateTime(Object? value) {
  final date = parseDate(value);
  if (date == null) return '—';
  return '${formatDay(value)} · ${_two(date.hour)}:${_two(date.minute)}';
}

String formatRelative(Object? value) {
  final date = parseDate(value);
  if (date == null) return '';
  final diff = DateTime.now().difference(date);
  if (diff.inMinutes < 1) return 'just now';
  if (diff.inMinutes < 60) return '${diff.inMinutes} min ago';
  if (diff.inHours < 24) return '${diff.inHours} h ago';
  if (diff.inDays < 7) return '${diff.inDays} d ago';
  return formatDay(value);
}

String humanize(String value) {
  final text = value.replaceAll('_', ' ').trim();
  if (text.isEmpty) return value;
  return text[0].toUpperCase() + text.substring(1);
}

String statusLabel(Map<String, dynamic> data) {
  final label = data['status_label'];
  if (label is String && label.isNotEmpty) return label;
  return humanize('${data['status'] ?? 'unknown'}');
}

String titleCase(String? value) {
  if (value == null || value.isEmpty) return '';
  return value
      .split(RegExp(r'[\s_]+'))
      .where((part) => part.isNotEmpty)
      .map((part) => part[0].toUpperCase() + part.substring(1))
      .join(' ');
}

/// Number of completed milestones on the tracking progress bar.
double trackingProgress(String? status) {
  switch (status) {
    case 'registered':
      return 0.05;
    case 'dispatched':
      return 0.3;
    case 'in_transit':
      return 0.55;
    case 'arrived':
      return 0.8;
    case 'collected':
      return 1;
    default:
      return 0.05;
  }
}

Color toneColor(Tone tone) {
  switch (tone) {
    case Tone.success:
      return Dp.success;
    case Tone.warning:
      return Dp.warning;
    case Tone.danger:
      return Dp.danger;
    case Tone.info:
      return Dp.info;
    case Tone.neutral:
      return Dp.muted;
  }
}

Color toneSurface(Tone tone) {
  switch (tone) {
    case Tone.success:
      return Dp.successSoft;
    case Tone.warning:
      return Dp.warningSoft;
    case Tone.danger:
      return Dp.dangerSoft;
    case Tone.info:
      return Dp.infoSoft;
    case Tone.neutral:
      return Dp.surface;
  }
}
