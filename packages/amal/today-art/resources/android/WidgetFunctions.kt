package com.amal.plugins.today_art

import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse

object WidgetFunctions {

    /** Keep the data PHP sent for the home-screen widgets, then redraw them. */
    class UpdateWidgets(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val json = parameters["data"] as? String ?: return BridgeResponse.error("NO_DATA", "No widget data")
            WidgetData.save(activity, json)
            HomeWidgets.refresh(activity.applicationContext)
            return BridgeResponse.success(mapOf("updated" to true))
        }
    }
}
