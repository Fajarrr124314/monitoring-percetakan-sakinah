@php
    use App\Models\Employee;
    use App\Services\NotaFormatter;
    $unitLabel = Employee::PAY_UNIT_LABELS[$payroll->pay_type] ?? 'periode';
    $payTypeLabel = Employee::PAY_TYPES[$payroll->pay_type] ?? ucfirst((string) $payroll->pay_type);
    $contact = implode(' - ', array_filter([$settings->phone, $settings->email]));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Slip Gaji — {{ $employee?->name ?? 'Karyawan' }}</title>
<style>
    @page { margin: 18pt 22pt; }
    * { box-sizing: border-box; }
    body {
        font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
        font-size: 9pt;
        color: #111111;
        margin: 0;
        padding: 0;
    }
    table { width: 100%; border-collapse: collapse; }
    .kop-table td { vertical-align: middle; }
    .divider-double {
        border-bottom: 2.5pt double #111111;
        margin: 6pt 0 8pt 0;
    }
    .meta-table td { padding: 1.5pt 4pt 1.5pt 0; font-size: 8.5pt; vertical-align: top; }
    .box-table { margin-top: 8pt; }
    .box-table th {
        text-align: left;
        font-size: 8pt;
        text-transform: uppercase;
        background: #F4F0EA;
        border-top: 1pt solid #111111;
        border-bottom: 1pt solid #111111;
        padding: 4pt 6pt;
    }
    .box-table td {
        padding: 3.5pt 6pt;
        border-bottom: 0.5pt solid #DDDDDD;
        font-size: 8.5pt;
    }
    .num { text-align: right; font-family: DejaVu Sans Mono, monospace; white-space: nowrap; }
    .net-box {
        margin-top: 10pt;
        border: 1.2pt solid #111111;
        background: #FAF7F2;
        padding: 7pt 10pt;
    }
    .sig-table { margin-top: 16pt; }
    .sig-table td { text-align: center; font-size: 8.5pt; width: 50%; }
</style>
</head>
<body>
    <table class="kop-table">
        <tr>
            @if (!empty($logoDataUri))
                <td style="width: 56pt; padding-right: 8pt;">
                    <img src="{{ $logoDataUri }}" alt="Logo" style="max-width: 48pt; max-height: 44pt; width: auto; height: auto;">
                </td>
            @endif
            <td>
                <div style="font-size: 12pt; font-weight: bold;">{{ $settings->business_name }}</div>
                @if ($settings->address)
                    <div style="font-size: 8pt; color: #333333;">{{ $settings->address }}</div>
                @endif
                @if ($contact !== '')
                    <div style="font-size: 8pt; color: #333333;">Tlp/Email : {{ $contact }}</div>
                @endif
            </td>
            <td style="text-align: right; width: 150pt;">
                <div style="font-size: 11pt; font-weight: bold; color: #7F1D1D;">SLIP GAJI KARYAWAN</div>
                <div style="font-size: 8pt; color: #444444;">Tgl. Bayar : {{ $payroll->paid_at?->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>
    <div class="divider-double"></div>

    <table class="meta-table">
        <tr>
            <td style="width: 16%; font-weight: bold;">Nama</td>
            <td style="width: 2%;">:</td>
            <td style="width: 34%; font-weight: bold;">{{ $employee?->name ?? '-' }}</td>
            <td style="width: 16%; font-weight: bold;">Periode</td>
            <td style="width: 2%;">:</td>
            <td style="width: 30%;">{{ $payroll->period_start?->format('d/m/Y') }} s/d {{ $payroll->period_end?->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Jabatan</td>
            <td>:</td>
            <td>{{ $employee?->position ?: '-' }}</td>
            <td style="font-weight: bold;">Sistem Gaji</td>
            <td>:</td>
            <td>{{ $payTypeLabel }} ({{ $payroll->units }} {{ $unitLabel }})</td>
        </tr>
        @if ($employee?->phone)
            <tr>
                <td style="font-weight: bold;">No. HP / WA</td>
                <td>:</td>
                <td>{{ $employee->phone }}</td>
                <td style="font-weight: bold;">Sisa Kasbon</td>
                <td>:</td>
                <td style="font-weight: bold; color: {{ $remainingAdvance > 0 ? '#B91C1C' : '#111111' }};">{{ NotaFormatter::rupiah($remainingAdvance) }}</td>
            </tr>
        @endif
    </table>

    <table class="box-table">
        <thead>
            <tr>
                <th style="width: 50%;">Rincian Penerimaan</th>
                <th style="width: 50%;">Rincian Potongan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="padding: 0; vertical-align: top; border-right: 0.5pt solid #DDDDDD;">
                    <table>
                        <tr>
                            <td>Gaji Pokok ({{ $payroll->units }} {{ $unitLabel }})</td>
                            <td class="num">{{ NotaFormatter::rupiah($payroll->base_amount) }}</td>
                        </tr>
                        <tr>
                            <td>Tunjangan / Makan</td>
                            <td class="num">{{ NotaFormatter::rupiah($payroll->allowance_amount) }}</td>
                        </tr>
                        <tr>
                            <td>Lembur / Bonus</td>
                            <td class="num">{{ NotaFormatter::rupiah($payroll->bonus_amount) }}</td>
                        </tr>
                        <tr style="font-weight: bold; background: #FAF7F2;">
                            <td style="border-bottom: none;">Total Gaji Kotor</td>
                            <td class="num" style="border-bottom: none;">{{ NotaFormatter::rupiah($payroll->gross_amount) }}</td>
                        </tr>
                    </table>
                </td>
                <td style="padding: 0; vertical-align: top;">
                    <table>
                        <tr>
                            <td>Potongan Kasbon</td>
                            <td class="num" style="color: #B91C1C;">{{ $payroll->advance_deduction > 0 ? '- '.NotaFormatter::rupiah($payroll->advance_deduction) : 'Rp 0' }}</td>
                        </tr>
                        <tr>
                            <td>Potongan Lain-lain</td>
                            <td class="num" style="color: #B91C1C;">{{ $payroll->other_deduction > 0 ? '- '.NotaFormatter::rupiah($payroll->other_deduction) : 'Rp 0' }}</td>
                        </tr>
                        <tr>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                        </tr>
                        <tr style="font-weight: bold; background: #FAF7F2;">
                            <td style="border-bottom: none;">Total Potongan</td>
                            <td class="num" style="border-bottom: none; color: #B91C1C;">{{ NotaFormatter::rupiah($payroll->advance_deduction + $payroll->other_deduction) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="net-box">
        <table>
            <tr>
                <td style="font-size: 9.5pt; font-weight: bold;">TOTAL GAJI DITERIMA BERSIH</td>
                <td class="num" style="font-size: 12pt; font-weight: bold; color: #047857;">{{ NotaFormatter::rupiah($payroll->net_amount) }}</td>
            </tr>
            <tr>
                <td colspan="2" style="padding-top: 2pt; font-size: 7.5pt; color: #444444; font-style: italic;">
                    Terbilang: {{ NotaFormatter::terbilang($payroll->net_amount) }}
                </td>
            </tr>
        </table>
    </div>

    @if ($payroll->note)
        <div style="margin-top: 6pt; font-size: 8pt; color: #444444;">
            <strong>Catatan:</strong> {{ $payroll->note }}
        </div>
    @endif

    <table class="sig-table">
        <tr>
            <td>
                <div style="font-weight: bold;">Diserahkan Oleh,</div>
                <div style="height: 30pt;"></div>
                <div style="font-weight: bold;">( {{ $payroll->actor_name ?: 'Owner / Admin' }} )</div>
            </td>
            <td>
                <div style="font-weight: bold;">Diterima Oleh,</div>
                <div style="height: 30pt;"></div>
                <div style="font-weight: bold;">( {{ $employee?->name ?? 'Karyawan' }} )</div>
            </td>
        </tr>
    </table>
</body>
</html>
