package com.amal.plugins.splash

import android.content.Context
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse

object SplashFunctions {
    private const val PREFS = "amal_splash"
    private const val STILL = "still"

    class KeepStill(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val still = parameters["still"] as? Boolean ?: false
            activity.getSharedPreferences(PREFS, Context.MODE_PRIVATE).edit().putBoolean(STILL, still).apply()
            return BridgeResponse.success(mapOf("still" to still))
        }
    }

    fun isStill(context: Context): Boolean =
        context.getSharedPreferences(PREFS, Context.MODE_PRIVATE).getBoolean(STILL, false)
}
