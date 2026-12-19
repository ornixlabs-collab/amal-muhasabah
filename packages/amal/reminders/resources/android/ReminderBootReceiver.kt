package com.amal.plugins.reminders

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent

/**
 * Android forgets alarms on reboot and app update, and a clock or timezone
 * change can move them: arm everything still ahead again. Prayer times
 * themselves are recalculated by PHP the next time the app opens.
 */
class ReminderBootReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        ReminderScheduler.armAll(context)
    }
}
