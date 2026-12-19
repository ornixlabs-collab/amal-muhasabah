package com.amal.plugins.reminders

import org.json.JSONObject

/** What the azan page shows: the texts PHP synced (labels.azan) and the prayer that is due. */
class AzanContent(private val labels: JSONObject, private val item: JSONObject) {
    val prayer: String = item.optString("adhan").takeIf { it in AzanTheme.ALL } ?: "dhuhr"
    val theme: AzanTheme = AzanTheme.ALL.getValue(prayer)

    private val texts: JSONObject = labels.optJSONObject("prayers")?.optJSONObject(prayer) ?: JSONObject()
    private val dua: JSONObject = labels.optJSONObject("dua") ?: JSONObject()

    val name: String = texts.optString("name").ifBlank { item.optString("title") }
    val line: String = texts.optString("line")
    val quote: String = texts.optString("text")
    val source: String = texts.optString("source")
    val time: String = item.textOrEmpty("note")
    val detail: String = item.textOrEmpty("detail")

    val duaArabic: String = dua.optString("ar")
    val duaMeaning: String = dua.optString("text")
    val duaSource: String = dua.optString("source")

    /** The prayer is one of the amal being tracked, so it can be ticked from here. */
    val canTick: Boolean = item.optLong("amal_item_id", 0) > 0

    fun text(key: String, fallback: String): String = labels.optString(key, fallback).ifBlank { fallback }

    private fun JSONObject.textOrEmpty(key: String): String = if (isNull(key)) "" else optString(key)
}

/** A prayer's colours: shade behind the text and buttons, accent for the main button. */
class AzanTheme(val shade: Int, val accent: Int) {
    companion object {
        val ALL: Map<String, AzanTheme> = mapOf(
            "fajr" to AzanTheme(0xFF0C1B30.toInt(), 0xFFF2CBA2.toInt()),
            "dhuhr" to AzanTheme(0xFF0A3A2E.toInt(), 0xFFF3DC9A.toInt()),
            "asr" to AzanTheme(0xFF3A2312.toInt(), 0xFFF4CB74.toInt()),
            "maghrib" to AzanTheme(0xFF2A1226.toInt(), 0xFFFFB870.toInt()),
            "isha" to AzanTheme(0xFF061420.toInt(), 0xFFE3CF98.toInt()),
        )
    }
}
