const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('SakinahDesktop', {
    isDesktop: true,
    printRawEscp: (payload) => ipcRenderer.invoke('sakinah:print-raw', payload),
    listPrinters: () => ipcRenderer.invoke('sakinah:list-printers'),
});
