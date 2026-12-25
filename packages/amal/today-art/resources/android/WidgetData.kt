package com.amal.plugins.today_art

import android.content.Context
import org.json.JSONObject

/** One of the five prayers as the app sent it. */
data class WidgetPrayer(val key: String, val name: String, val time: String, val at: Long, val done: Boolean)

/** A time of day as the app sent it: shown text and its moment. */
data class WidgetTime(val time: String, val at: Long)

/** A prohibited time for salah as the app sent it, with its words ready. */
data class WidgetWindow(val label: String, val start: Long, val end: Long)

/** What a Friday adds, as the app sent it: its name, the sunnah count and the parts of the day. */
data class WidgetJumuah(val day: String, val sunnah: String, val start: Long, val end: Long, val parts: List<WidgetWindow>) {
    /** Like the Islamic day, the look runs from Thursday's Maghrib until Friday's. */
    fun isActive(now: Long): Boolean = now >= start && now < end

    /** The part of the day at [now], if any. */
    fun partAt(now: Long): WidgetWindow? = parts.firstOrNull { now >= it.start && now < it.end }
}

/** One day as the app sent it. */
data class WidgetDay(val date: String, val hijri: String, val done: Int, val total: Int, val sunrise: WidgetTime?, val sunset: WidgetTime?, val prayers: List<WidgetPrayer>, val prohibited: List<WidgetWindow> = emptyList(), val jumuah: WidgetJumuah? = null) {
    /** The window open at [now], if any. */
    fun prohibitedAt(now: Long): WidgetWindow? = prohibited.firstOrNull { now >= it.start && now < it.end }
}

/**
 * The last data the app gave the widgets (today and tomorrow), and what to
 * show from it at a given moment: the day on show and the prayer coming up.
 */
data class WidgetData(
    val location: String,
    val left: String,
    val amal: String,
    val hours: String,
    val minutes: String,
    /** Words for the parts of the day by starting hour; empty in English. */
    val periods: Map<Int, String>,
    val minuteSuffix: String,
    val days: List<WidgetDay>,
) {

    /** What the widgets show at [now]. */
    data class Moment(val day: WidgetDay, val next: WidgetPrayer, val previousAt: Long, val nextIndex: Int)

    fun at(now: Long, today: String): Moment? {
        val day = days.firstOrNull { it.date == today } ?: days.lastOrNull { it.date < today } ?: days.firstOrNull() ?: return null
        val all = days.flatMap { it.prayers }.sortedBy { it.at }
        val next = all.firstOrNull { it.at > now } ?: return Moment(day, day.prayers.last(), day.prayers.last().at, day.prayers.size)
        val previousAt = all.lastOrNull { it.at <= now }?.at ?: (next.at - 6 * HOUR)
        val index = day.prayers.indexOfFirst { it.at == next.at }.let { if (it < 0) day.prayers.size else it }

        return Moment(day, next, previousAt, index)
    }

    companion object {
        private const val PREFS = "amal_home_widgets"
        private const val KEY = "data"
        private const val HOUR = 3_600_000L

        fun save(context: Context, json: String) {
            context.getSharedPreferences(PREFS, Context.MODE_PRIVATE).edit().putString(KEY, json).apply()
        }

        fun load(context: Context): WidgetData? {
            val json = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE).getString(KEY, null) ?: return null

            return runCatching { parse(JSONObject(json)) }.getOrNull()
        }

        private fun time(json: JSONObject?): WidgetTime? =
            json?.takeIf { it.has("at") }?.let { WidgetTime(it.optString("time"), it.getLong("at")) }

        private fun parse(root: JSONObject): WidgetData {
            val days = root.getJSONArray("days")

            return WidgetData(
                location = root.optString("location"),
                left = root.optString("left", "%s"),
                amal = root.optString("amal"),
                hours = root.optString("hours", "h"),
                minutes = root.optString("minutes", "min"),
                periods = root.optJSONObject("periods")?.let { json -> json.keys().asSequence().mapNotNull { key -> key.toIntOrNull()?.let { it to json.getString(key) } }.toMap() } ?: emptyMap(),
                minuteSuffix = root.optString("minute_suffix"),
                days = (0 until days.length()).map { index ->
                    val day = days.getJSONObject(index)
                    val prayers = day.getJSONArray("prayers")
                    val windows = day.optJSONArray("prohibited")
                    val jumuah = day.optJSONObject("jumuah")
                    WidgetDay(
                        date = day.getString("date"),
                        hijri = day.optString("hijri"),
                        done = day.optInt("done"),
                        total = day.optInt("total"),
                        sunrise = time(day.optJSONObject("sunrise")),
                        sunset = time(day.optJSONObject("sunset")),
                        prayers = (0 until prayers.length()).map { p ->
                            val prayer = prayers.getJSONObject(p)
                            WidgetPrayer(prayer.getString("key"), prayer.optString("name"), prayer.optString("time"), prayer.getLong("at"), prayer.optBoolean("done"))
                        },
                        prohibited = (0 until (windows?.length() ?: 0)).map { w ->
                            val window = windows!!.getJSONObject(w)
                            WidgetWindow(window.optString("label"), window.getLong("start"), window.getLong("end"))
                        },
                        jumuah = jumuah?.let { json ->
                            val parts = json.optJSONArray("parts")
                            WidgetJumuah(
                                day = json.optString("day"),
                                sunnah = json.optString("sunnah"),
                                start = json.optLong("start"),
                                end = json.optLong("end"),
                                parts = (0 until (parts?.length() ?: 0)).map { p ->
                                    val part = parts!!.getJSONObject(p)
                                    WidgetWindow(part.optString("label"), part.getLong("start"), part.getLong("end"))
                                },
                            )
                        },
                    )
                },
            )
        }
    }
}
