package com.amal.plugins.today_art

import android.app.Activity
import android.view.ViewTreeObserver
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.foundation.layout.Box
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.core.view.WindowCompat
import com.nativephp.mobile.ui.nativerender.NativeUINode

/**
 * Light status bar icons for a page whose top is dark in both modes. The
 * loading screen and NativePHP set the icons too, so this looks before each
 * frame that is drawn anyway and puts them back when needed.
 */
object StatusBarRenderer {
    @Suppress("UNUSED_PARAMETER")
    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val window = (LocalContext.current as? Activity)?.window
        val dark = isSystemInDarkTheme()

        DisposableEffect(window, dark) {
            if (window == null) return@DisposableEffect onDispose {}
            val bars = WindowCompat.getInsetsController(window, window.decorView)
            val keep = ViewTreeObserver.OnPreDrawListener {
                if (bars.isAppearanceLightStatusBars) bars.isAppearanceLightStatusBars = false
                true
            }
            bars.isAppearanceLightStatusBars = false
            window.decorView.viewTreeObserver.addOnPreDrawListener(keep)
            onDispose {
                window.decorView.viewTreeObserver.removeOnPreDrawListener(keep)
                bars.isAppearanceLightStatusBars = !dark
            }
        }
        Box(modifier)
    }
}
