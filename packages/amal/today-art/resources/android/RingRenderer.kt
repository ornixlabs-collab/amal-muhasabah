package com.amal.plugins.today_art

import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.foundation.Canvas
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.drawscope.Stroke
import com.nativephp.mobile.ui.nativerender.NativeUINode

/** Round progress, starting at twelve o'clock. */
object RingRenderer {
    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val value = animateFloatAsState(node.props.getFloat("value").coerceIn(0f, 1f), glide(node.moves(), 500), label = "ring")
        val stroke = node.props.getFloat("stroke", 6f)
        val color = node.color("color")
        val track = node.color("track")
        val fill = node.color("fill")

        Canvas(modifier) {
            val width = stroke * density
            val radius = (size.minDimension - width) / 2
            drawCircle(fill, radius)
            drawCircle(track, radius, style = Stroke(width))
            if (value.value > 0f) {
                drawArc(
                    color, -90f, 360f * value.value, useCenter = false,
                    topLeft = Offset(center.x - radius, center.y - radius),
                    size = Size(radius * 2, radius * 2),
                    style = Stroke(width, cap = StrokeCap.Round),
                )
            }
        }
    }
}
