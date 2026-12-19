package com.amal.plugins.reminders

import android.app.AlarmManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.util.Log
import org.json.JSONObject

/**
 * Arms reminders with AlarmManager. The Tahajjud alarm uses setAlarmClock
 * (shown in the status bar, never deferred by Doze); the rest use exact
 * alarms that may fire in Doze. Without the exact-alarm permission they
 * fall back to inexact alarms that may come a few minutes late.
 */
object ReminderScheduler {
    private const val TAG = "AmalReminders"
    const val EXTRA_ID = "reminder_id"

    fun canExact(context: Context): Boolean {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.S) return true
        val manager = context.getSystemService(AlarmManager::class.java) ?: return false
        return manager.canScheduleExactAlarms()
    }

    fun arm(context: Context, item: JSONObject) {
        val manager = context.getSystemService(AlarmManager::class.java) ?: return
        val at = item.optLong("at")
        if (at <= System.currentTimeMillis()) return

        val fire = pendingFire(context, item.optString("id"))
        try {
            when {
                // setAlarmClock needs no exact-alarm permission.
                item.optString("channel") == "alarm" ->
                    manager.setAlarmClock(AlarmManager.AlarmClockInfo(at, ReminderNotifier.openApp(context, item.optString("route"), item.optString("id"))), fire)
                canExact(context) -> manager.setExactAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, at, fire)
                else -> manager.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, at, fire)
            }
        } catch (e: SecurityException) {
            Log.w(TAG, "Exact alarm refused, arming inexact: ${e.message}")
            manager.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, at, fire)
        }
    }

    fun cancel(context: Context, id: String) {
        val manager = context.getSystemService(AlarmManager::class.java) ?: return
        manager.cancel(pendingFire(context, id))
    }

    /** Arm every stored reminder that is still ahead (after a reboot or a sync). */
    fun armAll(context: Context) {
        ReminderStore.items(context).forEach { arm(context, it) }
    }

    private fun pendingFire(context: Context, id: String): PendingIntent {
        val intent = Intent(context, ReminderReceiver::class.java)
            .setAction("com.amal.plugins.reminders.FIRE")
            .setData(Uri.parse("amal-reminder://fire/" + Uri.encode(id)))
            .putExtra(EXTRA_ID, id)
        return PendingIntent.getBroadcast(context, id.hashCode(), intent, PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
    }
}
