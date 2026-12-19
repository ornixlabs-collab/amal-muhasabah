package com.amal.plugins.today_art

import android.animation.ValueAnimator
import androidx.compose.animation.core.CubicBezierEasing
import androidx.compose.animation.core.FiniteAnimationSpec
import androidx.compose.animation.core.snap
import androidx.compose.animation.core.tween
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.remember
import androidx.compose.ui.graphics.Color
import com.nativephp.mobile.ui.nativerender.NativeUINode

/** Quick start, long soft landing. */
internal val SOFT = CubicBezierEasing(0.22f, 1f, 0.36f, 1f)

/** False when the app ("moving") or the phone asks for no movement. */
@Composable
internal fun NativeUINode.moves(): Boolean {
    val phone = remember { ValueAnimator.areAnimatorsEnabled() }
    return phone && props.getBool("moving", true)
}

internal fun <T> glide(moves: Boolean, ms: Int): FiniteAnimationSpec<T> = if (moves) tween(ms, easing = SOFT) else snap()

/** The colour of a "#light|#dark" pair for the current mode. */
@Composable
internal fun NativeUINode.color(name: String): Color = colorOf(props.getString(name), isSystemInDarkTheme())

internal fun colorOf(pair: String, dark: Boolean): Color {
    if (pair.isEmpty()) return Color.Transparent
    val hex = if (dark) pair.substringAfter('|') else pair.substringBefore('|')
    return runCatching { Color(android.graphics.Color.parseColor(hex)) }.getOrDefault(Color.Transparent)
}
