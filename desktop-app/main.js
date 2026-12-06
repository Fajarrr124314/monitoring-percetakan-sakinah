const { app, BrowserWindow, ipcMain, Menu, shell, dialog } = require('electron');
const { execFile } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');

const DEFAULT_URL = process.env.SAKINAH_APP_URL || 'https://monitoring.percetakansakinah.com';

let mainWindow = null;

function createAppWindow(targetUrl = DEFAULT_URL) {
    const win = new BrowserWindow({
        width: 1320,
        height: 860,
        minWidth: 1024,
        minHeight: 680,
        title: 'Percetakan Sakinah — Kasir & Monitoring',
        icon: path.join(__dirname, 'icon.ico'),
        autoHideMenuBar: false,
        webPreferences: {
            preload: path.join(__dirname, 'preload.js'),
            contextIsolation: true,
            nodeIntegration: false,
        },
    });

    win.loadURL(targetUrl);

    // Tangani link target="_blank" (pratinjau RAW tetap di jendela aplikasi agar punya bridge cetak native; WA/eksternal ke browser)
    win.webContents.setWindowOpenHandler(({ url }) => {
        try {
            const targetHost = new URL(targetUrl).host;
            const openHost = new URL(url).host;
            if (openHost === targetHost) {
                return {
                    action: 'allow',
                    overrideBrowserWindowOptions: {
                        width: 1120,
                        height: 820,
                        title: 'Pratinjau Cetak — Percetakan Sakinah',
                        icon: path.join(__dirname, 'icon.ico'),
                        webPreferences: {
                            preload: path.join(__dirname, 'preload.js'),
                            contextIsolation: true,
                            nodeIntegration: false,
                        },
                    },
                };
            }
        } catch (_) {
            // abaikan URL tidak valid
        }
        shell.openExternal(url);
        return { action: 'deny' };
    });

    return win;
}

function buildMenu() {
    const template = [
        {
            label: 'Aplikasi',
            submenu: [
                {
                    label: 'Muat Ulang (F5)',
                    accelerator: 'F5',
                    click: () => BrowserWindow.getFocusedWindow()?.reload(),
                },
                {
                    label: 'Buka Server Online (Hostinger)',
                    click: () => mainWindow?.loadURL('https://monitoring.percetakansakinah.com'),
                },
                {
                    label: 'Buka Server Lokal (Laragon)',
                    click: () => mainWindow?.loadURL('http://percetakan-sakinah.test'),
                },
                { type: 'separator' },
                {
                    label: 'Cek Printer Terpasang',
                    click: async () => {
                        const printers = await mainWindow?.webContents.getPrintersAsync() || [];
                        const names = printers.map(p => `- ${p.name}${p.isDefault ? ' (Default)' : ''}`).join('\n') || '(Tidak ada printer)';
                        dialog.showMessageBox(mainWindow, {
                            type: 'info',
                            title: 'Daftar Printer Windows',
                            message: 'Printer yang terdeteksi oleh aplikasi desktop:',
                            detail: names,
                        });
                    },
                },
                { type: 'separator' },
                { role: 'quit', label: 'Keluar' },
            ],
        },
    ];
    Menu.setApplicationMenu(Menu.buildFromTemplate(template));
}

ipcMain.handle('sakinah:list-printers', async () => {
    const printers = await mainWindow?.webContents.getPrintersAsync() || [];
    return printers.map(p => p.name);
});

ipcMain.handle('sakinah:print-raw', async (_event, payload) => {
    const printer = String(payload?.printer || 'EPSON LX-310').trim();
    const base64 = String(payload?.base64 || '');
    if (!base64) {
        return { ok: false, message: 'Data ESC/P kosong.' };
    }

    const tmpFile = path.join(os.tmpdir(), `sakinah-raw-${Date.now()}-${Math.random().toString(36).slice(2)}.prn`);
    const psScript = path.join(__dirname, 'raw-print.ps1');

    try {
        fs.writeFileSync(tmpFile, Buffer.from(base64, 'base64'));
        const resolvedPrinter = await new Promise((resolve, reject) => {
            execFile(
                'powershell.exe',
                ['-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', psScript, '-PrinterName', printer, '-FilePath', tmpFile],
                { windowsHide: true, timeout: 15000 },
                (err, stdout, stderr) => {
                    if (err) {
                        reject(new Error((stderr || stdout || err.message || 'Gagal menjalankan spooler RAW').trim()));
                        return;
                    }
                    resolve((stdout || printer).trim());
                }
            );
        });

        return { ok: true, printer: resolvedPrinter, message: `Berhasil dikirim ke ${resolvedPrinter}` };
    } catch (err) {
        return { ok: false, message: err?.message || String(err) };
    } finally {
        try {
            if (fs.existsSync(tmpFile)) fs.unlinkSync(tmpFile);
        } catch (_) {
            // abaikan
        }
    }
});

app.whenReady().then(() => {
    buildMenu();
    mainWindow = createAppWindow(DEFAULT_URL);

    app.on('activate', () => {
        if (BrowserWindow.getAllWindows().length === 0) {
            mainWindow = createAppWindow(DEFAULT_URL);
        }
    });
});

app.on('window-all-closed', () => {
    if (process.platform !== 'darwin') {
        app.quit();
    }
});
