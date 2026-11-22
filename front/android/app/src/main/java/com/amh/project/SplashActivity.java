package com.amh.project;

import android.content.Intent;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import androidx.appcompat.app.AppCompatActivity;

/**
 * Splash natif affiché avant MainActivity.
 *
 * Le plugin @capacitor/splash-screen dépend du pont JS et du cycle de vie de
 * BridgeActivity : sur Android 12+ le splash système peut disparaître avant
 * que le JS ne s'exécute. Cette activité garantit l'ordre attendu :
 * splash AMH -> application (page de connexion).
 */
public class SplashActivity extends AppCompatActivity {

    private static final long SPLASH_DURATION_MS = 2500L;

    private final Handler handler = new Handler(Looper.getMainLooper());
    private final Runnable startMain = () -> {
        if (isFinishing() || isDestroyed()) {
            return;
        }
        Intent intent = new Intent(SplashActivity.this, MainActivity.class);
        intent.addFlags(Intent.FLAG_ACTIVITY_NO_ANIMATION);
        startActivity(intent);
        overridePendingTransition(0, 0);
        finish();
        overridePendingTransition(0, 0);
    };

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.launch_screen);
        handler.postDelayed(startMain, SPLASH_DURATION_MS);
    }

    @Override
    protected void onDestroy() {
        handler.removeCallbacks(startMain);
        super.onDestroy();
    }
}
