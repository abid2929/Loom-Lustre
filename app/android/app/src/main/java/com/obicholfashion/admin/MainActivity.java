package com.obicholfashion.admin;

import android.annotation.SuppressLint;
import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.graphics.Bitmap;
import android.graphics.Color;
import android.net.ConnectivityManager;
import android.net.NetworkInfo;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.view.View;
import android.view.ViewGroup;
import android.view.WindowInsets;
import android.webkit.CookieManager;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.FrameLayout;
import android.widget.LinearLayout;
import android.widget.ProgressBar;

/**
 * OFH Admin: opens the Obichol Fashion House admin panel (same login, same orders and products)
 * in a fast full-screen view. Photo upload, file downloads, phone, WhatsApp and courier
 * links work. Design & development: Abid Islam, Boostnix Media.
 */
public class MainActivity extends Activity {
    private static final int BRAND = Color.parseColor("#111111");
    private static final int PAPER = Color.parseColor("#FFFFFF");
    private WebView web;
    private ProgressBar bar;
    private View statusPad, navPad;
    private String home, host;
    private boolean shown = false, offlineShown = false;
    private static final int PICK = 41;
    private android.webkit.ValueCallback<Uri[]> fileCb;

    @SuppressLint("SetJavaScriptEnabled")
    @Override
    protected void onCreate(Bundle saved) {
        super.onCreate(saved);
        home = getString(R.string.home_url);
        host = Uri.parse(home).getHost();

        LinearLayout root = new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setBackgroundColor(PAPER);
        statusPad = new View(this);
        statusPad.setBackgroundColor(BRAND);
        root.addView(statusPad, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0));

        FrameLayout box = new FrameLayout(this);
        web = new WebView(this);
        web.setBackgroundColor(PAPER);
        web.setVisibility(View.INVISIBLE);          // splash stays until the first page is ready
        box.addView(web, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
        bar = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
        bar.setIndeterminate(false);
        bar.setMax(100);
        if (Build.VERSION.SDK_INT >= 21) bar.setProgressTintList(android.content.res.ColorStateList.valueOf(BRAND));
        FrameLayout.LayoutParams bp = new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(3));
        box.addView(bar, bp);
        root.addView(box, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0, 1f));

        navPad = new View(this);
        navPad.setBackgroundColor(PAPER);
        root.addView(navPad, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0));
        setContentView(root);

        // keep the shop clear of the status bar and the phone's own buttons (Android 15 draws edge to edge)
        root.setOnApplyWindowInsetsListener((v, in) -> {
            int top, bottom;
            if (Build.VERSION.SDK_INT >= 30) {
                android.graphics.Insets s = in.getInsets(WindowInsets.Type.systemBars() | WindowInsets.Type.displayCutout());
                android.graphics.Insets ime = in.getInsets(WindowInsets.Type.ime());
                top = s.top; bottom = Math.max(s.bottom, ime.bottom);
            } else {
                top = in.getSystemWindowInsetTop(); bottom = in.getSystemWindowInsetBottom();
            }
            statusPad.getLayoutParams().height = top; statusPad.requestLayout();
            navPad.getLayoutParams().height = bottom; navPad.requestLayout();
            return in;
        });
        if (Build.VERSION.SDK_INT >= 27) {
            getWindow().getDecorView().setSystemUiVisibility(View.SYSTEM_UI_FLAG_LIGHT_NAVIGATION_BAR);
        }

        WebSettings s = web.getSettings();
        s.setJavaScriptEnabled(true);
        s.setDomStorageEnabled(true);             // bag, wishlist and the ৳/$ choice are kept on the phone
        s.setDatabaseEnabled(true);
        s.setCacheMode(WebSettings.LOAD_DEFAULT);  // photos and files are reused from the phone's cache
        s.setLoadWithOverviewMode(true);
        s.setUseWideViewPort(true);
        s.setSupportZoom(true);
        s.setBuiltInZoomControls(true);
        s.setDisplayZoomControls(false);
        s.setAllowFileAccess(true);
        s.setMediaPlaybackRequiresUserGesture(true);
        s.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        s.setUserAgentString(s.getUserAgentString() + " OFHAdminApp/1.0");
        CookieManager cm = CookieManager.getInstance();
        cm.setAcceptCookie(true);                  // the site-lock password is remembered like in the browser
        cm.setAcceptThirdPartyCookies(web, false);

        web.setWebChromeClient(new WebChromeClient() {
            @Override public boolean onShowFileChooser(WebView v, android.webkit.ValueCallback<Uri[]> cb, FileChooserParams params) {
                if (fileCb != null) fileCb.onReceiveValue(null);
                fileCb = cb;
                try {
                    Intent pick = params.createIntent();
                    pick.addCategory(Intent.CATEGORY_OPENABLE);
                    if (params.getMode() == FileChooserParams.MODE_OPEN_MULTIPLE) pick.putExtra(Intent.EXTRA_ALLOW_MULTIPLE, true);
                    startActivityForResult(Intent.createChooser(pick, "Choose photo"), PICK);
                } catch (Exception e) {
                    fileCb = null;
                    return false;
                }
                return true;
            }
            @Override public void onProgressChanged(WebView v, int p) {
                bar.setProgress(p);
                bar.setVisibility(p < 100 ? View.VISIBLE : View.GONE);
                if (p >= 70) reveal();
            }
        });
        web.setWebViewClient(new WebViewClient() {
            @Override public boolean shouldOverrideUrlLoading(WebView v, WebResourceRequest r) {
                return handle(r.getUrl());
            }
            @SuppressWarnings("deprecation")
            @Override public boolean shouldOverrideUrlLoading(WebView v, String url) {
                return handle(Uri.parse(url));
            }
            @Override public void onPageStarted(WebView v, String url, Bitmap f) {
                if (!url.startsWith("file:")) offlineShown = false;
            }
            @Override public void onPageFinished(WebView v, String url) {
                v.evaluateJavascript("window.print=function(){OFHApp.print();};", null);
                reveal();
                CookieManager.getInstance().flush();
            }
            @Override public void onReceivedError(WebView v, WebResourceRequest r, WebResourceError e) {
                if (r.isForMainFrame() && !online()) showOffline(r.getUrl().toString());
            }
        });

        web.setDownloadListener((url, ua, cd, mime, len) -> {
            try {
                android.app.DownloadManager.Request rq = new android.app.DownloadManager.Request(Uri.parse(url));
                String name = android.webkit.URLUtil.guessFileName(url, cd, mime);
                rq.addRequestHeader("Cookie", CookieManager.getInstance().getCookie(url));
                rq.addRequestHeader("User-Agent", ua);
                rq.setMimeType(mime);
                rq.setTitle(name);
                rq.setNotificationVisibility(android.app.DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED);
                rq.setDestinationInExternalPublicDir(android.os.Environment.DIRECTORY_DOWNLOADS, name);
                ((android.app.DownloadManager) getSystemService(DOWNLOAD_SERVICE)).enqueue(rq);
                android.widget.Toast.makeText(this, "Downloading " + name, android.widget.Toast.LENGTH_SHORT).show();
            } catch (Exception e) {
                try { startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse(url))); } catch (Exception ignored) { }
            }
        });
        web.addJavascriptInterface(new Object() {
            @android.webkit.JavascriptInterface public void print() {
                runOnUiThread(() -> {
                    android.print.PrintManager pm = (android.print.PrintManager) getSystemService(PRINT_SERVICE);
                    if (pm != null) pm.print("Obichol Fashion House", web.createPrintDocumentAdapter("Sanvi Shoes"), null);
                });
            }
        }, "OFHApp");

        Uri in = getIntent() != null ? getIntent().getData() : null;
        if (saved != null) web.restoreState(saved);
        else web.loadUrl(in != null && host.equalsIgnoreCase(stripWww(in.getHost())) ? in.toString() : home);
    }

    private void reveal() {
        if (shown) return;
        shown = true;
        web.setVisibility(View.VISIBLE);
        web.setAlpha(0f);
        web.animate().alpha(1f).setDuration(220).start();
    }

    private String stripWww(String h) { return h == null ? "" : h.replaceFirst("^www\\.", ""); }

    /** true = we opened it somewhere else, false = stay inside the shop */
    private boolean handle(Uri u) {
        String sc = u.getScheme() == null ? "" : u.getScheme();
        if ((sc.equals("https") || sc.equals("http")) && host.equalsIgnoreCase(stripWww(u.getHost()))) return false;
        if (sc.equals("file")) return false;
        try {
            Intent i = sc.equals("intent") ? Intent.parseUri(u.toString(), Intent.URI_INTENT_SCHEME) : new Intent(Intent.ACTION_VIEW, u);
            i.addCategory(Intent.CATEGORY_BROWSABLE);
            startActivity(i);
        } catch (ActivityNotFoundException | java.net.URISyntaxException e) {
            if (sc.equals("intent")) {
                try {
                    String fb = Intent.parseUri(u.toString(), Intent.URI_INTENT_SCHEME).getStringExtra("browser_fallback_url");
                    if (fb != null) startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse(fb)));
                } catch (Exception ignored) { }
            }
        }
        return true;
    }

    private boolean online() {
        ConnectivityManager c = (ConnectivityManager) getSystemService(CONNECTIVITY_SERVICE);
        NetworkInfo n = c == null ? null : c.getActiveNetworkInfo();
        return n != null && n.isConnected();
    }

    private void showOffline(String failed) {
        if (offlineShown) return;
        offlineShown = true;
        reveal();
        web.loadUrl("file:///android_asset/offline.html#" + Uri.encode(failed));
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        Uri in = intent.getData();
        if (in != null && host.equalsIgnoreCase(stripWww(in.getHost()))) web.loadUrl(in.toString());
    }

    @Override
    protected void onActivityResult(int req, int res, Intent data) {
        super.onActivityResult(req, res, data);
        if (req != PICK || fileCb == null) return;
        Uri[] out = null;
        if (res == RESULT_OK && data != null) {
            if (data.getClipData() != null) {
                int n = data.getClipData().getItemCount();
                out = new Uri[n];
                for (int i = 0; i < n; i++) out[i] = data.getClipData().getItemAt(i).getUri();
            } else if (data.getData() != null) {
                out = new Uri[]{ data.getData() };
            }
        }
        fileCb.onReceiveValue(out);
        fileCb = null;
    }

    @Override
    protected void onSaveInstanceState(Bundle out) {
        super.onSaveInstanceState(out);
        web.saveState(out);
    }

    @Override
    protected void onPause() {
        super.onPause();
        CookieManager.getInstance().flush();
        web.onPause();
    }

    @Override
    protected void onResume() {
        super.onResume();
        web.onResume();
    }

    @SuppressWarnings("deprecation")
    @Override
    public void onBackPressed() {
        if (web.canGoBack()) web.goBack();
        else super.onBackPressed();
    }

    private int dp(int v) { return Math.round(v * getResources().getDisplayMetrics().density); }
}
