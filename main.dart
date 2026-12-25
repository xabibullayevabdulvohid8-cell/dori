import 'package:flutter/material.dart';
import 'screens/splash_screen.dart';
import 'services/api_service.dart';
import 'theme/growza_theme.dart';

void main() {
  runApp(const DoriVaqtiApp());
}

class DoriVaqtiApp extends StatelessWidget {
  const DoriVaqtiApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Dori Vaqti',
      debugShowCheckedModeBanner: false,
      theme: buildGrowzaTheme(),
      home: SplashScreen(
        api: ApiService(baseUrl: 'http://10.0.2.2:8080/api.php'),
      ),
    );
  }
}
