package com.amal.plugins.splash

import android.animation.ValueAnimator
import android.app.Activity
import androidx.compose.animation.core.CubicBezierEasing
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableFloatStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.runtime.withFrameNanos
import androidx.compose.ui.Modifier
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.BlendMode
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.CompositingStrategy
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.drawscope.DrawScope
import androidx.compose.ui.graphics.drawscope.withTransform
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.semantics.clearAndSetSemantics
import androidx.compose.ui.semantics.contentDescription
import androidx.core.view.WindowCompat
import kotlin.math.PI
import kotlin.math.cos
import kotlin.math.hypot
import kotlin.math.min
import kotlin.math.sin

/*
 * The loading screen: dawn light behind a green wall of eight-pointed stars,
 * the app's name, and a row of small stars lighting up in turn. When the app
 * is ready the stars grow until the wall is gone. Sizes are those of the
 * design, a 390 x 844 frame, scaled to the phone.
 */

private const val FRAME_WIDTH = 390f
private const val FRAME_HEIGHT = 844f
private const val LATTICE_BOTTOM = 470f
private const val PITCH = 65f
private const val FIRST_ROW = 10f
private const val OPEN_SCALE = 3.4f

private const val GROW_MS = 950f
private const val STAGGER_MS = 300f
private const val CLOSE_MS = GROW_MS + STAGGER_MS
private const val WORDS_OUT_MS = 350f
private const val LIGHT_OUT_MS = 650f
private const val STILL_FADE_MS = 300f
private const val WORDS_IN_MS = 450f
private const val TWINKLE_MS = 2400f
private const val TWINKLE_STEP_MS = 240f
private const val GLOW_MS = 6000f

/** A busy first frame may take long; counting it as this keeps the movement whole. */
private const val LONGEST_STEP_MS = 34f

private val WALL = listOf(0f to Color(0xFF15504A), 0.6f to Color(0xFF0E403A), 1f to Color(0xFF08292A)).toTypedArray()
private val LIGHT = listOf(0f to Color(0xFFFFF1CF), 0.38f to Color(0xFFF7D9A2), 0.72f to Color(0xFFE3A77C), 1f to Color(0xFFA8706A)).toTypedArray()
private val BEHIND = Color(0xFF0C3A34)
private val LOADER = Color(0xFFF7D9A2)
private val OPENING = CubicBezierEasing(0.4f, 0f, 0.3f, 1f)

private val BIG_STAR = star(26f, 20f)
private val SMALL_STAR = star(7f, 5.2f)
private val LOADER_STAR = star(12f, 9.2f)
private val LOADER_DOT = star(3.6f, 2.7f)

@Composable
fun AmalSplash(visible: Boolean) {
    var gone by remember { mutableStateOf(!visible) }
    if (gone) return

    val context = LocalContext.current
    val moving = remember { ValueAnimator.areAnimatorsEnabled() && !SplashFunctions.isStill(context) }
    val words = remember { SplashWords(context) }
    // Read only while drawing, so a frame never recomposes anything.
    val shownFor = remember { mutableFloatStateOf(0f) }
    val closingFor = remember { mutableFloatStateOf(0f) }

    DarkStatusBar(visible)

    LaunchedEffect(Unit) {
        if (moving) countFrames { shownFor.floatValue = it; true }
    }
    LaunchedEffect(visible) {
        if (visible) return@LaunchedEffect
        val length = if (moving) CLOSE_MS else STILL_FADE_MS
        countFrames { closingFor.floatValue = it; it < length }
        gone = true
    }

    /** Opacity of everything when the phone or the app asks for no movement. */
    fun stillFade(): Float = if (moving) 1f else 1f - part(closingFor.floatValue, STILL_FADE_MS)

    Box(Modifier.fillMaxSize().graphicsLayer { alpha = stillFade() }.clearAndSetSemantics { contentDescription = words.spoken }) {
        Canvas(Modifier.fillMaxSize().graphicsLayer { alpha = if (moving) 1f - part(closingFor.floatValue, LIGHT_OUT_MS) else 1f }) {
            drawLight(if (moving) glow(shownFor.floatValue) else 1f)
        }
        Canvas(Modifier.fillMaxSize().graphicsLayer { compositingStrategy = CompositingStrategy.Offscreen }) {
            drawWall(if (moving) closingFor.floatValue else 0f)
        }
        Canvas(
            Modifier.fillMaxSize().graphicsLayer {
                if (moving) {
                    val out = part(closingFor.floatValue, WORDS_OUT_MS)
                    alpha = part(shownFor.floatValue, WORDS_IN_MS) * (1f - out)
                    translationY = -14f * density * out
                }
            }
        ) {
            words.draw(this, scale())
            drawLoader(if (moving) shownFor.floatValue else null)
        }
    }
}

/** Light icons over the dark wall; the app's own choice returns as the wall opens. */
@Composable
private fun DarkStatusBar(visible: Boolean) {
    val window = (LocalContext.current as? Activity)?.window ?: return
    DisposableEffect(visible) {
        if (!visible) return@DisposableEffect onDispose {}
        val bars = WindowCompat.getInsetsController(window, window.decorView)
        val before = bars.isAppearanceLightStatusBars
        bars.isAppearanceLightStatusBars = false
        onDispose { bars.isAppearanceLightStatusBars = before }
    }
}

/** Calls $onFrame with the milliseconds passed until it returns false. */
private suspend fun countFrames(onFrame: (Float) -> Boolean) {
    var last = withFrameNanos { it }
    var passed = 0f
    do {
        val now = withFrameNanos { it }
        passed += min((now - last) / 1_000_000f, LONGEST_STEP_MS)
        last = now
    } while (onFrame(passed))
}

// ---- Drawing ----

private fun DrawScope.scale(): Float = min(size.width / FRAME_WIDTH, size.height / FRAME_HEIGHT)

private fun DrawScope.drawLight(strength: Float) {
    drawRect(BEHIND)
    val center = Offset(size.width / 2, size.height * 330f / FRAME_HEIGHT)
    val radius = 330f * size.width / FRAME_WIDTH
    withTransform({ scale(1f, 420f / 330f, center) }) {
        drawRect(
            Brush.radialGradient(*LIGHT, center = center, radius = radius),
            topLeft = Offset(0f, -size.height),
            size = size.copy(height = size.height * 3),
            alpha = strength,
        )
    }
}

private fun DrawScope.drawWall(closing: Float) {
    drawRect(Brush.verticalGradient(*WALL))

    val unit = size.width / FRAME_WIDTH
    val latticeBottom = size.height * LATTICE_BOTTOM / FRAME_HEIGHT
    val middle = Offset(size.width / 2, size.height * 300f / FRAME_HEIGHT)
    val rows = (size.height / (PITCH * unit)).toInt() + 2

    for (row in 0 until rows) {
        for (column in 0..6) {
            val x = (column * PITCH + if (row % 2 == 0) 0f else PITCH / 2) * unit
            val y = (row * PITCH + FIRST_ROW) * unit
            // Below the lattice the wall is whole, and its stars only open at the end.
            val inLattice = y < latticeBottom
            val from = if (inLattice) 1f else 0f
            val delay = min(STAGGER_MS, hypot(x - middle.x, y - middle.y) / unit * 0.55f)
            val grown = OPENING.transform(part(closing - delay, GROW_MS))
            cut(BIG_STAR, x, y, (from + (OPEN_SCALE - from) * grown) * unit)
            if (inLattice && y < latticeBottom - PITCH * unit / 2) {
                cut(SMALL_STAR, x + PITCH / 2 * unit * if (row % 2 == 0) 1 else -1, y, unit)
            }
        }
    }
}

private fun DrawScope.cut(shape: Path, x: Float, y: Float, scale: Float) {
    if (scale <= 0f) return
    withTransform({
        translate(x, y)
        scale(scale, scale, Offset.Zero)
    }) {
        drawPath(shape, Color.Black, blendMode = BlendMode.Clear)
    }
}

/** Five stars lighting up one after another; all softly lit when $time is null. */
private fun DrawScope.drawLoader(time: Float?) {
    val unit = scale()
    val y = size.height * 752f / FRAME_HEIGHT
    for (index in 0..4) {
        val x = size.width / 2 + (index - 2) * 40f * unit
        val lit = if (time == null) 0.6f else twinkle(time - index * TWINKLE_STEP_MS)
        shine(LOADER_STAR, x, y, unit * (0.86f + 0.14f * lit), 0.22f + 0.78f * lit)
        if (index < 4) shine(LOADER_DOT, x + 20f * unit, y, unit, 0.3f)
    }
}

private fun DrawScope.shine(shape: Path, x: Float, y: Float, scale: Float, alpha: Float) {
    withTransform({
        translate(x, y)
        scale(scale, scale, Offset.Zero)
    }) {
        drawPath(shape, LOADER, alpha = alpha)
    }
}

// ---- Timing and shapes ----

private fun part(time: Float, length: Float): Float = (time / length).coerceIn(0f, 1f)

/** 0 to 1 to 0: up over the first 28% of a turn, down by 70%, then rest. */
private fun twinkle(time: Float): Float {
    if (time < 0f) return 0f
    val turn = time % TWINKLE_MS / TWINKLE_MS
    val level = when {
        turn < 0.28f -> turn / 0.28f
        turn < 0.7f -> 1f - (turn - 0.28f) / 0.42f
        else -> 0f
    }
    return level * level * (3 - 2 * level)
}

/** The light breathes between 82% and full. */
private fun glow(time: Float): Float = (0.91f - 0.09f * cos(2 * PI * time / GLOW_MS)).toFloat()

private fun star(outer: Float, inner: Float): Path = Path().apply {
    for (index in 0 until 16) {
        val angle = PI * index / 8
        val radius = if (index % 2 == 0) outer else inner
        val x = (radius * sin(angle)).toFloat()
        val y = (-radius * cos(angle)).toFloat()
        if (index == 0) moveTo(x, y) else lineTo(x, y)
    }
    close()
}
