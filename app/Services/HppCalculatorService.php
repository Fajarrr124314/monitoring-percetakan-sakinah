<?php

namespace App\Services;

/**
 * Kalkulator HPP Percetakan untuk 2 mode utama:
 * 1) 'area'  : Cetak meteran / outdoor & indoor (banner, stiker meteran, albatros)
 * 2) 'sheet' : Cetak lembaran / A3+ / offset (brosur, kartu nama, poster, stiker A3+)
 */
class HppCalculatorService
{
    public static function toCm(float $val, string $unit): float
    {
        return match ($unit) {
            'm' => $val * 100.0,
            'mm' => $val / 10.0,
            default => $val,
        };
    }

    /** Hitung berapa pcs ukuran jadi yang muat di 1 lembar media (orientasi normal vs diputar 90°). */
    public static function maxPerSheet(
        float $sheetWcm,
        float $sheetHcm,
        float $itemWcm,
        float $itemHcm,
        float $bleedMm = 3.0
    ): int {
        $b = max(0.0, $bleedMm) / 10.0;
        $w = $itemWcm + $b;
        $h = $itemHcm + $b;
        if ($w <= 0 || $h <= 0 || $sheetWcm <= 0 || $sheetHcm <= 0) {
            return 1;
        }

        $normal = (int) floor($sheetWcm / $w) * (int) floor($sheetHcm / $h);
        $rotated = (int) floor($sheetWcm / $h) * (int) floor($sheetHcm / $w);

        return max(1, $normal, $rotated);
    }

    /** @return array<string, mixed> */
    public function calculateArea(array $in): array
    {
        $qty = max(1, (int) ($in['qty'] ?? 1));
        $unit = (string) ($in['dim_unit'] ?? 'cm');
        $wCm = self::toCm((float) ($in['width'] ?? 100), $unit);
        $hCm = self::toCm((float) ($in['height'] ?? 100), $unit);

        $areaPerUnitM2 = max(0.0001, ($wCm / 100.0) * ($hCm / 100.0));
        $totalAreaM2 = $areaPerUnitM2 * $qty;
        $wastePct = max(0.0, (float) ($in['waste_percent'] ?? 10));
        $billableAreaM2 = $totalAreaM2 * (1 + $wastePct / 100.0);

        $materialPerM2 = max(0.0, (float) ($in['material_cost_m2'] ?? 0));
        $inkPerM2 = max(0.0, (float) ($in['ink_cost_m2'] ?? 0));
        $finishingPerPcs = max(0.0, (float) ($in['finishing_per_pcs'] ?? 0));
        $laborMachine = max(0.0, (float) ($in['labor_machine_total'] ?? 0));
        $designFee = max(0.0, (float) ($in['design_fee'] ?? 0));
        $marginPct = min(95.0, max(0.0, (float) ($in['margin_percent'] ?? 30)));

        $materialCost = (int) round($billableAreaM2 * $materialPerM2);
        $inkCost = (int) round($totalAreaM2 * $inkPerM2);
        $finishingCost = (int) round($qty * $finishingPerPcs);
        $otherCost = (int) round($laborMachine + $designFee);

        $totalHpp = $materialCost + $inkCost + $finishingCost + $otherCost;
        $hppPerUnit = (int) round($totalHpp / $qty);
        $hppPerM2 = (int) round($totalHpp / $totalAreaM2);

        // Rumus markup / margin dari harga jual: Harga = HPP / (1 - margin%)
        $recTotal = $marginPct >= 95 ? $totalHpp : (int) round($totalHpp / (1 - $marginPct / 100.0));
        $recUnit = (int) round($recTotal / $qty);
        $recPerM2 = (int) round($recTotal / $totalAreaM2);
        $profit = $recTotal - $totalHpp;

        return [
            'mode' => 'area',
            'qty' => $qty,
            'width_cm' => round($wCm, 2),
            'height_cm' => round($hCm, 2),
            'area_per_unit_m2' => round($areaPerUnitM2, 4),
            'total_area_m2' => round($totalAreaM2, 4),
            'billable_area_m2' => round($billableAreaM2, 4),
            'breakdown' => [
                'Bahan (+Waste)' => $materialCost,
                'Tinta / Print' => $inkCost,
                'Finishing' => $finishingCost,
                'Tenaga, Mesin & Desain' => $otherCost,
            ],
            'total_hpp' => $totalHpp,
            'hpp_per_unit' => $hppPerUnit,
            'hpp_per_m2' => $hppPerM2,
            'margin_percent' => $marginPct,
            'recommended_price_total' => $recTotal,
            'recommended_price_unit' => $recUnit,
            'recommended_price_m2' => $recPerM2,
            'estimated_profit' => $profit,
        ];
    }

    /** @return array<string, mixed> */
    public function calculateSheet(array $in): array
    {
        $qty = max(1, (int) ($in['qty'] ?? 100));
        $sheetW = max(1.0, (float) ($in['sheet_width_cm'] ?? 32.0));
        $sheetH = max(1.0, (float) ($in['sheet_height_cm'] ?? 48.0));
        $itemW = max(0.5, (float) ($in['item_width_cm'] ?? 9.0));
        $itemH = max(0.5, (float) ($in['item_height_cm'] ?? 5.5));
        $bleedMm = max(0.0, (float) ($in['bleed_mm'] ?? 3.0));

        $fitPerSheet = isset($in['fit_per_sheet']) && (int) $in['fit_per_sheet'] > 0
            ? (int) $in['fit_per_sheet']
            : self::maxPerSheet($sheetW, $sheetH, $itemW, $itemH, $bleedMm);

        $netSheets = (int) ceil($qty / $fitPerSheet);
        $insheet = max(0, (int) ($in['insheet_sheets'] ?? 5));
        $totalSheets = $netSheets + $insheet;

        $paperCostPerSheet = max(0.0, (float) ($in['paper_cost_sheet'] ?? 1500));
        $printCostPerSheet = max(0.0, (float) ($in['print_cost_sheet'] ?? 1500));
        $sides = ((int) ($in['print_sides'] ?? 1)) === 2 ? 2 : 1;
        $setupPlateCost = max(0.0, (float) ($in['setup_plate_cost'] ?? 0));
        $finishingTotal = max(0.0, (float) ($in['finishing_total'] ?? 0));
        $marginPct = min(95.0, max(0.0, (float) ($in['margin_percent'] ?? 35)));

        $paperCost = (int) round($totalSheets * $paperCostPerSheet);
        $clickCost = (int) round($totalSheets * $printCostPerSheet * $sides);
        $otherCost = (int) round($setupPlateCost + $finishingTotal);

        $totalHpp = $paperCost + $clickCost + $otherCost;
        $hppPerUnit = (int) round($totalHpp / $qty);

        $recTotal = $marginPct >= 95 ? $totalHpp : (int) round($totalHpp / (1 - $marginPct / 100.0));
        $recUnit = (int) round($recTotal / $qty);
        $profit = $recTotal - $totalHpp;

        return [
            'mode' => 'sheet',
            'qty' => $qty,
            'fit_per_sheet' => $fitPerSheet,
            'net_sheets' => $netSheets,
            'insheet_sheets' => $insheet,
            'total_sheets' => $totalSheets,
            'breakdown' => [
                'Kertas / Media (+Insheet)' => $paperCost,
                "Cetak / Klik ({$sides} sisi)" => $clickCost,
                'Plat, Setup & Finishing' => $otherCost,
            ],
            'total_hpp' => $totalHpp,
            'hpp_per_unit' => $hppPerUnit,
            'margin_percent' => $marginPct,
            'recommended_price_total' => $recTotal,
            'recommended_price_unit' => $recUnit,
            'estimated_profit' => $profit,
        ];
    }
}
