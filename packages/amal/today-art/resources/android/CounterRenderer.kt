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
import androidx.compose.ui.graphics.drawscope.rotate
import androidx.compose.ui.graphics.lerp
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.unit.sp
import com.nativephp.mobile.ui.nativerender.NativeUINode
import kotlinx.coroutines.launch
import kotlin.math.PI
import kotlin.math.cos
import kotlin.math.min
import kotlin.math.sin

/**
 * The adhkar tap counter. A gold disc inside a ring of beads (or a smooth
 * arc past 33). Each count lights the next bead, sends a soft ripple out
 * like a drop in still water and rolls the number up. At the target the
 * disc turns emerald, a tick draws itself and an eight-point star blooms
 * behind it.
 */
object CounterRenderer {
    private const val MAX_BEADS = 33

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
        val goldDeep = node.color("gold_deep")
        val ink = node.color("ink")
        val primary = node.color("primary")
        val onPrimary = node.color("on_primary")
        val line = node.color("line")

        val filled by animateFloatAsState(
            (count / target).coerceIn(0f, 1f),
            if (moves) spring(dampingRatio = 0.8f, stiffness = Spring.StiffnessLow) else tween(0),
            label = "filled",
        )
        val finish by animateFloatAsState(if (done) 1f else 0f, glide(moves, 900), label = "finish")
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
                val beadRing = outer * 0.86f
                val disc = outer * 0.66f

                // Halo that breathes out after each count, and stays warm when done.
                val halo = (glow.value * 0.35f + finish * 0.25f).coerceIn(0f, 0.6f)
                if (halo > 0f) {
                    drawCircle(Brush.radialGradient(listOf(gold.copy(alpha = halo), gold.copy(alpha = 0f)), center, outer), outer)
                }

                // Ripple: a thin ring that widens from the disc and fades.
                if (ripple.value < 1f) {
                    val r = disc + (outer - disc) * ripple.value
                    drawCircle(gold.copy(alpha = (1f - ripple.value) * 0.7f), r, style = Stroke(2f * density * (1f - ripple.value) + density))
                }

                // Eight-point star blooming behind the disc when finished.
                if (finish > 0f) {
                    val star = disc * (1f + 0.22f * finish)
                    rotate(45f * finish) {
                        for (turn in listOf(0f, 45f)) {
                            rotate(turn) {
                                drawRect(
                                    gold.copy(alpha = 0.55f * finish),
                                    topLeft = center - Offset(star * 0.8f, star * 0.8f),
                                    size = androidx.compose.ui.geometry.Size(star * 1.6f, star * 1.6f),
                                    style = Stroke(1.5f * density),
                                )
                            }
                        }
                    }
                }

                // Progress: beads for small counts, a smooth arc for large ones.
                val total = target.toInt()
                if (total in 2..MAX_BEADS) {
                    val bead = min(outer * 0.07f, (2f * PI.toFloat() * beadRing / total) * 0.28f)
                    val lit = filled * total
                    for (i in 0 until total) {
                        val angle = (-90f + 360f * i / total) * (PI.toFloat() / 180f)
                        val at = center + Offset(cos(angle) * beadRing, sin(angle) * beadRing)
                        val on = (lit - i).coerceIn(0f, 1f)
                        drawCircle(line, bead, at)
                        if (on > 0f) drawCircle(gold, bead * (0.6f + 0.4f * on) * (1f + 0.25f * (1f - on)), at)
                    }
                } else if (total > MAX_BEADS) {
                    val stroke = Stroke(outer * 0.07f, cap = StrokeCap.Round)
                    val arcSize = androidx.compose.ui.geometry.Size(beadRing * 2, beadRing * 2)
                    val corner = center - Offset(beadRing, beadRing)
                    drawArc(line, 0f, 360f, false, corner, arcSize, style = stroke)
                    if (filled > 0f) drawArc(gold, -90f, 360f * filled, false, corner, arcSize, style = stroke)
                }

                // The disc: gold with a light top, warming to emerald when done.
                val top = lerp(gold, primary, finish)
                val bottom = lerp(goldDeep, primary, finish)
                drawCircle(Brush.verticalGradient(listOf(top, bottom), center.y - disc, center.y + disc), disc)
                drawCircle(androidx.compose.ui.graphics.Color.White.copy(alpha = 0.18f * (1f - finish)), disc * 0.92f, center - Offset(0f, disc * 0.06f), style = Stroke(density))

                // Tick, drawn after the disc has turned.
                val tick = ((finish - 0.4f) / 0.6f).coerceIn(0f, 1f)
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
                    drawPath(path, onPrimary, style = Stroke(1.6f * s, cap = StrokeCap.Round, join = androidx.compose.ui.graphics.StrokeJoin.Round))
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
