import 'package:flutter/material.dart';
import '../theme/growza_theme.dart';

class TickProgressCard extends StatelessWidget {
  const TickProgressCard({
    super.key,
    required this.takenToday,
    required this.totalToday,
    required this.onActionTap,
  });

  final int takenToday;
  final int totalToday;
  final VoidCallback onActionTap;

  @override
  Widget build(BuildContext context) {
    final pct = totalToday > 0 ? (takenToday / totalToday).clamp(0.0, 1.0) : 1.0;
    const totalTicks = 38;
    final filledTicks = (pct * totalTicks).round();

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(24),
        border: Border.all(color: GrowzaColors.cardBorder),
        boxShadow: [
          BoxShadow(
            color: GrowzaColors.forestDark.withValues(alpha: 0.05),
            blurRadius: 24,
            offset: const Offset(0, 10),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 42,
                height: 42,
                decoration: BoxDecoration(
                  color: GrowzaColors.mintPale,
                  borderRadius: BorderRadius.circular(14),
                ),
                child: const Icon(Icons.medication_rounded, color: GrowzaColors.forestDark),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Kunlik dori rejasi',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: GrowzaColors.ink900),
                    ),
                    Text(
                      'Har bir eslatmani o‘z vaqtida tasdiqlang',
                      style: TextStyle(fontSize: 12, color: GrowzaColors.ink600),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: onActionTap,
              style: ElevatedButton.styleFrom(
                backgroundColor: GrowzaColors.mintSoft,
                foregroundColor: GrowzaColors.forestDark,
                elevation: 0,
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
              ),
              child: const Text('Yangi dori qo‘shish', style: TextStyle(fontWeight: FontWeight.w700)),
            ),
          ),
          const SizedBox(height: 16),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: List.generate(totalTicks, (idx) {
              final isFilled = idx < filledTicks;
              final isMarker = idx == filledTicks.clamp(0, totalTicks - 1);
              return Container(
                width: 3,
                height: isMarker ? 26 : 16,
                decoration: BoxDecoration(
                  color: isFilled ? GrowzaColors.forestDark : GrowzaColors.tickEmpty,
                  borderRadius: BorderRadius.circular(99),
                ),
              );
            }),
          ),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text('$takenToday ichildi', style: const TextStyle(fontSize: 12, color: GrowzaColors.ink600)),
              Text('$totalToday reja', style: const TextStyle(fontSize: 12, color: GrowzaColors.ink600)),
            ],
          ),
        ],
      ),
    );
  }
}
