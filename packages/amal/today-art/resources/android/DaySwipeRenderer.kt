package com.amal.plugins.today_art

import android.graphics.Typeface
import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.Spring
import androidx.compose.animation.core.spring
import androidx.compose.animation.core.tween
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.gestures.awaitEachGesture
import androidx.compose.foundation.gestures.awaitFirstDown
import androidx.compose.foundation.gestures.awaitHorizontalTouchSlopOrCancellation
import androidx.compose.foundation.gestures.horizontalDrag
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.offset
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.rememberUpdatedState
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clipToBounds
import androidx.compose.ui.draw.scale
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.hapticfeedback.HapticFeedbackType
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.input.pointer.positionChange
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalDensity
import androidx.compose.ui.platform.LocalHapticFeedback
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.unit.IntOffset
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.nativephp.mobile.ui.nativerender.NativeElementBridge
import com.nativephp.mobile.ui.nativerender.NativeUINode
import com.nativephp.mobile.ui.nativerender.NodeView
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import kotlin.math.abs
import kotlin.math.min
import kotlin.math.roundToInt

/**
 * Swipes between days. While a finger drags sideways the page follows a
 * little and an indicator slides in from the edge it is pulled from: a
 * round arrow with the day it leads to. Past the trigger it turns gold with
 * a light tick; let go there and the page slides out, `on_swipe` gets
 * "right" (the day before) or "left" (the day after), and the new day
 * slides in from that side. A day change made any other way (the header's
 * arrows, back to today) slides in the same way.
 *
 * Props: day (Y-m-d shown), older / newer (whether there is a day that
 * way), prev / next (the indicator's text), moving, on_swipe.
 */
object DaySwipeRenderer {
    private const val TRIGGER_DP = 72f
    private const val MAX_DP = 112f
    private const val BLOCKED_DP = 22f
    private const val FOLLOW = 0.35f
    private const val SLIDE = 0.2f
    private const val OUT_MS = 150
    private const val IN_MS = 380
    private const val WAIT_MS = 1200L

    private val GOLD = Color(0xFFFFDF85)
    private val INK = Color(0xFF0B3A2E)
    private val GLASS = Color(0xCC0B2E26)

    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val p = node.props
        val day = p.getString("day")
        val older = !p.has("older") || p.getBool("older")
        val newer = p.getBool("newer")
        val prevText = p.getString("prev")
        val nextText = p.getString("next")
        val callback = p.getCallbackId("on_swipe")
        val moves = node.moves()
        val density = LocalDensity.current.density
        val haptic = LocalHapticFeedback.current
        val scope = rememberCoroutineScope()
        val context = LocalContext.current
        val font = remember {
            val face = runCatching { Typeface.createFromAsset(context.assets, "fonts/AnekBangla-SemiBold.ttf") }.getOrDefault(Typeface.DEFAULT_BOLD)
            FontFamily(androidx.compose.ui.text.font.Typeface(face))
        }

        val pull = remember { Animatable(0f) }
        val shift = remember { Animatable(0f) }
        val fade = remember { Animatable(1f) }
        var shownDay by remember { mutableStateOf(day) }
        var armed by remember { mutableStateOf(false) }
        var waiting by remember { mutableIntStateOf(0) }
        val canOlder by rememberUpdatedState(older)
        val canNewer by rememberUpdatedState(newer)
        val prevNow by rememberUpdatedState(prevText)
        val nextNow by rememberUpdatedState(nextText)
        // The day the indicator names, fixed for the whole pull and its way back.
        var label by remember { mutableStateOf("") }

        // A new day: it comes in from the side it lies on.
        LaunchedEffect(day) {
            if (day == shownDay) return@LaunchedEffect
            val fromLeft = day < shownDay
            shownDay = day
            waiting = 0
            pull.snapTo(0f)
            if (!moves) {
                shift.snapTo(0f)
                fade.snapTo(1f)
                return@LaunchedEffect
            }
            shift.snapTo(if (fromLeft) -SLIDE else SLIDE)
            fade.snapTo(0f)
            launch { fade.animateTo(1f, tween(IN_MS - 120)) }
            shift.animateTo(0f, tween(IN_MS, easing = SOFT))
        }

        // A swipe no new day answered: the page comes back.
        LaunchedEffect(waiting) {
            if (waiting == 0) return@LaunchedEffect
            delay(WAIT_MS)
            launch { fade.animateTo(1f, tween(200)) }
            shift.animateTo(0f, tween(300, easing = SOFT))
            waiting = 0
        }

        Box(
            modifier.clipToBounds().pointerInput(callback) {
                awaitEachGesture {
                    val down = awaitFirstDown(requireUnconsumed = false)
                    var dragged = 0f
                    val start = awaitHorizontalTouchSlopOrCancellation(down.id) { change, over ->
                        change.consume()
                        dragged = over
                    } ?: return@awaitEachGesture
                    armed = false
                    val follow = { amount: Float ->
                        val dp = amount / density
                        val open = (dp > 0 && canOlder) || (dp < 0 && canNewer)
                        val eased = resist(dp, open)
                        label = if (dp > 0) prevNow else nextNow
                        scope.launch { pull.snapTo(eased) }
                        val past = open && abs(eased) >= TRIGGER_DP
                        if (past != armed) {
                            armed = past
                            if (past) haptic.performHapticFeedback(HapticFeedbackType.TextHandleMove)
                        }
                    }
                    follow(dragged)
                    horizontalDrag(start.id) { change ->
                        dragged += change.positionChange().x
                        change.consume()
                        follow(dragged)
                    }
                    val toward = pull.value
                    if (armed && callback != 0) {
                        val before = toward > 0
                        waiting++
                        NativeElementBridge.sendTextChangeEvent(callback, node.id, if (before) "right" else "left")
                        scope.launch {
                            launch { pull.animateTo(0f, tween(OUT_MS + 60)) }
                            if (moves) {
                                launch { fade.animateTo(0f, tween(OUT_MS)) }
                                shift.animateTo(if (before) SLIDE else -SLIDE, tween(OUT_MS))
                            }
                        }
                    } else {
                        scope.launch { pull.animateTo(0f, spring(Spring.DampingRatioMediumBouncy, Spring.StiffnessMedium)) }
                    }
                    armed = false
                }
            }
        ) {
            Box(
                Modifier.fillMaxSize().graphicsLayer {
                    translationX = shift.value * size.width + pull.value * density * FOLLOW
                    alpha = fade.value
                }
            ) {
                node.children.forEach { NodeView(node = it) }
            }
            val toward = pull.value
            if (abs(toward) > 2f) {
                val before = toward > 0
                Indicator(
                    progress = min(abs(toward) / TRIGGER_DP, 1f),
                    armed = abs(toward) >= TRIGGER_DP && ((before && older) || (!before && newer)),
                    before = before,
                    text = label,
                    font = font,
                    modifier = Modifier.align(if (before) Alignment.CenterStart else Alignment.CenterEnd),
                )
            }
        }
    }

    /** Free up to the trigger, heavier past it; little give where there is no day. */
    private fun resist(dp: Float, open: Boolean): Float {
        val sign = if (dp < 0) -1f else 1f
        val reach = abs(dp)
        if (!open) return sign * min(reach * 0.2f, BLOCKED_DP)
        val eased = if (reach <= TRIGGER_DP) reach else TRIGGER_DP + (reach - TRIGGER_DP) * 0.35f
        return sign * min(eased, MAX_DP)
    }

    @Composable
    private fun Indicator(progress: Float, armed: Boolean, before: Boolean, text: String, font: FontFamily, modifier: Modifier) {
        if (text.isEmpty()) return
        val travel = (-56f + 72f * progress)
        val side = if (before) travel else -travel
        Column(
            modifier
                .offset { IntOffset((side * density).roundToInt(), (-60 * density).roundToInt()) }
                .graphicsLayer { alpha = progress },
            horizontalAlignment = if (before) Alignment.Start else Alignment.End,
        ) {
            Box(
                Modifier
                    .size(48.dp)
                    .scale(if (armed) 1.06f else 0.86f + 0.14f * progress)
                    .background(if (armed) GOLD else GLASS, CircleShape)
                    .border(1.5.dp, GOLD.copy(alpha = if (armed) 1f else 0.7f), CircleShape),
                contentAlignment = Alignment.Center,
            ) {
                Canvas(Modifier.size(20.dp)) {
                    val ink = if (armed) INK else GOLD
                    val w = size.width
                    val h = size.height
                    val tip = if (before) w * 0.3f else w * 0.7f
                    val back = if (before) w * 0.62f else w * 0.38f
                    drawLine(ink, Offset(back, h * 0.18f), Offset(tip, h * 0.5f), 2.4f * density, StrokeCap.Round)
                    drawLine(ink, Offset(tip, h * 0.5f), Offset(back, h * 0.82f), 2.4f * density, StrokeCap.Round)
                }
            }
            Text(
                text,
                color = if (armed) INK else Color.White,
                fontFamily = font,
                fontSize = 12.sp,
                modifier = Modifier
                    .padding(top = 8.dp)
                    .background(if (armed) GOLD else GLASS, RoundedCornerShape(12.dp))
                    .padding(horizontal = 10.dp, vertical = 4.dp),
            )
        }
    }
}
