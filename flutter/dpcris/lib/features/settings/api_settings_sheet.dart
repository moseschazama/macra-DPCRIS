import 'package:material_ui/material_ui.dart';

import '../../core/session.dart';
import '../../core/theme.dart';
import '../../shared/widgets.dart';

/// Lets a tester or field team point the app at another DPCRIS server.
Future<void> showApiSettingsSheet(BuildContext context, AppSession session) {
  final controller = TextEditingController(text: session.baseUrl);

  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
    ),
    builder: (sheetContext) {
      String? error;
      return StatefulBuilder(
        builder: (context, setState) => Padding(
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
                'Server address',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: Dp.navy),
              ),
              const SizedBox(height: 6),
              const Text(
                'Use the DPCRIS API base URL. Production servers must use HTTPS.',
                style: TextStyle(fontSize: 13, color: Dp.muted, height: 1.4),
              ),
              const SizedBox(height: 14),
              TextField(
                controller: controller,
                keyboardType: TextInputType.url,
                autocorrect: false,
                decoration: InputDecoration(
                  labelText: 'API base URL',
                  hintText: 'https://dpcris.example.mw/api/v1',
                  errorText: error,
                ),
              ),
              const SizedBox(height: 14),
              FilledButton(
                onPressed: () async {
                  final value = controller.text.trim();
                  final uri = Uri.tryParse(value);
                  if (uri == null || !uri.hasScheme || !value.startsWith('http')) {
                    setState(() => error = 'Enter a full URL, for example https://server/api/v1');
                    return;
                  }
                  await session.setBaseUrl(value);
                  if (sheetContext.mounted) {
                    Navigator.of(sheetContext).pop();
                    showDpSnack(context, 'Server address saved.');
                  }
                },
                child: const Text('Save address'),
              ),
              const SizedBox(height: 8),
              OutlinedButton(
                onPressed: () {
                  controller.text = AppSession.fallbackBaseUrl;
                },
                child: const Text('Reset to default'),
              ),
            ],
          ),
        ),
      );
    },
  );
}
