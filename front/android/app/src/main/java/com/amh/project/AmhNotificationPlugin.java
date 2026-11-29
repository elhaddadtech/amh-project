package com.amh.project;

import android.Manifest;
import android.app.AlarmManager;
import android.app.PendingIntent;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.os.Build;
import android.os.SystemClock;

import androidx.core.content.ContextCompat;

import com.getcapacitor.JSObject;
import com.getcapacitor.Plugin;
import com.getcapacitor.PluginCall;
import com.getcapacitor.PluginMethod;
import com.getcapacitor.annotation.CapacitorPlugin;

/**
 * Pont natif pour les notifications AMH en arrière-plan.
 *
 * L'application garde le token Sanctum dans ses préférences privées et un
 * AlarmManager interroge régulièrement /notifications/background. Aucune
 * dépendance Firebase n'est nécessaire : le son configuré est embarqué dans
 * res/raw/notification.mp3.
 */
@CapacitorPlugin(name = "AmhNotification")
public class AmhNotificationPlugin extends Plugin {

    public static final String PREFS = "amh_native_notifications";
    public static final String KEY_API_URL = "api_url";
    public static final String KEY_TOKEN = "token";
    public static final String KEY_DEVICE_UUID = "device_uuid";
    public static final String KEY_DEVICE_NAME = "device_name";
    public static final String KEY_DEVICE_PLATFORM = "device_platform";
    public static final String KEY_SOUND_ENABLED = "sound_enabled";
    public static final String KEY_POSTED = "posted_ids";
    public static final String KEY_PENDING_TAP = "pending_tap";

    private static final int REQUEST_POST_NOTIFICATIONS = 2001;

    private static AmhNotificationPlugin instance;
    private static volatile boolean foreground = false;

    @Override
    public void load() {
        super.load();
        instance = this;
    }

    public static void setForeground(boolean value) {
        foreground = value;
    }

    public static boolean isForeground() {
        return foreground;
    }

    @PluginMethod
    public void configure(PluginCall call) {
        String apiUrl = call.getString("apiUrl");
        String token = call.getString("token");
        if (apiUrl == null || apiUrl.trim().isEmpty() || token == null || token.trim().isEmpty()) {
            call.reject("apiUrl et token sont requis");
            return;
        }

        SharedPreferences prefs = getContext().getSharedPreferences(PREFS, Context.MODE_PRIVATE);
        prefs.edit()
                .putString(KEY_API_URL, apiUrl.trim())
                .putString(KEY_TOKEN, token.trim())
                .putString(KEY_DEVICE_UUID, valueOr(call.getString("deviceUuid"), ""))
                .putString(KEY_DEVICE_NAME, valueOr(call.getString("deviceName"), "Appareil Android"))
                .putString(KEY_DEVICE_PLATFORM, valueOr(call.getString("devicePlatform"), "android"))
                .putBoolean(KEY_SOUND_ENABLED, call.getBoolean("soundEnabled", true))
                .apply();

        requestNotificationPermissionIfNeeded();
        AmhNotificationReceiver.createChannel(getContext(), call.getBoolean("soundEnabled", true));
        AmhNotificationReceiver.schedule(getContext());

        call.resolve();
    }

    @PluginMethod
    public void stop(PluginCall call) {
        SharedPreferences prefs = getContext().getSharedPreferences(PREFS, Context.MODE_PRIVATE);
        prefs.edit()
                .remove(KEY_TOKEN)
                .remove(KEY_API_URL)
                .remove(KEY_PENDING_TAP)
                .apply();

        AlarmManager alarm = (AlarmManager) getContext().getSystemService(Context.ALARM_SERVICE);
        if (alarm != null) {
            alarm.cancel(AmhNotificationReceiver.schedulePendingIntent(getContext()));
        }
        call.resolve();
    }

    @PluginMethod
    public void consumeTap(PluginCall call) {
        JSObject data = new JSObject();
        SharedPreferences prefs = getContext().getSharedPreferences(PREFS, Context.MODE_PRIVATE);
        String pending = prefs.getString(KEY_PENDING_TAP, null);
        if (pending != null) {
            data.put("demande_id", pending);
            prefs.edit().remove(KEY_PENDING_TAP).apply();
        }
        call.resolve(data);
    }

    /** Appelé par MainActivity quand l'utilisateur touche une notification. */
    public static void emitTap(String demandeId) {
        if (demandeId == null || demandeId.trim().isEmpty()) {
            return;
        }
        if (instance != null) {
            SharedPreferences prefs = instance.getContext().getSharedPreferences(PREFS, Context.MODE_PRIVATE);
            prefs.edit().putString(KEY_PENDING_TAP, demandeId).apply();
            JSObject data = new JSObject();
            data.put("demande_id", demandeId);
            instance.notifyListeners("amhNotificationTap", data, true);
        }
    }

    private void requestNotificationPermissionIfNeeded() {
        if (Build.VERSION.SDK_INT < 33) {
            return;
        }
        if (ContextCompat.checkSelfPermission(getContext(), Manifest.permission.POST_NOTIFICATIONS)
                != PackageManager.PERMISSION_GRANTED) {
            getActivity().requestPermissions(
                    new String[]{Manifest.permission.POST_NOTIFICATIONS},
                    REQUEST_POST_NOTIFICATIONS
            );
        }
    }

    private static String valueOr(String value, String fallback) {
        return value == null || value.trim().isEmpty() ? fallback : value.trim();
    }
}
