package com.amh.project;

import android.content.Intent;
import android.os.Bundle;

import com.getcapacitor.BridgeActivity;

public class MainActivity extends BridgeActivity {
    @Override
    public void onCreate(Bundle savedInstanceState) {
        registerPlugin(AmhUpdaterPlugin.class);
        registerPlugin(AmhNotificationPlugin.class);
        super.onCreate(savedInstanceState);
        handleNotificationIntent(getIntent());
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        handleNotificationIntent(intent);
    }

    @Override
    public void onResume() {
        super.onResume();
        AmhNotificationPlugin.setForeground(true);
    }

    @Override
    public void onPause() {
        AmhNotificationPlugin.setForeground(false);
        super.onPause();
    }

    private void handleNotificationIntent(Intent intent) {
        if (intent == null || !"amh.notification.open".equals(intent.getAction())) {
            return;
        }
        int demandeId = intent.getIntExtra("demande_id", 0);
        AmhNotificationPlugin.emitTap(demandeId > 0 ? String.valueOf(demandeId) : null);
    }
}
