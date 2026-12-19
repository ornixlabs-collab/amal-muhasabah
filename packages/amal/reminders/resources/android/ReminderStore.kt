package com.amal.plugins.reminders

import android.content.Context
import org.json.JSONArray
import org.json.JSONObject

/**
 * The phone's own copy of what PHP planned, so receivers can show a
 * reminder and re-arm everything after a reboot with no PHP running.
 * Also queues the Done buttons pressed until PHP collects them.
 */
object ReminderStore {
    /** Ends the id of a reminder put off from its notification or page. */
    const val SNOOZED = "~snooze"
    private const val FIRED_KEPT_MS = 24 * 60 * 60_000L
    private const val PREFS = "amal_reminders"
    private const val ITEMS = "items"
    private const val LABELS = "labels"
    private const val INBOX = "inbox"

    private fun prefs(context: Context) = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)

    fun saveItems(context: Context, items: JSONArray) {
        prefs(context).edit().putString(ITEMS, items.toString()).apply()
    }

    fun items(context: Context): List<JSONObject> {
        val raw = prefs(context).getString(ITEMS, "[]") ?: "[]"
        val array = runCatching { JSONArray(raw) }.getOrDefault(JSONArray())
        return (0 until array.length()).mapNotNull { array.optJSONObject(it) }
    }

    /**
     * What a new plan must not drop: a snooze still to ring, and what rang
     * in the last day, whose notification may still be waiting for Done.
     */
    fun keptOnSync(context: Context, plannedIds: Set<String>): List<JSONObject> {
        val now = System.currentTimeMillis()
        return items(context).filter { item ->
            val id = item.optString("id")
            val at = item.optLong("at")
            id !in plannedIds && if (at > now) id.endsWith(SNOOZED) else at > now - FIRED_KEPT_MS
        }
    }

    fun item(context: Context, id: String): JSONObject? = items(context).firstOrNull { it.optString("id") == id }

    /** Keep a snoozed copy so it survives a reboot too. */
    fun addItem(context: Context, item: JSONObject) {
        val kept = items(context).filter { it.optString("id") != item.optString("id") }
        saveItems(context, JSONArray(kept + item))
    }

    fun saveLabels(context: Context, labels: JSONObject) {
        prefs(context).edit().putString(LABELS, labels.toString()).apply()
    }

    fun labels(context: Context): JSONObject =
        runCatching { JSONObject(prefs(context).getString(LABELS, "{}") ?: "{}") }.getOrDefault(JSONObject())

    fun label(context: Context, key: String, fallback: String): String =
        labels(context).optString(key, fallback).ifBlank { fallback }

    fun channelName(context: Context, channel: String, fallback: String): String {
        val labels = runCatching { JSONObject(prefs(context).getString(LABELS, "{}") ?: "{}") }.getOrDefault(JSONObject())
        return labels.optJSONObject("channels")?.optString(channel, fallback)?.ifBlank { fallback } ?: fallback
    }

    @Synchronized
    fun queueDone(context: Context, amalItemId: Long, date: String) {
        val inbox = runCatching { JSONArray(prefs(context).getString(INBOX, "[]") ?: "[]") }.getOrDefault(JSONArray())
        inbox.put(JSONObject().put("amal_item_id", amalItemId).put("date", date))
        prefs(context).edit().putString(INBOX, inbox.toString()).apply()
    }

    @Synchronized
    fun drain(context: Context): List<Map<String, Any>> {
        val inbox = runCatching { JSONArray(prefs(context).getString(INBOX, "[]") ?: "[]") }.getOrDefault(JSONArray())
        prefs(context).edit().putString(INBOX, "[]").apply()
        return (0 until inbox.length()).mapNotNull { index ->
            inbox.optJSONObject(index)?.let { mapOf("amal_item_id" to it.optLong("amal_item_id"), "date" to it.optString("date")) }
        }
    }
}
