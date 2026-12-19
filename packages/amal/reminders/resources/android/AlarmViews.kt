package com.amal.plugins.reminders

import android.animation.ValueAnimator
import android.annotation.SuppressLint
import android.content.Context
import android.graphics.Canvas
import android.graphics.Paint
import android.graphics.Path
import android.graphics.RectF
import android.graphics.Typeface
import android.view.HapticFeedbackConstants
import android.view.MotionEvent
import android.view.View
import android.view.animation.DecelerateInterpolator
import android.os.SystemClock
import kotlin.math.cos
import kotlin.math.hypot
import kotlin.math.min
import kotlin.math.sin

/** Whether the phone allows animation (Settings › Accessibility › Remove animations). */
internal fun motionAllowed(): Boolean = ValueAnimator.areAnimatorsEnabled()

internal fun View.dpf(value: Float): Float = value * resources.displayMetrics.density

/** The mihrab arch framing the clock (style A). */
class ArchView(context: Context) : View(context) {
    private val fill = Paint(Paint.ANTI_ALIAS_FLAG).apply { color = AlarmColors.EMERALD_LIGHT }
    private val outer = Paint(Paint.ANTI_ALIAS_FLAG).apply {
        style = Paint.Style.STROKE
        color = AlarmColors.GOLD
        strokeWidth = dpf(2f)
    }
    private val inner = Paint(outer).apply {
        alpha = 115
        strokeWidth = dpf(1f)
    }

    override fun onDraw(canvas: Canvas) {
        val w = width.toFloat()
        val h = height.toFloat()
        canvas.drawPath(arch(w, h, inset = dpf(10f)), fill)
        canvas.drawPath(arch(w, h, inset = dpf(10f)), outer)
        canvas.drawPath(arch(w, h, inset = dpf(22f)), inner)
    }

    /** Pointed arch: straight sides, two curves meeting at the top. */
    private fun arch(w: Float, h: Float, inset: Float): Path {
        val left = inset
        val right = w - inset
        val shoulder = h * 0.44f
        val top = inset * 0.5f + dpf(2f)
        return Path().apply {
            moveTo(left, h)
            lineTo(left, shoulder)
            cubicTo(left, shoulder - h * 0.24f, w * 0.30f, top + h * 0.06f, w / 2, top)
            cubicTo(w * 0.70f, top + h * 0.06f, right, shoulder - h * 0.24f, right, shoulder)
            lineTo(right, h)
        }
    }
}

/** The app's eight-point star. */
class StarView(context: Context, private val color: Int = AlarmColors.GOLD_LIGHT) : View(context) {
    private val paint = Paint(Paint.ANTI_ALIAS_FLAG).apply { this.color = this@StarView.color }

    override fun onDraw(canvas: Canvas) {
        val cx = width / 2f
        val cy = height / 2f
        val outerR = min(width, height) / 2f
        val innerR = outerR * 0.62f
        val path = Path()
        for (i in 0 until 16) {
            val r = if (i % 2 == 0) outerR else innerR
            val angle = Math.PI / 8 * i - Math.PI / 2
            val x = cx + (r * cos(angle)).toFloat()
            val y = cy + (r * sin(angle)).toFloat()
            if (i == 0) path.moveTo(x, y) else path.lineTo(x, y)
        }
        path.close()
        canvas.drawPath(path, paint)
    }
}

/** Night sky behind style B: scattered stars and a crescent. */
class NightSkyView(context: Context) : View(context) {
    private val star = Paint(Paint.ANTI_ALIAS_FLAG).apply { color = AlarmColors.GOLD_LIGHT }
    private val moon = Paint(Paint.ANTI_ALIAS_FLAG).apply { color = AlarmColors.GOLD_LIGHT }
    private val cutout = Paint(Paint.ANTI_ALIAS_FLAG).apply { color = AlarmColors.NIGHT }

    /** x, y as fractions of the screen; radius in dp; alpha 0–255. */
    private val stars = listOf(
        floatArrayOf(0.06f, 0.05f, 1f, 180f), floatArrayOf(0.23f, 0.03f, 1.5f, 230f), floatArrayOf(0.38f, 0.07f, 1f, 130f),
        floatArrayOf(0.54f, 0.04f, 1f, 200f), floatArrayOf(0.67f, 0.17f, 1f, 150f), floatArrayOf(0.10f, 0.36f, 1f, 100f),
        floatArrayOf(0.31f, 0.21f, 1.5f, 180f), floatArrayOf(0.85f, 0.25f, 1f, 130f), floatArrayOf(0.91f, 0.36f, 1.5f, 200f),
        floatArrayOf(0.77f, 0.02f, 1f, 150f), floatArrayOf(0.05f, 0.23f, 1f, 130f), floatArrayOf(0.49f, 0.14f, 1f, 100f),
        floatArrayOf(0.18f, 0.56f, 1f, 80f), floatArrayOf(0.88f, 0.50f, 1f, 100f), floatArrayOf(0.59f, 0.28f, 1f, 80f),
        floatArrayOf(0.03f, 0.73f, 1f, 80f), floatArrayOf(0.95f, 0.66f, 1f, 90f), floatArrayOf(0.41f, 0.31f, 1f, 115f),
    )

    override fun onDraw(canvas: Canvas) {
        canvas.drawColor(AlarmColors.NIGHT)
        for ((fx, fy, r, a) in stars.map { it.toList() }) {
            star.alpha = a.toInt()
            canvas.drawCircle(width * fx, height * fy, dpf(r), star)
        }
        val cx = width - dpf(72f)
        val cy = dpf(100f)
        val r = dpf(30f)
        canvas.drawCircle(cx, cy, r, moon)
        canvas.drawCircle(cx + r * 0.42f, cy - r * 0.30f, r * 0.86f, cutout)
    }
}

/**
 * Slide the knob to the end to stop (style B), so a sleepy tap cannot
 * silence the alarm. TalkBack's double-tap (performClick) also stops it.
 */
@SuppressLint("ClickableViewAccessibility")
class SlideToStopView(
    context: Context,
    private val label: String,
    private val font: Typeface,
    private val onDone: () -> Unit,
) : View(context) {
    private val track = Paint(Paint.ANTI_ALIAS_FLAG).apply { color = AlarmColors.GOLD_LIGHT; alpha = 36 }
    private val border = Paint(Paint.ANTI_ALIAS_FLAG).apply {
        style = Paint.Style.STROKE
        color = AlarmColors.GOLD
        strokeWidth = dpf(1.5f)
    }
    private val knob = Paint(Paint.ANTI_ALIAS_FLAG).apply { color = AlarmColors.GOLD_LIGHT }
    private val arrow = Paint(Paint.ANTI_ALIAS_FLAG).apply {
        style = Paint.Style.STROKE
        color = AlarmColors.NIGHT
        strokeWidth = dpf(2.6f)
        strokeCap = Paint.Cap.ROUND
        strokeJoin = Paint.Join.ROUND
    }
    private val text = Paint(Paint.ANTI_ALIAS_FLAG).apply {
        color = AlarmColors.GOLD_LIGHT
        textSize = dpf(17f)
        typeface = font
        textAlign = Paint.Align.CENTER
    }
    private var progress = 0f
    private var dragging = false
    private var done = false
    private var settle: ValueAnimator? = null

    init {
        contentDescription = label
        isClickable = true
        isFocusable = true
    }

    private val inset get() = dpf(6f)
    private val knobR get() = height / 2f - inset
    private val travel get() = width - 2 * (inset + knobR)

    override fun onDraw(canvas: Canvas) {
        val rect = RectF(dpf(1f), dpf(1f), width - dpf(1f), height - dpf(1f))
        val radius = height / 2f
        canvas.drawRoundRect(rect, radius, radius, track)
        canvas.drawRoundRect(rect, radius, radius, border)

        text.alpha = ((1f - progress * 1.6f).coerceIn(0f, 1f) * 255).toInt()
        val textY = height / 2f - (text.descent() + text.ascent()) / 2
        canvas.drawText(label, width / 2f + knobR, textY, text)

        val cx = inset + knobR + travel * progress
        val cy = height / 2f
        canvas.drawCircle(cx, cy, knobR, knob)
        val a = knobR * 0.42f
        canvas.drawLine(cx - a, cy, cx + a, cy, arrow)
        canvas.drawLine(cx + a * 0.1f, cy - a * 0.75f, cx + a, cy, arrow)
        canvas.drawLine(cx + a * 0.1f, cy + a * 0.75f, cx + a, cy, arrow)
    }

    override fun onTouchEvent(event: MotionEvent): Boolean {
        if (done) return true
        when (event.actionMasked) {
            MotionEvent.ACTION_DOWN -> {
                settle?.cancel()
                val knobX = inset + knobR + travel * progress
                dragging = event.x in (knobX - knobR * 1.4f)..(knobX + knobR * 1.4f)
                parent?.requestDisallowInterceptTouchEvent(dragging)
            }
            MotionEvent.ACTION_MOVE -> if (dragging) {
                progress = ((event.x - inset - knobR) / travel).coerceIn(0f, 1f)
                invalidate()
            }
            MotionEvent.ACTION_UP, MotionEvent.ACTION_CANCEL -> if (dragging) {
                dragging = false
                if (progress > 0.85f) finish() else settleBack()
            }
        }
        return true
    }

    override fun performClick(): Boolean {
        super.performClick()
        finish()
        return true
    }

    override fun onDetachedFromWindow() {
        settle?.cancel()
        super.onDetachedFromWindow()
    }

    private fun finish() {
        if (done) return
        done = true
        progress = 1f
        invalidate()
        performHapticFeedback(HapticFeedbackConstants.CONFIRM)
        onDone()
    }

    private fun settleBack() {
        if (!motionAllowed()) {
            progress = 0f
            invalidate()
            return
        }
        settle = ValueAnimator.ofFloat(progress, 0f).apply {
            duration = 260
            interpolator = DecelerateInterpolator()
            addUpdateListener { progress = it.animatedValue as Float; invalidate() }
            start()
        }
    }
}

/**
 * Press and hold the round button until the ring fills to stop (style C).
 * Gentle pulsing rings call for attention; TalkBack's double-tap stops it.
 */
@SuppressLint("ClickableViewAccessibility")
class HoldToStopView(
    context: Context,
    private val label: String,
    private val hint: String,
    private val font: Typeface,
    private val hintFont: Typeface,
    private val onDone: () -> Unit,
) : View(context) {
    private val ring = Paint(Paint.ANTI_ALIAS_FLAG).apply {
        style = Paint.Style.STROKE
        color = AlarmColors.GOLD
        strokeWidth = dpf(2f)
    }
    private val trackPaint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
        style = Paint.Style.STROKE
        color = AlarmColors.EMERALD_LIGHT
        strokeWidth = dpf(6f)
    }
    private val arc = Paint(trackPaint).apply {
        color = AlarmColors.GOLD_LIGHT
        strokeCap = Paint.Cap.ROUND
    }
    private val button = Paint(Paint.ANTI_ALIAS_FLAG).apply { color = AlarmColors.GOLD_LIGHT }
    private val title = Paint(Paint.ANTI_ALIAS_FLAG).apply {
        color = AlarmColors.EMERALD
        textSize = dpf(22f)
        typeface = font
        textAlign = Paint.Align.CENTER
    }
    private val sub = Paint(title).apply {
        textSize = dpf(13f)
        typeface = hintFont
    }

    private var pulse = 0f
    private var hold = 0f
    private var holdStartedAt = 0L
    private var done = false
    private var pulseAnimator: ValueAnimator? = null
    private var holdAnimator: ValueAnimator? = null

    init {
        contentDescription = "$label, $hint"
        isClickable = true
        isFocusable = true
    }

    override fun onAttachedToWindow() {
        super.onAttachedToWindow()
        if (!motionAllowed()) return
        pulseAnimator = ValueAnimator.ofFloat(0f, 1f).apply {
            duration = 2400
            repeatCount = ValueAnimator.INFINITE
            addUpdateListener { pulse = it.animatedValue as Float; invalidate() }
            start()
        }
    }

    override fun onDetachedFromWindow() {
        removeCallbacks(finishHold)
        pulseAnimator?.cancel()
        holdAnimator?.cancel()
        super.onDetachedFromWindow()
    }

    override fun onDraw(canvas: Canvas) {
        val cx = width / 2f
        val cy = height / 2f
        val full = min(width, height) / 2f - dpf(2f)

        if (pulseAnimator != null) {
            for (offset in listOf(0f, 0.5f)) {
                val t = (pulse + offset) % 1f
                ring.alpha = ((1f - t) * 200).toInt()
                canvas.drawCircle(cx, cy, full * (0.78f + 0.22f * t), ring)
            }
        } else {
            ring.alpha = 110
            canvas.drawCircle(cx, cy, full, ring)
        }

        if (holdStartedAt > 0L) {
            hold = ((SystemClock.uptimeMillis() - holdStartedAt) / HOLD_MS.toFloat()).coerceIn(0f, 1f)
            postInvalidateOnAnimation()
        }
        val arcR = full * 0.74f
        val bounds = RectF(cx - arcR, cy - arcR, cx + arcR, cy + arcR)
        canvas.drawCircle(cx, cy, arcR, trackPaint)
        if (hold > 0f) canvas.drawArc(bounds, -90f, 360f * hold, false, arc)

        canvas.drawCircle(cx, cy, full * 0.64f, button)
        canvas.drawText(label, cx, cy - dpf(2f), title)
        canvas.drawText(hint, cx, cy + dpf(20f), sub)
    }

    override fun onTouchEvent(event: MotionEvent): Boolean {
        if (done) return true
        when (event.actionMasked) {
            MotionEvent.ACTION_DOWN -> {
                val reach = min(width, height) / 2f
                if (hypot(event.x - width / 2f, event.y - height / 2f) > reach) return false
                parent?.requestDisallowInterceptTouchEvent(true)
                animateHold(to = 1f, ms = (HOLD_MS * (1f - hold)).toLong())
            }
            MotionEvent.ACTION_UP, MotionEvent.ACTION_CANCEL -> if (hold < 1f) {
                animateHold(to = 0f, ms = 300)
            }
        }
        return true
    }

    override fun performClick(): Boolean {
        super.performClick()
        finish()
        return true
    }

    private val finishHold = Runnable { finish() }

    private fun animateHold(to: Float, ms: Long) {
        holdAnimator?.cancel()
        if (!motionAllowed()) {
            // Animators end at once when animations are off: time the hold instead.
            removeCallbacks(finishHold)
            if (to >= 1f) {
                holdStartedAt = SystemClock.uptimeMillis()
                postDelayed(finishHold, HOLD_MS)
            } else {
                holdStartedAt = 0L
                hold = 0f
            }
            invalidate()
            return
        }
        holdAnimator = ValueAnimator.ofFloat(hold, to).apply {
            duration = ms.coerceAtLeast(1)
            addUpdateListener {
                hold = it.animatedValue as Float
                invalidate()
                if (hold >= 1f) finish()
            }
            start()
        }
    }

    private fun finish() {
        if (done) return
        done = true
        holdStartedAt = 0L
        hold = 1f
        invalidate()
        performHapticFeedback(HapticFeedbackConstants.CONFIRM)
        onDone()
    }

    companion object {
        private const val HOLD_MS = 1600L
    }
}
