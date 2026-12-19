package com.amal.plugins.reminders

import android.app.ActivityManager
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.util.Log

/** An armed reminder is due: show it. */
class ReminderReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        val id = intent.getStringExtra(ReminderScheduler.EXTRA_ID) ?: return
        val item = ReminderStore.item(context, id) ?: return
        ReminderNotifier.show(context, item)

        val isAlarm = item.optString("channel") == "alarm"
        if ((isAlarm || ReminderNotifier.isAzan(context, item)) && isAppInFront()) {
            openPage(context, if (isAlarm) alarmIntent(context, id) else ReminderNotifier.azanIntent(context, id))
        }
    }

    /**
     * Android only opens a full-screen alarm by itself while the phone is
     * locked or asleep; while someone is using it, it shows a heads-up
     * instead. When that someone is in this app, open the alarm page
     * directly, as alarm-clock apps do.
     */
    private fun isAppInFront(): Boolean {
        val state = ActivityManager.RunningAppProcessInfo()
        ActivityManager.getMyMemoryState(state)
        return state.importance <= ActivityManager.RunningAppProcessInfo.IMPORTANCE_FOREGROUND
    }

    private fun alarmIntent(context: Context, id: String): Intent =
        Intent(context, AlarmActivity::class.java)
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_NEW_DOCUMENT)
            .putExtra(ReminderScheduler.EXTRA_ID, id)

    private fun openPage(context: Context, page: Intent) {
        try {
            context.startActivity(page)
        } catch (e: Exception) {
            Log.w("AmalReminders", "Full-screen page not opened: ${e.message}")
        }
    }
}
