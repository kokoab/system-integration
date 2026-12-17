package app.talaan.student

import android.content.Intent
import android.net.Uri
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel

class MainActivity: FlutterActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "app.talaan.student/recovery").setMethodCallHandler { call, result ->
            val prefs = getSharedPreferences("talaan_recovery", MODE_PRIVATE)
            when (call.method) {
                "pending" -> result.success(prefs.getBoolean("pending", false))
                "mark" -> result.success(prefs.edit().putBoolean("pending", true).commit())
                "clear" -> result.success(prefs.edit().remove("pending").commit())
                else -> result.notImplemented()
            }
        }
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "app.talaan.student/links").setMethodCallHandler { call, result ->
            if (call.method == "register") {
                try {
                    startActivity(Intent(Intent.ACTION_VIEW, Uri.parse("http://10.0.2.2:8088/register")))
                    result.success(null)
                } catch (e: android.content.ActivityNotFoundException) {
                    result.error("no_browser", "No browser is available.", null)
                }
            } else result.notImplemented()
        }
    }
}
