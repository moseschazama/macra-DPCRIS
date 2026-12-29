import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import 'session.dart';

class ApiException implements Exception {
  ApiException(this.message, {this.statusCode, this.errors = const {}});

  final String message;
  final int? statusCode;
  final Map<String, List<String>> errors;

  @override
  String toString() => message;

  String? fieldError(String field) {
    final messages = errors[field];
    if (messages == null || messages.isEmpty) return null;
    return messages.first;
  }
}

/// Thin client for the versioned DPCRIS API (`/api/v1`).
class ApiClient {
  ApiClient(this.session);

  final AppSession session;

  Future<Map<String, dynamic>> login({
    required String email,
    required String password,
    bool agent = false,
  }) {
    return _send('POST', '/auth/login', body: {
      'email': email,
      'password': password,
      'device_name': agent ? 'DPCRIS Android agent' : 'DPCRIS Android customer',
      'device_uuid': session.deviceUuid,
      'platform': session.platform,
    });
  }

  Future<Map<String, dynamic>> register({
    required String name,
    required String phone,
    required String email,
    required String password,
    required String passwordConfirmation,
  }) {
    return _send('POST', '/auth/register', body: {
      'name': name,
      'phone': phone,
      'email': email,
      'password': password,
      'password_confirmation': passwordConfirmation,
      'device_name': 'DPCRIS Android customer',
      'device_uuid': session.deviceUuid,
      'platform': session.platform,
    });
  }

  Future<void> revokeToken(String token) async {
    try {
      await _send('POST', '/auth/logout', bearer: token);
    } on ApiException {
      // A token that cannot be revoked must not block the person.
    }
  }

  Future<Map<String, dynamic>> track(String trackingNo, {String? verificationToken}) {
    return _send(
      'GET',
      '/public/parcels/${Uri.encodeComponent(trackingNo)}',
      verificationToken: verificationToken,
    );
  }

  Future<Map<String, dynamic>> startVerification(String trackingNo) {
    return _send('POST', '/public/parcels/${Uri.encodeComponent(trackingNo)}/verification',
        body: {'contact_type': 'receiver'});
  }

  Future<Map<String, dynamic>> verifyCode(String sessionId, String code) {
    return _send('POST', '/public/verification/${Uri.encodeComponent(sessionId)}',
        body: {'code': code});
  }

  Future<Map<String, dynamic>> askChatbot(String trackingNo, String message) {
    return _send('POST', '/public/parcels/${Uri.encodeComponent(trackingNo)}/chat',
        body: {'message': message});
  }

  Future<Map<String, dynamic>> fileComplaint(Map<String, dynamic> body) {
    return _send('POST', '/public/complaints', body: body);
  }

  Future<Map<String, dynamic>> customerParcels() => _send('GET', '/customer/parcels');

  Future<Map<String, dynamic>> customerComplaints() => _send('GET', '/customer/complaints');

  Future<Map<String, dynamic>> agentBootstrap() => _send('GET', '/agent/bootstrap');

  Future<Map<String, dynamic>> agentParcelLabel(String trackingNo) {
    return _send('GET', '/agent/parcels/${Uri.encodeComponent(trackingNo)}/label');
  }

  Future<Map<String, dynamic>> agentSync(Map<String, dynamic> batch) {
    return _send('POST', '/agent/sync', body: batch);
  }

  Future<Map<String, dynamic>> _send(
    String method,
    String path, {
    Map<String, dynamic>? body,
    String? bearer,
    String? verificationToken,
  }) async {
    final uri = Uri.parse('${session.baseUrl}$path');
    final headers = <String, String>{'Accept': 'application/json'};
    if (body != null) headers['Content-Type'] = 'application/json';

    final auth = bearer ?? session.token;
    if (auth != null && auth.isNotEmpty) headers['Authorization'] = 'Bearer $auth';
    if (verificationToken != null && verificationToken.isNotEmpty) {
      headers['X-Verification-Token'] = verificationToken;
    }

    late http.Response response;
    try {
      final request = http.Request(method, uri)..headers.addAll(headers);
      if (body != null) request.body = jsonEncode(body);
      final streamed = await request.send().timeout(const Duration(seconds: 20));
      response = await http.Response.fromStream(streamed);
    } on TimeoutException {
      throw ApiException('The server did not answer in time. Check the connection and try again.');
    } on SocketException {
      throw ApiException('No connection to DPCRIS. Check the network and the server address.');
    } on http.ClientException {
      throw ApiException('Cannot reach DPCRIS at ${session.baseUrl}.');
    } on HandshakeException {
      throw ApiException('The secure connection to ${session.baseUrl} failed.');
    }

    Map<String, dynamic>? data;
    if (response.body.isNotEmpty) {
      try {
        final decoded = jsonDecode(response.body);
        if (decoded is Map<String, dynamic>) {
          data = decoded;
        } else if (decoded is Map) {
          data = decoded.cast<String, dynamic>();
        } else {
          data = {'data': decoded};
        }
      } on FormatException {
        data = null;
      }
    }

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return data ?? <String, dynamic>{};
    }

    final errors = <String, List<String>>{};
    final rawErrors = data?['errors'];
    if (rawErrors is Map) {
      rawErrors.forEach((key, value) {
        if (value is List) {
          errors['$key'] = value.map((entry) => '$entry').toList();
        } else {
          errors['$key'] = ['$value'];
        }
      });
    }

    final message = data?['message'];
    throw ApiException(
      message is String && message.isNotEmpty ? message : 'Request failed (${response.statusCode}).',
      statusCode: response.statusCode,
      errors: errors,
    );
  }
}
