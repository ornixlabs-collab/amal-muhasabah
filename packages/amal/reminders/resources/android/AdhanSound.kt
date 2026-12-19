package com.amal.plugins.reminders

import android.content.Context

/**
 * The adhan recording in this build: the author's own when it was there at
 * build time, or else the CC0 one that comes with the source.
 */
object AdhanSound {
    private const val OWN = "amal_adhan"
    private const val BUNDLED = "amal_adhan_cc0"

    fun name(context: Context): String = if (id(context, OWN) != 0) OWN else BUNDLED

    /** Resource id, or 0 when the build has no adhan at all. */
    fun resource(context: Context): Int = id(context, name(context))

    private fun id(context: Context, name: String): Int =
        context.resources.getIdentifier(name, "raw", context.packageName)
}
