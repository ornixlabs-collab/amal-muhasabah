package com.amal.plugins.reminders

import android.Manifest
import android.app.NotificationManager
import android.content.Intent
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Build
import android.os.PowerManager
import android.provider.Settings
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse
import org.json.JSONArray
import org.json.JSONObject

object RemindersFunctions {

    /** Replace every armed reminder with the list PHP planned. */
    class Sync(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            return try {
                val items = parameters["items"] as? JSONArray ?: JSONArray()
                val labels = parameters["labels"] as? JSONObject ?: JSONObject()

                val stored = ReminderStore.items(activity)
                stored.forEach { ReminderScheduler.cancel(activity, it.optString("id")) }
                val plannedIds = (0 until items.length()).mapNotNull { items.optJSONObject(it)?.optString("id") }.toSet()
                ReminderStore.keptOnSync(activity, plannedIds).forEach { items.put(it) }
                ReminderStore.saveLabels(activity, labels)
                ReminderStore.saveItems(activity, items)
                ReminderNotifier.ensureChannels(activity)
                ReminderScheduler.armAll(activity)

                BridgeResponse.success(mapOf("synced" to true, "count" to items.length(), "exact" to ReminderScheduler.canExact(activity)))
            } catch (e: Exception) {
                BridgeResponse.error("SYNC_FAILED", e.message ?: "Could not arm reminders")
            }
        }
    }

    class Status(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val notifications = activity.getSystemService(NotificationManager::class.java)?.areNotificationsEnabled() ?: false
            val battery = activity.getSystemService(PowerManager::class.java)?.isIgnoringBatteryOptimizations(activity.packageName) ?: false
            val fullScreen = if (Build.VERSION.SDK_INT >= 34) {
                activity.getSystemService(NotificationManager::class.java)?.canUseFullScreenIntent() ?: false
            } else {
                true
            }

            return BridgeResponse.success(
                mapOf(
                    "notifications" to notifications,
                    "exact" to ReminderScheduler.canExact(activity),
                    "battery" to battery,
                    "full_screen" to fullScreen,
                )
            )
        }
    }

    /** Android 13+ asks at run time; older versions allow notifications by default. */
    class RequestPermission(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            if (Build.VERSION.SDK_INT < 33) {
                return BridgeResponse.success(mapOf("requested" to false))
            }
            val granted = ContextCompat.checkSelfPermission(activity, Manifest.permission.POST_NOTIFICATIONS) == PackageManager.PERMISSION_GRANTED
            if (!granted) {
                activity.runOnUiThread {
                    ActivityCompat.requestPermissions(activity, arrayOf(Manifest.permission.POST_NOTIFICATIONS), 7301)
                }
            }
            return BridgeResponse.success(mapOf("requested" to !granted))
        }
    }

    class OpenSettings(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val packageUri = Uri.parse("package:${activity.packageName}")
            val intent = when (parameters["target"] as? String) {
                "notifications" -> Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(Settings.EXTRA_APP_PACKAGE, activity.packageName)
                "exact" -> if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) Intent(Settings.ACTION_REQUEST_SCHEDULE_EXACT_ALARM, packageUri) else null
                "battery" -> Intent(Settings.ACTION_IGNORE_BATTERY_OPTIMIZATION_SETTINGS)
                "full_screen" -> if (Build.VERSION.SDK_INT >= 34) Intent(Settings.ACTION_MANAGE_APP_USE_FULL_SCREEN_INTENT, packageUri) else null
                else -> null
            } ?: Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, packageUri)

            // startActivity runs later on the UI thread, so the fallback must live there too.
            activity.runOnUiThread {
                try {
                    activity.startActivity(intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK))
                } catch (e: Exception) {
                    activity.startActivity(Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, packageUri).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK))
                }
            }
            return BridgeResponse.success(mapOf("opened" to true))
        }
    }

    class Drain(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> =
            BridgeResponse.success(mapOf("done" to ReminderStore.drain(activity)))
    }

    /** Show the alarm page as a silent sample, in the look being chosen. */
    class PreviewAlarm(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> =
            openSample(activity, parameters)
    }

    private fun openSample(activity: FragmentActivity, parameters: Map<String, Any>): Map<String, Any> {
        val item = parameters["item"] as? JSONObject ?: JSONObject()
        val labels = parameters["labels"] as? JSONObject ?: JSONObject()
        val intent = Intent(activity, AlarmActivity::class.java)
            .addFlags(Intent.FLAG_ACTIVITY_NEW_DOCUMENT)
            .putExtra(AlarmActivity.EXTRA_PREVIEW_ITEM, item.toString())
            .putExtra(AlarmActivity.EXTRA_PREVIEW_LABELS, labels.toString())
        activity.runOnUiThread {
            try {
                activity.startActivity(intent)
            } catch (e: Exception) {
                android.util.Log.w("AmalReminders", "Sample page not opened: ${e.message}")
            }
        }
        return BridgeResponse.success(mapOf("opened" to true))
    }

    /** Listen to a bundled adhan: "prayer" or "fajr". */
    class PlayAdhan(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val adhan = parameters["adhan"] as? String ?: "prayer"
            return BridgeResponse.success(mapOf("playing" to AdhanPlayer.play(activity, adhan)))
        }
    }

    class StopAdhan(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            AdhanPlayer.stop(activity)
            return BridgeResponse.success(mapOf("playing" to false))
        }
    }
}
