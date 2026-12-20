package vn.gamemate.community;

import android.app.*;
import android.content.*;
import android.graphics.Color;
import android.net.Uri;
import android.os.Bundle;
import android.view.*;
import android.webkit.*;
import android.widget.*;
import java.net.URI;

public class MainActivity extends Activity {
    private static final String LOCAL="http://127.0.0.1:8087";
    private static final String DEFAULT_SERVER="";
    private WebView web;
    private LinearLayout root, bar;
    private ProgressBar progress;
    private TextView status;
    private String origin;
    private ValueCallback<Uri[]> picker;

    private int dp(int n){ return Math.round(n*getResources().getDisplayMetrics().density); }

    private Button button(LinearLayout row,String label,View.OnClickListener click){
        Button b=new Button(this);
        b.setText(label);
        b.setAllCaps(false);
        b.setTextSize(14);
        b.setTextColor(0xff79edff);
        b.setBackgroundColor(0xff172338);
        b.setOnClickListener(click);
        row.addView(b,new LinearLayout.LayoutParams(0,dp(48),1));
        return b;
    }

    private static String normalize(String input){
        String s=input.trim().replaceAll("/+$","");
        if(LOCAL.equals(s)) return s;
        try {
            URI u=new URI(s);
            if(!"https".equalsIgnoreCase(u.getScheme()) || u.getHost()==null ||
               u.getUserInfo()!=null || !u.getRawPath().isEmpty() || u.getQuery()!=null ||
               u.getFragment()!=null || u.getPort()>65535 || u.getPort()==0) return null;
            return "https://"+u.getHost().toLowerCase(java.util.Locale.ROOT)+
                (u.getPort()==-1 || u.getPort()==443?"":":"+u.getPort());
        } catch(Exception invalid){ return null; }
    }

    private void configure(){
        EditText field=new EditText(this);
        field.setSingleLine(true);
        field.setText(origin==null ? "" : origin);
        field.setHint("https://...");
        field.setSelectAllOnFocus(true);
        AlertDialog dialog=new AlertDialog.Builder(this).setTitle("Máy chủ GameMate")
            .setMessage("Nhập địa chỉ HTTPS của máy chủ bạn tin cậy. Khi dùng USB, chạy start.ps1 và adb reverse tcp:8087 tcp:8087 trên máy tính.")
            .setView(field).setNeutralButton("Dùng USB",(d,i)->connect(LOCAL))
            .setNegativeButton("Hủy",null).setPositiveButton("Kết nối",null).create();
        dialog.setOnShowListener(d->dialog.getButton(AlertDialog.BUTTON_POSITIVE).setOnClickListener(v->{
            String address=normalize(field.getText().toString());
            if(address==null){ field.setError("Dùng https://ten-mien, không kèm đường dẫn"); return; }
            dialog.dismiss();
            connect(address);
        }));
        dialog.show();
    }

    private void connect(String address){
        origin=address;
        getPreferences(MODE_PRIVATE).edit().putString("origin",origin).apply();
        if(web!=null){
            if(picker!=null){picker.onReceiveValue(null);picker=null;}
            root.removeView(web);
            web.stopLoading();
            web.destroy();
        }
        web=new WebView(this);
        root.addView(web,new LinearLayout.LayoutParams(-1,0,1));
        web.setBackgroundColor(0xff0b1222);
        WebSettings settings=web.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setAllowFileAccess(false);
        settings.setAllowContentAccess(false);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        CookieManager.getInstance().setAcceptThirdPartyCookies(web,false);
        web.setWebViewClient(new WebViewClient(){
            @Override public boolean shouldOverrideUrlLoading(WebView v,WebResourceRequest r){
                Uri url=r.getUrl();
                if(origin.equals(normalize(url.getScheme()+"://"+url.getEncodedAuthority())))return false;
                if(r.isForMainFrame() && r.hasGesture() && "https".equals(url.getScheme())){
                    try {startActivity(new Intent(Intent.ACTION_VIEW,url));}
                    catch(ActivityNotFoundException ignored){}
                }
                return true;
            }
            @Override public void onReceivedError(WebView v,WebResourceRequest r,WebResourceError err){
                if(v!=web || !r.isForMainFrame())return;
                status.setText("Không kết nối được "+origin+"\nKiểm tra máy chủ rồi chọn Tải lại hoặc đổi Máy chủ.");
                bar.setVisibility(View.VISIBLE);
                status.setVisibility(View.VISIBLE);
                web.setVisibility(View.GONE);
            }
        });
        web.setWebChromeClient(new WebChromeClient(){
            @Override public void onProgressChanged(WebView v,int n){
                progress.setProgress(n);
                progress.setVisibility(n<100?View.VISIBLE:View.GONE);
            }
            @Override public boolean onShowFileChooser(WebView v,ValueCallback<Uri[]> cb,FileChooserParams p){
                if(picker!=null)picker.onReceiveValue(null);
                picker=cb;
                Intent open=new Intent(Intent.ACTION_OPEN_DOCUMENT).addCategory(Intent.CATEGORY_OPENABLE)
                    .setType("*/*").putExtra(Intent.EXTRA_MIME_TYPES,new String[]{"image/*","video/*"});
                try { startActivityForResult(open,7); }
                catch(ActivityNotFoundException e){ picker=null;cb.onReceiveValue(null); }
                return true;
            }
        });
        bar.setVisibility(View.GONE);
        status.setVisibility(View.GONE);
        web.loadUrl(origin+"/gamemate/find");
    }

    @Override public void onCreate(Bundle state){
        super.onCreate(state);
        root=new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setBackgroundColor(0xff0b1222);
        root.setOnApplyWindowInsetsListener((v,i)->{
            v.setPadding(i.getSystemWindowInsetLeft(),i.getSystemWindowInsetTop(),
                i.getSystemWindowInsetRight(),i.getSystemWindowInsetBottom());
            return i;
        });
        bar=new LinearLayout(this);
        root.addView(bar,new LinearLayout.LayoutParams(-1,-2));
        button(bar,"GameMate",v->{if(origin==null)configure();else connect(origin);});
        button(bar,"Tải lại",v->{if(web==null)configure();else if(web.getVisibility()==View.GONE)connect(origin);else {bar.setVisibility(View.GONE);web.reload();}});
        button(bar,"Máy chủ",v->configure());
        progress=new ProgressBar(this,null,android.R.attr.progressBarStyleHorizontal);
        root.addView(progress,new LinearLayout.LayoutParams(-1,dp(3)));
        status=new TextView(this);
        status.setTextSize(17);
        status.setTextColor(Color.WHITE);
        status.setPadding(dp(22),dp(36),dp(22),dp(20));
        root.addView(status);
        setContentView(root);
        String initial=normalize(getPreferences(MODE_PRIVATE).getString("origin",DEFAULT_SERVER));
        if(initial==null){
            progress.setVisibility(View.GONE);
            status.setText("Chọn Máy chủ để kết nối với GameMate.");
            configure();
        } else connect(initial);
    }
    @Override protected void onActivityResult(int request,int result,Intent data){
        super.onActivityResult(request,result,data);
        if(request!=7 || picker==null)return;
        Uri uri=result==RESULT_OK && data!=null?data.getData():null;
        picker.onReceiveValue(uri!=null && "content".equals(uri.getScheme())?new Uri[]{uri}:null);
        picker=null;
    }
    @Override public void onBackPressed(){
        if(web!=null && web.getVisibility()==View.VISIBLE && web.canGoBack())web.goBack();else if(bar.getVisibility()==View.GONE)bar.setVisibility(View.VISIBLE);
        else super.onBackPressed();
    }
    @Override protected void onPause(){ CookieManager.getInstance().flush();if(web!=null)web.onPause();super.onPause(); }
    @Override protected void onResume(){super.onResume();if(web!=null)web.onResume();}
    @Override protected void onDestroy(){if(web!=null){root.removeView(web);web.destroy();}super.onDestroy();}
}
