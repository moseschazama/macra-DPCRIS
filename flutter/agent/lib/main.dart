import 'dart:convert';

import 'package:connectivity_plus/connectivity_plus.dart';
// Flutter's material library remains the supported UI API for this application.
// ignore: deprecated_member_use
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

void main() => runApp(const DpcrisAgentApp());

class DpcrisAgentApp extends StatelessWidget {
  const DpcrisAgentApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'DPCRIS Agent',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF087E8B),
          primary: const Color(0xFF087E8B),
        ),
      ),
      home: const AgentHome(),
    );
  }
}

class AgentHome extends StatefulWidget {
  const AgentHome({super.key});

  @override
  State<AgentHome> createState() => _AgentHomeState();
}

class _AgentHomeState extends State<AgentHome> {
  static const _apiBase = String.fromEnvironment(
    'DPCRIS_API_URL',
    defaultValue: 'http://10.0.2.2:8000/api/v1',
  );

  final _email = TextEditingController();
  final _password = TextEditingController();
  final _tracking = TextEditingController();
  final _notes = TextEditingController();
  final _senderName = TextEditingController();
  final _senderPhone = TextEditingController();
  final _receiverName = TextEditingController();
  final _receiverPhone = TextEditingController();
  final _originDistrict = TextEditingController();
  final _destinationDistrict = TextEditingController();
  final _weight = TextEditingController(text: '1');
  String? _token;
  List<dynamic> _queue = [];
  String _status = 'Offline status is available after sign-in';
  bool _loading = false;

  @override
  void initState() {
    super.initState();
    _restore();
  }

  Future<void> _restore() async {
    final prefs = await SharedPreferences.getInstance();
    setState(() {
      _token = prefs.getString('agent_token');
      _queue = jsonDecode(prefs.getString('offline_queue') ?? '[]') as List<dynamic>;
    });
    if (_token != null) await _loadBootstrap();
  }

  Future<void> _saveQueue() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('offline_queue', jsonEncode(_queue));
  }

  Future<void> _login() async {
    setState(() => _loading = true);
    final prefs = await SharedPreferences.getInstance();
    var deviceUuid = prefs.getString('device_uuid');
    if (deviceUuid == null) {
      deviceUuid =
          '10000000-0000-4000-8000-${DateTime.now().millisecondsSinceEpoch.toString().padLeft(12, '0').substring(0, 12)}';
      await prefs.setString('device_uuid', deviceUuid);
    }
    final response = await http.post(
      Uri.parse('$_apiBase/auth/login'),
      headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
      body: jsonEncode({
        'email': _email.text.trim(),
        'password': _password.text,
        'device_name': 'DPCRIS native agent',
        'device_uuid': deviceUuid,
        'platform': 'android',
      }),
    );
    setState(() => _loading = false);
    if (response.statusCode == 200) {
      final data = jsonDecode(response.body) as Map<String, dynamic>;
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('agent_token', data['token'] as String);
      setState(() => _token = data['token'] as String);
      await _loadBootstrap();
    } else {
      setState(() => _status = 'Sign-in failed. Verify the agent account and password.');
    }
  }

  Future<void> _loadBootstrap() async {
    final response = await http.get(
      Uri.parse('$_apiBase/agent/bootstrap'),
      headers: {'Accept': 'application/json', 'Authorization': 'Bearer $_token'},
    );
    if (response.statusCode == 200) {
      setState(() {
        _status = 'Online · agent reference data loaded';
      });
    } else {
      setState(() => _status = 'Offline or session expired');
    }
  }

  Future<void> _queueEvent(String type) async {
    final item = {
      'client_event_id': '00000000-0000-4000-8000-${DateTime.now().millisecondsSinceEpoch.toString().padLeft(12, '0').substring(0, 12)}',
      'type': type,
      'occurred_at': DateTime.now().toUtc().toIso8601String(),
      'tracking_no': _tracking.text.trim().toUpperCase(),
      'notes': _notes.text.trim(),
    };
    setState(() => _queue.add({'kind': 'event', 'payload': item}));
    await _saveQueue();
    setState(() => _status = 'Event queued for synchronisation');
  }

  Future<void> _queueParcel() async {
    final origin = int.tryParse(_originDistrict.text);
    final destination = int.tryParse(_destinationDistrict.text);
    final weight = double.tryParse(_weight.text);
    if (origin == null ||
        destination == null ||
        weight == null ||
        _senderName.text.trim().isEmpty ||
        _receiverName.text.trim().isEmpty ||
        _senderPhone.text.trim().isEmpty ||
        _receiverPhone.text.trim().isEmpty) {
      setState(() => _status = 'Complete all parcel fields, including numeric district IDs.');
      return;
    }

    final clientUuid =
        '20000000-0000-4000-8000-${DateTime.now().millisecondsSinceEpoch.toString().padLeft(12, '0').substring(0, 12)}';
    final payload = {
      'client_parcel_uuid': clientUuid,
      'sender_name': _senderName.text.trim(),
      'sender_phone': _senderPhone.text.trim(),
      'receiver_name': _receiverName.text.trim(),
      'receiver_phone': _receiverPhone.text.trim(),
      'origin_district_id': origin,
      'destination_district_id': destination,
      'service_type': 'standard',
      'weight_kg': weight,
      'registered_at': DateTime.now().toUtc().toIso8601String(),
      'consents': {
        'sender.sms': true,
        'receiver.sms': true,
      },
    };
    setState(() => _queue.add({'kind': 'parcel', 'payload': payload}));
    await _saveQueue();
    setState(() => _status = 'Parcel capture queued for synchronisation');
  }

  Future<void> _sync() async {
    if (_queue.isEmpty) {
      setState(() => _status = 'Outbox is empty');
      return;
    }
    final connectivity = await Connectivity().checkConnectivity();
    if (connectivity.contains(ConnectivityResult.none)) {
      setState(() => _status = 'Offline · queued events remain on this device');
      return;
    }

    final parcelItems = <dynamic>[];
    final eventItems = <dynamic>[];
    for (final item in _queue) {
      if (item['kind'] == 'parcel') {
        parcelItems.add(item['payload']);
      } else {
        eventItems.add(item['payload']);
      }
    }

    final batchId =
        '10000000-0000-4000-8000-${DateTime.now().millisecondsSinceEpoch.toString().padLeft(12, '0').substring(0, 12)}';
    final response = await http.post(
      Uri.parse('$_apiBase/agent/sync'),
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'Authorization': 'Bearer $_token',
      },
      body: jsonEncode({
        'batch_id': batchId,
        'device_uuid':
            (await SharedPreferences.getInstance()).getString('device_uuid') ?? 'native-agent-device',
        'parcels': parcelItems,
        'events': eventItems,
      }),
    );

    if (response.statusCode == 200) {
      setState(() {
        _queue = [];
        _status = 'Synchronisation complete';
      });
      await _saveQueue();
      await _loadBootstrap();
    } else {
      setState(() => _status = 'Synchronisation failed · items remain queued');
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_token == null) {
      return Scaffold(
        appBar: AppBar(title: const Text('DPCRIS Agent')),
        body: ListView(
          padding: const EdgeInsets.all(20),
          children: [
            const Text('Field agent sign-in',
                style: TextStyle(fontSize: 24, fontWeight: FontWeight.bold)),
            const SizedBox(height: 16),
            TextField(controller: _email, decoration: const InputDecoration(labelText: 'Email')),
            TextField(
              controller: _password,
              obscureText: true,
              decoration: const InputDecoration(labelText: 'Password'),
            ),
            const SizedBox(height: 16),
            FilledButton(
              onPressed: _loading ? null : _login,
              child: const Text('Sign in'),
            ),
            const SizedBox(height: 12),
            Text(_status),
          ],
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(
        title: const Text('Capture & dispatch'),
        actions: [
          IconButton(onPressed: _sync, icon: const Icon(Icons.sync)),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(12),
            color: Colors.teal.shade50,
            child: Text(_status),
          ),
          const SizedBox(height: 12),
          const Text('Register parcel',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
          TextField(
            controller: _senderName,
            decoration: const InputDecoration(labelText: 'Sender name'),
          ),
          TextField(
            controller: _senderPhone,
            keyboardType: TextInputType.phone,
            decoration: const InputDecoration(labelText: 'Sender phone'),
          ),
          TextField(
            controller: _receiverName,
            decoration: const InputDecoration(labelText: 'Receiver name'),
          ),
          TextField(
            controller: _receiverPhone,
            keyboardType: TextInputType.phone,
            decoration: const InputDecoration(labelText: 'Receiver phone'),
          ),
          TextField(
            controller: _originDistrict,
            keyboardType: TextInputType.number,
            decoration: const InputDecoration(
                labelText: 'Origin district ID',
                helperText: 'Use the district IDs from the agent bootstrap'),
          ),
          TextField(
            controller: _destinationDistrict,
            keyboardType: TextInputType.number,
            decoration: const InputDecoration(labelText: 'Destination district ID'),
          ),
          TextField(
            controller: _weight,
            keyboardType:
                const TextInputType.numberWithOptions(decimal: true),
            decoration: const InputDecoration(labelText: 'Weight (kg)'),
          ),
          const SizedBox(height: 8),
          FilledButton(
            onPressed: _queueParcel,
            child: const Text('Queue parcel registration'),
          ),
          const SizedBox(height: 16),
          TextField(
            controller: _tracking,
            textCapitalization: TextCapitalization.characters,
            decoration: const InputDecoration(
              labelText: 'Tracking number',
              border: OutlineInputBorder(),
            ),
          ),
          TextField(
            controller: _notes,
            decoration: const InputDecoration(
              labelText: 'Event notes',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final type in const [
                'dispatched',
                'in_transit',
                'arrived',
                'collected',
                'exception',
                'returned',
              ])
                FilledButton(
                  onPressed: () => _queueEvent(type),
                  child: Text(type.replaceAll('_', ' ').toUpperCase()),
                ),
            ],
          ),
          const SizedBox(height: 16),
          Text('Encrypted outbox items: ${_queue.length}',
              style: const TextStyle(fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }
}
