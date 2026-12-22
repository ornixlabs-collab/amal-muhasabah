package com.amal.plugins.reminders

import android.content.Context
import android.graphics.Typeface
import org.json.JSONObject
import java.util.Calendar
import java.util.Locale

/** A verse or hadith shown on the alarm page, with its translation and source. */
data class AlarmQuote(val arabic: String, val text: String, val source: String)

/**
 * Everything the alarm page shows, read from what PHP synced (labels.alarm)
 * plus the ringing reminder itself (title, detail, note).
 */
class AlarmContent(private val labels: JSONObject, val item: JSONObject) {
    val style: String = labels.optString("style", STYLE_MIHRAB).takeIf { it in STYLES } ?: STYLE_MIHRAB

    val heading: String get() = text("heading", item.optString("title"))
    val detail: String get() = item.optString("detail").takeUnless { it == "null" }.orEmpty()
    val note: String get() = item.optString("note").takeUnless { it == "null" }.orEmpty()

    val quotes: List<AlarmQuote> by lazy {
        val array = labels.optJSONArray("quotes") ?: return@lazy emptyList()
        (0 until array.length()).mapNotNull { index ->
            array.optJSONObject(index)?.let {
                AlarmQuote(it.optString("ar"), it.optString("text"), it.optString("source"))
            }
        }.filter { it.arabic.isNotBlank() || it.text.isNotBlank() }
    }

    fun text(key: String, fallback: String): String = labels.optString(key, fallback).ifBlank { fallback }

    /** The current time as h:mm in the app's digits (Bengali or Western). */
    fun clock(now: Calendar = Calendar.getInstance()): String {
        val hour = (now.get(Calendar.HOUR) + 11) % 12 + 1
        return localDigits(String.format(Locale.ROOT, "%d:%02d", hour, now.get(Calendar.MINUTE)))
    }

    private fun localDigits(value: String): String {
        val digits = labels.optString("digits", "0123456789")
        if (digits.length != 10) return value
        return value.map { char -> if (char in '0'..'9') digits[char - '0'] else char }.joinToString("")
    }

    companion object {
        const val STYLE_MIHRAB = "mihrab"
        const val STYLE_NIGHT = "night"
        const val STYLE_PULSE = "pulse"
        val STYLES = listOf(STYLE_MIHRAB, STYLE_NIGHT, STYLE_PULSE)

        fun stored(context: Context, item: JSONObject): AlarmContent =
            AlarmContent(ReminderStore.labels(context).optJSONObject("alarm") ?: JSONObject(), item)
    }
}

/** The app's bundled fonts (resources/fonts → assets/fonts), with system fallbacks. */
class AlarmFonts(context: Context) {
    val regular: Typeface = load(context, "NotoSansBengali-Regular", Typeface.DEFAULT)
    val medium: Typeface = load(context, "NotoSansBengali-Medium", Typeface.DEFAULT)
    val semiBold: Typeface = load(context, "NotoSansBengali-SemiBold", Typeface.DEFAULT_BOLD)
    val bold: Typeface = load(context, "NotoSansBengali-Bold", Typeface.DEFAULT_BOLD)
    val arabic: Typeface = load(context, "Amiri-Regular", Typeface.SERIF)

    private fun load(context: Context, name: String, fallback: Typeface): Typeface =
        runCatching { Typeface.createFromAsset(context.assets, "fonts/$name.ttf") }.getOrDefault(fallback)
}

/** The alarm page's palette: the app's emerald and gold. */
object AlarmColors {
    const val NIGHT = 0xFF06251D.toInt()
    const val EMERALD = 0xFF0A3A2E.toInt()
    const val EMERALD_LIGHT = 0xFF0D4A3A.toInt()
    const val GOLD = 0xFFB8913A.toInt()
    const val GOLD_LIGHT = 0xFFE3CF98.toInt()
    const val CREAM = 0xFFFBF8F0.toInt()
    const val MUTED = 0xFFC9D6CF.toInt()
}
