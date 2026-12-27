package com.amal.plugins.today_art

import android.graphics.Paint
import android.graphics.Typeface
import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.CubicBezierEasing
import androidx.compose.animation.core.tween
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clipToBounds
import androidx.compose.ui.draw.drawWithContent
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Rect
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.BlendMode
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.CompositingStrategy
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.PathEffect
import androidx.compose.ui.graphics.PathOperation
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.drawscope.DrawScope
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.graphics.drawscope.clipRect
import androidx.compose.ui.graphics.drawscope.drawIntoCanvas
import androidx.compose.ui.graphics.drawscope.rotate
import androidx.compose.ui.graphics.drawscope.withTransform
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.graphics.lerp
import androidx.compose.ui.graphics.nativeCanvas
import androidx.compose.ui.graphics.toArgb
import androidx.compose.ui.graphics.vector.PathParser
import androidx.compose.ui.platform.LocalContext
import com.nativephp.mobile.ui.nativerender.NativeUINode
import kotlin.math.PI
import kotlin.math.abs
import kotlin.math.asin
import kotlin.math.cos
import kotlin.math.hypot
import kotlin.math.sign
import kotlin.math.sin
import kotlin.math.sqrt

/**
 * The sky over the prayer day. By day the sun travels an exact elliptical
 * path from Fajr to Maghrib (Fajr to sunrise dotted, as dawn twilight), and
 * Isha waits on the horizon. By night the moon travels from Maghrib to Fajr
 * (Maghrib to Isha dotted, as dusk), past the start of the last third.
 * At Maghrib and at Fajr the sky blends over and the new path draws in.
 *
 * The frame is 360 x 386, the arc's top kept below the date header: widths stretch with the phone,
 * heights and sizes are dp.
 */
object SkyRenderer {
    private const val WIDTH = 360f
    private const val HORIZON = 330f
    private const val CENTER_X = 180f
    private const val FOOT = 18f
    private const val TOP = 152f
    private const val SINK = 70f
    private const val RADIUS_Y = HORIZON - TOP + SINK
    private val RADIUS_X = (CENTER_X - FOOT) / sqrt(1 - (SINK / RADIUS_Y) * (SINK / RADIUS_Y))
    private val START_ANGLE = asin(SINK / RADIUS_Y)
    private const val SUNSET_X = WIDTH - FOOT
    private const val ISHA_X = WIDTH - 6f
    private const val TRACK = 3f

    private const val SWITCH_MS = 1600
    private const val GLIDE_MS = 1500
    private val BLEND = CubicBezierEasing(0.65f, 0f, 0.35f, 1f)

    private val GOLD = Color(0xFFFFDF85)
    private val AMBER = Color(0xFFFFB04F)
    private val WHITE = Color.White

    private val DAY_KEYS = listOf(
        listOf(0xFF16264F, 0xFF33467F, 0xFF7E6D9E, 0xFFD88E84, 0xFFF7BE98),
        listOf(0xFF203B6E, 0xFF4A64A8, 0xFFB98AB0, 0xFFF4A97F, 0xFFFFD9A8),
        listOf(0xFF0A6E66, 0xFF1C978A, 0xFF53C2A9, 0xFFA8E6CC, 0xFFE6F8EE),
        listOf(0xFF13606E, 0xFF2B8A86, 0xFF7FB89A, 0xFFF0C27C, 0xFFFFE5B4),
        listOf(0xFF2A2E6A, 0xFF5A4E8E, 0xFFC07A8C, 0xFFF0956A, 0xFFFFC58A),
    ).map { key -> key.map { Color(it) } }
    private val NIGHT = listOf(0xFF060E2C, 0xFF0E1E52, 0xFF1B3374, 0xFF2A4A8F, 0xFF3B5FA3).map { Color(it) }
    private val STOPS = floatArrayOf(0f, 0.42f, 0.7f, 0.86f, 0.97f)
    private val LAND_DAY = Color(0xFF22574D)
    private val LAND_NIGHT = Color(0xFF132E47)

    private val STARS = listOf(
        floatArrayOf(30f, 70f, 1.3f), floatArrayOf(66f, 112f, 1f), floatArrayOf(100f, 52f, 1.6f),
        floatArrayOf(140f, 92f, .9f), floatArrayOf(176f, 46f, 1.2f), floatArrayOf(214f, 78f, 1f),
        floatArrayOf(248f, 128f, .8f), floatArrayOf(318f, 58f, 1.4f), floatArrayOf(338f, 140f, .9f),
        floatArrayOf(48f, 160f, .8f), floatArrayOf(196f, 140f, .7f), floatArrayOf(120f, 150f, .7f),
        floatArrayOf(300f, 190f, .8f), floatArrayOf(22f, 212f, .7f), floatArrayOf(342f, 226f, .8f),
    )

    /** A mosque around its base centre, in dp. */
    private val MOSQUE = PathParser().parsePathString(
        "M-22.62 0V-8.58H-15.6V-11.7Q-15.6 -17.94 -11.7 -17.94Q-7.8 -17.94 -7.8 -11.7V-10.14H-8.58V-15.6H8.58V-10.14H7.8V-11.7" +
            "Q7.8 -17.94 11.7 -17.94Q15.6 -17.94 15.6 -11.7V-8.58H22.62V0Z M-9.36 -15.6C-10.14 -25.74 -3.9 -30.42 0 -31.98" +
            "C3.9 -30.42 10.14 -25.74 9.36 -15.6Z M-1 -31.98V-36.66H1V-31.98Z M-28.86 0V-28.86L-27.495 -33.54L-26.13 -28.86V0Z" +
            " M26.13 0V-28.86L27.495 -33.54L28.86 -28.86V0Z"
    ).toPath()

    /** Where the sun or moon was last seen; it glides on from there. */
    private var lastSeenAt = 0f
    private var lastSeenNight: Boolean? = null

    private data class Mark(val name: String, val place: Float)

    private fun marks(raw: String): List<Mark> = raw.split(',').mapNotNull { pair ->
        val parts = pair.split(':')
        val place = parts.getOrNull(1)?.toFloatOrNull() ?: return@mapNotNull null
        Mark(parts[0], place)
    }

    private fun stretches(raw: String): List<Triple<Float, Float, Boolean>> = raw.split(',').mapNotNull { part ->
        val bits = part.split(':')
        val from = bits.getOrNull(0)?.toFloatOrNull() ?: return@mapNotNull null
        val to = bits.getOrNull(1)?.toFloatOrNull() ?: return@mapNotNull null
        Triple(from, to, bits.getOrNull(2) == "1")
    }

    private fun names(raw: String): Map<String, String> = raw.split('|').mapNotNull { pair ->
        val cut = pair.indexOf('=')
        if (cut <= 0) null else pair.substring(0, cut) to pair.substring(cut + 1)
    }.toMap()

    @Composable
    fun Render(node: NativeUINode, modifier: Modifier) {
        val night = node.props.getBool("night")
        val at = if (node.props.has("at")) node.props.getFloat("at") else null
        val sunRaw = node.props.getString("sun")
        val moonRaw = node.props.getString("moon")
        val blockedRaw = node.props.getString("blocked")
        val namesRaw = node.props.getString("names")
        val next = node.props.getString("next")
        val dayMarks = remember(sunRaw) { marks(sunRaw) }
        val nightMarks = remember(moonRaw) { marks(moonRaw) }
        val blocked = remember(blockedRaw) { stretches(blockedRaw) }
        val shown = remember(namesRaw) { names(namesRaw) }
        val land = node.color("ground")
        val moves = node.moves()
        val context = LocalContext.current
        val fonts = remember {
            val semi = runCatching { Typeface.createFromAsset(context.assets, "fonts/AnekBangla-SemiBold.ttf") }.getOrDefault(Typeface.DEFAULT_BOLD)
            val bold = runCatching { Typeface.createFromAsset(context.assets, "fonts/AnekBangla-Bold.ttf") }.getOrDefault(Typeface.DEFAULT_BOLD)
            semi to bold
        }

        val blend = remember { Animatable(if (night) 1f else 0f) }
        LaunchedEffect(night) {
            val target = if (night) 1f else 0f
            if (moves) blend.animateTo(target, tween(SWITCH_MS, easing = BLEND)) else blend.snapTo(target)
        }
        val place = remember(night) { Animatable(if (night == lastSeenNight) lastSeenAt else (at ?: 1f)) }
        LaunchedEffect(night, at) {
            if (at == null) return@LaunchedEffect
            if (moves) place.animateTo(at, tween(GLIDE_MS, easing = SOFT)) else place.snapTo(at)
            lastSeenAt = at
            lastSeenNight = night
        }

        val rise = dayMarks.firstOrNull { it.name == "sunrise" }?.place ?: 0.1f
        val dusk = nightMarks.firstOrNull { it.name == "isha" }?.place ?: 0.1f

        Box(modifier.clipToBounds()) {
            Canvas(Modifier.fillMaxSize()) {
                val k = blend.value
                val dayAt = if (night || at == null) (if (at == null) -1f else 1f) else place.value
                drawSky(dayPalette(dayAt, dayMarks), k)
                STARS.forEach { (x, y, r) -> drawCircle(WHITE, r * density, Offset(x * size.width / WIDTH, y * density), alpha = 0.7f * k) }
                drawLand(lerp(LAND_DAY, LAND_NIGHT, k), land)
            }
            // The day path.
            Layer({ 1f - blend.value }, { if (night) 1f else reveal(1f - blend.value) }) { piece ->
                // A past day has run its whole path, out to Isha on the horizon.
                val dayAt = if (at == null) 2f else if (night) 1f else place.value
                val sunAt = if (at != null && dayAt >= rise) dayAt else null
                val state = Paths(dayMarks, next.takeIf { !night && at != null }, dayAt, rise, blocked, sunAt, false, shown, fonts)
                state.draw(this, piece)
            }
            // The night path.
            if (nightMarks.isNotEmpty()) {
                Layer({ blend.value }, { if (night) reveal(blend.value) else 1f }) { piece ->
                    val nightAt = if (night && at != null) place.value else 1f
                    val state = Paths(nightMarks, next.takeIf { night && at != null }, nightAt, dusk, emptyList(), if (at != null) nightAt else null, true, shown, fonts)
                    state.draw(this, piece)
                }
            }
        }
    }

    /** How far the incoming path has drawn, from how far the blend has come. */
    private fun reveal(progress: Float): Float {
        val t = ((progress - 0.25f) / 0.75f).coerceIn(0f, 1f)
        return BLEND.transform(t)
    }

    private enum class Piece { BODY, TRACK, MARKS }

    /** One path: its sun or moon, its track (cut round every mark), its marks and names. */
    @Composable
    private fun Layer(alpha: () -> Float, drawn: () -> Float, draw: DrawScope.(Piece) -> Unit) {
        Box(
            Modifier.fillMaxSize()
                .graphicsLayer {
                    this.alpha = alpha()
                    compositingStrategy = CompositingStrategy.Offscreen
                }
                .drawWithContent { clipRect(right = size.width * drawn()) { this@drawWithContent.drawContent() } }
        ) {
            Canvas(Modifier.fillMaxSize()) { draw(Piece.BODY) }
            Canvas(Modifier.fillMaxSize().graphicsLayer { compositingStrategy = CompositingStrategy.Offscreen }) { draw(Piece.TRACK) }
            Canvas(Modifier.fillMaxSize()) { draw(Piece.MARKS) }
        }
    }

    private class Paths(
        val marks: List<Mark>,
        val next: String?,
        val at: Float,
        val twilight: Float,
        val blocked: List<Triple<Float, Float, Boolean>>,
        val body: Float?,
        val night: Boolean,
        val shown: Map<String, String>,
        val fonts: Pair<Typeface, Typeface>,
    ) {
        fun draw(scope: DrawScope, piece: Piece) = with(scope) {
            val bodyAt = body?.let { point(it, night) }
            val reach = if (night) 20f else 26f
            val under = { mark: Mark -> bodyAt != null && distance(point(mark.place, night), bodyAt) < reach * density }
            when (piece) {
                Piece.BODY -> bodyAt?.let { if (night) drawMoon(it) else drawSun(it) }
                Piece.TRACK -> drawTrack(bodyAt, under)
                Piece.MARKS -> drawMarks(bodyAt, under)
            }
        }

        private fun DrawScope.drawTrack(bodyAt: Offset?, under: (Mark) -> Boolean) {
            val dots = PathEffect.dashPathEffect(floatArrayOf(0.01f, 6.5f * density), 0f)
            val width = TRACK * density
            val end = if (night) 1f else 2f
            drawLine(WHITE.copy(alpha = if (night) .14f else .22f), Offset(0f, HORIZON * density), Offset(size.width, HORIZON * density), density)
            stroke(segment(0f, twilight), WHITE.copy(alpha = if (night) .5f else .7f), width, dots)
            stroke(segment(twilight, end), WHITE.copy(alpha = if (night) .38f else .55f), width)
            if (at > 0f) {
                stroke(segment(0f, minOf(at, twilight)), GOLD.copy(alpha = if (night) .8f else 1f), width, dots)
                if (at > twilight) {
                    val travelled = segment(twilight, at)
                    stroke(travelled, GOLD.copy(alpha = if (night) .12f else .18f), 10f * density)
                    stroke(travelled, GOLD.copy(alpha = if (night) .75f else 1f), width)
                }
            }
            blocked.forEach { (from, to, active) ->
                val stretch = segment(from, to)
                if (active) stroke(stretch, AMBER.copy(alpha = .35f), 11f * density)
                drawPath(stretch, AMBER.copy(alpha = if (active) 1f else .85f), style = Stroke(width, cap = StrokeCap.Butt))
            }
            // Clean gaps round every mark and the sun or moon.
            marks.filterNot(under).forEach { mark ->
                val gap = when {
                    mark.name == next -> 10.5f
                    mark.name == "sunrise" || mark.name == "tahajjud" -> 9f
                    else -> 7f
                }
                drawCircle(Color.Black, gap * density, point(mark.place, night), blendMode = BlendMode.Clear)
            }
            bodyAt?.let { drawCircle(Color.Black, (if (night) 21f else 27f) * density, it, blendMode = BlendMode.Clear) }
        }

        private fun DrawScope.drawMarks(bodyAt: Offset?, under: (Mark) -> Boolean) {
            marks.forEach { mark ->
                val p = point(mark.place, night)
                val hidden = under(mark)
                val isNext = mark.name == next
                val past = !isNext && mark.place <= at + 0.0001f
                when (mark.name) {
                    "sunrise" -> {
                        val ink = if (at >= mark.place) GOLD else WHITE
                        if (!hidden) drawSunrise(p, ink)
                        label(shown[mark.name] ?: "", p.x, if (hidden && bodyAt != null) bodyAt.y + 42f * density else p.y + 21f * density, Paint.Align.CENTER, false, 10.5f)
                    }
                    "tahajjud" -> {
                        if (!hidden) drawStar(p, if (at >= mark.place) GOLD else WHITE)
                        label(shown[mark.name] ?: "", p.x + 10f * density, p.y - 9f * density, Paint.Align.LEFT, false, 10.5f)
                    }
                    else -> {
                        if (!hidden) drawBead(p, isNext, past)
                        placeName(mark, p, hidden, isNext, bodyAt)
                    }
                }
            }
        }

        private fun DrawScope.placeName(mark: Mark, p: Offset, hidden: Boolean, isNext: Boolean, bodyAt: Offset?) {
            val text = shown[mark.name] ?: return
            val dp = density
            val first = mark.place <= 0f
            val last = (night && mark.place >= 1f) || (!night && mark.place > 1f)
            val sunset = !night && mark.place == 1f
            when {
                first -> label(text, p.x - 6f * dp, HORIZON * dp + 20f * dp, Paint.Align.LEFT, isNext)
                last -> label(text, p.x + 5f * dp, HORIZON * dp + 20f * dp, Paint.Align.RIGHT, isNext)
                sunset && hidden -> label(text, p.x - 30f * dp, p.y - 6f * dp, Paint.Align.RIGHT, isNext)
                sunset -> label(text, p.x - 12f * dp, HORIZON * dp - 8f * dp, Paint.Align.RIGHT, isNext)
                hidden && bodyAt != null -> label(text, bodyAt.x + 32f * dp, bodyAt.y + 4f * dp, Paint.Align.LEFT, isNext)
                else -> {
                    val angle = angleOf(mark.place)
                    var nx = cos(angle) / RADIUS_X
                    var ny = -sin(angle) / RADIUS_Y
                    val length = hypot(nx, ny)
                    nx /= length
                    ny /= length
                    if (abs(nx) > 0.6f || ny < -0.85f) {
                        // On the steep sides, and at the very top under the date header, the name sits beside its mark.
                        val side = if (abs(nx) > 0.6f) sign(nx) else 1f
                        label(text, p.x + side * (if (isNext) 15f else 11f) * dp, p.y + 4f * dp, if (side > 0) Paint.Align.LEFT else Paint.Align.RIGHT, isNext)
                    } else {
                        val r = if (isNext) 17f else 13f
                        label(text, p.x + nx * r * dp, p.y + (ny * r + 4f) * dp, Paint.Align.CENTER, isNext)
                    }
                }
            }
        }

        private fun DrawScope.label(text: String, x: Float, y: Float, align: Paint.Align, isNext: Boolean, size: Float = if (isNext) 12.5f else 11f) {
            if (text.isEmpty()) return
            val paint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
                typeface = if (isNext) fonts.second else fonts.first
                textSize = size * fontScale * density
                textAlign = align
                color = (if (isNext) GOLD else WHITE).toArgb()
                setShadowLayer(1.6f * density, 0f, 0.6f * density, 0x7304140F)
            }
            drawIntoCanvas { it.nativeCanvas.drawText(text, x, y, paint) }
        }

        private fun DrawScope.segment(from: Float, to: Float): Path = trackPath(from, to, night, size.width)

        private fun DrawScope.stroke(path: Path, color: Color, width: Float, effect: PathEffect? = null) {
            drawPath(path, color, style = Stroke(width, cap = StrokeCap.Round, pathEffect = effect))
        }
    }

    // ---- geometry ----

    private fun angleOf(place: Float): Float {
        val share = place.coerceIn(0f, 1f)
        return (PI.toFloat() - START_ANGLE) - (PI.toFloat() - 2 * START_ANGLE) * share
    }

    /** A point on the path; by day a place past 1 lies on the horizon towards Isha. */
    private fun DrawScope.point(place: Float, night: Boolean): Offset {
        val wide = size.width / WIDTH
        if (!night && place > 1f) {
            val x = SUNSET_X + (ISHA_X - SUNSET_X) * (place - 1f).coerceAtMost(1f)
            return Offset(x * wide, HORIZON * density)
        }
        val angle = angleOf(place)
        return Offset((CENTER_X + RADIUS_X * cos(angle)) * wide, (HORIZON + SINK - RADIUS_Y * sin(angle)) * density)
    }

    private fun DrawScope.trackPath(from: Float, to: Float, night: Boolean, width: Float): Path {
        val path = Path()
        if (to <= from) return path
        val wide = width / WIDTH
        if (from < 1f) {
            val bounds = Rect(
                (CENTER_X - RADIUS_X) * wide,
                (HORIZON + SINK - RADIUS_Y) * density,
                (CENTER_X + RADIUS_X) * wide,
                (HORIZON + SINK + RADIUS_Y) * density,
            )
            val a1 = angleOf(from)
            val a2 = angleOf(minOf(to, 1f))
            val start = Math.toDegrees(-a1.toDouble()).toFloat()
            val sweep = Math.toDegrees((a1 - a2).toDouble()).toFloat()
            path.arcTo(bounds, start, sweep, true)
        }
        if (!night && to > 1f) {
            val p1 = point(maxOf(from, 1f), false)
            val p2 = point(to, false)
            if (from >= 1f) path.moveTo(p1.x, p1.y) else path.lineTo(p1.x, p1.y)
            path.lineTo(p2.x, p2.y)
        }
        return path
    }

    private fun distance(a: Offset, b: Offset): Float = hypot(a.x - b.x, a.y - b.y)

    // ---- the sky and the land ----

    /** The day's colours move through dawn, midday, afternoon and sunset. */
    private fun dayPalette(at: Float, marks: List<Mark>): List<Color> {
        if (at < 0f) return DAY_KEYS[2]
        val rise = marks.firstOrNull { it.name == "sunrise" }?.place ?: 0.1f
        val dhuhr = marks.firstOrNull { it.name == "dhuhr" }?.place ?: 0.55f
        val asr = marks.firstOrNull { it.name == "asr" }?.place ?: 0.85f
        val keys = listOf(0f, rise + 0.06f, dhuhr - 0.08f, asr, 1f)
        for (index in 0 until keys.size - 1) {
            if (at <= keys[index + 1]) {
                val share = ((at - keys[index]) / (keys[index + 1] - keys[index])).coerceIn(0f, 1f)
                return DAY_KEYS[index].zip(DAY_KEYS[index + 1]) { a, b -> lerp(a, b, share) }
            }
        }
        return DAY_KEYS.last()
    }

    private fun DrawScope.drawSky(day: List<Color>, k: Float) {
        val colors = day.zip(NIGHT) { a, b -> lerp(a, b, k) }
        drawRect(Brush.verticalGradient(*STOPS.indices.map { STOPS[it] to colors[it] }.toTypedArray(), startY = 0f, endY = size.height))
    }

    private fun DrawScope.drawLand(hill: Color, ground: Color) {
        val wide = size.width / WIDTH
        val dp = density
        drawRect(hill, Offset(0f, HORIZON * dp), Size(size.width, size.height - HORIZON * dp))
        val low = Path().apply {
            moveTo(0f, (HORIZON + 14f) * dp)
            cubicTo(90f * wide, (HORIZON + 8f) * dp, 210f * wide, (HORIZON + 20f) * dp, size.width, (HORIZON + 12f) * dp)
            lineTo(size.width, size.height)
            lineTo(0f, size.height)
            close()
        }
        drawPath(low, ground)
        withTransform({
            translate(104f * wide, (HORIZON + 6f) * dp)
            scale(dp, dp, Offset.Zero)
        }) {
            drawPath(MOSQUE, hill)
            drawCircle(hill, 0.936f, Offset(0f, -37.83f))
        }
    }

    // ---- sun, moon and small marks ----

    private fun DrawScope.drawSun(c: Offset) {
        val dp = density
        drawCircle(
            Brush.radialGradient(0f to Color(0xD9FFF0C2), 0.35f to Color(0x4DFFE08F), 1f to Color(0x00FFE08F), center = c, radius = 64f * dp),
            64f * dp, c,
        )
        val rays = Brush.radialGradient(0.55f to Color(0xF2FFE6A0), 0.8f to Color(0x8CFFD873), 1f to Color(0x00FFD873), center = c, radius = 33f * dp)
        for (index in 0 until 12) {
            val long = if (index % 2 == 1) 26.5f else 30.5f
            val half = if (index % 2 == 1) 1.5f else 2f
            rotate(index * 30f + 15f, c) {
                val ray = Path().apply {
                    moveTo(c.x - half * dp, c.y - 20.5f * dp)
                    quadraticTo(c.x, c.y - 21.2f * dp, c.x + half * dp, c.y - 20.5f * dp)
                    lineTo(c.x + 0.35f * dp, c.y - long * dp)
                    quadraticTo(c.x, c.y - (long + 0.6f) * dp, c.x - 0.35f * dp, c.y - long * dp)
                    close()
                }
                drawPath(ray, rays)
            }
        }
        drawCircle(
            Brush.radialGradient(0f to Color.White, 0.55f to Color(0xFFFFF1BF), 1f to Color(0xFFFFC95A), center = c + Offset(-2.7f * dp, -4.1f * dp), radius = 17f * dp),
            17f * dp, c,
        )
        drawCircle(Color(0xB3FFF7DC), 17f * dp, c, style = Stroke(dp))
    }

    private fun DrawScope.drawMoon(c: Offset) {
        val dp = density
        drawCircle(Brush.radialGradient(0f to Color(0x73FFF3CF), 1f to Color(0x00FFF3CF), center = c, radius = 52f * dp), 52f * dp, c)
        drawCircle(Color(0x24FFF3CF), 15f * dp, c)
        val disc = Path().apply { addOval(Rect(c, 15f * dp)) }
        val shade = Path().apply { addOval(Rect(c + Offset(7f * dp, -5f * dp), 14f * dp)) }
        drawPath(Path.combine(PathOperation.Difference, disc, shade), Color(0xFFFFF1C4))
    }

    private fun DrawScope.drawBead(p: Offset, isNext: Boolean, past: Boolean) {
        val dp = density
        when {
            isNext -> {
                drawCircle(GOLD.copy(alpha = .16f), 13f * dp, p)
                drawCircle(GOLD, 7.5f * dp, p, style = Stroke(2.25f * dp))
                drawCircle(GOLD, 3f * dp, p)
            }
            past -> drawCircle(GOLD, 4.5f * dp, p)
            else -> {
                drawCircle(Color.Black.copy(alpha = .18f), 4.5f * dp, p)
                drawCircle(WHITE, 4.5f * dp, p, style = Stroke(1.75f * dp))
            }
        }
    }

    /** A half sun on a short horizon. */
    private fun DrawScope.drawSunrise(p: Offset, ink: Color) {
        val dp = density
        val line = Stroke(1.6f * dp, cap = StrokeCap.Round)
        drawLine(ink, p + Offset(-6f * dp, 2.5f * dp), p + Offset(6f * dp, 2.5f * dp), 1.6f * dp, StrokeCap.Round)
        drawArc(ink, 180f, 180f, true, p + Offset(-3.6f * dp, -1.1f * dp), Size(7.2f * dp, 7.2f * dp))
        drawLine(ink, p + Offset(0f, -4.2f * dp), p + Offset(0f, -6f * dp), line.width, StrokeCap.Round)
        drawLine(ink, p + Offset(-4.4f * dp, -2.2f * dp), p + Offset(-5.6f * dp, -3.4f * dp), line.width, StrokeCap.Round)
        drawLine(ink, p + Offset(4.4f * dp, -2.2f * dp), p + Offset(5.6f * dp, -3.4f * dp), line.width, StrokeCap.Round)
    }

    /** A four-point star: the start of the night's last third. */
    private fun DrawScope.drawStar(p: Offset, ink: Color) {
        val dp = density
        val star = Path().apply {
            moveTo(p.x, p.y - 5.5f * dp)
            lineTo(p.x + 1.4f * dp, p.y - 1.4f * dp)
            lineTo(p.x + 5.5f * dp, p.y)
            lineTo(p.x + 1.4f * dp, p.y + 1.4f * dp)
            lineTo(p.x, p.y + 5.5f * dp)
            lineTo(p.x - 1.4f * dp, p.y + 1.4f * dp)
            lineTo(p.x - 5.5f * dp, p.y)
            lineTo(p.x - 1.4f * dp, p.y - 1.4f * dp)
            close()
        }
        drawPath(star, ink)
    }
}
