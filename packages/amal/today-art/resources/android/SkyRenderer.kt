package com.amal.plugins.today_art

import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.tween
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clipToBounds
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.drawscope.DrawScope
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.graphics.drawscope.rotate
import androidx.compose.ui.graphics.drawscope.withTransform
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.graphics.vector.PathParser
import com.nativephp.mobile.ui.nativerender.NativeUINode
import kotlin.math.PI
import kotlin.math.abs
import kotlin.math.sin

/**
 * The sky over the day. Sizes are those of the design, a 390 x 310 frame;
 * widths stretch with the phone, heights are dp.
 *
 * The sun or moon glides to its place, its rays turn and the stars twinkle
 * for a few seconds; then everything rests, so an open page costs no power.
 */
object SkyRenderer {
    private const val GLIDE_MS = 1500
    private const val LIVELY_MS = 9000
    private const val RAYS_TURN = 90f
    private const val TWINKLES = 3

    /** Where the sun or moon was last seen; it moves on from there, not from dawn. */
    private var lastSeenAt = 0f
    private var lastSeenNight: Boolean? = null

    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val night = node.props.getBool("night")
        val at = if (node.props.has("at")) node.props.getFloat("at") else null
        val places = node.props.getString("nodes")
        val nodes = remember(places) { places.split(',').mapNotNull { it.toFloatOrNull() } }
        val ground = node.color("ground")
        val moves = node.moves()

        val place = remember(night) { Animatable(if (night == lastSeenNight) lastSeenAt else 0f) }
        val lively = remember(night) { Animatable(0f) }
        LaunchedEffect(night, at) {
            if (at == null) return@LaunchedEffect
            if (moves) place.animateTo(at, tween(GLIDE_MS, easing = SOFT)) else place.snapTo(at)
            lastSeenAt = at
            lastSeenNight = night
        }
        LaunchedEffect(night) {
            if (moves) lively.animateTo(1f, tween(LIVELY_MS, easing = SOFT))
        }

        Box(modifier.clipToBounds()) {
            Canvas(Modifier.fillMaxSize()) {
                drawRect(Brush.verticalGradient(*(if (night) NIGHT else DAY)))
                drawArc(nodes, at, night)
            }
            if (night) {
                Canvas(Modifier.fillMaxSize()) { drawStars(lively.value) }
            }
            if (at != null) {
                // Moved as a layer: gliding redraws nothing.
                Canvas(
                    Modifier.fillMaxSize().graphicsLayer {
                        translationX = arcX(place.value) * size.width / WIDTH
                        translationY = arcY(place.value) * density
                    }
                ) {
                    if (night) drawMoon() else drawSun(lively.value * RAYS_TURN)
                }
            }
            Canvas(Modifier.fillMaxSize()) { drawLand(ground, night) }
        }
    }

    // ---- The design ----

    private const val WIDTH = 390f

    /** Height of the arc's ends; below the date, the Hijri moon and the greeting. */
    private const val ARC_FOOT = 272f
    private const val HEIGHT = 310f
    private val DAY = arrayOf(0f to Color(0xFF0B4234), 0.62f to Color(0xFF17604D), 1f to Color(0xFF5E9480))
    private val NIGHT = arrayOf(0f to Color(0xFF061F26), 0.62f to Color(0xFF0C3A3E), 1f to Color(0xFF2B6162))
    private val LIT = Color(0xFFF0DDA8)
    private val UNLIT_DAY = Color(0xFF8FB5A6)
    private val UNLIT_NIGHT = Color(0xFF6E9698)
    private val SUN = Color(0xFFF8D98A)
    private val MOON = Color(0xFFF6E9C4)
    private const val BEADS = 44

    private val MOON_PATH = path("M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6 6 0 0 0 8.268 8.268c.344-.215.825-.004.803.401")
    private val FAR_HILLS = path("M0 282 C60 256 110 266 168 274 C230 282 300 246 390 266 V311 H0Z")
    private val NEAR_HILLS = path("M0 292 C90 274 150 292 210 288 C280 282 330 276 390 286 V311 H0Z")
    private val MOSQUE = path(
        "M276 292 V270 H332 V292Z M284 270 C284 254 304 252 304 242 C304 252 324 254 324 270Z " +
            "M344 292 V244 L348 236 L352 244 V292Z M258 292 V252 L261 245 L264 252 V292Z"
    )

    /** x, y and size of each star. */
    private val STARS = listOf(
        Triple(42f, 132f, 5f), Triple(96f, 110f, 3.5f), Triple(150f, 128f, 3f),
        Triple(316f, 116f, 4.5f), Triple(352f, 158f, 3.5f), Triple(236f, 120f, 3f),
    )

    private fun path(data: String): Path = PathParser().parsePathString(data).toPath()

    private fun arcX(place: Float): Float = 15f + 360f * place

    private fun arcY(place: Float): Float = ARC_FOOT - 340f * place * (1 - place)

    private fun DrawScope.onArc(place: Float) = Offset(arcX(place) * size.width / WIDTH, arcY(place) * density)

    private fun DrawScope.drawArc(nodes: List<Float>, at: Float?, night: Boolean) {
        val lit = at ?: 1f
        val unlit = if (night) UNLIT_NIGHT else UNLIT_DAY
        for (index in 1 until BEADS) {
            val place = index / BEADS.toFloat()
            // Room for the sun or moon.
            if (at != null && abs(place - at) < 0.065f) continue
            drawCircle(if (place <= lit) LIT else unlit, 1.7f * density, onArc(place))
        }
        nodes.forEach { place ->
            val center = onArc(place)
            if (place <= lit) {
                drawCircle(LIT, 7f * density, center)
            } else {
                drawCircle(if (night) NIGHT[1].second else DAY[1].second, 6f * density, center)
                drawCircle(LIT, 6f * density, center, style = Stroke(2f * density))
            }
        }
    }

    private fun DrawScope.drawSun(turn: Float) {
        val center = Offset.Zero
        for (index in 0 until 8) {
            rotate(turn + index * 45f, center) {
                drawLine(SUN, Offset(0f, -16.5f * density), Offset(0f, -21.5f * density), 3f * density, StrokeCap.Round)
            }
        }
        drawCircle(SUN, 11.5f * density, center)
    }

    private fun DrawScope.drawMoon() {
        val scale = 1.667f * density
        withTransform({
            translate(-12f * scale, -12f * scale)
            scale(scale, scale, Offset.Zero)
        }) {
            drawPath(MOON_PATH, MOON)
        }
    }

    private fun DrawScope.drawStars(time: Float) {
        STARS.forEachIndexed { index, (x, y, reach) ->
            val twinkle = abs(sin(PI * (time * TWINKLES + index / STARS.size.toFloat()) * (1 - time))).toFloat()
            val center = Offset(x * size.width / WIDTH, y * density)
            val long = reach * density
            val short = long * 0.3f
            val star = Path().apply {
                moveTo(center.x, center.y - long)
                lineTo(center.x + short, center.y - short)
                lineTo(center.x + long, center.y)
                lineTo(center.x + short, center.y + short)
                lineTo(center.x, center.y + long)
                lineTo(center.x - short, center.y + short)
                lineTo(center.x - long, center.y)
                lineTo(center.x - short, center.y - short)
                close()
            }
            drawPath(star, MOON, alpha = 1f - 0.65f * twinkle)
        }
    }

    private fun DrawScope.drawLand(ground: Color, night: Boolean) {
        val wide = size.width / WIDTH
        val dp = density
        // Stands on the bottom edge, whatever the height.
        val down = size.height - HEIGHT * density
        withTransform({
            translate(0f, down)
            scale(wide, dp, Offset.Zero)
        }) {
            drawPath(FAR_HILLS, if (night) Color(0xFF1C4B4E) else Color(0xFF3E7B67))
            drawPath(NEAR_HILLS, ground)
        }
        withTransform({
            translate(size.width - WIDTH * dp, down)
            scale(dp, dp, Offset.Zero)
        }) {
            drawPath(MOSQUE, ground)
        }
        // No hairline of sky below the land.
        drawRect(ground, Offset(0f, size.height - 2f * density), Size(size.width, 2f * density))
    }
}
