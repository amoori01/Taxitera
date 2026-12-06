import 'package:material_ui/material_ui.dart';

void main() {
  runApp(const TaxiTeraApp());
}

class TaxiTeraApp extends StatelessWidget {
  const TaxiTeraApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'TaxiTera',
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF005A9C),
        ),
      ),
      home: Scaffold(
        appBar: AppBar(title: const Text('TaxiTera')),
        body: const Center(child: Text('App environment ready')),
      ),
    );
  }
}
