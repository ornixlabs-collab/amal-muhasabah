package com.amal.plugins.device

import android.Manifest
import android.annotation.SuppressLint
import android.app.Activity
import android.content.ClipData
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.location.Address
import android.location.Geocoder
import android.location.Location
import android.location.LocationManager
import android.net.Uri
import android.os.Build
import android.os.Handler
import android.os.Looper
import android.provider.OpenableColumns
import android.provider.Settings
import android.util.Log
import androidx.activity.result.ActivityResultLauncher
import androidx.activity.result.IntentSenderRequest
import androidx.activity.result.contract.ActivityResultContracts
import androidx.core.content.ContextCompat
import androidx.core.content.FileProvider
import androidx.fragment.app.FragmentActivity
import com.google.android.gms.common.api.ResolvableApiException
import com.google.android.gms.location.LocationRequest
import com.google.android.gms.location.LocationServices
import com.google.android.gms.location.LocationSettingsRequest
import com.google.android.gms.location.Priority
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse
import com.nativephp.mobile.utils.NativeActionCoordinator
import org.json.JSONArray
import org.json.JSONObject
import java.io.File
import java.util.Locale
import java.util.concurrent.atomic.AtomicBoolean

object DeviceFunctions {
    private const val FOUND = "Amal\\Device\\Events\\LocationFound"
    private const val FAILED = "Amal\\Device\\Events\\LocationFailed"
    private const val PICKED = "Amal\\Device\\Events\\FilePicked"
    private const val SAVED = "Amal\\Device\\Events\\FileSaved"

    private const val FIX_TIMEOUT_MS = 20_000L
    private const val POLL_MS = 400L
    private const val SWITCH_ON_WAIT_MS = 5_000L
    private const val PLACE_TIMEOUT_MS = 6_000L

    /** An older last known position says where the phone was, not where it is. */
    private const val LAST_KNOWN_MAX_AGE_MS = 30 * 60_000L
    private const val PLACE_RESULTS = 5
    private val GRID_CODE = Regex("""\b[2-9CFGHJMPQRVWX]{4,8}\+[2-9CFGHJMPQRVWX]{2,3}\b,?\s*""")
    private val PLACE_LANGUAGES = listOf("bn", "en")

    /**
     * One fix with the name of the place. Asks for the location permission
     * first if needed; with the phone's location off, Android's own "turn on
     * location" popup comes up.
     */
    class Locate(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            activity.runOnUiThread {
                if (allowed(activity, Manifest.permission.ACCESS_FINE_LOCATION)) fetch(activity) else askPermission(activity)
            }
            return BridgeResponse.success(mapOf("started" to true))
        }
    }

    /** Puts text on the clipboard; Android 13 and later show their own "copied" note. */
    class CopyText(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val text = parameters["text"] as? String ?: return BridgeResponse.error("NO_TEXT", "Nothing to copy")
            val label = parameters["label"] as? String ?: ""
            activity.runOnUiThread {
                activity.getSystemService(android.content.ClipboardManager::class.java)
                    ?.setPrimaryClip(ClipData.newPlainText(label, text))
            }
            return BridgeResponse.success(mapOf("copied" to true))
        }
    }

    /** Opens the phone's location switch, or with page "app" this app's own settings (permissions). */
    class OpenLocationSettings(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val intent = if (parameters["page"] == "app") {
                Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, Uri.fromParts("package", activity.packageName, null))
            } else {
                Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS)
            }
            activity.runOnUiThread {
                try {
                    activity.startActivity(intent)
                } catch (e: Exception) {
                    Log.w("AmalDevice", "Settings not opened: ${e.message}")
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
        allowed(context, Manifest.permission.ACCESS_COARSE_LOCATION) || allowed(context, Manifest.permission.ACCESS_FINE_LOCATION)

    private fun allowed(context: Context, permission: String): Boolean =
        ContextCompat.checkSelfPermission(context, permission) == PackageManager.PERMISSION_GRANTED

    /**
     * Precise location, so the place found is the real one. Android lets the
     * user choose "approximate" in the same dialog; that works too, only
     * less exactly. Once refused for good, the answer comes without a dialog.
     */
    private fun askPermission(activity: FragmentActivity) {
        var launcher: ActivityResultLauncher<Array<String>>? = null
        launcher = activity.activityResultRegistry.register("amal_permission_${System.nanoTime()}", ActivityResultContracts.RequestMultiplePermissions()) {
            launcher?.unregister()
            if (granted(activity)) fetch(activity) else fail(activity, "denied")
        }
        launcher.launch(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION))
    }

    private fun isOn(manager: LocationManager): Boolean =
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) manager.isLocationEnabled else manager.getProviders(true).any { it != LocationManager.PASSIVE_PROVIDER }

    /**
     * Android's popup that turns location on without leaving the app. It
     * belongs to Google Play services; phones without those get "off", and
     * the page then offers the location settings instead.
     */
    private fun askToTurnOn(activity: FragmentActivity) {
        val request = LocationSettingsRequest.Builder()
            .addLocationRequest(LocationRequest.Builder(Priority.PRIORITY_HIGH_ACCURACY, FIX_TIMEOUT_MS).build())
            .setAlwaysShow(true)
            .build()

        LocationServices.getSettingsClient(activity).checkLocationSettings(request)
            .addOnSuccessListener { awaitSwitchedOn(activity, System.currentTimeMillis()) }
            .addOnFailureListener { error ->
                if (error !is ResolvableApiException || activity.isFinishing) {
                    Log.w("AmalDevice", "No location popup: ${error.message}")
                    fail(activity, "off")
                    return@addOnFailureListener
                }
                var launcher: ActivityResultLauncher<IntentSenderRequest>? = null
                launcher = activity.activityResultRegistry.register("amal_location_${System.nanoTime()}", ActivityResultContracts.StartIntentSenderForResult()) { result ->
                    launcher?.unregister()
                    if (result.resultCode == Activity.RESULT_OK) awaitSwitchedOn(activity, System.currentTimeMillis()) else fail(activity, "off")
                }
                try {
                    launcher?.launch(IntentSenderRequest.Builder(error.resolution).build())
                } catch (e: Exception) {
                    launcher?.unregister()
                    Log.w("AmalDevice", "Location popup not shown: ${e.message}")
                    fail(activity, "off")
                }
            }
    }

    /** The switch takes a moment to reach the location service after "OK". */
    private fun awaitSwitchedOn(activity: FragmentActivity, since: Long) {
        val manager = activity.getSystemService(LocationManager::class.java)
        when {
            manager != null && isOn(manager) -> fetch(activity)
            System.currentTimeMillis() - since > SWITCH_ON_WAIT_MS -> fail(activity, "off")
            else -> Handler(Looper.getMainLooper()).postDelayed({ awaitSwitchedOn(activity, since) }, POLL_MS)
        }
    }

    @SuppressLint("MissingPermission")
    private fun fetch(activity: FragmentActivity) {
        val manager = activity.getSystemService(LocationManager::class.java)
        if (manager == null) {
            fail(activity, "none")
            return
        }
        if (!isOn(manager)) {
            askToTurnOn(activity)
            return
        }

        val providers = manager.getProviders(true)
        val provider = when {
            Build.VERSION.SDK_INT >= Build.VERSION_CODES.S && providers.contains(LocationManager.FUSED_PROVIDER) -> LocationManager.FUSED_PROVIDER
            providers.contains(LocationManager.NETWORK_PROVIDER) -> LocationManager.NETWORK_PROVIDER
            providers.contains(LocationManager.GPS_PROVIDER) -> LocationManager.GPS_PROVIDER
            else -> null
        }
        val lastKnown = providers.mapNotNull { runCatching { manager.getLastKnownLocation(it) }.getOrNull() }
            .filter { System.currentTimeMillis() - it.time < LAST_KNOWN_MAX_AGE_MS }
            .maxByOrNull { it.time }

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
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                val precise = android.location.LocationRequest.Builder(0).setQuality(android.location.LocationRequest.QUALITY_HIGH_ACCURACY).build()
                manager.getCurrentLocation(provider, precise, null, ContextCompat.getMainExecutor(activity)) { onFix(it) }
            } else if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) {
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
        val answered = AtomicBoolean(false)
        val report: (JSONObject) -> Unit = { places ->
            if (answered.compareAndSet(false, true)) {
                dispatch(
                    activity, FOUND,
                    JSONObject()
                        .put("latitude", location.latitude)
                        .put("longitude", location.longitude)
                        .put("accuracy", if (location.hasAccuracy()) location.accuracy.toDouble() else 0.0)
                        .put("places", places),
                )
            }
        }
        // Without internet the lookup fails or hangs; the position still counts.
        Handler(Looper.getMainLooper()).postDelayed({ report(JSONObject()) }, PLACE_TIMEOUT_MS)
        Thread { report(placesAt(activity, location)) }.start()
    }

    /**
     * Name and address of the place per language, from Android's address
     * lookup (it asks Google's servers). Empty when there is no answer.
     */
    private fun placesAt(context: Context, location: Location): JSONObject {
        val places = JSONObject()
        if (!Geocoder.isPresent()) return places
        for (language in PLACE_LANGUAGES) {
            @Suppress("DEPRECATION")
            val found = runCatching {
                Geocoder(context, Locale(language)).getFromLocation(location.latitude, location.longitude, PLACE_RESULTS)
            }.onFailure { Log.w("AmalDevice", "No place name: ${it.message}") }.getOrNull().orEmpty()
            if (found.isEmpty()) continue
            val named = found.firstOrNull { it.subLocality != null } ?: found.first()
            places.put(language, JSONObject().put("name", nameOf(named)).put("address", addressOf(found)))
        }
        return places
    }

    /** The nearest written address; where there is none, the line without its grid code ("R9J2+87J"). */
    private fun addressOf(found: List<Address>): String {
        val lines = found.mapNotNull { it.getAddressLine(0) }
        return lines.firstOrNull { !GRID_CODE.containsMatchIn(it) }
            ?: lines.firstOrNull()?.replace(GRID_CODE, "").orEmpty()
    }

    /** "Mirpur, Dhaka": the neighbourhood (or else the road) and the town. */
    private fun nameOf(address: Address): String =
        listOfNotNull(address.subLocality ?: address.thoroughfare, address.locality ?: address.subAdminArea ?: address.adminArea)
            .filter { it.isNotBlank() }
            .distinct()
            .joinToString(", ")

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
