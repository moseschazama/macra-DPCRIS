import 'dart:convert';

// Flutter's material library remains the supported UI API for this application.
// ignore: deprecated_member_use
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

void main() => runApp(const DpcrisCustomerApp());

class DpcrisCustomerApp extends StatelessWidget {
  const DpcrisCustomerApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'DPCRIS Customer',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF087E8B),
          primary: const Color(0xFF087E8B),
          surface: const Color(0xFFF2F5F8),
        ),
      ),
      home: const TrackingPage(),
    );
  }
}

class TrackingPage extends StatefulWidget {
  const TrackingPage({super.key});

  @override
  State<TrackingPage> createState() => _TrackingPageState();
}

class _TrackingPageState extends State<TrackingPage> {
  final _tracking = TextEditingController();
  final _otp = TextEditingController();
  Map<String, dynamic>? _parcel;
  String? _verificationSession;
  String? _verificationToken;
  String _message = '';
  bool _loading = false;

  Future<String> _baseUrl() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString('api_base') ?? const String.fromEnvironment(
      'DPCRIS_API_URL',
      defaultValue: 'http://10.0.2.2:8000/api/v1',
    );
  }

  Future<void> _track() async {
    setState(() {
      _loading = true;
      _message = '';
    });
    final base = await _baseUrl();
    final tracking = _tracking.text.trim().toUpperCase();
    final response = await http.get(
      Uri.parse('$base/public/parcels/$tracking'),
      headers: _verificationToken == null
          ? null
          : {'X-Verification-Token': _verificationToken!},
    );

    setState(() {
      _loading = false;
      if (response.statusCode == 200) {
        _parcel = jsonDecode(response.body) as Map<String, dynamic>;
      } else {
        _parcel = null;
        _message = 'No parcel was found or the service is unavailable.';
      }
    });
  }

  Future<void> _requestCode() async {
    final base = await _baseUrl();
    final tracking = _tracking.text.trim().toUpperCase();
    final response = await http.post(
      Uri.parse('$base/public/parcels/$tracking/verification'),
      body: jsonEncode({'contact_type': 'receiver'}),
      headers: {'Content-Type': 'application/json'},
    );
    final data = jsonDecode(response.body) as Map<String, dynamic>;
    setState(() {
      _verificationSession = data['verification_session'] as String?;
      _message = data['destination_masked'] == null
          ? (data['message']?.toString() ?? '')
          : '${data['message']} Code sent to ${data['destination_masked']}';
    });
  }

  Future<void> _verifyCode() async {
    if (_verificationSession == null) return;
    final base = await _baseUrl();
    final response = await http.post(
      Uri.parse('$base/public/verification/$_verificationSession'),
      body: jsonEncode({'code': _otp.text.trim()}),
      headers: {'Content-Type': 'application/json'},
    );
    final data = jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode == 200) {
      setState(() => _verificationToken = data['token'] as String);
      await _track();
    } else {
      setState(() => _message = data['message']?.toString() ?? 'Verification failed.');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('DPCRIS'),
        backgroundColor: const Color(0xFF102A43),
        foregroundColor: Colors.white,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text('Track your parcel',
                style: TextStyle(fontSize: 28, fontWeight: FontWeight.bold)),
            const SizedBox(height: 16),
            TextField(
              controller: _tracking,
              textCapitalization: TextCapitalization.characters,
              decoration: const InputDecoration(
                labelText: 'Tracking number',
                hintText: 'DP-2026-000001',
                border: OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 12),
            FilledButton(
              onPressed: _loading ? null : _track,
              child: _loading
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2))
                  : const Text('Track parcel'),
            ),
            if (_parcel != null) ...[
              const SizedBox(height: 20),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(_parcel!['tracking_no'] ?? '',
                          style: const TextStyle(
                              fontFamily: 'monospace',
                              fontSize: 18,
                              fontWeight: FontWeight.bold)),
                      Text('${_parcel!['origin']} → ${_parcel!['destination']}'),
                      Text('Status: ${_parcel!['status_label']}'),
                      if (_parcel!['verified'] == false) ...[
                        const SizedBox(height: 12),
                        OutlinedButton(
                          onPressed: _requestCode,
                          child: const Text('Verify recipient identity'),
                        ),
                        if (_verificationSession != null) ...[
                          TextField(
                            controller: _otp,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(
                                labelText: '6-digit code'),
                          ),
                          FilledButton(
                            onPressed: _verifyCode,
                            child: const Text('Verify'),
                          ),
                        ],
                      ],
                    ],
                  ),
                ),
              ),
            ],
            if (_message.isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(top: 12),
                child: Text(_message),
              ),
          ],
        ),
      ),
    );
  }
}
