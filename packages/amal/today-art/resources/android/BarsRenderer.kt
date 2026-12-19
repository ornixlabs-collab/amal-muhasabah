package com.amal.plugins.today_art

import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.key
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.compose.ui.geometry.CornerRadius
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.unit.dp
import com.nativephp.mobile.ui.nativerender.NativeUINode

/** Progress bars side by side, each as wide as its weight. */
object BarsRenderer {
    private val GAP = 4.dp

    private class Part(val weight: Float, val value: Float, val color: String, val track: String)

    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val raw = node.props.getString("parts")
        val parts = remember(raw) { raw.split(';').mapNotNull(::parse) }
        val dark = isSystemInDarkTheme()
        val moves = node.moves()
        val values = parts.mapIndexed { index, part ->
            key(index) { animateFloatAsState(part.value, glide(moves, 500), label = "bar") }
        }

        Canvas(modifier) {
            if (parts.isEmpty()) return@Canvas
            val gap = GAP.toPx()
            val room = size.width - gap * (parts.size - 1)
            val whole = parts.sumOf { it.weight.toDouble() }.toFloat()
            val round = CornerRadius(size.height / 2)
            var left = 0f
            parts.forEachIndexed { index, part ->
                val width = room * part.weight / whole
                drawRoundRect(colorOf(part.track, dark), Offset(left, 0f), Size(width, size.height), round)
                val done = width * values[index].value
                if (done > 0f) {
                    drawRoundRect(colorOf(part.color, dark), Offset(left, 0f), Size(done.coerceAtLeast(size.height), size.height), round)
                }
                left += width + gap
            }
        }
    }

    private fun parse(raw: String): Part? {
        val fields = raw.split(':')
        if (fields.size != 4) return null
        val weight = fields[0].toFloatOrNull()?.takeIf { it > 0f } ?: return null
        return Part(weight, (fields[1].toFloatOrNull() ?: 0f).coerceIn(0f, 1f), fields[2], fields[3])
    }
}
