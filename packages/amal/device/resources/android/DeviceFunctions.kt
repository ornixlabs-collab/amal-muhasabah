package com.amal.plugins.device

import android.Manifest
import android.annotation.SuppressLint
import android.content.ClipData
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.location.Location
import android.location.LocationManager
import android.net.Uri
import android.os.Build
import android.os.Handler
import android.os.Looper
import android.provider.OpenableColumns
import android.util.Log
import androidx.activity.result.contract.ActivityResultContracts
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat
import androidx.core.content.FileProvider
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse
import com.nativephp.mobile.utils.NativeActionCoordinator
import org.json.JSONArray
import org.json.JSONObject
import java.io.File
import java.util.concurrent.atomic.AtomicBoolean

object DeviceFunctions {
    private const val FOUND = "Amal\\Device\\Events\\LocationFound"
    private const val FAILED = "Amal\\Device\\Events\\LocationFailed"
    private const val PICKED = "Amal\\Device\\Events\\FilePicked"
    private const val SAVED = "Amal\\Device\\Events\\FileSaved"

    private const val PERMISSION_WAIT_MS = 60_000L
    private const val FIX_TIMEOUT_MS = 20_000L
    private const val POLL_MS = 400L

    /**
     * One approximate fix (network/fused, no GPS warm-up needed). Asks for
     * the coarse location permission first if needed and waits for the
     * answer by watching the permission while the dialog is open.
     */
    class Locate(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            activity.runOnUiThread {
                if (granted(activity)) {
                    fetch(activity)
                } else {
                    ActivityCompat.requestPermissions(activity, arrayOf(Manifest.permission.ACCESS_COARSE_LOCATION), 7302)
                    awaitPermission(activity, System.currentTimeMillis())
                }
            }
            return BridgeResponse.success(mapOf("started" to true))
        }
    }

    /** Opens the system document picker; the copy is reported as FilePicked. */
    class PickFile(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val typesJson = parameters["types"] as? JSONArray
            val types = if (typesJson == null || typesJson.length() == 0) arrayOf("*/*")
            else Array(typesJson.length()) { typesJson.optString(it, "*/*") } + "*/*"

            activity.runOnUiThread {
                var launcher: androidx.activity.result.ActivityResultLauncher<Array<String>>? = null
                launcher = activity.activityResultRegistry.register("amal_pick_${System.nanoTime()}", ActivityResultContracts.OpenDocument()) { uri ->
                    launcher?.unregister()
                    if (uri != null) copyAndReport(activity, uri)
                }
                launcher?.launch(types)
            }
            return BridgeResponse.success(mapOf("started" to true))
        }
    }

    /** "Save as": the user picks a place (Downloads, Drive…), the app file is copied there. */
    class SaveFile(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val source = File(parameters["path"] as? String ?: "")
            if (!source.isFile) return BridgeResponse.error("NO_FILE", "Nothing to save")
            val name = (parameters["name"] as? String).orEmpty().ifBlank { source.name }
            val mime = (parameters["mime"] as? String).orEmpty().ifBlank { "application/octet-stream" }

            activity.runOnUiThread {
                var launcher: androidx.activity.result.ActivityResultLauncher<String>? = null
                launcher = activity.activityResultRegistry.register("amal_save_${System.nanoTime()}", ActivityResultContracts.CreateDocument(mime)) { uri ->
                    launcher?.unregister()
                    if (uri != null) {
                        Thread {
                            val saved = runCatching {
                                activity.contentResolver.openOutputStream(uri)?.use { output ->
                                    source.inputStream().use { input -> input.copyTo(output) }
                                } != null
                            }.getOrDefault(false)
                            dispatch(activity, SAVED, JSONObject().put("saved", saved).put("name", name))
                        }.start()
                    }
                }
                launcher?.launch(name)
            }
            return BridgeResponse.success(mapOf("started" to true))
        }
    }

    /** Draws the report as a PDF in the app's cache and opens the share sheet with it. */
    class SharePdf(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val report = parameters["report"] as? JSONObject ?: return BridgeResponse.error("NO_REPORT", "Nothing to share")
            val title = parameters["title"] as? String ?: ""
            val name = File(parameters["name"] as? String ?: "").name.ifBlank { "report.pdf" }

            return try {
                val file = File(File(activity.cacheDir, "reports").apply { mkdirs() }, name)
                ReportPdf(activity, report).writeTo(file)
                val uri = FileProvider.getUriForFile(activity, "${activity.packageName}.fileprovider", file)
                val send = Intent(Intent.ACTION_SEND)
                    .setType("application/pdf")
                    .putExtra(Intent.EXTRA_SUBJECT, title)
                    .putExtra(Intent.EXTRA_STREAM, uri)
                    .addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                // The share sheet itself reads the file too, for its preview.
                send.clipData = ClipData.newRawUri(name, uri)
                activity.runOnUiThread {
                    try {
                        activity.startActivity(Intent.createChooser(send, title))
                    } catch (e: Exception) {
                        Log.w("AmalDevice", "No share target: ${e.message}")
                    }
                }
                BridgeResponse.success(mapOf("shared" to true))
            } catch (e: Exception) {
                Log.w("AmalDevice", "Report PDF not made: ${e.message}")
                BridgeResponse.error("PDF_FAILED", "The report could not be made")
            }
        }
    }

    private fun granted(context: Context): Boolean =
        ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED ||
            ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED

    /** The dialog takes focus; once focus is back without permission, the answer was no. */
    private fun awaitPermission(activity: FragmentActivity, startedAt: Long) {
        Handler(Looper.getMainLooper()).postDelayed({
            val elapsed = System.currentTimeMillis() - startedAt
            when {
                granted(activity) -> fetch(activity)
                elapsed > 1_200 && activity.hasWindowFocus() -> fail(activity, "denied")
                elapsed > PERMISSION_WAIT_MS -> fail(activity, "denied")
                else -> awaitPermission(activity, startedAt)
            }
        }, POLL_MS)
    }

    @SuppressLint("MissingPermission")
    private fun fetch(activity: FragmentActivity) {
        val manager = activity.getSystemService(LocationManager::class.java)
        if (manager == null || (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P && !manager.isLocationEnabled)) {
            fail(activity, "off")
            return
        }

        val providers = manager.getProviders(true)
        val provider = when {
            Build.VERSION.SDK_INT >= Build.VERSION_CODES.S && providers.contains(LocationManager.FUSED_PROVIDER) -> LocationManager.FUSED_PROVIDER
            providers.contains(LocationManager.NETWORK_PROVIDER) -> LocationManager.NETWORK_PROVIDER
            providers.contains(LocationManager.GPS_PROVIDER) -> LocationManager.GPS_PROVIDER
            else -> null
        }
        val lastKnown = providers.mapNotNull { runCatching { manager.getLastKnownLocation(it) }.getOrNull() }.maxByOrNull { it.time }

        if (provider == null) {
            if (lastKnown != null) found(activity, lastKnown) else fail(activity, "off")
            return
        }

        val answered = AtomicBoolean(false)
        val handler = Handler(Looper.getMainLooper())
        handler.postDelayed({
            if (answered.compareAndSet(false, true)) {
                if (lastKnown != null) found(activity, lastKnown) else fail(activity, "none")
            }
        }, FIX_TIMEOUT_MS)

        val onFix: (Location?) -> Unit = { location ->
            if (answered.compareAndSet(false, true)) {
                val best = location ?: lastKnown
                if (best != null) found(activity, best) else fail(activity, "none")
            }
        }

        try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
                manager.getCurrentLocation(provider, null, ContextCompat.getMainExecutor(activity)) { onFix(it) }
            } else {
                @Suppress("DEPRECATION")
                manager.requestSingleUpdate(provider, { onFix(it) }, Looper.getMainLooper())
            }
        } catch (e: SecurityException) {
            // Coarse permission only, and the only provider left is GPS.
            if (answered.compareAndSet(false, true)) {
                if (lastKnown != null) found(activity, lastKnown) else fail(activity, "denied")
            }
        }
    }

    private fun found(activity: FragmentActivity, location: Location) {
        dispatch(activity, FOUND, JSONObject().put("latitude", location.latitude).put("longitude", location.longitude))
    }

    private fun fail(activity: FragmentActivity, reason: String) {
        dispatch(activity, FAILED, JSONObject().put("reason", reason))
    }

    private fun copyAndReport(activity: FragmentActivity, uri: Uri) {
        Thread {
            try {
                val dir = File(activity.filesDir, "picked").apply { mkdirs() }
                dir.listFiles()?.forEach { it.delete() }
                val name = displayName(activity, uri)
                val target = File(dir, "picked.dat")
                activity.contentResolver.openInputStream(uri)?.use { input ->
                    target.outputStream().use { output -> input.copyTo(output) }
                }
                dispatch(activity, PICKED, JSONObject().put("path", target.absolutePath).put("name", name))
            } catch (e: Exception) {
                dispatch(activity, PICKED, JSONObject().put("path", "").put("name", ""))
            }
        }.start()
    }

    private fun displayName(context: Context, uri: Uri): String =
        runCatching {
            context.contentResolver.query(uri, arrayOf(OpenableColumns.DISPLAY_NAME), null, null, null)?.use { cursor ->
                if (cursor.moveToFirst()) cursor.getString(0) else ""
            } ?: ""
        }.getOrDefault("")

    private fun dispatch(activity: FragmentActivity, event: String, payload: JSONObject) {
        activity.runOnUiThread { NativeActionCoordinator.dispatchEvent(activity, event, payload.toString()) }
    }
}
