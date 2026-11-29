package com.amh.project;

import android.app.AlarmManager;
import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.net.Uri;
import android.os.Build;
import android.os.SystemClock;
import android.provider.Settings;

import androidx.core.app.NotificationCompat;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.HashSet;
import java.util.Set;

/**
 * Poll natif : interroge l'API même quand le WebView est en pause et affiche
 * une notification système avec le son AMH embarqué.
 */
public class AmhNotificationReceiver extends BroadcastReceiver {

    public static final String CHANNEL_ID = "amh_notifications";
    private static final long POLL_INTERVAL_MS = 60_000L;
    private static final int MAX_POSTED_IDS = 200;

    @Override
    public void onReceive(Context context, Intent intent) {
        final PendingResult pendingResult = goAsync();
        new Thread(() -> {
            try {
                poll(context);
            } catch (Exception ignored) {
                // Une indisponibilité réseau ne doit jamais faire planter le téléphone.
            } finally {
                pendingResult.finish();
            }
        }, "amh-notification-poll").start();
    }

    public static void schedule(Context context) {
        SharedPreferences prefs = context.getSharedPreferences(AmhNotificationPlugin.PREFS, Context.MODE_PRIVATE);
        String token = prefs.getString(AmhNotificationPlugin.KEY_TOKEN, null);
        if (token == null || token.trim().isEmpty()) {
            return;
        }
        AlarmManager alarm = (AlarmManager) context.getSystemService(Context.ALARM_SERVICE);
        if (alarm == null) {
            return;
        }
        alarm.setInexactRepeating(
                AlarmManager.ELAPSED_REALTIME_WAKEUP,
                SystemClock.elapsedRealtime() + 8_000L,
                POLL_INTERVAL_MS,
                schedulePendingIntent(context)
        );
    }

    static PendingIntent schedulePendingIntent(Context context) {
        Intent intent = new Intent(context, AmhNotificationReceiver.class);
        int flags = PendingIntent.FLAG_UPDATE_CURRENT;
        if (Build.VERSION.SDK_INT >= 23) {
            flags |= PendingIntent.FLAG_IMMUTABLE;
        }
        return PendingIntent.getBroadcast(context, 1001, intent, flags);
    }

    public static void createChannel(Context context, boolean amhSound) {
        if (Build.VERSION.SDK_INT < 26) {
            return;
        }
        NotificationManager manager =
                (NotificationManager) context.getSystemService(Context.NOTIFICATION_SERVICE);
        if (manager == null) {
            return;
        }

        NotificationChannel channel = new NotificationChannel(
                CHANNEL_ID,
                "Notifications AMH",
                NotificationManager.IMPORTANCE_HIGH
        );
        channel.setDescription("Nouvelles demandes et affectations");
        channel.enableVibration(true);
        channel.setLockscreenVisibility(Notification.VISIBILITY_PUBLIC);

        if (amhSound) {
            Uri sound = Uri.parse("android.resource://" + context.getPackageName() + "/" + R.raw.notification);
            channel.setSound(sound, notificationAudioAttributes());
        } else {
            channel.setSound(Settings.System.DEFAULT_NOTIFICATION_URI, notificationAudioAttributes());
        }
        manager.createNotificationChannel(channel);
    }

    private static android.media.AudioAttributes notificationAudioAttributes() {
        return new android.media.AudioAttributes.Builder()
                .setUsage(android.media.AudioAttributes.USAGE_NOTIFICATION)
                .setContentType(android.media.AudioAttributes.CONTENT_TYPE_SONIFICATION)
                .build();
    }

    private void poll(Context context) {
        SharedPreferences prefs = context.getSharedPreferences(AmhNotificationPlugin.PREFS, Context.MODE_PRIVATE);
        String apiUrl = prefs.getString(AmhNotificationPlugin.KEY_API_URL, null);
        String token = prefs.getString(AmhNotificationPlugin.KEY_TOKEN, null);
        if (apiUrl == null || apiUrl.trim().isEmpty() || token == null || token.trim().isEmpty()) {
            return;
        }

        String url = apiUrl.endsWith("/")
                ? apiUrl + "notifications/background"
                : apiUrl + "/notifications/background";

        HttpURLConnection connection = null;
        try {
            connection = (HttpURLConnection) new URL(url).openConnection();
            connection.setRequestMethod("GET");
            connection.setConnectTimeout(8000);
            connection.setReadTimeout(8000);
            connection.setRequestProperty("Accept", "application/json");
            connection.setRequestProperty("Authorization", "Bearer " + token.trim());
            connection.setRequestProperty("X-Device-UUID",
                    prefs.getString(AmhNotificationPlugin.KEY_DEVICE_UUID, ""));
            connection.setRequestProperty("X-Device-Name",
                    prefs.getString(AmhNotificationPlugin.KEY_DEVICE_NAME, "Appareil Android"));
            connection.setRequestProperty("X-Device-Platform",
                    prefs.getString(AmhNotificationPlugin.KEY_DEVICE_PLATFORM, "android"));

            int code = connection.getResponseCode();
            if (code < 200 || code >= 300) {
                return;
            }

            String body = readBody(connection.getInputStream());
            JSONObject root = new JSONObject(body);
            JSONArray items = root.optJSONArray("notifications");
            if (items == null || items.length() == 0) {
                return;
            }

            boolean soundEnabled = prefs.getBoolean(AmhNotificationPlugin.KEY_SOUND_ENABLED, true)
                    && root.optBoolean("sounds_enabled", true);
            if (Build.VERSION.SDK_INT >= 26) {
                createChannel(context, soundEnabled);
            }

            Set<String> posted = new HashSet<>(
                    prefs.getStringSet(AmhNotificationPlugin.KEY_POSTED, new HashSet<>())
            );
            boolean changed = false;

            for (int i = 0; i < items.length(); i++) {
                JSONObject item = items.optJSONObject(i);
                if (item == null) {
                    continue;
                }
                String id = String.valueOf(item.optInt("id", 0));
                if ("0".equals(id) || posted.contains(id)) {
                    continue;
                }
                posted.add(id);
                changed = true;

                // Quand le WebView est au premier plan, le polling JS affiche déjà
                // le toast : on évite la double notification.
                if (!AmhNotificationPlugin.isForeground()) {
                    postNotification(context, item, soundEnabled);
                }
            }

            if (changed) {
                while (posted.size() > MAX_POSTED_IDS) {
                    posted.remove(posted.iterator().next());
                }
                prefs.edit().putStringSet(AmhNotificationPlugin.KEY_POSTED, posted).apply();
            }
        } catch (Exception ignored) {
            // Réseau indisponible, token expiré ou payload inattendu : on réessaiera.
        } finally {
            if (connection != null) {
                connection.disconnect();
            }
        }
    }

    private void postNotification(Context context, JSONObject item, boolean soundEnabled) {
        int notificationId = (int) (System.currentTimeMillis() % Integer.MAX_VALUE);
        String type = item.optString("type", "");
        String message = item.optString("message", "Nouvelle notification AMH");
        int demandeId = item.optInt("demande_id", 0);

        Intent open = new Intent(context, MainActivity.class);
        open.setAction("amh.notification.open");
        open.putExtra("demande_id", demandeId);
        open.setFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP | Intent.FLAG_ACTIVITY_CLEAR_TOP);
        int flags = PendingIntent.FLAG_UPDATE_CURRENT;
        if (Build.VERSION.SDK_INT >= 23) {
            flags |= PendingIntent.FLAG_IMMUTABLE;
        }
        PendingIntent contentIntent = PendingIntent.getActivity(context, notificationId, open, flags);

        NotificationCompat.Builder builder;
        if (Build.VERSION.SDK_INT >= 26) {
            builder = new NotificationCompat.Builder(context, CHANNEL_ID);
        } else {
            builder = new NotificationCompat.Builder(context);
        }
        builder
                .setSmallIcon(R.mipmap.ic_launcher)
                .setContentTitle(titleFor(type))
                .setContentText(message)
                .setStyle(new NotificationCompat.BigTextStyle().bigText(message))
                .setAutoCancel(true)
                .setPriority(NotificationCompat.PRIORITY_HIGH)
                .setCategory(NotificationCompat.CATEGORY_MESSAGE)
                .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
                .setContentIntent(contentIntent);

        if (Build.VERSION.SDK_INT < 26) {
            Uri sound = soundEnabled
                    ? Uri.parse("android.resource://" + context.getPackageName() + "/" + R.raw.notification)
                    : Settings.System.DEFAULT_NOTIFICATION_URI;
            builder.setSound(sound);
        }

        NotificationManager manager =
                (NotificationManager) context.getSystemService(Context.NOTIFICATION_SERVICE);
        if (manager != null) {
            manager.notify(notificationId, builder.build());
        }
    }

    private String titleFor(String type) {
        switch (type) {
            case "assignment":
                return "Nouvelle demande assignée";
            case "new_demande":
                return "Nouvelle demande";
            case "submitted_to_rts":
                return "Demande à valider";
            case "validated":
                return "Demande validée";
            case "rejected":
                return "Demande rejetée";
            case "demande_completed":
                return "Demande terminée";
            case "demande_claimed":
                return "Demande prise en charge";
            case "reminder":
                return "Rappel AMH";
            default:
                return "Notification AMH";
        }
    }

    private String readBody(InputStream input) throws Exception {
        StringBuilder result = new StringBuilder();
        try (BufferedReader reader = new BufferedReader(
                new InputStreamReader(input, StandardCharsets.UTF_8))) {
            String line;
            while ((line = reader.readLine()) != null) {
                result.append(line);
            }
        }
        return result.toString();
    }
}
