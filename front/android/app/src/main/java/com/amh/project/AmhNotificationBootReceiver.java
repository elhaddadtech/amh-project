package com.amh.project;

import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;

/** Re programme le polling natif après un redémarrage du téléphone. */
public class AmhNotificationBootReceiver extends BroadcastReceiver {
    @Override
    public void onReceive(Context context, Intent intent) {
        if (intent != null && Intent.ACTION_BOOT_COMPLETED.equals(intent.getAction())) {
            AmhNotificationReceiver.schedule(context);
        }
    }
}
