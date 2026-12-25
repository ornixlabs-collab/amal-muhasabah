package com.amal.plugins.today_art

import android.graphics.Typeface
import androidx.compose.animation.AnimatedContent
import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.LinearEasing
import androidx.compose.animation.core.Spring
import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.animation.core.spring
import androidx.compose.animation.core.tween
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.slideInVertically
import androidx.compose.animation.slideOutVertically
import androidx.compose.animation.togetherWith
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableFloatStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.unit.sp
import com.nativephp.mobile.ui.nativerender.NativeUINode
import kotlinx.coroutines.launch

/**
 * The adhkar tap counter: the design's gold disc in a soft halo. Each count
 * sends a ripple out like a drop in still water, breathes a glow and rolls
 * the number up; at the target the number gives way to a drawn tick.
 */
object CounterRenderer {
    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        // Pages of a pager can hand a slot to another dhikr: keep each one's state apart.
        androidx.compose.runtime.key(node.id) { Content(node, modifier) }
    }

    @Composable
    private fun Content(node: NativeUINode, modifier: Modifier) {
        val moves = node.moves()
        val count = node.props.getFloat("count").coerceAtLeast(0f)
        val target = node.props.getFloat("target", 1f).coerceAtLeast(1f)
        val done = count >= target
        val label = node.props.getString("label")
        val gold = node.color("gold")
        val goldDeep = node.color("deep")
        val ink = node.color("ink")

        val filled by animateFloatAsState(
            (count / target).coerceIn(0f, 1f),
            if (moves) spring(dampingRatio = 0.8f, stiffness = Spring.StiffnessLow) else tween(0),
            label = "filled",
        )
        val finish by animateFloatAsState(if (done) 1f else 0f, glide(moves, 420), label = "finish")
        val ripple = remember { Animatable(1f) }
        val glow = remember { Animatable(0f) }
        var last by remember { mutableFloatStateOf(count) }

        LaunchedEffect(count) {
            val rose = count > last
            last = count
            if (!rose || !moves) return@LaunchedEffect
            glow.snapTo(1f)
            ripple.snapTo(0f)
            launch { ripple.animateTo(1f, tween(900, easing = SOFT)) }
            launch { glow.animateTo(0f, tween(1100, easing = LinearEasing)) }
        }

        val context = LocalContext.current
        val font = remember {
            val face = runCatching { Typeface.createFromAsset(context.assets, "fonts/AnekBangla-Bold.ttf") }.getOrDefault(Typeface.DEFAULT_BOLD)
            FontFamily(androidx.compose.ui.text.font.Typeface(face))
        }

        Box(modifier, contentAlignment = Alignment.Center) {
            Canvas(Modifier.fillMaxSize()) {
                val outer = size.minDimension / 2
                // A soft swell as the count is reached, settling back.
                val disc = outer * 0.72f * (1f + 0.06f * kotlin.math.sin(Math.PI.toFloat() * finish))
                val halo = 6f * density

                // Soft glow that breathes out after each count.
                if (glow.value > 0f) {
                    drawCircle(Brush.radialGradient(listOf(gold.copy(alpha = 0.35f * glow.value), gold.copy(alpha = 0f)), center, outer), outer)
                }

                // Ripple: a thin ring that widens from the disc and fades.
                if (ripple.value < 1f) {
                    val r = disc + halo + (outer - disc - halo) * ripple.value
                    drawCircle(gold.copy(alpha = (1f - ripple.value) * 0.6f), r, style = Stroke(density + 1.5f * density * (1f - ripple.value)))
                }

                // The design's halo ring, filling a little brighter as the count grows.
                drawCircle(gold.copy(alpha = 0.2f + 0.15f * filled), disc + halo / 2, style = Stroke(halo))

                // Gold disc, lit from above.
                drawCircle(
                    Brush.radialGradient(listOf(gold, goldDeep), center - Offset(0f, disc * 0.3f), disc * 1.35f),
                    disc,
                )

                // Tick, drawn when the count is reached.
                val tick = ((finish - 0.2f) / 0.8f).coerceIn(0f, 1f)
                if (tick > 0f) {
                    val s = disc / 12f
                    val a = center + Offset(-5f * s, 0f)
                    val b = center + Offset(-1.5f * s, 3.8f * s)
                    val c = center + Offset(5.5f * s, -4f * s)
                    val path = Path().apply {
                        moveTo(a.x, a.y)
                        val first = (tick * 2.2f).coerceAtMost(1f)
                        val mid = a + (b - a) * first
                        lineTo(mid.x, mid.y)
                        if (tick > 0.45f) {
                            val second = ((tick - 0.45f) / 0.55f).coerceIn(0f, 1f)
                            val end = b + (c - b) * second
                            lineTo(end.x, end.y)
                        }
                    }
                    drawPath(path, ink, style = Stroke(1.6f * s, cap = StrokeCap.Round, join = androidx.compose.ui.graphics.StrokeJoin.Round))
                }
            }

            if (!done) {
                AnimatedContent(
                    targetState = label,
                    transitionSpec = {
                        if (moves) {
                            (slideInVertically(tween(320, easing = SOFT)) { it / 2 } + fadeIn(tween(320)))
                                .togetherWith(slideOutVertically(tween(260)) { -it / 2 } + fadeOut(tween(200)))
                        } else {
                            fadeIn(tween(0)).togetherWith(fadeOut(tween(0)))
                        }
                    },
                    label = "count",
                ) { text ->
                    val long = text.length > 3
                    Text(text, color = ink, fontFamily = font, fontSize = if (long) 18.sp else 30.sp)
                }
            }
        }
    }
}
