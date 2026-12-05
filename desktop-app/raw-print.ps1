param(
    [Parameter(Mandatory = $true)][string]$PrinterName,
    [Parameter(Mandatory = $true)][string]$FilePath
)

$ErrorActionPreference = 'Stop'

if (-not (Test-Path -LiteralPath $FilePath)) {
    throw "File RAW tidak ditemukan: $FilePath"
}

$code = @'
using System;
using System.IO;
using System.Runtime.InteropServices;

public class SakinahRawPrinter {
    [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Unicode)]
    public class DOCINFOW {
        [MarshalAs(UnmanagedType.LPWStr)] public string pDocName;
        [MarshalAs(UnmanagedType.LPWStr)] public string pOutputFile;
        [MarshalAs(UnmanagedType.LPWStr)] public string pDataType;
    }

    [DllImport("winspool.Drv", EntryPoint = "OpenPrinterW", SetLastError = true, CharSet = CharSet.Unicode)]
    public static extern bool OpenPrinter(string szPrinter, out IntPtr hPrinter, IntPtr pd);

    [DllImport("winspool.Drv", EntryPoint = "ClosePrinter", SetLastError = true)]
    public static extern bool ClosePrinter(IntPtr hPrinter);

    [DllImport("winspool.Drv", EntryPoint = "StartDocPrinterW", SetLastError = true, CharSet = CharSet.Unicode)]
    public static extern bool StartDocPrinter(IntPtr hPrinter, int level, [In] DOCINFOW di);

    [DllImport("winspool.Drv", EntryPoint = "EndDocPrinter", SetLastError = true)]
    public static extern bool EndDocPrinter(IntPtr hPrinter);

    [DllImport("winspool.Drv", EntryPoint = "StartPagePrinter", SetLastError = true)]
    public static extern bool StartPagePrinter(IntPtr hPrinter);

    [DllImport("winspool.Drv", EntryPoint = "EndPagePrinter", SetLastError = true)]
    public static extern bool EndPagePrinter(IntPtr hPrinter);

    [DllImport("winspool.Drv", EntryPoint = "WritePrinter", SetLastError = true)]
    public static extern bool WritePrinter(IntPtr hPrinter, IntPtr pBytes, int dwCount, out int dwWritten);

    public static void SendFile(string printerName, string filePath) {
        byte[] bytes = File.ReadAllBytes(filePath);
        IntPtr hPrinter = IntPtr.Zero;
        if (!OpenPrinter(printerName, out hPrinter, IntPtr.Zero)) {
            throw new InvalidOperationException("Gagal membuka printer '" + printerName + "' (Win32 Error: " + Marshal.GetLastWin32Error() + ")");
        }
        try {
            DOCINFOW di = new DOCINFOW();
            di.pDocName = "Nota Percetakan Sakinah (RAW ESC/P)";
            di.pDataType = "RAW";
            if (!StartDocPrinter(hPrinter, 1, di)) {
                throw new InvalidOperationException("Gagal StartDocPrinter (Win32 Error: " + Marshal.GetLastWin32Error() + ")");
            }
            try {
                if (!StartPagePrinter(hPrinter)) {
                    throw new InvalidOperationException("Gagal StartPagePrinter");
                }
                IntPtr pUnmanagedBytes = Marshal.AllocCoTaskMem(bytes.Length);
                try {
                    Marshal.Copy(bytes, 0, pUnmanagedBytes, bytes.Length);
                    int written = 0;
                    if (!WritePrinter(hPrinter, pUnmanagedBytes, bytes.Length, out written) || written != bytes.Length) {
                        throw new InvalidOperationException("Gagal WritePrinter ke spooler (Win32 Error: " + Marshal.GetLastWin32Error() + ")");
                    }
                } finally {
                    Marshal.FreeCoTaskMem(pUnmanagedBytes);
                    EndPagePrinter(hPrinter);
                }
            } finally {
                EndDocPrinter(hPrinter);
            }
        } finally {
            ClosePrinter(hPrinter);
        }
    }
}
'@

Add-Type -TypeDefinition $code -Language CSharp

# Resolusi nama printer: cocok persis -> cocok sebagian (LX-310 / Epson)
$installed = Get-Printer | Select-Object -ExpandProperty Name
$resolved = $installed | Where-Object { $_ -ieq $PrinterName } | Select-Object -First 1
if (-not $resolved) {
    $resolved = $installed | Where-Object { $_ -like "*$PrinterName*" } | Select-Object -First 1
}
if (-not $resolved) {
    $resolved = $installed | Where-Object { $_ -match 'LX-?310|Epson' } | Select-Object -First 1
}
if (-not $resolved) {
    throw "Printer '$PrinterName' tidak ditemukan di Windows. Printer terpasang: $($installed -join ', ')"
}

[SakinahRawPrinter]::SendFile($resolved, $FilePath)
Write-Output $resolved
