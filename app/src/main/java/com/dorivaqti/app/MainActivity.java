package com.dorivaqti.app;

import android.Manifest;
import android.annotation.SuppressLint;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.graphics.Bitmap;
import android.net.Uri;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.view.View;
import android.webkit.PermissionRequest;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import androidx.activity.OnBackPressedCallback;
import androidx.annotation.NonNull;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;
import java.net.HttpURLConnection;
import java.net.URL;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public class MainActivity extends AppCompatActivity {
    private static final String SITE_URL = "https://dori-907b.onrender.com/";
    private static final String HEALTH_URL = "https://dori-907b.onrender.com/api.php?route=health";
    private static final int REQ_AUDIO = 101;
    private static final int MAX_WAKE_ATTEMPTS = 24;

    private WebView webView;
    private SwipeRefreshLayout swipeRefresh;
    private LinearLayout splashOverlay;
    private ProgressBar progressBar;
    private TextView statusText;
    private Button retryButton;
    private PermissionRequest pendingWebPermission;
    private boolean pageLoaded = false;

    private final Handler mainHandler = new Handler(Looper.getMainLooper());
    private final ExecutorService executor = Executors.newSingleThreadExecutor();

    @SuppressLint("SetJavaScriptEnabled")
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);

        webView = findViewById(R.id.webView);
        swipeRefresh = findViewById(R.id.swipeRefresh);
        splashOverlay = findViewById(R.id.splashOverlay);
        progressBar = findViewById(R.id.progressBar);
        statusText = findViewById(R.id.statusText);
        retryButton = findViewById(R.id.retryButton);

        WebSettings s = webView.getSettings();
        s.setJavaScriptEnabled(true);
        s.setDomStorageEnabled(true);
        s.setDatabaseEnabled(true);
        s.setMediaPlaybackRequiresUserGesture(false);
        s.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        s.setCacheMode(WebSettings.LOAD_DEFAULT);
        s.setUseWideViewPort(true);
        s.setLoadWithOverviewMode(true);
        s.setBuiltInZoomControls(false);

        swipeRefresh.setColorSchemeColors(0xFF102D2A, 0xFF89C9A3);
        swipeRefresh.setOnRefreshListener(() -> {
            if (pageLoaded) {
                webView.reload();
            } else {
                wakeServerAndLoad(0);
            }
        });

        webView.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                Uri uri = request.getUrl();
                String host = uri.getHost() != null ? uri.getHost() : "";
                String scheme = uri.getScheme() != null ? uri.getScheme() : "";
                if ("dori-907b.onrender.com".equalsIgnoreCase(host) && "https".equalsIgnoreCase(scheme)) {
                    return false;
                }
                try {
                    startActivity(new Intent(Intent.ACTION_VIEW, uri));
                } catch (Exception ignored) {}
                return true;
            }

            @Override
            public void onPageStarted(WebView view, String url, Bitmap favicon) {
                super.onPageStarted(view, url, favicon);
            }

            @Override
            public void onPageFinished(WebView view, String url) {
                super.onPageFinished(view, url);
                swipeRefresh.setRefreshing(false);
                if (!pageLoaded) {
                    pageLoaded = true;
                    swipeRefresh.setVisibility(View.VISIBLE);
                    splashOverlay.animate().alpha(0f).setDuration(260).withEndAction(() -> {
                        splashOverlay.setVisibility(View.GONE);
                        splashOverlay.setAlpha(1f);
                    }).start();
                }
            }

            @Override
            public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                if (request.isForMainFrame()) {
                    pageLoaded = false;
                    swipeRefresh.setRefreshing(false);
                    swipeRefresh.setVisibility(View.INVISIBLE);
                    showError("Internet yoki server bilan aloqa uzildi.");
                }
            }
        });

        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onPermissionRequest(final PermissionRequest request) {
                mainHandler.post(() -> {
                    boolean wantsAudio = false;
                    for (String r : request.getResources()) {
                        if (PermissionRequest.RESOURCE_AUDIO_CAPTURE.equals(r)) {
                            wantsAudio = true;
                            break;
                        }
                    }
                    if (!wantsAudio) {
                        request.deny();
                        return;
                    }
                    if (ContextCompat.checkSelfPermission(MainActivity.this, Manifest.permission.RECORD_AUDIO) == PackageManager.PERMISSION_GRANTED) {
                        request.grant(request.getResources());
                    } else {
                        pendingWebPermission = request;
                        ActivityCompat.requestPermissions(MainActivity.this, new String[]{Manifest.permission.RECORD_AUDIO}, REQ_AUDIO);
                    }
                });
            }
        });

        retryButton.setOnClickListener(v -> {
            retryButton.setVisibility(View.GONE);
            progressBar.setVisibility(View.VISIBLE);
            statusText.setText("Ilova yuklanmoqda…");
            wakeServerAndLoad(0);
        });

        getOnBackPressedDispatcher().addCallback(this, new OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                if (webView.canGoBack()) {
                    webView.goBack();
                } else {
                    finish();
                }
            }
        });

        wakeServerAndLoad(0);
    }

    private void wakeServerAndLoad(int attempt) {
        executor.execute(() -> {
            boolean ok = false;
            try {
                URL url = new URL(HEALTH_URL + "&_t=" + System.currentTimeMillis());
                HttpURLConnection conn = (HttpURLConnection) url.openConnection();
                conn.setRequestMethod("GET");
                conn.setConnectTimeout(7000);
                conn.setReadTimeout(7000);
                conn.setUseCaches(false);
                int code = conn.getResponseCode();
                conn.disconnect();
                ok = (code >= 200 && code < 300);
            } catch (Exception ignored) {}

            final boolean ready = ok;
            final int next = attempt + 1;
            mainHandler.post(() -> {
                if (ready) {
                    statusText.setText("Ochilmoqda…");
                    webView.loadUrl(SITE_URL);
                } else if (next >= MAX_WAKE_ATTEMPTS) {
                    showError("Server javob bermadi. Internetni tekshirib qayta urinib ko‘ring.");
                } else {
                    if (next == 2) {
                        statusText.setText("Server uyg‘onmoqda, biroz kuting…");
                    } else if (next >= 5) {
                        statusText.setText("Deyarli tayyor (" + next + ")…");
                    }
                    mainHandler.postDelayed(() -> wakeServerAndLoad(next), 2200);
                }
            });
        });
    }

    private void showError(String msg) {
        splashOverlay.setVisibility(View.VISIBLE);
        splashOverlay.setAlpha(1f);
        progressBar.setVisibility(View.GONE);
        statusText.setText(msg);
        retryButton.setVisibility(View.VISIBLE);
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, @NonNull String[] permissions, @NonNull int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
        if (requestCode == REQ_AUDIO && pendingWebPermission != null) {
            if (grantResults.length > 0 && grantResults[0] == PackageManager.PERMISSION_GRANTED) {
                pendingWebPermission.grant(pendingWebPermission.getResources());
            } else {
                pendingWebPermission.deny();
            }
            pendingWebPermission = null;
        }
    }

    @Override
    protected void onDestroy() {
        executor.shutdownNow();
        if (webView != null) {
            webView.destroy();
        }
        super.onDestroy();
    }
}