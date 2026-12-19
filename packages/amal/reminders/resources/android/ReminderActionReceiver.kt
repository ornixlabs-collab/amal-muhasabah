package com.amal.plugins.reminders

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import org.json.JSONObject

/**
 * Notification buttons. Done queues the amal for PHP (collected when the
 * app opens) and clears the notification; Snooze shows it again in ten
 * minutes; Stop ends the alarm.
 */
class ReminderActionReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        val id = intent.getStringExtra(ReminderScheduler.EXTRA_ID) ?: return
        handle(context, intent.action, id)
    }

    companion object {
        fun handle(context: Context, action: String?, id: String) {
            ReminderNotifier.cancel(context, id)
            val item = ReminderStore.item(context, id) ?: return

            when (action) {
                ReminderNotifier.ACTION_DONE -> {
                    val amalId = item.optLong("amal_item_id", 0)
                    if (amalId > 0) ReminderStore.queueDone(context, amalId, item.optString("date"))
                }
                ReminderNotifier.ACTION_SNOOZE -> {
                    val snoozeId = if (id.endsWith(ReminderStore.SNOOZED)) id else "$id${ReminderStore.SNOOZED}"
                    val snoozed = JSONObject(item.toString())
                        .put("id", snoozeId)
                        .put("at", System.currentTimeMillis() + ReminderNotifier.SNOOZE_MINUTES * 60_000L)
                    ReminderStore.addItem(context, snoozed)
                    ReminderScheduler.arm(context, snoozed)
                }
            }
        }
    }
}
