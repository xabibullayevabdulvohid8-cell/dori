import 'package:flutter/material.dart';
import '../theme/growza_theme.dart';

class WeeklyBarChart extends StatelessWidget {
  const WeeklyBarChart({super.key, required this.weekly});

  final List<dynamic> weekly;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(24),
        border: Border.all(color: GrowzaColors.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Haftalik hisobot',
                style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700, color: GrowzaColors.ink900),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                decoration: BoxDecoration(
                  color: GrowzaColors.pageBg,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: const Text('7 kun', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
              ),
            ],
          ),
          const SizedBox(height: 18),
          SizedBox(
            height: 140,
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: weekly.map((item) {
                final rate = ((item['rate'] ?? 0) as num).toDouble().clamp(6.0, 100.0);
                final label = (item['label'] ?? '').toString();
                return Expanded(
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.end,
                    children: [
                      Expanded(
                        child: Align(
                          alignment: Alignment.bottomCenter,
                          child: Container(
                            width: 26,
                            height: 104,
                            decoration: BoxDecoration(
                              color: const Color(0xFFEBF1ED),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            alignment: Alignment.bottomCenter,
                            child: FractionallySizedBox(
                              heightFactor: rate / 100.0,
                              child: Container(
                                decoration: const BoxDecoration(
                                  color: GrowzaColors.forestDark,
                                  borderRadius: BorderRadius.vertical(top: Radius.circular(10)),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(label, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600)),
                    ],
                  ),
                );
              }).toList(),
            ),
          ),
        ],
      ),
    );
  }
}
