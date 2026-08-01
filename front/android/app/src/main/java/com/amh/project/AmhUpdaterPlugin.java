package com.amh.project;

import android.content.Intent;
import android.net.Uri;
import androidx.core.content.FileProvider;
import com.getcapacitor.JSObject;
import com.getcapacitor.Plugin;
import com.getcapacitor.PluginCall;
import com.getcapacitor.PluginMethod;
import com.getcapacitor.annotation.CapacitorPlugin;

import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;

@CapacitorPlugin(name = "AmhUpdater")
public class AmhUpdaterPlugin extends Plugin {

    private static final String APK_FILE = "amh-update.apk";

    @PluginMethod
    public void downloadAndInstall(final PluginCall call) {
        String url = call.getString("url");
        if (url == null || url.trim().isEmpty()) {
            call.reject("URL de téléchargement manquante");
            return;
        }

        call.setKeepAlive(true);
        notifyStatus("downloading", 0, null);

        new Thread(() -> {
            HttpURLConnection conn = null;
            try {
                conn = (HttpURLConnection) new URL(url).openConnection();
                conn.setConnectTimeout(15000);
                conn.setReadTimeout(30000);
                conn.connect();

                int code = conn.getResponseCode();
                if (code < 200 || code >= 300) {
                    notifyStatus("error", 0, "Erreur HTTP " + code);
                    call.reject("Erreur HTTP " + code);
                    return;
                }

                long total = conn.getContentLengthLong();
                File apk = new File(getContext().getCacheDir(), APK_FILE);

                try (InputStream in = conn.getInputStream();
                     FileOutputStream out = new FileOutputStream(apk)) {
                    byte[] buffer = new byte[8192];
                    long downloaded = 0;
                    int read;
                    while ((read = in.read(buffer)) != -1) {
                        out.write(buffer, 0, read);
                        downloaded += read;
                        if (total > 0) {
                            int pct = (int) Math.min(100, Math.round(downloaded * 100.0 / total));
                            notifyStatus("downloading", pct, null);
                        }
                    }
                    out.flush();
                }

                if (apk.length() == 0) {
                    notifyStatus("error", 0, "Fichier téléchargé vide");
                    call.reject("Fichier téléchargé vide");
                    return;
                }

                notifyStatus("installing", 100, null);
                boolean opened = openInstaller(apk);
                if (opened) {
                    call.resolve();
                } else {
                    notifyStatus("error", 100, "Impossible d'ouvrir l'installeur");
                    call.reject("Impossible d'ouvrir l'installeur");
                }
            } catch (IOException e) {
                notifyStatus("error", 0, e.getMessage());
                call.reject("Erreur de téléchargement : " + e.getMessage());
            } catch (Exception e) {
                notifyStatus("error", 0, e.getMessage());
                call.reject("Erreur : " + e.getMessage());
            } finally {
                if (conn != null) {
                    conn.disconnect();
                }
            }
        }).start();
    }

    private boolean openInstaller(File apk) {
        try {
            Uri uri = FileProvider.getUriForFile(
                getContext(),
                getContext().getPackageName() + ".fileprovider",
                apk
            );
            Intent intent = new Intent(Intent.ACTION_VIEW);
            intent.setDataAndType(uri, "application/vnd.android.package-archive");
            intent.addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION);
            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
            getContext().startActivity(intent);
            return true;
        } catch (Exception e) {
            return false;
        }
    }

    private void notifyStatus(String status, int progress, String error) {
        JSObject data = new JSObject();
        data.put("status", status);
        data.put("progress", progress);
        if (error != null) {
            data.put("error", error);
        }
        notifyListeners("amhUpdateProgress", data, true);
    }
}
