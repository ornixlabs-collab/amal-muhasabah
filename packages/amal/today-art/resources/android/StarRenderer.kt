package com.amal.plugins.today_art

import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.animation.core.tween
import androidx.compose.foundation.Canvas
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.StrokeJoin
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.graphics.drawscope.clipPath
import androidx.compose.ui.graphics.drawscope.withTransform
import com.nativephp.mobile.ui.nativerender.NativeUINode
import kotlin.math.PI
import kotlin.math.cos
import kotlin.math.sin

/**
 * An eight-pointed star that fills with gold. The surface makes waves while
 * the level changes and for a moment after, then lies still.
 */
object StarRenderer {
    private const val BOX = 190f
    private const val RISE_MS = 900
    private const val WAVES_MS = 3200

    /** Height the gold travels from empty to full, edge to edge of the star. */
    private const val TRAVEL = 184f
    private val GREEN = Color(0xFF0D4A3A)
    private val GOLD = Color(0xFFA67C22)
    private val EDGE = Color(0xFFB8913A)

    private val STAR = Path().apply {
        for (index in 0 until 16) {
            val radius = if (index % 2 == 0) 90f else 69f
            val x = (BOX / 2 + radius * sin(PI * index / 8)).toFloat()
            val y = (BOX / 2 - radius * cos(PI * index / 8)).toFloat()
            if (index == 0) moveTo(x, y) else lineTo(x, y)
        }
        close()
    }

    /** Two waves of 190 wide, so it can slide one wave along without a seam. */
    private val WATER = Path().apply {
        moveTo(-BOX, 0f)
        repeat(4) { wave ->
            val from = -BOX + wave * 95f
            quadraticTo(from + 23.75f, -7f, from + 47.5f, 0f)
            quadraticTo(from + 71.25f, 7f, from + 95f, 0f)
        }
        lineTo(BOX, BOX * 1.2f)
        lineTo(-BOX, BOX * 1.2f)
        close()
    }

    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val moves = node.moves()
        val value = node.props.getFloat("value").coerceIn(0f, 1f)
        val level = animateFloatAsState(value, glide(moves, RISE_MS), label = "star")
        val slide = remember { Animatable(0f) }
        LaunchedEffect(value) {
            if (!moves) return@LaunchedEffect
            slide.snapTo(0f)
            slide.animateTo(BOX, tween(WAVES_MS, easing = SOFT))
        }

        Canvas(modifier) {
            val scale = size.minDimension / BOX
            withTransform({ scale(scale, scale, Offset.Zero) }) {
                drawPath(STAR, GREEN)
                if (level.value > 0f) {
                    clipPath(STAR) {
                        withTransform({ translate(slide.value, BOX - 3f - TRAVEL * level.value - 7f * level.value) }) {
                            drawPath(WATER, GOLD)
                        }
                    }
                }
                drawPath(STAR, EDGE, style = Stroke(3f, join = StrokeJoin.Round))
            }
        }
    }
}
