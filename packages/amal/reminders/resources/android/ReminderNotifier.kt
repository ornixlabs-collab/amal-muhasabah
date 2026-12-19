package com.amal.plugins.reminders

import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.graphics.Color
import android.media.AudioAttributes
import android.media.RingtoneManager
import android.net.Uri
import android.os.Build
import org.json.JSONObject

/**
 * Shows a reminder. Prayer and ordinary reminders are heads-up
 * notifications; the Tahajjud alarm keeps ringing (FLAG_INSISTENT) and opens
 * a full-screen page on the lock screen until it is stopped or snoozed.
 */
object ReminderNotifier {
    const val CHANNEL_PRAYER = "amal_prayer"
    const val CHANNEL_REMINDER = "amal_reminder"
    const val CHANNEL_ALARM = "amal_alarm_v1"
    /** Prayer times with the adhan (a channel's sound is fixed once created). */
    const val CHANNEL_PRAYER_ADHAN = "amal_prayer_adhan_v1"
    const val CHANNEL_FAJR_ADHAN = "amal_fajr_adhan_v1"

    const val ACTION_DONE = "com.amal.plugins.reminders.DONE"
    const val ACTION_SNOOZE = "com.amal.plugins.reminders.SNOOZE"
    private const val ALARM_TIMEOUT_MS = 10 * 60_000L
    const val ACTION_DISMISS = "com.amal.plugins.reminders.DISMISS"

    const val SNOOZE_MINUTES = 10

    private val GOLD = Color.parseColor("#B8913A")

    fun ensureChannels(context: Context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val manager = context.getSystemService(NotificationManager::class.java) ?: return

        manager.createNotificationChannel(
            NotificationChannel(CHANNEL_PRAYER, ReminderStore.channelName(context, "prayer", "Prayer times"), NotificationManager.IMPORTANCE_HIGH)
        )
        manager.createNotificationChannel(
            adhanChannel(context, CHANNEL_PRAYER_ADHAN, ReminderStore.channelName(context, "prayer_adhan", "Prayer times (adhan)"), "amal_adhan")
        )
        manager.createNotificationChannel(
            adhanChannel(context, CHANNEL_FAJR_ADHAN, ReminderStore.channelName(context, "fajr_adhan", "Fajr (adhan)"), "amal_adhan_fajr")
        )
        manager.createNotificationChannel(
            NotificationChannel(CHANNEL_REMINDER, ReminderStore.channelName(context, "reminder", "Reminders"), NotificationManager.IMPORTANCE_DEFAULT)
        )
        manager.createNotificationChannel(
            NotificationChannel(CHANNEL_ALARM, ReminderStore.channelName(context, "alarm", "Tahajjud alarm"), NotificationManager.IMPORTANCE_HIGH).apply {
                setSound(
                    RingtoneManager.getDefaultUri(RingtoneManager.TYPE_ALARM),
                    AudioAttributes.Builder().setUsage(AudioAttributes.USAGE_ALARM).setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION).build(),
                )
                enableVibration(true)
                vibrationPattern = longArrayOf(0, 400, 600, 400)
                lockscreenVisibility = Notification.VISIBILITY_PUBLIC
            }
        )
    }

    private fun adhanChannel(context: Context, id: String, name: String, sound: String) =
        NotificationChannel(id, name, NotificationManager.IMPORTANCE_HIGH).apply {
            setSound(
                Uri.parse("android.resource://${context.packageName}/raw/$sound"),
                AudioAttributes.Builder().setUsage(AudioAttributes.USAGE_NOTIFICATION).setContentType(AudioAttributes.CONTENT_TYPE_SPEECH).build(),
            )
            lockscreenVisibility = Notification.VISIBILITY_PUBLIC
        }

    /**
     * Whether $item calls the azan and opens its page: at the prayer time
     * itself with the azan on. An early reminder or a "remind me later"
     * uses the usual tone.
     */
    fun isAzan(context: Context, item: JSONObject?): Boolean =
        item != null &&
            item.optString("adhan") in AzanTheme.ALL &&
            !item.optString("id").endsWith(ReminderStore.SNOOZED) &&
            ReminderStore.labels(context).optBoolean("adhan", false)

    /** Fajr has its own adhan; with the adhan off every prayer uses the usual tone. */
    private fun prayerChannel(context: Context, id: String): String = when {
        !ReminderStore.labels(context).optBoolean("adhan", false) -> CHANNEL_PRAYER
        id.endsWith(ReminderStore.SNOOZED) -> CHANNEL_PRAYER
        !isAzan(context, ReminderStore.item(context, id)) -> CHANNEL_PRAYER
        id.startsWith("prayer.fajr@") -> CHANNEL_FAJR_ADHAN
        else -> CHANNEL_PRAYER_ADHAN
    }

    fun show(context: Context, item: JSONObject) {
        ensureChannels(context)
        val manager = context.getSystemService(NotificationManager::class.java) ?: return
        val id = item.optString("id")
        val isAlarm = item.optString("channel") == "alarm"
        val isAzan = isAzan(context, item)
        val channel = when (item.optString("channel")) {
            "alarm" -> CHANNEL_ALARM
            "prayer" -> prayerChannel(context, id)
            else -> CHANNEL_REMINDER
        }

        val builder = (if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) Notification.Builder(context, channel) else Notification.Builder(context))
            .setSmallIcon(smallIcon(context))
            .setColor(GOLD)
            .setContentTitle(item.optString("title"))
            .setContentText(item.optString("body"))
            .setStyle(Notification.BigTextStyle().bigText(item.optString("body")))
            .setWhen(item.optLong("at"))
            .setShowWhen(true)
            .setAutoCancel(!isAlarm && !isAzan)
            .setContentIntent(if (isAzan) azanPage(context, id) else openApp(context, item.optString("route"), id))

        if (item.optLong("amal_item_id", 0) > 0) {
            builder.addAction(Notification.Action.Builder(null, ReminderStore.label(context, "done", "Done"), action(context, ACTION_DONE, id)).build())
        }
        if (item.optString("channel") != "prayer") {
            builder.addAction(Notification.Action.Builder(null, ReminderStore.label(context, "snooze", "Snooze"), action(context, ACTION_SNOOZE, id)).build())
        }

        if (isAlarm) {
            builder.addAction(Notification.Action.Builder(null, ReminderStore.label(context, "dismiss", "Stop"), action(context, ACTION_DISMISS, id)).build())
                .setCategory(Notification.CATEGORY_ALARM)
                .setOngoing(true)
                // Stops ringing on its own if nobody answers.
                .setTimeoutAfter(ALARM_TIMEOUT_MS)
                .setFullScreenIntent(alarmPage(context, id), true)
            if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) {
                @Suppress("DEPRECATION")
                builder.setPriority(Notification.PRIORITY_MAX)
            }
        } else {
            builder.setCategory(Notification.CATEGORY_REMINDER)
        }
        if (isAzan) {
            val stop = ReminderStore.labels(context).optJSONObject("azan")?.optString("stop").orEmpty().ifBlank { "Stop azan" }
            builder.addAction(Notification.Action.Builder(null, stop, action(context, ACTION_DISMISS, id)).build())
                .setFullScreenIntent(azanPage(context, id), true)
        }

        val notification = builder.build()
        if (isAlarm) notification.flags = notification.flags or Notification.FLAG_INSISTENT

        try {
            manager.notify(notificationId(id), notification)
        } catch (e: SecurityException) {
            // Notifications are not allowed; nothing can be shown.
        }
    }

    fun cancel(context: Context, id: String) {
        context.getSystemService(NotificationManager::class.java)?.cancel(notificationId(id))
    }

    fun notificationId(id: String): Int = id.hashCode()

    /** Opens the app on the reminder's screen (NativePHP reads notification_url). */
    fun openApp(context: Context, route: String, id: String): PendingIntent {
        val launch = context.packageManager.getLaunchIntentForPackage(context.packageName)
            ?: Intent().setPackage(context.packageName)
        launch.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_SINGLE_TOP)
            .putExtra("notification_url", route.ifBlank { "/" })
            .setData(null)
        return PendingIntent.getActivity(context, ("open:$id").hashCode(), launch, PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
    }

    fun action(context: Context, action: String, id: String): PendingIntent {
        val intent = Intent(context, ReminderActionReceiver::class.java)
            .setAction(action)
            .setData(Uri.parse("amal-reminder://action/" + Uri.encode(id)))
            .putExtra(ReminderScheduler.EXTRA_ID, id)
        return PendingIntent.getBroadcast(context, ("$action:$id").hashCode(), intent, PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
    }

    private fun azanPage(context: Context, id: String): PendingIntent {
        val intent = azanIntent(context, id).addFlags(Intent.FLAG_ACTIVITY_NO_USER_ACTION)
        return PendingIntent.getActivity(context, ("azan:$id").hashCode(), intent, PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
    }

    /** Opens the azan page for a sound that starts now. */
    fun azanIntent(context: Context, id: String): Intent =
        Intent(context, AzanActivity::class.java)
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_NEW_DOCUMENT)
            .putExtra(ReminderScheduler.EXTRA_ID, id)
            .putExtra(AzanActivity.EXTRA_STARTED_AT, System.currentTimeMillis())

    private fun alarmPage(context: Context, id: String): PendingIntent {
        val intent = Intent(context, AlarmActivity::class.java)
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_NEW_DOCUMENT or Intent.FLAG_ACTIVITY_NO_USER_ACTION)
            .putExtra(ReminderScheduler.EXTRA_ID, id)
        return PendingIntent.getActivity(context, ("alarm:$id").hashCode(), intent, PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
    }

    /** The app's star icon (resources/icons/notify-star.svg), else the launcher icon. */
    private fun smallIcon(context: Context): Int {
        val star = context.resources.getIdentifier("nativephp_custom_notify_star", "drawable", context.packageName)
        return if (star != 0) star else context.applicationInfo.icon
    }
}
