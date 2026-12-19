package com.amal.plugins.today_art

import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.foundation.Canvas
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.drawscope.Stroke
import com.nativephp.mobile.ui.nativerender.NativeUINode

/** A round tick: the disc grows, then the mark draws itself. */
object CheckRenderer {
    private val A = Offset(5f, 12f)
    private val B = Offset(10f, 17f)
    private val C = Offset(20f, 7f)

    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val drawn = animateFloatAsState(if (node.props.getBool("on")) 1f else 0f, glide(node.moves(), 420), label = "check")
        val color = node.color("color")
        val mark = node.color("mark")
        val outline = node.color("outline")

        Canvas(modifier) {
            val radius = size.minDimension / 2
            drawCircle(outline, radius - density, style = Stroke(2f * density))
            val on = drawn.value
            if (on <= 0f) return@Canvas
            drawCircle(color, radius * on)

            // The mark fills the middle 4/7 of the disc; its short arm is a third of it.
            val scale = size.minDimension * 4f / 7f / 24f
            val corner = center - Offset(12f * scale, 12f * scale)
            fun at(point: Offset) = corner + point * scale
            val length = ((on - 0.35f) / 0.65f).coerceIn(0f, 1f)
            if (length <= 0f) return@Canvas
            val first = (length * 3f).coerceAtMost(1f)
            val second = ((length - 1f / 3f) * 1.5f).coerceIn(0f, 1f)
            val stroke = 3f * scale
            drawLine(mark, at(A), at(A + (B - A) * first), stroke, StrokeCap.Round)
            if (second > 0f) drawLine(mark, at(B), at(B + (C - B) * second), stroke, StrokeCap.Round)
        }
    }
}
