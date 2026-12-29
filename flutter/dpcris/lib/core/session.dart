import 'dart:convert';
import 'dart:io';
import 'dart:math';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// The role a person chooses on the welcome screen.
///
/// The choice only decides which experience this device opens. The server
/// still enforces what each account may do.
enum AppRole { customer, agent }

/// Device-local state: chosen role, session token and the offline outbox.
///
/// The outbox survives app restarts so a field agent never loses a capture.
class AppSession extends ChangeNotifier {
  static const fallbackBaseUrl = String.fromEnvironment(
    'DPCRIS_API_URL',
    defaultValue: 'http://10.0.2.2:8000/api/v1',
  );

  SharedPreferences? _prefs;

  bool ready = false;
  String baseUrl = fallbackBaseUrl;
  String? token;
  AppRole? role;
  Map<String, dynamic>? user;
  Map<String, dynamic>? agent;
  String deviceUuid = '';
  List<Map<String, dynamic>> outbox = [];

  bool get signedIn => token != null && role != null;
  int get pendingCount => outbox.length;
  String get displayName => '${user?['name'] ?? ''}'.trim();
  String get platform => Platform.isAndroid ? 'android' : 'other';

  Future<void> bootstrap() async {
    final prefs = await SharedPreferences.getInstance();
    _prefs = prefs;

    baseUrl = prefs.getString('base_url') ?? fallbackBaseUrl;
    token = prefs.getString('token');
    user = _decode(prefs.getString('user'));
    agent = _decode(prefs.getString('agent'));

    final storedRole = prefs.getString('role');
    role = null;
    for (final option in AppRole.values) {
      if (option.name == storedRole) role = option;
    }

    deviceUuid = prefs.getString('device_uuid') ?? '';
    if (deviceUuid.isEmpty) {
      deviceUuid = newUuid();
      await prefs.setString('device_uuid', deviceUuid);
    }

    outbox = _decodeList(prefs.getString('outbox'));

    ready = true;
    notifyListeners();
  }

  Future<void> saveSession({
    required AppRole role,
    required String token,
    Map<String, dynamic>? user,
    Map<String, dynamic>? agent,
  }) async {
    final prefs = _prefs;
    if (prefs == null) return;

    this.role = role;
    this.token = token;
    this.user = user;
    this.agent = agent;

    await prefs.setString('role', role.name);
    await prefs.setString('token', token);
    await prefs.setString('user', jsonEncode(user ?? {}));
    await prefs.setString('agent', jsonEncode(agent ?? {}));
    notifyListeners();
  }

  Future<void> signOut() async {
    final prefs = _prefs;
    token = null;
    role = null;
    user = null;
    agent = null;
    if (prefs != null) {
      await prefs.remove('role');
      await prefs.remove('token');
      await prefs.remove('user');
      await prefs.remove('agent');
    }
    notifyListeners();
  }

  Future<void> setBaseUrl(String value) async {
    baseUrl = value.trim().replaceAll(RegExp(r'/+$'), '');
    await _prefs?.setString('base_url', baseUrl);
    notifyListeners();
  }

  Future<void> addOutboxItem(String kind, Map<String, dynamic> payload, String label) async {
    outbox = [
      ...outbox,
      {
        'id': newUuid(),
        'kind': kind,
        'label': label,
        'queued_at': DateTime.now().toUtc().toIso8601String(),
        'payload': payload,
      },
    ];
    await _persistOutbox();
    notifyListeners();
  }

  Future<void> removeOutboxItems(Set<String> ids) async {
    if (ids.isEmpty) return;
    outbox = outbox.where((item) => !ids.contains(item['id'])).toList();
    await _persistOutbox();
    notifyListeners();
  }

  Future<void> markOutboxError(String id, String message) async {
    outbox = [
      for (final item in outbox)
        if (item['id'] == id) {...item, 'last_error': message} else item,
    ];
    await _persistOutbox();
    notifyListeners();
  }

  Future<void> _persistOutbox() async {
    await _prefs?.setString('outbox', jsonEncode(outbox));
  }

  static String newUuid() {
    final random = Random.secure();
    final bytes = List<int>.generate(16, (_) => random.nextInt(256));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    final hex = bytes.map((byte) => byte.toRadixString(16).padLeft(2, '0')).join();
    return '${hex.substring(0, 8)}-${hex.substring(8, 12)}-${hex.substring(12, 16)}-'
        '${hex.substring(16, 20)}-${hex.substring(20)}';
  }

  static Map<String, dynamic>? _decode(String? raw) {
    if (raw == null || raw.isEmpty) return null;
    try {
      final value = jsonDecode(raw);
      return value is Map<String, dynamic> ? value : null;
    } on FormatException {
      return null;
    }
  }

  static List<Map<String, dynamic>> _decodeList(String? raw) {
    if (raw == null || raw.isEmpty) return [];
    try {
      final value = jsonDecode(raw);
      if (value is! List) return [];
      return [
        for (final item in value)
          if (item is Map) item.cast<String, dynamic>(),
      ];
    } on FormatException {
      return [];
    }
  }
}
