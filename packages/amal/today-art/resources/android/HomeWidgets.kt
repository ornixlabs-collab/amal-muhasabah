package com.amal.plugins.today_art

import android.app.AlarmManager
import android.app.PendingIntent
import android.appwidget.AppWidgetManager
import android.appwidget.AppWidgetProvider
import android.content.ComponentName
import android.content.Context
import android.content.Intent
import android.view.View
import android.widget.RemoteViews
import java.time.LocalDate
import java.time.ZoneId

/** Widget A: the next prayer, its countdown and the day's five prayers. */
class PrayerWidget : AppWidgetProvider() {
    override fun onUpdate(context: Context, manager: AppWidgetManager, ids: IntArray) = HomeWidgets.refresh(context)
}

/** Widget C: one line with the next prayer, the time left and today's amal. */
class StripWidget : AppWidgetProvider() {
    override fun onUpdate(context: Context, manager: AppWidgetManager, ids: IntArray) = HomeWidgets.refresh(context)
}

/**
 * Draws both home-screen widgets from the last data the app sent, and wakes
 * itself at the next prayer (or midnight) to move on without the app.
 * Colours and pictures come from day/night resources, so the widgets follow
 * the phone's dark mode by themselves.
 */
object HomeWidgets {
    private const val PRAYERS = 5
    private const val REFRESH_CODE = 7301
    private const val MINUTE = 60_000L

    fun refresh(context: Context) {
        val manager = AppWidgetManager.getInstance(context)
        val prayerIds = manager.getAppWidgetIds(ComponentName(context, PrayerWidget::class.java))
        val stripIds = manager.getAppWidgetIds(ComponentName(context, StripWidget::class.java))
        if (prayerIds.isEmpty() && stripIds.isEmpty()) return

        val now = System.currentTimeMillis()
        val data = WidgetData.load(context)
        val moment = data?.at(now, LocalDate.now(ZoneId.systemDefault()).toString())

        if (prayerIds.isNotEmpty()) manager.updateAppWidget(prayerIds, prayerViews(context, data, moment, now))
        if (stripIds.isNotEmpty()) manager.updateAppWidget(stripIds, stripViews(context, data, moment, now))
        scheduleNext(context, moment, now)
    }

    private fun prayerViews(context: Context, data: WidgetData?, moment: WidgetData.Moment?, now: Long): RemoteViews {
        val views = RemoteViews(context.packageName, res(context, "layout", "amal_widget_prayer"))
        views.setOnClickPendingIntent(id(context, "amal_w_root"), openApp(context))
        if (data == null || moment == null) return showEmpty(context, views)

        val jumuah = moment.day.jumuah?.takeIf { it.isActive(now) }
        views.setTextViewText(id(context, "amal_w_header"), listOf(jumuah?.day ?: "", moment.day.hijri, data.location).filter { it.isNotBlank() }.joinToString(" · "))
        // Friday: the gold mosque, and the part of the day in its cartouche in place of the sun times.
        views.setInt(id(context, "amal_w_root"), "setBackgroundResource", res(context, "drawable", if (jumuah != null) "amal_w_background_jumuah" else "amal_w_background"))
        val part = jumuah?.partAt(now)
        views.setViewVisibility(id(context, "amal_w_badge"), if (part != null) View.VISIBLE else View.GONE)
        views.setViewVisibility(id(context, "amal_w_suntimes"), if (part != null) View.GONE else View.VISIBLE)
        views.setTextViewText(id(context, "amal_w_badge_text"), part?.label ?: "")
        views.setTextViewText(id(context, "amal_w_next_name"), moment.next.name)
        views.setTextViewText(id(context, "amal_w_next_time"), moment.next.time)
        views.setTextViewText(id(context, "amal_w_clock"), clock(data, now))
        // During a prohibited time the countdown line says so, and until when.
        views.setTextViewText(id(context, "amal_w_countdown"), moment.day.prohibitedAt(now)?.label ?: countdown(data, moment, now, words = true))
        views.setTextViewText(id(context, "amal_w_sunrise"), moment.day.sunrise?.time ?: "")
        views.setTextViewText(id(context, "amal_w_sunset"), moment.day.sunset?.time ?: "")
        sky(context, views, moment, now)

        moment.day.prayers.take(PRAYERS).forEachIndexed { index, prayer ->
            val state = when {
                prayer.done -> "done"
                index == moment.nextIndex -> "now"
                else -> "future"
            }
            val isJumuah = prayer.key == "jumuah"
            val node = if (isJumuah && state == "future") "jumuah" else state
            views.setImageViewResource(id(context, "amal_w_node_$index"), res(context, "drawable", "amal_w_node_$node"))
            views.setTextColor(id(context, "amal_w_name_$index"), context.getColor(res(context, "color", if (isJumuah) "amal_w_gold" else "amal_w_ink")))
            views.setImageViewResource(id(context, "amal_w_icon_$index"), res(context, "drawable", "amal_w_icon_${prayer.key}_$state"))
            views.setViewVisibility(id(context, "amal_w_tick_$index"), if (prayer.done) View.VISIBLE else View.GONE)
            views.setTextViewText(id(context, "amal_w_name_$index"), prayer.name)
            views.setTextViewText(id(context, "amal_w_time_$index"), prayer.time)
            views.setContentDescription(id(context, "amal_w_node_$index"), prayer.name + " " + prayer.time)
            if (index < PRAYERS - 1) {
                // The line is gold up to the prayer coming up.
                val reached = index + 1 <= moment.nextIndex
                views.setImageViewResource(id(context, "amal_w_segment_$index"), res(context, "drawable", if (reached) "amal_w_segment_done" else "amal_w_segment_todo"))
            }
        }

        return views
    }

    private fun stripViews(context: Context, data: WidgetData?, moment: WidgetData.Moment?, now: Long): RemoteViews {
        val views = RemoteViews(context.packageName, res(context, "layout", "amal_widget_strip"))
        views.setOnClickPendingIntent(id(context, "amal_w_root"), openApp(context))
        if (data == null || moment == null) return showEmpty(context, views)

        val jumuah = moment.day.jumuah?.takeIf { it.isActive(now) }
        views.setInt(id(context, "amal_w_root"), "setBackgroundResource", res(context, "drawable", if (jumuah != null) "amal_w_background_strip_jumuah" else "amal_w_background_strip"))
        views.setImageViewResource(id(context, "amal_w_icon"), res(context, "drawable", "amal_w_icon_${moment.next.key}_now"))
        views.setTextViewText(id(context, "amal_w_next"), moment.next.name + "  " + moment.next.time)
        // Friday: the sunnah count takes the place of the Hijri date.
        val second = jumuah?.sunnah?.takeIf { it.isNotBlank() } ?: moment.day.hijri
        views.setTextViewText(id(context, "amal_w_hijri"), if (second.isBlank()) "" else "  ·  " + second)
        views.setTextViewText(id(context, "amal_w_countdown"), countdown(data, moment, now, words = false))
        sky(context, views, moment, now)
        val percent = if (moment.day.total > 0) moment.day.done * 100 / moment.day.total else 0
        views.setProgressBar(id(context, "amal_w_progress"), 100, percent, false)
        views.setTextViewText(id(context, "amal_w_amal"), digits(moment.day.done, data) + "/" + digits(moment.day.total, data) + " " + data.amal)

        return views
    }

    /**
     * Time left to the next prayer, rounded up to the minute: "১ ঘণ্টা ১২ মিনিট বাকি"
     * in words, or "১:১২ বাকি" short. Empty once the data has run out.
     */
    private fun countdown(data: WidgetData, moment: WidgetData.Moment, now: Long, words: Boolean): String {
        val left = moment.next.at - now
        if (left <= 0) return ""
        val total = ((left + MINUTE - 1) / MINUTE).toInt()
        val hours = total / 60
        val minutes = total % 60
        val text = when {
            !words -> digits(hours, data) + ":" + digits(minutes, data).padStart(2, digits(0, data).first())
            hours == 0 -> digits(minutes, data) + " " + data.minutes
            minutes == 0 -> digits(hours, data) + " " + data.hours
            else -> digits(hours, data) + " " + data.hours + " " + digits(minutes, data) + " " + data.minutes
        }
        return data.left.replace("%s", text)
    }

    /** The time now as the app shows it: "রাত ১২:০৮ মিনিট", or "12:08 AM" in English. */
    private fun clock(data: WidgetData, now: Long): String {
        val time = java.time.Instant.ofEpochMilli(now).atZone(ZoneId.systemDefault()).toLocalTime()
        if (data.periods.isEmpty()) {
            return time.format(java.time.format.DateTimeFormatter.ofPattern("h:mm a", java.util.Locale.ENGLISH))
        }
        val hour = if (time.hour % 12 == 0) 12 else time.hour % 12
        val period = data.periods.filterKeys { it <= time.hour }.maxByOrNull { it.key }?.value ?: data.periods.values.last()
        val minutes = digits(time.minute, data).padStart(2, digits(0, data).first())

        return listOf(period, digits(hour, data) + ":" + minutes, data.minuteSuffix).filter { it.isNotBlank() }.joinToString(" ")
    }

    /** The sun from sunrise to sunset, the crescent through the night: by the clock, not the theme. */
    private fun sky(context: Context, views: RemoteViews, moment: WidgetData.Moment, now: Long) {
        val sunrise = moment.day.sunrise?.at
        val sunset = moment.day.sunset?.at
        val isDay = sunrise != null && sunset != null && now in sunrise until sunset
        views.setImageViewResource(id(context, "amal_w_sky"), res(context, "drawable", if (isDay) "amal_w_sun" else "amal_w_crescent"))
    }

    private fun showEmpty(context: Context, views: RemoteViews): RemoteViews {
        views.setViewVisibility(id(context, "amal_w_content"), View.GONE)
        views.setViewVisibility(id(context, "amal_w_empty"), View.VISIBLE)
        return views
    }

    /** Bangla digits when the app's texts are Bangla. */
    private fun digits(number: Int, data: WidgetData): String {
        val bangla = data.amal.any { it in '\u0980'..'\u09FF' }
        if (!bangla) return number.toString()
        return number.toString().map { if (it.isDigit()) '\u09E6' + (it - '0') else it }.joinToString("")
    }

    /**
     * Redraw at the start of the next minute, so the countdown in words stays
     * right. The alarm does not wake the phone: while the screen is off it
     * waits, and the widgets catch up when the phone wakes.
     */
    private fun scheduleNext(context: Context, moment: WidgetData.Moment?, now: Long) {
        if (moment == null) return
        val at = (now / MINUTE + 1) * MINUTE + 500
        val alarms = context.getSystemService(AlarmManager::class.java) ?: return
        val intent = Intent(context, PrayerWidget::class.java).setAction(AppWidgetManager.ACTION_APPWIDGET_UPDATE)
        val pending = PendingIntent.getBroadcast(context, REFRESH_CODE, intent, PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
        if (alarms.canScheduleExactAlarms()) {
            alarms.setExact(AlarmManager.RTC, at, pending)
        } else {
            alarms.setWindow(AlarmManager.RTC, at, 15_000, pending)
        }
    }

    private fun openApp(context: Context): PendingIntent {
        val launch = context.packageManager.getLaunchIntentForPackage(context.packageName) ?: Intent().setPackage(context.packageName)
        launch.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_SINGLE_TOP)
        return PendingIntent.getActivity(context, REFRESH_CODE + 1, launch, PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
    }

    private fun id(context: Context, name: String): Int = res(context, "id", name)

    private fun res(context: Context, type: String, name: String): Int = context.resources.getIdentifier(name, type, context.packageName)
}
