package com.amal.plugins.today_art

import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.tween
import androidx.compose.foundation.Canvas
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Rect
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.drawscope.DrawScope
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.graphics.drawscope.scale
import com.nativephp.mobile.ui.nativerender.NativeUINode
import kotlin.math.PI
import kotlin.math.abs
import kotlin.math.cos

/**
 * The moon as it looks on a Hijri day, framed like a manuscript heading:
 * a hairline and a four-pointed star on each side. The moon fades in and
 * the hairlines draw outwards once, then it rests.
 */
object MoonRenderer {
    private const val SYNODIC_DAYS = 29.53f
    private const val ENTER_MS = 900
    private const val MOON = 13f
    private const val STAR = 5f
    private const val GAP = 8f

    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val day = node.props.getFloat("day", 1f).coerceIn(1f, 30f)
        val lit = node.color("lit")
        val dark = node.color("dark")
        val gold = node.color("gold")
        val moves = node.moves()
        val shown = remember { Animatable(if (moves) 0f else 1f) }
        LaunchedEffect(Unit) { if (moves) shown.animateTo(1f, tween(ENTER_MS, easing = SOFT)) }

        Canvas(modifier) {
            val dp = density
            val mid = center
            val moonRadius = MOON * dp
            val starAt = moonRadius + (GAP + STAR) * dp
            val lineFrom = starAt + (STAR + GAP) * dp
            val lineTo = lineFrom + (size.width / 2 - lineFrom) * shown.value

            for (side in listOf(-1f, 1f)) {
                drawLine(
                    Brush.horizontalGradient(
                        if (side < 0) listOf(gold.copy(alpha = 0f), gold) else listOf(gold, gold.copy(alpha = 0f)),
                        startX = mid.x + side * lineTo, endX = mid.x + side * lineFrom,
                    ),
                    Offset(mid.x + side * lineFrom, mid.y), Offset(mid.x + side * lineTo, mid.y), dp,
                )
                drawStar(Offset(mid.x + side * starAt, mid.y), STAR * dp, gold)
            }

            drawCircle(gold.copy(alpha = 0.45f * shown.value), moonRadius + 1.5f * dp, mid, style = Stroke(dp))
            drawCircle(dark.copy(alpha = shown.value), moonRadius, mid)
            drawPath(litPart(day, mid, moonRadius), lit.copy(alpha = shown.value))
        }
    }

    /** The lit part: half the disc on the sunward side, closed by the terminator's half ellipse. */
    private fun litPart(day: Float, mid: Offset, radius: Float): Path {
        val age = (day - 0.5f) / SYNODIC_DAYS
        val lit = ((1 - cos(2 * PI * age)) / 2).toFloat()
        val waxing = age <= 0.5f
        val bulge = radius * abs(1 - 2 * lit)
        val disc = Rect(mid, radius)
        val terminator = Rect(mid.x - bulge, mid.y - radius, mid.x + bulge, mid.y + radius)

        return Path().apply {
            // Lit on the right while waxing, on the left while waning.
            arcTo(disc, -90f, if (waxing) 180f else -180f, true)
            val throughDark = lit >= 0.5f
            val sweep = if (waxing == throughDark) 180f else -180f
            arcTo(terminator, 90f, sweep, false)
            close()
        }
    }

    private fun DrawScope.drawStar(at: Offset, reach: Float, color: Color) {
        val short = reach * 0.28f
        val star = Path().apply {
            moveTo(at.x, at.y - reach)
            lineTo(at.x + short, at.y - short)
            lineTo(at.x + reach, at.y)
            lineTo(at.x + short, at.y + short)
            lineTo(at.x, at.y + reach)
            lineTo(at.x - short, at.y + short)
            lineTo(at.x - reach, at.y)
            lineTo(at.x - short, at.y - short)
            close()
        }
        drawPath(star, color)
    }
}
